<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\YotaCoreClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class KeycloakOidcController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $nonce = Str::random(40);
        $codeVerifier = Str::random(64);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $request->session()->put([
            'yota_oidc_state' => $state,
            'yota_oidc_nonce' => $nonce,
            'yota_oidc_code_verifier' => $codeVerifier,
        ]);

        $kc = config('yota.keycloak');
        $params = [
            'client_id' => $kc['client_id'],
            'redirect_uri' => $kc['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ];

        if (! empty($kc['idp_hint'])) {
            $params['kc_idp_hint'] = $kc['idp_hint'];
        }

        $authUrl = sprintf(
            '%s/realms/%s/protocol/openid-connect/auth?%s',
            $kc['base_url'],
            $kc['realm'],
            http_build_query($params)
        );

        return redirect()->away($authUrl);
    }

    public function callback(Request $request, YotaCoreClient $coreClient): RedirectResponse
    {
        $expectedState = $request->session()->pull('yota_oidc_state');
        $expectedNonce = $request->session()->pull('yota_oidc_nonce');
        $codeVerifier = $request->session()->pull('yota_oidc_code_verifier');

        abort_if(! $expectedState || $request->query('state') !== $expectedState, 403, 'Invalid OIDC state.');
        abort_if(! $request->filled('code'), 400, 'Missing authorization code.');

        $kc = config('yota.keycloak');
        $tokenResponse = Http::asForm()->timeout(10)->post(
            sprintf('%s/realms/%s/protocol/openid-connect/token', $kc['base_url'], $kc['realm']),
            [
                'grant_type' => 'authorization_code',
                'client_id' => $kc['client_id'],
                'client_secret' => $kc['client_secret'],
                'redirect_uri' => $kc['redirect_uri'],
                'code' => $request->query('code'),
                'code_verifier' => $codeVerifier,
            ]
        );

        abort_unless($tokenResponse->successful(), 401, 'Unable to exchange OIDC authorization code.');

        $tokens = $tokenResponse->json();
        $accessToken = (string) ($tokens['access_token'] ?? '');
        $idToken = (string) ($tokens['id_token'] ?? '');
        $idClaims = $this->decodeJwtPayload($idToken);

        if ($expectedNonce && isset($idClaims['nonce']) && $idClaims['nonce'] !== $expectedNonce) {
            abort(403, 'Invalid OIDC nonce.');
        }

        $userInfoResponse = Http::withToken($accessToken)->timeout(5)->get(
            sprintf('%s/realms/%s/protocol/openid-connect/userinfo', $kc['base_url'], $kc['realm'])
        );

        abort_unless($userInfoResponse->successful(), 401, 'Unable to fetch Keycloak userinfo.');

        $info = $userInfoResponse->json();
        $sub = (string) $info['sub'];
        $email = strtolower(trim((string) $info['email']));
        $fullName = (string) ($info['name'] ?? $info['preferred_username'] ?? $email);

        $coreUser = $coreClient->syncUser($accessToken, [
            'keycloak_sub' => $sub,
            'full_name' => $fullName,
            'email' => $email,
            'email_verified' => (bool) ($info['email_verified'] ?? false),
        ]);

        $user = User::where('keycloak_sub', $sub)->first()
            ?? User::where('email', $email)->first();

        if ($user) {
            $user->update([
                'keycloak_sub' => $sub,
                'core_user_id' => $coreUser['id'] ?? $user->core_user_id,
                'yota_id' => $coreUser['yota_id'] ?? $user->yota_id,
                'name' => $fullName,
                'avatar_path' => ($info['picture'] ?? $coreUser['avatar_url'] ?? null) ?: $user->avatar_path,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);
        } else {
            $user = User::create([
                'core_user_id' => $coreUser['id'] ?? null,
                'yota_id' => $coreUser['yota_id'] ?? null,
                'keycloak_sub' => $sub,
                'name' => $fullName,
                'email' => $email,
                'password' => Str::random(40),
                'qr_token' => 'yota_os_'.Str::random(32),
                'membership_status' => MembershipStatus::Active,
                'email_verified_at' => now(),
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->put([
            'yota_oidc_sub' => $sub,
            'yota_oidc_sid' => (string) ($idClaims['sid'] ?? ''),
            'yota_oidc_id_token_enc' => $idToken !== '' ? Crypt::encryptString($idToken) : null,
            'yota_oidc_access_token_enc' => $accessToken !== '' ? Crypt::encryptString($accessToken) : null,
        ]);

        return redirect()->route('dashboard');
    }

    public function backchannelLogout(Request $request): Response
    {
        $logoutToken = (string) $request->input('logout_token', '');
        abort_if($logoutToken === '', 400, 'Missing logout_token.');

        $claims = $this->decodeJwtPayload($logoutToken);
        $events = $claims['events'] ?? [];

        abort_if(isset($claims['nonce']), 400, 'Logout token must not contain nonce.');
        abort_unless(
            is_array($events) && array_key_exists('http://schemas.openid.net/event/backchannel-logout', $events),
            400,
            'Invalid backchannel logout event.'
        );

        $expectedIssuer = sprintf('%s/realms/%s', config('yota.keycloak.base_url'), config('yota.keycloak.realm'));
        abort_unless(($claims['iss'] ?? null) === $expectedIssuer, 400, 'Invalid issuer.');

        if (! empty($claims['sid'])) {
            Cache::put("oidc_revoked_sid:{$claims['sid']}", true, now()->addHours(12));
        }

        if (! empty($claims['sub'])) {
            Cache::put("oidc_revoked_sub:{$claims['sub']}", true, now()->addHours(12));
        }

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJwtPayload(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return [];
        }

        $decoded = base64_decode(strtr($parts[1], '-_', '+/'), true);

        return is_string($decoded) ? (json_decode($decoded, true) ?? []) : [];
    }
}

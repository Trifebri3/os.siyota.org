<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\YotaCoreClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class YotaEcosystemSsoTest extends TestCase
{
    use RefreshDatabase;

    public function test_yota_sso_redirect_uses_keycloak_pkce_s256(): void
    {
        $response = $this->get('/auth/yota/redirect');

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');

        $this->assertStringContainsString('/realms/yota/protocol/openid-connect/auth', $location);
        $this->assertStringContainsString('client_id=yota-os', $location);
        $this->assertStringContainsString('code_challenge_method=S256', $location);
    }

    public function test_yota_sso_callback_syncs_core_identity_and_links_existing_os_user(): void
    {
        $existing = User::factory()->create([
            'email' => 'pm@siyota.or.id',
            'name' => 'Old Name',
        ]);

        Http::fake([
            '*/protocol/openid-connect/token' => Http::response([
                'access_token' => 'kc-access-token',
                'id_token' => 'kc-id-token',
            ], 200),
            '*/protocol/openid-connect/userinfo' => Http::response([
                'sub' => 'kc-sub-os-124',
                'name' => 'Raka Pratama',
                'email' => 'pm@siyota.or.id',
                'email_verified' => true,
            ], 200),
            '*/api/v1/users' => Http::response([
                'success' => true,
                'data' => [
                    'id' => '01950000-0000-7000-9000-000000000124',
                    'yota_id' => 'YT-000124',
                    'full_name' => 'Raka Pratama',
                    'email' => 'pm@siyota.or.id',
                    'account_status' => 'active',
                ],
            ], 200),
        ]);

        $response = $this->withSession([
            'yota_oidc_state' => 'state-xyz',
            'yota_oidc_code_verifier' => 'verifier-xyz',
        ])->get('/auth/yota/callback?state=state-xyz&code=auth-code-123');

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($existing);

        $existing->refresh();
        $this->assertSame('kc-sub-os-124', $existing->keycloak_sub);
        $this->assertSame('01950000-0000-7000-9000-000000000124', $existing->core_user_id);
        $this->assertSame('YT-000124', $existing->yota_id);
        $this->assertSame('Raka Pratama', $existing->name);
    }

    public function test_yota_core_client_evaluates_contextual_permission(): void
    {
        Http::fake([
            '*/api/v1/authorization/check' => Http::response([
                'success' => true,
                'data' => [
                    'allowed' => true,
                    'matched_scope' => 'contextual',
                    'matched_role' => 'project_manager',
                ],
            ], 200),
        ]);

        $client = app(YotaCoreClient::class);
        $allowed = $client->checkPermission(
            accessToken: 'kc-token',
            coreUserId: '01950000-0000-7000-9000-000000000124',
            permission: 'projects.manage',
            contextType: 'project',
            contextId: '01950000-0000-7000-9000-000000000999',
        );

        $this->assertTrue($allowed);
    }
}

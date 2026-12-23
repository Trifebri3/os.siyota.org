<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Auth\Actions\HandleGoogleCallbackAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class GoogleOAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        if ($token = $request->query('invitation')) {
            $request->session()->put('pending_invitation_token', (string) $token);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, HandleGoogleCallbackAction $action): RedirectResponse
    {
        $invitationToken = $request->session()->pull('pending_invitation_token');

        try {
            $googleUser = Socialite::driver('google')->user();
            $user = $action->execute($googleUser, $invitationToken);
        } catch (ValidationException $e) {
            return redirect()->route('login')->withErrors($e->errors());
        } catch (\Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google authentication could not be completed. Please try again.',
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}

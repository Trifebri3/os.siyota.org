<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Governance\Services\AuditLogService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function show(): Response
    {
        return Inertia::render('Auth/Login', [
            'googleConfigured' => filled(config('services.google.client_id')),
            'allowLocalBootstrap' => app()->environment(['local', 'testing']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 403, 'Password sign-in is disabled outside local development.');

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Invalid credentials. Remember that Social Project OS is invitation-only.',
            ]);
        }

        $user = Auth::user();

        if (in_array($user->membership_status, [MembershipStatus::Inactive, MembershipStatus::Suspended], true)) {
            Auth::logout();

            return back()->withErrors([
                'email' => 'Your membership account is inactive or suspended.',
            ]);
        }

        $request->session()->regenerate();

        $this->auditLog->record(
            action: 'auth.login.local',
            actor: $user,
            subject: $user,
            description: "User {$user->email} signed in via local bootstrap",
            request: $request,
        );

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $this->auditLog->record(
                action: 'auth.logout',
                actor: $user,
                subject: $user,
                description: "User {$user->email} signed out",
                request: $request,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Auth\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        $current = $request->user();
        abort_unless($current !== null, 401);

        $originalId = $request->session()->get('impersonator_id');
        $original = $originalId ? User::find($originalId) : $current;

        abort_unless(
            $original !== null && $original->hasAnyRole([RoleName::ProjectAdvisor->value, RoleName::SuperAdmin->value]),
            403,
            'Anda tidak memiliki hak untuk impersonate akun.'
        );

        if ($user->id === $original->id) {
            return $this->leave($request);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('impersonator_id', $original->id);

        return redirect()->route('dashboard')
            ->with('success', "Mode Impersonate aktif: Anda sedang melihat sebagai {$user->name}.");
    }

    public function leave(Request $request): RedirectResponse
    {
        $originalId = $request->session()->pull('impersonator_id');
        if (! $originalId) {
            return redirect()->route('dashboard');
        }

        $original = User::find($originalId);
        abort_unless($original !== null, 403);

        Auth::login($original);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', "Kembali ke akun asli ({$original->name}).");
    }
}

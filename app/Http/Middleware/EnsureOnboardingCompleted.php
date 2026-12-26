<?php

namespace App\Http\Middleware;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Organization\Models\Organization;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectMember;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (in_array($user->membership_status, [MembershipStatus::Suspended, MembershipStatus::Inactive], true)) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun keanggotaan Anda sedang nonaktif atau ditangguhkan.',
            ]);
        }

        // Blokir ke halaman khusus jika akun masih pending_approval atau belum memiliki Role dari Super Admin
        if ($user->membership_status === MembershipStatus::PendingApproval || $user->roles()->count() === 0) {
            return redirect()->route('access.pending');
        }

        $activeAgreement = Organization::query()->first()?->activeAgreement;

        $needsOnboarding = $user->membership_status === MembershipStatus::Onboarding
            || ($activeAgreement !== null && ! $user->hasAcceptedAgreement($activeAgreement));

        if ($needsOnboarding) {
            return redirect()->route('onboarding.show');
        }

        // Jika Super Admin mengubah role user pending namun belum mengoneksikan ke proyek (ketika sudah ada proyek),
        // kita tetap memeriksa koneksi proyek secara eksplisit untuk akun yang diaktifkan lewat antrean Google.
        if ($user->membership_status === MembershipStatus::Active
            && ! $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Board->value])
            && $user->organizationMember?->status === MembershipStatus::PendingApproval
        ) {
            $hasProject = ProjectMember::where('user_id', $user->id)->exists()
                || Project::where('project_officer_id', $user->id)->exists()
                || Program::where('program_leader_id', $user->id)->exists();

            if (! $hasProject) {
                return redirect()->route('access.pending');
            }
        }

        // Wajib upload foto profil untuk semua pengguna (kecuali sedang berada di halaman profil, logout, impersonate, atau dalam mode impersonate)
        if (empty($user->avatar_path)
            && ! $request->session()->has('impersonator_id')
            && ! $request->routeIs('profile.*')
            && ! $request->is('profile', 'logout', 'impersonate*')
        ) {
            return redirect()->route('profile.show')
                ->with('error', 'Wajib unggah foto profil terlebih dahulu sebelum menggunakan YOTA OS.');
        }

        return $next($request);
    }
}

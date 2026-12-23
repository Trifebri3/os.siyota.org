<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\Organization;
use App\Domains\Organization\Models\OrganizationMember;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class YotaMemberRegistrationController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function show(): Response
    {
        $organization = Organization::query()->first();

        return Inertia::render('Auth/RegisterYotaMember', [
            'organizationName' => $organization?->name ?? 'YOTA Adiwidiya Center',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:32'],
            'domicile' => ['nullable', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $org = Organization::query()->first();

            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower(trim($validated['email'])),
                'phone' => $validated['phone'],
                'domicile' => $validated['domicile'] ?? null,
                'password' => Hash::make($validated['password']),
                'qr_token' => (string) Str::uuid(),
                'membership_status' => MembershipStatus::PendingApproval,
                'membership_type' => 'yota_member',
                'email_verified_at' => now(),
            ]);

            $user->syncRoles([RoleName::Volunteer->value]);

            if ($org) {
                $nextNum = OrganizationMember::count() + 1;
                OrganizationMember::firstOrCreate(
                    ['organization_id' => $org->id, 'user_id' => $user->id],
                    [
                        'member_code' => 'YOTA-'.str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT),
                        'job_title' => 'Anggota YOTA',
                        'status' => MembershipStatus::PendingApproval,
                        'joined_at' => now(),
                    ]
                );
            }

            $this->auditLog->record(
                action: 'auth.yota_member_registered',
                actor: $user,
                subject: $user,
                description: "Pendaftaran akun Anggota YOTA baru melalui tautan khusus: {$user->email}",
            );

            return $user;
        });

        Auth::login($user);

        return redirect()->route('access.pending')
            ->with('success', 'Pendaftaran Anggota YOTA berhasil! Akun Anda menunggu verifikasi & ACC dari Super Administrator.');
    }
}

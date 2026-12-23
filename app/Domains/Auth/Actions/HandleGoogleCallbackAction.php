<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Enums\InvitationStatus;
use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Models\Invitation;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\Organization;
use App\Domains\Organization\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class HandleGoogleCallbackAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function execute(SocialiteUser $googleUser, ?string $invitationToken = null): User
    {
        $googleEmail = Str::lower(trim((string) $googleUser->getEmail()));
        $googleId = (string) $googleUser->getId();

        if ($googleEmail === '') {
            throw ValidationException::withMessages([
                'email' => 'Akun Google tidak memberikan alamat email yang terverifikasi.',
            ]);
        }

        // Kasus 1: Registrasi melalui tautan undangan resmi
        if ($invitationToken !== null && $invitationToken !== '') {
            return $this->registerFromInvitation($googleUser, $googleEmail, $googleId, $invitationToken);
        }

        // Kasus 2: User yang sudah pernah terdaftar login dengan Google
        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhereRaw('LOWER(email) = ?', [$googleEmail])
            ->first();

        if ($user) {
            if (in_array($user->membership_status, [MembershipStatus::Suspended, MembershipStatus::Inactive], true)) {
                throw ValidationException::withMessages([
                    'email' => 'Akun keanggotaan Anda sedang nonaktif atau ditangguhkan. Hubungi Super Administrator.',
                ]);
            }

            if (! $user->google_id) {
                $user->forceFill([
                    'google_id' => $googleId,
                    'avatar_path' => $user->avatar_path ?? $googleUser->getAvatar(),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            }

            $this->auditLog->record(
                action: 'auth.login.google',
                actor: $user,
                subject: $user,
                description: "Pengguna {$user->email} masuk melalui Google OAuth",
            );

            return $user;
        }

        // Kasus 3: Siapa saja login pakai Google tanpa undangan -> masuk status pending_approval (diblokir di halaman khusus)
        // sampai Super Admin menetapkan Role dan menghubungkannya ke Proyek.
        return DB::transaction(function () use ($googleUser, $googleEmail, $googleId): User {
            $organization = Organization::query()->first();

            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($googleEmail, '@'),
                'email' => $googleEmail,
                'google_id' => $googleId,
                'avatar_path' => $googleUser->getAvatar(),
                'qr_token' => hash('sha256', Str::uuid()->toString().$googleEmail),
                'membership_status' => MembershipStatus::PendingApproval,
                'email_verified_at' => now(),
            ]);

            if ($organization) {
                $memberCount = OrganizationMember::where('organization_id', $organization->id)->count() + 1;
                OrganizationMember::create([
                    'organization_id' => $organization->id,
                    'user_id' => $user->id,
                    'member_code' => sprintf('MBR-%04d', $memberCount),
                    'status' => MembershipStatus::PendingApproval,
                ]);
            }

            $this->auditLog->record(
                action: 'auth.register.pending_approval',
                actor: $user,
                subject: $user,
                description: "Akun Google baru {$googleEmail} masuk antrean persetujuan Super Admin (akses diblokir sementara)",
            );

            return $user;
        });
    }

    private function registerFromInvitation(
        SocialiteUser $googleUser,
        string $googleEmail,
        string $googleId,
        string $invitationToken,
    ): User {
        $invitation = Invitation::query()
            ->where('token', $invitationToken)
            ->first();

        if (! $invitation || ! $invitation->isUsable()) {
            if ($invitation && $invitation->status === InvitationStatus::Pending && $invitation->isExpired()) {
                $invitation->update(['status' => InvitationStatus::Expired]);
            }

            throw ValidationException::withMessages([
                'invitation' => 'Undangan ini tidak valid, sudah kedaluwarsa, atau telah dicabut.',
            ]);
        }

        if (Str::lower($invitation->email) !== $googleEmail) {
            throw ValidationException::withMessages([
                'email' => "Email tidak cocok. Undangan ini ditujukan untuk {$invitation->email}, namun Anda masuk sebagai {$googleEmail}.",
            ]);
        }

        return DB::transaction(function () use ($googleUser, $googleEmail, $googleId, $invitation): User {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($googleEmail, '@'),
                'email' => $googleEmail,
                'google_id' => $googleId,
                'avatar_path' => $googleUser->getAvatar(),
                'qr_token' => hash('sha256', Str::uuid()->toString().$googleEmail),
                'membership_status' => MembershipStatus::Onboarding,
                'email_verified_at' => now(),
            ]);

            $user->assignRole($invitation->role_name);

            $memberCount = OrganizationMember::where('organization_id', $invitation->organization_id)->count() + 1;

            OrganizationMember::create([
                'organization_id' => $invitation->organization_id,
                'user_id' => $user->id,
                'member_code' => sprintf('MBR-%04d', $memberCount),
                'status' => MembershipStatus::Onboarding,
                'invited_by' => $invitation->invited_by,
            ]);

            $invitation->update([
                'status' => InvitationStatus::Accepted,
                'accepted_at' => now(),
            ]);

            $this->auditLog->record(
                action: 'invitation.accepted',
                actor: $user,
                subject: $invitation,
                description: "Pengguna {$googleEmail} menerima undangan dan masuk tahap onboarding",
                properties: ['role_name' => $invitation->role_name],
            );

            return $user;
        });
    }
}

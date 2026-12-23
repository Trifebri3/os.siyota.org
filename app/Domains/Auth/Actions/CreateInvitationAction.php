<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Enums\InvitationStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Auth\Models\Invitation;
use App\Domains\Auth\Notifications\MemberInvitedNotification;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateInvitationAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @param  array{email: string, role_name: string, expires_in_days?: int, project_id?: ?int, program_id?: ?int}  $data
     */
    public function execute(User $inviter, Organization $organization, array $data): Invitation
    {
        $email = Str::lower(trim($data['email']));
        $roleName = $data['role_name'];

        // Enforce role-invitability boundaries
        if (! $inviter->hasRole(RoleName::SuperAdmin->value)) {
            if (! in_array($roleName, RoleName::projectOfficerInvitable(), true)) {
                throw ValidationException::withMessages([
                    'role_name' => 'You are only authorized to invite Program Leaders, Volunteers, or Partners.',
                ]);
            }
        }

        // Prevent inviting an existing active user
        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'A member with this email address already exists in the system.',
            ]);
        }

        // Prevent duplicate pending unexpired invitations
        $hasPending = Invitation::query()
            ->where('organization_id', $organization->id)
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('status', InvitationStatus::Pending->value)
            ->where('expires_at', '>', now())
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages([
                'email' => 'An active pending invitation already exists for this email address.',
            ]);
        }

        $invitation = DB::transaction(function () use ($inviter, $organization, $email, $roleName, $data): Invitation {
            $invitation = Invitation::create([
                'organization_id' => $organization->id,
                'email' => $email,
                'token' => hash('sha256', Str::random(40).$email.microtime(true)),
                'role_name' => $roleName,
                'project_id' => $data['project_id'] ?? null,
                'program_id' => $data['program_id'] ?? null,
                'invited_by' => $inviter->id,
                'status' => InvitationStatus::Pending,
                'expires_at' => now()->addDays($data['expires_in_days'] ?? 7),
            ]);

            $this->auditLog->record(
                action: 'invitation.created',
                actor: $inviter,
                subject: $invitation,
                description: "Invited {$email} as {$roleName}",
                properties: [
                    'email' => $email,
                    'role_name' => $roleName,
                    'expires_at' => $invitation->expires_at->toIso8601String(),
                ],
            );

            return $invitation;
        });

        Notification::route('mail', $email)->notify(new MemberInvitedNotification($invitation->load('organization')));

        return $invitation;
    }
}

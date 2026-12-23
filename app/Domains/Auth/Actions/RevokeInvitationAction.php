<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Enums\InvitationStatus;
use App\Domains\Auth\Models\Invitation;
use App\Domains\Governance\Services\AuditLogService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RevokeInvitationAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function execute(User $actor, Invitation $invitation): Invitation
    {
        if ($invitation->status !== InvitationStatus::Pending) {
            throw ValidationException::withMessages([
                'invitation' => 'Only pending invitations can be revoked.',
            ]);
        }

        return DB::transaction(function () use ($actor, $invitation): Invitation {
            $invitation->update([
                'status' => InvitationStatus::Revoked,
                'revoked_at' => now(),
            ]);

            $this->auditLog->record(
                action: 'invitation.revoked',
                actor: $actor,
                subject: $invitation,
                description: "Revoked invitation for {$invitation->email}",
            );

            return $invitation->fresh();
        });
    }
}

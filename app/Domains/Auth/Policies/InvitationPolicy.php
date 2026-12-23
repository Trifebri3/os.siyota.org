<?php

namespace App\Domains\Auth\Policies;

use App\Domains\Auth\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('invitations.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('invitations.manage');
    }

    public function revoke(User $user, Invitation $invitation): bool
    {
        return $user->can('invitations.manage');
    }
}

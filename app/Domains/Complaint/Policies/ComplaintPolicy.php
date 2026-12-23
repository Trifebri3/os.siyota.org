<?php

namespace App\Domains\Complaint\Policies;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Complaint\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    public function view(User $user, Complaint $complaint): bool
    {
        // Submitter can always see their own non-anonymous ticket
        if (! $complaint->is_anonymous && $complaint->submitter_id === $user->id) {
            return true;
        }

        return $this->handle($user, $complaint);
    }

    public function handle(User $user, Complaint $complaint): bool
    {
        if ($user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Board->value])) {
            return true;
        }

        // Critical Governance Rule:
        // Ethical violations & Financial concerns are strictly isolated to Board / Super Admin
        if ($complaint->isGovernanceEscalated()) {
            return false;
        }

        return $user->can('complaints.handle');
    }
}

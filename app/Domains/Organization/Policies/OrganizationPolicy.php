<?php

namespace App\Domains\Organization\Policies;

use App\Domains\Organization\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function update(User $user, Organization $organization): bool
    {
        return $user->can('organization.manage');
    }

    public function manageAgreements(User $user, Organization $organization): bool
    {
        return $user->can('agreements.manage');
    }
}

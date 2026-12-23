<?php

namespace App\Domains\Project\Policies;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Project\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('projects.view');
    }

    public function view(User $user, Project $project): bool
    {
        if ($user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Board->value])) {
            return true;
        }

        if ($project->project_officer_id === $user->id) {
            return true;
        }

        return $project->hasMember($user);
    }

    public function create(User $user): bool
    {
        return $user->can('projects.create');
    }

    public function update(User $user, Project $project): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        return $user->can('projects.update') && $project->project_officer_id === $user->id;
    }
}

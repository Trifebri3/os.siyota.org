<?php

namespace App\Domains\Program\Policies;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;

class ProgramPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('programs.view');
    }

    public function view(User $user, Program $program): bool
    {
        if ($user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Board->value])) {
            return true;
        }

        if ($program->project->project_officer_id === $user->id) {
            return true;
        }

        return $program->hasMember($user);
    }

    public function create(User $user, Project $project): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        return $user->can('programs.create') && $project->project_officer_id === $user->id;
    }

    public function update(User $user, Program $program): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($program->project->project_officer_id === $user->id && $user->can('programs.update')) {
            return true;
        }

        return $user->can('programs.update') && $program->isLedBy($user);
    }

    public function manageMembers(User $user, Program $program): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($program->project->project_officer_id === $user->id) {
            return true;
        }

        return $user->can('programs.manage_members') && $program->isLedBy($user);
    }
}

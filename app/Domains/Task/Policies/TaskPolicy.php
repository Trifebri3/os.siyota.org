<?php

namespace App\Domains\Task\Policies;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Task\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('tasks.view');
    }

    public function create(User $user): bool
    {
        return $user->can('tasks.create');
    }

    public function updateStatus(User $user, Task $task): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($task->created_by === $user->id || $task->reviewer_id === $user->id) {
            return true;
        }

        if ($task->program && $task->program->isLedBy($user)) {
            return true;
        }

        if ($task->project && $task->project->project_officer_id === $user->id) {
            return true;
        }

        return $user->can('tasks.update') && $task->assignees()->where('users.id', $user->id)->exists();
    }
}

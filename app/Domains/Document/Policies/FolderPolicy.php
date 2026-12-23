<?php

namespace App\Domains\Document\Policies;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Document\Models\Folder;
use App\Domains\Document\Services\DocumentAccessService;
use App\Models\User;

class FolderPolicy
{
    public function __construct(private readonly DocumentAccessService $access) {}

    public function view(User $user, Folder $folder): bool
    {
        return $this->access->canAccessFolder($user, $folder, 'view');
    }

    public function create(User $user, ?Folder $parent = null): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if (! $user->can('folders.manage')) {
            return false;
        }

        return $parent === null || $this->access->canAccessFolder($user, $parent, 'upload');
    }

    public function upload(User $user, Folder $folder): bool
    {
        if (! $user->can('documents.upload') && ! $user->hasRole(RoleName::SuperAdmin->value)) {
            return false;
        }

        return $this->access->canAccessFolder($user, $folder, 'upload');
    }

    public function managePermissions(User $user, Folder $folder): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        return $user->can('documents.manage_permissions')
            && $folder->project?->project_officer_id === $user->id;
    }
}

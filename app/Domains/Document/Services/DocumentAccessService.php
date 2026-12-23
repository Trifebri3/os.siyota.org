<?php

namespace App\Domains\Document\Services;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Document\Models\Document;
use App\Domains\Document\Models\DocumentPermission;
use App\Domains\Document\Models\Folder;
use App\Models\User;

class DocumentAccessService
{
    /**
     * Determine whether $user can view/list a folder.
     *
     * CRITICAL SECURITY RULE:
     * Never expose a private (restricted/confidential) folder simply because a user
     * has access to the parent project.
     */
    public function canAccessFolder(User $user, Folder $folder, string $requiredLevel = 'view'): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        // Check explicit permission on this folder first (can both grant or deny)
        $explicit = $this->findExplicitPermission($user, 'folder', $folder->id);
        if ($explicit !== null) {
            return $this->levelSatisfies($explicit, $requiredLevel);
        }

        // Project Officer owns their assigned project's folders
        if ($folder->project && $folder->project->project_officer_id === $user->id) {
            return true;
        }

        // Board can view restricted/internal project folders (not manage)
        if ($user->hasRole(RoleName::Board->value) && in_array($requiredLevel, ['view', 'download'], true)) {
            return ! $folder->confidentiality_level->isPrivate()
                || $folder->confidentiality_level->value === 'restricted';
        }

        // Program Leader can access folders belonging to their led program (including program RAB/Evaluation)
        if ($folder->program && $folder->program->isLedBy($user)) {
            return in_array($requiredLevel, ['view', 'download', 'upload'], true);
        }

        // Private folders (restricted/confidential) REQUIRE explicit permission beyond PO/Board/ProgramLeader
        if ($folder->confidentiality_level->isPrivate()) {
            return false;
        }

        // For non-private folders, check project/program membership
        if ($folder->program) {
            return $folder->program->hasMember($user) && in_array($requiredLevel, ['view', 'download'], true);
        }

        if ($folder->project) {
            return $folder->project->hasMember($user) && in_array($requiredLevel, ['view', 'download'], true);
        }

        return $folder->confidentiality_level->value === 'public' && in_array($requiredLevel, ['view', 'download'], true);
    }

    public function canAccessDocument(User $user, Document $document, string $requiredLevel = 'view'): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($document->owner_id === $user->id) {
            return true;
        }

        // Explicit document-level permission overrides folder default
        $explicit = $this->findExplicitPermission($user, 'document', $document->id);
        if ($explicit !== null) {
            return $this->levelSatisfies($explicit, $requiredLevel);
        }

        // If the document itself is restricted/confidential, do NOT leak via parent folder
        if ($document->confidentiality_level->isPrivate()) {
            $folder = $document->folder;
            if ($folder?->project && $folder->project->project_officer_id === $user->id) {
                return true;
            }
            if ($folder?->program && $folder->program->isLedBy($user)) {
                return in_array($requiredLevel, ['view', 'download', 'upload'], true);
            }

            return false;
        }

        return $this->canAccessFolder($user, $document->folder, $requiredLevel);
    }

    private function findExplicitPermission(User $user, string $type, int $id): ?string
    {
        $userPerm = DocumentPermission::query()
            ->where('permissionable_type', $type)
            ->where('permissionable_id', $id)
            ->where('grantee_type', 'user')
            ->where('grantee_id', $user->id)
            ->first();

        if ($userPerm) {
            return $userPerm->access_level;
        }

        $roleIds = $user->roles()->pluck('id')->all();
        if ($roleIds === []) {
            return null;
        }

        $rolePerm = DocumentPermission::query()
            ->where('permissionable_type', $type)
            ->where('permissionable_id', $id)
            ->where('grantee_type', 'role')
            ->whereIn('grantee_id', $roleIds)
            ->first();

        return $rolePerm?->access_level;
    }

    private function levelSatisfies(string $granted, string $required): bool
    {
        $rank = [
            'none' => 0,
            'view' => 1,
            'download' => 2,
            'upload' => 3,
            'manage' => 4,
        ];

        return ($rank[$granted] ?? 0) >= ($rank[$required] ?? 1) && $granted !== 'none';
    }
}

<?php

namespace App\Domains\Document\Policies;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Document\Models\Document;
use App\Domains\Document\Services\DocumentAccessService;
use App\Models\User;

class DocumentPolicy
{
    public function __construct(private readonly DocumentAccessService $access) {}

    public function view(User $user, Document $document): bool
    {
        return $this->access->canAccessDocument($user, $document, 'view');
    }

    public function download(User $user, Document $document): bool
    {
        return $this->access->canAccessDocument($user, $document, 'download');
    }

    public function uploadVersion(User $user, Document $document): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value) || $document->owner_id === $user->id) {
            return true;
        }

        return $user->can('documents.upload')
            && $this->access->canAccessDocument($user, $document, 'upload');
    }
}

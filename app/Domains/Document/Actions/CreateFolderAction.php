<?php

namespace App\Domains\Document\Actions;

use App\Domains\Document\Enums\ConfidentialityLevel;
use App\Domains\Document\Models\Folder;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\Organization;
use App\Models\User;
use Illuminate\Support\Str;

class CreateFolderAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @param  array{name: string, parent_id?: ?int, project_id?: ?int, program_id?: ?int, confidentiality_level?: string}  $data
     */
    public function execute(User $actor, Organization $organization, array $data): Folder
    {
        $parent = isset($data['parent_id']) ? Folder::find($data['parent_id']) : null;

        $folder = Folder::create([
            'organization_id' => $organization->id,
            'project_id' => $data['project_id'] ?? $parent?->project_id,
            'program_id' => $data['program_id'] ?? $parent?->program_id,
            'parent_id' => $parent?->id,
            'name' => trim($data['name']),
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'confidentiality_level' => $data['confidentiality_level'] ?? ConfidentialityLevel::Internal->value,
            'is_system_folder' => false,
            'created_by' => $actor->id,
        ]);

        $this->auditLog->record(
            action: 'folder.created',
            actor: $actor,
            subject: $folder,
            description: "Created folder {$folder->name}",
            properties: ['confidentiality_level' => $folder->confidentiality_level->value],
        );

        return $folder;
    }
}

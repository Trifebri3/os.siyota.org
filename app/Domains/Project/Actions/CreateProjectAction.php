<?php

namespace App\Domains\Project\Actions;

use App\Domains\Document\Services\FolderProvisionerService;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\Organization;
use App\Domains\Project\Enums\ProjectStatus;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateProjectAction
{
    public function __construct(
        private readonly FolderProvisionerService $folderProvisioner,
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $actor, Organization $organization, array $data): Project
    {
        return DB::transaction(function () use ($actor, $organization, $data): Project {
            $project = Project::create([
                'organization_id' => $organization->id,
                'code' => Str::upper(trim((string) $data['code'])),
                'name' => trim((string) $data['name']),
                'description' => $data['description'] ?? null,
                'background' => $data['background'] ?? null,
                'objectives' => $data['objectives'] ?? null,
                'expected_outputs' => $data['expected_outputs'] ?? null,
                'expected_outcomes' => $data['expected_outcomes'] ?? null,
                'expected_impact' => $data['expected_impact'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'status' => $data['status'] ?? ProjectStatus::Planning->value,
                'project_officer_id' => $data['project_officer_id'] ?? $actor->id,
                'board_supervisor_id' => $data['board_supervisor_id'] ?? null,
                'total_budget' => $data['total_budget'] ?? 0,
                'target_beneficiaries' => $data['target_beneficiaries'] ?? 0,
                'carbon_baseline_kg' => $data['carbon_baseline_kg'] ?? null,
            ]);

            ProjectMember::firstOrCreate([
                'project_id' => $project->id,
                'user_id' => $project->project_officer_id,
            ], [
                'role_in_project' => 'project_officer',
                'joined_at' => now(),
            ]);

            $this->folderProvisioner->provisionForProject($project, $actor);

            $this->auditLog->record(
                action: 'project.created',
                actor: $actor,
                subject: $project,
                description: "Created project {$project->code} — {$project->name}",
                properties: ['code' => $project->code, 'status' => $project->status->value],
            );

            return $project;
        });
    }
}

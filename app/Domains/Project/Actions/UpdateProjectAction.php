<?php

namespace App\Domains\Project\Actions;

use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateProjectAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $actor, Project $project, array $data): Project
    {
        return DB::transaction(function () use ($actor, $project, $data): Project {
            $project->update([
                'name' => trim((string) $data['name']),
                'description' => $data['description'] ?? null,
                'background' => $data['background'] ?? null,
                'objectives' => $data['objectives'] ?? null,
                'expected_outputs' => $data['expected_outputs'] ?? null,
                'expected_outcomes' => $data['expected_outcomes'] ?? null,
                'expected_impact' => $data['expected_impact'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'status' => $data['status'] ?? $project->status->value,
                'board_supervisor_id' => $data['board_supervisor_id'] ?? $project->board_supervisor_id,
                'total_budget' => $data['total_budget'] ?? $project->total_budget,
                'target_beneficiaries' => $data['target_beneficiaries'] ?? $project->target_beneficiaries,
                'carbon_baseline_kg' => $data['carbon_baseline_kg'] ?? $project->carbon_baseline_kg,
            ]);

            $this->auditLog->record(
                action: 'project.updated',
                actor: $actor,
                subject: $project,
                description: "Updated project {$project->code} — {$project->name}",
                properties: ['status' => $project->status->value],
            );

            return $project->fresh();
        });
    }
}

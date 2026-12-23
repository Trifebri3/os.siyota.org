<?php

namespace App\Domains\Program\Actions;

use App\Domains\Document\Services\FolderProvisionerService;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Enums\ProgramStatus;
use App\Domains\Program\Models\Program;
use App\Domains\Program\Models\ProgramMember;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateProgramAction
{
    public function __construct(
        private readonly FolderProvisionerService $folderProvisioner,
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $actor, Project $project, array $data): Program
    {
        return DB::transaction(function () use ($actor, $project, $data): Program {
            $program = Program::create([
                'project_id' => $project->id,
                'code' => Str::upper(trim((string) $data['code'])),
                'name' => trim((string) $data['name']),
                'description' => $data['description'] ?? null,
                'objectives' => $data['objectives'] ?? null,
                'targets_summary' => $data['targets_summary'] ?? null,
                'program_leader_id' => $data['program_leader_id'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'budget_allocation' => $data['budget_allocation'] ?? 0,
                'progress_percent' => $data['progress_percent'] ?? 0,
                'status' => $data['status'] ?? ProgramStatus::Planning->value,
            ]);

            if ($program->program_leader_id) {
                ProgramMember::firstOrCreate([
                    'program_id' => $program->id,
                    'user_id' => $program->program_leader_id,
                ], [
                    'role_in_program' => 'program_leader',
                    'assigned_at' => now(),
                ]);

                ProjectMember::firstOrCreate([
                    'project_id' => $project->id,
                    'user_id' => $program->program_leader_id,
                ], [
                    'role_in_project' => 'program_leader',
                    'joined_at' => now(),
                ]);
            }

            $this->folderProvisioner->provisionForProgram($program->load('project'), $actor);

            $this->auditLog->record(
                action: 'program.created',
                actor: $actor,
                subject: $program,
                description: "Created program {$program->code} — {$program->name} in project {$project->code}",
                properties: [
                    'project_id' => $project->id,
                    'program_leader_id' => $program->program_leader_id,
                ],
            );

            return $program;
        });
    }
}

<?php

namespace App\Domains\Program\Actions;

use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Models\Program;
use App\Domains\Program\Models\ProgramMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateProgramAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $actor, Program $program, array $data): Program
    {
        return DB::transaction(function () use ($actor, $program, $data): Program {
            $program->update([
                'name' => trim((string) $data['name']),
                'description' => $data['description'] ?? null,
                'objectives' => $data['objectives'] ?? null,
                'targets_summary' => $data['targets_summary'] ?? null,
                'program_leader_id' => array_key_exists('program_leader_id', $data)
                    ? $data['program_leader_id']
                    : $program->program_leader_id,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'budget_allocation' => $data['budget_allocation'] ?? $program->budget_allocation,
                'progress_percent' => $data['progress_percent'] ?? $program->progress_percent,
                'status' => $data['status'] ?? $program->status->value,
            ]);

            if ($program->program_leader_id) {
                ProgramMember::firstOrCreate([
                    'program_id' => $program->id,
                    'user_id' => $program->program_leader_id,
                ], [
                    'role_in_program' => 'program_leader',
                    'assigned_at' => now(),
                ]);
            }

            $this->auditLog->record(
                action: 'program.updated',
                actor: $actor,
                subject: $program,
                description: "Updated program {$program->code} — {$program->name}",
                properties: ['progress_percent' => $program->progress_percent, 'status' => $program->status->value],
            );

            return $program->fresh();
        });
    }
}

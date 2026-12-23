<?php

namespace App\Http\Controllers\Roles\ProgramLeader;

use App\Domains\Program\Models\Program;
use App\Domains\Reporting\Models\Logbook;
use App\Domains\Task\Enums\TaskStatus;
use App\Domains\Task\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProgramLeaderDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $myPrograms = Program::where('program_leader_id', $user->id)
            ->with('project:id,code,name')
            ->withCount('members')
            ->latest()
            ->get();

        $programIds = $myPrograms->pluck('id');

        return Inertia::render('roles/program-leader/Dashboard', [
            'metrics' => [
                'assigned_programs' => $myPrograms->count(),
                'active_tasks' => Task::whereIn('program_id', $programIds)
                    ->where('status', '!=', TaskStatus::Completed->value)
                    ->count(),
                'pending_logbooks' => Logbook::whereIn('program_id', $programIds)
                    ->where('status', 'submitted')
                    ->count(),
                'team_members_total' => $myPrograms->sum('members_count'),
            ],
            'programs' => $myPrograms->map(fn ($p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'project_code' => $p->project?->code,
                'progress_percent' => (float) $p->progress_percent,
                'members_count' => $p->members_count,
                'status' => $p->status->label(),
            ]),
        ]);
    }
}

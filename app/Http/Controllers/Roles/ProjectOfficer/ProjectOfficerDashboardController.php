<?php

namespace App\Http\Controllers\Roles\ProjectOfficer;

use App\Domains\Carbon\Models\CarbonActivity;
use App\Domains\Finance\Models\ExpenseRequest;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Reporting\Models\ProgressReport;
use App\Domains\Task\Enums\TaskStatus;
use App\Domains\Task\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectOfficerDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $myProjects = Project::where('project_officer_id', $user->id)
            ->withCount('programs')
            ->latest()
            ->get(['id', 'code', 'name', 'status', 'publication_status']);

        $projectIds = $myProjects->pluck('id');

        $missingCarbon = $myProjects
            ->filter(fn ($p) => $p->status->value === 'active' && ! CarbonActivity::where('project_id', $p->id)->exists())
            ->pluck('code')
            ->values();

        return Inertia::render('roles/project-officer/Dashboard', [
            'metrics' => [
                'my_projects_count' => $myProjects->count(),
                'programs_count' => Program::whereIn('project_id', $projectIds)->count(),
                'pending_po_expenses' => ExpenseRequest::whereIn('project_id', $projectIds)
                    ->whereIn('status', ['submitted', 'under_po_review'])
                    ->count(),
                'pending_weekly_reports' => ProgressReport::whereIn('project_id', $projectIds)
                    ->where('report_type', 'weekly_program')
                    ->where('status', 'submitted')
                    ->count(),
                'overdue_tasks' => Task::whereIn('project_id', $projectIds)
                    ->whereNotNull('deadline')
                    ->where('deadline', '<', now())
                    ->where('status', '!=', TaskStatus::Completed->value)
                    ->count(),
                'projects_missing_carbon' => $missingCarbon,
            ],
            'projects' => $myProjects,
        ]);
    }
}

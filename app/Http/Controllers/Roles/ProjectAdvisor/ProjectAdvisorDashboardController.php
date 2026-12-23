<?php

namespace App\Http\Controllers\Roles\ProjectAdvisor;

use App\Domains\Governance\Models\AdvisorInstruction;
use App\Domains\Governance\Models\PoEvaluation;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectRisk;
use App\Domains\Reporting\Models\ProgressReport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectAdvisorDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $projects = Project::query()
            ->with(['projectOfficer:id,name'])
            ->withCount('programs')
            ->latest()
            ->get();

        $activePrograms = Program::where('status', 'active')->count();
        $activeInstructions = AdvisorInstruction::whereIn('status', ['open', 'in_progress', 'revision_required'])->count();
        $awaitingReview = AdvisorInstruction::where('status', 'under_review')->count();
        $overdueInstructions = AdvisorInstruction::whereNotNull('deadline')
            ->where('deadline', '<', now())
            ->where('status', '!=', 'completed')
            ->count();
        $reportsToReview = ProgressReport::where('status', 'submitted')->count();
        $openRisks = ProjectRisk::whereNotIn('status', ['resolved', 'closed'])->count();

        $latestEvaluation = PoEvaluation::with(['project:id,code,name', 'projectOfficer:id,name'])
            ->latest()
            ->first();

        return Inertia::render('roles/project-advisor/Dashboard', [
            'stats' => [
                'supervised_projects' => $projects->count(),
                'active_programs' => $activePrograms,
                'active_instructions' => $activeInstructions,
                'awaiting_review' => $awaitingReview,
                'overdue_instructions' => $overdueInstructions,
                'reports_to_review' => $reportsToReview,
                'open_risks' => $openRisks,
            ],
            'projects' => $projects->map(fn (Project $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'status_label' => $p->status->label(),
                'project_officer_name' => $p->projectOfficer?->name ?? 'Belum ditunjuk',
                'programs_count' => $p->programs_count,
                'start_date' => $p->start_date?->format('d M Y'),
                'end_date' => $p->end_date?->format('d M Y'),
            ]),
            'latestEvaluation' => $latestEvaluation ? [
                'id' => $latestEvaluation->id,
                'project_name' => $latestEvaluation->project?->name,
                'po_name' => $latestEvaluation->projectOfficer?->name,
                'period_label' => $latestEvaluation->period_label,
                'weighted_score' => (float) $latestEvaluation->weighted_score,
            ] : null,
        ]);
    }
}

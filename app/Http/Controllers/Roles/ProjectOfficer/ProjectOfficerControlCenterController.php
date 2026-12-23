<?php

namespace App\Http\Controllers\Roles\ProjectOfficer;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Finance\Models\ExpenseRequest;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectRisk;
use App\Domains\Reporting\Models\ProgressReport;
use App\Domains\Task\Enums\TaskStatus;
use App\Domains\Task\Models\Task;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectOfficerControlCenterController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $projects = Project::query()
            ->when($user->hasRole(RoleName::ProjectOfficer->value), fn ($q) => $q->where('project_officer_id', $user->id))
            ->get(['id', 'code', 'name', 'status', 'total_budget']);

        $projectIds = $projects->pluck('id')->all();

        $programs = Program::query()
            ->with(['project:id,code,name', 'leader:id,name'])
            ->withCount([
                'tasks as overdue_tasks_count' => fn ($q) => $q
                    ->whereNotNull('deadline')
                    ->where('deadline', '<', now())
                    ->where('status', '!=', TaskStatus::Completed->value),
                'members',
            ])
            ->whereIn('project_id', $projectIds)
            ->get();

        $pendingApprovals = ExpenseRequest::query()
            ->with(['project:id,code,name', 'program:id,code,name', 'requester:id,name'])
            ->whereIn('project_id', $projectIds)
            ->whereIn('status', ['submitted', 'under_po_review'])
            ->latest()
            ->limit(10)
            ->get();

        $reportsToReview = ProgressReport::query()
            ->with(['project:id,code,name', 'program:id,code,name', 'author:id,name'])
            ->whereIn('project_id', $projectIds)
            ->where('status', 'submitted')
            ->latest()
            ->limit(10)
            ->get();

        $overdueTasksCount = Task::whereIn('project_id', $projectIds)
            ->whereNotNull('deadline')
            ->where('deadline', '<', now())
            ->where('status', '!=', TaskStatus::Completed->value)
            ->count();

        $openRisks = ProjectRisk::query()
            ->with(['project:id,code,name', 'program:id,code,name', 'pic:id,name'])
            ->whereIn('project_id', $projectIds)
            ->whereNotIn('status', ['resolved', 'closed'])
            ->orderByRaw("CASE urgency WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->limit(10)
            ->get();

        $programMatrix = $programs->map(function (Program $p) {
            $health = $p->status->value === 'completed'
                ? 'Completed'
                : (($p->overdue_tasks_count > 0 || $p->progress_percent < 50) ? 'At Risk' : 'On Track');

            return [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'project_code' => $p->project?->code,
                'leader_name' => $p->leader?->name ?? 'Belum ditunjuk',
                'members_count' => $p->members_count,
                'progress_percent' => (float) $p->progress_percent,
                'overdue_tasks_count' => $p->overdue_tasks_count,
                'health' => $health,
            ];
        })->values();

        return Inertia::render('roles/project-officer/ControlCenter', [
            'metrics' => [
                'active_programs' => $programs->where('status', '!=', 'completed')->count(),
                'pending_approvals' => $pendingApprovals->count(),
                'overdue_tasks' => $overdueTasksCount,
                'reports_to_review' => $reportsToReview->count(),
                'open_risks' => $openRisks->count(),
            ],
            'programMatrix' => $programMatrix,
            'pendingApprovals' => $pendingApprovals->map(fn ($er) => [
                'id' => $er->id,
                'request_number' => $er->request_number,
                'title' => $er->title,
                'requester_name' => $er->requester?->name,
                'program_name' => $er->program?->name,
                'total_amount' => (float) $er->total_amount,
                'status' => $er->status,
            ]),
            'reportsToReview' => $reportsToReview->map(fn ($r) => [
                'id' => $r->id,
                'title' => $r->title,
                'report_type' => $r->report_type,
                'author_name' => $r->author?->name,
                'program_name' => $r->program?->name,
                'created_at' => $r->created_at?->toIso8601String(),
            ]),
            'openRisks' => $openRisks->map(fn ($rk) => [
                'id' => $rk->id,
                'title' => $rk->title,
                'category' => $rk->category,
                'urgency' => $rk->urgency,
                'status' => $rk->status,
                'program_name' => $rk->program?->name,
                'pic_name' => $rk->pic?->name ?? 'Belum ditentukan',
            ]),
        ]);
    }

    public function risks(Request $request): Response
    {
        $user = $request->user();

        $projects = Project::query()
            ->when($user->hasRole(RoleName::ProjectOfficer->value), fn ($q) => $q->where('project_officer_id', $user->id))
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $projectIds = $projects->pluck('id')->all();

        $programs = Program::query()
            ->whereIn('project_id', $projectIds)
            ->orderBy('name')
            ->get(['id', 'project_id', 'code', 'name']);

        $risks = ProjectRisk::query()
            ->with(['project:id,code,name', 'program:id,code,name', 'pic:id,name', 'reporter:id,name'])
            ->whereIn('project_id', $projectIds)
            ->latest()
            ->get()
            ->map(fn (ProjectRisk $rk) => [
                'id' => $rk->id,
                'project_code' => $rk->project?->code,
                'project_name' => $rk->project?->name,
                'program_name' => $rk->program?->name,
                'category' => $rk->category,
                'title' => $rk->title,
                'description' => $rk->description,
                'urgency' => $rk->urgency,
                'status' => $rk->status,
                'mitigation_plan' => $rk->mitigation_plan,
                'pic_name' => $rk->pic?->name ?? 'Belum ditentukan',
                'reporter_name' => $rk->reporter?->name ?? 'Anggota',
                'created_at' => $rk->created_at?->toIso8601String(),
            ]);

        return Inertia::render('roles/project-officer/Risks', [
            'risks' => $risks,
            'projects' => $projects,
            'programs' => $programs,
            'users' => User::where('membership_status', MembershipStatus::Active->value)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeRisk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'category' => ['required', Rule::in([
                'program_delay', 'volunteer_shortage', 'coordination', 'technical',
                'budget', 'safety', 'procurement', 'target_mismatch',
            ])],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'urgency' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'mitigation_plan' => ['nullable', 'string', 'max:3000'],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $risk = ProjectRisk::create([
            ...$validated,
            'status' => 'open',
            'reported_by' => $request->user()->id,
        ]);

        $this->auditLog->record(
            action: 'project_risk.created',
            actor: $request->user(),
            subject: $risk,
            description: "Mencatat risiko proyek ({$risk->urgency}): {$risk->title}",
        );

        return back()->with('success', 'Risiko & kendala proyek berhasil dicatat.');
    }

    public function updateRiskStatus(Request $request, ProjectRisk $risk): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'under_assessment', 'mitigating', 'escalated', 'resolved', 'closed'])],
            'mitigation_plan' => ['nullable', 'string', 'max:3000'],
        ]);

        $oldStatus = $risk->status;
        $risk->update([
            'status' => $validated['status'],
            'mitigation_plan' => $validated['mitigation_plan'] ?? $risk->mitigation_plan,
            'resolved_at' => in_array($validated['status'], ['resolved', 'closed'], true) ? now() : null,
        ]);

        $this->auditLog->record(
            action: 'project_risk.status_updated',
            actor: $request->user(),
            subject: $risk,
            description: "Mengubah status risiko {$risk->title}: {$oldStatus} → {$risk->status}",
        );

        return back()->with('success', 'Status risiko proyek berhasil diperbarui.');
    }
}

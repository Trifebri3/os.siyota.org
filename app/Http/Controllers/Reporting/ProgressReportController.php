<?php

namespace App\Http\Controllers\Reporting;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Models\ApprovalHistory;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Reporting\Models\ProgressReport;
use App\Domains\Reporting\Models\ReportReview;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProgressReportController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $query = ProgressReport::query()
            ->with(['project:id,code,name', 'program:id,code,name', 'author:id,name', 'reviews.reviewer:id,name']);

        if ($user->hasRole(RoleName::Volunteer->value)) {
            $query->where('author_id', $user->id);
        } elseif ($user->hasRole(RoleName::ProgramLeader->value)) {
            $query->where(function ($q) use ($user) {
                $q->where('author_id', $user->id)
                    ->orWhereHas('program', fn ($p) => $p->where('program_leader_id', $user->id));
            });
        }

        $reports = $query
            ->latest()
            ->limit(40)
            ->get()
            ->map(function (ProgressReport $r) use ($user) {
                $isPlForReport = $user->hasRole(RoleName::ProgramLeader->value)
                    && $r->program !== null
                    && $r->program->isLedBy($user);

                $canApprove = $r->status !== 'approved' && (
                    (in_array($r->report_type, ['individual_activity', 'event_report'], true) && ($user->can('reports.weekly.approve') || $isPlForReport))
                    || ($r->report_type === 'weekly_program' && $user->can('reports.weekly.approve'))
                    || ($r->report_type === 'monthly_project' && $user->can('reports.monthly.approve'))
                );

                return [
                    'id' => $r->id,
                    'report_type' => $r->report_type,
                    'title' => $r->title,
                    'period_start' => $r->period_start->format('Y-m-d'),
                    'period_end' => $r->period_end->format('Y-m-d'),
                    'project_name' => $r->project?->name,
                    'program_name' => $r->program?->name,
                    'author_name' => $r->author?->name,
                    'status' => $r->status,
                    'approved_at' => $r->approved_at?->toIso8601String(),
                    'structured_data' => $r->structured_data,
                    'latest_feedback' => $r->reviews->first()?->feedback,
                    'can_approve' => $canApprove,
                ];
            });

        return Inertia::render('Reports/ProgressReports', [
            'reports' => $reports,
            'canSubmitIndividual' => $user->can('reports.individual.submit'),
            'canSubmitWeekly' => $user->can('reports.weekly.submit'),
            'canSubmitMonthly' => $user->can('reports.monthly.submit'),
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'programs' => Program::orderBy('name')->get(['id', 'project_id', 'code', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'report_type' => ['required', Rule::in(['individual_activity', 'event_report', 'weekly_program', 'monthly_project'])],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string'],
            'achievements' => ['nullable', 'string'],
            'challenges' => ['nullable', 'string'],
            'follow_up_plan' => ['nullable', 'string'],
        ]);

        if (in_array($validated['report_type'], ['individual_activity', 'event_report'], true)) {
            abort_unless($request->user()->can('reports.individual.submit') || $request->user()->can('reports.weekly.submit'), 403);
        } elseif ($validated['report_type'] === 'weekly_program') {
            abort_unless($request->user()->can('reports.weekly.submit'), 403);
        } else {
            abort_unless($request->user()->can('reports.monthly.submit'), 403);
        }

        $report = ProgressReport::create([
            'report_type' => $validated['report_type'],
            'project_id' => $validated['project_id'],
            'program_id' => $validated['program_id'] ?? null,
            'author_id' => $request->user()->id,
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'title' => $validated['title'],
            'structured_data' => [
                'summary' => $validated['summary'],
                'achievements' => $validated['achievements'] ?? '',
                'challenges' => $validated['challenges'] ?? '',
                'follow_up_plan' => $validated['follow_up_plan'] ?? '',
            ],
            'status' => 'submitted',
        ]);

        $this->auditLog->record(
            action: 'report.submitted',
            actor: $request->user(),
            subject: $report,
            description: "Submitted {$report->report_type}: {$report->title}",
        );

        return back()->with('success', 'Progress report submitted for review.');
    }

    public function review(Request $request, ProgressReport $report): RedirectResponse
    {
        $user = $request->user();
        $isPlForIndividual = $user->hasRole(RoleName::ProgramLeader->value)
            && in_array($report->report_type, ['individual_activity', 'event_report'], true)
            && $report->program !== null
            && $report->program->isLedBy($user);

        $requiredPerm = $report->report_type === 'monthly_project'
            ? 'reports.monthly.approve'
            : 'reports.weekly.approve';

        abort_unless($user->can($requiredPerm) || $isPlForIndividual, 403);
        abort_if($report->status === 'approved', 422, 'Approved reports are immutable.');

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'revision_required'])],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $report, $validated) {
            $oldStatus = $report->status;
            $newStatus = $validated['decision'];

            $report->update([
                'status' => $newStatus,
                'approved_at' => $newStatus === 'approved' ? now() : null,
            ]);

            ReportReview::create([
                'reviewable_type' => $report->getMorphClass(),
                'reviewable_id' => $report->id,
                'reviewer_id' => $request->user()->id,
                'decision' => $newStatus,
                'feedback' => $validated['feedback'] ?? null,
                'reviewed_at' => now(),
            ]);

            ApprovalHistory::create([
                'approvable_type' => $report->getMorphClass(),
                'approvable_id' => $report->id,
                'actor_id' => $request->user()->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'decision' => $newStatus,
                'notes' => $validated['feedback'] ?? null,
                'acted_at' => now(),
            ]);

            $this->auditLog->record(
                action: "report.{$newStatus}",
                actor: $request->user(),
                subject: $report,
                description: "Report {$report->title} marked as {$newStatus}",
            );
        });

        return back()->with('success', 'Report review recorded.');
    }
}

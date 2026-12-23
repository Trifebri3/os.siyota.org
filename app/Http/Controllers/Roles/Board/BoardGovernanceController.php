<?php

namespace App\Http\Controllers\Roles\Board;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ExpenseRequest;
use App\Domains\Finance\Models\ProjectBudget;
use App\Domains\Governance\Models\AdvisorEvaluation;
use App\Domains\Governance\Models\BoardDecision;
use App\Domains\Governance\Models\BoardMandate;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectRisk;
use App\Domains\Reporting\Models\ProgressReport;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BoardGovernanceController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function controlCenter(): Response
    {
        $activeProjects = Project::whereIn('status', ['active', 'planning', 'preparation'])->count();
        $totalPrograms = Program::count();
        $pendingBoardExpenses = ExpenseRequest::with(['project:id,code,name', 'requester:id,name'])
            ->where('status', 'pending_board_approval')
            ->latest()
            ->limit(10)
            ->get();

        $strategicRisks = ProjectRisk::with(['project:id,code,name', 'pic:id,name'])
            ->where(function ($q) {
                $q->where('status', 'escalated')
                    ->orWhereIn('urgency', ['high', 'critical']);
            })
            ->whereNotIn('status', ['resolved', 'closed'])
            ->latest()
            ->limit(10)
            ->get();

        $reportsToReview = ProgressReport::with(['project:id,code,name', 'author:id,name'])
            ->where('report_type', 'monthly_project')
            ->where('status', 'submitted')
            ->latest()
            ->limit(10)
            ->get();

        $activeMandates = BoardMandate::with(['project:id,code,name', 'recipient:id,name'])
            ->whereIn('status', ['active', 'in_progress'])
            ->latest()
            ->limit(8)
            ->get();

        $approvedBudget = (float) ProjectBudget::where('status', 'approved')->sum('approved_amount');
        $actualExpenditure = (float) Expense::sum('actual_amount');

        $leadershipCounts = [
            'advisors' => User::role(RoleName::ProjectAdvisor->value)->count(),
            'project_officers' => User::role(RoleName::ProjectOfficer->value)->count(),
            'project_leaders' => User::role(RoleName::ProgramLeader->value)->count(),
            'volunteers' => User::role(RoleName::Volunteer->value)->count(),
        ];

        return Inertia::render('roles/board/ControlCenter', [
            'metrics' => [
                'active_projects' => $activeProjects,
                'total_programs' => $totalPrograms,
                'pending_decisions' => $pendingBoardExpenses->count() + $reportsToReview->count(),
                'strategic_risks' => $strategicRisks->count(),
                'reports_to_review' => $reportsToReview->count(),
                'approved_budget' => $approvedBudget,
                'actual_expenditure' => $actualExpenditure,
            ],
            'leadershipCounts' => $leadershipCounts,
            'pendingBoardExpenses' => $pendingBoardExpenses->map(fn ($e) => [
                'id' => $e->id,
                'request_number' => $e->request_number,
                'title' => $e->title,
                'project_code' => $e->project?->code,
                'requester_name' => $e->requester?->name,
                'total_amount' => (float) $e->total_amount,
            ]),
            'strategicRisks' => $strategicRisks->map(fn ($r) => [
                'id' => $r->id,
                'title' => $r->title,
                'urgency' => $r->urgency,
                'status' => $r->status,
                'project_code' => $r->project?->code,
                'pic_name' => $r->pic?->name ?? 'Belum ditentukan',
            ]),
            'reportsToReview' => $reportsToReview->map(fn ($rep) => [
                'id' => $rep->id,
                'title' => $rep->title,
                'project_code' => $rep->project?->code,
                'author_name' => $rep->author?->name,
                'created_at' => $rep->created_at?->toIso8601String(),
            ]),
            'activeMandates' => $activeMandates->map(fn ($m) => [
                'id' => $m->id,
                'mandate_number' => $m->mandate_number,
                'title' => $m->title,
                'recipient_name' => $m->recipient?->name,
                'project_code' => $m->project?->code,
                'deadline' => $m->deadline?->format('d M Y'),
                'status' => $m->status,
            ]),
        ]);
    }

    public function decisions(): Response
    {
        $decisions = BoardDecision::with(['pic:id,name', 'recorder:id,name'])
            ->latest('decision_date')
            ->latest()
            ->get()
            ->map(fn (BoardDecision $d) => [
                'id' => $d->id,
                'decision_number' => $d->decision_number,
                'decision_date' => $d->decision_date->format('d M Y'),
                'topic' => $d->topic,
                'resolution' => $d->resolution,
                'votes_for' => $d->votes_for,
                'votes_against' => $d->votes_against,
                'votes_abstain' => $d->votes_abstain,
                'dissenting_opinion' => $d->dissenting_opinion,
                'pic_name' => $d->pic?->name ?? 'Belum ditentukan',
                'deadline' => $d->deadline?->format('d M Y'),
                'status' => $d->status,
                'recorder_name' => $d->recorder?->name,
            ]);

        $mandates = BoardMandate::with(['project:id,code,name', 'recipient:id,name', 'issuer:id,name'])
            ->latest()
            ->get()
            ->map(fn (BoardMandate $m) => [
                'id' => $m->id,
                'mandate_number' => $m->mandate_number,
                'project_code' => $m->project?->code,
                'recipient_name' => $m->recipient?->name,
                'title' => $m->title,
                'basis' => $m->basis,
                'scope' => $m->scope,
                'target_output' => $m->target_output,
                'deadline' => $m->deadline?->format('d M Y'),
                'status' => $m->status,
                'issuer_name' => $m->issuer?->name,
            ]);

        return Inertia::render('roles/board/Decisions', [
            'decisions' => $decisions,
            'mandates' => $mandates,
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'recipients' => User::where('membership_status', MembershipStatus::Active->value)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', [RoleName::ProjectAdvisor->value, RoleName::ProjectOfficer->value]))
                ->orderBy('name')
                ->get(['id', 'name']),
            'users' => User::where('membership_status', MembershipStatus::Active->value)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeDecision(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'decision_date' => ['required', 'date'],
            'topic' => ['required', 'string', 'max:255'],
            'resolution' => ['required', 'string', 'max:4000'],
            'votes_for' => ['required', 'integer', 'min:0', 'max:100'],
            'votes_against' => ['required', 'integer', 'min:0', 'max:100'],
            'votes_abstain' => ['required', 'integer', 'min:0', 'max:100'],
            'dissenting_opinion' => ['nullable', 'string', 'max:2000'],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'deadline' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['pending_vote', 'approved', 'rejected', 'in_progress', 'implemented'])],
        ]);

        $number = 'DEC-'.now()->format('Y').'-'.str_pad((string) (BoardDecision::count() + 1), 3, '0', STR_PAD_LEFT);

        $decision = BoardDecision::create([
            ...$validated,
            'decision_number' => $number,
            'recorded_by' => $request->user()->id,
        ]);

        $this->auditLog->record(
            action: 'board.decision_recorded',
            actor: $request->user(),
            subject: $decision,
            description: "Keputusan Board {$decision->decision_number}: {$decision->topic}",
        );

        return back()->with('success', "Keputusan Board {$decision->decision_number} berhasil dicatat.");
    }

    public function updateDecisionStatus(Request $request, BoardDecision $decision): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending_vote', 'approved', 'rejected', 'in_progress', 'implemented'])],
        ]);

        $decision->update(['status' => $validated['status']]);

        $this->auditLog->record(
            action: 'board.decision_status_updated',
            actor: $request->user(),
            subject: $decision,
            description: "Status keputusan {$decision->decision_number} diubah menjadi {$decision->status}",
        );

        return back()->with('success', 'Status keputusan Board diperbarui.');
    }

    public function storeMandate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'recipient_user_id' => ['required', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'basis' => ['required', 'string', 'max:2000'],
            'scope' => ['required', 'string', 'max:2000'],
            'target_output' => ['required', 'string', 'max:2000'],
            'deadline' => ['nullable', 'date'],
        ]);

        $number = 'MND-'.now()->format('Y').'-'.str_pad((string) (BoardMandate::count() + 1), 3, '0', STR_PAD_LEFT);

        $mandate = BoardMandate::create([
            ...$validated,
            'mandate_number' => $number,
            'status' => 'active',
            'issued_by' => $request->user()->id,
        ]);

        $this->auditLog->record(
            action: 'board.mandate_issued',
            actor: $request->user(),
            subject: $mandate,
            description: "Mandat Board {$mandate->mandate_number} diterbitkan: {$mandate->title}",
        );

        return back()->with('success', "Mandat resmi Board {$mandate->mandate_number} berhasil diterbitkan.");
    }

    public function updateMandateStatus(Request $request, BoardMandate $mandate): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'in_progress', 'completed', 'revoked'])],
        ]);

        $mandate->update(['status' => $validated['status']]);

        return back()->with('success', 'Status mandat Board diperbarui.');
    }

    public function advisorEvaluations(): Response
    {
        $evaluations = AdvisorEvaluation::with(['advisor:id,name', 'evaluator:id,name'])
            ->latest()
            ->get()
            ->map(fn (AdvisorEvaluation $e) => [
                'id' => $e->id,
                'advisor_name' => $e->advisor?->name,
                'evaluator_name' => $e->evaluator?->name,
                'period_label' => $e->period_label,
                'scores' => $e->scores,
                'weighted_score' => (float) $e->weighted_score,
                'strengths' => $e->strengths,
                'recommendations' => $e->recommendations,
                'advisor_response' => $e->advisor_response,
                'created_at' => $e->created_at?->toIso8601String(),
            ]);

        return Inertia::render('roles/board/AdvisorEvaluations', [
            'evaluations' => $evaluations,
            'advisors' => User::role(RoleName::ProjectAdvisor->value)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeAdvisorEvaluation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'advisor_id' => ['required', 'integer', 'exists:users,id'],
            'period_label' => ['required', 'string', 'max:80'],
            'scores' => ['required', 'array'],
            'scores.oversight_quality' => ['required', 'integer', 'min:1', 'max:5'],
            'scores.strategic_direction' => ['required', 'integer', 'min:1', 'max:5'],
            'scores.evaluation_quality' => ['required', 'integer', 'min:1', 'max:5'],
            'scores.problem_resolution' => ['required', 'integer', 'min:1', 'max:5'],
            'scores.communication' => ['required', 'integer', 'min:1', 'max:5'],
            'scores.accountability' => ['required', 'integer', 'min:1', 'max:5'],
            'strengths' => ['nullable', 'string', 'max:2000'],
            'recommendations' => ['nullable', 'string', 'max:2000'],
        ]);

        $weighted = AdvisorEvaluation::calculateWeightedScore($validated['scores']);

        $evaluation = AdvisorEvaluation::create([
            'advisor_id' => $validated['advisor_id'],
            'evaluated_by' => $request->user()->id,
            'period_label' => $validated['period_label'],
            'scores' => $validated['scores'],
            'weighted_score' => $weighted,
            'strengths' => $validated['strengths'] ?? null,
            'recommendations' => $validated['recommendations'] ?? null,
        ]);

        $this->auditLog->record(
            action: 'board.advisor_evaluated',
            actor: $request->user(),
            subject: $evaluation,
            description: "Board mengevaluasi Project Advisor ({$evaluation->period_label}) — Skor: {$weighted}/100",
        );

        return back()->with('success', "Evaluasi Project Advisor berhasil disimpan (Skor: {$weighted}/100).");
    }
}

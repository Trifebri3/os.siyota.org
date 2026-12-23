<?php

namespace App\Http\Controllers\Roles\ProjectAdvisor;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Models\AdvisorInstruction;
use App\Domains\Governance\Models\PoEvaluation;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectAdvisorActionCenterController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isAdvisor = $user->hasAnyRole([RoleName::ProjectAdvisor->value, RoleName::SuperAdmin->value, RoleName::Board->value]);

        $query = AdvisorInstruction::query()
            ->with(['project:id,code,name', 'advisor:id,name', 'projectOfficer:id,name'])
            ->latest();

        if ($user->hasRole(RoleName::ProjectOfficer->value)) {
            $query->where('project_officer_id', $user->id);
        }

        $items = $query->get();

        $projects = Project::with('projectOfficer:id,name')->orderBy('name')->get(['id', 'code', 'name', 'project_officer_id']);
        $projectOfficers = User::role(RoleName::ProjectOfficer->value)->orderBy('name')->get(['id', 'name']);

        return Inertia::render('roles/project-advisor/ActionCenter', [
            'metrics' => [
                'active' => $items->whereIn('status', ['open', 'in_progress', 'revision_required'])->count(),
                'awaiting_review' => $items->where('status', 'under_review')->count(),
                'completed' => $items->where('status', 'completed')->count(),
                'overdue' => $items->filter(fn ($i) => $i->isOverdue())->count(),
            ],
            'instructions' => $items->map(fn (AdvisorInstruction $i) => [
                'id' => $i->id,
                'project_code' => $i->project?->code,
                'project_name' => $i->project?->name,
                'advisor_name' => $i->advisor?->name,
                'po_name' => $i->projectOfficer?->name,
                'type' => $i->type,
                'recommendation_code' => $i->recommendation_code,
                'title' => $i->title,
                'description' => $i->description,
                'expected_output' => $i->expected_output,
                'priority' => $i->priority,
                'deadline' => $i->deadline?->toIso8601String(),
                'is_overdue' => $i->isOverdue(),
                'status' => $i->status,
                'po_response' => $i->po_response,
                'capacity_warning' => $i->capacity_warning,
                'advisor_feedback' => $i->advisor_feedback,
                'created_at' => $i->created_at?->toIso8601String(),
            ]),
            'projects' => $projects,
            'projectOfficers' => $projectOfficers,
            'canCreate' => $isAdvisor,
            'canRespond' => $user->hasRole(RoleName::ProjectOfficer->value),
        ]);
    }

    public function storeInstruction(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('advisor.directions.manage'), 403);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'project_officer_id' => ['required', 'integer', 'exists:users,id'],
            'type' => ['required', Rule::in(['instruction', 'additional_task', 'evaluation_action', 'closing_recommendation'])],
            'recommendation_code' => ['nullable', Rule::in(['continue', 'improve', 'restructure', 'escalate', 'close'])],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:4000'],
            'expected_output' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'deadline' => ['nullable', 'date'],
        ]);

        $instruction = AdvisorInstruction::create([
            ...$validated,
            'advisor_id' => $request->user()->id,
            'status' => 'open',
        ]);

        $this->auditLog->record(
            action: 'advisor.instruction_created',
            actor: $request->user(),
            subject: $instruction,
            description: "Project Advisor mengirim {$instruction->type}: {$instruction->title}",
        );

        return back()->with('success', 'Arahan / tugas tambahan Project Advisor berhasil dikirim ke Project Officer.');
    }

    public function reviewInstruction(Request $request, AdvisorInstruction $instruction): RedirectResponse
    {
        abort_unless($request->user()->can('advisor.directions.manage'), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'under_review', 'revision_required', 'completed'])],
            'advisor_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $instruction->update([
            'status' => $validated['status'],
            'advisor_feedback' => $validated['advisor_feedback'] ?? $instruction->advisor_feedback,
            'completed_at' => $validated['status'] === 'completed' ? now() : null,
        ]);

        $this->auditLog->record(
            action: 'advisor.instruction_reviewed',
            actor: $request->user(),
            subject: $instruction,
            description: "Project Advisor memperbarui status instruksi {$instruction->title} menjadi {$instruction->status}",
        );

        return back()->with('success', 'Status tindak lanjut berhasil diperbarui.');
    }

    public function poRespondInstruction(Request $request, AdvisorInstruction $instruction): RedirectResponse
    {
        abort_unless($instruction->project_officer_id === $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['in_progress', 'under_review'])],
            'po_response' => ['required', 'string', 'max:3000'],
            'capacity_warning' => ['nullable', 'boolean'],
        ]);

        $instruction->update([
            'status' => $validated['status'],
            'po_response' => $validated['po_response'],
            'capacity_warning' => (bool) ($validated['capacity_warning'] ?? false),
        ]);

        $this->auditLog->record(
            action: 'advisor.instruction_po_responded',
            actor: $request->user(),
            subject: $instruction,
            description: "PO memberikan tanggapan atas arahan Advisor: {$instruction->title}",
        );

        return back()->with('success', 'Tanggapan & progres PO berhasil dikirim ke Project Advisor.');
    }

    public function evaluations(Request $request): Response
    {
        $user = $request->user();
        $isAdvisor = $user->can('advisor.evaluations.manage');

        $query = PoEvaluation::query()
            ->with(['project:id,code,name', 'advisor:id,name', 'projectOfficer:id,name'])
            ->latest();

        if ($user->hasRole(RoleName::ProjectOfficer->value)) {
            $query->where('project_officer_id', $user->id);
        }

        return Inertia::render('roles/project-advisor/PoEvaluations', [
            'evaluations' => $query->get()->map(fn (PoEvaluation $e) => [
                'id' => $e->id,
                'project_code' => $e->project?->code,
                'project_name' => $e->project?->name,
                'advisor_name' => $e->advisor?->name,
                'po_name' => $e->projectOfficer?->name,
                'period_label' => $e->period_label,
                'scores' => $e->scores,
                'weighted_score' => (float) $e->weighted_score,
                'strengths' => $e->strengths,
                'recommendations' => $e->recommendations,
                'po_response' => $e->po_response,
                'po_responded_at' => $e->po_responded_at?->toIso8601String(),
                'created_at' => $e->created_at?->toIso8601String(),
            ]),
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name', 'project_officer_id']),
            'projectOfficers' => User::role(RoleName::ProjectOfficer->value)->orderBy('name')->get(['id', 'name']),
            'canCreate' => $isAdvisor,
            'canRespond' => $user->hasRole(RoleName::ProjectOfficer->value),
        ]);
    }

    public function storeEvaluation(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('advisor.evaluations.manage'), 403);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'project_officer_id' => ['required', 'integer', 'exists:users,id'],
            'period_label' => ['required', 'string', 'max:80'],
            'scores' => ['required', 'array'],
            'scores.planning' => ['required', 'integer', 'min:1', 'max:5'],
            'scores.leadership' => ['required', 'integer', 'min:1', 'max:5'],
            'scores.communication' => ['required', 'integer', 'min:1', 'max:5'],
            'scores.responsibility' => ['required', 'integer', 'min:1', 'max:5'],
            'scores.problem_solving' => ['required', 'integer', 'min:1', 'max:5'],
            'scores.reporting' => ['required', 'integer', 'min:1', 'max:5'],
            'strengths' => ['nullable', 'string', 'max:2000'],
            'recommendations' => ['nullable', 'string', 'max:2000'],
        ]);

        $weighted = PoEvaluation::calculateWeightedScore($validated['scores']);

        $evaluation = PoEvaluation::create([
            'project_id' => $validated['project_id'],
            'advisor_id' => $request->user()->id,
            'project_officer_id' => $validated['project_officer_id'],
            'period_label' => $validated['period_label'],
            'scores' => $validated['scores'],
            'weighted_score' => $weighted,
            'strengths' => $validated['strengths'] ?? null,
            'recommendations' => $validated['recommendations'] ?? null,
        ]);

        $this->auditLog->record(
            action: 'advisor.po_evaluated',
            actor: $request->user(),
            subject: $evaluation,
            description: "Evaluasi kinerja PO periode {$evaluation->period_label} — Skor: {$weighted}/100",
        );

        return back()->with('success', "Evaluasi Project Officer berhasil disimpan (Skor Tertimbang: {$weighted}/100).");
    }

    public function poRespondEvaluation(Request $request, PoEvaluation $evaluation): RedirectResponse
    {
        // PO tidak dapat mengubah skor evaluasi, hanya memberikan tanggapan/rencana perbaikan
        abort_unless($evaluation->project_officer_id === $request->user()->id, 403);

        $validated = $request->validate([
            'po_response' => ['required', 'string', 'max:3000'],
        ]);

        $evaluation->update([
            'po_response' => $validated['po_response'],
            'po_responded_at' => now(),
        ]);

        return back()->with('success', 'Tanggapan & rencana perbaikan PO berhasil dicatat.');
    }
}

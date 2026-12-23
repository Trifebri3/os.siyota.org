<?php

namespace App\Http\Controllers\Carbon;

use App\Domains\Carbon\Models\CarbonActivity;
use App\Domains\Carbon\Models\CarbonCalculation;
use App\Domains\Carbon\Models\CarbonVerification;
use App\Domains\Carbon\Models\EmissionFactor;
use App\Domains\Carbon\Services\CarbonCalculatorService;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CarbonController extends Controller
{
    public function __construct(
        private readonly CarbonCalculatorService $calculator,
        private readonly AuditLogService $auditLog,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->can('carbon.manage') || $user->can('carbon.verify'), 403);

        $projectId = $request->filled('project_id') ? $request->integer('project_id') : null;
        $summary = $this->calculator->summarize($projectId);

        $activities = CarbonActivity::query()
            ->with(['project:id,code,name', 'emissionFactor:id,name,category,scope_type,source,reference_year', 'calculation', 'responsibleOfficer:id,name'])
            ->when($projectId !== null, fn ($q) => $q->where('project_id', $projectId))
            ->latest('activity_date')
            ->limit(50)
            ->get()
            ->map(fn (CarbonActivity $a) => [
                'id' => $a->id,
                'project_code' => $a->project?->code,
                'activity_date' => $a->activity_date->format('Y-m-d'),
                'factor_name' => $a->emissionFactor?->name,
                'category' => $a->emissionFactor?->category,
                'scope_type' => $a->calculation?->scope_type ?? $a->emissionFactor?->scope_type,
                'source' => $a->emissionFactor?->source,
                'reference_year' => $a->emissionFactor?->reference_year,
                'quantity' => (float) $a->quantity,
                'unit' => $a->unit,
                'co2e_kg' => (float) ($a->calculation?->co2e_kg ?? 0),
                'co2e_tonnes' => (float) ($a->calculation?->co2e_tonnes ?? 0),
                'verification_status' => $a->verification_status,
                'officer_name' => $a->responsibleOfficer?->name,
                'can_verify' => $user->can('carbon.verify') && $a->verification_status !== 'verified',
            ]);

        // Completeness warnings for active projects missing carbon records
        $projectsMissingCarbon = Project::query()
            ->where('status', 'active')
            ->whereDoesntHave('folders', fn ($q) => $q->where('id', -1)) // keep simple query
            ->get(['id', 'code', 'name'])
            ->filter(fn (Project $p) => ! CarbonActivity::where('project_id', $p->id)->exists())
            ->values();

        return Inertia::render('Carbon/Index', [
            'summary' => $summary,
            'activities' => $activities,
            'factors' => EmissionFactor::where('is_active', true)->orderBy('category')->get(),
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'projectsMissingCarbon' => $projectsMissingCarbon,
            'canManage' => $user->can('carbon.manage'),
            'canVerify' => $user->can('carbon.verify'),
            'filters' => ['project_id' => $projectId ? (string) $projectId : ''],
        ]);
    }

    public function storeActivity(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('carbon.manage'), 403);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'emission_factor_id' => ['required', 'integer', 'exists:emission_factors,id'],
            'activity_date' => ['required', 'date'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $factor = EmissionFactor::findOrFail($validated['emission_factor_id']);
        $calc = $this->calculator->calculate((float) $validated['quantity'], $factor);

        DB::transaction(function () use ($request, $validated, $factor, $calc) {
            $activity = CarbonActivity::create([
                'project_id' => $validated['project_id'],
                'program_id' => $validated['program_id'] ?? null,
                'emission_factor_id' => $factor->id,
                'activity_date' => $validated['activity_date'],
                'quantity' => $validated['quantity'],
                'unit' => $factor->unit,
                'notes' => $validated['notes'] ?? null,
                'responsible_officer_id' => $request->user()->id,
                'verification_status' => 'submitted',
            ]);

            CarbonCalculation::create([
                'carbon_activity_id' => $activity->id,
                'factor_snapshot_kg' => $calc['factor_snapshot_kg'],
                'co2e_kg' => $calc['co2e_kg'],
                'co2e_tonnes' => $calc['co2e_tonnes'],
                'scope_type' => $calc['scope_type'],
                'calculated_at' => now(),
            ]);

            $this->auditLog->record(
                action: 'carbon.activity_recorded',
                actor: $request->user(),
                subject: $activity,
                description: "Recorded carbon activity ({$calc['co2e_kg']} kg CO2e, {$calc['scope_type']})",
                properties: $calc,
            );
        });

        return back()->with('success', "Carbon activity recorded ({$calc['co2e_kg']} kg CO2e).");
    }

    public function verify(Request $request, CarbonActivity $activity): RedirectResponse
    {
        abort_unless($request->user()->can('carbon.verify'), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['verified', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $activity, $validated) {
            $activity->update(['verification_status' => $validated['status']]);

            CarbonVerification::create([
                'carbon_activity_id' => $activity->id,
                'verifier_id' => $request->user()->id,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'verified_at' => now(),
            ]);

            $this->auditLog->record(
                action: "carbon.{$validated['status']}",
                actor: $request->user(),
                subject: $activity,
                description: "Carbon activity #{$activity->id} marked {$validated['status']}",
            );
        });

        return back()->with('success', "Carbon record marked {$validated['status']}.");
    }
}

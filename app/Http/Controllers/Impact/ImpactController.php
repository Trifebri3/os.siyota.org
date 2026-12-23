<?php

namespace App\Http\Controllers\Impact;

use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Impact\Models\ImpactAdjustment;
use App\Domains\Impact\Models\ImpactValuation;
use App\Domains\Impact\Services\ImpactCalculatorService;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ImpactController extends Controller
{
    public function __construct(
        private readonly ImpactCalculatorService $calculator,
        private readonly AuditLogService $auditLog,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->can('impact.manage') || $user->can('impact.verify'), 403);

        $valuations = ImpactValuation::query()
            ->with(['project:id,code,name', 'adjustment', 'verifier:id,name'])
            ->latest()
            ->get()
            ->map(fn (ImpactValuation $v) => [
                'id' => $v->id,
                'project_code' => $v->project?->code,
                'valuation_type' => $v->valuation_type,
                'outcome_name' => $v->outcome_name,
                'financial_proxy' => $v->financial_proxy,
                'proxy_value' => (float) $v->proxy_value,
                'total_investment' => (float) $v->total_investment,
                'discount_rate' => (float) $v->discount_rate,
                'duration_years' => $v->duration_years,
                'present_value' => (float) ($v->adjustment?->present_value ?? 0),
                'calculated_ratio' => (float) ($v->adjustment?->calculated_ratio ?? 0),
                'verification_status' => $v->verification_status,
                'verifier_name' => $v->verifier?->name,
                'can_verify' => $user->can('impact.verify') && $v->verification_status !== 'verified',
            ]);

        return Inertia::render('Impact/Index', [
            'valuations' => $valuations,
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'canManage' => $user->can('impact.manage'),
            'canVerify' => $user->can('impact.verify'),
        ]);
    }

    public function storeValuation(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('impact.manage'), 403);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'valuation_type' => ['required', Rule::in(['roi', 'sroi'])],
            'outcome_name' => ['required', 'string', 'max:255'],
            'financial_proxy' => ['required', 'string', 'max:255'],
            'proxy_value' => ['required', 'numeric', 'min:0'],
            'total_investment' => ['required', 'numeric', 'gt:0'],
            'discount_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'duration_years' => ['nullable', 'integer', 'min:1', 'max:20'],
            'deadweight_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'attribution_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'displacement_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'dropoff_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'evidence_notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            // SROI / ROI always starts as 'draft' (unverified) until assumptions & evidence are reviewed
            $valuation = ImpactValuation::create([
                'project_id' => $validated['project_id'],
                'valuation_type' => $validated['valuation_type'],
                'outcome_name' => $validated['outcome_name'],
                'financial_proxy' => $validated['financial_proxy'],
                'proxy_value' => $validated['proxy_value'],
                'total_investment' => $validated['total_investment'],
                'discount_rate' => $validated['discount_rate'] ?? 3.5,
                'duration_years' => $validated['duration_years'] ?? 1,
                'evidence_notes' => $validated['evidence_notes'] ?? null,
                'verification_status' => 'draft',
            ]);

            if ($validated['valuation_type'] === 'roi') {
                $ratio = $this->calculator->calculateFinancialRoi(
                    (float) $validated['proxy_value'],
                    (float) $validated['total_investment'],
                );
                $presentValue = (float) $validated['proxy_value'];
            } else {
                $res = $this->calculator->calculateSroi(
                    grossProxyValue: (float) $validated['proxy_value'],
                    totalInvestment: (float) $validated['total_investment'],
                    deadweightPct: (float) ($validated['deadweight_pct'] ?? 0),
                    attributionPct: (float) ($validated['attribution_pct'] ?? 0),
                    displacementPct: (float) ($validated['displacement_pct'] ?? 0),
                    dropoffPct: (float) ($validated['dropoff_pct'] ?? 0),
                    discountRatePct: (float) ($validated['discount_rate'] ?? 3.5),
                    durationYears: (int) ($validated['duration_years'] ?? 1),
                );
                $presentValue = $res['present_value'];
                $ratio = $res['sroi_ratio'];
            }

            ImpactAdjustment::create([
                'impact_valuation_id' => $valuation->id,
                'deadweight_pct' => $validated['deadweight_pct'] ?? 0,
                'attribution_pct' => $validated['attribution_pct'] ?? 0,
                'displacement_pct' => $validated['displacement_pct'] ?? 0,
                'dropoff_pct' => $validated['dropoff_pct'] ?? 0,
                'present_value' => $presentValue,
                'calculated_ratio' => $ratio,
            ]);

            $this->auditLog->record(
                action: 'impact.valuation_created',
                actor: $request->user(),
                subject: $valuation,
                description: "Created {$valuation->valuation_type} valuation for {$valuation->outcome_name} (unverified)",
            );
        });

        return back()->with('success', 'Impact valuation modeled (marked draft until evidence verification).');
    }

    public function verify(Request $request, ImpactValuation $valuation): RedirectResponse
    {
        abort_unless($request->user()->can('impact.verify'), 403);

        $valuation->update([
            'verification_status' => 'verified',
            'verified_by' => $request->user()->id,
        ]);

        $this->auditLog->record(
            action: 'impact.valuation_verified',
            actor: $request->user(),
            subject: $valuation,
            description: "Verified {$valuation->valuation_type} valuation: {$valuation->outcome_name}",
        );

        return back()->with('success', 'Impact valuation verified.');
    }
}

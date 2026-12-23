<?php

namespace App\Domains\Governance\Services;

use App\Domains\Attendance\Models\Attendance;
use App\Domains\Carbon\Services\CarbonCalculatorService;
use App\Domains\Document\Models\Document;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ProjectBudget;
use App\Domains\Geospatial\Models\ImplementationSite;
use App\Domains\Impact\Models\ImpactValuation;
use App\Domains\Performance\Models\KpiIndicator;
use App\Domains\Project\Models\Project;
use App\Domains\Reporting\Models\ProgressReport;

class FinalReportCompilerService
{
    public function __construct(private readonly CarbonCalculatorService $carbonCalculator) {}

    /**
     * Compile all 17 verified sections for a Project Final Report.
     *
     * @return array<string, mixed>
     */
    public function compile(Project $project): array
    {
        $project->load(['projectOfficer:id,name', 'boardSupervisor:id,name', 'phases', 'programs.leader:id,name', 'members']);

        $approvedBudget = (float) ProjectBudget::where('project_id', $project->id)
            ->where('status', 'approved')
            ->sum('approved_amount');
        $actualExpense = (float) Expense::where('project_id', $project->id)->sum('actual_amount');
        $utilization = $approvedBudget > 0 ? round(($actualExpense / $approvedBudget) * 100, 2) : 0.0;

        $kpis = KpiIndicator::query()
            ->with('measurements')
            ->where('project_id', $project->id)
            ->get()
            ->map(fn ($k) => [
                'code' => $k->code,
                'name' => $k->name,
                'achievement_percent' => (float) ($k->measurements->first()?->achievement_percent ?? 0),
                'verification_status' => $k->measurements->first()?->verification_status ?? 'unmeasured',
            ])->values()->all();

        $verifiedSroi = ImpactValuation::query()
            ->with('adjustment')
            ->where('project_id', $project->id)
            ->where('verification_status', 'verified')
            ->get()
            ->map(fn ($v) => [
                'type' => $v->valuation_type,
                'outcome' => $v->outcome_name,
                'present_value' => (float) ($v->adjustment?->present_value ?? 0),
                'ratio' => (float) ($v->adjustment?->calculated_ratio ?? 0),
            ])->values()->all();

        $carbon = $this->carbonCalculator->summarize($project->id);

        $sites = ImplementationSite::where('project_id', $project->id)
            ->get(['name', 'status', 'beneficiary_target', 'actual_beneficiaries', 'latitude', 'longitude'])
            ->toArray();

        $approvedReports = ProgressReport::where('project_id', $project->id)
            ->where('status', 'approved')
            ->latest('period_end')
            ->get(['title', 'report_type', 'structured_data']);

        $challenges = $approvedReports->pluck('structured_data.challenges')->filter()->values()->all();
        $followUps = $approvedReports->pluck('structured_data.follow_up_plan')->filter()->values()->all();

        return [
            'compiled_at' => now()->toIso8601String(),
            'sections' => [
                '01_project_overview' => [
                    'code' => $project->code,
                    'name' => $project->name,
                    'status' => $project->status->value,
                    'period' => "{$project->start_date?->format('Y-m-d')} to {$project->end_date?->format('Y-m-d')}",
                    'description' => $project->description,
                ],
                '02_objectives' => $project->objectives ?? 'Not specified',
                '03_organizational_structure' => [
                    'project_officer' => $project->projectOfficer?->name,
                    'board_supervisor' => $project->boardSupervisor?->name,
                    'total_members' => $project->members->count(),
                ],
                '04_program_implementation' => $project->programs->map(fn ($p) => [
                    'code' => $p->code,
                    'name' => $p->name,
                    'leader' => $p->leader?->name,
                    'progress_percent' => (float) $p->progress_percent,
                    'status' => $p->status->value,
                ])->values()->all(),
                '05_activity_timeline' => $project->phases->map(fn ($ph) => [
                    'name' => $ph->name,
                    'status' => $ph->status,
                    'start_date' => $ph->start_date?->format('Y-m-d'),
                    'end_date' => $ph->end_date?->format('Y-m-d'),
                ])->values()->all(),
                '06_volunteer_participation' => [
                    'assigned_members' => $project->members->count(),
                    'verified_attendance_checkins' => Attendance::whereHas('event', fn ($q) => $q->where('project_id', $project->id))->count(),
                ],
                '07_kpi_achievements' => $kpis,
                '08_financial_realization' => [
                    'approved_budget' => $approvedBudget,
                    'actual_expenditure' => $actualExpense,
                    'utilization_percent' => $utilization,
                    'budget_variance' => round($approvedBudget - $actualExpense, 2),
                ],
                '09_output_and_outcome' => [
                    'expected_outputs' => $project->expected_outputs,
                    'expected_outcomes' => $project->expected_outcomes,
                ],
                '10_impact_assessment' => [
                    'expected_impact' => $project->expected_impact,
                    'target_beneficiaries' => $project->target_beneficiaries,
                    'actual_beneficiaries' => array_sum(array_column($sites, 'actual_beneficiaries')),
                ],
                '11_sroi' => $verifiedSroi,
                '12_carbon_footprint' => $carbon,
                '13_geospatial_implementation' => $sites,
                '14_documentation' => [
                    'documents_count' => Document::whereHas('folder', fn ($q) => $q->where('project_id', $project->id))->count(),
                    'approved_reports_count' => $approvedReports->count(),
                ],
                '15_challenges' => $challenges,
                '16_lessons_learned' => $approvedReports->pluck('structured_data.achievements')->filter()->values()->all(),
                '17_recommendations' => $followUps,
            ],
        ];
    }
}

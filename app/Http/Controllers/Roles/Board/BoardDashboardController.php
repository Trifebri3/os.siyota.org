<?php

namespace App\Http\Controllers\Roles\Board;

use App\Domains\Carbon\Services\CarbonCalculatorService;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ExpenseRequest;
use App\Domains\Finance\Models\ProjectBudget;
use App\Domains\Impact\Models\ImpactValuation;
use App\Domains\Project\Models\Project;
use App\Domains\Reporting\Models\ProgressReport;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class BoardDashboardController extends Controller
{
    public function __construct(private readonly CarbonCalculatorService $carbonCalculator) {}

    public function index(): Response
    {
        $approvedBudget = (float) ProjectBudget::where('status', 'approved')->sum('approved_amount');
        $actualExpenditure = (float) Expense::sum('actual_amount');
        $carbon = $this->carbonCalculator->summarize();

        return Inertia::render('roles/board/Dashboard', [
            'strategic' => [
                'active_projects' => Project::where('status', 'active')->count(),
                'pending_board_expenses' => ExpenseRequest::where('status', 'pending_board_approval')->count(),
                'pending_monthly_reviews' => ProgressReport::where('report_type', 'monthly_project')
                    ->where('status', 'submitted')
                    ->count(),
                'approved_budget' => $approvedBudget,
                'actual_expenditure' => $actualExpenditure,
                'utilization_percent' => $approvedBudget > 0 ? round(($actualExpenditure / $approvedBudget) * 100, 2) : 0.0,
                'carbon_gross_tonnes' => $carbon['gross_generated_tonnes'],
                'carbon_avoided_tonnes' => $carbon['avoided_tonnes'],
                'verified_sroi_count' => ImpactValuation::where('verification_status', 'verified')->count(),
            ],
            'projects' => Project::withCount('programs')
                ->latest()
                ->limit(6)
                ->get(['id', 'code', 'name', 'status', 'publication_status', 'target_beneficiaries']),
        ]);
    }
}

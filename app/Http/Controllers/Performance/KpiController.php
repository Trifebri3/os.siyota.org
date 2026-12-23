<?php

namespace App\Http\Controllers\Performance;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Performance\Models\KpiIndicator;
use App\Domains\Performance\Models\KpiMeasurement;
use App\Domains\Performance\Models\KpiTarget;
use App\Domains\Performance\Models\PerformanceReview;
use App\Domains\Performance\Services\KpiCalculatorService;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KpiController extends Controller
{
    public function __construct(private readonly KpiCalculatorService $calculator) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $indicators = KpiIndicator::query()
            ->with(['project:id,code,name', 'program:id,code,name', 'targets', 'measurements'])
            ->latest()
            ->get()
            ->map(function (KpiIndicator $ind) {
                $latestTarget = $ind->targets->sortByDesc('id')->first();
                $latestMeasurement = $ind->measurements->first();

                return [
                    'id' => $ind->id,
                    'level' => $ind->level,
                    'code' => $ind->code,
                    'name' => $ind->name,
                    'unit' => $ind->unit,
                    'weight' => (float) $ind->weight,
                    'direction' => $ind->direction,
                    'project_code' => $ind->project?->code,
                    'program_name' => $ind->program?->name,
                    'target_value' => $latestTarget ? (float) $latestTarget->target_value : null,
                    'actual_value' => $latestMeasurement ? (float) $latestMeasurement->actual_value : null,
                    'achievement_percent' => $latestMeasurement ? (float) $latestMeasurement->achievement_percent : null,
                    'verification_status' => $latestMeasurement?->verification_status ?? 'unmeasured',
                ];
            });

        $reviewsQuery = PerformanceReview::query()->with(['user:id,name', 'reviewer:id,name', 'program:id,name']);
        if (! $user->can('kpi.configure') && ! $user->can('evaluations.leader.submit')) {
            $reviewsQuery->where('user_id', $user->id);
        }

        $reviews = $reviewsQuery->latest('reviewed_at')->limit(30)->get()->map(fn (PerformanceReview $r) => [
            'id' => $r->id,
            'member_name' => $r->user?->name,
            'reviewer_name' => $r->reviewer?->name,
            'program_name' => $r->program?->name ?? 'General',
            'period_label' => $r->period_label,
            'task_score' => (float) $r->task_score,
            'quality_score' => (float) $r->quality_score,
            'attendance_score' => (float) $r->attendance_score,
            'collaboration_score' => (float) $r->collaboration_score,
            'final_kpi_score' => (float) $r->final_kpi_score,
            'notes' => $r->notes,
        ]);

        return Inertia::render('Kpi/Index', [
            'indicators' => $indicators,
            'reviews' => $reviews,
            'canConfigure' => $user->can('kpi.configure'),
            'canSubmitReview' => $user->can('evaluations.leader.submit') || $user->can('kpi.verify'),
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'programs' => Program::orderBy('name')->get(['id', 'code', 'name']),
            'users' => User::where('membership_status', MembershipStatus::Active->value)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeIndicator(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('kpi.configure'), 403);

        $validated = $request->validate([
            'level' => ['required', Rule::in(['individual', 'program', 'project'])],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:32'],
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'direction' => ['required', Rule::in(['higher_is_better', 'lower_is_better', 'threshold'])],
            'period_label' => ['required', 'string', 'max:32'],
            'target_value' => ['required', 'numeric'],
        ]);

        $indicator = KpiIndicator::create([
            'level' => $validated['level'],
            'project_id' => $validated['project_id'] ?? null,
            'program_id' => $validated['program_id'] ?? null,
            'code' => $validated['code'],
            'name' => $validated['name'],
            'unit' => $validated['unit'],
            'weight' => $validated['weight'],
            'direction' => $validated['direction'],
        ]);

        KpiTarget::create([
            'kpi_indicator_id' => $indicator->id,
            'period_label' => $validated['period_label'],
            'target_value' => $validated['target_value'],
        ]);

        return back()->with('success', 'KPI indicator configured.');
    }

    public function recordMeasurement(Request $request, KpiIndicator $indicator): RedirectResponse
    {
        abort_unless($request->user()->can('kpi.configure') || $request->user()->can('kpi.verify'), 403);

        $validated = $request->validate([
            'period_label' => ['required', 'string', 'max:32'],
            'actual_value' => ['required', 'numeric'],
        ]);

        $target = $indicator->targets()->where('period_label', $validated['period_label'])->first()
            ?? $indicator->targets()->latest()->first();

        $achievement = $target
            ? $this->calculator->calculateAchievement(
                actual: (float) $validated['actual_value'],
                target: (float) $target->target_value,
                direction: $indicator->direction,
                thresholdMin: $target->threshold_min !== null ? (float) $target->threshold_min : null,
                thresholdMax: $target->threshold_max !== null ? (float) $target->threshold_max : null,
            )
            : 0.0;

        KpiMeasurement::create([
            'kpi_indicator_id' => $indicator->id,
            'period_label' => $validated['period_label'],
            'actual_value' => $validated['actual_value'],
            'achievement_percent' => $achievement,
            'verification_status' => $request->user()->can('kpi.verify') ? 'verified' : 'unverified',
            'verified_by' => $request->user()->can('kpi.verify') ? $request->user()->id : null,
            'verified_at' => $request->user()->can('kpi.verify') ? now() : null,
        ]);

        return back()->with('success', "KPI measurement recorded ({$achievement}% achievement).");
    }

    public function storePerformanceReview(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('evaluations.leader.submit') || $request->user()->can('kpi.verify'), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'period_label' => ['required', 'string', 'max:32'],
            'task_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'quality_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'attendance_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'collaboration_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $finalScore = $this->calculator->calculateIndividualKpi([
            'task_completion' => (float) $validated['task_score'],
            'quality_of_work' => (float) $validated['quality_score'],
            'attendance_commitment' => (float) $validated['attendance_score'],
            'collaboration_initiative' => (float) $validated['collaboration_score'],
        ]);

        PerformanceReview::updateOrCreate(
            [
                'user_id' => $validated['user_id'],
                'program_id' => $validated['program_id'] ?? null,
                'period_label' => $validated['period_label'],
            ],
            [
                'reviewer_id' => $request->user()->id,
                'task_score' => $validated['task_score'],
                'quality_score' => $validated['quality_score'],
                'attendance_score' => $validated['attendance_score'],
                'collaboration_score' => $validated['collaboration_score'],
                'final_kpi_score' => $finalScore,
                'notes' => $validated['notes'] ?? null,
                'reviewed_at' => now(),
            ]
        );

        return back()->with('success', "Individual KPI review recorded (Final Score: {$finalScore}/100).");
    }
}

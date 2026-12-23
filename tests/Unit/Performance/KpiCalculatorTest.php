<?php

namespace Tests\Unit\Performance;

use App\Domains\Performance\Services\KpiCalculatorService;
use PHPUnit\Framework\TestCase;

class KpiCalculatorTest extends TestCase
{
    public function test_individual_kpi_weighted_formula(): void
    {
        $calc = new KpiCalculatorService;

        // 80*0.35 (28) + 90*0.25 (22.5) + 100*0.20 (20) + 70*0.20 (14) = 84.50
        $score = $calc->calculateIndividualKpi([
            'task_completion' => 80,
            'quality_of_work' => 90,
            'attendance_commitment' => 100,
            'collaboration_initiative' => 70,
        ]);

        $this->assertSame(84.5, $score);
    }

    public function test_program_kpi_higher_lower_and_threshold_calculations(): void
    {
        $calc = new KpiCalculatorService;

        // Higher is better: 120 / 100 = 120%
        $this->assertSame(120.0, $calc->calculateAchievement(120, 100, 'higher_is_better'));

        // Lower is better (e.g., cost per beneficiary: target 50, actual 40 => 125%)
        $this->assertSame(125.0, $calc->calculateAchievement(40, 50, 'lower_is_better'));

        // Threshold: within [10, 20] => 100%, outside => 0%
        $this->assertSame(100.0, $calc->calculateAchievement(15, 15, 'threshold', 10, 20));
        $this->assertSame(0.0, $calc->calculateAchievement(25, 15, 'threshold', 10, 20));
    }

    public function test_project_kpi_weighted_aggregation(): void
    {
        $calc = new KpiCalculatorService;

        $agg = $calc->aggregateWeighted([
            ['achievement' => 100, 'weight' => 60],
            ['achievement' => 50, 'weight' => 40],
        ]);

        $this->assertSame(80.0, $agg);
    }
}

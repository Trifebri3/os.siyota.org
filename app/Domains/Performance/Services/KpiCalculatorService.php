<?php

namespace App\Domains\Performance\Services;

class KpiCalculatorService
{
    public const DEFAULT_INDIVIDUAL_WEIGHTS = [
        'task_completion' => 0.35,
        'quality_of_work' => 0.25,
        'attendance_commitment' => 0.20,
        'collaboration_initiative' => 0.20,
    ];

    /**
     * Compute Individual KPI Score normalized to 0–100.
     * Formula: Sum(Indicator Score * Indicator Weight)
     *
     * @param  array{task_completion: float, quality_of_work: float, attendance_commitment: float, collaboration_initiative: float}  $scores
     * @param  array{task_completion?: float, quality_of_work?: float, attendance_commitment?: float, collaboration_initiative?: float}|null  $weights
     */
    public function calculateIndividualKpi(array $scores, ?array $weights = null): float
    {
        $w = array_merge(self::DEFAULT_INDIVIDUAL_WEIGHTS, $weights ?? []);
        $weightSum = array_sum($w);

        if ($weightSum <= 0) {
            return 0.0;
        }

        $total = 0.0;
        foreach ($w as $key => $weight) {
            $score = max(0.0, min(100.0, (float) ($scores[$key] ?? 0.0)));
            $total += $score * ($weight / $weightSum);
        }

        return round($total, 2);
    }

    /**
     * Compute Program/Project KPI Achievement Percentage.
     * Supports higher_is_better, lower_is_better (inverse), and threshold calculations.
     */
    public function calculateAchievement(
        float $actual,
        float $target,
        string $direction = 'higher_is_better',
        ?float $thresholdMin = null,
        ?float $thresholdMax = null,
    ): float {
        if ($direction === 'threshold') {
            $minOk = $thresholdMin === null || $actual >= $thresholdMin;
            $maxOk = $thresholdMax === null || $actual <= $thresholdMax;

            return ($minOk && $maxOk) ? 100.0 : 0.0;
        }

        if ($direction === 'lower_is_better') {
            if ($actual <= 0) {
                return 100.0;
            }
            if ($target <= 0) {
                return 0.0;
            }

            return round(min(200.0, ($target / $actual) * 100.0), 2);
        }

        // Default: higher_is_better -> (Actual / Target) * 100%
        if ($target <= 0) {
            return 0.0;
        }

        return round(($actual / $target) * 100.0, 2);
    }

    /**
     * Aggregate verified Program KPIs into a weighted Project KPI score (0–100+ normalized).
     *
     * @param  list<array{achievement: float, weight: float}>  $items
     */
    public function aggregateWeighted(array $items): float
    {
        $weightSum = array_sum(array_column($items, 'weight'));
        if ($weightSum <= 0) {
            return 0.0;
        }

        $weighted = 0.0;
        foreach ($items as $item) {
            $capped = max(0.0, min(100.0, (float) $item['achievement']));
            $weighted += $capped * ((float) $item['weight'] / $weightSum);
        }

        return round($weighted, 2);
    }
}

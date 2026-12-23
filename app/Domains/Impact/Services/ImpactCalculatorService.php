<?php

namespace App\Domains\Impact\Services;

class ImpactCalculatorService
{
    /**
     * Financial ROI = ((Financial Benefit - Total Cost) / Total Cost) * 100%
     */
    public function calculateFinancialRoi(float $financialBenefit, float $totalCost): float
    {
        if ($totalCost <= 0) {
            return 0.0;
        }

        return round((($financialBenefit - $totalCost) / $totalCost) * 100.0, 2);
    }

    /**
     * SROI = Present Value of Social Impact / Total Investment
     *
     * Incorporates Deadweight, Attribution, Displacement, Drop-off, and Discount Rate
     * across the outcome duration.
     *
     * @return array{present_value: float, sroi_ratio: float}
     */
    public function calculateSroi(
        float $grossProxyValue,
        float $totalInvestment,
        float $deadweightPct = 0.0,
        float $attributionPct = 0.0,
        float $displacementPct = 0.0,
        float $dropoffPct = 0.0,
        float $discountRatePct = 3.5,
        int $durationYears = 1,
    ): array {
        if ($totalInvestment <= 0) {
            return ['present_value' => 0.0, 'sroi_ratio' => 0.0];
        }

        $netMultiplier = (1.0 - $deadweightPct / 100.0)
            * (1.0 - $attributionPct / 100.0)
            * (1.0 - $displacementPct / 100.0);

        $year1Impact = max(0.0, $grossProxyValue * $netMultiplier);
        $r = $discountRatePct / 100.0;
        $dropoff = $dropoffPct / 100.0;

        $presentValue = 0.0;
        $currentImpact = $year1Impact;

        for ($year = 1; $year <= max(1, $durationYears); $year++) {
            if ($year > 1) {
                $currentImpact *= (1.0 - $dropoff);
            }
            $presentValue += $currentImpact / ((1.0 + $r) ** $year);
        }

        $presentValue = round($presentValue, 2);
        $sroiRatio = round($presentValue / $totalInvestment, 4);

        return [
            'present_value' => $presentValue,
            'sroi_ratio' => $sroiRatio,
        ];
    }
}

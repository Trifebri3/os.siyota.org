<?php

namespace App\Domains\Carbon\Services;

use App\Domains\Carbon\Models\CarbonCalculation;
use App\Domains\Carbon\Models\EmissionFactor;

class CarbonCalculatorService
{
    /**
     * Formula: CO2e (kg) = Activity Data * Emission Factor
     * CO2e (tonnes) = CO2e (kg) / 1000
     *
     * @return array{factor_snapshot_kg: float, co2e_kg: float, co2e_tonnes: float, scope_type: string}
     */
    public function calculate(float $quantity, EmissionFactor $factor): array
    {
        $factorKg = (float) $factor->factor_kg_co2e;
        $co2eKg = round($quantity * $factorKg, 6);
        $co2eTonnes = round($co2eKg / 1000.0, 6);

        return [
            'factor_snapshot_kg' => $factorKg,
            'co2e_kg' => $co2eKg,
            'co2e_tonnes' => $co2eTonnes,
            'scope_type' => $factor->scope_type,
        ];
    }

    /**
     * Summarize emissions strictly separating Gross Generated Emissions (Scope 1 + 2 + 3)
     * from Avoided Emissions (NEVER netted/subtracted into gross generated emissions).
     *
     * @return array{scope_1_kg: float, scope_2_kg: float, scope_3_kg: float, gross_generated_kg: float, gross_generated_tonnes: float, avoided_kg: float, avoided_tonnes: float}
     */
    public function summarize(?int $projectId = null): array
    {
        $query = CarbonCalculation::query()
            ->join('carbon_activities', 'carbon_calculations.carbon_activity_id', '=', 'carbon_activities.id')
            ->whereNull('carbon_activities.deleted_at');

        if ($projectId !== null) {
            $query->where('carbon_activities.project_id', $projectId);
        }

        $rows = $query
            ->selectRaw('carbon_calculations.scope_type, SUM(carbon_calculations.co2e_kg) as total_kg')
            ->groupBy('carbon_calculations.scope_type')
            ->pluck('total_kg', 'scope_type');

        $scope1 = round((float) ($rows['scope_1_direct'] ?? 0), 3);
        $scope2 = round((float) ($rows['scope_2_energy'] ?? 0), 3);
        $scope3 = round((float) ($rows['scope_3_indirect'] ?? 0), 3);
        $avoided = round((float) ($rows['avoided'] ?? 0), 3);

        $grossKg = round($scope1 + $scope2 + $scope3, 3);

        return [
            'scope_1_kg' => $scope1,
            'scope_2_kg' => $scope2,
            'scope_3_kg' => $scope3,
            'gross_generated_kg' => $grossKg,
            'gross_generated_tonnes' => round($grossKg / 1000.0, 4),
            'avoided_kg' => $avoided,
            'avoided_tonnes' => round($avoided / 1000.0, 4),
        ];
    }
}

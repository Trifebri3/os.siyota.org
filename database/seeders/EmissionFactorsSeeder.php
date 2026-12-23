<?php

namespace Database\Seeders;

use App\Domains\Carbon\Models\EmissionFactor;
use Illuminate\Database\Seeder;

class EmissionFactorsSeeder extends Seeder
{
    public function run(): void
    {
        $factors = [
            [
                'category' => 'fuel_consumption',
                'scope_type' => 'scope_1_direct',
                'name' => 'Petrol / Gasoline Combustion',
                'unit' => 'liter',
                'factor_kg_co2e' => 2.310000,
                'source' => 'IPCC 2006 / DEFRA 2024',
                'reference_year' => 2024,
                'methodology' => 'Fuel combustion volume x emission factor',
            ],
            [
                'category' => 'fuel_consumption',
                'scope_type' => 'scope_1_direct',
                'name' => 'Diesel Fuel Combustion',
                'unit' => 'liter',
                'factor_kg_co2e' => 2.680000,
                'source' => 'IPCC 2006 / DEFRA 2024',
                'reference_year' => 2024,
                'methodology' => 'Fuel combustion volume x emission factor',
            ],
            [
                'category' => 'electricity',
                'scope_type' => 'scope_2_energy',
                'name' => 'Grid Electricity (Indonesia National Grid)',
                'unit' => 'kWh',
                'factor_kg_co2e' => 0.780000,
                'source' => 'ESDM Grid Emission Factor Reference',
                'reference_year' => 2024,
                'methodology' => 'Location-based Scope 2 electricity consumption',
            ],
            [
                'category' => 'air_travel',
                'scope_type' => 'scope_3_indirect',
                'name' => 'Domestic Short-Haul Flight (Economy)',
                'unit' => 'passenger-km',
                'factor_kg_co2e' => 0.254930,
                'source' => 'DEFRA GHG Conversion Factors',
                'reference_year' => 2024,
                'methodology' => 'Distance-based business travel',
            ],
            [
                'category' => 'waste_management',
                'scope_type' => 'scope_3_indirect',
                'name' => 'Mixed Municipal Solid Waste to Landfill',
                'unit' => 'kg',
                'factor_kg_co2e' => 0.450000,
                'source' => 'IPCC Waste Sector Reference',
                'reference_year' => 2024,
                'methodology' => 'Waste-type-specific landfill factor',
            ],
            [
                'category' => 'electricity',
                'scope_type' => 'avoided',
                'name' => 'Off-Grid Solar Displacing Grid Electricity (Avoided)',
                'unit' => 'kWh',
                'factor_kg_co2e' => 0.780000,
                'source' => 'ESDM Grid Displacement Reference',
                'reference_year' => 2024,
                'methodology' => 'Reported separately as avoided emissions; never netted against gross',
            ],
        ];

        foreach ($factors as $f) {
            EmissionFactor::firstOrCreate(
                ['name' => $f['name'], 'version' => 1],
                [...$f, 'version' => 1, 'is_active' => true]
            );
        }
    }
}

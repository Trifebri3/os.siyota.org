<?php

namespace App\Domains\Carbon\Models;

use Illuminate\Database\Eloquent\Model;

class EmissionFactor extends Model
{
    public const CATEGORIES = [
        'transportation' => 'Transportation',
        'electricity' => 'Electricity',
        'fuel_consumption' => 'Fuel Consumption',
        'air_travel' => 'Air Travel',
        'material_consumption' => 'Material Consumption',
        'food_consumption' => 'Food Consumption',
        'waste_management' => 'Waste Management',
        'other' => 'Other',
    ];

    public const SCOPES = [
        'scope_1_direct' => 'Scope 1 — Direct Emissions',
        'scope_2_energy' => 'Scope 2 — Purchased Energy',
        'scope_3_indirect' => 'Scope 3 — Other Indirect',
        'avoided' => 'Avoided Emissions (Reported Separately)',
    ];

    protected $fillable = [
        'category',
        'scope_type',
        'name',
        'unit',
        'factor_kg_co2e',
        'source',
        'reference_year',
        'methodology',
        'version',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'factor_kg_co2e' => 'decimal:6',
            'is_active' => 'boolean',
        ];
    }
}

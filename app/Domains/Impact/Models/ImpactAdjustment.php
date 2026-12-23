<?php

namespace App\Domains\Impact\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImpactAdjustment extends Model
{
    protected $fillable = [
        'impact_valuation_id',
        'deadweight_pct',
        'attribution_pct',
        'displacement_pct',
        'dropoff_pct',
        'present_value',
        'calculated_ratio',
    ];

    protected function casts(): array
    {
        return [
            'deadweight_pct' => 'decimal:2',
            'attribution_pct' => 'decimal:2',
            'displacement_pct' => 'decimal:2',
            'dropoff_pct' => 'decimal:2',
            'present_value' => 'decimal:2',
            'calculated_ratio' => 'decimal:4',
        ];
    }

    public function valuation(): BelongsTo
    {
        return $this->belongsTo(ImpactValuation::class, 'impact_valuation_id');
    }
}

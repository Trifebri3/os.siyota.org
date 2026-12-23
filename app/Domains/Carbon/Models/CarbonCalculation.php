<?php

namespace App\Domains\Carbon\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarbonCalculation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'carbon_activity_id',
        'factor_snapshot_kg',
        'co2e_kg',
        'co2e_tonnes',
        'scope_type',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'factor_snapshot_kg' => 'decimal:6',
            'co2e_kg' => 'decimal:6',
            'co2e_tonnes' => 'decimal:6',
            'calculated_at' => 'datetime',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(CarbonActivity::class, 'carbon_activity_id');
    }
}

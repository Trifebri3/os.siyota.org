<?php

namespace App\Domains\Performance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiTarget extends Model
{
    protected $fillable = [
        'kpi_indicator_id',
        'period_label',
        'target_value',
        'threshold_min',
        'threshold_max',
    ];

    protected function casts(): array
    {
        return [
            'target_value' => 'decimal:4',
            'threshold_min' => 'decimal:4',
            'threshold_max' => 'decimal:4',
        ];
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(KpiIndicator::class, 'kpi_indicator_id');
    }
}

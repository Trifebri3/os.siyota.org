<?php

namespace App\Domains\Performance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiMeasurement extends Model
{
    protected $fillable = [
        'kpi_indicator_id',
        'user_id',
        'period_label',
        'actual_value',
        'achievement_percent',
        'evidence_path',
        'verification_status',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'actual_value' => 'decimal:4',
            'achievement_percent' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(KpiIndicator::class, 'kpi_indicator_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}

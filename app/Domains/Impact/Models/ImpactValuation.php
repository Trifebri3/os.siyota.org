<?php

namespace App\Domains\Impact\Models;

use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ImpactValuation extends Model
{
    protected $fillable = [
        'project_id',
        'impact_stakeholder_id',
        'valuation_type',
        'outcome_name',
        'financial_proxy',
        'proxy_value',
        'total_investment',
        'discount_rate',
        'duration_years',
        'evidence_notes',
        'verification_status',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'proxy_value' => 'decimal:2',
            'total_investment' => 'decimal:2',
            'discount_rate' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function adjustment(): HasOne
    {
        return $this->hasOne(ImpactAdjustment::class);
    }
}

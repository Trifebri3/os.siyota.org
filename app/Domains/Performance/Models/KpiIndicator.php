<?php

namespace App\Domains\Performance\Models;

use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiIndicator extends Model
{
    protected $fillable = [
        'level',
        'project_id',
        'program_id',
        'code',
        'name',
        'description',
        'unit',
        'weight',
        'direction',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(KpiTarget::class);
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(KpiMeasurement::class)->latest();
    }
}

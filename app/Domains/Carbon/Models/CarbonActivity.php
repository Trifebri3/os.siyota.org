<?php

namespace App\Domains\Carbon\Models;

use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class CarbonActivity extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'project_id',
        'program_id',
        'emission_factor_id',
        'activity_date',
        'quantity',
        'unit',
        'notes',
        'evidence_path',
        'responsible_officer_id',
        'verification_status',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'quantity' => 'decimal:6',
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

    public function emissionFactor(): BelongsTo
    {
        return $this->belongsTo(EmissionFactor::class);
    }

    public function responsibleOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_officer_id');
    }

    public function calculation(): HasOne
    {
        return $this->hasOne(CarbonCalculation::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(CarbonVerification::class)->latest('verified_at');
    }
}

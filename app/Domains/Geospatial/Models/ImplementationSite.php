<?php

namespace App\Domains\Geospatial\Models;

use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImplementationSite extends Model
{
    protected $fillable = [
        'project_id',
        'program_id',
        'site_leader_id',
        'name',
        'address',
        'latitude',
        'longitude',
        'beneficiary_target',
        'actual_beneficiaries',
        'status',
        'is_public',
        'consent_verified',
        'last_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_public' => 'boolean',
            'consent_verified' => 'boolean',
            'last_updated_at' => 'datetime',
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

    public function siteLeader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'site_leader_id');
    }

    public function fieldVisits(): HasMany
    {
        return $this->hasMany(FieldVisit::class)->latest('visit_date');
    }
}

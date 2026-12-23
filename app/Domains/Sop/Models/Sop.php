<?php

namespace App\Domains\Sop\Models;

use App\Domains\Organization\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sop extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'organization_sop' => 'Organization SOP',
        'project_sop' => 'Project SOP',
        'financial_sop' => 'Financial SOP',
        'program_sop' => 'Program SOP',
        'volunteer_guidelines' => 'Volunteer Guidelines',
        'reporting_sop' => 'Reporting SOP',
        'safety_sop' => 'Safety SOP',
        'code_of_conduct' => 'Code of Conduct',
        'emergency_sop' => 'Emergency SOP',
    ];

    protected $fillable = [
        'organization_id',
        'sop_number',
        'title',
        'category',
        'owner_id',
        'approved_by',
        'effective_date',
        'review_date',
        'status',
        'requires_acknowledgment',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'review_date' => 'date',
            'requires_acknowledgment' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SopVersion::class)->latest('published_at');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(SopVersion::class)->latestOfMany('id');
    }
}

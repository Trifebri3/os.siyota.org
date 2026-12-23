<?php

namespace App\Domains\Complaint\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Complaint extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'operational_issues' => 'Operational Issues',
        'team_conflicts' => 'Team Conflicts',
        'safety_issues' => 'Safety Issues',
        'ethical_violations' => 'Ethical Violations',
        'financial_concerns' => 'Financial Concerns',
        'suggestions' => 'Suggestions',
        'other' => 'Other Complaints',
    ];

    public const ESCALATED_CATEGORIES = [
        'ethical_violations',
        'financial_concerns',
    ];

    protected $fillable = [
        'ticket_number',
        'submitter_id',
        'is_anonymous',
        'is_confidential',
        'category',
        'severity',
        'subject',
        'description',
        'status',
        'resolution_notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'is_confidential' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitter_id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ComplaintUpdate::class)->latest('created_at');
    }

    public function isGovernanceEscalated(): bool
    {
        return in_array($this->category, self::ESCALATED_CATEGORIES, true);
    }
}

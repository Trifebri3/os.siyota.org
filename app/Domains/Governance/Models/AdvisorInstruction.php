<?php

namespace App\Domains\Governance\Models;

use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdvisorInstruction extends Model
{
    protected $fillable = [
        'project_id',
        'advisor_id',
        'project_officer_id',
        'type',
        'recommendation_code',
        'title',
        'description',
        'expected_output',
        'priority',
        'deadline',
        'status',
        'po_response',
        'capacity_warning',
        'advisor_feedback',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'capacity_warning' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function advisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'advisor_id');
    }

    public function projectOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_officer_id');
    }

    public function isOverdue(): bool
    {
        return $this->deadline !== null
            && $this->deadline->isPast()
            && $this->status !== 'completed';
    }
}

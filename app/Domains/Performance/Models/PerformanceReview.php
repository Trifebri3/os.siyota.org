<?php

namespace App\Domains\Performance\Models;

use App\Domains\Program\Models\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceReview extends Model
{
    protected $fillable = [
        'user_id',
        'reviewer_id',
        'program_id',
        'period_label',
        'task_score',
        'quality_score',
        'attendance_score',
        'collaboration_score',
        'final_kpi_score',
        'notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'task_score' => 'decimal:2',
            'quality_score' => 'decimal:2',
            'attendance_score' => 'decimal:2',
            'collaboration_score' => 'decimal:2',
            'final_kpi_score' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}

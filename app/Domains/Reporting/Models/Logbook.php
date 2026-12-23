<?php

namespace App\Domains\Reporting\Models;

use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Task\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Logbook extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'project_id',
        'program_id',
        'task_id',
        'log_date',
        'activity',
        'work_description',
        'result',
        'challenges',
        'next_action',
        'time_spent_minutes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(ReportReview::class, 'reviewable')->latest('reviewed_at');
    }
}

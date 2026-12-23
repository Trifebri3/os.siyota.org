<?php

namespace App\Domains\Task\Models;

use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Task\Enums\TaskStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'project_id',
        'program_id',
        'scope',
        'title',
        'description',
        'expected_output',
        'form_schema',
        'priority',
        'status',
        'deadline',
        'recurrence_type',
        'recurrence_interval',
        'recurrence_end_date',
        'next_occurrence_at',
        'parent_task_id',
        'created_by',
        'reviewer_id',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'deadline' => 'datetime',
            'completed_at' => 'datetime',
            'form_schema' => 'array',
            'recurrence_interval' => 'integer',
            'recurrence_end_date' => 'date',
            'next_occurrence_at' => 'datetime',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_assignments')->withPivot('assigned_at');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(TaskUpdate::class)->latest('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class)->latest('created_at');
    }

    public function formSubmissions(): HasMany
    {
        return $this->hasMany(TaskFormSubmission::class)->latest('submitted_at');
    }

    public function parentTask(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_task_id');
    }

    public function childTasks(): HasMany
    {
        return $this->hasMany(self::class, 'parent_task_id');
    }

    public function isOverdue(): bool
    {
        return $this->deadline !== null
            && $this->deadline->isPast()
            && $this->status !== TaskStatus::Completed;
    }
}

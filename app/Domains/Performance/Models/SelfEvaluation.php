<?php

namespace App\Domains\Performance\Models;

use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SelfEvaluation extends Model
{
    public const DIMENSIONS = [
        'responsibility' => 'Responsibility',
        'task_completion' => 'Task Completion',
        'quality_of_work' => 'Quality of Work',
        'communication' => 'Communication',
        'collaboration' => 'Collaboration',
        'initiative' => 'Initiative',
        'discipline' => 'Discipline',
        'learning_and_development' => 'Learning and Development',
    ];

    public const REFLECTION_QUESTIONS = [
        'accomplished' => 'What have I accomplished?',
        'responsibilities' => 'What responsibilities have I completed?',
        'challenges' => 'What challenges did I encounter?',
        'skills_developed' => 'What skills have I developed?',
        'improve' => 'What should I improve?',
        'support_needed' => 'What support do I need?',
    ];

    protected $fillable = [
        'user_id',
        'project_id',
        'program_id',
        'period_label',
        'scale_max',
        'dimension_scores',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'dimension_scores' => 'array',
            'submitted_at' => 'datetime',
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

    public function answers(): HasMany
    {
        return $this->hasMany(EvaluationAnswer::class);
    }
}

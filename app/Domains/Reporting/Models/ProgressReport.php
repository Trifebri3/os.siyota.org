<?php

namespace App\Domains\Reporting\Models;

use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProgressReport extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'report_type',
        'project_id',
        'program_id',
        'author_id',
        'period_start',
        'period_end',
        'title',
        'structured_data',
        'status',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'structured_data' => 'array',
            'approved_at' => 'datetime',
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

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(ReportReview::class, 'reviewable')->latest('reviewed_at');
    }
}

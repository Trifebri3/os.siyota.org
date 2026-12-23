<?php

namespace App\Domains\Governance\Models;

use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoEvaluation extends Model
{
    public const ASPECT_WEIGHTS = [
        'planning' => 25,
        'leadership' => 20,
        'communication' => 15,
        'responsibility' => 15,
        'problem_solving' => 15,
        'reporting' => 10,
    ];

    protected $fillable = [
        'project_id',
        'advisor_id',
        'project_officer_id',
        'period_label',
        'scores',
        'weighted_score',
        'strengths',
        'recommendations',
        'po_response',
        'po_responded_at',
    ];

    protected function casts(): array
    {
        return [
            'scores' => 'array',
            'weighted_score' => 'decimal:2',
            'po_responded_at' => 'datetime',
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

    /**
     * Compute 0–100 normalized weighted score from 1–5 aspect ratings.
     *
     * @param  array<string, int|float>  $scores
     */
    public static function calculateWeightedScore(array $scores): float
    {
        $total = 0.0;
        foreach (self::ASPECT_WEIGHTS as $key => $weight) {
            $rating = max(1, min(5, (float) ($scores[$key] ?? 1)));
            $normalized = ($rating / 5.0) * 100.0;
            $total += ($normalized * $weight) / 100.0;
        }

        return round($total, 2);
    }
}

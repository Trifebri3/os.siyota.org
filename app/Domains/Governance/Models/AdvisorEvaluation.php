<?php

namespace App\Domains\Governance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdvisorEvaluation extends Model
{
    public const ASPECT_WEIGHTS = [
        'oversight_quality' => 25,
        'strategic_direction' => 20,
        'evaluation_quality' => 20,
        'problem_resolution' => 15,
        'communication' => 10,
        'accountability' => 10,
    ];

    protected $fillable = [
        'advisor_id',
        'evaluated_by',
        'period_label',
        'scores',
        'weighted_score',
        'strengths',
        'recommendations',
        'advisor_response',
        'advisor_responded_at',
    ];

    protected function casts(): array
    {
        return [
            'scores' => 'array',
            'weighted_score' => 'decimal:2',
            'advisor_responded_at' => 'datetime',
        ];
    }

    public function advisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'advisor_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    /**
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

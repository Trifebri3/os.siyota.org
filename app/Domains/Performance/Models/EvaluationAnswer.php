<?php

namespace App\Domains\Performance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationAnswer extends Model
{
    protected $fillable = [
        'self_evaluation_id',
        'question_key',
        'question_text',
        'answer',
    ];

    public function selfEvaluation(): BelongsTo
    {
        return $this->belongsTo(SelfEvaluation::class);
    }
}

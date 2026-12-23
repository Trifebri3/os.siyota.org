<?php

namespace App\Domains\Governance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardDecision extends Model
{
    protected $fillable = [
        'decision_number',
        'decision_date',
        'topic',
        'resolution',
        'votes_for',
        'votes_against',
        'votes_abstain',
        'dissenting_opinion',
        'pic_user_id',
        'deadline',
        'status',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'decision_date' => 'date',
            'deadline' => 'date',
            'votes_for' => 'integer',
            'votes_against' => 'integer',
            'votes_abstain' => 'integer',
        ];
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

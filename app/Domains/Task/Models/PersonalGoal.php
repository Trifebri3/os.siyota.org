<?php

namespace App\Domains\Task\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalGoal extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'category',
        'target_value',
        'current_value',
        'unit',
        'target_date',
    ];

    protected function casts(): array
    {
        return [
            'target_value' => 'integer',
            'current_value' => 'integer',
            'target_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function progressPercent(): int
    {
        if ($this->target_value <= 0) {
            return 0;
        }

        return (int) min(100, round(($this->current_value / $this->target_value) * 100));
    }
}

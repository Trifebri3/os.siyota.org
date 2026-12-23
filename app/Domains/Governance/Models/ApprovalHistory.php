<?php

namespace App\Domains\Governance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ApprovalHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'approvable_type',
        'approvable_id',
        'actor_id',
        'from_status',
        'to_status',
        'decision',
        'notes',
        'acted_at',
    ];

    protected function casts(): array
    {
        return [
            'acted_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }
}

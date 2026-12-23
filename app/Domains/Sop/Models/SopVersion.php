<?php

namespace App\Domains\Sop\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SopVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'sop_id',
        'version',
        'content',
        'file_path',
        'created_by',
        'published_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function sop(): BelongsTo
    {
        return $this->belongsTo(Sop::class);
    }

    public function acknowledgments(): HasMany
    {
        return $this->hasMany(SopAcknowledgment::class);
    }

    public function isAcknowledgedBy(User $user): bool
    {
        return $this->acknowledgments()->where('user_id', $user->id)->exists();
    }
}

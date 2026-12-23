<?php

namespace App\Domains\Attendance\Models;

use App\Domains\Calendar\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    protected $fillable = [
        'event_id',
        'opened_by',
        'session_token',
        'allow_self_checkin',
        'require_selfie',
        'require_gps',
        'opens_at',
        'closes_at',
        'late_after',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'allow_self_checkin' => 'boolean',
            'require_selfie' => 'boolean',
            'require_gps' => 'boolean',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'late_after' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class)->latest('checked_in_at');
    }

    public function isCurrentlyOpen(): bool
    {
        $now = now();

        return $this->status === 'open'
            && $now->greaterThanOrEqualTo($this->opens_at)
            && $now->lessThanOrEqualTo($this->closes_at);
    }
}

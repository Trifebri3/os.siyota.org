<?php

namespace App\Domains\Attendance\Models;

use App\Domains\Calendar\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    protected $fillable = [
        'attendance_session_id',
        'event_id',
        'user_id',
        'scanner_officer_id',
        'checked_in_at',
        'checked_out_at',
        'qr_verified',
        'status',
        'verification_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'qr_verified' => 'boolean',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scannerOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanner_officer_id');
    }

    public function evidence(): HasOne
    {
        return $this->hasOne(AttendanceEvidence::class);
    }
}

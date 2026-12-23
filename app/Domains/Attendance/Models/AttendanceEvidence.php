<?php

namespace App\Domains\Attendance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceEvidence extends Model
{
    public $timestamps = false;

    protected $table = 'attendance_evidence';

    protected $fillable = [
        'attendance_id',
        'selfie_path',
        'latitude',
        'longitude',
        'gps_accuracy_m',
        'captured_at',
        'retention_until',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
            'retention_until' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}

<?php

namespace App\Domains\Calendar\Models;

use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'general_team_meeting' => 'General Team Meeting',
        'project_officer_meeting' => 'Project Officer Meeting',
        'program_meeting' => 'Program Meeting',
        'board_meeting' => 'Board Meeting',
        'partner_meeting' => 'Partner Meeting',
        'field_activities' => 'Field Activities',
        'training' => 'Training',
        'internal_events' => 'Internal Events',
        'personal_deadlines' => 'Personal Deadlines',
    ];

    protected $fillable = [
        'project_id',
        'program_id',
        'title',
        'description',
        'category',
        'starts_at',
        'ends_at',
        'location',
        'online_url',
        'organizer_id',
        'dress_code',
        'equipment_required',
        'agenda_notes',
        'attendance_required',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'attendance_required' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(EventParticipant::class);
    }

    public function minutes(): HasMany
    {
        return $this->hasMany(MeetingMinute::class)->latest();
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class)->latest();
    }
}

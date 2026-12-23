<?php

namespace App\Domains\Notification\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    public const EVENT_KEYS = [
        'new_invitation' => 'New Member Invitations',
        'new_task' => 'New Task Assigned',
        'task_deadline' => 'Task Approaching Deadline',
        'overdue_task' => 'Overdue Task Alerts',
        'new_meeting' => 'New Meeting / Event Scheduled',
        'meeting_changes' => 'Meeting Schedule Changes',
        'attendance_issues' => 'Attendance Verification Alerts',
        'report_submission' => 'Logbook & Report Submissions',
        'revision_request' => 'Report Revision Requests',
        'expense_approval' => 'Expense Approval Updates',
        'sop_updates' => 'New or Updated SOPs',
        'kpi_warnings' => 'KPI Threshold Warnings',
        'carbon_reminders' => 'Mandatory Carbon Data Reminders',
        'complaint_updates' => 'Confidential Ticket Updates',
    ];

    protected $fillable = [
        'user_id',
        'event_key',
        'in_app_enabled',
        'email_enabled',
    ];

    protected function casts(): array
    {
        return [
            'in_app_enabled' => 'boolean',
            'email_enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

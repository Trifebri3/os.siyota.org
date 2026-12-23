<?php

namespace App\Http\Controllers\Roles\Volunteer;

use App\Domains\Attendance\Models\Attendance;
use App\Domains\Performance\Models\PerformanceReview;
use App\Domains\Reporting\Models\Logbook;
use App\Domains\Task\Enums\TaskStatus;
use App\Domains\Task\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VolunteerDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $myTasks = Task::whereHas('assignees', fn ($q) => $q->where('users.id', $user->id))
            ->where('status', '!=', TaskStatus::Completed->value)
            ->orderByRaw('deadline IS NULL, deadline ASC')
            ->limit(6)
            ->get(['id', 'title', 'priority', 'status', 'deadline']);

        $latestKpi = PerformanceReview::where('user_id', $user->id)
            ->latest('reviewed_at')
            ->first();

        return Inertia::render('roles/volunteer/Dashboard', [
            'metrics' => [
                'open_tasks' => $myTasks->count(),
                'attendance_count' => Attendance::where('user_id', $user->id)->count(),
                'logbooks_count' => Logbook::where('user_id', $user->id)->count(),
                'latest_kpi_score' => $latestKpi ? (float) $latestKpi->final_kpi_score : null,
            ],
            'tasks' => $myTasks->map(fn ($t) => [
                'id' => $t->id,
                'title' => $t->title,
                'priority' => $t->priority,
                'status' => $t->status->label(),
                'deadline' => $t->deadline?->toIso8601String(),
            ]),
        ]);
    }
}

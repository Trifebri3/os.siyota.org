<?php

namespace App\Http\Controllers\Calendar;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Calendar\Models\Event;
use App\Domains\Calendar\Models\MeetingActionItem;
use App\Domains\Calendar\Models\MeetingMinute;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Task\Enums\TaskStatus;
use App\Domains\Task\Models\Task;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->can('events.view'), 403);

        $category = (string) $request->query('category', '');

        $events = Event::query()
            ->with(['organizer:id,name', 'project:id,code', 'program:id,name', 'minutes.actionItems.assignee:id,name', 'attendanceSessions'])
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Event $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'description' => $e->description,
                'category' => $e->category,
                'category_label' => Event::CATEGORIES[$e->category] ?? $e->category,
                'starts_at' => $e->starts_at->toIso8601String(),
                'ends_at' => $e->ends_at->toIso8601String(),
                'location' => $e->location,
                'online_url' => $e->online_url,
                'organizer_name' => $e->organizer?->name,
                'project_code' => $e->project?->code,
                'program_name' => $e->program?->name,
                'attendance_required' => $e->attendance_required,
                'open_session_id' => $e->attendanceSessions->firstWhere('status', 'open')?->id,
                'minutes_count' => $e->minutes->count(),
                'latest_minute' => $e->minutes->first() ? [
                    'id' => $e->minutes->first()->id,
                    'summary' => $e->minutes->first()->summary,
                    'decisions' => $e->minutes->first()->decisions,
                    'action_items' => $e->minutes->first()->actionItems->map(fn ($ai) => [
                        'id' => $ai->id,
                        'title' => $ai->title,
                        'task_id' => $ai->task_id,
                        'assignee_name' => $ai->assignee?->name,
                        'due_date' => $ai->due_date?->format('Y-m-d'),
                    ]),
                ] : null,
            ]);

        return Inertia::render('Calendar/Index', [
            'events' => $events,
            'categories' => collect(Event::CATEGORIES)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'filters' => ['category' => $category],
            'canCreate' => $user->can('events.create'),
            'canManageMinutes' => $user->can('events.manage_minutes'),
            'canScanAttendance' => $user->can('attendance.scan'),
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'programs' => Program::orderBy('name')->get(['id', 'code', 'name']),
            'users' => User::where('membership_status', MembershipStatus::Active->value)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('events.create'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['required', Rule::in(array_keys(Event::CATEGORIES))],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:255'],
            'online_url' => ['nullable', 'url', 'max:255'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'dress_code' => ['nullable', 'string', 'max:120'],
            'equipment_required' => ['nullable', 'string'],
            'agenda_notes' => ['nullable', 'string'],
            'attendance_required' => ['boolean'],
        ]);

        Event::create([
            ...$validated,
            'organizer_id' => $request->user()->id,
            'attendance_required' => (bool) ($validated['attendance_required'] ?? false),
        ]);

        return back()->with('success', 'Event scheduled.');
    }

    public function storeMinutes(Request $request, Event $event): RedirectResponse
    {
        abort_unless($request->user()->can('events.manage_minutes'), 403);

        $validated = $request->validate([
            'summary' => ['required', 'string'],
            'decisions' => ['nullable', 'string'],
            'action_item_title' => ['nullable', 'string', 'max:255'],
            'action_item_assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'action_item_due_date' => ['nullable', 'date'],
            'convert_to_task' => ['boolean'],
        ]);

        DB::transaction(function () use ($request, $event, $validated) {
            $minute = MeetingMinute::create([
                'event_id' => $event->id,
                'summary' => $validated['summary'],
                'decisions' => $validated['decisions'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);

            if (! empty($validated['action_item_title'])) {
                $taskId = null;

                if (! empty($validated['convert_to_task'])) {
                    $task = Task::create([
                        'project_id' => $event->project_id,
                        'program_id' => $event->program_id,
                        'scope' => $event->program_id ? 'program' : 'project',
                        'title' => $validated['action_item_title'],
                        'description' => "Follow-up action item from meeting: {$event->title}",
                        'priority' => 'medium',
                        'status' => TaskStatus::Todo,
                        'deadline' => $validated['action_item_due_date'] ?? null,
                        'created_by' => $request->user()->id,
                        'reviewer_id' => $request->user()->id,
                    ]);

                    if (! empty($validated['action_item_assignee_id'])) {
                        $task->assignees()->sync([$validated['action_item_assignee_id']]);
                    }
                    $taskId = $task->id;
                }

                MeetingActionItem::create([
                    'meeting_minute_id' => $minute->id,
                    'task_id' => $taskId,
                    'title' => $validated['action_item_title'],
                    'assignee_id' => $validated['action_item_assignee_id'] ?? null,
                    'due_date' => $validated['action_item_due_date'] ?? null,
                    'status' => 'open',
                ]);
            }
        });

        return back()->with('success', 'Meeting minutes recorded.');
    }
}

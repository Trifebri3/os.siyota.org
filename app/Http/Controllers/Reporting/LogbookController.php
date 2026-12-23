<?php

namespace App\Http\Controllers\Reporting;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Models\ApprovalHistory;
use App\Domains\Program\Models\Program;
use App\Domains\Reporting\Models\Logbook;
use App\Domains\Reporting\Models\ReportReview;
use App\Domains\Task\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LogbookController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canReview = $user->can('logbooks.review');

        $query = Logbook::query()
            ->with(['user:id,name', 'program:id,code,name', 'task:id,title', 'reviews.reviewer:id,name']);

        if (! $canReview && ! $user->hasRole(RoleName::SuperAdmin->value)) {
            $query->where('user_id', $user->id);
        } elseif ($user->hasRole(RoleName::ProgramLeader->value)) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('program', fn ($p) => $p->where('program_leader_id', $user->id));
            });
        }

        $logbooks = $query->latest('log_date')->limit(50)->get()->map(fn (Logbook $l) => [
            'id' => $l->id,
            'log_date' => $l->log_date->format('Y-m-d'),
            'activity' => $l->activity,
            'work_description' => $l->work_description,
            'result' => $l->result,
            'challenges' => $l->challenges,
            'next_action' => $l->next_action,
            'time_spent_minutes' => $l->time_spent_minutes,
            'status' => $l->status,
            'author_name' => $l->user?->name,
            'program_name' => $l->program?->name,
            'task_title' => $l->task?->title,
            'latest_feedback' => $l->reviews->first()?->feedback,
            'can_review' => $canReview && $l->user_id !== $user->id && $l->status !== 'approved',
        ]);

        return Inertia::render('Reports/Logbooks', [
            'logbooks' => $logbooks,
            'canSubmit' => $user->can('logbooks.submit') || $user->hasRole(RoleName::SuperAdmin->value),
            'programs' => Program::orderBy('name')->get(['id', 'code', 'name']),
            'tasks' => Task::orderByDesc('id')->limit(30)->get(['id', 'title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('logbooks.submit') || $request->user()->hasRole(RoleName::SuperAdmin->value), 403);

        $validated = $request->validate([
            'log_date' => ['required', 'date'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'activity' => ['required', 'string', 'max:255'],
            'work_description' => ['required', 'string'],
            'result' => ['nullable', 'string'],
            'challenges' => ['nullable', 'string'],
            'next_action' => ['nullable', 'string'],
            'time_spent_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
        ]);

        $program = isset($validated['program_id']) ? Program::find($validated['program_id']) : null;

        Logbook::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'project_id' => $program?->project_id,
            'status' => 'submitted',
        ]);

        return back()->with('success', 'Daily logbook submitted.');
    }

    public function review(Request $request, Logbook $logbook): RedirectResponse
    {
        abort_unless($request->user()->can('logbooks.review'), 403);
        abort_if($logbook->status === 'approved', 422, 'Approved logbooks are immutable.');

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'revision_required'])],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $logbook, $validated) {
            $oldStatus = $logbook->status;
            $newStatus = $validated['decision'];

            $logbook->update(['status' => $newStatus]);

            ReportReview::create([
                'reviewable_type' => $logbook->getMorphClass(),
                'reviewable_id' => $logbook->id,
                'reviewer_id' => $request->user()->id,
                'decision' => $newStatus,
                'feedback' => $validated['feedback'] ?? null,
                'reviewed_at' => now(),
            ]);

            ApprovalHistory::create([
                'approvable_type' => $logbook->getMorphClass(),
                'approvable_id' => $logbook->id,
                'actor_id' => $request->user()->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'decision' => $newStatus,
                'notes' => $validated['feedback'] ?? null,
                'acted_at' => now(),
            ]);
        });

        return back()->with('success', 'Logbook review recorded.');
    }
}

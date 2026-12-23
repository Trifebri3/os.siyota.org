<?php

namespace App\Http\Controllers\Task;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Task\Enums\TaskStatus;
use App\Domains\Task\Models\Task;
use App\Domains\Task\Models\TaskAttachment;
use App\Domains\Task\Models\TaskFormSubmission;
use App\Domains\Task\Models\TaskUpdate;
use App\Domains\Task\Services\RecurringTaskService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly RecurringTaskService $recurringTasks,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Task::class);

        $user = $request->user();
        $filter = (string) $request->query('filter', 'all'); // all | mine | overdue
        $statusFilter = (string) $request->query('status', '');

        $query = Task::query()
            ->with([
                'project:id,code,name',
                'program:id,code,name',
                'assignees:id,name',
                'reviewer:id,name',
                'updates.user:id,name',
                'attachments.uploader:id,name',
                'formSubmissions.user:id,name',
            ]);

        if (! $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Board->value])) {
            if ($user->hasRole(RoleName::Volunteer->value)) {
                $query->whereHas('assignees', fn ($q) => $q->where('users.id', $user->id));
            } elseif ($user->hasRole(RoleName::ProgramLeader->value)) {
                $query->where(function ($q) use ($user) {
                    $q->whereHas('program', fn ($p) => $p->where('program_leader_id', $user->id))
                        ->orWhereHas('assignees', fn ($a) => $a->where('users.id', $user->id))
                        ->orWhere('created_by', $user->id);
                });
            } elseif ($user->hasRole(RoleName::ProjectOfficer->value)) {
                $query->where(function ($q) use ($user) {
                    $q->whereHas('project', fn ($p) => $p->where('project_officer_id', $user->id))
                        ->orWhere('created_by', $user->id)
                        ->orWhereHas('assignees', fn ($a) => $a->where('users.id', $user->id));
                });
            }
        }

        if ($filter === 'mine') {
            $query->whereHas('assignees', fn ($q) => $q->where('users.id', $user->id));
        } elseif ($filter === 'overdue') {
            $query->whereNotNull('deadline')
                ->where('deadline', '<', now())
                ->where('status', '!=', TaskStatus::Completed->value);
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $tasks = $query->orderByRaw('deadline IS NULL, deadline ASC')->get()->map(fn (Task $t) => [
            'id' => $t->id,
            'scope' => $t->scope,
            'title' => $t->title,
            'description' => $t->description,
            'expected_output' => $t->expected_output,
            'priority' => $t->priority,
            'status' => $t->status->value,
            'status_label' => $t->status->label(),
            'deadline' => $t->deadline?->toIso8601String(),
            'recurrence_type' => $t->recurrence_type ?? 'none',
            'recurrence_end_date' => $t->recurrence_end_date?->format('Y-m-d'),
            'next_occurrence_at' => $t->next_occurrence_at?->toIso8601String(),
            'form_schema' => $t->form_schema ?? [],
            'form_submissions' => $t->formSubmissions
                ->filter(fn (TaskFormSubmission $s) => ! $user->hasRole(RoleName::Volunteer->value) || $s->user_id === $user->id)
                ->map(fn (TaskFormSubmission $s) => [
                    'id' => $s->id,
                    'user_name' => $s->user?->name ?? 'Anggota',
                    'answers' => $s->answers ?? [],
                    'submitted_at' => $s->submitted_at?->toIso8601String(),
                ])
                ->values(),
            'is_overdue' => $t->isOverdue(),
            'project_code' => $t->project?->code,
            'program_name' => $t->program?->name,
            'assignees' => $t->assignees->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values(),
            'can_update' => $user->can('updateStatus', $t),
            'updates' => $t->updates->map(fn (TaskUpdate $u) => [
                'id' => $u->id,
                'user_name' => $u->user?->name ?? 'Sistem',
                'from_status' => $u->from_status,
                'to_status' => $u->to_status,
                'comment' => $u->comment,
                'created_at' => $u->created_at?->toIso8601String(),
            ])->values(),
            'attachments' => $t->attachments->map(fn (TaskAttachment $a) => [
                'id' => $a->id,
                'original_name' => $a->original_name,
                'mime_type' => $a->mime_type,
                'file_size' => $a->file_size,
                'is_image' => $a->isImage(),
                'url' => $a->publicUrl(),
                'uploader_name' => $a->uploader?->name ?? 'Anggota',
                'can_delete' => $a->uploaded_by === $user->id || $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::ProjectOfficer->value]),
                'created_at' => $a->created_at?->toIso8601String(),
            ])->values(),
        ]);

        return Inertia::render('Tasks/Index', [
            'tasks' => $tasks,
            'filters' => ['filter' => $filter, 'status' => $statusFilter],
            'statusOptions' => array_map(fn ($s) => ['value' => $s->value, 'label' => $s->label()], TaskStatus::cases()),
            'canCreate' => $user->can('create', Task::class),
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'programs' => Program::orderBy('name')->get(['id', 'project_id', 'code', 'name']),
            'users' => User::where('membership_status', MembershipStatus::Active->value)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Task::class);

        $validated = $request->validate([
            'scope' => ['required', Rule::in(['project', 'program', 'individual'])],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'expected_output' => ['nullable', 'string'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'deadline' => ['nullable', 'date'],
            'recurrence_type' => ['nullable', Rule::in(['none', 'daily', 'weekly', 'monthly'])],
            'recurrence_end_date' => ['nullable', 'date'],
            'form_schema' => ['nullable', 'array', 'max:20'],
            'form_schema.*.label' => ['required_with:form_schema', 'string', 'max:200'],
            'form_schema.*.type' => ['required_with:form_schema', Rule::in(['text', 'textarea', 'number', 'rating', 'select'])],
            'form_schema.*.required' => ['nullable', 'boolean'],
            'form_schema.*.options' => ['nullable', 'array'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => ['integer', 'exists:users,id'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $program = isset($validated['program_id']) ? Program::find($validated['program_id']) : null;
            $recurrenceType = $validated['recurrence_type'] ?? 'none';
            $baseDeadline = ! empty($validated['deadline']) ? Carbon::parse($validated['deadline']) : now();
            $nextOccurrence = $recurrenceType !== 'none'
                ? $this->recurringTasks->calculateNextOccurrence($baseDeadline, $recurrenceType, 1)
                : null;

            $formSchema = collect($validated['form_schema'] ?? [])
                ->filter(fn ($f) => ! empty(trim((string) ($f['label'] ?? ''))))
                ->values()
                ->map(fn ($f, $idx) => [
                    'key' => 'field_'.($idx + 1).'_'.Str::slug(Str::limit($f['label'], 24, ''), '_'),
                    'label' => trim((string) $f['label']),
                    'type' => $f['type'] ?? 'text',
                    'required' => (bool) ($f['required'] ?? false),
                    'options' => array_values(array_filter(array_map('trim', (array) ($f['options'] ?? [])))),
                ])
                ->all();

            $task = Task::create([
                'project_id' => $validated['project_id'] ?? $program?->project_id,
                'program_id' => $validated['program_id'] ?? null,
                'scope' => $validated['scope'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'expected_output' => $validated['expected_output'] ?? null,
                'form_schema' => ! empty($formSchema) ? $formSchema : null,
                'priority' => $validated['priority'],
                'status' => TaskStatus::Todo,
                'deadline' => $validated['deadline'] ?? null,
                'recurrence_type' => $recurrenceType,
                'recurrence_interval' => 1,
                'recurrence_end_date' => $validated['recurrence_end_date'] ?? null,
                'next_occurrence_at' => $nextOccurrence,
                'created_by' => $request->user()->id,
                'reviewer_id' => $request->user()->id,
            ]);

            if (! empty($validated['assignee_ids'])) {
                $task->assignees()->sync($validated['assignee_ids']);
            }

            TaskUpdate::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => TaskStatus::Todo->value,
                'comment' => 'Task created',
                'created_at' => now(),
            ]);

            $this->auditLog->record(
                action: 'task.created',
                actor: $request->user(),
                subject: $task,
                description: "Created {$task->scope} task: {$task->title}",
            );
        });

        return back()->with('success', 'Task created.');
    }

    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('updateStatus', $task);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_map(fn ($s) => $s->value, TaskStatus::cases()))],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $task, $validated) {
            $oldStatus = $task->status->value;
            $newStatus = $validated['status'];

            $task->update([
                'status' => $newStatus,
                'completed_at' => $newStatus === TaskStatus::Completed->value ? now() : null,
            ]);

            TaskUpdate::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'comment' => $validated['comment'] ?? null,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Status tugas berhasil diperbarui.');
    }

    public function storeNote(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('updateStatus', $task);

        $validated = $request->validate([
            'comment' => ['nullable', 'string', 'max:2000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx'],
        ]);

        $comment = trim((string) ($validated['comment'] ?? ''));
        $files = $request->file('attachments', []);

        if ($comment === '' && empty($files)) {
            return back()->withErrors([
                'comment' => 'Tulis catatan atau pilih minimal satu file dokumentasi untuk diunggah.',
            ]);
        }

        DB::transaction(function () use ($request, $task, $comment, $files) {
            $uploadedNames = [];

            foreach ($files as $file) {
                $path = $file->store("task-attachments/{$task->id}", 'public');

                TaskAttachment::create([
                    'task_id' => $task->id,
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'file_size' => $file->getSize() ?: 0,
                    'uploaded_by' => $request->user()->id,
                    'created_at' => now(),
                ]);

                $uploadedNames[] = $file->getClientOriginalName();
            }

            $noteText = $comment !== ''
                ? $comment
                : 'Mengunggah dokumentasi: '.implode(', ', $uploadedNames);

            TaskUpdate::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'from_status' => $task->status->value,
                'to_status' => $task->status->value,
                'comment' => $noteText,
                'created_at' => now(),
            ]);

            $this->auditLog->record(
                action: 'task.note_added',
                actor: $request->user(),
                subject: $task,
                description: "Menambahkan catatan/dokumentasi pada tugas: {$task->title}",
                metadata: ['attachments_count' => count($uploadedNames)],
            );
        });

        return back()->with('success', 'Catatan dan dokumentasi tugas berhasil disimpan.');
    }

    public function destroyAttachment(Request $request, Task $task, TaskAttachment $attachment): RedirectResponse
    {
        $this->authorize('updateStatus', $task);

        abort_unless($attachment->task_id === $task->id, 404);

        $user = $request->user();
        abort_unless(
            $attachment->uploaded_by === $user->id
            || $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::ProjectOfficer->value]),
            403
        );

        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return back()->with('success', 'Dokumentasi tugas berhasil dihapus.');
    }

    public function submitForm(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('updateStatus', $task);

        $schema = $task->form_schema ?? [];
        abort_if(empty($schema), 422, 'Tugas ini tidak memiliki form evaluasi/isian.');

        $validated = $request->validate([
            'answers' => ['required', 'array'],
        ]);

        $cleanAnswers = [];
        foreach ($schema as $field) {
            $key = $field['key'];
            $value = $validated['answers'][$key] ?? null;

            if (! empty($field['required']) && ($value === null || trim((string) $value) === '')) {
                return back()->withErrors([
                    "answers.{$key}" => "Kolom \"{$field['label']}\" wajib diisi.",
                ]);
            }

            $cleanAnswers[$key] = is_scalar($value) ? trim((string) $value) : '';
        }

        DB::transaction(function () use ($request, $task, $cleanAnswers) {
            TaskFormSubmission::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'answers' => $cleanAnswers,
                'submitted_at' => now(),
            ]);

            TaskUpdate::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'from_status' => $task->status->value,
                'to_status' => $task->status->value,
                'comment' => 'Mengirimkan jawaban formulir tugas / evaluasi.',
                'created_at' => now(),
            ]);

            $this->auditLog->record(
                action: 'task.form_submitted',
                actor: $request->user(),
                subject: $task,
                description: "Mengisi form pada tugas: {$task->title}",
            );
        });

        return back()->with('success', 'Jawaban formulir tugas berhasil dikirim.');
    }

    public function generateNextOccurrence(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('create', Task::class);

        $child = $this->recurringTasks->spawnOccurrence($task);

        if (! $child) {
            return back()->with('error', 'Tidak ada jadwal berulang berikutnya untuk tugas ini (sudah melewati batas akhir atau bukan tugas berulang).');
        }

        return back()->with('success', "Jadwal tugas berulang berikutnya berhasil dibuat: {$child->title}");
    }
}

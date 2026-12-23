<?php

namespace App\Http\Controllers\Roles\ProgramLeader;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Models\Program;
use App\Domains\Program\Models\ProgramAnnouncement;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProgramCommunicationController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $programsQuery = Program::query()->with('project:id,code,name');

        if ($user->hasRole(RoleName::ProgramLeader->value)) {
            $programsQuery->where('program_leader_id', $user->id);
        } elseif ($user->hasRole(RoleName::Volunteer->value)) {
            $programsQuery->whereHas('members', fn ($q) => $q->where('user_id', $user->id));
        } elseif ($user->hasRole(RoleName::ProjectOfficer->value)) {
            $programsQuery->whereHas('project', fn ($q) => $q->where('project_officer_id', $user->id));
        }

        $programs = $programsQuery->orderBy('name')->get(['id', 'project_id', 'code', 'name']);
        $programIds = $programs->pluck('id')->all();

        $announcements = ProgramAnnouncement::query()
            ->with(['program:id,code,name', 'author:id,name'])
            ->when(! $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Board->value]), fn ($q) => $q->whereIn('program_id', $programIds))
            ->orderByDesc('is_pinned')
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (ProgramAnnouncement $a) => [
                'id' => $a->id,
                'program_id' => $a->program_id,
                'program_code' => $a->program?->code,
                'program_name' => $a->program?->name,
                'author_name' => $a->author?->name ?? 'Project Leader',
                'category' => $a->category,
                'title' => $a->title,
                'message' => $a->message,
                'is_pinned' => $a->is_pinned,
                'created_at' => $a->created_at?->toIso8601String(),
            ]);

        $canBroadcast = $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::ProjectOfficer->value,
            RoleName::ProgramLeader->value,
        ]);

        $component = match (true) {
            $user->hasRole(RoleName::Volunteer->value) => 'roles/volunteer/Communication',
            $user->hasRole(RoleName::ProjectOfficer->value) => 'roles/project-officer/Communication',
            default => 'roles/program-leader/Communication',
        };

        return Inertia::render($component, [
            'announcements' => $announcements,
            'programs' => $programs->map(fn (Program $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'project_code' => $p->project?->code,
            ]),
            'canBroadcast' => $canBroadcast,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::ProjectOfficer->value,
            RoleName::ProgramLeader->value,
        ]), 403);

        $validated = $request->validate([
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'category' => ['required', Rule::in(['announcement', 'schedule', 'reminder', 'coordination'])],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:4000'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $program = Program::findOrFail($validated['program_id']);

        // Project Leader hanya boleh mengirim pengumuman di program yang dipimpinnya
        if ($user->hasRole(RoleName::ProgramLeader->value)) {
            abort_unless($program->isLedBy($user), 403, 'Anda hanya dapat mengirim komunikasi untuk program yang Anda pimpin.');
        }

        $announcement = ProgramAnnouncement::create([
            'program_id' => $program->id,
            'author_id' => $user->id,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'message' => $validated['message'],
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
        ]);

        $this->auditLog->record(
            action: 'program.announcement_posted',
            actor: $user,
            subject: $announcement,
            description: "Mengirim komunikasi program ({$program->code}): {$announcement->title}",
        );

        return back()->with('success', 'Pengumuman & catatan koordinasi program berhasil dikirim.');
    }
}

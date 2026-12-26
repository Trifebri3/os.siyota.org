<?php

namespace App\Http\Controllers\Program;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Document\Models\Folder;
use App\Domains\Program\Actions\CreateProgramAction;
use App\Domains\Program\Actions\UpdateProgramAction;
use App\Domains\Program\Enums\ProgramStatus;
use App\Domains\Program\Models\Program;
use App\Domains\Program\Models\ProgramMember;
use App\Domains\Program\Requests\StoreProgramRequest;
use App\Domains\Program\Requests\UpdateProgramRequest;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectMember;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProgramController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Program::class);

        $user = $request->user();

        $query = Program::query()
            ->with(['project:id,code,name', 'leader:id,name'])
            ->withCount('members');

        if (! $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Board->value])) {
            $query->where(function ($q) use ($user) {
                $q->where('program_leader_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id))
                    ->orWhereHas('project', fn ($p) => $p->where('project_officer_id', $user->id));
            });
        }

        $canViewBudget = $user->canViewBudgetFigures();

        $programs = $query->latest()->paginate(15)->through(fn (Program $prog) => [
            'id' => $prog->id,
            'code' => $prog->code,
            'name' => $prog->name,
            'project_id' => $prog->project_id,
            'project_name' => $prog->project?->name,
            'project_code' => $prog->project?->code,
            'leader_name' => $prog->leader?->name ?? 'Unassigned',
            'status' => $prog->status->value,
            'status_label' => $prog->status->label(),
            'budget_allocation' => $canViewBudget ? (float) $prog->budget_allocation : null,
            'progress_percent' => (float) $prog->progress_percent,
            'members_count' => $prog->members_count,
            'start_date' => $prog->start_date?->format('Y-m-d'),
            'end_date' => $prog->end_date?->format('Y-m-d'),
        ]);

        return Inertia::render('Programs/Index', [
            'programs' => $programs,
        ]);
    }

    public function store(StoreProgramRequest $request, Project $project, CreateProgramAction $action): RedirectResponse
    {
        $this->authorize('create', [Program::class, $project]);

        $program = $action->execute($request->user(), $project, $request->validated());

        return redirect()->route('programs.show', $program)->with('success', "Program {$program->code} created with standard subfolders.");
    }

    public function show(Request $request, Program $program): Response
    {
        $this->authorize('view', $program);

        $program->load([
            'project:id,code,name,project_officer_id',
            'leader:id,name,email',
            'members.user:id,name,email',
            'locations',
        ]);

        $programFolder = Folder::query()
            ->where('program_id', $program->id)
            ->where(function ($q) {
                $q->whereNull('parent_id')
                    ->orWhereHas('parent', fn ($p) => $p->whereNull('program_id'));
            })
            ->first();

        $activeUsers = User::where('membership_status', MembershipStatus::Active->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('Programs/Show', [
            'program' => [
                'id' => $program->id,
                'code' => $program->code,
                'name' => $program->name,
                'description' => $program->description,
                'objectives' => $program->objectives,
                'targets_summary' => $program->targets_summary,
                'status' => $program->status->value,
                'status_label' => $program->status->label(),
                'start_date' => $program->start_date?->format('Y-m-d'),
                'end_date' => $program->end_date?->format('Y-m-d'),
                'budget_allocation' => $request->user()->canViewBudgetFigures() ? (float) $program->budget_allocation : null,
                'progress_percent' => (float) $program->progress_percent,
                'project' => $program->project,
                'leader' => $program->leader,
                'program_leader_id' => $program->program_leader_id,
                'root_folder_id' => $programFolder?->id,
                'members' => $program->members->map(fn ($m) => [
                    'id' => $m->id,
                    'user_id' => $m->user_id,
                    'name' => $m->user?->name,
                    'email' => $m->user?->email,
                    'role_in_program' => $m->role_in_program,
                ]),
            ],
            'canUpdate' => $request->user()->can('update', $program),
            'canManageMembers' => $request->user()->can('manageMembers', $program),
            'statusOptions' => array_map(fn ($s) => ['value' => $s->value, 'label' => $s->label()], ProgramStatus::cases()),
            'users' => $activeUsers,
        ]);
    }

    public function update(UpdateProgramRequest $request, Program $program, UpdateProgramAction $action): RedirectResponse
    {
        $this->authorize('update', $program);

        $action->execute($request->user(), $program, $request->validated());

        return back()->with('success', 'Program updated successfully.');
    }

    public function addMember(Request $request, Program $program): RedirectResponse
    {
        $this->authorize('manageMembers', $program);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_in_program' => ['required', 'string', 'max:64'],
        ]);

        ProgramMember::updateOrCreate(
            ['program_id' => $program->id, 'user_id' => $validated['user_id']],
            ['role_in_program' => $validated['role_in_program'], 'assigned_at' => now()]
        );

        ProjectMember::firstOrCreate(
            ['project_id' => $program->project_id, 'user_id' => $validated['user_id']],
            ['role_in_project' => 'member', 'joined_at' => now()]
        );

        return back()->with('success', 'Member assigned to program.');
    }

    public function removeMember(Program $program, ProgramMember $member): RedirectResponse
    {
        $this->authorize('manageMembers', $program);
        abort_unless($member->program_id === $program->id, 404);

        $member->delete();

        return back()->with('success', 'Member removed from program.');
    }
}

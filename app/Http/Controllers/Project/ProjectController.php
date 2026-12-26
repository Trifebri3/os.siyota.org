<?php

namespace App\Http\Controllers\Project;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Document\Models\Folder;
use App\Domains\Organization\Models\Organization;
use App\Domains\Project\Actions\CreateProjectAction;
use App\Domains\Project\Actions\UpdateProjectAction;
use App\Domains\Project\Enums\ProjectStatus;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectMember;
use App\Domains\Project\Requests\StoreProjectRequest;
use App\Domains\Project\Requests\UpdateProjectRequest;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Project::class);

        $user = $request->user();
        $statusFilter = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Project::query()
            ->with(['projectOfficer:id,name', 'boardSupervisor:id,name'])
            ->withCount(['programs', 'members']);

        if (! $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Board->value])) {
            $query->where(function ($q) use ($user) {
                $q->where('project_officer_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id))
                    ->orWhereHas('programs', function ($p) use ($user) {
                        $p->where('program_leader_id', $user->id)
                            ->orWhereHas('members', fn ($pm) => $pm->where('user_id', $user->id));
                    });
            });
        }

        $canViewBudget = $user->canViewBudgetFigures();

        $projects = $query
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Project $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'description' => $p->description,
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
                'start_date' => $p->start_date?->format('Y-m-d'),
                'end_date' => $p->end_date?->format('Y-m-d'),
                'total_budget' => $canViewBudget ? (float) $p->total_budget : null,
                'target_beneficiaries' => $p->target_beneficiaries,
                'project_officer' => $p->projectOfficer?->name,
                'programs_count' => $p->programs_count,
                'members_count' => $p->members_count,
            ]);

        $activeUsers = User::where('membership_status', MembershipStatus::Active->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
            'filters' => ['search' => $search, 'status' => $statusFilter],
            'statusOptions' => array_map(fn ($s) => ['value' => $s->value, 'label' => $s->label()], ProjectStatus::cases()),
            'canCreate' => $user->can('projects.create'),
            'users' => $activeUsers,
        ]);
    }

    public function store(StoreProjectRequest $request, CreateProjectAction $action): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $organization = Organization::query()->firstOrFail();
        $project = $action->execute($request->user(), $organization, $request->validated());

        return redirect()->route('projects.show', $project)->with('success', "Project {$project->code} created with standard folder structure.");
    }

    public function show(Request $request, Project $project): Response
    {
        $this->authorize('view', $project);

        $project->load([
            'projectOfficer:id,name,email',
            'boardSupervisor:id,name,email',
            'phases',
            'members.user:id,name,email',
            'programs' => fn ($q) => $q->with('leader:id,name')->withCount('members')->latest(),
        ]);

        $rootFolder = Folder::query()
            ->where('project_id', $project->id)
            ->whereNull('parent_id')
            ->first();

        $activeUsers = User::where('membership_status', MembershipStatus::Active->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('Projects/Show', [
            'project' => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'description' => $project->description,
                'background' => $project->background,
                'objectives' => $project->objectives,
                'expected_outputs' => $project->expected_outputs,
                'expected_outcomes' => $project->expected_outcomes,
                'expected_impact' => $project->expected_impact,
                'start_date' => $project->start_date?->format('Y-m-d'),
                'end_date' => $project->end_date?->format('Y-m-d'),
                'status' => $project->status->value,
                'status_label' => $project->status->label(),
                'publication_status' => $project->publication_status->value,
                'total_budget' => $request->user()->canViewBudgetFigures() ? (float) $project->total_budget : null,
                'target_beneficiaries' => $project->target_beneficiaries,
                'carbon_baseline_kg' => $project->carbon_baseline_kg !== null ? (float) $project->carbon_baseline_kg : null,
                'project_officer' => $project->projectOfficer,
                'board_supervisor' => $project->boardSupervisor,
                'root_folder_id' => $rootFolder?->id,
                'phases' => $project->phases->map(fn ($ph) => [
                    'id' => $ph->id,
                    'name' => $ph->name,
                    'description' => $ph->description,
                    'sort_order' => $ph->sort_order,
                    'start_date' => $ph->start_date?->format('Y-m-d'),
                    'end_date' => $ph->end_date?->format('Y-m-d'),
                    'status' => $ph->status,
                ]),
                'members' => $project->members->map(fn ($m) => [
                    'id' => $m->id,
                    'user_id' => $m->user_id,
                    'name' => $m->user?->name,
                    'email' => $m->user?->email,
                    'role_in_project' => $m->role_in_project,
                ]),
                'programs' => $project->programs->map(fn ($prog) => [
                    'id' => $prog->id,
                    'code' => $prog->code,
                    'name' => $prog->name,
                    'status' => $prog->status->value,
                    'status_label' => $prog->status->label(),
                    'leader_name' => $prog->leader?->name ?? 'Unassigned',
                    'budget_allocation' => $request->user()->canViewBudgetFigures() ? (float) $prog->budget_allocation : null,
                    'progress_percent' => (float) $prog->progress_percent,
                    'members_count' => $prog->members_count,
                ]),
            ],
            'canUpdate' => $request->user()->can('update', $project),
            'canPublish' => $request->user()->can('portal.publish'),
            'canCreateProgram' => $request->user()->can('create', [\App\Domains\Program\Models\Program::class, $project]),
            'statusOptions' => array_map(fn ($s) => ['value' => $s->value, 'label' => $s->label()], ProjectStatus::cases()),
            'users' => $activeUsers,
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project, UpdateProjectAction $action): RedirectResponse
    {
        $this->authorize('update', $project);

        $action->execute($request->user(), $project, $request->validated());

        return back()->with('success', 'Project updated successfully.');
    }

    public function storePhase(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', 'string', 'in:pending,in_progress,completed'],
        ]);

        $project->phases()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $project->phases()->count() + 1,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'status' => $validated['status'] ?? 'pending',
        ]);

        return back()->with('success', 'Project phase added.');
    }

    public function addMember(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_in_project' => ['required', 'string', 'max:64'],
        ]);

        ProjectMember::updateOrCreate(
            ['project_id' => $project->id, 'user_id' => $validated['user_id']],
            ['role_in_project' => $validated['role_in_project'], 'joined_at' => now()]
        );

        return back()->with('success', 'Project member assigned.');
    }
}

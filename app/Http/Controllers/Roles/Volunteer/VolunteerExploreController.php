<?php

namespace App\Http\Controllers\Roles\Volunteer;

use App\Domains\Calendar\Models\Event;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectJoinRequest;
use App\Domains\Project\Models\ProjectMember;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VolunteerExploreController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isYotaMember = ($user->membership_type ?? 'non_member') === 'yota_member';

        $joinedProjectIds = ProjectMember::where('user_id', $user->id)->pluck('project_id')->all();

        $openProjects = Project::query()
            ->with(['programs' => fn ($q) => $q->select('id', 'project_id', 'code', 'name', 'description', 'status', 'progress_percent', 'start_date', 'end_date')])
            ->where('is_open_for_members', true)
            ->whereIn('status', ['active', 'planning', 'preparation'])
            ->latest()
            ->get()
            ->map(fn (Project $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'description' => $p->description,
                'status' => $p->status->label(),
                'has_redeem_code' => ! empty($p->redeem_code),
                'already_joined' => in_array($p->id, $joinedProjectIds, true),
                'target_beneficiaries' => $p->target_beneficiaries,
                'programs' => $p->programs->map(fn (Program $pr) => [
                    'id' => $pr->id,
                    'code' => $pr->code,
                    'name' => $pr->name,
                    'description' => $pr->description,
                    'status' => $pr->status->label(),
                    'progress_percent' => (float) $pr->progress_percent,
                ])->values(),
            ]);

        $upcomingEvents = Event::query()
            ->with(['project:id,code,name', 'program:id,code,name'])
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(10)
            ->get()
            ->map(fn (Event $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'category' => $e->category,
                'starts_at' => $e->starts_at->toIso8601String(),
                'location' => $e->location,
                'project_name' => $e->project?->name,
                'program_name' => $e->program?->name,
            ]);

        $myRequests = ProjectJoinRequest::query()
            ->with(['project:id,code,name', 'program:id,code,name'])
            ->where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(fn (ProjectJoinRequest $r) => [
                'id' => $r->id,
                'project_code' => $r->project?->code,
                'project_name' => $r->project?->name,
                'program_name' => $r->program?->name,
                'redeem_code_used' => $r->redeem_code_used,
                'status' => $r->status,
                'created_at' => $r->created_at?->toIso8601String(),
            ]);

        return Inertia::render('roles/volunteer/Explore', [
            'isYotaMember' => $isYotaMember,
            'openProjects' => $openProjects,
            'upcomingEvents' => $upcomingEvents,
            'myRequests' => $myRequests,
        ]);
    }

    public function redeem(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            ($user->membership_type ?? 'non_member') === 'yota_member',
            403,
            'Hanya Anggota YOTA yang dapat melakukan redeem kode proyek. Non-anggota wajib melalui undangan.'
        );

        $validated = $request->validate([
            'redeem_code' => ['required', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $code = strtoupper(trim($validated['redeem_code']));
        $project = Project::whereRaw('UPPER(redeem_code) = ?', [$code])->first();

        if (! $project) {
            return back()->withErrors(['redeem_code' => 'Kode redeem proyek tidak ditemukan. Periksa kembali kode dari Admin.']);
        }

        if (ProjectMember::where('project_id', $project->id)->where('user_id', $user->id)->exists()) {
            return back()->with('success', "Anda sudah terdaftar sebagai anggota proyek {$project->name}.");
        }

        $req = ProjectJoinRequest::firstOrCreate(
            ['project_id' => $project->id, 'user_id' => $user->id, 'status' => 'pending'],
            [
                'redeem_code_used' => $code,
                'note' => $validated['note'] ?? 'Redeem kode proyek oleh Anggota YOTA',
            ]
        );

        $this->auditLog->record(
            action: 'project.redeem_requested',
            actor: $user,
            subject: $req,
            description: "Anggota YOTA mengajukan redeem proyek {$project->code} dengan kode {$code}",
        );

        return back()->with('success', "Kode redeem berhasil dikirim untuk proyek {$project->name}! Menunggu ACC Admin.");
    }

    public function requestJoin(Request $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            ($user->membership_type ?? 'non_member') === 'yota_member',
            403,
            'Hanya Anggota YOTA yang dapat mengajukan gabung program secara mandiri.'
        );

        $validated = $request->validate([
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        ProjectJoinRequest::firstOrCreate(
            [
                'project_id' => $project->id,
                'program_id' => $validated['program_id'] ?? null,
                'user_id' => $user->id,
                'status' => 'pending',
            ],
            [
                'note' => $validated['note'] ?? 'Pengajuan gabung program oleh Anggota YOTA',
            ]
        );

        return back()->with('success', "Permintaan bergabung ke {$project->name} berhasil dikirim untuk ACC Admin.");
    }
}

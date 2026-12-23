<?php

namespace App\Http\Controllers\Roles\Volunteer;

use App\Domains\Attendance\Models\Attendance;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Impact\Models\ImpactStory;
use App\Domains\Performance\Models\SelfEvaluation;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Domains\Reporting\Models\Logbook;
use App\Domains\Reporting\Models\ProgressReport;
use App\Domains\Task\Enums\TaskStatus;
use App\Domains\Task\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VolunteerContributionController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $projects = Project::query()
            ->where(function ($q) use ($user) {
                $q->whereHas('members', fn ($m) => $m->where('user_id', $user->id))
                    ->orWhereHas('programs.members', fn ($pm) => $pm->where('user_id', $user->id));
            })
            ->get(['id', 'code', 'name', 'status']);

        $programs = Program::query()
            ->whereHas('members', fn ($m) => $m->where('user_id', $user->id))
            ->get(['id', 'project_id', 'code', 'name', 'status']);

        $completedTasks = Task::whereHas('assignees', fn ($q) => $q->where('users.id', $user->id))
            ->where('status', TaskStatus::Completed->value)
            ->count();

        $totalTasks = Task::whereHas('assignees', fn ($q) => $q->where('users.id', $user->id))->count();

        $attendances = Attendance::where('user_id', $user->id)
            ->whereIn('attendance_status', ['present', 'late'])
            ->count();

        $logbooksCount = Logbook::where('user_id', $user->id)->count();
        $contributionMinutes = (int) Logbook::where('user_id', $user->id)->sum('time_spent_minutes');
        $contributionHours = round($contributionMinutes / 60, 1);

        $approvedReports = ProgressReport::where('author_id', $user->id)
            ->where('status', 'approved')
            ->count();

        $evaluations = SelfEvaluation::where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get(['id', 'period_label', 'overall_score', 'status', 'created_at']);

        // Verified Recognition Badges (berbasis kontribusi terverifikasi, bukan sekadar kehadiran)
        $recognitions = [];
        if ($completedTasks >= 1) {
            $recognitions[] = [
                'title' => 'Eksekutor Tugas Andal',
                'description' => "Menyelesaikan {$completedTasks} tugas lapangan dengan dokumentasi.",
                'verified' => true,
            ];
        }
        if ($logbooksCount >= 1) {
            $recognitions[] = [
                'title' => 'Pencatat Kontribusi Aktif',
                'description' => "Tercatat {$contributionHours} jam kontribusi di {$logbooksCount} logbook.",
                'verified' => true,
            ];
        }
        if ($approvedReports >= 1) {
            $recognitions[] = [
                'title' => 'Pelapor Terverifikasi',
                'description' => "{$approvedReports} laporan kegiatan telah disetujui Project Officer.",
                'verified' => true,
            ];
        }

        $stories = ImpactStory::query()
            ->with(['project:id,code,name', 'program:id,code,name'])
            ->where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(fn (ImpactStory $s) => [
                'id' => $s->id,
                'title' => $s->title,
                'story' => $s->story,
                'photo_url' => $s->photoUrl(),
                'status' => $s->status,
                'project_name' => $s->project?->name,
                'program_name' => $s->program?->name,
                'created_at' => $s->created_at?->toIso8601String(),
            ]);

        return Inertia::render('roles/volunteer/Contributions', [
            'record' => [
                'total_projects' => $projects->count(),
                'total_programs' => $programs->count(),
                'total_attendances' => $attendances,
                'completed_tasks' => $completedTasks,
                'total_tasks' => $totalTasks,
                'contribution_hours' => $contributionHours,
                'logbooks_count' => $logbooksCount,
                'approved_reports' => $approvedReports,
            ],
            'recognitions' => $recognitions,
            'development' => [
                'education' => $user->education,
                'interests' => $user->interests,
                'bio' => $user->bio,
                'evaluations' => $evaluations->map(fn ($e) => [
                    'id' => $e->id,
                    'period_label' => $e->period_label,
                    'overall_score' => $e->overall_score,
                    'status' => $e->status,
                ]),
            ],
            'stories' => $stories,
            'projects' => $projects,
            'programs' => $programs,
        ]);
    }

    public function storeStory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'title' => ['required', 'string', 'max:255'],
            'story' => ['required', 'string', 'max:4000'],
            'photo' => ['nullable', 'image', 'max:6144'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('impact-stories', 'public');
        }

        $story = ImpactStory::create([
            'user_id' => $request->user()->id,
            'project_id' => $validated['project_id'] ?? null,
            'program_id' => $validated['program_id'] ?? null,
            'title' => $validated['title'],
            'story' => $validated['story'],
            'photo_path' => $photoPath,
            'status' => 'submitted',
        ]);

        $this->auditLog->record(
            action: 'impact_story.submitted',
            actor: $request->user(),
            subject: $story,
            description: "Mengirim Impact Story: {$story->title}",
        );

        return back()->with('success', 'Impact Story berhasil dikirim untuk dokumentasi dampak organisasi.');
    }
}

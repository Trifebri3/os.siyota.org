<?php

namespace App\Http\Controllers\Governance;

use App\Domains\Governance\Models\FinalReport;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Governance\Services\FinalReportCompilerService;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinalReportController extends Controller
{
    public function __construct(
        private readonly FinalReportCompilerService $compiler,
        private readonly AuditLogService $auditLog,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->can('final_reports.generate') || $user->can('final_reports.approve'), 403);

        $reports = FinalReport::query()
            ->with(['project:id,code,name', 'generator:id,name', 'approver:id,name'])
            ->latest()
            ->get()
            ->map(fn (FinalReport $r) => [
                'id' => $r->id,
                'project_code' => $r->project?->code,
                'project_name' => $r->project?->name,
                'version' => $r->version,
                'title' => $r->title,
                'status' => $r->status,
                'generator_name' => $r->generator?->name,
                'approver_name' => $r->approver?->name,
                'approved_at' => $r->approved_at?->toIso8601String(),
                'compiled_snapshot' => $r->compiled_snapshot,
                'can_approve' => $user->can('final_reports.approve') && $r->status === 'draft',
            ]);

        return Inertia::render('Reports/FinalReports', [
            'reports' => $reports,
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'canGenerate' => $user->can('final_reports.generate'),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('final_reports.generate'), 403);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $project = Project::findOrFail($validated['project_id']);
        $nextVersion = (int) FinalReport::where('project_id', $project->id)->max('version') + 1;
        $snapshot = $this->compiler->compile($project);

        $report = FinalReport::create([
            'project_id' => $project->id,
            'version' => $nextVersion,
            'title' => ! empty($validated['title']) ? $validated['title'] : "{$project->code} Final Project Report v{$nextVersion}",
            'compiled_snapshot' => $snapshot,
            'status' => 'draft',
            'generated_by' => $request->user()->id,
        ]);

        $this->auditLog->record(
            action: 'final_report.generated',
            actor: $request->user(),
            subject: $report,
            description: "Compiled 17-section Final Report v{$nextVersion} for {$project->code}",
        );

        return back()->with('success', "Final report v{$nextVersion} compiled across all 17 verified sections.");
    }

    public function approve(Request $request, FinalReport $finalReport): RedirectResponse
    {
        abort_unless($request->user()->can('final_reports.approve'), 403);

        $finalReport->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $this->auditLog->record(
            action: 'final_report.approved',
            actor: $request->user(),
            subject: $finalReport,
            description: "Approved Final Report: {$finalReport->title}",
        );

        return back()->with('success', 'Final report approved for export and publication.');
    }

    public function exportCsv(Request $request, FinalReport $finalReport): StreamedResponse
    {
        abort_unless($request->user()->can('final_reports.generate') || $request->user()->can('final_reports.approve'), 403);
        abort_unless($finalReport->status === 'approved', 403, 'Final report must be approved before export.');

        $filename = 'final-report-'.$finalReport->project->code.'-v'.$finalReport->version.'.csv';
        $sections = $finalReport->compiled_snapshot['sections'] ?? [];

        return response()->streamDownload(function () use ($sections) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Section', 'Data (JSON)']);
            foreach ($sections as $key => $value) {
                fputcsv($out, [$key, is_scalar($value) ? (string) $value : json_encode($value)]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}

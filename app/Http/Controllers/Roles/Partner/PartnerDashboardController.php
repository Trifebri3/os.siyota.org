<?php

namespace App\Http\Controllers\Roles\Partner;

use App\Domains\Project\Models\Project;
use App\Domains\Reporting\Models\ProgressReport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PartnerDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $grantedProjects = Project::whereHas('members', fn ($q) => $q->where('user_id', $user->id))
            ->withCount('programs')
            ->get(['id', 'code', 'name', 'status', 'target_beneficiaries']);

        $approvedReports = ProgressReport::whereIn('project_id', $grantedProjects->pluck('id'))
            ->where('status', 'approved')
            ->latest('approved_at')
            ->limit(6)
            ->get(['id', 'title', 'report_type', 'period_start', 'period_end']);

        return Inertia::render('roles/partner/Dashboard', [
            'projects' => $grantedProjects->map(fn ($p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'status' => $p->status->label(),
                'programs_count' => $p->programs_count,
                'target_beneficiaries' => $p->target_beneficiaries,
            ]),
            'approvedReports' => $approvedReports->map(fn ($r) => [
                'id' => $r->id,
                'title' => $r->title,
                'report_type' => $r->report_type,
                'period' => "{$r->period_start->format('Y-m-d')} → {$r->period_end->format('Y-m-d')}",
            ]),
        ]);
    }
}

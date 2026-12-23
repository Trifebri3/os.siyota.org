<?php

namespace App\Http\Controllers\Roles\SuperAdmin;

use App\Domains\Auth\Enums\InvitationStatus;
use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Models\Invitation;
use App\Domains\Governance\Models\ActivityLog;
use App\Domains\Organization\Models\Organization;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class SuperAdminDashboardController extends Controller
{
    public function index(): Response
    {
        $organization = Organization::query()->with('activeAgreement')->first();

        return Inertia::render('roles/super-admin/Dashboard', [
            'stats' => [
                'active_members' => User::where('membership_status', MembershipStatus::Active->value)->count(),
                'pending_invitations' => Invitation::where('status', InvitationStatus::Pending->value)
                    ->where('expires_at', '>', now())
                    ->count(),
                'projects_count' => Project::count(),
                'programs_count' => Program::count(),
                'audit_events_7d' => ActivityLog::where('created_at', '>=', now()->subDays(7))->count(),
                'agreement_version' => $organization?->activeAgreement?->version ?? '—',
            ],
            'recentLogs' => ActivityLog::with('actor:id,name')
                ->latest('created_at')
                ->limit(6)
                ->get()
                ->map(fn ($l) => [
                    'id' => $l->id,
                    'action' => $l->action,
                    'description' => $l->description,
                    'actor' => $l->actor?->name ?? 'System',
                    'created_at' => $l->created_at?->toIso8601String(),
                ]),
        ]);
    }
}

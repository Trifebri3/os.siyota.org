<?php

namespace App\Http\Controllers\Attendance;

use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Organization\Models\Organization;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberQrVerifyController extends Controller
{
    /**
     * Dual-behavior QR endpoint:
     * 1. Public / regular scan -> Displays official Member Biodata & Verified Badge (safe public fields only).
     * 2. Admin / Project Officer / Program Leader (with `attendance.scan`) -> Also displays
     *    the integrated Quick Attendance Check-In panel for open attendance sessions.
     */
    public function show(Request $request, string $qrToken): Response
    {
        $organization = Organization::query()->first();

        $member = User::query()
            ->with('organizationMember')
            ->where('qr_token', $qrToken)
            ->first();

        $viewer = $request->user();
        $canRecordAttendance = $viewer !== null && $viewer->can('attendance.scan');

        $openSessions = $canRecordAttendance
            ? AttendanceSession::query()
                ->with('event:id,title,starts_at,location')
                ->where('status', 'open')
                ->where('opens_at', '<=', now())
                ->where('closes_at', '>=', now())
                ->latest()
                ->get()
                ->map(fn (AttendanceSession $s) => [
                    'id' => $s->id,
                    'event_title' => $s->event?->title,
                    'location' => $s->event?->location,
                    'require_selfie' => $s->require_selfie,
                    'require_gps' => $s->require_gps,
                ])
                ->values()
            : collect();

        $isVerifiedActive = $member !== null && $member->membership_status === MembershipStatus::Active;

        $memberProjects = $member
            ? Project::query()
                ->where(function ($q) use ($member) {
                    $q->where('project_officer_id', $member->id)
                        ->orWhere('board_supervisor_id', $member->id)
                        ->orWhereHas('members', fn ($m) => $m->where('user_id', $member->id))
                        ->orWhereHas('programs', function ($p) use ($member) {
                            $p->where('program_leader_id', $member->id)
                                ->orWhereHas('members', fn ($pm) => $pm->where('user_id', $member->id));
                        });
                })
                ->get(['code', 'name'])
                ->map(fn ($p) => "{$p->code} — {$p->name}")
                ->values()
                ->all()
            : [];

        $avatarUrl = null;
        if ($member?->avatar_path) {
            $avatarUrl = (str_starts_with($member->avatar_path, 'http://') || str_starts_with($member->avatar_path, 'https://'))
                ? $member->avatar_path
                : '/storage/'.ltrim($member->avatar_path, '/');
        }

        return Inertia::render('Attendance/MemberVerify', [
            'organizationName' => $organization?->name ?? 'Social Project OS',
            'isFound' => $member !== null,
            'isVerifiedActive' => $isVerifiedActive,
            // Strictly whitelisted safe biodata (never expose personal phone, email, or private notes)
            'member' => $member ? [
                'name' => $member->name,
                'avatar_url' => $avatarUrl,
                'member_code' => $member->organizationMember?->member_code ?? '—',
                'job_title' => $member->organizationMember?->job_title ?? 'Anggota',
                'role_label' => RoleName::tryFrom((string) $member->primaryRoleName())?->label() ?? 'Anggota',
                'membership_status' => $member->membership_status?->value,
                'joined_at' => $member->organizationMember?->joined_at?->format('d M Y'),
                'projects' => $memberProjects,
                'qr_token' => $canRecordAttendance ? $member->qr_token : null,
            ] : null,
            'canRecordAttendance' => $canRecordAttendance,
            'openSessions' => $openSessions,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Auth\Actions\CreateInvitationAction;
use App\Domains\Auth\Actions\RevokeInvitationAction;
use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Auth\Models\Invitation;
use App\Domains\Auth\Requests\StoreInvitationRequest;
use App\Domains\Organization\Models\Organization;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function showAccept(string $token): Response
    {
        $invitation = Invitation::query()
            ->with('organization')
            ->where('token', $token)
            ->first();

        $usable = $invitation !== null && $invitation->isUsable();

        return Inertia::render('Auth/InvitationAccept', [
            'invitation' => $invitation ? [
                'token' => $invitation->token,
                'email' => $invitation->email,
                'role_name' => $invitation->role_name,
                'role_label' => RoleName::tryFrom($invitation->role_name)?->label() ?? $invitation->role_name,
                'organization_name' => $invitation->organization->name,
                'status' => $invitation->status->value,
                'expires_at' => $invitation->expires_at->toIso8601String(),
                'is_usable' => $usable,
            ] : null,
        ]);
    }

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Invitation::class);

        $user = $request->user();
        $invitableRoles = $user->hasRole(RoleName::SuperAdmin->value)
            ? RoleName::cases()
            : array_filter(RoleName::cases(), fn (RoleName $r) => in_array($r->value, RoleName::projectOfficerInvitable(), true));

        $invitations = Invitation::query()
            ->with(['inviter:id,name,email', 'project:id,code,name'])
            ->latest()
            ->paginate(15)
            ->through(fn (Invitation $inv) => [
                'id' => $inv->id,
                'email' => $inv->email,
                'role_name' => $inv->role_name,
                'role_label' => RoleName::tryFrom($inv->role_name)?->label() ?? $inv->role_name,
                'project_label' => $inv->project ? "{$inv->project->code} — {$inv->project->name}" : null,
                'status' => $inv->isExpired() && $inv->status->value === 'pending' ? 'expired' : $inv->status->value,
                'expires_at' => $inv->expires_at->toIso8601String(),
                'accepted_at' => $inv->accepted_at?->toIso8601String(),
                'invited_by' => $inv->inviter?->name,
                'accept_url' => route('invitations.accept', ['token' => $inv->token]),
                'can_revoke' => $inv->isUsable(),
            ]);

        $pendingMembers = $user->hasRole(RoleName::SuperAdmin->value)
            ? User::query()
                ->with('organizationMember')
                ->where('membership_status', MembershipStatus::PendingApproval->value)
                ->latest()
                ->get()
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'member_code' => $u->organizationMember?->member_code,
                    'created_at' => $u->created_at?->toIso8601String(),
                ])
                ->values()
            : collect();

        return Inertia::render('Admin/Invitations/Index', [
            'invitations' => $invitations,
            'invitableRoles' => array_values(array_map(fn (RoleName $r) => [
                'value' => $r->value,
                'label' => $r->label(),
            ], $invitableRoles)),
            'isSuperAdmin' => $user->hasRole(RoleName::SuperAdmin->value),
            'pendingMembers' => $pendingMembers,
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(StoreInvitationRequest $request, CreateInvitationAction $action): RedirectResponse
    {
        $this->authorize('create', Invitation::class);

        $organization = Organization::query()->firstOrFail();
        $invitation = $action->execute($request->user(), $organization, $request->validated());

        if ($action->lastMailError !== null) {
            return back()->with('error', "Undangan untuk {$invitation->email} dibuat, namun email gagal terkirim ({$action->lastMailError}). Anda tetap bisa menyalin link undangan.");
        }

        return back()->with('success', "Undangan berhasil dibuat & email undangan telah dikirim ke {$invitation->email}.");
    }

    public function resend(Request $request, Invitation $invitation, CreateInvitationAction $action): RedirectResponse
    {
        $this->authorize('create', Invitation::class);

        if (! $invitation->isUsable()) {
            return back()->with('error', 'Undangan ini sudah tidak aktif atau kedaluwarsa.');
        }

        if (! $action->sendEmail($invitation)) {
            return back()->with('error', "Gagal mengirim ulang email ke {$invitation->email}: {$action->lastMailError}");
        }

        return back()->with('success', "Email undangan berhasil dikirim ulang ke {$invitation->email}.");
    }

    public function revoke(Request $request, Invitation $invitation, RevokeInvitationAction $action): RedirectResponse
    {
        $this->authorize('revoke', $invitation);

        $action->execute($request->user(), $invitation);

        return back()->with('success', 'Undangan berhasil dicabut.');
    }
}

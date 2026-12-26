<?php

namespace App\Http\Controllers\Roles\SuperAdmin;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Models\ProgramMember;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectJoinRequest;
use App\Domains\Project\Models\ProjectMember;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SuperAdminYotaController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(): Response
    {
        $projects = Project::orderBy('name')->get(['id', 'code', 'redeem_code', 'name', 'status', 'is_open_for_members']);

        $joinRequests = ProjectJoinRequest::query()
            ->with(['project:id,code,name', 'program:id,code,name', 'user:id,name,email,membership_type', 'reviewer:id,name'])
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (ProjectJoinRequest $r) => [
                'id' => $r->id,
                'user_name' => $r->user?->name,
                'user_email' => $r->user?->email,
                'membership_type' => $r->user?->membership_type ?? 'non_member',
                'project_code' => $r->project?->code,
                'project_name' => $r->project?->name,
                'program_name' => $r->program?->name,
                'redeem_code_used' => $r->redeem_code_used,
                'note' => $r->note,
                'status' => $r->status,
                'reviewer_name' => $r->reviewer?->name,
                'created_at' => $r->created_at?->toIso8601String(),
            ]);

        $volunteers = User::query()
            ->role(RoleName::Volunteer->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'membership_status', 'membership_type', 'created_at'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'membership_status' => $u->membership_status?->value,
                'membership_type' => $u->membership_type ?? 'non_member',
                'created_at' => $u->created_at?->toIso8601String(),
            ]);

        $allUsers = User::query()
            ->with('roles')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'yota_id', 'phone', 'membership_status', 'membership_type', 'created_at'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'yota_id' => $u->yota_id,
                'role' => $u->primaryRoleName() ?? '',
                'role_label' => RoleName::tryFrom((string) $u->primaryRoleName())?->label() ?? ($u->primaryRoleName() ?? 'Belum ada role'),
                'membership_status' => $u->membership_status?->value ?? 'active',
                'membership_type' => $u->membership_type ?? 'non_member',
            ]);

        $roleOptions = array_map(fn (RoleName $r) => [
            'value' => $r->value,
            'label' => $r->label(),
        ], RoleName::cases());

        return Inertia::render('roles/super-admin/YotaManagement', [
            'registrationLink' => url('/register/yota-member'),
            'projects' => $projects->map(fn (Project $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'redeem_code' => $p->redeem_code,
                'name' => $p->name,
                'is_open_for_members' => (bool) $p->is_open_for_members,
            ]),
            'joinRequests' => $joinRequests,
            'volunteers' => $volunteers,
            'allUsers' => $allUsers,
            'roleOptions' => $roleOptions,
        ]);
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        $allowedRoles = array_map(fn (RoleName $r) => $r->value, RoleName::cases());

        $validated = $request->validate([
            'role_name' => ['required', Rule::in($allowedRoles)],
            'membership_status' => ['required', Rule::in(['active', 'pending_approval', 'suspended', 'inactive'])],
        ]);

        $user->syncRoles([$validated['role_name']]);
        $user->update(['membership_status' => $validated['membership_status']]);
        $user->organizationMember?->update(['status' => $validated['membership_status']]);

        $roleLabel = RoleName::tryFrom($validated['role_name'])?->label() ?? $validated['role_name'];

        $this->auditLog->record(
            action: 'user.role.updated',
            actor: $request->user(),
            subject: $user,
            description: "Super Admin mengubah role {$user->email} menjadi {$roleLabel} (status: {$validated['membership_status']})",
            request: $request,
        );

        return back()->with('success', "Role {$user->name} berhasil diubah menjadi {$roleLabel}.");
    }

    public function updateProjectRedeem(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'redeem_code' => ['nullable', 'string', 'max:40', Rule::unique('projects', 'redeem_code')->ignore($project->id)],
            'is_open_for_members' => ['required', 'boolean'],
            'auto_generate' => ['nullable', 'boolean'],
        ]);

        $code = ! empty($validated['auto_generate'])
            ? 'YOTA-'.strtoupper(Str::random(6))
            : (! empty($validated['redeem_code']) ? strtoupper(trim($validated['redeem_code'])) : null);

        $project->update([
            'redeem_code' => $code,
            'is_open_for_members' => $validated['is_open_for_members'],
        ]);

        return back()->with('success', "Pengaturan redeem proyek {$project->code} diperbarui (Kode: ".($code ?? 'Tidak ada').').');
    }

    public function reviewJoinRequest(Request $request, ProjectJoinRequest $joinRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        DB::transaction(function () use ($request, $joinRequest, $validated) {
            $joinRequest->update([
                'status' => $validated['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            if ($validated['decision'] === 'approved') {
                ProjectMember::firstOrCreate(
                    ['project_id' => $joinRequest->project_id, 'user_id' => $joinRequest->user_id],
                    ['project_role' => 'volunteer', 'joined_at' => now()]
                );

                if ($joinRequest->program_id) {
                    ProgramMember::firstOrCreate(
                        ['program_id' => $joinRequest->program_id, 'user_id' => $joinRequest->user_id],
                        ['program_role' => 'volunteer', 'joined_at' => now()]
                    );
                }
            }

            $this->auditLog->record(
                action: "project.join_request_{$validated['decision']}",
                actor: $request->user(),
                subject: $joinRequest,
                description: "Admin {$validated['decision']} permintaan redeem/gabung proyek untuk user #{$joinRequest->user_id}",
            );
        });

        return back()->with('success', 'Permintaan gabung proyek telah di-'.$validated['decision'].'.');
    }

    public function updateUserMembershipType(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'membership_type' => ['required', Rule::in(['yota_member', 'non_member'])],
            'activate_if_pending' => ['nullable', 'boolean'],
        ]);

        $updates = ['membership_type' => $validated['membership_type']];
        if (! empty($validated['activate_if_pending']) && $user->membership_status === MembershipStatus::PendingApproval) {
            $updates['membership_status'] = MembershipStatus::Active;
            $user->organizationMember?->update(['status' => MembershipStatus::Active]);
        }

        $user->update($updates);

        $this->auditLog->record(
            action: 'user.membership_type_updated',
            actor: $request->user(),
            subject: $user,
            description: "Admin menetapkan label keanggotaan {$user->name} menjadi {$validated['membership_type']}",
        );

        return back()->with('success', "Label keanggotaan {$user->name} berhasil diperbarui.");
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectMember;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccessPendingController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->membership_status !== MembershipStatus::PendingApproval && $user->roles()->count() > 0) {
            return redirect()->route('dashboard');
        }

        $hasRole = $user->roles()->count() > 0;
        $hasProject = ProjectMember::where('user_id', $user->id)->exists()
            || Project::where('project_officer_id', $user->id)->exists();

        return Inertia::render('Auth/PendingAccess', [
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'member_code' => $user->organizationMember?->member_code,
                'has_role' => $hasRole,
                'has_project' => $hasProject,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Super Admin assigns role AND connects the pending Google user to a Project
     * to lift the temporary access block.
     */
    public function approve(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasRole(RoleName::SuperAdmin->value), 403);

        $validated = $request->validate([
            'role_name' => ['required', 'string', Rule::in(RoleName::allValues())],
            'project_id' => [
                Rule::requiredIf(fn () => ! in_array($request->input('role_name'), [
                    RoleName::SuperAdmin->value,
                    RoleName::Board->value,
                ], true)),
                'nullable',
                'integer',
                'exists:projects,id',
            ],
        ], [
            'project_id.required' => 'Proyek wajib dipilih untuk menghubungkan akun ini sebelum akses dibuka.',
        ]);

        DB::transaction(function () use ($request, $user, $validated) {
            $user->syncRoles([$validated['role_name']]);

            if (! empty($validated['project_id'])) {
                $project = Project::findOrFail($validated['project_id']);

                ProjectMember::updateOrCreate(
                    ['project_id' => $project->id, 'user_id' => $user->id],
                    ['role_in_project' => $validated['role_name'], 'joined_at' => now()]
                );

                if ($validated['role_name'] === RoleName::ProjectOfficer->value) {
                    $project->update(['project_officer_id' => $user->id]);
                }
            }

            $user->update([
                'membership_status' => MembershipStatus::Onboarding,
            ]);

            if ($user->organizationMember) {
                $user->organizationMember->update([
                    'status' => MembershipStatus::Onboarding,
                    'invited_by' => $request->user()->id,
                ]);
            }

            $this->auditLog->record(
                action: 'member.approved_and_connected',
                actor: $request->user(),
                subject: $user,
                description: "Super Admin mengaktifkan {$user->email} sebagai {$validated['role_name']} dan membuka blokir akses",
                properties: [
                    'role_name' => $validated['role_name'],
                    'project_id' => $validated['project_id'] ?? null,
                ],
                request: $request,
            );
        });

        return back()->with('success', "Akun {$user->name} berhasil diberi role dan dihubungkan ke proyek. Blokir akses dibuka.");
    }
}

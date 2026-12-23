<?php

namespace App\Http\Controllers\Organization;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\Organization;
use App\Domains\Organization\Requests\UpdateProfileRequest;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function show(Request $request): Response
    {
        $user = $request->user()->load(['organizationMember', 'agreementAcceptances.agreement']);
        $organization = Organization::query()->with('activeAgreement')->first();
        $latestAcceptance = $user->agreementAcceptances->sortByDesc('accepted_at')->first();

        $connectedProjects = Project::query()
            ->where(function ($q) use ($user) {
                $q->where('project_officer_id', $user->id)
                    ->orWhere('board_supervisor_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id))
                    ->orWhereHas('programs', function ($p) use ($user) {
                        $p->where('program_leader_id', $user->id)
                            ->orWhereHas('members', fn ($pm) => $pm->where('user_id', $user->id));
                    });
            })
            ->get(['id', 'code', 'name', 'status'])
            ->map(fn (Project $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'status_label' => $p->status->label(),
            ])
            ->values();

        $connectedPrograms = Program::query()
            ->with('project:id,code,name')
            ->where(function ($q) use ($user) {
                $q->where('program_leader_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id));
            })
            ->get(['id', 'project_id', 'code', 'name', 'status'])
            ->map(fn (Program $pr) => [
                'id' => $pr->id,
                'code' => $pr->code,
                'name' => $pr->name,
                'project_code' => $pr->project?->code,
                'status_label' => $pr->status->label(),
            ])
            ->values();

        return Inertia::render('Profile/Show', [
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
                'domicile' => $user->domicile ?? '',
                'education' => $user->education ?? '',
                'bio' => $user->bio ?? '',
                'organization_experience' => $user->organization_experience ?? '',
                'interests' => $user->interests ?? '',
                'avatar_url' => $this->resolveAvatarUrl($user->avatar_path),
                'qr_token' => $user->qr_token,
                'membership_status' => $user->membership_status?->value,
                'member_code' => $user->organizationMember?->member_code,
                'job_title' => $user->organizationMember?->job_title ?? '',
                'joined_at' => $user->organizationMember?->joined_at?->format('d M Y'),
                'role' => $user->primaryRoleName(),
                'role_label' => RoleName::tryFrom((string) $user->primaryRoleName())?->label() ?? $user->primaryRoleName(),
            ],
            'connectedProjects' => $connectedProjects,
            'connectedPrograms' => $connectedPrograms,
            'agreement' => $organization?->activeAgreement ? [
                'version' => $organization->activeAgreement->version,
                'title' => $organization->activeAgreement->title,
                'rights_content' => $organization->activeAgreement->rights_content,
                'obligations_content' => $organization->activeAgreement->obligations_content,
                'code_of_conduct' => $organization->activeAgreement->code_of_conduct,
                'confidentiality_content' => $organization->activeAgreement->confidentiality_content,
            ] : null,
            'latestAcceptance' => $latestAcceptance ? [
                'version' => $latestAcceptance->agreement?->version,
                'accepted_at' => $latestAcceptance->accepted_at->toIso8601String(),
                'ip_address' => $latestAcceptance->ip_address,
            ] : null,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $avatarPath = $user->avatar_path;
        if ($request->hasFile('avatar')) {
            if ($avatarPath && ! str_starts_with($avatarPath, 'http') && Storage::disk('public')->exists($avatarPath)) {
                Storage::disk('public')->delete($avatarPath);
            }
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'domicile' => $validated['domicile'] ?? null,
            'education' => $validated['education'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'organization_experience' => $validated['organization_experience'] ?? null,
            'interests' => $validated['interests'] ?? null,
            'avatar_path' => $avatarPath,
        ]);

        if ($user->organizationMember && array_key_exists('job_title', $validated)) {
            $user->organizationMember->update([
                'job_title' => $validated['job_title'],
            ]);
        }

        $this->auditLog->record(
            action: 'profile.updated',
            actor: $user,
            subject: $user,
            description: "Pengguna {$user->email} memperbarui profil pribadi",
            request: $request,
        );

        return back()->with('success', 'Profil dan foto berhasil diperbarui.');
    }

    private function resolveAvatarUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return '/storage/'.ltrim($path, '/');
    }
}

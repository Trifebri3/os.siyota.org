<?php

namespace App\Domains\Organization\Actions;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\AgreementAcceptance;
use App\Domains\Organization\Models\MembershipAgreement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompleteOnboardingAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @param  array{name: string, phone?: ?string, bio?: ?string, job_title?: ?string}  $data
     */
    public function execute(User $user, MembershipAgreement $agreement, array $data, Request $request): User
    {
        return DB::transaction(function () use ($user, $agreement, $data, $request): User {
            $user->update([
                'name' => trim($data['name']),
                'phone' => $data['phone'] ?? $user->phone,
                'bio' => $data['bio'] ?? $user->bio,
                'qr_token' => $user->qr_token ?: hash('sha256', Str::uuid()->toString().$user->email),
                'membership_status' => MembershipStatus::Active,
            ]);

            if ($user->organizationMember) {
                $user->organizationMember->update([
                    'job_title' => $data['job_title'] ?? $user->organizationMember->job_title,
                    'status' => MembershipStatus::Active,
                    'joined_at' => $user->organizationMember->joined_at ?? now()->toDateString(),
                ]);
            }

            AgreementAcceptance::firstOrCreate(
                [
                    'membership_agreement_id' => $agreement->id,
                    'user_id' => $user->id,
                ],
                [
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'accepted_at' => now(),
                ]
            );

            $this->auditLog->record(
                action: 'membership.onboarding_completed',
                actor: $user,
                subject: $agreement,
                description: "User {$user->email} completed onboarding and acknowledged agreement v{$agreement->version}",
                properties: [
                    'agreement_id' => $agreement->id,
                    'agreement_version' => $agreement->version,
                ],
                request: $request,
            );

            return $user->fresh(['organizationMember', 'roles']);
        });
    }
}

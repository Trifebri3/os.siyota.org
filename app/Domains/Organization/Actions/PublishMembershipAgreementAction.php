<?php

namespace App\Domains\Organization\Actions;

use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\MembershipAgreement;
use App\Domains\Organization\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PublishMembershipAgreementAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @param  array{version: string, title: string, rights_content: string, obligations_content: string, code_of_conduct: string, confidentiality_content: string}  $data
     */
    public function execute(User $actor, Organization $organization, array $data): MembershipAgreement
    {
        return DB::transaction(function () use ($actor, $organization, $data): MembershipAgreement {
            $organization->membershipAgreements()->where('is_active', true)->update(['is_active' => false]);

            $agreement = $organization->membershipAgreements()->create([
                'version' => trim($data['version']),
                'title' => trim($data['title']),
                'rights_content' => $data['rights_content'],
                'obligations_content' => $data['obligations_content'],
                'code_of_conduct' => $data['code_of_conduct'],
                'confidentiality_content' => $data['confidentiality_content'],
                'is_active' => true,
                'published_by' => $actor->id,
                'published_at' => now(),
            ]);

            $this->auditLog->record(
                action: 'agreement.published',
                actor: $actor,
                subject: $agreement,
                description: "Published Membership Agreement v{$agreement->version}",
                properties: ['version' => $agreement->version],
            );

            return $agreement;
        });
    }
}

<?php

namespace App\Domains\Organization\Actions;

use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateOrganizationAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $actor, Organization $organization, array $data): Organization
    {
        return DB::transaction(function () use ($actor, $organization, $data): Organization {
            $settings = array_merge($organization->settings ?? [], [
                'po_approval_limit' => (int) ($data['po_approval_limit'] ?? $organization->setting('po_approval_limit', 5000000)),
                'default_currency' => $data['default_currency'] ?? $organization->setting('default_currency', 'IDR'),
                'public_portal_enabled' => (bool) ($data['public_portal_enabled'] ?? $organization->setting('public_portal_enabled', true)),
                'selfie_retention_days' => (int) ($data['selfie_retention_days'] ?? $organization->setting('selfie_retention_days', 180)),
            ]);

            $organization->update([
                'name' => $data['name'],
                'legal_name' => $data['legal_name'] ?? null,
                'tagline' => $data['tagline'] ?? null,
                'description' => $data['description'] ?? null,
                'vision' => $data['vision'] ?? null,
                'mission' => $data['mission'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'website' => $data['website'] ?? null,
                'address' => $data['address'] ?? null,
                'settings' => $settings,
            ]);

            $this->auditLog->record(
                action: 'organization.updated',
                actor: $actor,
                subject: $organization,
                description: "Updated organization settings for {$organization->name}",
                properties: ['po_approval_limit' => $settings['po_approval_limit']],
            );

            return $organization->fresh();
        });
    }
}

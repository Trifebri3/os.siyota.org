<?php

namespace Database\Seeders;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Organization\Models\AgreementAcceptance;
use App\Domains\Organization\Models\MembershipAgreement;
use App\Domains\Organization\Models\Organization;
use App\Domains\Organization\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $organization = Organization::firstOrCreate(
            ['slug' => 'social-project-os'],
            [
                'name' => 'Social Project OS',
                'legal_name' => 'Yayasan Social Project OS',
                'tagline' => 'Make the work visible, make the responsibility clear, and make the impact measurable.',
                'description' => 'Integrated social project, volunteer, and measurable impact management ecosystem.',
                'vision' => 'Transparent, accountable, and human-centered social impact at scale.',
                'mission' => 'Empower volunteers, leaders, and partners with clear operational visibility and verifiable impact.',
                'email' => 'contact@socialproject.local',
                'settings' => [
                    'po_approval_limit' => 5000000,
                    'default_currency' => 'IDR',
                    'public_portal_enabled' => true,
                    'selfie_retention_days' => 180,
                ],
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => 'hello@siyota.or.id'],
            [
                'name' => 'Admin YOTA',
                'password' => Hash::make('12344321'),
                'qr_token' => User::where('email', 'hello@siyota.or.id')->value('qr_token')
                    ?? hash('sha256', Str::uuid()->toString().'hello@siyota.or.id'),
                'membership_status' => MembershipStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        if (! $admin->hasRole(RoleName::SuperAdmin->value)) {
            $admin->assignRole(RoleName::SuperAdmin->value);
        }

        OrganizationMember::updateOrCreate(
            ['organization_id' => $organization->id, 'user_id' => $admin->id],
            [
                'member_code' => 'YOTA-ADMIN-01',
                'job_title' => 'Super Administrator',
                'status' => MembershipStatus::Active,
                'joined_at' => now()->toDateString(),
            ]
        );

        $agreement = MembershipAgreement::firstOrCreate(
            ['organization_id' => $organization->id, 'version' => '1.0'],
            [
                'title' => 'Volunteer & Member Rights, Obligations, and Code of Conduct',
                'rights_content' => "1. Clear assignment of roles, tasks, and performance expectations.\n2. Access to relevant SOPs, training materials, and operational tools.\n3. Fair, transparent KPI evaluation and constructive feedback.\n4. Safe and confidential channel to report operational, safety, or ethical concerns.\n5. Recognition of verified participation and achievements.",
                'obligations_content' => "1. Execute assigned tasks responsibly and update progress accurately.\n2. Record honest attendance, daily logbooks, and self-evaluations.\n3. Follow approved organizational, safety, and financial SOPs.\n4. Respect colleagues, beneficiaries, partners, and community dignity.\n5. Report operational challenges or incidents promptly.",
                'code_of_conduct' => "All members commit to integrity, transparency, non-discrimination, safeguarding of beneficiaries, environmental stewardship, and zero tolerance for harassment or misuse of organizational funds.",
                'confidentiality_content' => "Internal financial records, beneficiary personal data, private attendance evidence, and confidential complaints must never be disclosed outside authorized channels.",
                'is_active' => true,
                'published_by' => $admin->id,
                'published_at' => now(),
            ]
        );

        AgreementAcceptance::firstOrCreate(
            ['membership_agreement_id' => $agreement->id, 'user_id' => $admin->id],
            [
                'ip_address' => '127.0.0.1',
                'user_agent' => 'System Seeder',
                'accepted_at' => now(),
            ]
        );
    }
}

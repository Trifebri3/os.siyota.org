<?php

namespace Tests\Feature\Governance;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Organization\Models\Organization;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrganizationSeeder::class,
        ]);
    }

    public function test_board_can_view_audit_logs_but_cannot_modify_organization_settings(): void
    {
        $board = $this->createActiveUser('board@example.org', RoleName::Board);

        $this->actingAs($board)->get(route('admin.audit-logs.index'))->assertOk();
        $this->actingAs($board)->get(route('admin.organization.edit'))->assertForbidden();
        $this->actingAs($board)->get(route('admin.invitations.index'))->assertForbidden();
    }

    public function test_project_officer_cannot_view_system_audit_logs_or_org_settings(): void
    {
        $po = $this->createActiveUser('po@example.org', RoleName::ProjectOfficer);

        $this->actingAs($po)->get(route('admin.invitations.index'))->assertOk();
        $this->actingAs($po)->get(route('admin.audit-logs.index'))->assertForbidden();
        $this->actingAs($po)->get(route('admin.organization.edit'))->assertForbidden();
    }

    public function test_super_admin_can_update_organization_and_publish_new_agreement(): void
    {
        $admin = User::where('email', 'admin@socialproject.local')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.organization.edit'))->assertOk();

        $this->actingAs($admin)->post(route('admin.organization.agreements.store'), [
            'version' => '1.1',
            'title' => 'Updated Volunteer Agreement',
            'rights_content' => 'Updated rights',
            'obligations_content' => 'Updated obligations',
            'code_of_conduct' => 'Updated conduct',
            'confidentiality_content' => 'Updated confidentiality',
        ])->assertRedirect();

        $this->assertDatabaseHas('membership_agreements', [
            'version' => '1.1',
            'is_active' => true,
        ]);

        // Existing volunteer who only accepted v1.0 is now prompted to re-acknowledge v1.1
        $volunteer = $this->createActiveUser('vol.reack@example.org', RoleName::Volunteer, acceptLatest: false);
        $this->actingAs($volunteer)->get(route('dashboard'))->assertRedirect(route('onboarding.show'));
    }

    private function createActiveUser(string $email, RoleName $role, bool $acceptLatest = true): User
    {
        $org = Organization::query()->with('activeAgreement')->firstOrFail();

        $user = User::factory()->create([
            'email' => $email,
            'membership_status' => MembershipStatus::Active,
        ]);
        $user->assignRole($role->value);

        if ($acceptLatest && $org->activeAgreement) {
            $user->agreementAcceptances()->create([
                'membership_agreement_id' => $org->activeAgreement->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'accepted_at' => now(),
            ]);
        }

        return $user;
    }
}

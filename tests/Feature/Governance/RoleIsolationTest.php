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

class RoleIsolationTest extends TestCase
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

    public function test_every_role_can_only_access_its_own_isolated_workspace_and_is_blocked_from_others(): void
    {
        $roleEndpoints = [
            RoleName::SuperAdmin->value => ['/super-admin/dashboard', '/super-admin/projects', '/super-admin/organization'],
            RoleName::Board->value => ['/board/dashboard', '/board/projects', '/board/finance'],
            RoleName::ProjectOfficer->value => ['/project-officer/dashboard', '/project-officer/projects', '/project-officer/carbon'],
            RoleName::ProgramLeader->value => ['/program-leader/dashboard', '/program-leader/programs', '/program-leader/tasks'],
            RoleName::Volunteer->value => ['/volunteer/dashboard', '/volunteer/tasks', '/volunteer/logbooks'],
            RoleName::Partner->value => ['/partner/dashboard', '/partner/projects', '/partner/profile'],
        ];

        foreach ($roleEndpoints as $roleSlug => $ownEndpoints) {
            $user = $this->createActiveUser("{$roleSlug}@isolated.test", $roleSlug);

            // Own isolated menu views MUST return 200 OK
            foreach ($ownEndpoints as $ep) {
                $this->actingAs($user)->get($ep)->assertOk();
            }

            // Every other role's isolated workspace MUST return 403 Forbidden
            foreach ($roleEndpoints as $otherRoleSlug => $otherEndpoints) {
                if ($otherRoleSlug === $roleSlug) {
                    continue;
                }

                $this->actingAs($user)
                    ->get($otherEndpoints[0])
                    ->assertForbidden();
                $this->actingAs($user)
                    ->get($otherEndpoints[1])
                    ->assertForbidden();
            }
        }
    }

    private function createActiveUser(string $email, string $roleSlug): User
    {
        $org = Organization::query()->with('activeAgreement')->firstOrFail();

        $user = User::factory()->create([
            'email' => $email,
            'membership_status' => MembershipStatus::Active,
        ]);
        $user->assignRole($roleSlug);
        $user->agreementAcceptances()->create([
            'membership_agreement_id' => $org->activeAgreement->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'accepted_at' => now(),
        ]);

        return $user;
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Domains\Auth\Enums\InvitationStatus;
use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Auth\Models\Invitation;
use App\Domains\Auth\Notifications\MemberInvitedNotification;
use App\Domains\Organization\Models\Organization;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InvitationFlowTest extends TestCase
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

    public function test_super_admin_can_create_and_revoke_invitation(): void
    {
        Notification::fake();

        $admin = User::where('email', 'admin@socialproject.local')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.invitations.store'), [
            'email' => 'po.new@example.org',
            'role_name' => RoleName::ProjectOfficer->value,
            'expires_in_days' => 7,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('invitations', [
            'email' => 'po.new@example.org',
            'role_name' => RoleName::ProjectOfficer->value,
            'status' => InvitationStatus::Pending->value,
        ]);

        Notification::assertSentOnDemand(MemberInvitedNotification::class);

        $invitation = Invitation::where('email', 'po.new@example.org')->firstOrFail();

        $revokeResponse = $this->actingAs($admin)->post(route('admin.invitations.revoke', $invitation));
        $revokeResponse->assertRedirect();

        $this->assertSame(InvitationStatus::Revoked, $invitation->fresh()->status);
    }

    public function test_duplicate_pending_invitation_is_prevented(): void
    {
        Notification::fake();

        $admin = User::where('email', 'admin@socialproject.local')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.invitations.store'), [
            'email' => 'dup@example.org',
            'role_name' => RoleName::Volunteer->value,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.invitations.store'), [
            'email' => 'dup@example.org',
            'role_name' => RoleName::Volunteer->value,
        ])->assertSessionHasErrors('email');
    }

    public function test_project_officer_cannot_invite_super_admin_or_board(): void
    {
        Notification::fake();

        $po = $this->createActiveUserWithRole('po@example.org', RoleName::ProjectOfficer);

        $this->actingAs($po)->post(route('admin.invitations.store'), [
            'email' => 'board.target@example.org',
            'role_name' => RoleName::Board->value,
        ])->assertSessionHasErrors('role_name');

        $this->actingAs($po)->post(route('admin.invitations.store'), [
            'email' => 'volunteer.ok@example.org',
            'role_name' => RoleName::Volunteer->value,
        ])->assertRedirect();

        $this->assertDatabaseHas('invitations', [
            'email' => 'volunteer.ok@example.org',
            'role_name' => RoleName::Volunteer->value,
        ]);
    }

    public function test_volunteer_cannot_access_invitations_page(): void
    {
        $volunteer = $this->createActiveUserWithRole('vol@example.org', RoleName::Volunteer);

        $this->actingAs($volunteer)
            ->get(route('admin.invitations.index'))
            ->assertForbidden();
    }

    private function createActiveUserWithRole(string $email, RoleName $role): User
    {
        $org = Organization::query()->with('activeAgreement')->firstOrFail();

        $user = User::factory()->create([
            'email' => $email,
            'membership_status' => MembershipStatus::Active,
        ]);
        $user->assignRole($role->value);
        $user->agreementAcceptances()->create([
            'membership_agreement_id' => $org->activeAgreement->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'accepted_at' => now(),
        ]);

        return $user;
    }
}

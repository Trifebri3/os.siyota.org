<?php

namespace Tests\Feature\Auth;

use App\Domains\Auth\Enums\InvitationStatus;
use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Auth\Models\Invitation;
use App\Domains\Organization\Models\Organization;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class GoogleOAuthOnboardingTest extends TestCase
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

    public function test_uninvited_google_user_is_blocked_at_pending_page_until_super_admin_assigns_role_and_project(): void
    {
        $this->mockGoogleUser('google-open-1', 'newcomer@example.org', 'Budi Baru');

        $response = $this->get(route('auth.google.callback'));
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $newUser = User::where('email', 'newcomer@example.org')->firstOrFail();
        $this->assertSame(MembershipStatus::PendingApproval, $newUser->membership_status);

        // Accessing dashboard or any internal page MUST redirect to blocked /access-pending page
        $this->actingAs($newUser)->get(route('dashboard'))->assertRedirect(route('access.pending'));
        $this->actingAs($newUser)->get(route('access.pending'))->assertOk();

        // Super Admin creates a project
        $admin = User::where('email', 'admin@socialproject.local')->firstOrFail();
        $org = Organization::query()->firstOrFail();
        $project = Project::create([
            'organization_id' => $org->id,
            'code' => 'PRJ-CONNECT',
            'name' => 'Proyek Koneksi',
            'project_officer_id' => $admin->id,
            'status' => 'active',
        ]);

        // Approving Volunteer WITHOUT connecting a project MUST fail validation
        $this->actingAs($admin)->post(route('admin.pending-members.approve', $newUser), [
            'role_name' => RoleName::Volunteer->value,
        ])->assertSessionHasErrors('project_id');

        // Approving Volunteer WITH role AND project unlocks access -> enters onboarding
        $this->actingAs($admin)->post(route('admin.pending-members.approve', $newUser), [
            'role_name' => RoleName::Volunteer->value,
            'project_id' => $project->id,
        ])->assertRedirect();

        $newUser->refresh();
        $this->assertSame(MembershipStatus::Onboarding, $newUser->membership_status);
        $this->assertTrue($newUser->hasRole(RoleName::Volunteer->value));
        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'user_id' => $newUser->id,
        ]);

        // No longer blocked at /access-pending; redirected cleanly to onboarding
        $this->actingAs($newUser)->get(route('dashboard'))->assertRedirect(route('onboarding.show'));
    }

    public function test_invited_user_with_mismatched_google_email_is_rejected(): void
    {
        $invitation = $this->createPendingInvitation('invited.volunteer@example.org', RoleName::Volunteer);

        $this->mockGoogleUser('google-wrong-1', 'other.person@example.org', 'Other Person');

        $response = $this->withSession(['pending_invitation_token' => $invitation->token])
            ->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(InvitationStatus::Pending, $invitation->fresh()->status);
    }

    public function test_invited_user_completes_google_oauth_and_agreement_onboarding(): void
    {
        $invitation = $this->createPendingInvitation('new.volunteer@example.org', RoleName::Volunteer);

        $this->mockGoogleUser('google-valid-123', 'new.volunteer@example.org', 'Ayu Lestari');

        $callbackResponse = $this->withSession(['pending_invitation_token' => $invitation->token])
            ->get(route('auth.google.callback'));

        $callbackResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'new.volunteer@example.org')->firstOrFail();
        $this->assertSame(MembershipStatus::Onboarding, $user->membership_status);
        $this->assertTrue($user->hasRole(RoleName::Volunteer->value));
        $this->assertSame(InvitationStatus::Accepted, $invitation->fresh()->status);

        // Accessing dashboard before agreement acknowledgment must redirect to onboarding
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('onboarding.show'));

        // Submitting onboarding without checking electronic acknowledgment fails validation
        $this->actingAs($user)->post(route('onboarding.store'), [
            'name' => 'Ayu Lestari',
            'phone' => '+628123456789',
            'acknowledge_agreement' => false,
        ])->assertSessionHasErrors('acknowledge_agreement');

        // Completing onboarding with acknowledgment activates account and logs acceptance + audit
        $this->actingAs($user)->post(route('onboarding.store'), [
            'name' => 'Ayu Lestari',
            'phone' => '+628123456789',
            'job_title' => 'Community Volunteer',
            'acknowledge_agreement' => true,
        ])->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertSame(MembershipStatus::Active, $user->membership_status);
        $this->assertNotNull($user->qr_token);
        $this->assertDatabaseHas('agreement_acceptances', ['user_id' => $user->id]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $user->id,
            'action' => 'membership.onboarding_completed',
        ]);

        // Now dashboard & profile are accessible
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('profile.show'))->assertOk();
    }

    private function createPendingInvitation(string $email, RoleName $role): Invitation
    {
        $org = Organization::query()->firstOrFail();
        $admin = User::where('email', 'admin@socialproject.local')->firstOrFail();

        return Invitation::create([
            'organization_id' => $org->id,
            'email' => $email,
            'token' => hash('sha256', 'test-token-'.$email),
            'role_name' => $role->value,
            'invited_by' => $admin->id,
            'status' => InvitationStatus::Pending,
            'expires_at' => now()->addDays(7),
        ]);
    }

    private function mockGoogleUser(string $id, string $email, string $name): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn($id);
        $socialiteUser->shouldReceive('getEmail')->andReturn($email);
        $socialiteUser->shouldReceive('getName')->andReturn($name);
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.org/avatar.png');

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }
}

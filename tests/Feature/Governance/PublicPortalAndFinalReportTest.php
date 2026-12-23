<?php

namespace Tests\Feature\Governance;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Models\FinalReport;
use App\Domains\Organization\Models\Organization;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Database\Seeders\EmissionFactorsSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPortalAndFinalReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrganizationSeeder::class,
            EmissionFactorsSeeder::class,
        ]);
    }

    public function test_public_portal_only_displays_explicitly_published_projects(): void
    {
        $org = Organization::query()->firstOrFail();
        $po = $this->createActiveUser('po.pub@example.org', RoleName::ProjectOfficer);

        $internalProject = Project::create([
            'organization_id' => $org->id,
            'code' => 'PRJ-SECRET',
            'name' => 'Internal Confidential Project',
            'project_officer_id' => $po->id,
            'status' => 'active',
            'publication_status' => 'internal',
        ]);

        $publishedProject = Project::create([
            'organization_id' => $org->id,
            'code' => 'PRJ-OPEN',
            'name' => 'Public Clean Water Project',
            'project_officer_id' => $po->id,
            'status' => 'active',
            'publication_status' => 'internal',
        ]);

        // Publish only PRJ-OPEN
        $this->actingAs($po)->post(route('projects.publish', $publishedProject), [
            'publication_status' => 'published',
        ])->assertRedirect();

        // Anonymous visitor sees PRJ-OPEN and NEVER sees PRJ-SECRET
        $response = $this->get(route('public.portal'));
        $response->assertOk();
        $response->assertSee('Public Clean Water Project');
        $response->assertDontSee('Internal Confidential Project');
    }

    public function test_final_report_compiles_all_17_sections_and_enforces_approval_before_export(): void
    {
        $org = Organization::query()->firstOrFail();
        $po = $this->createActiveUser('po.final@example.org', RoleName::ProjectOfficer);

        $project = Project::create([
            'organization_id' => $org->id,
            'code' => 'PRJ-FINAL',
            'name' => 'Final Report Project',
            'project_officer_id' => $po->id,
            'status' => 'active',
            'objectives' => 'Deliver measurable social impact.',
        ]);

        $this->actingAs($po)->post(route('final-reports.generate'), [
            'project_id' => $project->id,
        ])->assertRedirect();

        $report = FinalReport::where('project_id', $project->id)->firstOrFail();
        $this->assertCount(17, $report->compiled_snapshot['sections']);
        $this->assertSame('draft', $report->status);

        // Export before approval MUST be forbidden
        $this->actingAs($po)->get(route('final-reports.export-csv', $report))->assertForbidden();

        // Approve report -> export succeeds
        $this->actingAs($po)->post(route('final-reports.approve', $report))->assertRedirect();
        $this->assertSame('approved', $report->fresh()->status);

        $this->actingAs($po)->get(route('final-reports.export-csv', $report))->assertOk();
    }

    public function test_user_can_update_notification_preferences(): void
    {
        $vol = $this->createActiveUser('vol.notif@example.org', RoleName::Volunteer);

        $this->actingAs($vol)->post(route('notifications.preferences.update'), [
            'preferences' => [
                ['event_key' => 'new_task', 'in_app_enabled' => true, 'email_enabled' => false],
                ['event_key' => 'overdue_task', 'in_app_enabled' => true, 'email_enabled' => true],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $vol->id,
            'event_key' => 'new_task',
            'email_enabled' => false,
        ]);
    }

    private function createActiveUser(string $email, RoleName $role): User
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

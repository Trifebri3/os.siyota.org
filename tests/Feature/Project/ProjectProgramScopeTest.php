<?php

namespace Tests\Feature\Project;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Document\Models\Folder;
use App\Domains\Organization\Models\Organization;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectProgramScopeTest extends TestCase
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

    public function test_po_can_create_project_and_program_with_auto_provisioned_folders(): void
    {
        $po = $this->createActiveUser('po.one@example.org', RoleName::ProjectOfficer);
        $leader = $this->createActiveUser('leader.one@example.org', RoleName::ProgramLeader);

        $this->actingAs($po)->post(route('projects.store'), [
            'code' => 'PRJ-WATER-01',
            'name' => 'Clean Water Initiative',
            'status' => 'active',
            'total_budget' => 25000000,
            'target_beneficiaries' => 500,
        ])->assertRedirect();

        $project = Project::where('code', 'PRJ-WATER-01')->firstOrFail();

        // Standard 7 subfolders + root = 8 folders provisioned
        $this->assertSame(8, Folder::where('project_id', $project->id)->count());
        $this->assertDatabaseHas('folders', [
            'project_id' => $project->id,
            'name' => 'Finance',
            'confidentiality_level' => 'restricted',
        ]);

        // Create Program under project
        $this->actingAs($po)->post(route('programs.store', $project), [
            'code' => 'PRG-EDU',
            'name' => 'Hygiene Education',
            'program_leader_id' => $leader->id,
            'budget_allocation' => 8000000,
        ])->assertRedirect();

        $program = Program::where('code', 'PRG-EDU')->firstOrFail();

        // Program root + 5 standard subfolders (TOR, RAB, Reports, Documentation, Evaluation) = 6
        $this->assertSame(6, Folder::where('program_id', $program->id)->count());
        $this->assertDatabaseHas('folders', [
            'program_id' => $program->id,
            'name' => 'RAB',
            'confidentiality_level' => 'restricted',
        ]);
    }

    public function test_program_leader_can_only_manage_assigned_program(): void
    {
        $po = $this->createActiveUser('po.scope@example.org', RoleName::ProjectOfficer);
        $leaderA = $this->createActiveUser('leader.a@example.org', RoleName::ProgramLeader);
        $leaderB = $this->createActiveUser('leader.b@example.org', RoleName::ProgramLeader);

        $this->actingAs($po)->post(route('projects.store'), [
            'code' => 'PRJ-SCOPE',
            'name' => 'Scope Test Project',
            'status' => 'active',
        ]);
        $project = Project::where('code', 'PRJ-SCOPE')->firstOrFail();

        $this->actingAs($po)->post(route('programs.store', $project), [
            'code' => 'PRG-A',
            'name' => 'Program A',
            'program_leader_id' => $leaderA->id,
        ]);
        $programA = Program::where('code', 'PRG-A')->firstOrFail();

        // Leader A can view & update Program A
        $this->actingAs($leaderA)->get(route('programs.show', $programA))->assertOk();
        $this->actingAs($leaderA)->patch(route('programs.update', $programA), [
            'name' => 'Program A Updated',
            'status' => 'active',
            'progress_percent' => 45,
        ])->assertRedirect();
        $this->assertSame('Program A Updated', $programA->fresh()->name);

        // Leader B cannot view or update Program A
        $this->actingAs($leaderB)->get(route('programs.show', $programA))->assertForbidden();
        $this->actingAs($leaderB)->patch(route('programs.update', $programA), [
            'name' => 'Unauthorized Edit',
            'status' => 'active',
        ])->assertForbidden();
    }

    public function test_volunteer_cannot_create_project(): void
    {
        $volunteer = $this->createActiveUser('vol.no@example.org', RoleName::Volunteer);

        $this->actingAs($volunteer)->post(route('projects.store'), [
            'code' => 'PRJ-FAIL',
            'name' => 'Unauthorized Project',
        ])->assertForbidden();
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

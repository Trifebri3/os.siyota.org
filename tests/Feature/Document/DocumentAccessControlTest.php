<?php

namespace Tests\Feature\Document;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Document\Models\Document;
use App\Domains\Document\Models\Folder;
use App\Domains\Organization\Models\Organization;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectMember;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentAccessControlTest extends TestCase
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

    public function test_private_finance_folder_is_not_exposed_to_volunteer_with_project_membership(): void
    {
        Storage::fake('local');

        $po = $this->createActiveUser('po.doc@example.org', RoleName::ProjectOfficer);
        $volunteer = $this->createActiveUser('vol.doc@example.org', RoleName::Volunteer);

        $this->actingAs($po)->post(route('projects.store'), [
            'code' => 'PRJ-DOC',
            'name' => 'Doc Security Project',
            'status' => 'active',
        ]);

        $project = Project::where('code', 'PRJ-DOC')->firstOrFail();

        // Add volunteer as member of parent project
        ProjectMember::create([
            'project_id' => $project->id,
            'user_id' => $volunteer->id,
            'role_in_project' => 'volunteer',
            'joined_at' => now(),
        ]);

        $planningFolder = Folder::where('project_id', $project->id)->where('name', 'Planning')->firstOrFail();
        $financeFolder = Folder::where('project_id', $project->id)->where('name', 'Finance')->firstOrFail();

        // PO uploads a file into restricted Finance folder and internal Planning folder
        $this->actingAs($po)->post(route('documents.upload', $financeFolder), [
            'title' => 'Confidential Budget Sheet',
            'category' => 'Finance',
            'file' => UploadedFile::fake()->create('budget.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $this->actingAs($po)->post(route('documents.upload', $planningFolder), [
            'title' => 'Project Charter',
            'category' => 'Planning',
            'file' => UploadedFile::fake()->create('charter.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        $financeDoc = Document::where('title', 'Confidential Budget Sheet')->firstOrFail();
        $planningDoc = Document::where('title', 'Project Charter')->firstOrFail();

        // Volunteer CAN view internal Planning folder and download Planning doc
        $this->actingAs($volunteer)->get(route('documents.index', ['folder_id' => $planningFolder->id]))->assertOk();
        $this->actingAs($volunteer)->get(route('documents.download', $planningDoc))->assertOk();

        // Volunteer MUST NOT access restricted Finance folder or download Finance doc
        $this->actingAs($volunteer)->get(route('documents.index', ['folder_id' => $financeFolder->id]))->assertForbidden();
        $this->actingAs($volunteer)->get(route('documents.download', $financeDoc))->assertForbidden();

        // PO uploads version 2 of Project Charter and access log is recorded
        $this->actingAs($po)->post(route('documents.versions.store', $planningDoc), [
            'file' => UploadedFile::fake()->create('charter-v2.pdf', 95, 'application/pdf'),
            'change_notes' => 'Updated objectives section',
        ])->assertRedirect();

        $this->assertSame(2, $planningDoc->fresh()->current_version);
        $this->assertDatabaseHas('document_access_logs', [
            'document_id' => $planningDoc->id,
            'user_id' => $volunteer->id,
            'action' => 'download',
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

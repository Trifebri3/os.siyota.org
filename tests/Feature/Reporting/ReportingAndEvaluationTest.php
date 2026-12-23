<?php

namespace Tests\Feature\Reporting;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Organization\Models\Organization;
use App\Domains\Performance\Models\KpiIndicator;
use App\Domains\Performance\Models\SelfEvaluation;
use App\Domains\Project\Models\Project;
use App\Domains\Reporting\Models\Logbook;
use App\Domains\Reporting\Models\ProgressReport;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportingAndEvaluationTest extends TestCase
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

    public function test_volunteer_logbook_submission_and_leader_approval_immutability(): void
    {
        $leader = $this->createActiveUser('leader.rep@example.org', RoleName::ProgramLeader);
        $vol = $this->createActiveUser('vol.rep@example.org', RoleName::Volunteer);

        $this->actingAs($vol)->post(route('logbooks.store'), [
            'log_date' => now()->toDateString(),
            'activity' => 'Field Survey',
            'work_description' => 'Interviewed 15 households.',
            'result' => '15 survey forms completed',
            'time_spent_minutes' => 180,
        ])->assertRedirect();

        $logbook = Logbook::where('user_id', $vol->id)->firstOrFail();

        $this->actingAs($leader)->post(route('logbooks.review', $logbook), [
            'decision' => 'approved',
            'feedback' => 'Well documented.',
        ])->assertRedirect();

        $this->assertSame('approved', $logbook->fresh()->status);

        // Once approved, cannot be re-reviewed/overwritten
        $this->actingAs($leader)->post(route('logbooks.review', $logbook), [
            'decision' => 'revision_required',
            'feedback' => 'Try to alter',
        ])->assertStatus(422);
    }

    public function test_weekly_report_approved_by_po_and_monthly_report_approved_by_board(): void
    {
        $org = Organization::query()->firstOrFail();
        $board = $this->createActiveUser('board.rep@example.org', RoleName::Board);
        $po = $this->createActiveUser('po.rep@example.org', RoleName::ProjectOfficer);
        $leader = $this->createActiveUser('leader.rep2@example.org', RoleName::ProgramLeader);

        $project = Project::create([
            'organization_id' => $org->id,
            'code' => 'PRJ-REP',
            'name' => 'Reporting Project',
            'project_officer_id' => $po->id,
            'status' => 'active',
        ]);

        // Weekly report submitted by Program Leader, approved by PO
        $this->actingAs($leader)->post(route('reports.store'), [
            'report_type' => 'weekly_program',
            'project_id' => $project->id,
            'period_start' => now()->subDays(7)->toDateString(),
            'period_end' => now()->toDateString(),
            'title' => 'Week 1 Progress',
            'summary' => 'All workshops completed.',
        ])->assertRedirect();

        $weekly = ProgressReport::where('title', 'Week 1 Progress')->firstOrFail();
        $this->actingAs($po)->post(route('reports.review', $weekly), ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $weekly->fresh()->status);

        // Monthly report submitted by PO, approved by Board (PO cannot approve monthly)
        $this->actingAs($po)->post(route('reports.store'), [
            'report_type' => 'monthly_project',
            'project_id' => $project->id,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'title' => 'December Monthly Review',
            'summary' => 'On track for all targets.',
        ])->assertRedirect();

        $monthly = ProgressReport::where('title', 'December Monthly Review')->firstOrFail();
        $this->actingAs($po)->post(route('reports.review', $monthly), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($board)->post(route('reports.review', $monthly), ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $monthly->fresh()->status);
    }

    public function test_self_evaluation_is_stored_separately_from_objective_kpi_review(): void
    {
        $po = $this->createActiveUser('po.kpi@example.org', RoleName::ProjectOfficer);
        $vol = $this->createActiveUser('vol.kpi@example.org', RoleName::Volunteer);

        $scores = array_fill_keys(array_keys(SelfEvaluation::DIMENSIONS), 5);
        $answers = array_fill_keys(array_keys(SelfEvaluation::REFLECTION_QUESTIONS), 'Detailed reflection response.');

        $this->actingAs($vol)->post(route('evaluations.self.store'), [
            'period_label' => '2026-12',
            'dimension_scores' => $scores,
            'answers' => $answers,
        ])->assertRedirect();

        $this->assertDatabaseHas('self_evaluations', ['user_id' => $vol->id, 'period_label' => '2026-12']);
        $this->assertDatabaseMissing('performance_reviews', ['user_id' => $vol->id]);

        // PO configures Program KPI & records objective Performance Review
        $this->actingAs($po)->post(route('kpi.indicators.store'), [
            'level' => 'program',
            'code' => 'KPI-BEN',
            'name' => 'Beneficiaries Reached',
            'unit' => 'people',
            'weight' => 50,
            'direction' => 'higher_is_better',
            'period_label' => '2026-12',
            'target_value' => 200,
        ])->assertRedirect();

        $indicator = KpiIndicator::where('code', 'KPI-BEN')->firstOrFail();

        $this->actingAs($po)->post(route('kpi.measurements.store', $indicator), [
            'period_label' => '2026-12',
            'actual_value' => 150,
        ])->assertRedirect();

        $this->assertDatabaseHas('kpi_measurements', [
            'kpi_indicator_id' => $indicator->id,
            'achievement_percent' => 75.00,
        ]);

        $this->actingAs($po)->post(route('kpi.reviews.store'), [
            'user_id' => $vol->id,
            'period_label' => '2026-12',
            'task_score' => 90,
            'quality_score' => 80,
            'attendance_score' => 100,
            'collaboration_score' => 85,
        ])->assertRedirect();

        // 90*0.35 (31.5) + 80*0.25 (20) + 100*0.20 (20) + 85*0.20 (17) = 88.50
        $this->assertDatabaseHas('performance_reviews', [
            'user_id' => $vol->id,
            'final_kpi_score' => 88.50,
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

<?php

namespace Tests\Feature\Impact;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Carbon\Models\CarbonActivity;
use App\Domains\Carbon\Models\EmissionFactor;
use App\Domains\Carbon\Services\CarbonCalculatorService;
use App\Domains\Geospatial\Models\ImplementationSite;
use App\Domains\Impact\Models\ImpactValuation;
use App\Domains\Impact\Services\ImpactCalculatorService;
use App\Domains\Organization\Models\Organization;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Database\Seeders\EmissionFactorsSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarbonAndImpactTest extends TestCase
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

    public function test_carbon_accounting_separates_avoided_emissions_from_gross_generated(): void
    {
        $org = Organization::query()->firstOrFail();
        $po = $this->createActiveUser('po.carbon@example.org', RoleName::ProjectOfficer);

        $project = Project::create([
            'organization_id' => $org->id,
            'code' => 'PRJ-GHG',
            'name' => 'Green Village Project',
            'project_officer_id' => $po->id,
            'status' => 'active',
        ]);

        $electricityFactor = EmissionFactor::where('scope_type', 'scope_2_energy')->firstOrFail();
        $avoidedFactor = EmissionFactor::where('scope_type', 'avoided')->firstOrFail();

        // 100 kWh * 0.78 = 78 kg CO2e (Scope 2)
        $this->actingAs($po)->post(route('carbon.activities.store'), [
            'project_id' => $project->id,
            'emission_factor_id' => $electricityFactor->id,
            'activity_date' => now()->toDateString(),
            'quantity' => 100,
        ])->assertRedirect();

        // 200 kWh * 0.78 = 156 kg CO2e (Avoided — MUST NOT reduce gross generated emissions)
        $this->actingAs($po)->post(route('carbon.activities.store'), [
            'project_id' => $project->id,
            'emission_factor_id' => $avoidedFactor->id,
            'activity_date' => now()->toDateString(),
            'quantity' => 200,
        ])->assertRedirect();

        $summary = app(CarbonCalculatorService::class)->summarize($project->id);
        $this->assertSame(78.0, $summary['gross_generated_kg']);
        $this->assertSame(156.0, $summary['avoided_kg']);

        // Verify carbon record
        $activity = CarbonActivity::firstOrFail();
        $this->actingAs($po)->post(route('carbon.activities.verify', $activity), [
            'status' => 'verified',
        ])->assertRedirect();

        $this->assertSame('verified', $activity->fresh()->verification_status);
    }

    public function test_roi_and_sroi_calculations_and_verification_gate(): void
    {
        $calc = new ImpactCalculatorService;

        // ROI: ((150 - 100) / 100) * 100% = 50%
        $this->assertSame(50.0, $calc->calculateFinancialRoi(150, 100));

        // SROI: 1000 gross, 10% deadweight => 900; 1 yr @ 0% discount / 300 investment = 3.0
        $sroi = $calc->calculateSroi(1000, 300, deadweightPct: 10, discountRatePct: 0, durationYears: 1);
        $this->assertSame(900.0, $sroi['present_value']);
        $this->assertSame(3.0, $sroi['sroi_ratio']);

        $org = Organization::query()->firstOrFail();
        $po = $this->createActiveUser('po.imp@example.org', RoleName::ProjectOfficer);
        $board = $this->createActiveUser('board.imp@example.org', RoleName::Board);

        $project = Project::create([
            'organization_id' => $org->id,
            'code' => 'PRJ-IMP',
            'name' => 'Impact Project',
            'project_officer_id' => $po->id,
            'status' => 'active',
        ]);

        $this->actingAs($po)->post(route('impact.valuations.store'), [
            'project_id' => $project->id,
            'valuation_type' => 'sroi',
            'outcome_name' => 'Reduced Waterborne Illness',
            'financial_proxy' => 'Healthcare Savings',
            'proxy_value' => 50000000,
            'total_investment' => 10000000,
            'deadweight_pct' => 10,
            'attribution_pct' => 10,
            'displacement_pct' => 0,
            'dropoff_pct' => 0,
            'discount_rate' => 3.5,
            'duration_years' => 1,
        ])->assertRedirect();

        $val = ImpactValuation::where('outcome_name', 'Reduced Waterborne Illness')->firstOrFail();
        $this->assertSame('draft', $val->verification_status);

        $this->actingAs($board)->post(route('impact.valuations.verify', $val))->assertRedirect();
        $this->assertSame('verified', $val->fresh()->verification_status);
    }

    public function test_geospatial_site_requires_privacy_consent_to_be_public(): void
    {
        $org = Organization::query()->firstOrFail();
        $po = $this->createActiveUser('po.geo@example.org', RoleName::ProjectOfficer);

        $project = Project::create([
            'organization_id' => $org->id,
            'code' => 'PRJ-GEO',
            'name' => 'Geo Project',
            'project_officer_id' => $po->id,
            'status' => 'active',
        ]);

        // Attempt to mark public WITHOUT consent_verified => forced to is_public = false
        $this->actingAs($po)->post(route('map.sites.store'), [
            'project_id' => $project->id,
            'name' => 'Sensitive Beneficiary Site',
            'latitude' => -6.2088,
            'longitude' => 106.8456,
            'beneficiary_target' => 50,
            'status' => 'active',
            'is_public' => true,
            'consent_verified' => false,
        ])->assertRedirect();

        $site = ImplementationSite::where('name', 'Sensitive Beneficiary Site')->firstOrFail();
        $this->assertFalse($site->is_public);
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

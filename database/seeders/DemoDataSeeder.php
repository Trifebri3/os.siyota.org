<?php

namespace Database\Seeders;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Calendar\Models\Event;
use App\Domains\Carbon\Models\CarbonActivity;
use App\Domains\Carbon\Models\CarbonCalculation;
use App\Domains\Carbon\Models\EmissionFactor;
use App\Domains\Carbon\Services\CarbonCalculatorService;
use App\Domains\Finance\Models\ProjectBudget;
use App\Domains\Geospatial\Models\ImplementationSite;
use App\Domains\Impact\Models\ImpactAdjustment;
use App\Domains\Impact\Models\ImpactValuation;
use App\Domains\Impact\Services\ImpactCalculatorService;
use App\Domains\Organization\Models\AgreementAcceptance;
use App\Domains\Organization\Models\Organization;
use App\Domains\Organization\Models\OrganizationMember;
use App\Domains\Program\Actions\CreateProgramAction;
use App\Domains\Program\Models\ProgramMember;
use App\Domains\Project\Actions\CreateProjectAction;
use App\Domains\Project\Models\ProjectMember;
use App\Domains\Sop\Models\Sop;
use App\Domains\Sop\Models\SopVersion;
use App\Domains\Task\Enums\TaskStatus;
use App\Domains\Task\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::query()->with('activeAgreement')->firstOrFail();

        $board = $this->makeUser($org, 'board@socialproject.local', 'Dr. Ratna Wijaya', RoleName::Board, 'MBR-0002', 'Advisory Board Chair');
        $this->makeUser($org, 'advisor@socialproject.local', 'Dr. Hendra Kusuma', RoleName::ProjectAdvisor, 'MBR-0006', 'Senior Project Advisor');
        $po = $this->makeUser($org, 'po@socialproject.local', 'Budi Santoso', RoleName::ProjectOfficer, 'MBR-0003', 'Senior Project Officer');
        $leader = $this->makeUser($org, 'leader@socialproject.local', 'Siti Rahmawati', RoleName::ProgramLeader, 'MBR-0004', 'WASH Program Leader');
        $volunteer = $this->makeUser($org, 'volunteer@socialproject.local', 'Dimas Pratama', RoleName::Volunteer, 'MBR-0005', 'Field Volunteer');

        $project = app(CreateProjectAction::class)->execute($po, $org, [
            'code' => 'PRJ-WASH-2026',
            'name' => 'Clean Water & Solar Sanitation Initiative',
            'description' => 'Community-led clean water infrastructure, hygiene education, and off-grid solar pumping across rural villages.',
            'objectives' => 'Provide reliable clean water access to 1,200 residents while minimizing operational carbon footprint.',
            'expected_outputs' => '4 solar-powered water points and 12 community hygiene workshops.',
            'expected_outcomes' => '60% reduction in waterborne illness and 3 hours/day saved per household.',
            'expected_impact' => 'Improved public health and resilient village water governance.',
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->addMonths(8)->toDateString(),
            'status' => 'active',
            'project_officer_id' => $po->id,
            'board_supervisor_id' => $board->id,
            'total_budget' => 150000000,
            'target_beneficiaries' => 1200,
            'carbon_baseline_kg' => 2500,
        ]);

        $project->update([
            'publication_status' => 'published',
            'published_at' => now(),
        ]);

        $program = app(CreateProgramAction::class)->execute($po, $project, [
            'code' => 'PRG-EDU-01',
            'name' => 'Community Hygiene & Water Stewardship',
            'description' => 'Training local water committees and conducting household sanitation workshops.',
            'objectives' => 'Train 40 local stewards and reach 300 households.',
            'program_leader_id' => $leader->id,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(6)->toDateString(),
            'budget_allocation' => 45000000,
            'progress_percent' => 65,
            'status' => 'active',
        ]);

        // Hubungkan relawan ke proyek & program agar tampil di Profil & Kartu Verifikasi QR
        ProjectMember::firstOrCreate(
            ['project_id' => $project->id, 'user_id' => $volunteer->id],
            ['project_role' => 'volunteer', 'joined_at' => now()->subMonth()]
        );
        ProgramMember::firstOrCreate(
            ['program_id' => $program->id, 'user_id' => $volunteer->id],
            ['program_role' => 'volunteer', 'joined_at' => now()->subMonth()]
        );

        // Sample Tasks
        $task = Task::firstOrCreate(
            ['title' => 'Conduct Baseline Water Quality Testing at Village A'],
            [
                'project_id' => $project->id,
                'program_id' => $program->id,
                'scope' => 'program',
                'description' => 'Collect 10 water samples and record pH/turbidity metrics.',
                'expected_output' => 'Signed lab test report uploaded to Program Documentation folder.',
                'priority' => 'high',
                'status' => TaskStatus::InProgress,
                'deadline' => now()->addDays(5),
                'created_by' => $leader->id,
                'reviewer_id' => $leader->id,
            ]
        );
        $task->assignees()->syncWithoutDetaching([$volunteer->id]);

        // Sample Event
        Event::firstOrCreate(
            ['title' => 'Monthly Project Coordination & Field Safety Briefing'],
            [
                'project_id' => $project->id,
                'program_id' => $program->id,
                'category' => 'general_team_meeting',
                'starts_at' => now()->addDays(2)->setTime(9, 0),
                'ends_at' => now()->addDays(2)->setTime(11, 0),
                'location' => 'Community Hall — Village A',
                'organizer_id' => $po->id,
                'attendance_required' => true,
            ]
        );

        // Sample RAB Line
        ProjectBudget::firstOrCreate(
            ['project_id' => $project->id, 'line_item' => 'Solar Water Pump & Filtration Units'],
            [
                'fiscal_period' => '2026',
                'category' => 'Infrastructure',
                'planned_amount' => 90000000,
                'approved_amount' => 90000000,
                'status' => 'approved',
                'approved_by' => $board->id,
            ]
        );

        // Sample Carbon Activities (Gross + Avoided separately)
        $carbonCalc = app(CarbonCalculatorService::class);
        $petrol = EmissionFactor::where('scope_type', 'scope_1_direct')->first();
        $solarAvoided = EmissionFactor::where('scope_type', 'avoided')->first();

        if ($petrol && ! CarbonActivity::where('project_id', $project->id)->exists()) {
            $a1 = CarbonActivity::create([
                'project_id' => $project->id,
                'program_id' => $program->id,
                'emission_factor_id' => $petrol->id,
                'activity_date' => now()->subDays(10)->toDateString(),
                'quantity' => 120,
                'unit' => $petrol->unit,
                'notes' => 'Field vehicle transport for site survey',
                'responsible_officer_id' => $po->id,
                'verification_status' => 'verified',
            ]);
            CarbonCalculation::create(['carbon_activity_id' => $a1->id, ...$carbonCalc->calculate(120, $petrol), 'calculated_at' => now()]);

            if ($solarAvoided) {
                $a2 = CarbonActivity::create([
                    'project_id' => $project->id,
                    'program_id' => $program->id,
                    'emission_factor_id' => $solarAvoided->id,
                    'activity_date' => now()->subDays(5)->toDateString(),
                    'quantity' => 850,
                    'unit' => $solarAvoided->unit,
                    'notes' => 'Off-grid solar pumping displacing grid power',
                    'responsible_officer_id' => $po->id,
                    'verification_status' => 'verified',
                ]);
                CarbonCalculation::create(['carbon_activity_id' => $a2->id, ...$carbonCalc->calculate(850, $solarAvoided), 'calculated_at' => now()]);
            }
        }

        // Sample Verified SROI
        if (! ImpactValuation::where('project_id', $project->id)->exists()) {
            $sroiRes = app(ImpactCalculatorService::class)->calculateSroi(
                grossProxyValue: 420000000,
                totalInvestment: 150000000,
                deadweightPct: 10,
                attributionPct: 10,
                displacementPct: 0,
                dropoffPct: 10,
                discountRatePct: 3.5,
                durationYears: 2,
            );
            $val = ImpactValuation::create([
                'project_id' => $project->id,
                'valuation_type' => 'sroi',
                'outcome_name' => 'Household Healthcare Savings & Productive Time Regained',
                'financial_proxy' => 'Regional clinic cost & minimum wage time valuation',
                'proxy_value' => 420000000,
                'total_investment' => 150000000,
                'discount_rate' => 3.5,
                'duration_years' => 2,
                'verification_status' => 'verified',
                'verified_by' => $board->id,
            ]);
            ImpactAdjustment::create([
                'impact_valuation_id' => $val->id,
                'deadweight_pct' => 10,
                'attribution_pct' => 10,
                'displacement_pct' => 0,
                'dropoff_pct' => 10,
                'present_value' => $sroiRes['present_value'],
                'calculated_ratio' => $sroiRes['sroi_ratio'],
            ]);
        }

        // Sample Public Implementation Site
        ImplementationSite::firstOrCreate(
            ['project_id' => $project->id, 'name' => 'Desa Sukamaju Water Point #1'],
            [
                'program_id' => $program->id,
                'site_leader_id' => $leader->id,
                'address' => 'Kecamatan Cianjur, Jawa Barat',
                'latitude' => -6.8225,
                'longitude' => 107.1425,
                'beneficiary_target' => 350,
                'actual_beneficiaries' => 280,
                'status' => 'active',
                'is_public' => true,
                'consent_verified' => true,
                'last_updated_at' => now(),
            ]
        );

        // Sample Safety SOP
        $sop = Sop::firstOrCreate(
            ['sop_number' => 'SOP-SAFE-001'],
            [
                'organization_id' => $org->id,
                'title' => 'Field Visit Safety & Emergency Response Protocol',
                'category' => 'safety_sop',
                'owner_id' => $po->id,
                'approved_by' => $board->id,
                'effective_date' => now()->toDateString(),
                'status' => 'active',
                'requires_acknowledgment' => true,
            ]
        );
        SopVersion::firstOrCreate(
            ['sop_id' => $sop->id, 'version' => '1.0'],
            [
                'content' => "1. Every field team must check in via QR Attendance before commencing site work.\n2. Carry a standard first-aid kit and emergency contact card.\n3. Report any safety incident immediately via the Confidential Complaints & Safety Center.",
                'created_by' => $po->id,
                'published_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function makeUser(
        Organization $org,
        string $email,
        string $name,
        RoleName $role,
        string $code,
        string $jobTitle,
    ): User {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'qr_token' => hash('sha256', Str::uuid()->toString().$email),
                'membership_status' => MembershipStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        if (! $user->hasRole($role->value)) {
            $user->assignRole($role->value);
        }

        OrganizationMember::firstOrCreate(
            ['organization_id' => $org->id, 'user_id' => $user->id],
            [
                'member_code' => $code,
                'job_title' => $jobTitle,
                'status' => MembershipStatus::Active,
                'joined_at' => now()->toDateString(),
            ]
        );

        if ($org->activeAgreement) {
            AgreementAcceptance::firstOrCreate(
                ['membership_agreement_id' => $org->activeAgreement->id, 'user_id' => $user->id],
                [
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'DemoDataSeeder',
                    'accepted_at' => now(),
                ]
            );
        }

        return $user;
    }
}

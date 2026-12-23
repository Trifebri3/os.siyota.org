<?php

namespace Tests\Feature\Finance;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ExpenseRequest;
use App\Domains\Organization\Models\Organization;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkflowTest extends TestCase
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

    public function test_expense_below_po_limit_is_approved_by_po_and_posted_to_ledger(): void
    {
        $org = Organization::query()->firstOrFail();
        $po = $this->createActiveUser('po.fin@example.org', RoleName::ProjectOfficer);
        $leader = $this->createActiveUser('leader.fin@example.org', RoleName::ProgramLeader);

        $project = Project::create([
            'organization_id' => $org->id,
            'code' => 'PRJ-FIN',
            'name' => 'Finance Project',
            'project_officer_id' => $po->id,
            'status' => 'active',
        ]);

        // PO adds RAB line (10,000,000)
        $this->actingAs($po)->post(route('finance.budgets.store'), [
            'project_id' => $project->id,
            'fiscal_period' => '2026',
            'category' => 'Logistics',
            'line_item' => 'Field Kits',
            'planned_amount' => 10000000,
            'approved_amount' => 10000000,
        ])->assertRedirect();

        // Program Leader submits expense below PO limit (2,000,000 <= 5,000,000)
        $this->actingAs($leader)->post(route('finance.expenses.store'), [
            'project_id' => $project->id,
            'title' => 'Hygiene Kit Purchase',
            'items' => [
                ['description' => 'Kit Pack', 'quantity' => 20, 'unit' => 'pack', 'unit_price' => 100000],
            ],
        ])->assertRedirect();

        $req = ExpenseRequest::where('title', 'Hygiene Kit Purchase')->firstOrFail();
        $this->assertFalse($req->requires_board_approval);

        // PO approves directly
        $this->actingAs($po)->post(route('finance.expenses.approve-po', $req), [
            'decision' => 'approved',
            'notes' => 'Within PO threshold',
        ])->assertRedirect();

        $this->assertSame('approved', $req->fresh()->status);

        // PO verifies realization -> posts to expenses ledger
        $this->actingAs($po)->post(route('finance.expenses.realize', $req), [
            'actual_amount' => 1950000,
            'transaction_date' => now()->toDateString(),
            'payment_reference' => 'TRF-001',
        ])->assertRedirect();

        $this->assertSame('verified', $req->fresh()->status);
        $this->assertSame(1, Expense::where('expense_request_id', $req->id)->count());

        // Duplicate realization MUST fail
        $this->actingAs($po)->post(route('finance.expenses.realize', $req), [
            'actual_amount' => 1950000,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasErrors('status');
    }

    public function test_expense_above_po_limit_escalates_to_board_and_enforces_separation_of_duties(): void
    {
        $org = Organization::query()->firstOrFail();
        $board = $this->createActiveUser('board.fin@example.org', RoleName::Board);
        $po = $this->createActiveUser('po.fin2@example.org', RoleName::ProjectOfficer);
        $leader = $this->createActiveUser('leader.fin2@example.org', RoleName::ProgramLeader);
        $vol = $this->createActiveUser('vol.fin@example.org', RoleName::Volunteer);

        $project = Project::create([
            'organization_id' => $org->id,
            'code' => 'PRJ-FIN2',
            'name' => 'High Value Project',
            'project_officer_id' => $po->id,
            'status' => 'active',
        ]);

        // Volunteer can access own expense submission view but never sees private RAB budgets or approves budgets
        $this->actingAs($vol)
            ->get(route('finance.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canManageBudgets', false)
                ->where('canRequestExpense', true)
                ->has('budgets', 0)
            );

        $this->actingAs($vol)->post(route('finance.budgets.store'), [
            'project_id' => $project->id,
            'fiscal_period' => '2026',
            'category' => 'Ops',
            'line_item' => 'Unauthorized Budget',
            'planned_amount' => 100000,
        ])->assertForbidden();

        // Request above 5,000,000 PO limit (8,000,000)
        $this->actingAs($leader)->post(route('finance.expenses.store'), [
            'project_id' => $project->id,
            'title' => 'Solar Pump Installation',
            'items' => [
                ['description' => 'Solar Pump Unit', 'quantity' => 1, 'unit' => 'unit', 'unit_price' => 8000000],
            ],
        ])->assertRedirect();

        $req = ExpenseRequest::where('title', 'Solar Pump Installation')->firstOrFail();
        $this->assertTrue($req->requires_board_approval);

        // PO endorses -> escalates to pending_board_approval (NOT yet approved!)
        $this->actingAs($po)->post(route('finance.expenses.approve-po', $req), [
            'decision' => 'approved',
            'notes' => 'Endorsed for Board review',
        ])->assertRedirect();

        $this->assertSame('pending_board_approval', $req->fresh()->status);

        // Realization before Board approval MUST fail
        $this->actingAs($po)->post(route('finance.expenses.realize', $req), [
            'actual_amount' => 8000000,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasErrors('status');

        // Board approves -> now status becomes approved and traceable in approval_histories
        $this->actingAs($board)->post(route('finance.expenses.approve-board', $req), [
            'decision' => 'approved',
            'notes' => 'Board authorized capital expense',
        ])->assertRedirect();

        $this->assertSame('approved', $req->fresh()->status);
        $this->assertDatabaseHas('approval_histories', [
            'approvable_id' => $req->id,
            'actor_id' => $board->id,
            'to_status' => 'approved',
        ]);

        // Separation of duties: PO cannot approve their own request
        $this->actingAs($po)->post(route('finance.expenses.store'), [
            'project_id' => $project->id,
            'title' => 'PO Self Request',
            'items' => [
                ['description' => 'Stationery', 'quantity' => 1, 'unit' => 'lot', 'unit_price' => 200000],
            ],
        ]);
        $selfReq = ExpenseRequest::where('title', 'PO Self Request')->firstOrFail();
        $this->actingAs($po)->post(route('finance.expenses.approve-po', $selfReq), [
            'decision' => 'approved',
        ])->assertSessionHasErrors('decision');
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

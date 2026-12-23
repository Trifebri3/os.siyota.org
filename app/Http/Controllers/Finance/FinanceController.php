<?php

namespace App\Http\Controllers\Finance;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Finance\Actions\ProcessExpenseApprovalAction;
use App\Domains\Finance\Actions\RecordExpenseRealizationAction;
use App\Domains\Finance\Actions\SubmitExpenseRequestAction;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ExpenseRequest;
use App\Domains\Finance\Models\ProjectBudget;
use App\Domains\Organization\Models\Organization;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user->can('finance.view_summary')
            || $user->can('expenses.request')
            || $user->can('expenses.approve_po')
            || $user->can('expenses.approve_board'),
            403
        );

        $canViewSummary = $user->can('finance.view_summary');
        $org = Organization::query()->first();
        $poLimit = (float) ($org?->setting('po_approval_limit', 5000000) ?? 5000000);

        $approvedBudget = $canViewSummary ? (float) ProjectBudget::where('status', 'approved')->sum('approved_amount') : 0.0;
        $actualExpenditure = $canViewSummary ? (float) Expense::sum('actual_amount') : 0.0;
        $utilizationPct = $approvedBudget > 0 ? round(($actualExpenditure / $approvedBudget) * 100, 2) : 0.0;
        $variance = round($approvedBudget - $actualExpenditure, 2);

        $budgets = $canViewSummary
            ? ProjectBudget::query()
                ->with('project:id,code,name')
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (ProjectBudget $b) => [
                    'id' => $b->id,
                    'project_code' => $b->project?->code,
                    'fiscal_period' => $b->fiscal_period,
                    'category' => $b->category,
                    'line_item' => $b->line_item,
                    'planned_amount' => (float) $b->planned_amount,
                    'approved_amount' => (float) $b->approved_amount,
                    'status' => $b->status,
                ])
            : collect();

        $requestsQuery = ExpenseRequest::query()
            ->with(['project:id,code,name', 'program:id,code,name', 'requester:id,name', 'items', 'expense']);

        if (! $canViewSummary && ! $user->can('expenses.approve_po') && ! $user->can('expenses.approve_board')) {
            if ($user->hasRole(RoleName::ProgramLeader->value)) {
                $requestsQuery->where(function ($q) use ($user) {
                    $q->where('requested_by', $user->id)
                        ->orWhereHas('program', fn ($p) => $p->where('program_leader_id', $user->id));
                });
            } else {
                $requestsQuery->where('requested_by', $user->id);
            }
        }

        $requests = $requestsQuery
            ->latest()
            ->limit(40)
            ->get()
            ->map(fn (ExpenseRequest $er) => [
                'id' => $er->id,
                'request_number' => $er->request_number,
                'title' => $er->title,
                'project_code' => $er->project?->code,
                'program_name' => $er->program?->name,
                'requester_name' => $er->requester?->name,
                'total_amount' => (float) $er->total_amount,
                'requires_board_approval' => $er->requires_board_approval,
                'status' => $er->status,
                'items_count' => $er->items->count(),
                'actual_amount' => $er->expense ? (float) $er->expense->actual_amount : null,
                'can_po_approve' => $user->can('expenses.approve_po')
                    && $er->requested_by !== $user->id
                    && in_array($er->status, ['submitted', 'under_po_review'], true),
                'can_board_approve' => $user->can('expenses.approve_board')
                    && $er->requested_by !== $user->id
                    && $er->status === 'pending_board_approval',
                'can_verify_realization' => $user->can('expenses.verify_realization')
                    && $er->status === 'approved',
            ]);

        return Inertia::render('Finance/Index', [
            'summary' => [
                'approved_budget' => $approvedBudget,
                'actual_expenditure' => $actualExpenditure,
                'utilization_percent' => $utilizationPct,
                'budget_variance' => $variance,
                'po_approval_limit' => $poLimit,
            ],
            'budgets' => $budgets,
            'expenseRequests' => $requests,
            'canManageBudgets' => $user->can('budgets.manage'),
            'canRequestExpense' => $user->can('expenses.request') || $user->can('budgets.manage'),
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'programs' => Program::orderBy('name')->get(['id', 'project_id', 'code', 'name']),
        ]);
    }

    public function storeBudget(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('budgets.manage'), 403);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'fiscal_period' => ['required', 'string', 'max:32'],
            'category' => ['required', 'string', 'max:64'],
            'line_item' => ['required', 'string', 'max:255'],
            'planned_amount' => ['required', 'numeric', 'min:0'],
            'approved_amount' => ['required', 'numeric', 'min:0'],
        ]);

        ProjectBudget::create([
            ...$validated,
            'status' => 'approved',
            'approved_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Project RAB budget line item added.');
    }

    public function storeExpenseRequest(Request $request, SubmitExpenseRequestAction $action): RedirectResponse
    {
        abort_unless($request->user()->can('expenses.request') || $request->user()->can('budgets.manage'), 403);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'title' => ['required', 'string', 'max:255'],
            'justification' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit' => ['required', 'string', 'max:32'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $action->execute($request->user(), $validated);

        return back()->with('success', 'Expense request submitted for approval.');
    }

    public function approvePo(Request $request, ExpenseRequest $expenseRequest, ProcessExpenseApprovalAction $action): RedirectResponse
    {
        abort_unless($request->user()->can('expenses.approve_po'), 403);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected', 'revision_required'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $action->execute($request->user(), $expenseRequest, 'po', $validated['decision'], $validated['notes'] ?? null);

        $msg = $updated->status === 'pending_board_approval'
            ? 'PO endorsed and escalated request to Board approval (above PO limit).'
            : "PO decision recorded ({$updated->status}).";

        return back()->with('success', $msg);
    }

    public function approveBoard(Request $request, ExpenseRequest $expenseRequest, ProcessExpenseApprovalAction $action): RedirectResponse
    {
        abort_unless($request->user()->can('expenses.approve_board'), 403);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->execute($request->user(), $expenseRequest, 'board', $validated['decision'], $validated['notes'] ?? null);

        return back()->with('success', 'Board approval decision recorded.');
    }

    public function verifyRealization(Request $request, ExpenseRequest $expenseRequest, RecordExpenseRealizationAction $action): RedirectResponse
    {
        abort_unless($request->user()->can('expenses.verify_realization'), 403);

        $validated = $request->validate([
            'actual_amount' => ['required', 'numeric', 'min:0'],
            'transaction_date' => ['required', 'date'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'receipt' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp'],
        ]);

        $action->execute($request->user(), $expenseRequest, [
            ...$validated,
            'receipt' => $request->file('receipt'),
        ]);

        return back()->with('success', 'Realization verified and posted to ledger.');
    }
}

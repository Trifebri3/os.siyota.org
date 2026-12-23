<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Models\ExpenseApproval;
use App\Domains\Finance\Models\ExpenseRequest;
use App\Domains\Governance\Models\ApprovalHistory;
use App\Domains\Governance\Services\AuditLogService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessExpenseApprovalAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * Execute PO or Board approval transition inside an ACID transaction.
     *
     * Enforces:
     * - Separation of duties (requester cannot approve own request).
     * - Threshold escalation: requests with requires_board_approval = true move
     *   from `submitted` -> `pending_board_approval` on PO endorsement, and only
     *   become `approved` upon Board approval.
     */
    public function execute(
        User $approver,
        ExpenseRequest $expenseRequest,
        string $tier, // 'po' | 'board'
        string $decision, // 'approved' | 'rejected' | 'revision_required'
        ?string $notes = null,
    ): ExpenseRequest {
        if ($expenseRequest->requested_by === $approver->id) {
            throw ValidationException::withMessages([
                'decision' => 'Separation of duties violation: you cannot approve your own expense request.',
            ]);
        }

        if ($tier === 'po' && ! in_array($expenseRequest->status, ['submitted', 'under_po_review'], true)) {
            throw ValidationException::withMessages([
                'status' => 'This request is not awaiting Project Officer review.',
            ]);
        }

        if ($tier === 'board' && $expenseRequest->status !== 'pending_board_approval') {
            throw ValidationException::withMessages([
                'status' => 'This request is not awaiting Board approval.',
            ]);
        }

        return DB::transaction(function () use ($approver, $expenseRequest, $tier, $decision, $notes): ExpenseRequest {
            $fromStatus = $expenseRequest->status;

            if ($decision === 'rejected') {
                $toStatus = 'rejected';
                $recordedDecision = 'rejected';
            } elseif ($decision === 'revision_required') {
                $toStatus = 'revision_required';
                $recordedDecision = 'revision_required';
            } elseif ($tier === 'po' && $expenseRequest->requires_board_approval) {
                $toStatus = 'pending_board_approval';
                $recordedDecision = 'escalated';
            } else {
                $toStatus = 'approved';
                $recordedDecision = 'approved';
            }

            $expenseRequest->update(['status' => $toStatus]);

            ExpenseApproval::create([
                'expense_request_id' => $expenseRequest->id,
                'tier' => $tier,
                'approver_id' => $approver->id,
                'decision' => $recordedDecision,
                'notes' => $notes,
                'decided_at' => now(),
            ]);

            ApprovalHistory::create([
                'approvable_type' => $expenseRequest->getMorphClass(),
                'approvable_id' => $expenseRequest->id,
                'actor_id' => $approver->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'decision' => $recordedDecision,
                'notes' => $notes,
                'acted_at' => now(),
            ]);

            $this->auditLog->record(
                action: "expense.{$tier}_{$recordedDecision}",
                actor: $approver,
                subject: $expenseRequest,
                description: "Expense {$expenseRequest->request_number} transitioned {$fromStatus} -> {$toStatus} ({$tier})",
                properties: ['tier' => $tier, 'decision' => $recordedDecision, 'notes' => $notes],
            );

            return $expenseRequest->fresh();
        });
    }
}

<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ExpenseAttachment;
use App\Domains\Finance\Models\ExpenseRequest;
use App\Domains\Governance\Services\AuditLogService;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordExpenseRealizationAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * Post an authorized expense request to the immutable financial ledger.
     * Prevents unauthorized spending (must be `approved`) and duplicate entries.
     *
     * @param  array{actual_amount: float, transaction_date: string, payment_reference?: ?string, receipt?: ?UploadedFile}  $data
     */
    public function execute(User $verifier, ExpenseRequest $expenseRequest, array $data): Expense
    {
        if ($expenseRequest->status !== 'approved') {
            throw ValidationException::withMessages([
                'status' => 'Only fully approved expense requests can be realized and posted to the ledger.',
            ]);
        }

        if ($expenseRequest->expense()->exists()) {
            throw ValidationException::withMessages([
                'expense' => 'Duplicate transaction prevented: this expense request has already been realized.',
            ]);
        }

        /** @var ?UploadedFile $receipt */
        $receipt = $data['receipt'] ?? null;
        $receiptPath = $receipt ? $receipt->store("finance/receipts/project-{$expenseRequest->project_id}", 'local') : null;

        return DB::transaction(function () use ($verifier, $expenseRequest, $data, $receipt, $receiptPath): Expense {
            $expense = Expense::create([
                'expense_request_id' => $expenseRequest->id,
                'project_id' => $expenseRequest->project_id,
                'program_id' => $expenseRequest->program_id,
                'actual_amount' => round((float) $data['actual_amount'], 2),
                'transaction_date' => $data['transaction_date'],
                'payment_reference' => $data['payment_reference'] ?? null,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
            ]);

            if ($receipt && $receiptPath) {
                ExpenseAttachment::create([
                    'expense_id' => $expense->id,
                    'file_path' => $receiptPath,
                    'original_name' => $receipt->getClientOriginalName(),
                    'mime_type' => $receipt->getClientMimeType() ?: 'application/octet-stream',
                    'type' => 'receipt',
                    'uploaded_by' => $verifier->id,
                    'created_at' => now(),
                ]);
            }

            $expenseRequest->update(['status' => 'verified']);

            $this->auditLog->record(
                action: 'expense.verified_realization',
                actor: $verifier,
                subject: $expense,
                description: "Verified realization for {$expenseRequest->request_number} (Actual: {$expense->actual_amount})",
                properties: [
                    'expense_request_id' => $expenseRequest->id,
                    'actual_amount' => (float) $expense->actual_amount,
                ],
            );

            return $expense;
        });
    }
}

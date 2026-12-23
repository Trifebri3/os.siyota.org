<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Models\ExpenseRequest;
use App\Domains\Finance\Models\ExpenseRequestItem;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubmitExpenseRequestAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @param  array{project_id: int, program_id?: ?int, program_budget_id?: ?int, title: string, justification?: ?string, items: list<array{description: string, quantity: float, unit: string, unit_price: float}>}  $data
     */
    public function execute(User $requester, array $data): ExpenseRequest
    {
        $organization = Organization::query()->first();
        $poLimit = (float) ($organization?->setting('po_approval_limit', 5000000) ?? 5000000);

        return DB::transaction(function () use ($requester, $data, $poLimit): ExpenseRequest {
            $totalAmount = 0.0;
            $preparedItems = [];

            foreach ($data['items'] as $item) {
                $qty = (float) $item['quantity'];
                $price = (float) $item['unit_price'];
                $subtotal = round($qty * $price, 2);
                $totalAmount += $subtotal;

                $preparedItems[] = [
                    'description' => trim($item['description']),
                    'quantity' => $qty,
                    'unit' => trim($item['unit'] ?: 'unit'),
                    'unit_price' => $price,
                    'subtotal' => $subtotal,
                ];
            }

            $totalAmount = round($totalAmount, 2);

            $request = ExpenseRequest::create([
                'request_number' => 'EXP-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)),
                'project_id' => $data['project_id'],
                'program_id' => $data['program_id'] ?? null,
                'program_budget_id' => $data['program_budget_id'] ?? null,
                'requested_by' => $requester->id,
                'title' => trim($data['title']),
                'justification' => $data['justification'] ?? null,
                'total_amount' => $totalAmount,
                'requires_board_approval' => $totalAmount > $poLimit,
                'status' => 'submitted',
            ]);

            foreach ($preparedItems as $pi) {
                ExpenseRequestItem::create([
                    'expense_request_id' => $request->id,
                    ...$pi,
                ]);
            }

            $this->auditLog->record(
                action: 'expense.requested',
                actor: $requester,
                subject: $request,
                description: "Submitted expense request {$request->request_number} (Amount: {$totalAmount})",
                properties: [
                    'total_amount' => $totalAmount,
                    'requires_board_approval' => $request->requires_board_approval,
                ],
            );

            return $request->load('items');
        });
    }
}

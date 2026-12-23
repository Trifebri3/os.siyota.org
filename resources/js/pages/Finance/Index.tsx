import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Plus, Receipt, ShieldCheck, XCircle } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';

interface FinanceSummary {
    approved_budget: number;
    actual_expenditure: number;
    utilization_percent: number;
    budget_variance: number;
    po_approval_limit: number;
}

interface BudgetRow {
    id: number;
    project_code: string | null;
    fiscal_period: string;
    category: string;
    line_item: string;
    planned_amount: number;
    approved_amount: number;
    status: string;
}

interface ExpenseRow {
    id: number;
    request_number: string;
    title: string;
    project_code: string | null;
    program_name: string | null;
    requester_name: string | null;
    total_amount: number;
    requires_board_approval: boolean;
    status: string;
    actual_amount: number | null;
    can_po_approve: boolean;
    can_board_approve: boolean;
    can_verify_realization: boolean;
}

export default function FinanceIndex({
    summary,
    budgets,
    expenseRequests,
    canManageBudgets,
    canRequestExpense,
    projects,
    programs,
}: {
    summary: FinanceSummary;
    budgets: BudgetRow[];
    expenseRequests: ExpenseRow[];
    canManageBudgets: boolean;
    canRequestExpense: boolean;
    projects: Array<{ id: number; code: string; name: string }>;
    programs: Array<{ id: number; project_id: number; code: string; name: string }>;
}) {
    const [showBudgetForm, setShowBudgetForm] = React.useState(false);
    const [showExpenseForm, setShowExpenseForm] = React.useState(false);

    const budgetForm = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        fiscal_period: '2026',
        category: 'Operations',
        line_item: '',
        planned_amount: 0,
        approved_amount: 0,
    });

    const expenseForm = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        program_id: '',
        title: '',
        justification: '',
        items: [{ description: '', quantity: 1, unit: 'unit', unit_price: 0 }],
    });

    const submitBudget = (e: React.FormEvent) => {
        e.preventDefault();
        budgetForm.post('/finance/budgets', {
            onSuccess: () => {
                budgetForm.reset('line_item', 'planned_amount', 'approved_amount');
                setShowBudgetForm(false);
            },
        });
    };

    const submitExpense = (e: React.FormEvent) => {
        e.preventDefault();
        expenseForm.post('/finance/expenses', {
            onSuccess: () => {
                expenseForm.reset('title', 'justification');
                setShowExpenseForm(false);
            },
        });
    };

    const handleApproval = (id: number, tier: 'po' | 'board', decision: 'approved' | 'rejected') => {
        const notes = window.prompt(`Enter ${tier.toUpperCase()} ${decision} note (optional):`) ?? '';
        router.post(`/finance/expenses/${id}/approve-${tier}`, { decision, notes });
    };

    const handleRealize = (exp: ExpenseRow) => {
        const amountStr = window.prompt('Enter actual verified expenditure amount (IDR):', String(exp.total_amount));
        if (!amountStr) return;
        const ref = window.prompt('Payment reference / receipt number (optional):') ?? '';
        router.post(`/finance/expenses/${exp.id}/realize`, {
            actual_amount: Number(amountStr),
            transaction_date: new Date().toISOString().slice(0, 10),
            payment_reference: ref,
        });
    };

    return (
        <AppLayout
            title="Financial Management & RAB"
            subtitle={`Dual-tier approval workflow (PO limit: IDR ${summary.po_approval_limit.toLocaleString('en-US')}; above limit requires Board approval).`}
            primaryAction={
                <div className="flex items-center gap-2">
                    {canManageBudgets && (
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => setShowBudgetForm(!showBudgetForm)}
                        >
                            <Plus className="h-4 w-4" />
                            Add RAB Line
                        </Button>
                    )}
                    {canRequestExpense && (
                        <Button
                            type="button"
                            onClick={() => setShowExpenseForm(!showExpenseForm)}
                        >
                            <Receipt className="h-4 w-4" />
                            Request Expense
                        </Button>
                    )}
                </div>
            }
        >
            <Head title="Finance & RAB" />

            {/* Financial KPI Cards */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">Approved Budget (RAB)</p>
                        <p className="mt-1 text-xl font-semibold tabular-nums text-gray-900">
                            IDR {summary.approved_budget.toLocaleString('en-US')}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">Verified Expenditure</p>
                        <p className="mt-1 text-xl font-semibold tabular-nums text-[#144D29]">
                            IDR {summary.actual_expenditure.toLocaleString('en-US')}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">Budget Utilization</p>
                        <p className="mt-1 text-xl font-semibold tabular-nums text-gray-900">
                            {summary.utilization_percent}%
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">Budget Variance</p>
                        <p
                            className={`mt-1 text-xl font-semibold tabular-nums ${
                                summary.budget_variance < 0 ? 'text-red-700' : 'text-emerald-700'
                            }`}
                        >
                            IDR {summary.budget_variance.toLocaleString('en-US')}
                        </p>
                    </CardContent>
                </Card>
            </div>

            {showBudgetForm && canManageBudgets && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Add Project Budget (RAB) Line</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitBudget} className="grid grid-cols-1 gap-4 sm:grid-cols-5">
                            <div>
                                <Label>Project</Label>
                                <select
                                    value={budgetForm.data.project_id}
                                    onChange={(e) => budgetForm.setData('project_id', e.target.value)}
                                    className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    required
                                >
                                    {projects.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.code}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <Label>Category</Label>
                                <Input
                                    value={budgetForm.data.category}
                                    onChange={(e) => budgetForm.setData('category', e.target.value)}
                                    required
                                />
                            </div>
                            <div>
                                <Label>Line Item</Label>
                                <Input
                                    value={budgetForm.data.line_item}
                                    onChange={(e) => budgetForm.setData('line_item', e.target.value)}
                                    required
                                />
                            </div>
                            <div>
                                <Label>Approved Amount (IDR)</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    value={budgetForm.data.approved_amount}
                                    onChange={(e) => {
                                        const val = Number(e.target.value);
                                        budgetForm.setData((prev) => ({
                                            ...prev,
                                            planned_amount: val,
                                            approved_amount: val,
                                        }));
                                    }}
                                    required
                                />
                            </div>
                            <div className="flex items-end">
                                <Button type="submit" className="w-full" disabled={budgetForm.processing}>
                                    Save RAB Line
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {showExpenseForm && canRequestExpense && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Submit Expense Request</CardTitle>
                        <CardDescription>
                            Requests exceeding IDR {summary.po_approval_limit.toLocaleString('en-US')} automatically require Board approval after PO endorsement.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitExpense} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <Label>Project</Label>
                                    <select
                                        value={expenseForm.data.project_id}
                                        onChange={(e) =>
                                            expenseForm.setData('project_id', e.target.value)
                                        }
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                        required
                                    >
                                        {projects.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.code} — {p.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Program (Optional)</Label>
                                    <select
                                        value={expenseForm.data.program_id}
                                        onChange={(e) =>
                                            expenseForm.setData('program_id', e.target.value)
                                        }
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    >
                                        <option value="">Project-wide</option>
                                        {programs.map((pr) => (
                                            <option key={pr.id} value={pr.id}>
                                                {pr.code} — {pr.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Request Title</Label>
                                    <Input
                                        value={expenseForm.data.title}
                                        onChange={(e) => expenseForm.setData('title', e.target.value)}
                                        required
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-4">
                                <div className="sm:col-span-2">
                                    <Label>Item Description</Label>
                                    <Input
                                        value={expenseForm.data.items[0].description}
                                        onChange={(e) => {
                                            const copy = [...expenseForm.data.items];
                                            copy[0] = { ...copy[0], description: e.target.value };
                                            expenseForm.setData('items', copy);
                                        }}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Quantity</Label>
                                    <Input
                                        type="number"
                                        min={1}
                                        value={expenseForm.data.items[0].quantity}
                                        onChange={(e) => {
                                            const copy = [...expenseForm.data.items];
                                            copy[0] = { ...copy[0], quantity: Number(e.target.value) };
                                            expenseForm.setData('items', copy);
                                        }}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Unit Price (IDR)</Label>
                                    <Input
                                        type="number"
                                        min={0}
                                        value={expenseForm.data.items[0].unit_price}
                                        onChange={(e) => {
                                            const copy = [...expenseForm.data.items];
                                            copy[0] = { ...copy[0], unit_price: Number(e.target.value) };
                                            expenseForm.setData('items', copy);
                                        }}
                                        required
                                    />
                                </div>
                            </div>

                            <Button type="submit" disabled={expenseForm.processing}>
                                Submit Expense Request
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <Card className="mb-6">
                <CardHeader>
                    <CardTitle>Expense Requests & Approval Queue ({expenseRequests.length})</CardTitle>
                </CardHeader>
                <CardContent className="p-0 overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-gray-100 bg-[#F8F9F7] text-xs uppercase text-[#526058]">
                            <tr>
                                <th className="px-4 py-3">Request</th>
                                <th className="px-4 py-3">Requester</th>
                                <th className="px-4 py-3">Amount</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {expenseRequests.map((er) => (
                                <tr key={er.id}>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-gray-900">{er.title}</p>
                                        <p className="font-mono text-xs text-[#526058]">
                                            {er.request_number} • {er.project_code}
                                            {er.requires_board_approval && ' • Board Tier'}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3 text-xs text-gray-700">
                                        {er.requester_name}
                                    </td>
                                    <td className="px-4 py-3 tabular-nums font-medium">
                                        IDR {er.total_amount.toLocaleString('en-US')}
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge
                                            variant={
                                                er.status === 'verified' || er.status === 'approved'
                                                    ? 'success'
                                                    : er.status === 'rejected'
                                                      ? 'danger'
                                                      : 'warning'
                                            }
                                        >
                                            {er.status}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <div className="inline-flex items-center gap-1.5">
                                            {er.can_po_approve && (
                                                <>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        onClick={() =>
                                                            handleApproval(er.id, 'po', 'approved')
                                                        }
                                                    >
                                                        <CheckCircle2 className="h-3.5 w-3.5" />
                                                        {er.requires_board_approval
                                                            ? 'Endorse to Board'
                                                            : 'PO Approve'}
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            handleApproval(er.id, 'po', 'rejected')
                                                        }
                                                    >
                                                        <XCircle className="h-3.5 w-3.5" />
                                                    </Button>
                                                </>
                                            )}
                                            {er.can_board_approve && (
                                                <>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        onClick={() =>
                                                            handleApproval(er.id, 'board', 'approved')
                                                        }
                                                    >
                                                        <ShieldCheck className="h-3.5 w-3.5" />
                                                        Board Approve
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            handleApproval(er.id, 'board', 'rejected')
                                                        }
                                                    >
                                                        Reject
                                                    </Button>
                                                </>
                                            )}
                                            {er.can_verify_realization && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="secondary"
                                                    onClick={() => handleRealize(er)}
                                                >
                                                    Verify Realization
                                                </Button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Approved Project RAB Lines ({budgets.length})</CardTitle>
                </CardHeader>
                <CardContent className="p-0 overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-gray-100 bg-[#F8F9F7] text-xs uppercase text-[#526058]">
                            <tr>
                                <th className="px-4 py-3">Project</th>
                                <th className="px-4 py-3">Category</th>
                                <th className="px-4 py-3">Line Item</th>
                                <th className="px-4 py-3 text-right">Approved Budget</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {budgets.map((b) => (
                                <tr key={b.id}>
                                    <td className="px-4 py-3 font-mono text-xs">{b.project_code}</td>
                                    <td className="px-4 py-3">{b.category}</td>
                                    <td className="px-4 py-3 font-medium text-gray-900">
                                        {b.line_item}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums font-medium">
                                        IDR {b.approved_amount.toLocaleString('en-US')}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </AppLayout>
    );
}

import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Plus } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';

interface ValuationRow {
    id: number;
    project_code: string | null;
    valuation_type: 'roi' | 'sroi';
    outcome_name: string;
    financial_proxy: string;
    proxy_value: number;
    total_investment: number;
    present_value: number;
    calculated_ratio: number;
    verification_status: string;
    can_verify: boolean;
}

export default function ImpactIndex({
    valuations,
    projects,
    canManage,
}: {
    valuations: ValuationRow[];
    projects: Array<{ id: number; code: string; name: string }>;
    canManage: boolean;
}) {
    const [showForm, setShowForm] = React.useState(false);

    const form = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        valuation_type: 'sroi',
        outcome_name: '',
        financial_proxy: '',
        proxy_value: 0,
        total_investment: 0,
        discount_rate: 3.5,
        duration_years: 1,
        deadweight_pct: 10,
        attribution_pct: 10,
        displacement_pct: 0,
        dropoff_pct: 10,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/impact/valuations', {
            onSuccess: () => {
                form.reset('outcome_name', 'financial_proxy');
                setShowForm(false);
            },
        });
    };

    const verify = (id: number) => {
        router.post(`/impact/valuations/${id}/verify`);
    };

    return (
        <AppLayout
            title="Impact Evaluation (ROI & SROI)"
            subtitle="Model financial ROI and Social Return on Investment with deadweight, attribution, displacement, and drop-off adjustments."
            primaryAction={
                canManage ? (
                    <Button type="button" onClick={() => setShowForm(!showForm)}>
                        <Plus className="h-4 w-4" />
                        {showForm ? 'Close' : 'Model ROI / SROI'}
                    </Button>
                ) : null
            }
        >
            <Head title="Impact Evaluation" />

            {canManage && showForm && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Create Impact Valuation</CardTitle>
                        <CardDescription>
                            Results remain marked Draft / Unverified until assumptions and evidence are formally verified.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                                <div>
                                    <Label>Project</Label>
                                    <select
                                        value={form.data.project_id}
                                        onChange={(e) => form.setData('project_id', e.target.value)}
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
                                    <Label>Model Type</Label>
                                    <select
                                        value={form.data.valuation_type}
                                        onChange={(e) =>
                                            form.setData('valuation_type', e.target.value)
                                        }
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    >
                                        <option value="sroi">SROI (Social Impact Ratio)</option>
                                        <option value="roi">Financial ROI (%)</option>
                                    </select>
                                </div>
                                <div className="sm:col-span-2">
                                    <Label>Outcome Name</Label>
                                    <Input
                                        value={form.data.outcome_name}
                                        onChange={(e) =>
                                            form.setData('outcome_name', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                            </div>
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <Label>Financial Proxy Description</Label>
                                    <Input
                                        value={form.data.financial_proxy}
                                        onChange={(e) =>
                                            form.setData('financial_proxy', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Gross Proxy Value / Benefit (IDR)</Label>
                                    <Input
                                        type="number"
                                        min={0}
                                        value={form.data.proxy_value}
                                        onChange={(e) =>
                                            form.setData('proxy_value', Number(e.target.value))
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Total Investment (IDR)</Label>
                                    <Input
                                        type="number"
                                        min={1}
                                        value={form.data.total_investment}
                                        onChange={(e) =>
                                            form.setData('total_investment', Number(e.target.value))
                                        }
                                        required
                                    />
                                </div>
                            </div>
                            {form.data.valuation_type === 'sroi' && (
                                <div className="grid grid-cols-2 gap-3 sm:grid-cols-5">
                                    <div>
                                        <Label>Deadweight %</Label>
                                        <Input
                                            type="number"
                                            value={form.data.deadweight_pct}
                                            onChange={(e) =>
                                                form.setData(
                                                    'deadweight_pct',
                                                    Number(e.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label>Attribution %</Label>
                                        <Input
                                            type="number"
                                            value={form.data.attribution_pct}
                                            onChange={(e) =>
                                                form.setData(
                                                    'attribution_pct',
                                                    Number(e.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label>Displacement %</Label>
                                        <Input
                                            type="number"
                                            value={form.data.displacement_pct}
                                            onChange={(e) =>
                                                form.setData(
                                                    'displacement_pct',
                                                    Number(e.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label>Discount Rate %</Label>
                                        <Input
                                            type="number"
                                            step="0.1"
                                            value={form.data.discount_rate}
                                            onChange={(e) =>
                                                form.setData(
                                                    'discount_rate',
                                                    Number(e.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label>Duration (Yrs)</Label>
                                        <Input
                                            type="number"
                                            min={1}
                                            value={form.data.duration_years}
                                            onChange={(e) =>
                                                form.setData(
                                                    'duration_years',
                                                    Number(e.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                </div>
                            )}
                            <Button type="submit" disabled={form.processing}>
                                Calculate & Save Valuation
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>Impact Valuations ({valuations.length})</CardTitle>
                </CardHeader>
                <CardContent className="p-0 overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-gray-100 bg-[#F8F9F7] text-xs uppercase text-[#526058]">
                            <tr>
                                <th className="px-4 py-3">Outcome</th>
                                <th className="px-4 py-3">Type</th>
                                <th className="px-4 py-3">Present Value</th>
                                <th className="px-4 py-3">Result</th>
                                <th className="px-4 py-3">Verification</th>
                                <th className="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {valuations.map((v) => (
                                <tr key={v.id}>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-gray-900">
                                            {v.outcome_name}
                                        </p>
                                        <p className="text-xs text-[#526058]">
                                            {v.project_code} • Proxy: {v.financial_proxy}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3 uppercase">
                                        <Badge variant="sage">{v.valuation_type}</Badge>
                                    </td>
                                    <td className="px-4 py-3 tabular-nums">
                                        IDR {v.present_value.toLocaleString('en-US')}
                                    </td>
                                    <td className="px-4 py-3 tabular-nums font-semibold text-[#144D29]">
                                        {v.valuation_type === 'sroi'
                                            ? `${v.calculated_ratio}:1`
                                            : `${v.calculated_ratio}%`}
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge
                                            variant={
                                                v.verification_status === 'verified'
                                                    ? 'success'
                                                    : 'warning'
                                            }
                                        >
                                            {v.verification_status}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {v.can_verify && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="secondary"
                                                onClick={() => verify(v.id)}
                                            >
                                                <CheckCircle2 className="h-3.5 w-3.5" />
                                                Verify
                                            </Button>
                                        )}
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

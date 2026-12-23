import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Leaf, Plus } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';

interface CarbonSummary {
    scope_1_kg: number;
    scope_2_kg: number;
    scope_3_kg: number;
    gross_generated_kg: number;
    gross_generated_tonnes: number;
    avoided_kg: number;
    avoided_tonnes: number;
}

interface FactorOption {
    id: number;
    category: string;
    scope_type: string;
    name: string;
    unit: string;
    factor_kg_co2e: string;
    source: string;
    reference_year: number;
}

interface ActivityRow {
    id: number;
    project_code: string | null;
    activity_date: string;
    factor_name: string | null;
    scope_type: string | null;
    source: string | null;
    reference_year: number | null;
    quantity: number;
    unit: string;
    co2e_kg: number;
    co2e_tonnes: number;
    verification_status: string;
    can_verify: boolean;
}

export default function CarbonIndex({
    summary,
    activities,
    factors,
    projects,
    projectsMissingCarbon,
    canManage,
}: {
    summary: CarbonSummary;
    activities: ActivityRow[];
    factors: FactorOption[];
    projects: Array<{ id: number; code: string; name: string }>;
    projectsMissingCarbon: Array<{ id: number; code: string; name: string }>;
    canManage: boolean;
}) {
    const [showForm, setShowForm] = React.useState(false);

    const form = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        emission_factor_id: factors[0]?.id ? String(factors[0].id) : '',
        activity_date: new Date().toISOString().slice(0, 10),
        quantity: 0,
        notes: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/carbon/activities', {
            onSuccess: () => {
                form.reset('quantity', 'notes');
                setShowForm(false);
            },
        });
    };

    const verify = (id: number) => {
        router.post(`/carbon/activities/${id}/verify`, { status: 'verified' });
    };

    return (
        <AppLayout
            title="Carbon Accounting & GHG Footprint"
            subtitle="Mandatory ISO 14064-1 aligned carbon tracking. Avoided emissions are strictly separated from gross generated emissions."
            primaryAction={
                canManage ? (
                    <Button type="button" onClick={() => setShowForm(!showForm)}>
                        <Plus className="h-4 w-4" />
                        {showForm ? 'Close' : 'Record Carbon Activity'}
                    </Button>
                ) : null
            }
        >
            <Head title="Carbon Accounting" />

            {projectsMissingCarbon.length > 0 && (
                <div className="mb-5 flex items-start gap-2.5 rounded-lg border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-900">
                    <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-700" />
                    <span>
                        <strong>Carbon Completeness Warning:</strong> Active projects missing carbon
                        records: {projectsMissingCarbon.map((p) => p.code).join(', ')}.
                    </span>
                </div>
            )}

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">
                            Gross Generated Emissions (Scope 1+2+3)
                        </p>
                        <p className="mt-1 text-xl font-semibold tabular-nums text-gray-900">
                            {summary.gross_generated_kg.toLocaleString('en-US')} kg CO₂e
                        </p>
                        <p className="text-xs text-[#526058]">
                            {summary.gross_generated_tonnes} tonnes CO₂e
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">Scope 1 (Direct)</p>
                        <p className="mt-1 text-xl font-semibold tabular-nums text-gray-900">
                            {summary.scope_1_kg.toLocaleString('en-US')} kg
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">
                            Scope 2 (Energy) + Scope 3
                        </p>
                        <p className="mt-1 text-xl font-semibold tabular-nums text-gray-900">
                            {(summary.scope_2_kg + summary.scope_3_kg).toLocaleString('en-US')} kg
                        </p>
                    </CardContent>
                </Card>
                <Card className="border-[#144D29]/30 bg-[#EDF4EF]/40">
                    <CardContent>
                        <p className="text-xs font-medium text-[#144D29]">
                            Avoided Emissions (Separate)
                        </p>
                        <p className="mt-1 text-xl font-semibold tabular-nums text-[#144D29]">
                            {summary.avoided_kg.toLocaleString('en-US')} kg CO₂e
                        </p>
                        <p className="text-xs text-[#526058]">
                            {summary.avoided_tonnes} tonnes (never netted)
                        </p>
                    </CardContent>
                </Card>
            </div>

            {canManage && showForm && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Record Carbon Activity</CardTitle>
                        <CardDescription>
                            Formula: CO₂e = Activity Quantity × Emission Factor (snapshotted at calculation time).
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="grid grid-cols-1 gap-4 sm:grid-cols-4">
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
                                            {p.code} — {p.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="sm:col-span-2">
                                <Label>Emission Factor (with Source)</Label>
                                <select
                                    value={form.data.emission_factor_id}
                                    onChange={(e) =>
                                        form.setData('emission_factor_id', e.target.value)
                                    }
                                    className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    required
                                >
                                    {factors.map((f) => (
                                        <option key={f.id} value={f.id}>
                                            {f.name} ({f.factor_kg_co2e} kg/{f.unit} • {f.scope_type})
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <Label>Activity Date</Label>
                                <Input
                                    type="date"
                                    value={form.data.activity_date}
                                    onChange={(e) => form.setData('activity_date', e.target.value)}
                                    required
                                />
                            </div>
                            <div>
                                <Label>Quantity</Label>
                                <Input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    value={form.data.quantity}
                                    onChange={(e) =>
                                        form.setData('quantity', Number(e.target.value))
                                    }
                                    required
                                />
                            </div>
                            <div className="sm:col-span-2">
                                <Label>Notes / Evidence Reference</Label>
                                <Input
                                    value={form.data.notes}
                                    onChange={(e) => form.setData('notes', e.target.value)}
                                />
                            </div>
                            <div className="flex items-end">
                                <Button type="submit" className="w-full" disabled={form.processing}>
                                    <Leaf className="h-4 w-4" />
                                    Calculate & Save
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>Carbon Activity Ledger ({activities.length})</CardTitle>
                </CardHeader>
                <CardContent className="p-0 overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-gray-100 bg-[#F8F9F7] text-xs uppercase text-[#526058]">
                            <tr>
                                <th className="px-4 py-3">Date / Project</th>
                                <th className="px-4 py-3">Emission Source</th>
                                <th className="px-4 py-3">Scope</th>
                                <th className="px-4 py-3">Quantity</th>
                                <th className="px-4 py-3">CO₂e (kg / t)</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3 text-right">Verify</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {activities.map((a) => (
                                <tr key={a.id}>
                                    <td className="px-4 py-3 text-xs">
                                        <p className="font-mono text-gray-900">{a.activity_date}</p>
                                        <p className="text-[#526058]">{a.project_code}</p>
                                    </td>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-gray-900">{a.factor_name}</p>
                                        <p className="text-xs text-[#526058]">
                                            {a.source} ({a.reference_year})
                                        </p>
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge
                                            variant={
                                                a.scope_type === 'avoided' ? 'success' : 'sage'
                                            }
                                        >
                                            {a.scope_type}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-3 tabular-nums">
                                        {a.quantity} {a.unit}
                                    </td>
                                    <td className="px-4 py-3 tabular-nums font-medium">
                                        {a.co2e_kg} kg ({a.co2e_tonnes} t)
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge
                                            variant={
                                                a.verification_status === 'verified'
                                                    ? 'success'
                                                    : 'warning'
                                            }
                                        >
                                            {a.verification_status}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {a.can_verify && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="secondary"
                                                onClick={() => verify(a.id)}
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

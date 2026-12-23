import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';

interface IndicatorItem {
    id: number;
    level: string;
    code: string;
    name: string;
    unit: string;
    weight: number;
    direction: string;
    target_value: number | null;
    actual_value: number | null;
    achievement_percent: number | null;
    verification_status: string;
}

interface ReviewItem {
    id: number;
    member_name: string | null;
    reviewer_name: string | null;
    program_name: string;
    period_label: string;
    task_score: number;
    quality_score: number;
    attendance_score: number;
    collaboration_score: number;
    final_kpi_score: number;
}

export default function KpiIndex({
    indicators,
    reviews,
    canConfigure,
    canSubmitReview,
    projects,
    programs,
    users,
}: {
    indicators: IndicatorItem[];
    reviews: ReviewItem[];
    canConfigure: boolean;
    canSubmitReview: boolean;
    projects: Array<{ id: number; code: string; name: string }>;
    programs: Array<{ id: number; code: string; name: string }>;
    users: Array<{ id: number; name: string }>;
}) {
    const indForm = useForm({
        level: 'program',
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        program_id: '',
        code: '',
        name: '',
        unit: 'beneficiaries',
        weight: 25,
        direction: 'higher_is_better',
        period_label: new Date().toISOString().slice(0, 7),
        target_value: 100,
    });

    const revForm = useForm({
        user_id: '',
        program_id: '',
        period_label: new Date().toISOString().slice(0, 7),
        task_score: 85,
        quality_score: 85,
        attendance_score: 90,
        collaboration_score: 85,
        notes: '',
    });

    const submitIndicator = (e: React.FormEvent) => {
        e.preventDefault();
        indForm.post('/kpi/indicators', { onSuccess: () => indForm.reset('code', 'name') });
    };

    const submitReview = (e: React.FormEvent) => {
        e.preventDefault();
        revForm.post('/kpi/performance-reviews', { onSuccess: () => revForm.reset('notes') });
    };

    const recordActual = (id: number) => {
        const val = window.prompt('Enter actual measured value:');
        if (val === null || val === '') return;
        router.post(`/kpi/indicators/${id}/measurements`, {
            period_label: new Date().toISOString().slice(0, 7),
            actual_value: Number(val),
        });
    };

    return (
        <AppLayout
            title="KPI & Performance Management"
            subtitle="Reproducible Individual (35/25/20/20 weighted), Program, and Project KPI engine."
        >
            <Head title="KPI & Performance" />

            <div className="space-y-6">
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    {canConfigure && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Configure KPI Indicator</CardTitle>
                                <CardDescription>
                                    Supports Higher-is-Better, Lower-is-Better (inverse), and Threshold.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form onSubmit={submitIndicator} className="space-y-3">
                                    <div className="grid grid-cols-2 gap-3">
                                        <div>
                                            <Label>Code</Label>
                                            <Input
                                                placeholder="KPI-BEN-01"
                                                value={indForm.data.code}
                                                onChange={(e) => indForm.setData('code', e.target.value)}
                                                required
                                            />
                                        </div>
                                        <div>
                                            <Label>Level</Label>
                                            <select
                                                value={indForm.data.level}
                                                onChange={(e) => indForm.setData('level', e.target.value)}
                                                className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                            >
                                                <option value="program">Program KPI</option>
                                                <option value="project">Project KPI</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <Label>Indicator Name</Label>
                                        <Input
                                            value={indForm.data.name}
                                            onChange={(e) => indForm.setData('name', e.target.value)}
                                            required
                                        />
                                    </div>
                                    <div className="grid grid-cols-3 gap-3">
                                        <div>
                                            <Label>Target</Label>
                                            <Input
                                                type="number"
                                                value={indForm.data.target_value}
                                                onChange={(e) =>
                                                    indForm.setData(
                                                        'target_value',
                                                        Number(e.target.value),
                                                    )
                                                }
                                                required
                                            />
                                        </div>
                                        <div>
                                            <Label>Unit</Label>
                                            <Input
                                                value={indForm.data.unit}
                                                onChange={(e) => indForm.setData('unit', e.target.value)}
                                                required
                                            />
                                        </div>
                                        <div>
                                            <Label>Weight (%)</Label>
                                            <Input
                                                type="number"
                                                value={indForm.data.weight}
                                                onChange={(e) =>
                                                    indForm.setData('weight', Number(e.target.value))
                                                }
                                                required
                                            />
                                        </div>
                                    </div>
                                    <Button type="submit" disabled={indForm.processing}>
                                        Add KPI Indicator
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    )}

                    {canSubmitReview && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Record Objective Individual KPI Review</CardTitle>
                                <CardDescription>
                                    Weighted formula: Task 35% + Quality 25% + Attendance 20% + Collaboration 20%.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form onSubmit={submitReview} className="space-y-3">
                                    <div className="grid grid-cols-2 gap-3">
                                        <div>
                                            <Label>Member</Label>
                                            <select
                                                value={revForm.data.user_id}
                                                onChange={(e) =>
                                                    revForm.setData('user_id', e.target.value)
                                                }
                                                className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                                required
                                            >
                                                <option value="">Select member...</option>
                                                {users.map((u) => (
                                                    <option key={u.id} value={u.id}>
                                                        {u.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <Label>Period</Label>
                                            <Input
                                                value={revForm.data.period_label}
                                                onChange={(e) =>
                                                    revForm.setData('period_label', e.target.value)
                                                }
                                                required
                                            />
                                        </div>
                                    </div>
                                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                        <div>
                                            <Label>Task (35%)</Label>
                                            <Input
                                                type="number"
                                                min={0}
                                                max={100}
                                                value={revForm.data.task_score}
                                                onChange={(e) =>
                                                    revForm.setData(
                                                        'task_score',
                                                        Number(e.target.value),
                                                    )
                                                }
                                            />
                                        </div>
                                        <div>
                                            <Label>Quality (25%)</Label>
                                            <Input
                                                type="number"
                                                min={0}
                                                max={100}
                                                value={revForm.data.quality_score}
                                                onChange={(e) =>
                                                    revForm.setData(
                                                        'quality_score',
                                                        Number(e.target.value),
                                                    )
                                                }
                                            />
                                        </div>
                                        <div>
                                            <Label>Attend (20%)</Label>
                                            <Input
                                                type="number"
                                                min={0}
                                                max={100}
                                                value={revForm.data.attendance_score}
                                                onChange={(e) =>
                                                    revForm.setData(
                                                        'attendance_score',
                                                        Number(e.target.value),
                                                    )
                                                }
                                            />
                                        </div>
                                        <div>
                                            <Label>Collab (20%)</Label>
                                            <Input
                                                type="number"
                                                min={0}
                                                max={100}
                                                value={revForm.data.collaboration_score}
                                                onChange={(e) =>
                                                    revForm.setData(
                                                        'collaboration_score',
                                                        Number(e.target.value),
                                                    )
                                                }
                                            />
                                        </div>
                                    </div>
                                    <Button type="submit" disabled={revForm.processing}>
                                        Save Performance Review
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    )}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Program & Project KPIs ({indicators.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="p-0 overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-gray-100 bg-[#F8F9F7] text-xs uppercase text-[#526058]">
                                <tr>
                                    <th className="px-4 py-3">Indicator</th>
                                    <th className="px-4 py-3">Target</th>
                                    <th className="px-4 py-3">Actual</th>
                                    <th className="px-4 py-3">Achievement</th>
                                    <th className="px-4 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {indicators.map((ind) => (
                                    <tr key={ind.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-medium text-gray-900">{ind.name}</p>
                                            <p className="font-mono text-xs text-[#526058]">
                                                {ind.code} • {ind.level} • weight {ind.weight}%
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 tabular-nums">
                                            {ind.target_value ?? '—'} {ind.unit}
                                        </td>
                                        <td className="px-4 py-3 tabular-nums">
                                            {ind.actual_value ?? '—'} {ind.unit}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge variant="sage">
                                                {ind.achievement_percent !== null
                                                    ? `${ind.achievement_percent}%`
                                                    : 'Unmeasured'}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {canConfigure && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => recordActual(ind.id)}
                                                >
                                                    Record Actual
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Individual KPI Performance Reviews ({reviews.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="p-0 overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-gray-100 bg-[#F8F9F7] text-xs uppercase text-[#526058]">
                                <tr>
                                    <th className="px-4 py-3">Member</th>
                                    <th className="px-4 py-3">Period</th>
                                    <th className="px-4 py-3">Breakdown (T / Q / A / C)</th>
                                    <th className="px-4 py-3">Final KPI</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {reviews.map((rev) => (
                                    <tr key={rev.id}>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {rev.member_name}
                                        </td>
                                        <td className="px-4 py-3 text-xs text-[#526058]">
                                            {rev.period_label}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs text-[#526058]">
                                            {rev.task_score} / {rev.quality_score} /{' '}
                                            {rev.attendance_score} / {rev.collaboration_score}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge variant="success">
                                                {rev.final_kpi_score} / 100
                                            </Badge>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

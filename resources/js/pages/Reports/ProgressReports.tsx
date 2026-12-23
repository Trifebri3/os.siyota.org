import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Check, Plus, RotateCcw } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';

interface ReportItem {
    id: number;
    report_type: string;
    title: string;
    period_start: string;
    period_end: string;
    project_name: string | null;
    program_name: string | null;
    author_name: string | null;
    status: string;
    structured_data: {
        summary?: string;
        achievements?: string;
        challenges?: string;
        follow_up_plan?: string;
    };
    latest_feedback: string | null;
    can_approve: boolean;
}

export default function ProgressReports({
    reports,
    canSubmitIndividual = false,
    canSubmitWeekly,
    canSubmitMonthly,
    projects,
    programs,
}: {
    reports: ReportItem[];
    canSubmitIndividual?: boolean;
    canSubmitWeekly: boolean;
    canSubmitMonthly: boolean;
    projects: Array<{ id: number; code: string; name: string }>;
    programs: Array<{ id: number; project_id: number; code: string; name: string }>;
}) {
    const [showCreate, setShowCreate] = React.useState(false);
    const canCreate = canSubmitIndividual || canSubmitWeekly || canSubmitMonthly;

    const defaultReportType = canSubmitWeekly
        ? 'weekly_program'
        : canSubmitMonthly
          ? 'monthly_project'
          : 'individual_activity';

    const form = useForm({
        report_type: defaultReportType,
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        program_id: '',
        period_start: new Date().toISOString().slice(0, 10),
        period_end: new Date().toISOString().slice(0, 10),
        title: '',
        summary: '',
        achievements: '',
        challenges: '',
        follow_up_plan: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/reports', {
            onSuccess: () => {
                form.reset('title', 'summary', 'achievements', 'challenges', 'follow_up_plan');
                setShowCreate(false);
            },
        });
    };

    const review = (id: number, decision: 'approved' | 'revision_required') => {
        const feedback = window.prompt(
            decision === 'approved' ? 'Approval comment (optional):' : 'Revision feedback:',
        );
        if (decision === 'revision_required' && !feedback) return;
        router.post(`/reports/${id}/review`, { decision, feedback });
    };

    return (
        <AppLayout
            title="Progress Reports & Reviews"
            subtitle="Weekly Program Reports and Monthly Project Reviews with traceable approval workflow."
            primaryAction={
                canCreate ? (
                    <Button type="button" onClick={() => setShowCreate(!showCreate)}>
                        <Plus className="h-4 w-4" />
                        {showCreate ? 'Close' : 'Submit Report'}
                    </Button>
                ) : null
            }
        >
            <Head title="Progress Reports" />

            {canCreate && showCreate && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Submit Progress Report</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                                <div>
                                    <Label>Report Type</Label>
                                    <select
                                        value={form.data.report_type}
                                        onChange={(e) => form.setData('report_type', e.target.value)}
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    >
                                        {canSubmitIndividual && (
                                            <>
                                                <option value="individual_activity">
                                                    Laporan Kegiatan Individu
                                                </option>
                                                <option value="event_report">
                                                    Laporan Acara / Lapangan
                                                </option>
                                            </>
                                        )}
                                        {canSubmitWeekly && (
                                            <option value="weekly_program">
                                                Laporan Mingguan Program
                                            </option>
                                        )}
                                        {canSubmitMonthly && (
                                            <option value="monthly_project">
                                                Tinjauan Bulanan Proyek
                                            </option>
                                        )}
                                    </select>
                                </div>
                                <div>
                                    <Label>Project</Label>
                                    <select
                                        value={form.data.project_id}
                                        onChange={(e) => form.setData('project_id', e.target.value)}
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                        required
                                    >
                                        <option value="">Select project...</option>
                                        {projects.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.code} — {p.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Period Start</Label>
                                    <Input
                                        type="date"
                                        value={form.data.period_start}
                                        onChange={(e) => form.setData('period_start', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Period End</Label>
                                    <Input
                                        type="date"
                                        value={form.data.period_end}
                                        onChange={(e) => form.setData('period_end', e.target.value)}
                                        required
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Report Title</Label>
                                    <Input
                                        value={form.data.title}
                                        onChange={(e) => form.setData('title', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Program (for Weekly Reports)</Label>
                                    <select
                                        value={form.data.program_id}
                                        onChange={(e) => form.setData('program_id', e.target.value)}
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    >
                                        <option value="">All Programs</option>
                                        {programs.map((pr) => (
                                            <option key={pr.id} value={pr.id}>
                                                {pr.code} — {pr.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div>
                                <Label>Executive Summary</Label>
                                <Textarea
                                    value={form.data.summary}
                                    onChange={(e) => form.setData('summary', e.target.value)}
                                    required
                                />
                            </div>
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Key Achievements</Label>
                                    <Textarea
                                        value={form.data.achievements}
                                        onChange={(e) => form.setData('achievements', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label>Challenges & Follow-Up</Label>
                                    <Textarea
                                        value={form.data.challenges}
                                        onChange={(e) => form.setData('challenges', e.target.value)}
                                    />
                                </div>
                            </div>
                            <Button type="submit" disabled={form.processing}>
                                Submit Report
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="space-y-4">
                {reports.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-[#526058]">
                            No progress reports submitted yet.
                        </CardContent>
                    </Card>
                ) : (
                    reports.map((r) => (
                        <Card key={r.id}>
                            <CardContent className="space-y-2.5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <Badge variant="sage">
                                            {r.report_type === 'weekly_program'
                                                ? 'Weekly Program'
                                                : 'Monthly Project'}
                                        </Badge>
                                        <Badge
                                            variant={
                                                r.status === 'approved'
                                                    ? 'success'
                                                    : r.status === 'revision_required'
                                                      ? 'danger'
                                                      : 'info'
                                            }
                                        >
                                            {r.status}
                                        </Badge>
                                    </div>
                                    <span className="text-xs text-[#526058]">
                                        {r.period_start} → {r.period_end} • by {r.author_name}
                                    </span>
                                </div>
                                <h3 className="text-base font-semibold text-gray-900">{r.title}</h3>
                                <p className="text-sm text-gray-700">{r.structured_data?.summary}</p>
                                {r.can_approve && (
                                    <div className="flex items-center gap-2 pt-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            onClick={() => review(r.id, 'approved')}
                                        >
                                            <Check className="h-3.5 w-3.5" />
                                            Approve Report
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => review(r.id, 'revision_required')}
                                        >
                                            <RotateCcw className="h-3.5 w-3.5" />
                                            Request Revision
                                        </Button>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>
        </AppLayout>
    );
}

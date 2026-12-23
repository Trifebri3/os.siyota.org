import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Download, FileCheck2, Printer } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';

interface FinalReportItem {
    id: number;
    project_code: string | null;
    project_name: string | null;
    version: number;
    title: string;
    status: string;
    generator_name: string | null;
    approver_name: string | null;
    compiled_snapshot: {
        compiled_at?: string;
        sections?: Record<string, unknown>;
    };
    can_approve: boolean;
}

export default function FinalReports({
    reports,
    projects,
    canGenerate,
}: {
    reports: FinalReportItem[];
    projects: Array<{ id: number; code: string; name: string }>;
    canGenerate: boolean;
}) {
    const form = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        title: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/final-reports/generate', {
            onSuccess: () => form.reset('title'),
        });
    };

    const approve = (id: number) => {
        router.post(`/final-reports/${id}/approve`);
    };

    return (
        <AppLayout
            title="Automatic Final Report Generator"
            subtitle="Compiles all 17 verified project sections (Overview, KPIs, Finance, SROI, Carbon, Geospatial, Lessons Learned) with PO approval gate."
        >
            <Head title="Final Reports" />

            {canGenerate && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Compile New 17-Section Final Report</CardTitle>
                        <CardDescription>
                            Pulls verified data automatically from approved reports, ledger, KPIs, Carbon, SROI, and sites.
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
                                <Label>Custom Report Title (Optional)</Label>
                                <Input
                                    value={form.data.title}
                                    onChange={(e) => form.setData('title', e.target.value)}
                                    placeholder="Leave blank for automatic versioned title"
                                />
                            </div>
                            <div className="flex items-end">
                                <Button type="submit" className="w-full" disabled={form.processing}>
                                    <FileCheck2 className="h-4 w-4" />
                                    Compile 17 Sections
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="space-y-4">
                {reports.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-[#526058]">
                            No final reports compiled yet.
                        </CardContent>
                    </Card>
                ) : (
                    reports.map((r) => (
                        <Card key={r.id}>
                            <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="font-mono text-xs text-[#526058]">
                                            {r.project_code} • v{r.version}
                                        </span>
                                        <Badge
                                            variant={r.status === 'approved' ? 'success' : 'warning'}
                                        >
                                            {r.status}
                                        </Badge>
                                    </div>
                                    <CardTitle className="mt-1">{r.title}</CardTitle>
                                    <CardDescription>
                                        Compiled by {r.generator_name}
                                        {r.approver_name ? ` • Approved by ${r.approver_name}` : ''}
                                    </CardDescription>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    {r.can_approve && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            onClick={() => approve(r.id)}
                                        >
                                            <CheckCircle2 className="h-3.5 w-3.5" />
                                            Approve Final Report
                                        </Button>
                                    )}
                                    {r.status === 'approved' && (
                                        <>
                                            <a
                                                href={`/final-reports/${r.id}/export-csv`}
                                                className="inline-flex h-8 items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 text-xs font-medium text-gray-800 hover:bg-gray-50"
                                            >
                                                <Download className="h-3.5 w-3.5" />
                                                Export CSV/Excel
                                            </a>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="secondary"
                                                onClick={() => window.print()}
                                            >
                                                <Printer className="h-3.5 w-3.5" />
                                                Print / Save PDF
                                            </Button>
                                        </>
                                    )}
                                </div>
                            </CardHeader>
                            <CardContent>
                                <p className="text-xs text-[#526058]">
                                    Verified sections included:{' '}
                                    <strong>
                                        {Object.keys(r.compiled_snapshot?.sections ?? {}).length} /
                                        17
                                    </strong>
                                </p>
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>
        </AppLayout>
    );
}

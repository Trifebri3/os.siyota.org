import * as React from 'react';
import { Head, Link } from '@inertiajs/react';
import {
    Award,
    ClipboardCheck,
    Compass,
    FileSpreadsheet,
    FolderKanban,
    Layers,
    ShieldAlert,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';

export default function ProjectAdvisorDashboard({
    stats,
    projects,
    latestEvaluation,
}: {
    stats: {
        supervised_projects: number;
        active_programs: number;
        active_instructions: number;
        awaiting_review: number;
        overdue_instructions: number;
        reports_to_review: number;
        open_risks: number;
    };
    projects: Array<{
        id: number;
        code: string;
        name: string;
        status_label: string;
        project_officer_name: string;
        programs_count: number;
        start_date: string | null;
        end_date: string | null;
    }>;
    latestEvaluation: {
        id: number;
        project_name: string | null;
        po_name: string | null;
        period_label: string;
        weighted_score: number;
    } | null;
}) {
    const cards = [
        { label: 'Proyek Diawasi', value: stats.supervised_projects, icon: FolderKanban },
        { label: 'Program Aktif', value: stats.active_programs, icon: Layers },
        { label: 'Instruksi Aktif', value: stats.active_instructions, icon: Compass },
        { label: 'Menunggu Review PA', value: stats.awaiting_review, icon: ClipboardCheck },
        { label: 'Laporan Perlu Tinjau', value: stats.reports_to_review, icon: FileSpreadsheet },
        { label: 'Risiko Terbuka', value: stats.open_risks, icon: ShieldAlert },
    ];

    return (
        <AppLayout
            title="Dashboard Project Advisor (PA)"
            subtitle="Pengawasan strategis proyek, arahan & tugas tambahan untuk Project Officer, serta evaluasi kinerja berkala."
            primaryAction={
                <Link href="/project-advisor/action-center">
                    <Button>
                        <Compass className="h-4 w-4" />
                        Buka Advisor Action Center
                    </Button>
                </Link>
            }
        >
            <Head title="Project Advisor Dashboard" />

            <div className="mb-6 grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-6">
                {cards.map((c) => {
                    const Icon = c.icon;
                    return (
                        <Card key={c.label}>
                            <CardContent className="p-4">
                                <div className="mb-2.5 flex h-9 w-9 items-center justify-center rounded-2xl bg-[#E9F5EE] text-[#144D29]">
                                    <Icon className="h-4 w-4" />
                                </div>
                                <p className="text-2xl font-bold text-gray-900">{c.value}</p>
                                <p className="text-xs text-[#526058] mt-0.5">{c.label}</p>
                            </CardContent>
                        </Card>
                    );
                })}
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader className="flex flex-row items-center justify-between">
                        <div>
                            <CardTitle className="text-base">Proyek dalam Pengawasan Strategis</CardTitle>
                            <CardDescription>
                                Pantau arah proyek dan Project Officer penanggung jawabnya.
                            </CardDescription>
                        </div>
                        <Link
                            href="/project-advisor/projects"
                            className="text-xs font-semibold text-[#144D29] hover:underline"
                        >
                            Lihat Detail →
                        </Link>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {projects.length === 0 ? (
                            <p className="text-sm text-[#526058]">Belum ada proyek yang tercatat.</p>
                        ) : (
                            projects.map((p) => (
                                <Link
                                    key={p.id}
                                    href={`/projects/${p.id}`}
                                    className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-[#F8FBF9] p-4 hover:border-[#144D29]/25 transition-colors"
                                >
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant="success">{p.code}</Badge>
                                            <span className="text-sm font-semibold text-gray-900">
                                                {p.name}
                                            </span>
                                        </div>
                                        <p className="mt-1 text-xs text-[#526058]">
                                            PO: <strong className="text-gray-800">{p.project_officer_name}</strong> •{' '}
                                            {p.programs_count} program
                                            {p.start_date ? ` • ${p.start_date} – ${p.end_date ?? 'Selesai'}` : ''}
                                        </p>
                                    </div>
                                    <Badge variant="sage">{p.status_label}</Badge>
                                </Link>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Award className="h-4 w-4 text-[#144D29]" />
                            Evaluasi PO Terakhir
                        </CardTitle>
                        <CardDescription>
                            Penilaian berkala kinerja Project Officer (6 aspek berbobot).
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {latestEvaluation ? (
                            <div className="rounded-2xl bg-[#F4F9F6] p-4 space-y-1.5">
                                <p className="text-xs font-semibold text-[#144D29]">
                                    {latestEvaluation.period_label}
                                </p>
                                <p className="text-3xl font-bold text-[#144D29]">
                                    {latestEvaluation.weighted_score}
                                    <span className="text-sm font-normal text-[#526058]"> / 100</span>
                                </p>
                                <p className="text-xs text-gray-700">
                                    PO: <strong>{latestEvaluation.po_name}</strong>
                                </p>
                                <p className="text-xs text-[#526058]">
                                    {latestEvaluation.project_name}
                                </p>
                            </div>
                        ) : (
                            <p className="text-xs text-[#526058]">
                                Belum ada evaluasi Project Officer yang dicatat.
                            </p>
                        )}
                        <Link href="/project-advisor/po-evaluations" className="block">
                            <Button variant="outline" className="w-full">
                                Kelola Evaluasi PO
                            </Button>
                        </Link>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

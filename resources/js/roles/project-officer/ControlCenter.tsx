import * as React from 'react';
import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    CheckCircle2,
    Clock,
    FileSpreadsheet,
    Layers,
    ShieldAlert,
    Wallet,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { formatDateTime } from '@/lib/utils';

const formatRupiah = (amount: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);

interface ProgramRow {
    id: number;
    code: string;
    name: string;
    project_code: string | null;
    leader_name: string;
    members_count: number;
    progress_percent: number;
    overdue_tasks_count: number;
    health: 'On Track' | 'At Risk' | 'Completed';
}

export default function ProjectOfficerControlCenter({
    metrics,
    programMatrix,
    pendingApprovals,
    reportsToReview,
    openRisks,
}: {
    metrics: {
        active_programs: number;
        pending_approvals: number;
        overdue_tasks: number;
        reports_to_review: number;
        open_risks: number;
    };
    programMatrix: ProgramRow[];
    pendingApprovals: Array<{
        id: number;
        request_number: string;
        title: string;
        requester_name: string | null;
        program_name: string | null;
        total_amount: number;
        status: string;
    }>;
    reportsToReview: Array<{
        id: number;
        title: string;
        report_type: string;
        author_name: string | null;
        program_name: string | null;
        created_at: string | null;
    }>;
    openRisks: Array<{
        id: number;
        title: string;
        category: string;
        urgency: string;
        status: string;
        program_name: string | null;
        pic_name: string;
    }>;
}) {
    const kpiCards = [
        { label: 'Program Aktif', value: metrics.active_programs, icon: Layers, tone: 'text-[#144D29] bg-[#E9F5EE]' },
        { label: 'Menunggu Persetujuan', value: metrics.pending_approvals, icon: Wallet, tone: 'text-amber-700 bg-amber-50' },
        { label: 'Tugas Terlambat', value: metrics.overdue_tasks, icon: Clock, tone: 'text-rose-700 bg-rose-50' },
        { label: 'Laporan Perlu Review', value: metrics.reports_to_review, icon: FileSpreadsheet, tone: 'text-blue-700 bg-blue-50' },
        { label: 'Risiko Terbuka', value: metrics.open_risks, icon: ShieldAlert, tone: 'text-rose-700 bg-rose-50' },
    ];

    const atRiskPrograms = programMatrix.filter((p) => p.health === 'At Risk');

    return (
        <AppLayout
            title="PO Control Center"
            subtitle="Pusat kendali eksekutif Project Officer: semua keputusan tertunda, program berisiko, persetujuan, dan tindak lanjut hari ini."
            primaryAction={
                <Link href="/project-officer/risks">
                    <Button variant="outline">
                        <ShieldAlert className="h-4 w-4" />
                        Kelola Risiko & Kendala
                    </Button>
                </Link>
            }
        >
            <Head title="PO Control Center" />

            {/* 5 Indikator Kendali Utama */}
            <div className="mb-6 grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-5">
                {kpiCards.map((c) => {
                    const Icon = c.icon;
                    return (
                        <Card key={c.label}>
                            <CardContent className="p-4">
                                <div className={`mb-2.5 flex h-9 w-9 items-center justify-center rounded-2xl ${c.tone}`}>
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
                {/* Kiri (2 kolom): Monitoring Perbandingan Seluruh Program */}
                <div className="lg:col-span-2 space-y-6">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle className="text-base">Monitoring Perbandingan Program</CardTitle>
                                <CardDescription>
                                    Pantau progres setiap Project Leader (PL) tanpa membuka program satu per satu.
                                </CardDescription>
                            </div>
                            <Link
                                href="/project-officer/programs"
                                className="text-xs font-semibold text-[#144D29] hover:underline"
                            >
                                Lihat Semua →
                            </Link>
                        </CardHeader>
                        <CardContent>
                            {programMatrix.length === 0 ? (
                                <p className="text-sm text-[#526058]">Belum ada program di bawah proyek Anda.</p>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead>
                                            <tr className="border-b border-gray-100 text-[#526058]">
                                                <th className="py-2.5 pr-3 font-semibold">Program</th>
                                                <th className="py-2.5 px-3 font-semibold">Project Leader</th>
                                                <th className="py-2.5 px-3 font-semibold">Progres</th>
                                                <th className="py-2.5 px-3 font-semibold">Terlambat</th>
                                                <th className="py-2.5 pl-3 font-semibold text-right">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-100">
                                            {programMatrix.map((p) => (
                                                <tr key={p.id} className="hover:bg-[#F8FBF9]">
                                                    <td className="py-3 pr-3">
                                                        <Link
                                                            href={`/programs/${p.id}`}
                                                            className="font-semibold text-gray-900 hover:text-[#144D29]"
                                                        >
                                                            {p.code} — {p.name}
                                                        </Link>
                                                        <p className="text-[11px] text-[#526058]">
                                                            {p.members_count} anggota
                                                        </p>
                                                    </td>
                                                    <td className="py-3 px-3 text-gray-700">
                                                        {p.leader_name}
                                                    </td>
                                                    <td className="py-3 px-3">
                                                        <div className="flex items-center gap-2">
                                                            <div className="h-2 w-20 overflow-hidden rounded-full bg-gray-100">
                                                                <div
                                                                    className="h-full rounded-full bg-[#144D29]"
                                                                    style={{
                                                                        width: `${Math.min(100, p.progress_percent)}%`,
                                                                    }}
                                                                />
                                                            </div>
                                                            <span className="font-semibold text-gray-800">
                                                                {p.progress_percent}%
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td className="py-3 px-3">
                                                        {p.overdue_tasks_count > 0 ? (
                                                            <span className="font-semibold text-rose-600">
                                                                {p.overdue_tasks_count} tugas
                                                            </span>
                                                        ) : (
                                                            <span className="text-emerald-700">0</span>
                                                        )}
                                                    </td>
                                                    <td className="py-3 pl-3 text-right">
                                                        <Badge
                                                            variant={
                                                                p.health === 'At Risk'
                                                                    ? 'danger'
                                                                    : 'success'
                                                            }
                                                        >
                                                            {p.health}
                                                        </Badge>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    {/* Pusat Persetujuan Cepat (Approval Center) */}
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle className="text-base">Pusat Persetujuan (Approval Center)</CardTitle>
                                <CardDescription>
                                    Pengajuan biaya & laporan program yang menunggu verifikasi PO.
                                </CardDescription>
                            </div>
                            <Link
                                href="/project-officer/finance"
                                className="text-xs font-semibold text-[#144D29] hover:underline"
                            >
                                Buka Keuangan →
                            </Link>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {pendingApprovals.length === 0 && reportsToReview.length === 0 ? (
                                <div className="flex items-center gap-2 rounded-2xl bg-[#F4F9F6] p-4 text-xs text-[#144D29]">
                                    <CheckCircle2 className="h-4 w-4 shrink-0" />
                                    Semua pengajuan biaya dan laporan program sudah ditindaklanjuti.
                                </div>
                            ) : (
                                <>
                                    {pendingApprovals.map((er) => (
                                        <div
                                            key={`er-${er.id}`}
                                            className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-[#F8FBF9] p-3.5 text-xs"
                                        >
                                            <div>
                                                <div className="flex items-center gap-2">
                                                    <Badge variant="warning">Pengajuan Biaya</Badge>
                                                    <span className="font-mono text-[11px] text-[#526058]">
                                                        {er.request_number}
                                                    </span>
                                                </div>
                                                <p className="mt-1 font-semibold text-gray-900">
                                                    {er.title} — {formatRupiah(er.total_amount)}
                                                </p>
                                                <p className="text-[#526058]">
                                                    Diajukan oleh {er.requester_name}
                                                    {er.program_name ? ` • ${er.program_name}` : ''}
                                                </p>
                                            </div>
                                            <Link
                                                href="/project-officer/finance"
                                                className="inline-flex items-center gap-1 rounded-full bg-[#144D29] px-3.5 py-1.5 font-semibold text-white hover:bg-[#0F3A1F]"
                                            >
                                                Verifikasi
                                                <ArrowRight className="h-3.5 w-3.5" />
                                            </Link>
                                        </div>
                                    ))}

                                    {reportsToReview.map((rep) => (
                                        <div
                                            key={`rep-${rep.id}`}
                                            className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-[#F8FBF9] p-3.5 text-xs"
                                        >
                                            <div>
                                                <Badge variant="sage">Laporan Program</Badge>
                                                <p className="mt-1 font-semibold text-gray-900">
                                                    {rep.title}
                                                </p>
                                                <p className="text-[#526058]">
                                                    Oleh {rep.author_name} •{' '}
                                                    {rep.created_at ? formatDateTime(rep.created_at) : ''}
                                                </p>
                                            </div>
                                            <Link
                                                href="/project-officer/reports"
                                                className="inline-flex items-center gap-1 rounded-full bg-[#E9F5EE] px-3.5 py-1.5 font-semibold text-[#144D29] hover:bg-[#144D29] hover:text-white transition-colors"
                                            >
                                                Review
                                                <ArrowRight className="h-3.5 w-3.5" />
                                            </Link>
                                        </div>
                                    ))}
                                </>
                            )}
                        </CardContent>
                    </Card>
                </div>

                {/* Kanan: Membutuhkan Perhatian (Needs Attention) */}
                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <AlertTriangle className="h-4 w-4 text-rose-600" />
                                Membutuhkan Perhatian
                            </CardTitle>
                            <CardDescription>
                                Program berisiko & isu prioritas tinggi yang perlu koordinasi PO.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3 text-xs">
                            {atRiskPrograms.map((p) => (
                                <div
                                    key={`risk-prog-${p.id}`}
                                    className="rounded-2xl border border-rose-100 bg-rose-50/50 p-3.5 space-y-1"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-semibold text-gray-900">{p.name}</span>
                                        <Badge variant="danger">At Risk</Badge>
                                    </div>
                                    <p className="text-[#526058]">
                                        PL: {p.leader_name} • Progres {p.progress_percent}%
                                        {p.overdue_tasks_count > 0
                                            ? ` • ${p.overdue_tasks_count} tugas terlambat`
                                            : ''}
                                    </p>
                                </div>
                            ))}

                            {openRisks.map((rk) => (
                                <div
                                    key={`rk-${rk.id}`}
                                    className="rounded-2xl border border-amber-100 bg-amber-50/50 p-3.5 space-y-1"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-semibold text-gray-900">{rk.title}</span>
                                        <Badge
                                            variant={
                                                rk.urgency === 'critical' || rk.urgency === 'high'
                                                    ? 'danger'
                                                    : 'warning'
                                            }
                                        >
                                            {rk.urgency}
                                        </Badge>
                                    </div>
                                    <p className="text-[#526058]">
                                        PIC: {rk.pic_name}
                                        {rk.program_name ? ` • ${rk.program_name}` : ''}
                                    </p>
                                </div>
                            ))}

                            {atRiskPrograms.length === 0 && openRisks.length === 0 && (
                                <p className="text-[#526058]">
                                    Tidak ada program berisiko atau kendala kritis saat ini.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}

import * as React from 'react';
import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    CheckCircle2,
    FileSpreadsheet,
    FolderKanban,
    Gavel,
    Scale,
    ShieldAlert,
    Users,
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

export default function BoardControlCenter({
    metrics,
    leadershipCounts,
    pendingBoardExpenses,
    strategicRisks,
    reportsToReview,
    activeMandates,
}: {
    metrics: {
        active_projects: number;
        total_programs: number;
        pending_decisions: number;
        strategic_risks: number;
        reports_to_review: number;
        approved_budget: number;
        actual_expenditure: number;
    };
    leadershipCounts: {
        advisors: number;
        project_officers: number;
        project_leaders: number;
        volunteers: number;
    };
    pendingBoardExpenses: Array<{
        id: number;
        request_number: string;
        title: string;
        project_code: string | null;
        requester_name: string | null;
        total_amount: number;
    }>;
    strategicRisks: Array<{
        id: number;
        title: string;
        urgency: string;
        status: string;
        project_code: string | null;
        pic_name: string;
    }>;
    reportsToReview: Array<{
        id: number;
        title: string;
        project_code: string | null;
        author_name: string | null;
        created_at: string | null;
    }>;
    activeMandates: Array<{
        id: number;
        mandate_number: string;
        title: string;
        recipient_name: string | null;
        project_code: string | null;
        deadline: string | null;
        status: string;
    }>;
}) {
    const budgetPct =
        metrics.approved_budget > 0
            ? Math.round((metrics.actual_expenditure / metrics.approved_budget) * 100)
            : 0;

    return (
        <AppLayout
            title="Executive Control Center"
            subtitle="Pusat kendali tata kelola Board: keputusan tertunda, risiko strategis, kesehatan organisasi, dan pelacakan mandat Board."
            primaryAction={
                <Link href="/board/decisions">
                    <Button>
                        <Gavel className="h-4 w-4" />
                        Decision Log & Mandat
                    </Button>
                </Link>
            }
        >
            <Head title="Executive Control Center" />

            {/* 4 Indikator Utama */}
            <div className="mb-6 grid grid-cols-2 gap-3.5 lg:grid-cols-4">
                {[
                    { label: 'Proyek Aktif', value: metrics.active_projects, icon: FolderKanban },
                    { label: 'Keputusan Tertunda', value: metrics.pending_decisions, icon: Scale },
                    { label: 'Risiko Strategis', value: metrics.strategic_risks, icon: ShieldAlert },
                    { label: 'Laporan Perlu Tinjau', value: metrics.reports_to_review, icon: FileSpreadsheet },
                ].map((c) => {
                    const Icon = c.icon;
                    return (
                        <Card key={c.label}>
                            <CardContent className="p-4 flex items-center gap-3">
                                <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#E9F5EE] text-[#144D29]">
                                    <Icon className="h-5 w-5" />
                                </div>
                                <div>
                                    <p className="text-2xl font-bold text-gray-900">{c.value}</p>
                                    <p className="text-xs text-[#526058]">{c.label}</p>
                                </div>
                            </CardContent>
                        </Card>
                    );
                })}
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {/* Kiri (2 kolom): Decision Required & Board Action Tracker */}
                <div className="lg:col-span-2 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Keputusan Menunggu Otorisasi Board (Decision Required)
                            </CardTitle>
                            <CardDescription>
                                Pengajuan anggaran di atas batas PO dan laporan bulanan proyek yang membutuhkan persetujuan Board.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {pendingBoardExpenses.length === 0 && reportsToReview.length === 0 ? (
                                <div className="flex items-center gap-2 rounded-2xl bg-[#F4F9F6] p-4 text-xs text-[#144D29]">
                                    <CheckCircle2 className="h-4 w-4 shrink-0" />
                                    Tidak ada pengajuan anggaran atau laporan proyek yang tertunda saat ini.
                                </div>
                            ) : (
                                <>
                                    {pendingBoardExpenses.map((e) => (
                                        <div
                                            key={`exp-${e.id}`}
                                            className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-100 bg-amber-50/40 p-3.5 text-xs"
                                        >
                                            <div>
                                                <div className="flex items-center gap-2">
                                                    <Badge variant="warning">Persetujuan Anggaran Board</Badge>
                                                    <span className="font-mono text-[11px] text-[#526058]">
                                                        {e.request_number}
                                                    </span>
                                                </div>
                                                <p className="mt-1 font-semibold text-gray-900">
                                                    {e.title} — {formatRupiah(e.total_amount)}
                                                </p>
                                                <p className="text-[#526058]">
                                                    Proyek {e.project_code} • Diajukan oleh {e.requester_name}
                                                </p>
                                            </div>
                                            <Link
                                                href="/board/finance"
                                                className="inline-flex items-center gap-1 rounded-full bg-[#144D29] px-3.5 py-1.5 font-semibold text-white"
                                            >
                                                Putuskan
                                                <ArrowRight className="h-3.5 w-3.5" />
                                            </Link>
                                        </div>
                                    ))}

                                    {reportsToReview.map((r) => (
                                        <div
                                            key={`rep-${r.id}`}
                                            className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-[#F8FBF9] p-3.5 text-xs"
                                        >
                                            <div>
                                                <Badge variant="sage">Tinjauan Bulanan Proyek</Badge>
                                                <p className="mt-1 font-semibold text-gray-900">{r.title}</p>
                                                <p className="text-[#526058]">
                                                    {r.project_code} • Oleh {r.author_name} •{' '}
                                                    {r.created_at ? formatDateTime(r.created_at) : ''}
                                                </p>
                                            </div>
                                            <Link
                                                href="/board/reports"
                                                className="inline-flex items-center gap-1 rounded-full bg-[#E9F5EE] px-3.5 py-1.5 font-semibold text-[#144D29]"
                                            >
                                                Tinjau
                                                <ArrowRight className="h-3.5 w-3.5" />
                                            </Link>
                                        </div>
                                    ))}
                                </>
                            )}
                        </CardContent>
                    </Card>

                    {/* Board Action Tracker (Mandat Resmi Aktif) */}
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle className="text-base">
                                    Board Action Tracker (Mandat Aktif)
                                </CardTitle>
                                <CardDescription>
                                    Pelacakan mandat resmi Board yang diberikan kepada Advisor atau Project Officer.
                                </CardDescription>
                            </div>
                            <Link
                                href="/board/decisions"
                                className="text-xs font-semibold text-[#144D29] hover:underline"
                            >
                                Kelola Mandat →
                            </Link>
                        </CardHeader>
                        <CardContent className="space-y-2.5">
                            {activeMandates.length === 0 ? (
                                <p className="text-xs text-[#526058]">
                                    Belum ada mandat resmi Board yang sedang berjalan.
                                </p>
                            ) : (
                                activeMandates.map((m) => (
                                    <div
                                        key={m.id}
                                        className="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-gray-100 bg-[#F8FBF9] p-3.5 text-xs"
                                    >
                                        <div>
                                            <div className="flex items-center gap-2">
                                                <Badge variant="success">{m.mandate_number}</Badge>
                                                <span className="font-semibold text-gray-900">
                                                    {m.title}
                                                </span>
                                            </div>
                                            <p className="mt-1 text-[#526058]">
                                                Penerima: <strong>{m.recipient_name}</strong>
                                                {m.project_code ? ` • Proyek ${m.project_code}` : ''}
                                                {m.deadline ? ` • Tenggat ${m.deadline}` : ''}
                                            </p>
                                        </div>
                                        <Badge variant="sage">{m.status}</Badge>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>

                {/* Kanan: Struktur Kepemimpinan, Kesehatan Anggaran & Risiko Strategis */}
                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Users className="h-4 w-4 text-[#144D29]" />
                                Struktur & Kinerja Organisasi
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-xs">
                            <div className="grid grid-cols-2 gap-2">
                                <div className="rounded-xl bg-[#F8FBF9] p-3">
                                    <p className="text-[#526058]">Project Advisor</p>
                                    <p className="text-lg font-bold text-[#144D29]">
                                        {leadershipCounts.advisors}
                                    </p>
                                </div>
                                <div className="rounded-xl bg-[#F8FBF9] p-3">
                                    <p className="text-[#526058]">Project Officer</p>
                                    <p className="text-lg font-bold text-[#144D29]">
                                        {leadershipCounts.project_officers}
                                    </p>
                                </div>
                                <div className="rounded-xl bg-[#F8FBF9] p-3">
                                    <p className="text-[#526058]">Project Leader</p>
                                    <p className="text-lg font-bold text-[#144D29]">
                                        {leadershipCounts.project_leaders}
                                    </p>
                                </div>
                                <div className="rounded-xl bg-[#F8FBF9] p-3">
                                    <p className="text-[#526058]">Volunteer</p>
                                    <p className="text-lg font-bold text-[#144D29]">
                                        {leadershipCounts.volunteers}
                                    </p>
                                </div>
                            </div>

                            <div className="rounded-2xl bg-[#F4F9F6] p-3.5 space-y-1.5">
                                <div className="flex justify-between">
                                    <span className="text-[#526058]">Realisasi Anggaran</span>
                                    <span className="font-bold text-[#144D29]">{budgetPct}%</span>
                                </div>
                                <p className="font-semibold text-gray-900">
                                    {formatRupiah(metrics.actual_expenditure)} /{' '}
                                    {formatRupiah(metrics.approved_budget)}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <AlertTriangle className="h-4 w-4 text-rose-600" />
                                Perhatian Strategis (Strategic Attention)
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2.5 text-xs">
                            {strategicRisks.length === 0 ? (
                                <p className="text-[#526058]">
                                    Tidak ada risiko strategis kritis saat ini.
                                </p>
                            ) : (
                                strategicRisks.map((rk) => (
                                    <div
                                        key={rk.id}
                                        className="rounded-2xl border border-rose-100 bg-rose-50/50 p-3 space-y-1"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-semibold text-gray-900">
                                                {rk.title}
                                            </span>
                                            <Badge variant="danger">{rk.urgency}</Badge>
                                        </div>
                                        <p className="text-[#526058]">
                                            {rk.project_code} • PIC: {rk.pic_name}
                                        </p>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}

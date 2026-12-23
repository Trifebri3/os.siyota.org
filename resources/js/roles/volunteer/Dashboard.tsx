import { Head, Link, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Calendar,
    CheckCircle2,
    CheckSquare,
    Clock,
    NotebookPen,
    QrCode,
    Sparkles,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { ProgressRing } from '@/components/shared/ProgressRing';
import { Badge } from '@/components/ui/Badge';
import { Card, CardContent } from '@/components/ui/Card';
import type { SharedPageProps } from '@/types';

export default function VolunteerDashboard({
    metrics,
    tasks,
}: {
    metrics: {
        open_tasks: number;
        attendance_count: number;
        logbooks_count: number;
        latest_kpi_score: number | null;
    };
    tasks: Array<{
        id: number;
        title: string;
        priority: string;
        status: string;
        deadline: string | null;
    }>;
}) {
    const { auth } = usePage<SharedPageProps>().props;
    const firstName = auth.user?.name?.split(' ')[0] ?? 'Relawan';
    const progressPercent = metrics.latest_kpi_score ?? (metrics.logbooks_count > 0 ? 75 : 50);

    return (
        <AppLayout
            title={`Halo, ${firstName}`}
            subtitle="Ringkasan aktivitas, tugas, dan kontribusi Anda hari ini."
            primaryAction={
                <Link
                    href="/volunteer/profile"
                    className="inline-flex h-10 items-center gap-2 rounded-full bg-[#144D29] px-5 text-sm font-medium text-white shadow-sm shadow-[#144D29]/20 hover:bg-[#0F3B1F]"
                >
                    <QrCode className="h-4 w-4" />
                    Tampilkan QR Saya
                </Link>
            }
        >
            <Head title="Beranda Relawan" />

            <Card className="mb-5">
                <CardContent className="flex items-center justify-between gap-4">
                    <div className="flex items-center gap-5">
                        <ProgressRing percent={progressPercent} />
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wider text-[#144D29]">
                                Progres Pribadi
                            </p>
                            <h2 className="mt-0.5 text-lg font-bold text-gray-900">
                                {metrics.latest_kpi_score !== null
                                    ? `Skor KPI ${metrics.latest_kpi_score} / 100`
                                    : `${metrics.logbooks_count} Logbook Tercatat`}
                            </h2>
                            <p className="mt-0.5 text-xs text-[#526058]">
                                Terus semangat! Setiap kontribusi terverifikasi membantu dampak sosial yang nyata.
                            </p>
                        </div>
                    </div>
                    <Link
                        href="/volunteer/kpi"
                        className="hidden sm:inline-flex items-center rounded-full bg-[#E9F5EE] px-4 py-2 text-xs font-semibold text-[#144D29] hover:bg-[#D6ECDF]"
                    >
                        Lihat KPI →
                    </Link>
                </CardContent>
            </Card>

            <div className="grid grid-cols-2 gap-3.5 lg:grid-cols-4 mb-6">
                <Card>
                    <CardContent className="flex items-center gap-3.5 p-4">
                        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#E9F5EE] text-[#144D29]">
                            <CheckSquare className="h-5 w-5" />
                        </div>
                        <div>
                            <p className="text-xs text-[#526058]">Tugas Aktif</p>
                            <p className="text-xl font-bold tabular-nums text-gray-900">
                                {metrics.open_tasks}
                            </p>
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center gap-3.5 p-4">
                        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                            <CheckCircle2 className="h-5 w-5" />
                        </div>
                        <div>
                            <p className="text-xs text-[#526058]">Kehadiran</p>
                            <p className="text-xl font-bold tabular-nums text-gray-900">
                                {metrics.attendance_count}
                            </p>
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center gap-3.5 p-4">
                        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-700">
                            <NotebookPen className="h-5 w-5" />
                        </div>
                        <div>
                            <p className="text-xs text-[#526058]">Logbook</p>
                            <p className="text-xl font-bold tabular-nums text-gray-900">
                                {metrics.logbooks_count}
                            </p>
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center gap-3.5 p-4">
                        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-teal-700">
                            <BarChart3 className="h-5 w-5" />
                        </div>
                        <div>
                            <p className="text-xs text-[#526058]">Skor KPI</p>
                            <p className="text-xl font-bold tabular-nums text-[#144D29]">
                                {metrics.latest_kpi_score !== null ? metrics.latest_kpi_score : '—'}
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div className="mb-6">
                <h3 className="mb-3 text-sm font-semibold text-gray-900">Aksi Cepat</h3>
                <div className="grid grid-cols-4 gap-3">
                    {[
                        { label: 'Tugas Saya', href: '/volunteer/tasks?filter=mine', icon: CheckSquare, bg: 'bg-[#E9F5EE] text-[#144D29]' },
                        { label: 'Logbook', href: '/volunteer/logbooks', icon: NotebookPen, bg: 'bg-amber-50 text-amber-700' },
                        { label: 'Kalender', href: '/volunteer/calendar', icon: Calendar, bg: 'bg-teal-50 text-teal-700' },
                        { label: 'Evaluasi', href: '/volunteer/evaluations', icon: Sparkles, bg: 'bg-emerald-50 text-emerald-700' },
                    ].map((qa) => {
                        const Icon = qa.icon;
                        return (
                            <Link
                                key={qa.href}
                                href={qa.href}
                                className="flex flex-col items-center gap-2 rounded-2xl bg-white p-3.5 shadow-[0_2px_10px_rgba(20,77,41,0.04)] border border-emerald-950/[0.05] hover:border-[#144D29]/40 transition-colors"
                            >
                                <div className={`flex h-11 w-11 items-center justify-center rounded-2xl ${qa.bg}`}>
                                    <Icon className="h-5 w-5" />
                                </div>
                                <span className="text-xs font-medium text-gray-800 text-center">
                                    {qa.label}
                                </span>
                            </Link>
                        );
                    })}
                </div>
            </div>

            <Card>
                <CardContent className="space-y-3">
                    <div className="flex items-center justify-between">
                        <h3 className="text-base font-semibold text-gray-900">Tugas Hari Ini</h3>
                        <Link
                            href="/volunteer/tasks?filter=mine"
                            className="text-xs font-semibold text-[#144D29] hover:underline"
                        >
                            Lihat Semua
                        </Link>
                    </div>
                    {tasks.length === 0 ? (
                        <p className="py-6 text-center text-sm text-[#526058]">
                            Semua tugas sudah beres! Belum ada tugas baru yang menunggu Anda.
                        </p>
                    ) : (
                        <div className="space-y-2.5">
                            {tasks.map((t) => (
                                <Link
                                    key={t.id}
                                    href="/volunteer/tasks?filter=mine"
                                    className="flex items-center justify-between rounded-xl border border-gray-100 bg-[#F5F8F6]/70 px-4 py-3 hover:border-[#144D29]/30 transition-colors"
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <span className="h-4 w-4 shrink-0 rounded-full border-2 border-[#144D29]" />
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium text-gray-900">
                                                {t.title}
                                            </p>
                                            <p className="flex items-center gap-1 text-[11px] text-[#526058]">
                                                <Clock className="h-3 w-3" />
                                                {t.status}
                                            </p>
                                        </div>
                                    </div>
                                    <Badge
                                        variant={
                                            t.priority === 'urgent' || t.priority === 'high'
                                                ? 'danger'
                                                : t.priority === 'low'
                                                  ? 'success'
                                                  : 'warning'
                                        }
                                    >
                                        {t.priority}
                                    </Badge>
                                </Link>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>
        </AppLayout>
    );
}

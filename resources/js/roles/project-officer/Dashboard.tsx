import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, FolderKanban, Leaf, Receipt } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';

export default function ProjectOfficerDashboard({
    metrics,
    projects,
}: {
    metrics: {
        my_projects_count: number;
        programs_count: number;
        pending_po_expenses: number;
        pending_weekly_reports: number;
        overdue_tasks: number;
        projects_missing_carbon: string[];
    };
    projects: Array<{
        id: number;
        code: string;
        name: string;
        status: string;
        publication_status: string;
        programs_count: number;
    }>;
}) {
    return (
        <AppLayout
            title="Beranda Operasional Project Officer"
            subtitle="Koordinasi proyek, program, persetujuan operasional, akuntansi karbon wajib, dan laporan akhir."
            primaryAction={
                <Link
                    href="/project-officer/projects"
                    className="inline-flex h-10 items-center gap-2 rounded-full bg-[#144D29] px-5 text-sm font-medium text-white shadow-sm shadow-[#144D29]/20 hover:bg-[#0F3B1F]"
                >
                    <FolderKanban className="h-4 w-4" />
                    Kelola Proyek
                </Link>
            }
        >
            <Head title="Beranda Project Officer" />

            {metrics.projects_missing_carbon.length > 0 && (
                <div className="mb-5 flex items-center gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-900">
                    <AlertTriangle className="h-4 w-4 shrink-0 text-amber-700" />
                    <span>
                        Peringatan Akuntansi Karbon Wajib: proyek aktif berikut belum memiliki catatan karbon:{' '}
                        <strong>{metrics.projects_missing_carbon.join(', ')}</strong>.{' '}
                        <Link href="/project-officer/carbon" className="underline font-semibold">
                            Catat sekarang
                        </Link>
                    </span>
                </div>
            )}

            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4 mb-6">
                <Card>
                    <CardContent>
                        <p className="text-xs text-[#526058]">Proyek / Program Dikelola</p>
                        <p className="mt-1 text-2xl font-bold tabular-nums">
                            {metrics.my_projects_count} / {metrics.programs_count}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Pengajuan Biaya (PO)</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">
                                {metrics.pending_po_expenses}
                            </p>
                        </div>
                        <Receipt className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent>
                        <p className="text-xs text-[#526058]">Laporan Mingguan</p>
                        <p className="mt-1 text-2xl font-bold tabular-nums">
                            {metrics.pending_weekly_reports}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Tugas Terlambat</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums text-red-700">
                                {metrics.overdue_tasks}
                            </p>
                        </div>
                        <Leaf className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Proyek Anda ({projects.length})</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2.5">
                    {projects.map((p) => (
                        <Link
                            key={p.id}
                            href={`/projects/${p.id}`}
                            className="flex items-center justify-between rounded-xl border border-gray-200 p-3.5 hover:border-[#144D29]/50"
                        >
                            <div>
                                <span className="font-mono text-xs text-[#526058]">{p.code}</span>
                                <p className="font-medium text-gray-900">{p.name}</p>
                            </div>
                            <Badge variant="sage">{p.programs_count} program</Badge>
                        </Link>
                    ))}
                </CardContent>
            </Card>
        </AppLayout>
    );
}

import { Head, Link } from '@inertiajs/react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';

export default function PartnerDashboard({
    projects,
    approvedReports,
}: {
    projects: Array<{
        id: number;
        code: string;
        name: string;
        status: string;
        programs_count: number;
        target_beneficiaries: number;
    }>;
    approvedReports: Array<{
        id: number;
        title: string;
        report_type: string;
        period: string;
    }>;
}) {
    return (
        <AppLayout
            title="Ruang Transparansi Mitra (Partner)"
            subtitle="Akses baca-saja khusus untuk proyek, dokumen bersama, dan laporan yang disetujui bagi akun mitra Anda."
        >
            <Head title="Beranda Mitra" />

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Proyek yang Diberikan Akses ({projects.length})</CardTitle>
                        <CardDescription>Proyek yang dibagikan secara resmi kepada akun mitra Anda.</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2.5">
                        {projects.length === 0 ? (
                            <p className="py-6 text-center text-sm text-[#526058]">
                                Belum ada proyek yang dibagikan kepada akun mitra Anda.
                            </p>
                        ) : (
                            projects.map((p) => (
                                <Link
                                    key={p.id}
                                    href={`/projects/${p.id}`}
                                    className="flex items-center justify-between rounded-xl border border-gray-200 p-3.5 hover:border-[#144D29]/50"
                                >
                                    <div>
                                        <span className="font-mono text-xs text-[#526058]">{p.code}</span>
                                        <p className="font-medium text-gray-900">{p.name}</p>
                                    </div>
                                    <Badge variant="sage">{p.status}</Badge>
                                </Link>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Laporan Terverifikasi ({approvedReports.length})</CardTitle>
                        <CardDescription>Laporan progres yang telah disetujui untuk ditinjau mitra.</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2.5">
                        {approvedReports.length === 0 ? (
                            <p className="py-6 text-center text-sm text-[#526058]">
                                Belum ada laporan terverifikasi untuk proyek Anda.
                            </p>
                        ) : (
                            approvedReports.map((r) => (
                                <div key={r.id} className="rounded-xl border border-gray-200 p-3.5">
                                    <p className="font-medium text-gray-900">{r.title}</p>
                                    <p className="text-xs text-[#526058]">{r.period}</p>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

import { Head, Link } from '@inertiajs/react';
import { Leaf, ShieldCheck, TrendingUp, Wallet } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';

export default function BoardDashboard({
    strategic,
    projects,
}: {
    strategic: {
        active_projects: number;
        pending_board_expenses: number;
        pending_monthly_reviews: number;
        approved_budget: number;
        actual_expenditure: number;
        utilization_percent: number;
        carbon_gross_tonnes: number;
        carbon_avoided_tonnes: number;
        verified_sroi_count: number;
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
            title="Beranda Dewan Pengawas (Board)"
            subtitle="Pengawasan strategis: kesehatan proyek, persetujuan pengeluaran tingkat atas, jejak karbon, dan dampak terverifikasi."
            primaryAction={
                <Link
                    href="/board/finance"
                    className="inline-flex h-10 items-center gap-2 rounded-full bg-[#144D29] px-5 text-sm font-medium text-white shadow-sm shadow-[#144D29]/20 hover:bg-[#0F3B1F]"
                >
                    <ShieldCheck className="h-4 w-4" />
                    Antrean Persetujuan ({strategic.pending_board_expenses})
                </Link>
            }
        >
            <Head title="Beranda Board" />

            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4 mb-6">
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Serapan Anggaran</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">
                                {strategic.utilization_percent}%
                            </p>
                        </div>
                        <Wallet className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Menunggu Persetujuan</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">
                                {strategic.pending_board_expenses + strategic.pending_monthly_reviews}
                            </p>
                        </div>
                        <ShieldCheck className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Karbon Bruto (Terhindar)</p>
                            <p className="mt-1 text-lg font-bold tabular-nums">
                                {strategic.carbon_gross_tonnes}t ({strategic.carbon_avoided_tonnes}t)
                            </p>
                        </div>
                        <Leaf className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Model SROI Terverifikasi</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">
                                {strategic.verified_sroi_count}
                            </p>
                        </div>
                        <TrendingUp className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Portofolio Proyek Strategis</CardTitle>
                    <CardDescription>Ringkasan eksekutif seluruh proyek organisasi.</CardDescription>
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
                            <div className="flex items-center gap-2">
                                <Badge variant="sage">{p.programs_count} program</Badge>
                                <Badge variant={p.publication_status === 'published' ? 'success' : 'default'}>
                                    {p.publication_status === 'published' ? 'Publik' : 'Internal'}
                                </Badge>
                            </div>
                        </Link>
                    ))}
                </CardContent>
            </Card>
        </AppLayout>
    );
}

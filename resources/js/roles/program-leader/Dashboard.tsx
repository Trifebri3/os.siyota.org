import { Head, Link } from '@inertiajs/react';
import { CheckSquare, Layers, NotebookPen, QrCode } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';

export default function ProgramLeaderDashboard({
    metrics,
    programs,
}: {
    metrics: {
        assigned_programs: number;
        active_tasks: number;
        pending_logbooks: number;
        team_members_total: number;
    };
    programs: Array<{
        id: number;
        code: string;
        name: string;
        project_code: string | null;
        progress_percent: number;
        members_count: number;
        status: string;
    }>;
}) {
    return (
        <AppLayout
            title="Beranda Ketua Program"
            subtitle="Terbatas khusus pada program yang Anda pimpin, anggota tim, tugas, absensi QR, dan tinjauan logbook."
            primaryAction={
                <Link
                    href="/program-leader/attendance"
                    className="inline-flex h-10 items-center gap-2 rounded-full bg-[#144D29] px-5 text-sm font-medium text-white shadow-sm shadow-[#144D29]/20 hover:bg-[#0F3B1F]"
                >
                    <QrCode className="h-4 w-4" />
                    Buka Pemindai Absensi
                </Link>
            }
        >
            <Head title="Beranda Ketua Program" />

            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4 mb-6">
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Program Dipimpin</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">{metrics.assigned_programs}</p>
                        </div>
                        <Layers className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Tugas Aktif</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">{metrics.active_tasks}</p>
                        </div>
                        <CheckSquare className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Logbook Perlu Ditinjau</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">{metrics.pending_logbooks}</p>
                        </div>
                        <NotebookPen className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent>
                        <p className="text-xs text-[#526058]">Anggota Tim</p>
                        <p className="mt-1 text-2xl font-bold tabular-nums">{metrics.team_members_total}</p>
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Program yang Anda Pimpin</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    {programs.map((p) => (
                        <Link
                            key={p.id}
                            href={`/programs/${p.id}`}
                            className="flex items-center justify-between rounded-xl border border-gray-200 p-4 hover:border-[#144D29]/50"
                        >
                            <div>
                                <span className="font-mono text-xs text-[#526058]">
                                    {p.project_code} / {p.code}
                                </span>
                                <p className="font-semibold text-gray-900">{p.name}</p>
                            </div>
                            <div className="flex items-center gap-2">
                                <Badge variant="sage">{p.progress_percent}%</Badge>
                                <Badge variant="default">{p.members_count} anggota</Badge>
                            </div>
                        </Link>
                    ))}
                </CardContent>
            </Card>
        </AppLayout>
    );
}

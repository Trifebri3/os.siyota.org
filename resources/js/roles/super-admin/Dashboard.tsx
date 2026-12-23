import { Head, Link } from '@inertiajs/react';
import { Building2, ShieldCheck, UserPlus, Users } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { formatDateTime } from '@/lib/utils';

export default function SuperAdminDashboard({
    stats,
    recentLogs,
}: {
    stats: {
        active_members: number;
        pending_invitations: number;
        projects_count: number;
        programs_count: number;
        audit_events_7d: number;
        agreement_version: string;
    };
    recentLogs: Array<{
        id: number;
        action: string;
        description: string | null;
        actor: string;
        created_at: string | null;
    }>;
}) {
    return (
        <AppLayout
            title="Konsol Super Administrator"
            subtitle="Tata kelola sistem, pengaturan organisasi, undangan anggota, dan log audit secara terisolasi."
            primaryAction={
                <Link
                    href="/super-admin/invitations"
                    className="inline-flex h-10 items-center gap-2 rounded-full bg-[#144D29] px-5 text-sm font-medium text-white shadow-sm shadow-[#144D29]/20 hover:bg-[#0F3B1F]"
                >
                    <UserPlus className="h-4 w-4" />
                    Undang Anggota
                </Link>
            }
        >
            <Head title="Beranda Super Admin" />

            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4 mb-6">
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Anggota Aktif</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">{stats.active_members}</p>
                        </div>
                        <Users className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Undangan Menunggu</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">{stats.pending_invitations}</p>
                        </div>
                        <UserPlus className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Proyek / Program</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">
                                {stats.projects_count} / {stats.programs_count}
                            </p>
                        </div>
                        <Building2 className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-[#526058]">Aktivitas Audit (7h)</p>
                            <p className="mt-1 text-2xl font-bold tabular-nums">{stats.audit_events_7d}</p>
                        </div>
                        <ShieldCheck className="h-5 w-5 text-[#144D29]" />
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader className="flex flex-row items-center justify-between">
                    <div>
                        <CardTitle>Log Audit Sistem Terbaru</CardTitle>
                        <CardDescription>Versi Perjanjian Keanggotaan aktif: v{stats.agreement_version}</CardDescription>
                    </div>
                    <Link href="/super-admin/audit-logs" className="text-xs font-semibold text-[#144D29] hover:underline">
                        Lihat Semua Log →
                    </Link>
                </CardHeader>
                <CardContent className="divide-y divide-gray-100 p-0">
                    {recentLogs.map((log) => (
                        <div key={log.id} className="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm">
                            <div>
                                <Badge variant="sage">{log.action}</Badge>
                                <span className="ml-2 text-gray-800">{log.description}</span>
                            </div>
                            <span className="text-xs text-[#526058]">
                                {log.actor} • {formatDateTime(log.created_at)}
                            </span>
                        </div>
                    ))}
                </CardContent>
            </Card>
        </AppLayout>
    );
}

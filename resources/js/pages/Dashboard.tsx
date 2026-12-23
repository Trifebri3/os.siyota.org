import { Head, Link, usePage } from '@inertiajs/react';
import {
    Activity,
    CheckCircle2,
    FileCheck,
    QrCode,
    UserPlus,
    Users,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { hasPermission } from '@/lib/utils';
import type { SharedPageProps } from '@/types';

interface Props {
    stats: {
        active_members: number;
        projects_count: number;
        programs_count: number;
        documents_count: number;
        pending_invitations: number;
        recent_audit_events: number;
        active_agreement_version: string;
    };
    phaseStatus: {
        current_phase: string;
        completed_modules: string[];
        upcoming_phase: string;
    };
}

export default function Dashboard({ stats, phaseStatus }: Props) {
    const { auth } = usePage<SharedPageProps>().props;
    const canInvite = hasPermission(auth.user?.permissions, 'invitations.manage');

    return (
        <AppLayout
            title={`Welcome back, ${auth.user?.name?.split(' ')[0] ?? 'Member'}`}
            subtitle={`${auth.user?.role_label ?? 'Member'} Dashboard — Make the work visible, make the responsibility clear, and make the impact measurable.`}
            primaryAction={
                canInvite ? (
                    <Link
                        href="/admin/invitations"
                        className="inline-flex h-10 items-center gap-2 rounded-lg bg-[#144D29] px-4 text-sm font-medium text-white shadow-xs hover:bg-[#0F3B1F]"
                    >
                        <UserPlus className="h-4 w-4" />
                        Invite Member
                    </Link>
                ) : (
                    <Link
                        href="/profile"
                        className="inline-flex h-10 items-center gap-2 rounded-lg bg-[#144D29] px-4 text-sm font-medium text-white shadow-xs hover:bg-[#0F3B1F]"
                    >
                        <QrCode className="h-4 w-4" />
                        My Personal QR
                    </Link>
                )
            }
        >
            <Head title="Dashboard" />

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs font-medium text-[#526058]">Active Members</p>
                            <p className="mt-1 text-2xl font-semibold tabular-nums text-gray-900">
                                {stats.active_members}
                            </p>
                        </div>
                        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EDF4EF] text-[#144D29]">
                            <Users className="h-5 w-5" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs font-medium text-[#526058]">Pending Invitations</p>
                            <p className="mt-1 text-2xl font-semibold tabular-nums text-gray-900">
                                {stats.pending_invitations}
                            </p>
                        </div>
                        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EDF4EF] text-[#144D29]">
                            <UserPlus className="h-5 w-5" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs font-medium text-[#526058]">Agreement Version</p>
                            <p className="mt-1 text-2xl font-semibold tabular-nums text-gray-900">
                                v{stats.active_agreement_version}
                            </p>
                        </div>
                        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EDF4EF] text-[#144D29]">
                            <FileCheck className="h-5 w-5" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="flex items-center justify-between">
                        <div>
                            <p className="text-xs font-medium text-[#526058]">Audit Events (7d)</p>
                            <p className="mt-1 text-2xl font-semibold tabular-nums text-gray-900">
                                {stats.recent_audit_events}
                            </p>
                        </div>
                        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EDF4EF] text-[#144D29]">
                            <Activity className="h-5 w-5" />
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader className="flex flex-row items-center justify-between">
                        <div>
                            <CardTitle>Platform Foundation Status</CardTitle>
                            <CardDescription>
                                Active capabilities deployed in {phaseStatus.current_phase}
                            </CardDescription>
                        </div>
                        <Badge variant="sage">Operational</Badge>
                    </CardHeader>
                    <CardContent className="space-y-2.5">
                        {phaseStatus.completed_modules.map((mod) => (
                            <div
                                key={mod}
                                className="flex items-center gap-2.5 rounded-lg border border-gray-100 bg-[#F8F9F7] px-3.5 py-2.5 text-sm text-gray-800"
                            >
                                <CheckCircle2 className="h-4 w-4 shrink-0 text-[#144D29]" />
                                <span>{mod}</span>
                            </div>
                        ))}
                        <p className="pt-2 text-xs text-[#526058]">
                            Next scheduled milestone: <strong>{phaseStatus.upcoming_phase}</strong>
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Your Membership Card</CardTitle>
                        <CardDescription>Verified organization identity</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        <div className="flex items-center justify-between border-b border-gray-100 pb-2">
                            <span className="text-[#526058]">Member Code</span>
                            <span className="font-mono font-medium text-gray-900">
                                {auth.user?.member_code ?? '—'}
                            </span>
                        </div>
                        <div className="flex items-center justify-between border-b border-gray-100 pb-2">
                            <span className="text-[#526058]">Role</span>
                            <Badge variant="sage">{auth.user?.role_label}</Badge>
                        </div>
                        <div className="flex items-center justify-between border-b border-gray-100 pb-2">
                            <span className="text-[#526058]">Status</span>
                            <Badge variant="success">
                                {auth.user?.membership_status ?? 'active'}
                            </Badge>
                        </div>
                        <Link
                            href="/profile"
                            className="mt-2 flex w-full items-center justify-center gap-2 rounded-lg bg-[#EDF4EF] px-4 py-2.5 text-sm font-medium text-[#144D29] hover:bg-[#DCECE1]"
                        >
                            <QrCode className="h-4 w-4" />
                            View Personal QR & Agreement
                        </Link>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

import * as React from 'react';
import { Head, router } from '@inertiajs/react';
import { Check, Copy, KeyRound, Link2, RefreshCw, ShieldCheck, Users, X } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface ProjectRedeemItem {
    id: number;
    code: string;
    redeem_code: string | null;
    name: string;
    is_open_for_members: boolean;
}

interface JoinRequestRow {
    id: number;
    user_name: string | null;
    user_email: string | null;
    membership_type: string;
    project_code: string | null;
    project_name: string | null;
    program_name: string | null;
    redeem_code_used: string | null;
    note: string | null;
    status: string;
    reviewer_name: string | null;
    created_at: string | null;
}

interface VolunteerRow {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    membership_status: string | null;
    membership_type: string;
    created_at: string | null;
}

interface ManagedUserRow {
    id: number;
    name: string;
    email: string;
    yota_id: string | null;
    role: string;
    role_label: string;
    membership_status: string;
    membership_type: string;
}

interface RoleOption {
    value: string;
    label: string;
}

export default function SuperAdminYotaManagement({
    registrationLink,
    projects,
    joinRequests,
    volunteers,
    allUsers = [],
    roleOptions = [],
}: {
    registrationLink: string;
    projects: ProjectRedeemItem[];
    joinRequests: JoinRequestRow[];
    volunteers: VolunteerRow[];
    allUsers?: ManagedUserRow[];
    roleOptions?: RoleOption[];
}) {
    const [copied, setCopied] = React.useState(false);
    const [userSearch, setUserSearch] = React.useState('');
    const [userRoles, setUserRoles] = React.useState<Record<number, string>>(
        Object.fromEntries(allUsers.map((u) => [u.id, u.role || 'volunteer'])),
    );
    const [userStatuses, setUserStatuses] = React.useState<Record<number, string>>(
        Object.fromEntries(allUsers.map((u) => [u.id, u.membership_status || 'active'])),
    );
    const [codes, setCodes] = React.useState<Record<number, string>>(
        Object.fromEntries(projects.map((p) => [p.id, p.redeem_code ?? ''])),
    );

    const filteredUsers = allUsers.filter((u) => {
        const q = userSearch.trim().toLowerCase();
        if (!q) return true;
        return (
            u.name.toLowerCase().includes(q) ||
            u.email.toLowerCase().includes(q) ||
            u.role_label.toLowerCase().includes(q)
        );
    });

    const saveUserRole = (u: ManagedUserRow) => {
        router.patch(
            `/super-admin/yota-management/users/${u.id}/role`,
            {
                role_name: userRoles[u.id] ?? u.role,
                membership_status: userStatuses[u.id] ?? u.membership_status,
            },
            { preserveScroll: true },
        );
    };

    const copyLink = () => {
        void navigator.clipboard.writeText(registrationLink);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 2000);
    };

    const saveProjectRedeem = (
        project: ProjectRedeemItem,
        autoGenerate = false,
        openOverride?: boolean,
    ) => {
        router.patch(
            `/super-admin/yota-management/projects/${project.id}/redeem`,
            {
                redeem_code: codes[project.id] ?? '',
                is_open_for_members:
                    typeof openOverride === 'boolean'
                        ? openOverride
                        : project.is_open_for_members,
                auto_generate: autoGenerate,
            },
            { preserveScroll: true },
        );
    };

    return (
        <AppLayout
            title="Kelola Anggota YOTA, Tautan Daftar & Redeem Proyek"
            subtitle="Kendali penuh Super Admin atas tautan pendaftaran khusus Anggota YOTA, label keanggotaan volunteer, kode redeem proyek, dan ACC permintaan bergabung."
        >
            <Head title="Kelola Anggota YOTA & Redeem" />

            {/* Daftar Semua Akun & Ubah Role */}
            <Card className="mb-6">
                <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Users className="h-4 w-4 text-[#144D29]" />
                            Semua Akun &amp; Manajemen Role ({allUsers.length})
                        </CardTitle>
                        <CardDescription>
                            Lihat seluruh akun terdaftar dan ubah role atau status keanggotaannya secara langsung.
                        </CardDescription>
                    </div>
                    <Input
                        value={userSearch}
                        onChange={(e) => setUserSearch(e.target.value)}
                        placeholder="Cari nama, email, atau role..."
                        className="sm:w-64"
                    />
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-gray-100 bg-[#F5F8F6] text-xs uppercase text-[#526058]">
                                <tr>
                                    <th className="px-4 py-3">Akun</th>
                                    <th className="px-4 py-3">Role</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {filteredUsers.map((u) => (
                                    <tr key={u.id} className="hover:bg-gray-50/70">
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-gray-900">{u.name}</p>
                                            <p className="text-xs text-[#526058]">
                                                {u.email}
                                                {u.yota_id ? ` · ${u.yota_id}` : ''}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <select
                                                value={userRoles[u.id] ?? u.role}
                                                onChange={(e) =>
                                                    setUserRoles((prev) => ({
                                                        ...prev,
                                                        [u.id]: e.target.value,
                                                    }))
                                                }
                                                className="h-9 rounded-xl border border-gray-300 bg-white px-2.5 text-xs font-medium"
                                            >
                                                {roleOptions.map((r) => (
                                                    <option key={r.value} value={r.value}>
                                                        {r.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </td>
                                        <td className="px-4 py-3">
                                            <select
                                                value={userStatuses[u.id] ?? u.membership_status}
                                                onChange={(e) =>
                                                    setUserStatuses((prev) => ({
                                                        ...prev,
                                                        [u.id]: e.target.value,
                                                    }))
                                                }
                                                className="h-9 rounded-xl border border-gray-300 bg-white px-2.5 text-xs font-medium"
                                            >
                                                <option value="active">Aktif</option>
                                                <option value="pending_approval">Menunggu ACC</option>
                                                <option value="suspended">Ditangguhkan</option>
                                                <option value="inactive">Nonaktif</option>
                                            </select>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                type="button"
                                                size="sm"
                                                onClick={() => saveUserRole(u)}
                                            >
                                                Simpan Role
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            {/* Tautan Khusus Pendaftaran Anggota YOTA */}
            <Card className="mb-6 border-[#144D29]/20 bg-[#E9F5EE]/50">
                <CardHeader className="pb-2">
                    <CardTitle className="flex items-center gap-2 text-base text-[#144D29]">
                        <Link2 className="h-4 w-4" />
                        Tautan Khusus Pendaftaran Akun Anggota YOTA
                    </CardTitle>
                    <CardDescription>
                        Bagikan tautan ini khusus kepada Anggota YOTA. Pendaftar otomatis dilabeli <strong>Anggota YOTA</strong> (Non-anggota tetap wajib diundang melalui menu Undangan Anggota).
                    </CardDescription>
                </CardHeader>
                <CardContent className="flex flex-col gap-2.5 sm:flex-row">
                    <Input value={registrationLink} readOnly className="bg-white font-mono text-xs" />
                    <Button type="button" onClick={copyLink} className="shrink-0">
                        {copied ? <Check className="h-4 w-4" /> : <Copy className="h-4 w-4" />}
                        {copied ? 'Tautan Disalin!' : 'Salin Tautan Daftar'}
                    </Button>
                </CardContent>
            </Card>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                {/* ACC Permintaan Redeem / Gabung Proyek */}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <ShieldCheck className="h-4 w-4 text-[#144D29]" />
                            ACC Permintaan Redeem & Gabung Proyek ({joinRequests.filter((r) => r.status === 'pending').length} Menunggu)
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-xs">
                        {joinRequests.length === 0 ? (
                            <p className="text-[#526058]">
                                Belum ada permintaan redeem atau gabung proyek.
                            </p>
                        ) : (
                            joinRequests.map((req) => (
                                <div
                                    key={req.id}
                                    className="rounded-2xl border border-gray-100 bg-[#F8FBF9] p-3.5 space-y-2"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p className="font-bold text-gray-900">
                                                {req.user_name}{' '}
                                                <span className="font-normal text-[#526058]">
                                                    ({req.user_email})
                                                </span>
                                            </p>
                                            <p className="text-[#144D29] font-medium">
                                                Proyek: {req.project_code} — {req.project_name}
                                                {req.program_name ? ` (${req.program_name})` : ''}
                                            </p>
                                        </div>
                                        <Badge
                                            variant={
                                                req.status === 'approved'
                                                    ? 'success'
                                                    : req.status === 'rejected'
                                                      ? 'danger'
                                                      : 'warning'
                                            }
                                        >
                                            {req.status}
                                        </Badge>
                                    </div>
                                    {req.redeem_code_used && (
                                        <p className="font-mono text-[11px] text-[#526058]">
                                            Kode Redeem: <strong>{req.redeem_code_used}</strong>
                                        </p>
                                    )}
                                    <p className="text-[11px] text-[#526058]">
                                        {req.created_at ? formatDateTime(req.created_at) : ''}
                                    </p>
                                    {req.status === 'pending' && (
                                        <div className="flex items-center gap-2 pt-1">
                                            <Button
                                                size="sm"
                                                type="button"
                                                onClick={() =>
                                                    router.post(
                                                        `/super-admin/yota-management/requests/${req.id}/review`,
                                                        { decision: 'approved' },
                                                        { preserveScroll: true },
                                                    )
                                                }
                                            >
                                                <Check className="h-3.5 w-3.5" />
                                                ACC & Masukkan ke Proyek
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                type="button"
                                                onClick={() =>
                                                    router.post(
                                                        `/super-admin/yota-management/requests/${req.id}/review`,
                                                        { decision: 'rejected' },
                                                        { preserveScroll: true },
                                                    )
                                                }
                                            >
                                                <X className="h-3.5 w-3.5" />
                                                Tolak
                                            </Button>
                                        </div>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                {/* Kelola Kode Redeem Setiap Proyek */}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <KeyRound className="h-4 w-4 text-[#144D29]" />
                            Kode Redeem & Keterbukaan Proyek
                        </CardTitle>
                        <CardDescription>
                            Atur kode redeem agar Anggota YOTA dapat langsung bergabung ke proyek.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3 text-xs">
                        {projects.map((p) => (
                            <div
                                key={p.id}
                                className="rounded-2xl border border-gray-100 bg-[#F8FBF9] p-3.5 space-y-2.5"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <p className="font-bold text-gray-900">
                                        {p.code} — {p.name}
                                    </p>
                                    <Badge variant={p.is_open_for_members ? 'success' : 'warning'}>
                                        {p.is_open_for_members ? 'Terbuka' : 'Tertutup'}
                                    </Badge>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <Input
                                        value={codes[p.id] ?? ''}
                                        onChange={(e) =>
                                            setCodes((prev) => ({
                                                ...prev,
                                                [p.id]: e.target.value.toUpperCase(),
                                            }))
                                        }
                                        placeholder="Kode Redeem (mis. YOTA-WASH26)"
                                        className="h-9 flex-1 bg-white font-mono text-xs"
                                    />
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        type="button"
                                        onClick={() => saveProjectRedeem(p, true)}
                                        title="Generate kode otomatis"
                                    >
                                        <RefreshCw className="h-3.5 w-3.5" />
                                    </Button>
                                    <Button
                                        size="sm"
                                        type="button"
                                        onClick={() => saveProjectRedeem(p, false)}
                                    >
                                        Simpan
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>

            {/* Daftar Label Keanggotaan Volunteer (Anggota YOTA vs Non-Anggota) */}
            <Card className="mt-6">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Users className="h-4 w-4 text-[#144D29]" />
                        Label Keanggotaan Volunteer (Anggota YOTA vs Non-Anggota)
                    </CardTitle>
                    <CardDescription>
                        Tetapkan label Anggota YOTA (bisa redeem proyek) atau Non-Anggota (wajib lewat undangan), serta aktifkan pendaftar baru.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-2.5 text-xs">
                    {volunteers.map((v) => (
                        <div
                            key={v.id}
                            className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-[#F8FBF9] p-3.5"
                        >
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-bold text-gray-900">{v.name}</span>
                                    <Badge
                                        variant={
                                            v.membership_type === 'yota_member' ? 'success' : 'sage'
                                        }
                                    >
                                        {v.membership_type === 'yota_member'
                                            ? 'Anggota YOTA'
                                            : 'Non-Anggota'}
                                    </Badge>
                                    {v.membership_status === 'pending_approval' && (
                                        <Badge variant="warning">Menunggu ACC Akun</Badge>
                                    )}
                                </div>
                                <p className="text-[#526058]">
                                    {v.email} {v.phone ? `• ${v.phone}` : ''}
                                </p>
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                <Button
                                    size="sm"
                                    variant={
                                        v.membership_type === 'yota_member' ? 'primary' : 'outline'
                                    }
                                    type="button"
                                    onClick={() =>
                                        router.patch(
                                            `/super-admin/yota-management/users/${v.id}/membership-type`,
                                            {
                                                membership_type: 'yota_member',
                                                activate_if_pending: true,
                                            },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Set Anggota YOTA {v.membership_status === 'pending_approval' ? '& ACC' : ''}
                                </Button>
                                <Button
                                    size="sm"
                                    variant={
                                        v.membership_type === 'non_member' ? 'primary' : 'outline'
                                    }
                                    type="button"
                                    onClick={() =>
                                        router.patch(
                                            `/super-admin/yota-management/users/${v.id}/membership-type`,
                                            {
                                                membership_type: 'non_member',
                                                activate_if_pending: false,
                                            },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Set Non-Anggota
                                </Button>
                            </div>
                        </div>
                    ))}
                </CardContent>
            </Card>
        </AppLayout>
    );
}

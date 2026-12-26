import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Ban, Check, Copy, Mail, Send, ShieldAlert, UserCheck } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';
import type { Paginated } from '@/types';

interface InvitationItem {
    id: number;
    email: string;
    role_name: string;
    role_label: string;
    project_label?: string | null;
    status: 'pending' | 'accepted' | 'revoked' | 'expired';
    expires_at: string;
    accepted_at: string | null;
    invited_by: string | null;
    accept_url: string;
    can_revoke: boolean;
}

interface PendingMember {
    id: number;
    name: string;
    email: string;
    member_code: string | null;
    created_at: string | null;
}

interface RoleOption {
    value: string;
    label: string;
}

interface ProjectOption {
    id: number;
    code: string;
    name: string;
}

export default function InvitationsIndex({
    invitations,
    invitableRoles,
    isSuperAdmin = false,
    pendingMembers = [],
    projects = [],
}: {
    invitations: Paginated<InvitationItem>;
    invitableRoles: RoleOption[];
    isSuperAdmin?: boolean;
    pendingMembers?: PendingMember[];
    projects?: ProjectOption[];
}) {
    const [copiedId, setCopiedId] = React.useState<number | null>(null);
    const [selectedRoles, setSelectedRoles] = React.useState<Record<number, string>>({});
    const [selectedProjects, setSelectedProjects] = React.useState<Record<number, string>>({});

    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        role_name: invitableRoles[0]?.value ?? 'volunteer',
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        expires_in_days: 7,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/admin/invitations', {
            onSuccess: () => reset('email'),
        });
    };

    const handleResend = (id: number) => {
        router.post(`/admin/invitations/${id}/resend`);
    };

    const handleApprovePending = (member: PendingMember) => {
        const roleName = selectedRoles[member.id] ?? 'volunteer';
        const projectId = selectedProjects[member.id] ?? (projects[0]?.id ? String(projects[0].id) : '');

        router.post(`/admin/pending-members/${member.id}/approve`, {
            role_name: roleName,
            project_id: projectId ? Number(projectId) : null,
        });
    };

    const handleCopy = (inv: InvitationItem) => {
        navigator.clipboard?.writeText(inv.accept_url);
        setCopiedId(inv.id);
        setTimeout(() => setCopiedId(null), 2000);
    };

    const handleRevoke = (id: number) => {
        if (!window.confirm('Cabut undangan ini? Tautan undangan akan langsung dinonaktifkan.')) {
            return;
        }
        router.post(`/admin/invitations/${id}/revoke`);
    };

    const statusBadge = (status: InvitationItem['status']) => {
        switch (status) {
            case 'accepted':
                return <Badge variant="success">Diterima</Badge>;
            case 'pending':
                return <Badge variant="info">Menunggu</Badge>;
            case 'revoked':
                return <Badge variant="danger">Dicabut</Badge>;
            default:
                return <Badge variant="warning">Kedaluwarsa</Badge>;
        }
    };

    return (
        <AppLayout
            title="Undangan & Persetujuan Anggota"
            subtitle="Kelola undangan anggota serta aktifkan akun Google baru dengan menetapkan Role dan menghubungkannya ke Proyek."
        >
            <Head title="Undangan & Persetujuan Anggota" />

            {/* Panel Khusus Super Admin: Akun Google yang Sedang Diblokir Menunggu Role & Koneksi Proyek */}
            {isSuperAdmin && (
                <Card className="mb-6 border-2 border-amber-200/80">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-amber-900">
                            <ShieldAlert className="h-5 w-5 text-amber-600" />
                            Akun Google Menunggu Persetujuan & Koneksi Proyek ({pendingMembers.length})
                        </CardTitle>
                        <CardDescription>
                            Pengguna yang masuk dengan Google secara otomatis diblokir sampai Anda memilih Role dan menghubungkannya ke Proyek.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {pendingMembers.length === 0 ? (
                            <p className="py-4 text-center text-sm text-[#526058]">
                                Tidak ada akun Google yang sedang menunggu persetujuan saat ini.
                            </p>
                        ) : (
                            <div className="space-y-3">
                                {pendingMembers.map((m) => (
                                    <div
                                        key={m.id}
                                        className="flex flex-col gap-3 rounded-2xl border border-gray-200 bg-[#F5F8F6] p-4 lg:flex-row lg:items-center lg:justify-between"
                                    >
                                        <div>
                                            <p className="font-semibold text-gray-900">{m.name}</p>
                                            <p className="text-xs text-[#526058]">
                                                {m.email} • {m.member_code ?? '—'} • Mendaftar{' '}
                                                {formatDateTime(m.created_at)}
                                            </p>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2">
                                            <select
                                                value={selectedRoles[m.id] ?? 'volunteer'}
                                                onChange={(e) =>
                                                    setSelectedRoles((prev) => ({
                                                        ...prev,
                                                        [m.id]: e.target.value,
                                                    }))
                                                }
                                                className="h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs font-medium"
                                            >
                                                {invitableRoles.map((r) => (
                                                    <option key={r.value} value={r.value}>
                                                        {r.label}
                                                    </option>
                                                ))}
                                            </select>

                                            <select
                                                value={
                                                    selectedProjects[m.id] ??
                                                    (projects[0]?.id ? String(projects[0].id) : '')
                                                }
                                                onChange={(e) =>
                                                    setSelectedProjects((prev) => ({
                                                        ...prev,
                                                        [m.id]: e.target.value,
                                                    }))
                                                }
                                                className="h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs font-medium"
                                            >
                                                <option value="">Pilih Proyek...</option>
                                                {projects.map((p) => (
                                                    <option key={p.id} value={p.id}>
                                                        {p.code} — {p.name}
                                                    </option>
                                                ))}
                                            </select>

                                            <Button
                                                type="button"
                                                size="sm"
                                                onClick={() => handleApprovePending(m)}
                                            >
                                                <UserCheck className="h-3.5 w-3.5" />
                                                Aktifkan & Hubungkan
                                            </Button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card>
                    <CardHeader>
                        <CardTitle>Kirim Undangan Baru</CardTitle>
                        <CardDescription>
                            Anggota yang diundang langsung mendapat role saat masuk dengan akun Google tersebut.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div>
                                <Label htmlFor="email">Alamat Email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    placeholder="relawan@contoh.org"
                                    required
                                />
                                {errors.email && (
                                    <p className="mt-1 text-xs text-red-700">{errors.email}</p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="role_name">Role yang Ditetapkan</Label>
                                <select
                                    id="role_name"
                                    value={data.role_name}
                                    onChange={(e) => setData('role_name', e.target.value)}
                                    className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm text-gray-900"
                                >
                                    {invitableRoles.map((r) => (
                                        <option key={r.value} value={r.value}>
                                            {r.label}
                                        </option>
                                    ))}
                                </select>
                                {errors.role_name && (
                                    <p className="mt-1 text-xs text-red-700">{errors.role_name}</p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="project_id">Hubungkan ke Proyek (Opsional)</Label>
                                <select
                                    id="project_id"
                                    value={data.project_id}
                                    onChange={(e) => setData('project_id', e.target.value)}
                                    className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm text-gray-900"
                                >
                                    <option value="">— Tanpa proyek khusus —</option>
                                    {projects.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.code} — {p.name}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <Label htmlFor="expires_in_days">Masa Berlaku (Hari)</Label>
                                <Input
                                    id="expires_in_days"
                                    type="number"
                                    min={1}
                                    max={30}
                                    value={data.expires_in_days}
                                    onChange={(e) =>
                                        setData('expires_in_days', Number(e.target.value))
                                    }
                                />
                            </div>

                            <Button type="submit" className="w-full" disabled={processing}>
                                <Send className="h-4 w-4" />
                                {processing ? 'Mengirim...' : 'Kirim Undangan'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Riwayat Undangan ({invitations.total})</CardTitle>
                        <CardDescription>
                            Pantau undangan yang menunggu, diterima, kedaluwarsa, atau dicabut.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="p-0">
                        {invitations.data.length === 0 ? (
                            <div className="p-8 text-center text-sm text-[#526058]">
                                Belum ada undangan yang dikirim.
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-gray-100 bg-[#F5F8F6] text-xs uppercase text-[#526058]">
                                        <tr>
                                            <th className="px-4 py-3">Email</th>
                                            <th className="px-4 py-3">Role</th>
                                            <th className="px-4 py-3">Status</th>
                                            <th className="px-4 py-3">Kedaluwarsa</th>
                                            <th className="px-4 py-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-100">
                                        {invitations.data.map((inv) => (
                                            <tr key={inv.id} className="hover:bg-gray-50/70">
                                                <td className="px-4 py-3 font-medium text-gray-900">
                                                    {inv.email}
                                                </td>
                                                <td className="px-4 py-3 text-gray-700">
                                                    <div>{inv.role_label}</div>
                                                    {inv.project_label && (
                                                        <div className="text-[11px] text-[#526058] truncate max-w-[200px]">
                                                            {inv.project_label}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3">
                                                    {statusBadge(inv.status)}
                                                </td>
                                                <td className="px-4 py-3 text-xs text-[#526058]">
                                                    {formatDateTime(inv.expires_at)}
                                                </td>
                                                <td className="px-4 py-3 text-right">
                                                    <div className="inline-flex items-center gap-1.5">
                                                        {inv.can_revoke && (
                                                            <>
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() => handleResend(inv.id)}
                                                                >
                                                                    <Mail className="h-3.5 w-3.5" />
                                                                    Kirim Email
                                                                </Button>
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() => handleCopy(inv)}
                                                                >
                                                                    {copiedId === inv.id ? (
                                                                        <Check className="h-3.5 w-3.5 text-emerald-700" />
                                                                    ) : (
                                                                        <Copy className="h-3.5 w-3.5" />
                                                                    )}
                                                                    {copiedId === inv.id ? 'Tersalin' : 'Salin Link'}
                                                                </Button>
                                                                <Button
                                                                    type="button"
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    onClick={() => handleRevoke(inv.id)}
                                                                    className="text-red-700 hover:bg-red-50 hover:text-red-800"
                                                                >
                                                                    <Ban className="h-3.5 w-3.5" />
                                                                    Cabut
                                                                </Button>
                                                            </>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

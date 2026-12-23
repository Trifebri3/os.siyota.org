import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Plus, ShieldAlert } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface RiskItem {
    id: number;
    project_code: string | null;
    project_name: string | null;
    program_name: string | null;
    category: string;
    title: string;
    description: string;
    urgency: string;
    status: string;
    mitigation_plan: string | null;
    pic_name: string;
    reporter_name: string;
    created_at: string | null;
}

const CATEGORY_LABELS: Record<string, string> = {
    program_delay: 'Keterlambatan Program',
    volunteer_shortage: 'Kekurangan Volunteer',
    coordination: 'Masalah Koordinasi',
    technical: 'Kendala Teknis',
    budget: 'Keterbatasan Anggaran',
    safety: 'Risiko Keselamatan',
    procurement: 'Keterlambatan Pengadaan',
    target_mismatch: 'Ketidaksesuaian Target',
};

const STATUS_OPTIONS = [
    { value: 'open', label: 'Terbuka (Open)' },
    { value: 'under_assessment', label: 'Sedang Dikaji' },
    { value: 'mitigating', label: 'Dalam Mitigasi' },
    { value: 'escalated', label: 'Dieskalasi ke Board' },
    { value: 'resolved', label: 'Terselesaikan' },
    { value: 'closed', label: 'Ditutup (Closed)' },
];

export default function ProjectRisks({
    risks,
    projects,
    programs,
    users,
}: {
    risks: RiskItem[];
    projects: Array<{ id: number; code: string; name: string }>;
    programs: Array<{ id: number; project_id: number; code: string; name: string }>;
    users: Array<{ id: number; name: string }>;
}) {
    const [showCreate, setShowCreate] = React.useState(false);

    const form = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        program_id: '',
        category: 'program_delay',
        title: '',
        description: '',
        urgency: 'medium',
        mitigation_plan: '',
        pic_user_id: '',
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/project-officer/risks', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('title', 'description', 'mitigation_plan');
                setShowCreate(false);
            },
        });
    };

    const handleStatusChange = (riskId: number, status: string) => {
        router.patch(`/project-officer/risks/${riskId}/status`, { status }, { preserveScroll: true });
    };

    return (
        <AppLayout
            title="Manajemen Risiko & Kendala Proyek"
            subtitle="Identifikasi, klasifikasi, penetapan PIC mitigasi, dan pemantauan risiko yang menghambat proyek."
            primaryAction={
                <Button type="button" onClick={() => setShowCreate(!showCreate)}>
                    <Plus className="h-4 w-4" />
                    {showCreate ? 'Tutup' : 'Catat Risiko / Kendala'}
                </Button>
            }
        >
            <Head title="Risiko & Kendala Proyek" />

            {showCreate && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Catat Risiko atau Kendala Baru</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                                <div>
                                    <Label>Proyek</Label>
                                    <select
                                        value={form.data.project_id}
                                        onChange={(e) => form.setData('project_id', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        required
                                    >
                                        <option value="">Pilih proyek...</option>
                                        {projects.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.code} — {p.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Program (Opsional)</Label>
                                    <select
                                        value={form.data.program_id}
                                        onChange={(e) => form.setData('program_id', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="">Tingkat Proyek</option>
                                        {programs.map((pr) => (
                                            <option key={pr.id} value={pr.id}>
                                                {pr.code} — {pr.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Kategori Risiko</Label>
                                    <select
                                        value={form.data.category}
                                        onChange={(e) => form.setData('category', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        {Object.entries(CATEGORY_LABELS).map(([k, lbl]) => (
                                            <option key={k} value={k}>
                                                {lbl}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Tingkat Urgensi</Label>
                                    <select
                                        value={form.data.urgency}
                                        onChange={(e) => form.setData('urgency', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="low">Rendah</option>
                                        <option value="medium">Sedang</option>
                                        <option value="high">Tinggi</option>
                                        <option value="critical">Kritis</option>
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Judul Risiko / Kendala</Label>
                                    <Input
                                        value={form.data.title}
                                        onChange={(e) => form.setData('title', e.target.value)}
                                        placeholder="Contoh: Cuaca ekstrem menunda pemasangan pompa surya"
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>PIC Penyelesaian</Label>
                                    <select
                                        value={form.data.pic_user_id}
                                        onChange={(e) => form.setData('pic_user_id', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="">Belum ditentukan</option>
                                        {users.map((u) => (
                                            <option key={u.id} value={u.id}>
                                                {u.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div>
                                <Label>Deskripsi Kendala & Dampaknya</Label>
                                <Textarea
                                    rows={3}
                                    value={form.data.description}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                    required
                                />
                            </div>

                            <div>
                                <Label>Rencana Mitigasi / Tindak Lanjut</Label>
                                <Textarea
                                    rows={2}
                                    value={form.data.mitigation_plan}
                                    onChange={(e) => form.setData('mitigation_plan', e.target.value)}
                                    placeholder="Langkah penanganan yang akan dilakukan..."
                                />
                            </div>

                            <div className="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setShowCreate(false)}
                                >
                                    Batal
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    Simpan Risiko
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="space-y-3">
                {risks.length === 0 ? (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-[#526058]">
                            Belum ada risiko atau kendala proyek yang tercatat.
                        </CardContent>
                    </Card>
                ) : (
                    risks.map((rk) => (
                        <Card key={rk.id}>
                            <CardContent className="p-5 space-y-2.5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <ShieldAlert className="h-4 w-4 text-[#144D29]" />
                                        <Badge
                                            variant={
                                                rk.urgency === 'critical' || rk.urgency === 'high'
                                                    ? 'danger'
                                                    : rk.urgency === 'low'
                                                      ? 'success'
                                                      : 'warning'
                                            }
                                        >
                                            Urgensi: {rk.urgency}
                                        </Badge>
                                        <Badge variant="sage">
                                            {CATEGORY_LABELS[rk.category] ?? rk.category}
                                        </Badge>
                                        {rk.project_code && (
                                            <Badge variant="default">{rk.project_code}</Badge>
                                        )}
                                    </div>

                                    <select
                                        value={rk.status}
                                        onChange={(e) => handleStatusChange(rk.id, e.target.value)}
                                        className="h-8 rounded-full border border-gray-200 bg-[#F4F7F5] px-3 text-xs font-medium text-gray-700"
                                    >
                                        {STATUS_OPTIONS.map((opt) => (
                                            <option key={opt.value} value={opt.value}>
                                                {opt.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <h3 className="text-base font-semibold text-gray-900">{rk.title}</h3>
                                <p className="text-xs text-gray-700 leading-relaxed">
                                    {rk.description}
                                </p>
                                {rk.mitigation_plan && (
                                    <div className="rounded-xl bg-[#F4F9F6] p-3 text-xs text-[#144D29]">
                                        <strong>Rencana Mitigasi:</strong> {rk.mitigation_plan}
                                    </div>
                                )}
                                <p className="text-[11px] text-[#526058]">
                                    PIC: <strong>{rk.pic_name}</strong>
                                    {rk.program_name ? ` • Program: ${rk.program_name}` : ''} •
                                    Dilaporkan oleh {rk.reporter_name} •{' '}
                                    {rk.created_at ? formatDateTime(rk.created_at) : ''}
                                </p>
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>
        </AppLayout>
    );
}

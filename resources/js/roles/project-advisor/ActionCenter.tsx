import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Clock, Compass, Plus, Send } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface InstructionItem {
    id: number;
    project_code: string | null;
    project_name: string | null;
    advisor_name: string | null;
    po_name: string | null;
    type: string;
    recommendation_code: string | null;
    title: string;
    description: string;
    expected_output: string | null;
    priority: string;
    deadline: string | null;
    is_overdue: boolean;
    status: string;
    po_response: string | null;
    capacity_warning: boolean;
    advisor_feedback: string | null;
    created_at: string | null;
}

const TYPE_LABELS: Record<string, string> = {
    instruction: 'Arahan Strategis',
    additional_task: 'Tugas Tambahan PO',
    evaluation_action: 'Tindak Lanjut Evaluasi',
    closing_recommendation: 'Rekomendasi Penutupan / Keberlanjutan',
};

const REC_LABELS: Record<string, string> = {
    continue: 'Continue (Lanjutkan)',
    improve: 'Improve (Perbaikan)',
    restructure: 'Restructure (Penyesuaian Struktur)',
    escalate: 'Escalate (Eskalasi ke Board)',
    close: 'Close (Rekomendasi Tutup)',
};

const STATUS_LABELS: Record<string, string> = {
    open: 'Terbuka',
    in_progress: 'Sedang Dikerjakan',
    under_review: 'Menunggu Review PA',
    revision_required: 'Perlu Revisi',
    completed: 'Selesai',
};

export default function AdvisorActionCenter({
    metrics,
    instructions,
    projects,
    projectOfficers,
    canCreate,
    canRespond,
}: {
    metrics: { active: number; awaiting_review: number; completed: number; overdue: number };
    instructions: InstructionItem[];
    projects: Array<{ id: number; code: string; name: string; project_officer_id: number | null }>;
    projectOfficers: Array<{ id: number; name: string }>;
    canCreate: boolean;
    canRespond: boolean;
}) {
    const [showCreate, setShowCreate] = React.useState(false);
    const [respondingId, setRespondingId] = React.useState<number | null>(null);
    const [poText, setPoText] = React.useState('');
    const [poStatus, setPoStatus] = React.useState<'in_progress' | 'under_review'>('under_review');
    const [capacityWarn, setCapacityWarn] = React.useState(false);

    const form = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        project_officer_id: projectOfficers[0]?.id ? String(projectOfficers[0].id) : '',
        type: 'additional_task',
        recommendation_code: '',
        title: '',
        description: '',
        expected_output: '',
        priority: 'high',
        deadline: '',
    });

    const handleCreate = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/project-advisor/action-center', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('title', 'description', 'expected_output', 'recommendation_code');
                setShowCreate(false);
            },
        });
    };

    const handleAdvisorReview = (id: number, status: string) => {
        const advisor_feedback = window.prompt(
            status === 'completed'
                ? 'Catatan persetujuan (opsional):'
                : 'Catatan revisi / arahan untuk PO:',
        );
        if (status === 'revision_required' && !advisor_feedback) return;
        router.patch(
            `/project-advisor/action-center/${id}/review`,
            { status, advisor_feedback: advisor_feedback ?? '' },
            { preserveScroll: true },
        );
    };

    const handlePoRespond = (id: number) => {
        router.post(
            `/advisor-instructions/${id}/respond`,
            {
                status: poStatus,
                po_response: poText,
                capacity_warning: capacityWarn,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setRespondingId(null);
                    setPoText('');
                    setCapacityWarn(false);
                },
            },
        );
    };

    return (
        <AppLayout
            title="Advisor Action Center"
            subtitle="Pusat arahan strategis, penugasan tambahan untuk Project Officer, tindak lanjut evaluasi, dan rekomendasi penutupan proyek."
            primaryAction={
                canCreate ? (
                    <Button type="button" onClick={() => setShowCreate(!showCreate)}>
                        <Plus className="h-4 w-4" />
                        {showCreate ? 'Tutup' : 'Buat Arahan / Tugas Tambahan'}
                    </Button>
                ) : null
            }
        >
            <Head title="Advisor Action Center" />

            <div className="mb-6 grid grid-cols-2 gap-3.5 sm:grid-cols-4">
                {[
                    { label: 'Instruksi Aktif', value: metrics.active, icon: Compass },
                    { label: 'Menunggu Review PA', value: metrics.awaiting_review, icon: Clock },
                    { label: 'Selesai', value: metrics.completed, icon: CheckCircle2 },
                    { label: 'Terlambat', value: metrics.overdue, icon: AlertTriangle },
                ].map((m) => {
                    const Icon = m.icon;
                    return (
                        <Card key={m.label}>
                            <CardContent className="p-4 flex items-center gap-3">
                                <div className="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#E9F5EE] text-[#144D29]">
                                    <Icon className="h-5 w-5" />
                                </div>
                                <div>
                                    <p className="text-2xl font-bold text-gray-900">{m.value}</p>
                                    <p className="text-xs text-[#526058]">{m.label}</p>
                                </div>
                            </CardContent>
                        </Card>
                    );
                })}
            </div>

            {canCreate && showCreate && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Buat Arahan Strategis / Tugas Tambahan untuk PO</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleCreate} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                                <div>
                                    <Label>Jenis Aktivitas</Label>
                                    <select
                                        value={form.data.type}
                                        onChange={(e) => form.setData('type', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        {Object.entries(TYPE_LABELS).map(([k, lbl]) => (
                                            <option key={k} value={k}>
                                                {lbl}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Proyek Terkait</Label>
                                    <select
                                        value={form.data.project_id}
                                        onChange={(e) => form.setData('project_id', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        required
                                    >
                                        {projects.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.code} — {p.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Project Officer Penerima</Label>
                                    <select
                                        value={form.data.project_officer_id}
                                        onChange={(e) =>
                                            form.setData('project_officer_id', e.target.value)
                                        }
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        required
                                    >
                                        {projectOfficers.map((po) => (
                                            <option key={po.id} value={po.id}>
                                                {po.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Prioritas</Label>
                                    <select
                                        value={form.data.priority}
                                        onChange={(e) => form.setData('priority', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="low">Rendah</option>
                                        <option value="medium">Sedang</option>
                                        <option value="high">Tinggi</option>
                                        <option value="urgent">Mendesak</option>
                                    </select>
                                </div>
                            </div>

                            {form.data.type === 'closing_recommendation' && (
                                <div>
                                    <Label>Rekomendasi Keberlanjutan Proyek</Label>
                                    <select
                                        value={form.data.recommendation_code}
                                        onChange={(e) =>
                                            form.setData('recommendation_code', e.target.value)
                                        }
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="">Pilih rekomendasi...</option>
                                        {Object.entries(REC_LABELS).map(([k, lbl]) => (
                                            <option key={k} value={k}>
                                                {lbl}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Judul Arahan / Tugas Tambahan</Label>
                                    <Input
                                        value={form.data.title}
                                        onChange={(e) => form.setData('title', e.target.value)}
                                        placeholder="Contoh: Analisis Efektivitas Tim & Pemetaan Stakeholder"
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Tenggat Waktu (Deadline)</Label>
                                    <Input
                                        type="datetime-local"
                                        value={form.data.deadline}
                                        onChange={(e) => form.setData('deadline', e.target.value)}
                                    />
                                </div>
                            </div>

                            <div>
                                <Label>Deskripsi & Latar Belakang</Label>
                                <Textarea
                                    rows={3}
                                    value={form.data.description}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                    required
                                />
                            </div>

                            <div>
                                <Label>Output yang Diharapkan (Terukur)</Label>
                                <Input
                                    value={form.data.expected_output}
                                    onChange={(e) =>
                                        form.setData('expected_output', e.target.value)
                                    }
                                    placeholder="Contoh: Dokumen matriks pemetaan stakeholder & rencana tindak lanjut"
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
                                    <Send className="h-4 w-4" />
                                    Kirim ke Project Officer
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="space-y-3">
                {instructions.length === 0 ? (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-[#526058]">
                            Belum ada arahan atau tugas tambahan dari Project Advisor.
                        </CardContent>
                    </Card>
                ) : (
                    instructions.map((item) => (
                        <Card key={item.id}>
                            <CardContent className="p-5 space-y-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge variant="success">
                                            {TYPE_LABELS[item.type] ?? item.type}
                                        </Badge>
                                        {item.recommendation_code && (
                                            <Badge variant="warning">
                                                {REC_LABELS[item.recommendation_code] ??
                                                    item.recommendation_code}
                                            </Badge>
                                        )}
                                        <Badge variant="sage">
                                            {STATUS_LABELS[item.status] ?? item.status}
                                        </Badge>
                                        {item.capacity_warning && (
                                            <Badge variant="danger">
                                                Peringatan Kapasitas PO
                                            </Badge>
                                        )}
                                    </div>
                                    <span className="text-xs text-[#526058]">
                                        {item.deadline
                                            ? `Tenggat: ${formatDateTime(item.deadline)}`
                                            : 'Tanpa tenggat'}
                                    </span>
                                </div>

                                <h3 className="text-base font-semibold text-gray-900">
                                    {item.title}
                                </h3>
                                <p className="text-xs text-gray-700 leading-relaxed whitespace-pre-line">
                                    {item.description}
                                </p>
                                {item.expected_output && (
                                    <p className="text-xs text-[#144D29]">
                                        <strong>Output Diharapkan:</strong> {item.expected_output}
                                    </p>
                                )}

                                <p className="text-[11px] text-[#526058]">
                                    Proyek: <strong>{item.project_code}</strong> • PO:{' '}
                                    <strong>{item.po_name}</strong> • Advisor:{' '}
                                    <strong>{item.advisor_name}</strong>
                                </p>

                                {item.po_response && (
                                    <div className="rounded-xl bg-[#F4F9F6] p-3 text-xs text-gray-800">
                                        <strong className="text-[#144D29]">
                                            Tanggapan / Hasil dari PO:
                                        </strong>{' '}
                                        {item.po_response}
                                    </div>
                                )}

                                {item.advisor_feedback && (
                                    <div className="rounded-xl bg-amber-50 p-3 text-xs text-amber-900">
                                        <strong>Catatan Review Advisor:</strong>{' '}
                                        {item.advisor_feedback}
                                    </div>
                                )}

                                <div className="flex flex-wrap items-center gap-2 pt-1">
                                    {canCreate && item.status !== 'completed' && (
                                        <>
                                            <Button
                                                size="sm"
                                                type="button"
                                                onClick={() =>
                                                    handleAdvisorReview(item.id, 'completed')
                                                }
                                            >
                                                Setujui & Selesai
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                type="button"
                                                onClick={() =>
                                                    handleAdvisorReview(
                                                        item.id,
                                                        'revision_required',
                                                    )
                                                }
                                            >
                                                Minta Revisi
                                            </Button>
                                        </>
                                    )}

                                    {canRespond && item.status !== 'completed' && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            type="button"
                                            onClick={() =>
                                                setRespondingId(
                                                    respondingId === item.id ? null : item.id,
                                                )
                                            }
                                        >
                                            Berikan Tanggapan / Kirim Hasil PO
                                        </Button>
                                    )}
                                </div>

                                {canRespond && respondingId === item.id && (
                                    <div className="rounded-2xl border border-gray-200 bg-[#F8FBF9] p-4 space-y-3">
                                        <Textarea
                                            rows={3}
                                            value={poText}
                                            onChange={(e) => setPoText(e.target.value)}
                                            placeholder="Tuliskan progres, klarifikasi, atau ringkasan hasil pekerjaan Anda..."
                                        />
                                        <div className="flex flex-wrap items-center justify-between gap-3">
                                            <label className="flex items-center gap-2 text-xs text-rose-700 cursor-pointer">
                                                <input
                                                    type="checkbox"
                                                    checked={capacityWarn}
                                                    onChange={(e) =>
                                                        setCapacityWarn(e.target.checked)
                                                    }
                                                    className="h-4 w-4 accent-rose-600"
                                                />
                                                Tandai Peringatan Kapasitas (Beban kerja padat / butuh penyesuaian deadline)
                                            </label>
                                            <div className="flex items-center gap-2">
                                                <select
                                                    value={poStatus}
                                                    onChange={(e) =>
                                                        setPoStatus(
                                                            e.target.value as
                                                                | 'in_progress'
                                                                | 'under_review',
                                                        )
                                                    }
                                                    className="h-9 rounded-full border border-gray-200 bg-white px-3 text-xs"
                                                >
                                                    <option value="in_progress">
                                                        Sedang Dikerjakan
                                                    </option>
                                                    <option value="under_review">
                                                        Kirim untuk Review PA
                                                    </option>
                                                </select>
                                                <Button
                                                    size="sm"
                                                    type="button"
                                                    onClick={() => handlePoRespond(item.id)}
                                                >
                                                    Kirim
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>
        </AppLayout>
    );
}

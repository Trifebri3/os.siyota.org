import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Award, Plus } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

const ASPECTS = [
    { key: 'planning', label: 'Project Planning & Management', weight: 25 },
    { key: 'leadership', label: 'Leadership & Delegation', weight: 20 },
    { key: 'communication', label: 'Communication & Coordination', weight: 15 },
    { key: 'responsibility', label: 'Responsibility & Accountability', weight: 15 },
    { key: 'problem_solving', label: 'Problem Solving & Initiative', weight: 15 },
    { key: 'reporting', label: 'Reporting & Documentation', weight: 10 },
] as const;

interface EvaluationItem {
    id: number;
    project_code: string | null;
    project_name: string | null;
    advisor_name: string | null;
    po_name: string | null;
    period_label: string;
    scores: Record<string, number>;
    weighted_score: number;
    strengths: string | null;
    recommendations: string | null;
    po_response: string | null;
    po_responded_at: string | null;
    created_at: string | null;
}

export default function PoEvaluations({
    evaluations,
    projects,
    projectOfficers,
    canCreate,
    canRespond,
}: {
    evaluations: EvaluationItem[];
    projects: Array<{ id: number; code: string; name: string }>;
    projectOfficers: Array<{ id: number; name: string }>;
    canCreate: boolean;
    canRespond: boolean;
}) {
    const [showCreate, setShowCreate] = React.useState(false);

    const form = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        project_officer_id: projectOfficers[0]?.id ? String(projectOfficers[0].id) : '',
        period_label: 'Evaluasi Bulanan — ' + new Date().toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }),
        scores: {
            planning: 4,
            leadership: 4,
            communication: 4,
            responsibility: 4,
            problem_solving: 4,
            reporting: 4,
        } as Record<string, number>,
        strengths: '',
        recommendations: '',
    });

    const liveScore = React.useMemo(() => {
        let sum = 0;
        for (const asp of ASPECTS) {
            const val = Number(form.data.scores[asp.key] ?? 1);
            sum += ((val / 5) * 100 * asp.weight) / 100;
        }
        return sum.toFixed(1);
    }, [form.data.scores]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/project-advisor/po-evaluations', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('strengths', 'recommendations');
                setShowCreate(false);
            },
        });
    };

    const handlePoRespond = (id: number) => {
        const po_response = window.prompt('Tuliskan tanggapan atau rencana perbaikan Anda sebagai PO:');
        if (!po_response) return;
        router.post(`/po-evaluations/${id}/respond`, { po_response }, { preserveScroll: true });
    };

    return (
        <AppLayout
            title="Evaluasi Kinerja Project Officer (PO)"
            subtitle="Penilaian 6 aspek berbobot oleh Project Advisor. Hasil penilaian tidak dapat diubah oleh PO, namun PO dapat memberikan tanggapan & rencana perbaikan."
            primaryAction={
                canCreate ? (
                    <Button type="button" onClick={() => setShowCreate(!showCreate)}>
                        <Plus className="h-4 w-4" />
                        {showCreate ? 'Tutup' : 'Buat Evaluasi PO'}
                    </Button>
                ) : null
            }
        >
            <Head title="Evaluasi Project Officer" />

            {canCreate && showCreate && (
                <Card className="mb-6">
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Formulir Evaluasi Project Officer</CardTitle>
                        <Badge variant="success">Estimasi Skor: {liveScore} / 100</Badge>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <Label>Proyek</Label>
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
                                    <Label>Project Officer</Label>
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
                                    <Label>Periode Evaluasi</Label>
                                    <Input
                                        value={form.data.period_label}
                                        onChange={(e) => form.setData('period_label', e.target.value)}
                                        required
                                    />
                                </div>
                            </div>

                            <div className="space-y-2.5 rounded-2xl bg-[#F8FBF9] p-4 border border-gray-100">
                                {ASPECTS.map((asp) => (
                                    <div
                                        key={asp.key}
                                        className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white px-3.5 py-2.5 border border-gray-100"
                                    >
                                        <div>
                                            <p className="text-xs font-semibold text-gray-900">
                                                {asp.label}
                                            </p>
                                            <p className="text-[11px] text-[#526058]">
                                                Bobot {asp.weight}%
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-1.5">
                                            {[1, 2, 3, 4, 5].map((n) => (
                                                <button
                                                    key={n}
                                                    type="button"
                                                    onClick={() =>
                                                        form.setData('scores', {
                                                            ...form.data.scores,
                                                            [asp.key]: n,
                                                        })
                                                    }
                                                    className={`h-8 w-8 rounded-full text-xs font-bold cursor-pointer ${
                                                        form.data.scores[asp.key] === n
                                                            ? 'bg-[#144D29] text-white'
                                                            : 'bg-[#F4F7F5] text-gray-700 hover:bg-[#E9F5EE]'
                                                    }`}
                                                >
                                                    {n}
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Kekuatan & Apresiasi</Label>
                                    <Textarea
                                        rows={3}
                                        value={form.data.strengths}
                                        onChange={(e) => form.setData('strengths', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label>Catatan & Rekomendasi Perbaikan</Label>
                                    <Textarea
                                        rows={3}
                                        value={form.data.recommendations}
                                        onChange={(e) =>
                                            form.setData('recommendations', e.target.value)
                                        }
                                    />
                                </div>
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
                                    Simpan Evaluasi PO
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="space-y-3">
                {evaluations.length === 0 ? (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-[#526058]">
                            Belum ada riwayat evaluasi Project Officer.
                        </CardContent>
                    </Card>
                ) : (
                    evaluations.map((ev) => (
                        <Card key={ev.id}>
                            <CardContent className="p-5 space-y-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <Award className="h-4 w-4 text-[#144D29]" />
                                        <h3 className="text-base font-semibold text-gray-900">
                                            {ev.period_label}
                                        </h3>
                                        {ev.project_code && (
                                            <Badge variant="sage">{ev.project_code}</Badge>
                                        )}
                                    </div>
                                    <Badge variant="success">Skor: {ev.weighted_score} / 100</Badge>
                                </div>

                                <p className="text-xs text-[#526058]">
                                    PO: <strong className="text-gray-800">{ev.po_name}</strong> •
                                    Dinilai oleh{' '}
                                    <strong className="text-gray-800">{ev.advisor_name}</strong> •{' '}
                                    {ev.created_at ? formatDateTime(ev.created_at) : ''}
                                </p>

                                <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 text-xs">
                                    {ASPECTS.map((asp) => (
                                        <div
                                            key={asp.key}
                                            className="rounded-xl bg-[#F8FBF9] px-3 py-2 border border-gray-100"
                                        >
                                            <p className="text-[11px] text-[#526058]">{asp.label}</p>
                                            <p className="font-bold text-[#144D29]">
                                                {ev.scores?.[asp.key] ?? '—'} / 5 ({asp.weight}%)
                                            </p>
                                        </div>
                                    ))}
                                </div>

                                {ev.strengths && (
                                    <p className="text-xs text-gray-700">
                                        <strong className="text-[#144D29]">Apresiasi:</strong>{' '}
                                        {ev.strengths}
                                    </p>
                                )}
                                {ev.recommendations && (
                                    <p className="text-xs text-gray-700">
                                        <strong className="text-amber-800">Rekomendasi:</strong>{' '}
                                        {ev.recommendations}
                                    </p>
                                )}
                                {ev.po_response && (
                                    <div className="rounded-xl bg-[#F4F9F6] p-3 text-xs text-gray-800">
                                        <strong className="text-[#144D29]">
                                            Tanggapan & Rencana Perbaikan PO:
                                        </strong>{' '}
                                        {ev.po_response}
                                    </div>
                                )}

                                {canRespond && !ev.po_response && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        type="button"
                                        onClick={() => handlePoRespond(ev.id)}
                                    >
                                        Berikan Tanggapan / Rencana Perbaikan
                                    </Button>
                                )}
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>
        </AppLayout>
    );
}

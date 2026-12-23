import * as React from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Award, Plus } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

const ASPECTS = [
    { key: 'oversight_quality', label: 'Quality of Oversight', weight: 25 },
    { key: 'strategic_direction', label: 'Strategic Direction', weight: 20 },
    { key: 'evaluation_quality', label: 'Evaluation Quality', weight: 20 },
    { key: 'problem_resolution', label: 'Problem Resolution', weight: 15 },
    { key: 'communication', label: 'Communication', weight: 10 },
    { key: 'accountability', label: 'Accountability', weight: 10 },
] as const;

interface AdvisorEvalItem {
    id: number;
    advisor_name: string | null;
    evaluator_name: string | null;
    period_label: string;
    scores: Record<string, number>;
    weighted_score: number;
    strengths: string | null;
    recommendations: string | null;
    created_at: string | null;
}

export default function BoardAdvisorEvaluations({
    evaluations,
    advisors,
}: {
    evaluations: AdvisorEvalItem[];
    advisors: Array<{ id: number; name: string }>;
}) {
    const [showCreate, setShowCreate] = React.useState(false);

    const form = useForm({
        advisor_id: advisors[0]?.id ? String(advisors[0].id) : '',
        period_label:
            'Evaluasi Kuartal — ' +
            new Date().toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }),
        scores: {
            oversight_quality: 4,
            strategic_direction: 4,
            evaluation_quality: 4,
            problem_resolution: 4,
            communication: 4,
            accountability: 4,
        } as Record<string, number>,
        strengths: '',
        recommendations: '',
    });

    const liveScore = React.useMemo(() => {
        let sum = 0;
        for (const asp of ASPECTS) {
            sum += ((Number(form.data.scores[asp.key] ?? 1) / 5) * 100 * asp.weight) / 100;
        }
        return sum.toFixed(1);
    }, [form.data.scores]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/board/advisor-evaluations', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('strengths', 'recommendations');
                setShowCreate(false);
            },
        });
    };

    return (
        <AppLayout
            title="Evaluasi Project Advisor (PA)"
            subtitle="Penilaian akuntabilitas pengawasan Project Advisor oleh Board berdasarkan 6 aspek strategis berbobot."
            primaryAction={
                <Button type="button" onClick={() => setShowCreate(!showCreate)}>
                    <Plus className="h-4 w-4" />
                    {showCreate ? 'Tutup' : 'Evaluasi Advisor'}
                </Button>
            }
        >
            <Head title="Evaluasi Project Advisor" />

            {showCreate && (
                <Card className="mb-6">
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Formulir Evaluasi Project Advisor</CardTitle>
                        <Badge variant="success">Estimasi Skor: {liveScore} / 100</Badge>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Project Advisor</Label>
                                    <select
                                        value={form.data.advisor_id}
                                        onChange={(e) => form.setData('advisor_id', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        required
                                    >
                                        {advisors.map((a) => (
                                            <option key={a.id} value={a.id}>
                                                {a.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Periode Evaluasi</Label>
                                    <Input
                                        value={form.data.period_label}
                                        onChange={(e) =>
                                            form.setData('period_label', e.target.value)
                                        }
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
                                    <Label>Apresiasi & Kekuatan Pengawasan</Label>
                                    <Textarea
                                        rows={3}
                                        value={form.data.strengths}
                                        onChange={(e) => form.setData('strengths', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label>Rekomendasi Board</Label>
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
                                    Simpan Evaluasi Advisor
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
                            Belum ada evaluasi Project Advisor yang tercatat.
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
                                    </div>
                                    <Badge variant="success">Skor: {ev.weighted_score} / 100</Badge>
                                </div>
                                <p className="text-xs text-[#526058]">
                                    Project Advisor:{' '}
                                    <strong className="text-gray-800">{ev.advisor_name}</strong> •
                                    Dievaluasi oleh{' '}
                                    <strong className="text-gray-800">{ev.evaluator_name}</strong> •{' '}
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
                                        <strong className="text-[#144D29]">Kekuatan:</strong>{' '}
                                        {ev.strengths}
                                    </p>
                                )}
                                {ev.recommendations && (
                                    <p className="text-xs text-gray-700">
                                        <strong className="text-amber-800">Rekomendasi:</strong>{' '}
                                        {ev.recommendations}
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>
        </AppLayout>
    );
}

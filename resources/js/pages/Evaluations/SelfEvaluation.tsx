import * as React from 'react';
import { Head, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';

interface SelfEvalItem {
    id: number;
    period_label: string;
    program_name: string;
    scale_max: number;
    average_score: number;
    submitted_at: string | null;
}

export default function SelfEvaluation({
    evaluations,
    dimensions,
    questions,
    programs,
}: {
    evaluations: SelfEvalItem[];
    dimensions: Record<string, string>;
    questions: Record<string, string>;
    programs: Array<{ id: number; code: string; name: string }>;
}) {
    const initialScores: Record<string, number> = {};
    Object.keys(dimensions).forEach((k) => {
        initialScores[k] = 4;
    });

    const initialAnswers: Record<string, string> = {};
    Object.keys(questions).forEach((k) => {
        initialAnswers[k] = '';
    });

    const form = useForm({
        period_label: new Date().toISOString().slice(0, 7),
        program_id: '',
        scale_max: 5,
        dimension_scores: initialScores,
        answers: initialAnswers,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/evaluations/self');
    };

    return (
        <AppLayout
            title="Independent Self-Evaluation"
            subtitle="Reflect on your contributions and growth. Self-evaluations are kept distinct from objective leader KPI reviews."
        >
            <Head title="Self-Evaluation" />

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Submit Periodic Self-Assessment</CardTitle>
                        <CardDescription>
                            Rate each dimension from 1 to 5 and answer all 6 reflection prompts.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-5">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Period (e.g., 2026-12)</Label>
                                    <Input
                                        value={form.data.period_label}
                                        onChange={(e) => form.setData('period_label', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Program (Optional)</Label>
                                    <select
                                        value={form.data.program_id}
                                        onChange={(e) => form.setData('program_id', e.target.value)}
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    >
                                        <option value="">General</option>
                                        {programs.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.code} — {p.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                {Object.entries(dimensions).map(([key, label]) => (
                                    <div
                                        key={key}
                                        className="flex items-center justify-between rounded-lg border border-gray-200 px-3 py-2.5"
                                    >
                                        <span className="text-sm font-medium text-gray-800">
                                            {label}
                                        </span>
                                        <select
                                            value={form.data.dimension_scores[key]}
                                            onChange={(e) =>
                                                form.setData('dimension_scores', {
                                                    ...form.data.dimension_scores,
                                                    [key]: Number(e.target.value),
                                                })
                                            }
                                            className="h-8 rounded border border-gray-300 bg-white px-2 text-sm"
                                        >
                                            {[1, 2, 3, 4, 5].map((n) => (
                                                <option key={n} value={n}>
                                                    {n} / 5
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                ))}
                            </div>

                            <div className="space-y-3">
                                {Object.entries(questions).map(([key, qText]) => (
                                    <div key={key}>
                                        <Label>{qText}</Label>
                                        <Textarea
                                            value={form.data.answers[key]}
                                            onChange={(e) =>
                                                form.setData('answers', {
                                                    ...form.data.answers,
                                                    [key]: e.target.value,
                                                })
                                            }
                                            required
                                        />
                                    </div>
                                ))}
                            </div>

                            <Button type="submit" disabled={form.processing}>
                                Submit Self-Evaluation
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Past Self-Evaluations</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {evaluations.length === 0 ? (
                            <p className="text-sm text-[#526058]">
                                No self-evaluations submitted yet.
                            </p>
                        ) : (
                            evaluations.map((ev) => (
                                <div key={ev.id} className="rounded-lg border border-gray-200 p-3.5">
                                    <div className="flex items-center justify-between">
                                        <span className="font-semibold text-gray-900">
                                            {ev.period_label}
                                        </span>
                                        <Badge variant="sage">
                                            Avg {ev.average_score} / {ev.scale_max}
                                        </Badge>
                                    </div>
                                    <p className="mt-1 text-xs text-[#526058]">{ev.program_name}</p>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

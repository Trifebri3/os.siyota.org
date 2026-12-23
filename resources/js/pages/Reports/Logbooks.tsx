import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Check, RotateCcw, Send } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';

interface LogbookItem {
    id: number;
    log_date: string;
    activity: string;
    work_description: string;
    result: string | null;
    challenges: string | null;
    next_action: string | null;
    time_spent_minutes: number;
    status: string;
    author_name: string | null;
    program_name: string | null;
    latest_feedback: string | null;
    can_review: boolean;
}

export default function Logbooks({
    logbooks,
    canSubmit,
    programs,
    tasks,
}: {
    logbooks: LogbookItem[];
    canSubmit: boolean;
    programs: Array<{ id: number; code: string; name: string }>;
    tasks: Array<{ id: number; title: string }>;
}) {
    const form = useForm({
        log_date: new Date().toISOString().slice(0, 10),
        program_id: '',
        task_id: '',
        activity: '',
        work_description: '',
        result: '',
        challenges: '',
        next_action: '',
        time_spent_minutes: 60,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/logbooks', {
            onSuccess: () => form.reset('activity', 'work_description', 'result', 'challenges', 'next_action'),
        });
    };

    const review = (id: number, decision: 'approved' | 'revision_required') => {
        const feedback = window.prompt(
            decision === 'approved' ? 'Optional approval note:' : 'Enter revision feedback:',
        );
        if (decision === 'revision_required' && !feedback) return;
        router.post(`/logbooks/${id}/review`, { decision, feedback });
    };

    return (
        <AppLayout
            title="Daily Digital Logbook"
            subtitle="Record daily volunteer activities, outcomes, challenges, and time spent for leader review."
        >
            <Head title="Daily Logbook" />

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {canSubmit && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Submit Daily Log</CardTitle>
                            <CardDescription>Keep entries concise and evidence-oriented.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="space-y-3.5">
                                <div className="grid grid-cols-2 gap-3">
                                    <div>
                                        <Label>Date</Label>
                                        <Input
                                            type="date"
                                            value={form.data.log_date}
                                            onChange={(e) => form.setData('log_date', e.target.value)}
                                            required
                                        />
                                    </div>
                                    <div>
                                        <Label>Minutes Spent</Label>
                                        <Input
                                            type="number"
                                            min={5}
                                            max={1440}
                                            value={form.data.time_spent_minutes}
                                            onChange={(e) =>
                                                form.setData('time_spent_minutes', Number(e.target.value))
                                            }
                                            required
                                        />
                                    </div>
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
                                <div>
                                    <Label>Related Task (Optional)</Label>
                                    <select
                                        value={form.data.task_id}
                                        onChange={(e) => form.setData('task_id', e.target.value)}
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    >
                                        <option value="">None</option>
                                        {tasks.map((t) => (
                                            <option key={t.id} value={t.id}>
                                                {t.title}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Activity Title</Label>
                                    <Input
                                        value={form.data.activity}
                                        onChange={(e) => form.setData('activity', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Work Description</Label>
                                    <Textarea
                                        value={form.data.work_description}
                                        onChange={(e) =>
                                            form.setData('work_description', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Result / Output</Label>
                                    <Input
                                        value={form.data.result}
                                        onChange={(e) => form.setData('result', e.target.value)}
                                    />
                                </div>
                                <Button type="submit" className="w-full" disabled={form.processing}>
                                    <Send className="h-4 w-4" />
                                    Submit Logbook
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Card className={canSubmit ? 'lg:col-span-2' : 'lg:col-span-3'}>
                    <CardHeader>
                        <CardTitle>Logbook Entries ({logbooks.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {logbooks.length === 0 ? (
                            <p className="py-8 text-center text-sm text-[#526058]">
                                No daily logbooks recorded yet.
                            </p>
                        ) : (
                            logbooks.map((l) => (
                                <div key={l.id} className="rounded-lg border border-gray-200 p-4 space-y-2">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <span className="font-mono text-xs text-[#526058]">
                                                {l.log_date}
                                            </span>
                                            <Badge
                                                variant={
                                                    l.status === 'approved'
                                                        ? 'success'
                                                        : l.status === 'revision_required'
                                                          ? 'danger'
                                                          : 'info'
                                                }
                                            >
                                                {l.status}
                                            </Badge>
                                            <span className="text-xs text-[#526058]">
                                                {l.time_spent_minutes} min
                                            </span>
                                        </div>
                                        <span className="text-xs text-[#526058]">
                                            {l.author_name} {l.program_name ? `• ${l.program_name}` : ''}
                                        </span>
                                    </div>
                                    <h4 className="font-semibold text-gray-900">{l.activity}</h4>
                                    <p className="text-sm text-gray-700">{l.work_description}</p>
                                    {l.result && (
                                        <p className="text-xs text-[#144D29]">
                                            <strong>Result:</strong> {l.result}
                                        </p>
                                    )}
                                    {l.latest_feedback && (
                                        <p className="rounded bg-amber-50 p-2 text-xs text-amber-900">
                                            <strong>Reviewer Note:</strong> {l.latest_feedback}
                                        </p>
                                    )}
                                    {l.can_review && (
                                        <div className="flex items-center gap-2 pt-1">
                                            <Button
                                                type="button"
                                                size="sm"
                                                onClick={() => review(l.id, 'approved')}
                                            >
                                                <Check className="h-3.5 w-3.5" />
                                                Approve
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() => review(l.id, 'revision_required')}
                                            >
                                                <RotateCcw className="h-3.5 w-3.5" />
                                                Request Revision
                                            </Button>
                                        </div>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

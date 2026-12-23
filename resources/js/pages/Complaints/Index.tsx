import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Lock, Send } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface ComplaintItem {
    id: number;
    ticket_number: string;
    category_label: string;
    severity: string;
    subject: string;
    description: string;
    status: string;
    is_anonymous: boolean;
    submitter_label: string;
    resolution_notes: string | null;
    created_at: string | null;
    can_handle: boolean;
}

export default function ComplaintsIndex({
    complaints,
    categories,
}: {
    complaints: ComplaintItem[];
    categories: Array<{ value: string; label: string }>;
}) {
    const form = useForm({
        category: 'operational_issues',
        severity: 'medium',
        subject: '',
        description: '',
        is_anonymous: false,
        is_confidential: true,
    });

    const submitTicket = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/complaints', {
            onSuccess: () => form.reset('subject', 'description'),
        });
    };

    const resolveTicket = (id: number) => {
        const notes = window.prompt('Enter resolution notes:');
        if (!notes) return;
        router.patch(`/complaints/${id}/resolve`, {
            status: 'resolved',
            resolution_notes: notes,
        });
    };

    return (
        <AppLayout
            title="Complaints & Confidential Feedback"
            subtitle="Safe, ticket-based channel. Ethical & financial concerns are routed exclusively to Board & Super Admin."
        >
            <Head title="Complaints & Feedback" />

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Lock className="h-4 w-4 text-[#144D29]" />
                            Submit Confidential Ticket
                        </CardTitle>
                        <CardDescription>
                            Anonymous submissions strip your identity from the ticket record.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitTicket} className="space-y-4">
                            <div>
                                <Label>Category</Label>
                                <select
                                    value={form.data.category}
                                    onChange={(e) => form.setData('category', e.target.value)}
                                    className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                >
                                    {categories.map((c) => (
                                        <option key={c.value} value={c.value}>
                                            {c.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <Label>Severity</Label>
                                <select
                                    value={form.data.severity}
                                    onChange={(e) => form.setData('severity', e.target.value)}
                                    className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                >
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                            <div>
                                <Label>Subject</Label>
                                <Input
                                    value={form.data.subject}
                                    onChange={(e) => form.setData('subject', e.target.value)}
                                    required
                                />
                            </div>
                            <div>
                                <Label>Details</Label>
                                <Textarea
                                    value={form.data.description}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                    required
                                />
                            </div>
                            <label className="flex items-center gap-2 text-sm text-gray-800">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_anonymous}
                                    onChange={(e) => form.setData('is_anonymous', e.target.checked)}
                                />
                                Submit anonymously
                            </label>
                            <Button type="submit" className="w-full" disabled={form.processing}>
                                <Send className="h-4 w-4" />
                                Submit Ticket
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Authorized Tickets ({complaints.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {complaints.length === 0 ? (
                            <p className="py-8 text-center text-sm text-[#526058]">
                                No tickets visible in your scope.
                            </p>
                        ) : (
                            complaints.map((c) => (
                                <div
                                    key={c.id}
                                    className="rounded-lg border border-gray-200 p-4 space-y-2"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <span className="font-mono text-xs text-[#526058]">
                                                {c.ticket_number}
                                            </span>
                                            <Badge variant="sage">{c.category_label}</Badge>
                                            <Badge
                                                variant={
                                                    c.status === 'resolved' ? 'success' : 'warning'
                                                }
                                            >
                                                {c.status}
                                            </Badge>
                                        </div>
                                        <span className="text-xs text-[#526058]">
                                            {formatDateTime(c.created_at)} • {c.submitter_label}
                                        </span>
                                    </div>
                                    <h4 className="font-semibold text-gray-900">{c.subject}</h4>
                                    <p className="text-sm text-gray-700">{c.description}</p>
                                    {c.resolution_notes && (
                                        <p className="rounded bg-emerald-50 p-2 text-xs text-emerald-900">
                                            <strong>Resolution:</strong> {c.resolution_notes}
                                        </p>
                                    )}
                                    {c.can_handle && c.status !== 'resolved' && (
                                        <div className="pt-1">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="secondary"
                                                onClick={() => resolveTicket(c.id)}
                                            >
                                                Mark Resolved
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

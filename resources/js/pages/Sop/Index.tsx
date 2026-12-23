import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { BookOpen, CheckCircle2, Plus } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';

interface SopItem {
    id: number;
    sop_number: string;
    title: string;
    category_label: string;
    effective_date: string | null;
    requires_acknowledgment: boolean;
    latest_version: {
        id: number;
        version: string;
        content: string;
        acknowledgments_count: number;
        acknowledged_by_me: boolean;
    } | null;
}

export default function SopIndex({
    sops,
    categories,
    canManage,
}: {
    sops: SopItem[];
    categories: Array<{ value: string; label: string }>;
    canManage: boolean;
}) {
    const [showCreate, setShowCreate] = React.useState(false);

    const form = useForm({
        sop_number: '',
        title: '',
        category: 'safety_sop',
        version: '1.0',
        content: '',
        requires_acknowledgment: true,
    });

    const submitSop = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/sops', {
            onSuccess: () => {
                form.reset();
                setShowCreate(false);
            },
        });
    };

    const acknowledge = (versionId: number) => {
        router.post(`/sops/versions/${versionId}/acknowledge`, {}, { preserveScroll: true });
    };

    return (
        <AppLayout
            title="SOP Center"
            subtitle="Standard Operating Procedures with version control and mandatory reading acknowledgments."
            primaryAction={
                canManage ? (
                    <Button type="button" onClick={() => setShowCreate(!showCreate)}>
                        <Plus className="h-4 w-4" />
                        {showCreate ? 'Close' : 'Publish SOP'}
                    </Button>
                ) : null
            }
        >
            <Head title="SOP Center" />

            {canManage && showCreate && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Publish New SOP</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitSop} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                                <div>
                                    <Label>SOP Number</Label>
                                    <Input
                                        placeholder="SOP-SAFE-001"
                                        value={form.data.sop_number}
                                        onChange={(e) => form.setData('sop_number', e.target.value)}
                                        required
                                    />
                                </div>
                                <div className="sm:col-span-2">
                                    <Label>Title</Label>
                                    <Input
                                        value={form.data.title}
                                        onChange={(e) => form.setData('title', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Version</Label>
                                    <Input
                                        value={form.data.version}
                                        onChange={(e) => form.setData('version', e.target.value)}
                                        required
                                    />
                                </div>
                            </div>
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
                                <Label>SOP Content</Label>
                                <Textarea
                                    value={form.data.content}
                                    onChange={(e) => form.setData('content', e.target.value)}
                                    required
                                />
                            </div>
                            <Button type="submit" disabled={form.processing}>
                                Publish SOP
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="space-y-4">
                {sops.length === 0 ? (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-[#526058]">
                            <BookOpen className="mx-auto mb-2 h-8 w-8 text-[#6B8E78]" />
                            No SOPs published yet.
                        </CardContent>
                    </Card>
                ) : (
                    sops.map((sop) => (
                        <Card key={sop.id}>
                            <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="font-mono text-xs text-[#526058]">
                                            {sop.sop_number}
                                        </span>
                                        <Badge variant="sage">{sop.category_label}</Badge>
                                        {sop.latest_version && (
                                            <Badge variant="default">
                                                v{sop.latest_version.version}
                                            </Badge>
                                        )}
                                    </div>
                                    <CardTitle className="mt-1">{sop.title}</CardTitle>
                                    <CardDescription>
                                        Effective {sop.effective_date ?? '—'} •{' '}
                                        {sop.latest_version?.acknowledgments_count ?? 0}{' '}
                                        acknowledgments
                                    </CardDescription>
                                </div>
                                {sop.latest_version &&
                                    (sop.latest_version.acknowledged_by_me ? (
                                        <Badge variant="success">
                                            <CheckCircle2 className="mr-1 h-3.5 w-3.5" />
                                            Acknowledged
                                        </Badge>
                                    ) : (
                                        <Button
                                            type="button"
                                            size="sm"
                                            onClick={() => acknowledge(sop.latest_version!.id)}
                                        >
                                            Acknowledge Reading
                                        </Button>
                                    ))}
                            </CardHeader>
                            {sop.latest_version && (
                                <CardContent>
                                    <p className="whitespace-pre-line text-sm text-gray-800">
                                        {sop.latest_version.content}
                                    </p>
                                </CardContent>
                            )}
                        </Card>
                    ))
                )}
            </div>
        </AppLayout>
    );
}

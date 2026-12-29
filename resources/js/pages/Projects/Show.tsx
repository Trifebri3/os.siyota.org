import * as React from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FolderOpen, Globe, Layers, Lock, Newspaper, Plus, RefreshCw, Users } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';

interface ProjectDetail {
    id: number;
    code: string;
    name: string;
    description: string | null;
    objectives: string | null;
    start_date: string | null;
    end_date: string | null;
    status: string;
    status_label: string;
    publication_status: 'internal' | 'pending_approval' | 'published';
    total_budget: number | null;
    target_beneficiaries: number;
    carbon_baseline_kg: number | null;
    project_officer: { id: number; name: string; email: string } | null;
    board_supervisor: { id: number; name: string; email: string } | null;
    root_folder_id: number | null;
    phases: Array<{
        id: number;
        name: string;
        description: string | null;
        sort_order: number;
        start_date: string | null;
        end_date: string | null;
        status: string;
    }>;
    members: Array<{
        id: number;
        user_id: number;
        name: string | null;
        email: string | null;
        role_in_project: string;
    }>;
    programs: Array<{
        id: number;
        code: string;
        name: string;
        status: string;
        status_label: string;
        leader_name: string;
        budget_allocation: number;
        progress_percent: number;
        members_count: number;
    }>;
}

interface UserOption {
    id: number;
    name: string;
    email: string;
}

export default function ProjectShow({
    project,
    canUpdate,
    canPublish,
    canCreateProgram,
    users,
}: {
    project: ProjectDetail;
    canUpdate: boolean;
    canPublish: boolean;
    canCreateProgram: boolean;
    users: UserOption[];
}) {
    const [showProgramForm, setShowProgramForm] = React.useState(false);
    const [showArticleForm, setShowArticleForm] = React.useState(false);
    const [syncingWeb, setSyncingWeb] = React.useState(false);

    const articleForm = useForm({
        title: `${project.name} — Laporan Progres & Dampak Lapangan`,
        type: 'kegiatan_yota',
        description: project.objectives ?? project.description ?? '',
        content: project.description ?? '',
        banner_url: '',
    });

    const syncProjectToWeb = () => {
        setSyncingWeb(true);
        router.post(
            `/projects/${project.id}/sync-web`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setSyncingWeb(false),
            },
        );
    };

    const submitArticleToWeb = (e: React.FormEvent) => {
        e.preventDefault();
        articleForm.post(`/projects/${project.id}/publish-article`, {
            preserveScroll: true,
            onSuccess: () => {
                setShowArticleForm(false);
            },
        });
    };

    const programForm = useForm({
        code: '',
        name: '',
        description: '',
        program_leader_id: '',
        budget_allocation: 0,
        start_date: '',
        end_date: '',
    });

    const phaseForm = useForm({
        name: '',
        start_date: '',
        end_date: '',
        status: 'pending',
    });

    const submitProgram = (e: React.FormEvent) => {
        e.preventDefault();
        programForm.post(`/projects/${project.id}/programs`, {
            onSuccess: () => {
                programForm.reset();
                setShowProgramForm(false);
            },
        });
    };

    const submitPhase = (e: React.FormEvent) => {
        e.preventDefault();
        phaseForm.post(`/projects/${project.id}/phases`, {
            onSuccess: () => phaseForm.reset(),
        });
    };

    const togglePublish = () => {
        const nextStatus = project.publication_status === 'published' ? 'internal' : 'published';
        router.post(`/projects/${project.id}/publish`, { publication_status: nextStatus });
    };

    return (
        <AppLayout
            title={`${project.code} — ${project.name}`}
            subtitle={`Project Officer: ${project.project_officer?.name ?? '—'} • Status: ${project.status_label} • Portal: ${project.publication_status === 'published' ? 'Published (Public)' : 'Internal Only'}`}
            primaryAction={
                <div className="flex flex-wrap items-center gap-2">
                    {canPublish && (
                        <Button
                            type="button"
                            variant={project.publication_status === 'published' ? 'outline' : 'secondary'}
                            onClick={togglePublish}
                        >
                            {project.publication_status === 'published' ? (
                                <>
                                    <Lock className="h-4 w-4" />
                                    Set Internal Only
                                </>
                            ) : (
                                <>
                                    <Globe className="h-4 w-4" />
                                    Publish to Public Portal
                                </>
                            )}
                        </Button>
                    )}
                    {project.root_folder_id && (
                        <Link
                            href={`/documents?folder_id=${project.root_folder_id}`}
                            className="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-800 hover:bg-gray-50"
                        >
                            <FolderOpen className="h-4 w-4 text-[#144D29]" />
                            Project Folders
                        </Link>
                    )}
                    {canCreateProgram && (
                        <Button type="button" onClick={() => setShowProgramForm(!showProgramForm)}>
                            <Plus className="h-4 w-4" />
                            New Program
                        </Button>
                    )}
                </div>
            }
        >
            <Head title={`${project.code} — ${project.name}`} />

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3 mb-6">
                {project.total_budget !== null && (
                    <Card>
                        <CardContent>
                            <p className="text-xs font-medium text-[#526058]">Planned Budget</p>
                            <p className="mt-1 text-xl font-semibold tabular-nums text-gray-900">
                                IDR {project.total_budget.toLocaleString('en-US')}
                            </p>
                        </CardContent>
                    </Card>
                )}
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">Target Beneficiaries</p>
                        <p className="mt-1 text-xl font-semibold tabular-nums text-gray-900">
                            {project.target_beneficiaries.toLocaleString('en-US')}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">Programs / Team</p>
                        <p className="mt-1 text-xl font-semibold tabular-nums text-gray-900">
                            {project.programs.length} Programs • {project.members.length} Members
                        </p>
                    </CardContent>
                </Card>
            </div>

            {canCreateProgram && showProgramForm && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Create Program under {project.code}</CardTitle>
                        <CardDescription>
                            Auto-provisions TOR, RAB (Restricted), Reports, Documentation, and Evaluation subfolders.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitProgram} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <Label htmlFor="prog_code">Program Code</Label>
                                    <Input
                                        id="prog_code"
                                        placeholder="PRG-01"
                                        value={programForm.data.code}
                                        onChange={(e) => programForm.setData('code', e.target.value)}
                                        required
                                    />
                                    {programForm.errors.code && (
                                        <p className="mt-1 text-xs text-red-700">
                                            {programForm.errors.code}
                                        </p>
                                    )}
                                </div>
                                <div className="sm:col-span-2">
                                    <Label htmlFor="prog_name">Program Name</Label>
                                    <Input
                                        id="prog_name"
                                        placeholder="Community Hygiene Education"
                                        value={programForm.data.name}
                                        onChange={(e) => programForm.setData('name', e.target.value)}
                                        required
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <Label htmlFor="leader">Program Leader</Label>
                                    <select
                                        id="leader"
                                        value={programForm.data.program_leader_id}
                                        onChange={(e) =>
                                            programForm.setData('program_leader_id', e.target.value)
                                        }
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    >
                                        <option value="">Unassigned</option>
                                        {users.map((u) => (
                                            <option key={u.id} value={u.id}>
                                                {u.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label htmlFor="budget_allocation">Budget Allocation (IDR)</Label>
                                    <Input
                                        id="budget_allocation"
                                        type="number"
                                        min={0}
                                        value={programForm.data.budget_allocation}
                                        onChange={(e) =>
                                            programForm.setData(
                                                'budget_allocation',
                                                Number(e.target.value),
                                            )
                                        }
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="prog_end">Target End Date</Label>
                                    <Input
                                        id="prog_end"
                                        type="date"
                                        value={programForm.data.end_date}
                                        onChange={(e) =>
                                            programForm.setData('end_date', e.target.value)
                                        }
                                    />
                                </div>
                            </div>

                            <div>
                                <Label htmlFor="prog_desc">Description</Label>
                                <Textarea
                                    id="prog_desc"
                                    value={programForm.data.description}
                                    onChange={(e) =>
                                        programForm.setData('description', e.target.value)
                                    }
                                />
                            </div>

                            <div className="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setShowProgramForm(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={programForm.processing}>
                                    Create Program
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {/* Programs List */}
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Layers className="h-4 w-4 text-[#144D29]" />
                            Programs ({project.programs.length})
                        </CardTitle>
                        <CardDescription>
                            Open a program to access its dedicated dashboard, team roster, and progress.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {project.programs.length === 0 ? (
                            <p className="py-6 text-center text-sm text-[#526058]">
                                No programs created yet for this project.
                            </p>
                        ) : (
                            project.programs.map((prog) => (
                                <Link
                                    key={prog.id}
                                    href={`/programs/${prog.id}`}
                                    className="block rounded-lg border border-gray-200 p-4 transition-colors hover:border-[#144D29]/50 hover:bg-[#F8F9F7]"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <div>
                                            <span className="font-mono text-xs text-[#526058]">
                                                {prog.code}
                                            </span>
                                            <h4 className="font-semibold text-gray-900">
                                                {prog.name}
                                            </h4>
                                        </div>
                                        <Badge variant="sage">{prog.status_label}</Badge>
                                    </div>
                                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-[#526058]">
                                        <span>Leader: {prog.leader_name}</span>
                                        <span>{prog.members_count} members</span>
                                        <span className="font-medium text-[#144D29]">
                                            {prog.progress_percent}% complete
                                        </span>
                                    </div>
                                </Link>
                            ))
                        )}
                    </CardContent>
                </Card>

                {/* Phases & Team */}
                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>Project Phases</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {project.phases.length === 0 ? (
                                <p className="text-xs text-[#526058]">No phases defined yet.</p>
                            ) : (
                                project.phases.map((ph) => (
                                    <div
                                        key={ph.id}
                                        className="rounded-lg border border-gray-100 bg-[#F8F9F7] px-3 py-2 text-sm"
                                    >
                                        <div className="flex items-center justify-between">
                                            <span className="font-medium text-gray-900">
                                                {ph.sort_order}. {ph.name}
                                            </span>
                                            <Badge variant="default">{ph.status}</Badge>
                                        </div>
                                    </div>
                                ))
                            )}

                            {canUpdate && (
                                <form onSubmit={submitPhase} className="mt-3 space-y-2 border-t border-gray-100 pt-3">
                                    <Input
                                        placeholder="Add phase (e.g., Field Execution)"
                                        value={phaseForm.data.name}
                                        onChange={(e) => phaseForm.setData('name', e.target.value)}
                                        required
                                    />
                                    <Button type="submit" variant="secondary" size="sm" className="w-full">
                                        Add Phase
                                    </Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Globe className="h-4 w-4 text-[#144D29]" />
                                Sinkronisasi ke SIYOTA.OR.ID
                            </CardTitle>
                            <CardDescription>
                                Kirim progres status, data dampak, atau publikasikan artikel proyek langsung ke website utama tanpa input ulang.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <div className="flex flex-col gap-2">
                                <Button
                                    type="button"
                                    variant="primary"
                                    size="sm"
                                    className="w-full"
                                    disabled={syncingWeb}
                                    onClick={syncProjectToWeb}
                                >
                                    <RefreshCw className={`mr-1.5 h-3.5 w-3.5 ${syncingWeb ? 'animate-spin' : ''}`} />
                                    {syncingWeb ? 'Menyinkronkan...' : 'Sinkronkan Status & Dampak ke Web'}
                                </Button>
                                <Button
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    className="w-full"
                                    onClick={() => setShowArticleForm((v) => !v)}
                                >
                                    <Newspaper className="mr-1.5 h-3.5 w-3.5" />
                                    {showArticleForm ? 'Tutup Form Artikel' : 'Tulis & Publish Artikel ke SIYOTA.OR.ID'}
                                </Button>
                            </div>

                            {showArticleForm && (
                                <form onSubmit={submitArticleToWeb} className="space-y-3 border-t border-gray-100 pt-3">
                                    <div>
                                        <Label>Judul Artikel</Label>
                                        <Input
                                            value={articleForm.data.title}
                                            onChange={(e) => articleForm.setData('title', e.target.value)}
                                            required
                                        />
                                    </div>
                                    <div>
                                        <Label>Kategori</Label>
                                        <select
                                            className="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm"
                                            value={articleForm.data.type}
                                            onChange={(e) => articleForm.setData('type', e.target.value)}
                                        >
                                            <option value="kegiatan_yota">Kegiatan YOTA</option>
                                            <option value="berita_resmi">Berita Resmi</option>
                                            <option value="edukasi">Edukasi</option>
                                            <option value="lingkungan">Lingkungan</option>
                                            <option value="bencana">Kebencanaan</option>
                                        </select>
                                    </div>
                                    <div>
                                        <Label>Ringkasan Singkat (SEO / Google News)</Label>
                                        <Textarea
                                            rows={2}
                                            value={articleForm.data.description}
                                            onChange={(e) => articleForm.setData('description', e.target.value)}
                                            required
                                        />
                                    </div>
                                    <div>
                                        <Label>Isi Artikel Lengkap</Label>
                                        <Textarea
                                            rows={5}
                                            value={articleForm.data.content}
                                            onChange={(e) => articleForm.setData('content', e.target.value)}
                                            required
                                        />
                                    </div>
                                    <div>
                                        <Label>URL Foto Cover (Opsional)</Label>
                                        <Input
                                            type="url"
                                            placeholder="https://..."
                                            value={articleForm.data.banner_url}
                                            onChange={(e) => articleForm.setData('banner_url', e.target.value)}
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        variant="primary"
                                        size="sm"
                                        className="w-full"
                                        disabled={articleForm.processing}
                                    >
                                        {articleForm.processing ? 'Mempublikasikan...' : 'Publish Langsung ke SIYOTA.OR.ID'}
                                    </Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Users className="h-4 w-4 text-[#144D29]" />
                                Project Team ({project.members.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2.5 text-sm">
                            {project.members.map((m) => (
                                <div key={m.id} className="flex items-center justify-between">
                                    <div>
                                        <p className="font-medium text-gray-900">{m.name}</p>
                                        <p className="text-xs text-[#526058]">{m.email}</p>
                                    </div>
                                    <Badge variant="default">{m.role_in_project}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}

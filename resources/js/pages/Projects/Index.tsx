import * as React from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FolderKanban, Layers, Plus, Search, Users } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import type { Paginated } from '@/types';

interface ProjectItem {
    id: number;
    code: string;
    name: string;
    description: string | null;
    status: string;
    status_label: string;
    start_date: string | null;
    end_date: string | null;
    total_budget: number;
    target_beneficiaries: number;
    project_officer: string | null;
    programs_count: number;
    members_count: number;
}

interface Option {
    value: string;
    label: string;
}

interface UserOption {
    id: number;
    name: string;
    email: string;
}

export default function ProjectsIndex({
    projects,
    filters,
    statusOptions,
    canCreate,
    users,
}: {
    projects: Paginated<ProjectItem>;
    filters: { search: string; status: string };
    statusOptions: Option[];
    canCreate: boolean;
    users: UserOption[];
}) {
    const [showForm, setShowForm] = React.useState(false);
    const [search, setSearch] = React.useState(filters.search);
    const [status, setStatus] = React.useState(filters.status);

    const form = useForm({
        code: '',
        name: '',
        description: '',
        objectives: '',
        start_date: '',
        end_date: '',
        status: 'planning',
        total_budget: 0,
        target_beneficiaries: 0,
        board_supervisor_id: '',
    });

    const handleFilter = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/projects', { search, status }, { preserveState: true });
    };

    const handleCreate = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/projects', {
            onSuccess: () => {
                form.reset();
                setShowForm(false);
            },
        });
    };

    return (
        <AppLayout
            title="Projects"
            subtitle="Manage organizational projects, phases, budgets, and auto-provisioned document repositories."
            primaryAction={
                canCreate ? (
                    <Button type="button" onClick={() => setShowForm(!showForm)}>
                        <Plus className="h-4 w-4" />
                        {showForm ? 'Close Form' : 'New Project'}
                    </Button>
                ) : null
            }
        >
            <Head title="Projects" />

            {canCreate && showForm && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Create New Project</CardTitle>
                        <CardDescription>
                            Creating a project automatically provisions its standard 7-folder hierarchy (including restricted Finance folder).
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleCreate} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <Label htmlFor="code">Project Code</Label>
                                    <Input
                                        id="code"
                                        placeholder="PRJ-2026-01"
                                        value={form.data.code}
                                        onChange={(e) => form.setData('code', e.target.value)}
                                        required
                                    />
                                    {form.errors.code && (
                                        <p className="mt-1 text-xs text-red-700">{form.errors.code}</p>
                                    )}
                                </div>
                                <div className="sm:col-span-2">
                                    <Label htmlFor="name">Project Name</Label>
                                    <Input
                                        id="name"
                                        placeholder="Clean Water & Community Sanitation Initiative"
                                        value={form.data.name}
                                        onChange={(e) => form.setData('name', e.target.value)}
                                        required
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                                <div>
                                    <Label htmlFor="status">Status</Label>
                                    <select
                                        id="status"
                                        value={form.data.status}
                                        onChange={(e) => form.setData('status', e.target.value)}
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    >
                                        {statusOptions.map((o) => (
                                            <option key={o.value} value={o.value}>
                                                {o.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label htmlFor="start_date">Start Date</Label>
                                    <Input
                                        id="start_date"
                                        type="date"
                                        value={form.data.start_date}
                                        onChange={(e) => form.setData('start_date', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="end_date">End Date</Label>
                                    <Input
                                        id="end_date"
                                        type="date"
                                        value={form.data.end_date}
                                        onChange={(e) => form.setData('end_date', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="board_supervisor_id">Board Supervisor</Label>
                                    <select
                                        id="board_supervisor_id"
                                        value={form.data.board_supervisor_id}
                                        onChange={(e) =>
                                            form.setData('board_supervisor_id', e.target.value)
                                        }
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    >
                                        <option value="">None</option>
                                        {users.map((u) => (
                                            <option key={u.id} value={u.id}>
                                                {u.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="total_budget">Planned Budget (IDR)</Label>
                                    <Input
                                        id="total_budget"
                                        type="number"
                                        min={0}
                                        value={form.data.total_budget}
                                        onChange={(e) =>
                                            form.setData('total_budget', Number(e.target.value))
                                        }
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="target_beneficiaries">Target Beneficiaries</Label>
                                    <Input
                                        id="target_beneficiaries"
                                        type="number"
                                        min={0}
                                        value={form.data.target_beneficiaries}
                                        onChange={(e) =>
                                            form.setData(
                                                'target_beneficiaries',
                                                Number(e.target.value),
                                            )
                                        }
                                    />
                                </div>
                            </div>

                            <div>
                                <Label htmlFor="description">Description</Label>
                                <Textarea
                                    id="description"
                                    value={form.data.description}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                />
                            </div>

                            <div className="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setShowForm(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing ? 'Creating...' : 'Create Project'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {/* Filter Bar */}
            <form onSubmit={handleFilter} className="mb-5 flex flex-wrap items-center gap-2.5">
                <div className="relative flex-1 min-w-[220px]">
                    <Search className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search by project name or code..."
                        className="pl-9"
                    />
                </div>
                <select
                    value={status}
                    onChange={(e) => setStatus(e.target.value)}
                    className="h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm"
                >
                    <option value="">All Statuses</option>
                    {statusOptions.map((o) => (
                        <option key={o.value} value={o.value}>
                            {o.label}
                        </option>
                    ))}
                </select>
                <Button type="submit" variant="secondary">
                    Filter
                </Button>
            </form>

            {projects.data.length === 0 ? (
                <Card>
                    <CardContent className="py-12 text-center">
                        <FolderKanban className="mx-auto h-10 w-10 text-[#6B8E78]" />
                        <h3 className="mt-3 text-base font-semibold text-gray-900">
                            No projects found
                        </h3>
                        <p className="mt-1 text-sm text-[#526058]">
                            {canCreate
                                ? 'Create your first project to organize programs, teams, and documentation.'
                                : 'You have not been assigned to any projects yet.'}
                        </p>
                    </CardContent>
                </Card>
            ) : (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {projects.data.map((p) => (
                        <Link key={p.id} href={`/projects/${p.id}`} className="group block">
                            <Card className="h-full transition-colors group-hover:border-[#144D29]/50">
                                <CardContent className="flex h-full flex-col justify-between space-y-4">
                                    <div>
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-mono text-xs font-medium text-[#526058]">
                                                {p.code}
                                            </span>
                                            <Badge variant={p.status === 'active' ? 'success' : 'sage'}>
                                                {p.status_label}
                                            </Badge>
                                        </div>
                                        <h3 className="mt-2 text-base font-semibold text-gray-900 group-hover:text-[#144D29]">
                                            {p.name}
                                        </h3>
                                        {p.description && (
                                            <p className="mt-1 line-clamp-2 text-sm text-[#526058]">
                                                {p.description}
                                            </p>
                                        )}
                                    </div>

                                    <div className="border-t border-gray-100 pt-3 flex items-center justify-between text-xs text-[#526058]">
                                        <span className="flex items-center gap-1">
                                            <Layers className="h-3.5 w-3.5" />
                                            {p.programs_count} programs
                                        </span>
                                        <span className="flex items-center gap-1">
                                            <Users className="h-3.5 w-3.5" />
                                            {p.members_count} members
                                        </span>
                                        <span>PO: {p.project_officer ?? '—'}</span>
                                    </div>
                                </CardContent>
                            </Card>
                        </Link>
                    ))}
                </div>
            )}
        </AppLayout>
    );
}

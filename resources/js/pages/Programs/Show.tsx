import * as React from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FolderOpen, Trash2, UserPlus, Users } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';

interface ProgramDetail {
    id: number;
    code: string;
    name: string;
    description: string | null;
    objectives: string | null;
    targets_summary: string | null;
    status: string;
    status_label: string;
    start_date: string | null;
    end_date: string | null;
    budget_allocation: number | null;
    progress_percent: number;
    program_leader_id: number | null;
    root_folder_id: number | null;
    project: { id: number; code: string; name: string };
    leader: { id: number; name: string; email: string } | null;
    members: Array<{
        id: number;
        user_id: number;
        name: string | null;
        email: string | null;
        role_in_program: string;
    }>;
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

export default function ProgramShow({
    program,
    canUpdate,
    canManageMembers,
    statusOptions,
    users,
}: {
    program: ProgramDetail;
    canUpdate: boolean;
    canManageMembers: boolean;
    statusOptions: Option[];
    users: UserOption[];
}) {
    const updateForm = useForm({
        name: program.name,
        description: program.description ?? '',
        objectives: program.objectives ?? '',
        targets_summary: program.targets_summary ?? '',
        program_leader_id: program.program_leader_id ?? '',
        budget_allocation: program.budget_allocation,
        progress_percent: program.progress_percent,
        status: program.status,
    });

    const memberForm = useForm({
        user_id: '',
        role_in_program: 'volunteer',
    });

    const submitUpdate = (e: React.FormEvent) => {
        e.preventDefault();
        updateForm.patch(`/programs/${program.id}`);
    };

    const submitMember = (e: React.FormEvent) => {
        e.preventDefault();
        memberForm.post(`/programs/${program.id}/members`, {
            onSuccess: () => memberForm.reset('user_id'),
        });
    };

    const removeMember = (memberId: number) => {
        router.delete(`/programs/${program.id}/members/${memberId}`);
    };

    return (
        <AppLayout
            title={`${program.code} — ${program.name}`}
            subtitle={`Project: ${program.project.code} (${program.project.name}) • Leader: ${program.leader?.name ?? 'Unassigned'}`}
            primaryAction={
                program.root_folder_id ? (
                    <Link
                        href={`/documents?folder_id=${program.root_folder_id}`}
                        className="inline-flex h-10 items-center gap-2 rounded-lg bg-[#144D29] px-4 text-sm font-medium text-white shadow-xs hover:bg-[#0F3B1F]"
                    >
                        <FolderOpen className="h-4 w-4" />
                        Program Folders
                    </Link>
                ) : null
            }
        >
            <Head title={`${program.code} — ${program.name}`} />

            {/* Dedicated Program Dashboard Metrics */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3 mb-6">
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">Program Completion</p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums text-[#144D29]">
                            {program.progress_percent}%
                        </p>
                        <div className="mt-2 h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                            <div
                                className="h-full rounded-full bg-[#144D29]"
                                style={{
                                    width: `${Math.min(100, Math.max(0, program.progress_percent))}%`,
                                }}
                            />
                        </div>
                    </CardContent>
                </Card>
                {program.budget_allocation !== null && (
                    <Card>
                        <CardContent>
                            <p className="text-xs font-medium text-[#526058]">Budget Allocation</p>
                            <p className="mt-1 text-2xl font-semibold tabular-nums text-gray-900">
                                IDR {program.budget_allocation.toLocaleString('en-US')}
                            </p>
                        </CardContent>
                    </Card>
                )}
                <Card>
                    <CardContent>
                        <p className="text-xs font-medium text-[#526058]">Assigned Team</p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums text-gray-900">
                            {program.members.length} Members
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {/* Program Management & Progress */}
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Program Details & Progress</CardTitle>
                        <CardDescription>
                            Scoped to authorized Program Leaders and Project Officers.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {canUpdate ? (
                            <form onSubmit={submitUpdate} className="space-y-4">
                                <div>
                                    <Label htmlFor="name">Program Name</Label>
                                    <Input
                                        id="name"
                                        value={updateForm.data.name}
                                        onChange={(e) => updateForm.setData('name', e.target.value)}
                                        required
                                    />
                                </div>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <div>
                                        <Label htmlFor="status">Status</Label>
                                        <select
                                            id="status"
                                            value={updateForm.data.status}
                                            onChange={(e) =>
                                                updateForm.setData('status', e.target.value)
                                            }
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
                                        <Label htmlFor="progress_percent">Progress (%)</Label>
                                        <Input
                                            id="progress_percent"
                                            type="number"
                                            min={0}
                                            max={100}
                                            step="0.5"
                                            value={updateForm.data.progress_percent}
                                            onChange={(e) =>
                                                updateForm.setData(
                                                    'progress_percent',
                                                    Number(e.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label htmlFor="budget_allocation">Budget (IDR)</Label>
                                        <Input
                                            id="budget_allocation"
                                            type="number"
                                            min={0}
                                            value={updateForm.data.budget_allocation}
                                            onChange={(e) =>
                                                updateForm.setData(
                                                    'budget_allocation',
                                                    Number(e.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                </div>

                                <div>
                                    <Label htmlFor="objectives">Objectives</Label>
                                    <Textarea
                                        id="objectives"
                                        value={updateForm.data.objectives}
                                        onChange={(e) =>
                                            updateForm.setData('objectives', e.target.value)
                                        }
                                    />
                                </div>

                                <div>
                                    <Label htmlFor="targets_summary">Targets Summary</Label>
                                    <Textarea
                                        id="targets_summary"
                                        value={updateForm.data.targets_summary}
                                        onChange={(e) =>
                                            updateForm.setData('targets_summary', e.target.value)
                                        }
                                    />
                                </div>

                                <div className="flex justify-end">
                                    <Button type="submit" disabled={updateForm.processing}>
                                        {updateForm.processing ? 'Saving...' : 'Update Program'}
                                    </Button>
                                </div>
                            </form>
                        ) : (
                            <div className="space-y-4 text-sm text-gray-800">
                                <div>
                                    <h4 className="font-semibold text-[#144D29]">Description</h4>
                                    <p className="mt-1">{program.description || '—'}</p>
                                </div>
                                <div>
                                    <h4 className="font-semibold text-[#144D29]">Objectives</h4>
                                    <p className="mt-1">{program.objectives || '—'}</p>
                                </div>
                                <div>
                                    <h4 className="font-semibold text-[#144D29]">Targets</h4>
                                    <p className="mt-1">{program.targets_summary || '—'}</p>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Program Members */}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Users className="h-4 w-4 text-[#144D29]" />
                            Program Team
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="space-y-2.5 text-sm">
                            {program.members.length === 0 ? (
                                <p className="text-xs text-[#526058]">No members assigned yet.</p>
                            ) : (
                                program.members.map((m) => (
                                    <div
                                        key={m.id}
                                        className="flex items-center justify-between rounded-lg border border-gray-100 bg-[#F8F9F7] px-3 py-2"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium text-gray-900">
                                                {m.name}
                                            </p>
                                            <p className="truncate text-xs text-[#526058]">
                                                {m.role_in_program}
                                            </p>
                                        </div>
                                        {canManageMembers && (
                                            <button
                                                type="button"
                                                onClick={() => removeMember(m.id)}
                                                className="rounded p-1 text-gray-400 hover:bg-red-50 hover:text-red-700 cursor-pointer"
                                                title="Remove member"
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </button>
                                        )}
                                    </div>
                                ))
                            )}
                        </div>

                        {canManageMembers && (
                            <form
                                onSubmit={submitMember}
                                className="space-y-2.5 border-t border-gray-100 pt-4"
                            >
                                <Label htmlFor="add_member">Assign Member</Label>
                                <select
                                    id="add_member"
                                    value={memberForm.data.user_id}
                                    onChange={(e) => memberForm.setData('user_id', e.target.value)}
                                    className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    required
                                >
                                    <option value="">Select member...</option>
                                    {users.map((u) => (
                                        <option key={u.id} value={u.id}>
                                            {u.name} ({u.email})
                                        </option>
                                    ))}
                                </select>
                                <Input
                                    value={memberForm.data.role_in_program}
                                    onChange={(e) =>
                                        memberForm.setData('role_in_program', e.target.value)
                                    }
                                    placeholder="Role (e.g., volunteer, field_coordinator)"
                                    required
                                />
                                <Button
                                    type="submit"
                                    variant="secondary"
                                    size="sm"
                                    className="w-full"
                                    disabled={memberForm.processing}
                                >
                                    <UserPlus className="h-4 w-4" />
                                    Assign to Program
                                </Button>
                            </form>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

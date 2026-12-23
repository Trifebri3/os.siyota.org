import { Head, Link } from '@inertiajs/react';
import { Layers, Users } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Card, CardContent } from '@/components/ui/Card';
import type { Paginated } from '@/types';

interface ProgramItem {
    id: number;
    code: string;
    name: string;
    project_id: number;
    project_name: string | null;
    project_code: string | null;
    leader_name: string;
    status: string;
    status_label: string;
    budget_allocation: number;
    progress_percent: number;
    members_count: number;
}

export default function ProgramsIndex({ programs }: { programs: Paginated<ProgramItem> }) {
    return (
        <AppLayout
            title="Programs"
            subtitle="All operational programs within your authorized project and program scope."
        >
            <Head title="Programs" />

            {programs.data.length === 0 ? (
                <Card>
                    <CardContent className="py-12 text-center">
                        <Layers className="mx-auto h-10 w-10 text-[#6B8E78]" />
                        <h3 className="mt-3 text-base font-semibold text-gray-900">
                            No programs assigned yet
                        </h3>
                        <p className="mt-1 text-sm text-[#526058]">
                            Programs appear here once created inside a project and assigned to your team.
                        </p>
                    </CardContent>
                </Card>
            ) : (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {programs.data.map((prog) => (
                        <Link key={prog.id} href={`/programs/${prog.id}`} className="group block">
                            <Card className="h-full transition-colors group-hover:border-[#144D29]/50">
                                <CardContent className="space-y-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-mono text-xs text-[#526058]">
                                            {prog.project_code} / {prog.code}
                                        </span>
                                        <Badge variant="sage">{prog.status_label}</Badge>
                                    </div>
                                    <div>
                                        <h3 className="text-base font-semibold text-gray-900 group-hover:text-[#144D29]">
                                            {prog.name}
                                        </h3>
                                        <p className="mt-0.5 text-xs text-[#526058]">
                                            Project: {prog.project_name}
                                        </p>
                                    </div>
                                    <div>
                                        <div className="mb-1 flex justify-between text-xs">
                                            <span className="text-[#526058]">Completion</span>
                                            <span className="font-medium text-[#144D29] tabular-nums">
                                                {prog.progress_percent}%
                                            </span>
                                        </div>
                                        <div className="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                            <div
                                                className="h-full rounded-full bg-[#144D29]"
                                                style={{
                                                    width: `${Math.min(100, Math.max(0, prog.progress_percent))}%`,
                                                }}
                                            />
                                        </div>
                                    </div>
                                    <div className="flex items-center justify-between border-t border-gray-100 pt-3 text-xs text-[#526058]">
                                        <span>Leader: {prog.leader_name}</span>
                                        <span className="flex items-center gap-1">
                                            <Users className="h-3.5 w-3.5" />
                                            {prog.members_count}
                                        </span>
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

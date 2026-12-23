import * as React from 'react';
import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';
import type { Paginated } from '@/types';

interface AuditLogItem {
    id: number;
    action: string;
    description: string | null;
    actor_name: string;
    actor_email: string | null;
    ip_address: string | null;
    created_at: string | null;
}

export default function AuditLogsIndex({
    logs,
    filters,
}: {
    logs: Paginated<AuditLogItem>;
    filters: { search: string };
}) {
    const [search, setSearch] = React.useState(filters.search);

    const handleFilter = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/admin/audit-logs', { search }, { preserveState: true });
    };

    return (
        <AppLayout
            title="Governance Audit Trail"
            subtitle="Immutable log of authentication, membership, agreement, and operational governance events."
        >
            <Head title="Audit Logs" />

            <Card>
                <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <CardTitle>Recorded Events ({logs.total})</CardTitle>
                    <form onSubmit={handleFilter} className="flex items-center gap-2">
                        <div className="relative">
                            <Search className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Filter action or description..."
                                className="pl-9 w-64"
                            />
                        </div>
                        <Button type="submit" variant="secondary" size="md">
                            Filter
                        </Button>
                    </form>
                </CardHeader>
                <CardContent className="p-0">
                    {logs.data.length === 0 ? (
                        <div className="p-8 text-center text-sm text-[#526058]">
                            No audit events matched your filter.
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-gray-100 bg-[#F8F9F7] text-xs uppercase text-[#526058]">
                                    <tr>
                                        <th className="px-4 py-3">Timestamp</th>
                                        <th className="px-4 py-3">Action</th>
                                        <th className="px-4 py-3">Actor</th>
                                        <th className="px-4 py-3">Description</th>
                                        <th className="px-4 py-3">IP</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100">
                                    {logs.data.map((log) => (
                                        <tr key={log.id} className="hover:bg-gray-50/70">
                                            <td className="px-4 py-3 text-xs whitespace-nowrap text-[#526058]">
                                                {formatDateTime(log.created_at)}
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge variant="sage">{log.action}</Badge>
                                            </td>
                                            <td className="px-4 py-3">
                                                <p className="font-medium text-gray-900">
                                                    {log.actor_name}
                                                </p>
                                                {log.actor_email && (
                                                    <p className="text-xs text-[#526058]">
                                                        {log.actor_email}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-gray-700">
                                                {log.description ?? '—'}
                                            </td>
                                            <td className="px-4 py-3 font-mono text-xs text-[#526058]">
                                                {log.ip_address ?? '—'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </CardContent>
            </Card>
        </AppLayout>
    );
}

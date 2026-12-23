import * as React from 'react';
import { Head, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/AppLayout';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';

interface PrefItem {
    event_key: string;
    label: string;
    in_app_enabled: boolean;
    email_enabled: boolean;
}

export default function NotificationsIndex({ preferences }: { preferences: PrefItem[] }) {
    const form = useForm({ preferences });

    const toggle = (index: number, field: 'in_app_enabled' | 'email_enabled') => {
        const updated = [...form.data.preferences];
        updated[index] = { ...updated[index], [field]: !updated[index][field] };
        form.setData('preferences', updated);
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/notifications/preferences');
    };

    return (
        <AppLayout
            title="Notification Center & Preferences"
            subtitle="Configure in-app and email notifications across all 14 operational and governance triggers."
        >
            <Head title="Notifications" />

            <Card>
                <CardHeader>
                    <CardTitle>Notification Preferences</CardTitle>
                    <CardDescription>
                        Choose which operational alerts you receive in-app and via email.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form onSubmit={submit} className="space-y-4">
                        <div className="divide-y divide-gray-100 rounded-lg border border-gray-200">
                            {form.data.preferences.map((p, idx) => (
                                <div
                                    key={p.event_key}
                                    className="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <span className="text-sm font-medium text-gray-900">
                                        {p.label}
                                    </span>
                                    <div className="flex items-center gap-6 text-xs text-gray-700">
                                        <label className="flex items-center gap-2 cursor-pointer">
                                            <input
                                                type="checkbox"
                                                checked={p.in_app_enabled}
                                                onChange={() => toggle(idx, 'in_app_enabled')}
                                            />
                                            In-App
                                        </label>
                                        <label className="flex items-center gap-2 cursor-pointer">
                                            <input
                                                type="checkbox"
                                                checked={p.email_enabled}
                                                onChange={() => toggle(idx, 'email_enabled')}
                                            />
                                            Email
                                        </label>
                                    </div>
                                </div>
                            ))}
                        </div>
                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Save Preferences
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </AppLayout>
    );
}

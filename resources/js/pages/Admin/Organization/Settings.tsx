import * as React from 'react';
import { Head, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface OrgData {
    id: number;
    name: string;
    legal_name: string;
    tagline: string;
    description: string;
    vision: string;
    mission: string;
    email: string;
    phone: string;
    website: string;
    address: string;
    po_approval_limit: number;
    default_currency: string;
    public_portal_enabled: boolean;
    selfie_retention_days: number;
}

interface AgreementSummary {
    id: number;
    version: string;
    title: string;
    is_active: boolean;
    acceptances_count: number;
    published_at: string | null;
}

export default function OrganizationSettings({
    organizationData,
    agreements,
}: {
    organizationData: OrgData;
    agreements: AgreementSummary[];
}) {
    const orgForm = useForm({ ...organizationData });
    const agreementForm = useForm({
        version: '',
        title: 'Volunteer & Member Rights, Obligations, and Code of Conduct',
        rights_content: '',
        obligations_content: '',
        code_of_conduct: '',
        confidentiality_content: '',
    });

    const submitOrg = (e: React.FormEvent) => {
        e.preventDefault();
        orgForm.patch('/admin/organization');
    };

    const submitAgreement = (e: React.FormEvent) => {
        e.preventDefault();
        agreementForm.post('/admin/organization/agreements', {
            onSuccess: () => agreementForm.reset('version'),
        });
    };

    return (
        <AppLayout
            title="Organization & Governance Settings"
            subtitle="Configure organization profile, financial approval thresholds, and versioned membership agreements."
        >
            <Head title="Organization Settings" />

            <div className="space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Organization Profile & Thresholds</CardTitle>
                        <CardDescription>
                            Single-organization operational settings shared across all projects.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitOrg} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="name">Organization Name</Label>
                                    <Input
                                        id="name"
                                        value={orgForm.data.name}
                                        onChange={(e) => orgForm.setData('name', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="legal_name">Legal Name</Label>
                                    <Input
                                        id="legal_name"
                                        value={orgForm.data.legal_name}
                                        onChange={(e) => orgForm.setData('legal_name', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="po_approval_limit">
                                        PO Expense Approval Limit ({orgForm.data.default_currency})
                                    </Label>
                                    <Input
                                        id="po_approval_limit"
                                        type="number"
                                        min={0}
                                        value={orgForm.data.po_approval_limit}
                                        onChange={(e) =>
                                            orgForm.setData('po_approval_limit', Number(e.target.value))
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="selfie_retention_days">
                                        Attendance Selfie Retention (Days)
                                    </Label>
                                    <Input
                                        id="selfie_retention_days"
                                        type="number"
                                        min={30}
                                        max={1825}
                                        value={orgForm.data.selfie_retention_days}
                                        onChange={(e) =>
                                            orgForm.setData(
                                                'selfie_retention_days',
                                                Number(e.target.value),
                                            )
                                        }
                                        required
                                    />
                                </div>
                            </div>

                            <div>
                                <Label htmlFor="tagline">Tagline</Label>
                                <Input
                                    id="tagline"
                                    value={orgForm.data.tagline}
                                    onChange={(e) => orgForm.setData('tagline', e.target.value)}
                                />
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="vision">Vision</Label>
                                    <Textarea
                                        id="vision"
                                        value={orgForm.data.vision}
                                        onChange={(e) => orgForm.setData('vision', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="mission">Mission</Label>
                                    <Textarea
                                        id="mission"
                                        value={orgForm.data.mission}
                                        onChange={(e) => orgForm.setData('mission', e.target.value)}
                                    />
                                </div>
                            </div>

                            <div className="flex justify-end">
                                <Button type="submit" disabled={orgForm.processing}>
                                    {orgForm.processing ? 'Saving...' : 'Save Organization Settings'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Agreement Version History</CardTitle>
                            <CardDescription>
                                Publishing a new version requires active members to re-acknowledge.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {agreements.map((ag) => (
                                <div
                                    key={ag.id}
                                    className="flex items-center justify-between rounded-lg border border-gray-200 p-3.5"
                                >
                                    <div>
                                        <p className="text-sm font-medium text-gray-900">
                                            v{ag.version} — {ag.title}
                                        </p>
                                        <p className="text-xs text-[#526058]">
                                            Published {formatDateTime(ag.published_at)} •{' '}
                                            {ag.acceptances_count} acknowledgments
                                        </p>
                                    </div>
                                    {ag.is_active ? (
                                        <Badge variant="success">Active</Badge>
                                    ) : (
                                        <Badge variant="default">Archived</Badge>
                                    )}
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Publish New Agreement Version</CardTitle>
                            <CardDescription>
                                Historical versions and consent timestamps are preserved permanently.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={submitAgreement} className="space-y-3">
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <Label htmlFor="version">Version</Label>
                                        <Input
                                            id="version"
                                            placeholder="1.1"
                                            value={agreementForm.data.version}
                                            onChange={(e) =>
                                                agreementForm.setData('version', e.target.value)
                                            }
                                            required
                                        />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Label htmlFor="ag_title">Title</Label>
                                        <Input
                                            id="ag_title"
                                            value={agreementForm.data.title}
                                            onChange={(e) =>
                                                agreementForm.setData('title', e.target.value)
                                            }
                                            required
                                        />
                                    </div>
                                </div>
                                <div>
                                    <Label htmlFor="rights_content">Rights</Label>
                                    <Textarea
                                        id="rights_content"
                                        value={agreementForm.data.rights_content}
                                        onChange={(e) =>
                                            agreementForm.setData('rights_content', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="obligations_content">Obligations</Label>
                                    <Textarea
                                        id="obligations_content"
                                        value={agreementForm.data.obligations_content}
                                        onChange={(e) =>
                                            agreementForm.setData(
                                                'obligations_content',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="code_of_conduct">Code of Conduct</Label>
                                    <Textarea
                                        id="code_of_conduct"
                                        value={agreementForm.data.code_of_conduct}
                                        onChange={(e) =>
                                            agreementForm.setData('code_of_conduct', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="confidentiality_content">Confidentiality</Label>
                                    <Textarea
                                        id="confidentiality_content"
                                        value={agreementForm.data.confidentiality_content}
                                        onChange={(e) =>
                                            agreementForm.setData(
                                                'confidentiality_content',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={agreementForm.processing}
                                >
                                    {agreementForm.processing
                                        ? 'Publishing...'
                                        : 'Publish Agreement Version'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}

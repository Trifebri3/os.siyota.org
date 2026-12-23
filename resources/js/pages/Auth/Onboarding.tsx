import * as React from 'react';
import { Head, useForm } from '@inertiajs/react';
import { FileCheck2 } from 'lucide-react';
import { OnboardingLayout } from '@/layouts/OnboardingLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';

interface Props {
    userProfile: {
        name: string;
        email: string;
        phone: string;
        job_title: string;
        bio: string;
    };
    agreement: {
        id: number;
        version: string;
        title: string;
        rights_content: string;
        obligations_content: string;
        code_of_conduct: string;
        confidentiality_content: string;
    } | null;
}

export default function Onboarding({ userProfile, agreement }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        name: userProfile.name,
        phone: userProfile.phone,
        job_title: userProfile.job_title,
        bio: userProfile.bio,
        acknowledge_agreement: false,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/onboarding');
    };

    return (
        <OnboardingLayout
            title="Complete Your Onboarding"
            subtitle="Confirm your profile details and acknowledge the membership agreement to activate your account."
        >
            <Head title="Member Onboarding" />

            <form onSubmit={handleSubmit} className="space-y-5">
                <Card>
                    <CardHeader>
                        <CardTitle>1. Member Profile</CardTitle>
                        <CardDescription>
                            Signed in as <strong>{userProfile.email}</strong>
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div>
                            <Label htmlFor="name">Full Name</Label>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                required
                            />
                            {errors.name && (
                                <p className="mt-1 text-xs text-red-700">{errors.name}</p>
                            )}
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="phone">Phone / WhatsApp (Optional)</Label>
                                <Input
                                    id="phone"
                                    value={data.phone}
                                    onChange={(e) => setData('phone', e.target.value)}
                                    placeholder="+62 812..."
                                />
                            </div>
                            <div>
                                <Label htmlFor="job_title">Position / Focus Area (Optional)</Label>
                                <Input
                                    id="job_title"
                                    value={data.job_title}
                                    onChange={(e) => setData('job_title', e.target.value)}
                                    placeholder="Field Volunteer"
                                />
                            </div>
                        </div>

                        <div>
                            <Label htmlFor="bio">Short Bio / Skills (Optional)</Label>
                            <Textarea
                                id="bio"
                                value={data.bio}
                                onChange={(e) => setData('bio', e.target.value)}
                                placeholder="Share a brief note on your background or skills..."
                            />
                        </div>
                    </CardContent>
                </Card>

                {agreement && (
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between gap-2">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <FileCheck2 className="h-4 w-4 text-[#144D29]" />
                                    2. {agreement.title}
                                </CardTitle>
                                <CardDescription>
                                    Please review before activating your membership.
                                </CardDescription>
                            </div>
                            <Badge variant="sage">v{agreement.version}</Badge>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="max-h-72 space-y-4 overflow-y-auto rounded-lg border border-gray-200 bg-[#F8F9F7] p-4 text-sm text-gray-800">
                                <section>
                                    <h4 className="font-semibold text-[#144D29]">Member Rights</h4>
                                    <p className="mt-1 whitespace-pre-line">{agreement.rights_content}</p>
                                </section>
                                <section>
                                    <h4 className="font-semibold text-[#144D29]">Member Obligations</h4>
                                    <p className="mt-1 whitespace-pre-line">{agreement.obligations_content}</p>
                                </section>
                                <section>
                                    <h4 className="font-semibold text-[#144D29]">Code of Conduct</h4>
                                    <p className="mt-1 whitespace-pre-line">{agreement.code_of_conduct}</p>
                                </section>
                                <section>
                                    <h4 className="font-semibold text-[#144D29]">Confidentiality</h4>
                                    <p className="mt-1 whitespace-pre-line">{agreement.confidentiality_content}</p>
                                </section>
                            </div>

                            <label className="flex items-start gap-3 rounded-lg border border-gray-200 p-3.5 cursor-pointer hover:bg-gray-50">
                                <input
                                    type="checkbox"
                                    checked={data.acknowledge_agreement}
                                    onChange={(e) => setData('acknowledge_agreement', e.target.checked)}
                                    className="mt-0.5 h-4 w-4 rounded border-gray-300 text-[#144D29] focus:ring-[#144D29]"
                                />
                                <span className="text-sm text-gray-800">
                                    I have read and electronically acknowledge my rights, obligations,
                                    code of conduct, and confidentiality commitments under Agreement{' '}
                                    <strong>v{agreement.version}</strong>.
                                </span>
                            </label>

                            {errors.acknowledge_agreement && (
                                <p className="text-xs text-red-700">{errors.acknowledge_agreement}</p>
                            )}

                            <p className="text-xs text-[#526058]">
                                Note: Electronic acknowledgment records your organizational consent
                                (version, timestamp, and device metadata) and is not represented as a
                                legally qualified digital signature.
                            </p>
                        </CardContent>
                    </Card>
                )}

                <Button type="submit" size="lg" className="w-full" disabled={processing}>
                    {processing ? 'Activating Membership...' : 'Acknowledge & Activate Account'}
                </Button>
            </form>
        </OnboardingLayout>
    );
}

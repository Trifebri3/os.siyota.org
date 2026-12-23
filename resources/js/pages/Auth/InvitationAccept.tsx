import { Head, Link } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, MailCheck } from 'lucide-react';
import { OnboardingLayout } from '@/layouts/OnboardingLayout';
import { Badge } from '@/components/ui/Badge';
import { Card, CardContent } from '@/components/ui/Card';
import { formatDateTime } from '@/lib/utils';

interface InvitationPayload {
    token: string;
    email: string;
    role_name: string;
    role_label: string;
    organization_name: string;
    status: string;
    expires_at: string;
    is_usable: boolean;
}

export default function InvitationAccept({
    invitation,
}: {
    invitation: InvitationPayload | null;
}) {
    return (
        <OnboardingLayout
            title="Organization Invitation"
            subtitle="Verify your invited email address using Google to begin onboarding."
        >
            <Head title="Accept Invitation" />

            <Card>
                <CardContent className="space-y-5">
                    {!invitation || !invitation.is_usable ? (
                        <div className="space-y-4 text-center py-4">
                            <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-700">
                                <AlertCircle className="h-6 w-6" />
                            </div>
                            <div>
                                <h2 className="text-lg font-semibold text-gray-900">
                                    Invitation Unavailable
                                </h2>
                                <p className="mt-1 text-sm text-[#526058]">
                                    This invitation link is invalid, expired, revoked, or has already been used.
                                    Please contact your Project Officer for a new invitation.
                                </p>
                            </div>
                            <Link
                                href="/login"
                                className="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50"
                            >
                                Back to Sign In
                            </Link>
                        </div>
                    ) : (
                        <>
                            <div className="flex items-start gap-3 rounded-lg border border-[#6B8E78]/30 bg-[#EDF4EF] p-4">
                                <MailCheck className="mt-0.5 h-5 w-5 shrink-0 text-[#144D29]" />
                                <div className="space-y-1 text-sm">
                                    <p className="font-medium text-[#144D29]">
                                        You are invited to join {invitation.organization_name}
                                    </p>
                                    <p className="text-gray-700">
                                        Invited email: <strong>{invitation.email}</strong>
                                    </p>
                                    <div className="flex flex-wrap items-center gap-2 pt-1">
                                        <Badge variant="sage">{invitation.role_label}</Badge>
                                        <span className="text-xs text-[#526058]">
                                            Expires {formatDateTime(invitation.expires_at)}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div className="space-y-2 text-xs text-[#526058]">
                                <div className="flex items-center gap-2">
                                    <CheckCircle2 className="h-4 w-4 text-[#144D29]" />
                                    <span>Step 1: Authenticate with your invited Google account.</span>
                                </div>
                                <div className="flex items-center gap-2">
                                    <CheckCircle2 className="h-4 w-4 text-[#144D29]" />
                                    <span>Step 2: Complete your member profile.</span>
                                </div>
                                <div className="flex items-center gap-2">
                                    <CheckCircle2 className="h-4 w-4 text-[#144D29]" />
                                    <span>Step 3: Read & acknowledge Rights, Obligations & Code of Conduct.</span>
                                </div>
                            </div>

                            <a
                                href={`/auth/google/redirect?invitation=${encodeURIComponent(invitation.token)}`}
                                className="flex h-11 w-full items-center justify-center rounded-lg bg-[#144D29] px-4 text-sm font-medium text-white shadow-xs transition-colors hover:bg-[#0F3B1F]"
                            >
                                Accept & Continue with Google
                            </a>
                        </>
                    )}
                </CardContent>
            </Card>
        </OnboardingLayout>
    );
}

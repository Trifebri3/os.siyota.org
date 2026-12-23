import * as React from 'react';
import { usePage } from '@inertiajs/react';
import { BrandLogo } from '@/components/shared/BrandLogo';
import type { SharedPageProps } from '@/types';

export function OnboardingLayout({
    title,
    subtitle,
    children,
}: {
    title: string;
    subtitle?: string;
    children: React.ReactNode;
}) {
    const { organization } = usePage<SharedPageProps>().props;

    return (
        <div className="min-h-screen bg-gradient-to-b from-[#E9F5EE]/70 via-[#F5F8F6] to-[#F5F8F6] px-4 py-10 flex flex-col items-center justify-center">
            <div className="w-full max-w-xl">
                <div className="mb-6 flex flex-col items-center text-center">
                    <BrandLogo variant="full" className="mb-3" />
                    <p className="text-xs font-semibold uppercase tracking-wider text-[#144D29]">
                        {organization?.name ?? 'Social Project OS'}
                    </p>
                    <h1 className="mt-1.5 text-2xl font-bold tracking-tight text-gray-900">
                        {title}
                    </h1>
                    {subtitle && <p className="mt-1 text-sm text-[#526058]">{subtitle}</p>}
                </div>

                {children}
            </div>
        </div>
    );
}

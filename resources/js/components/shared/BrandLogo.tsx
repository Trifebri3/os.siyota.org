import * as React from 'react';
import { cn } from '@/lib/utils';

export function BrandLogo({
    variant = 'full',
    className,
}: {
    variant?: 'full' | 'icon';
    className?: string;
}) {
    if (variant === 'icon') {
        return (
            <img
                src="/icon.png"
                alt="Social Project OS Icon"
                className={cn('h-9 w-9 rounded-xl object-contain bg-white p-1 shadow-xs ring-1 ring-gray-100', className)}
            />
        );
    }

    return (
        <div className={cn('flex items-center gap-2.5', className)}>
            <img
                src="/logo.png"
                alt="Social Project OS Logo"
                className="h-9 w-auto max-w-[140px] object-contain"
                onError={(e) => {
                    (e.currentTarget as HTMLImageElement).src = '/icon.png';
                }}
            />
        </div>
    );
}

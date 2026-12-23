import * as React from 'react';
import { cn } from '@/lib/utils';

export const Input = React.forwardRef<HTMLInputElement, React.InputHTMLAttributes<HTMLInputElement>>(
    ({ className, ...props }, ref) => (
        <input
            ref={ref}
            className={cn(
                'flex h-11 w-full rounded-2xl border border-gray-200/80 bg-[#F4F7F5] px-4 py-2 text-sm text-gray-900 placeholder:text-gray-400 transition-all duration-200 focus:border-[#144D29] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#144D29]/10 disabled:cursor-not-allowed disabled:bg-gray-100',
                className,
            )}
            {...props}
        />
    ),
);
Input.displayName = 'Input';

export const Textarea = React.forwardRef<
    HTMLTextAreaElement,
    React.TextareaHTMLAttributes<HTMLTextAreaElement>
>(({ className, ...props }, ref) => (
    <textarea
        ref={ref}
        className={cn(
            'flex min-h-[96px] w-full rounded-2xl border border-gray-200/80 bg-[#F4F7F5] px-4 py-3 text-sm text-gray-900 placeholder:text-gray-400 transition-all duration-200 focus:border-[#144D29] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#144D29]/10 disabled:cursor-not-allowed disabled:bg-gray-100',
            className,
        )}
        {...props}
    />
));
Textarea.displayName = 'Textarea';

export function Label({ className, ...props }: React.LabelHTMLAttributes<HTMLLabelElement>) {
    return (
        <label
            className={cn('mb-1.5 block text-xs font-semibold text-gray-700', className)}
            {...props}
        />
    );
}

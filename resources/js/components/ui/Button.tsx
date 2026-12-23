import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 rounded-full text-sm font-medium transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#144D29] focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 cursor-pointer',
    {
        variants: {
            variant: {
                primary: 'bg-[#144D29] text-white hover:bg-[#0F3B1F] shadow-sm shadow-[#144D29]/20',
                secondary: 'bg-[#E9F5EE] text-[#144D29] hover:bg-[#D6ECDF]',
                outline: 'border border-gray-200 bg-white text-gray-800 hover:bg-gray-50',
                ghost: 'text-gray-700 hover:bg-gray-100',
                danger: 'bg-[#B91C1C] text-white hover:bg-[#991B1B]',
            },
            size: {
                sm: 'h-8 px-3.5 text-xs',
                md: 'h-10 px-5',
                lg: 'h-12 px-6 text-base',
            },
        },
        defaultVariants: {
            variant: 'primary',
            size: 'md',
        },
    },
);

export interface ButtonProps
    extends React.ButtonHTMLAttributes<HTMLButtonElement>,
        VariantProps<typeof buttonVariants> {}

export const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(
    ({ className, variant, size, ...props }, ref) => (
        <button
            ref={ref}
            className={cn(buttonVariants({ variant, size, className }))}
            {...props}
        />
    ),
);
Button.displayName = 'Button';

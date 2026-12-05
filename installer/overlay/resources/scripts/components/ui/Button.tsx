import React from 'react';
import Icon, { IconName } from '@/components/ui/icons';

type Variant = 'default' | 'primary' | 'danger' | 'ghost';
type Size = 'sm' | 'md';

export interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: Variant;
    size?: Size;
    icon?: IconName;
    iconRight?: IconName;
    loading?: boolean;
    block?: boolean;
}

const variantClasses: Record<Variant, string> = {
    default: 'bg-surface2 border-line text-ink hover:border-muted',
    primary: 'bg-accent border-accent text-accentink hover:opacity-[.88]',
    danger: 'bg-surface2 border-line text-err hover:border-err',
    ghost: 'bg-transparent border-transparent text-muted hover:text-ink hover:bg-surface2',
};

const sizeClasses: Record<Size, string> = {
    sm: 'h-9 px-3 text-[13px] gap-1.5',
    md: 'h-10 px-3.5 text-sm gap-2',
};

const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(
    (
        { variant = 'default', size = 'md', icon, iconRight, loading = false, block = false, className = '', children, disabled, ...props },
        ref
    ) => (
        <button
            ref={ref}
            disabled={disabled || loading}
            className={`inline-flex items-center justify-center rounded-lg border font-medium transition-[opacity,border-color,background-color] duration-150 focus-visible:ring-2 focus-visible:ring-line disabled:opacity-50 disabled:pointer-events-none ${
                variantClasses[variant]
            } ${sizeClasses[size]} ${block ? 'w-full' : ''} ${className}`}
            {...props}
        >
            {loading ? (
                <span className="mono text-[11px]">...</span>
            ) : (
                icon && <Icon name={icon} size={size === 'sm' ? 12 : 14} />
            )}
            {children}
            {iconRight && !loading && <Icon name={iconRight} size={size === 'sm' ? 12 : 14} />}
        </button>
    )
);

Button.displayName = 'Button';

export default Button;
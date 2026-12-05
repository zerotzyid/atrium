import React from 'react';

export interface CardProps {
    className?: string;
    children: React.ReactNode;
    padded?: boolean;
    style?: React.CSSProperties;
}

export const Card: React.FC<CardProps> = ({ className = '', children, padded = false, style }) => (
    <div
        className={`min-w-0 max-w-full rounded-xl border border-line bg-surface ${padded ? 'p-4' : ''} ${className}`}
        style={style}
    >
        {children}
    </div>
);

export const CardHeader: React.FC<CardProps> = ({ className = '', children }) => (
    <div className={`px-4 py-3 border-b border-line ${className}`}>{children}</div>
);

export const CardTitle: React.FC<CardProps> = ({ className = '', children }) => (
    <h3 className={`text-sm font-semibold text-ink ${className}`}>{children}</h3>
);

/**
 * Section label: 11px uppercase, letter-spacing .08em, muted (design token).
 */
export const SectionLabel: React.FC<CardProps> = ({ className = '', children }) => (
    <div className={`text-[11px] tracking-[0.08em] uppercase text-muted ${className}`}>{children}</div>
);

export const CardContent: React.FC<CardProps> = ({ className = '', children }) => (
    <div className={`px-4 py-3 ${className}`}>{children}</div>
);

export default Card;

import React from 'react';

export interface SkeletonProps {
    className?: string;
    lines?: number;
}

/** Loading skeleton using design tokens. */
const Skeleton: React.FC<SkeletonProps> = ({ className = '', lines = 0 }) => {
    if (lines > 0) {
        return (
            <div className={`space-y-2 ${className}`}>
                {Array.from({ length: lines }).map((_, i) => (
                    <div key={i} className="h-3.5 rounded bg-surface2 animate-pulse" style={{ width: `${100 - i * 7}%` }} />
                ))}
            </div>
        );
    }
    return <div className={`rounded bg-surface2 animate-pulse ${className}`} />;
};

export const SkeletonCard: React.FC = () => (
    <div className="rounded-xl border border-line bg-surface p-4 space-y-3">
        <Skeleton className="h-3 w-24" />
        <Skeleton className="h-6 w-32" />
    </div>
);

export const SkeletonTable: React.FC<{ rows?: number }> = ({ rows = 3 }) => (
    <div className="rounded-xl border border-line bg-surface p-4 space-y-3">
        {Array.from({ length: rows }).map((_, i) => (
            <Skeleton key={i} className="h-8 w-full" />
        ))}
    </div>
);

export default Skeleton;
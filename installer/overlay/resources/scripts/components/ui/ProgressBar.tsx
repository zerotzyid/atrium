import React from 'react';

export interface ProgressBarProps {
    value: number;
    max?: number;
    label?: string;
    className?: string;
}

/** Thin 4px progress bar using design tokens only. */
const ProgressBar: React.FC<ProgressBarProps> = ({ value, max = 100, label, className = '' }) => {
    const pct = Math.max(0, Math.min(100, max === 0 ? 0 : (value / max) * 100));
    return (
        <div className={`h-1 rounded bg-surface2 overflow-hidden ${className}`} role="progressbar" aria-valuenow={value} aria-valuemax={max} aria-label={label}>
            <div className="h-full rounded bg-ink transition-[width] duration-200" style={{ width: `${pct}%` }} />
        </div>
    );
};

export default ProgressBar;
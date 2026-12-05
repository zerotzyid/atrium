import React from 'react';
import Icon, { IconName } from '@/components/ui/icons';
import { SectionLabel } from '@/components/ui/Card';

export interface StatCardProps {
    label: string;
    value: string;
    unit?: string;
    icon: IconName;
    spark?: number[];
}

/** SVG sparkline (no hardcoded colors; stroke uses currentColor). */
const Sparkline: React.FC<{ points: number[] }> = ({ points }) => {
    if (points.length < 2) return null;
    const w = 100;
    const h = 32;
    const min = Math.min(...points);
    const max = Math.max(...points);
    const span = max - min || 1;
    const coords = points
        .map((p, i) => {
            const x = (i / (points.length - 1)) * w;
            const y = h - ((p - min) / span) * (h - 4) - 2;
            return `${x.toFixed(1)},${y.toFixed(1)}`;
        })
        .join(' ');
    return (
        <svg viewBox={`0 0 ${w} ${h}`} className="w-full h-8 text-ink" preserveAspectRatio="none" aria-hidden="true">
            <polyline points={coords} fill="none" stroke="currentColor" strokeWidth={1.5} vectorEffect="non-scaling-stroke" />
        </svg>
    );
};

const StatCard: React.FC<StatCardProps> = ({ label, value, unit, icon, spark }) => (
    <div className="min-w-0 rounded-xl border border-line bg-surface p-4">
        <div className="flex justify-between items-start">
            <SectionLabel>{label}</SectionLabel>
            <Icon name={icon} size={14} className="text-muted" />
        </div>
        <div className="flex items-baseline gap-1 mt-2">
            <span className="min-w-0 text-2xl font-semibold mono text-ink break-words">{value}</span>
            {unit && <span className="shrink-0 text-xs text-muted">{unit}</span>}
        </div>
        {spark && spark.length > 1 && (
            <div className="mt-2">
                <Sparkline points={spark} />
            </div>
        )}
    </div>
);

export default StatCard;

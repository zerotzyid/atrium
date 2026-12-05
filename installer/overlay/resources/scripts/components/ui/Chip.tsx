import React from 'react';
import Icon, { IconName } from '@/components/ui/icons';

export type StatusTone = 'ok' | 'warn' | 'err' | 'muted';

const toneVar: Record<StatusTone, string> = {
    ok: 'var(--success)',
    warn: 'var(--warning)',
    err: 'var(--danger)',
    muted: 'var(--text-muted)',
};

export interface ChipProps {
    children: React.ReactNode;
    tone?: StatusTone;
    icon?: IconName;
    className?: string;
}

export const Chip: React.FC<ChipProps> = ({ children, tone = 'muted', icon, className = '' }) => (
    <span
        className={`inline-flex items-center gap-1.5 text-[11px] px-2 py-0.5 rounded-full border border-line bg-surface2 text-muted whitespace-nowrap shrink-0 ${className}`}
    >
        {tone !== 'muted' && (
            <span className="w-1.5 h-1.5 rounded-full shrink-0" style={{ background: toneVar[tone] }} />
        )}
        {icon && <Icon name={icon} size={12} />}
        {children}
    </span>
);

export default Chip;
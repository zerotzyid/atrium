import React from 'react';
import Icon, { IconName } from '@/components/ui/icons';

export interface EmptyStateProps {
    icon?: IconName;
    title: string;
    description?: string;
    action?: React.ReactNode;
}

const EmptyState: React.FC<EmptyStateProps> = ({ icon = 'package', title, description, action }) => (
    <div className="flex flex-col items-center justify-center gap-2 py-10 text-center">
        <div className="w-10 h-10 rounded-lg grid place-items-center border border-line bg-surface2 text-muted">
            <Icon name={icon} size={18} />
        </div>
        <div className="text-sm font-medium text-ink">{title}</div>
        {description && <div className="text-xs text-muted max-w-xs">{description}</div>}
        {action && <div className="mt-2">{action}</div>}
    </div>
);

export default EmptyState;
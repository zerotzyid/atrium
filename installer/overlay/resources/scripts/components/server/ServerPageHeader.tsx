import React from 'react';
import { Chip, StatusTone } from '@/components/ui/Chip';

export interface ServerPageHeaderProps {
    chip?: string;
    chipTone?: StatusTone;
    title: string;
    description?: string;
    actions?: React.ReactNode;
}

/**
 * Reference-style page header used by every server sub-page: status chip, title,
 * supporting text, and action buttons that wrap below on narrow screens.
 */
const ServerPageHeader: React.FC<ServerPageHeaderProps> = ({ chip, chipTone = 'muted', title, description, actions }) => (
    <div className={'flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5'}>
        <div className={'flex-1 min-w-0'}>
            {chip && <Chip tone={chipTone}>{chip}</Chip>}
            <h1 className={'text-2xl font-semibold tracking-tight mt-2 text-ink break-words'}>{title}</h1>
            {description && <p className={'text-sm text-muted mt-0.5 break-words'}>{description}</p>}
        </div>
        {actions && <div className={'flex flex-wrap gap-2 sm:justify-end'}>{actions}</div>}
    </div>
);

export default ServerPageHeader;
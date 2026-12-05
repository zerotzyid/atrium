import React from 'react';
import { Chip, StatusTone } from '@/components/ui/Chip';

export interface PageHeaderProps {
    chip?: string;
    chipTone?: StatusTone;
    title: string;
    description?: string;
    actions?: React.ReactNode;
}

const PageHeader: React.FC<PageHeaderProps> = ({ chip, chipTone = 'muted', title, description, actions }) => (
    <div className="flex flex-wrap items-start sm:items-end justify-between gap-3 mb-5">
        <div className="flex-1">
            {chip && <Chip tone={chipTone}>{chip}</Chip>}
            <h1 className="text-2xl font-semibold tracking-tight mt-2 text-ink break-words">{title}</h1>
            {description && <p className="text-muted mt-0.5 break-words">{description}</p>}
        </div>
        {actions && <div className="flex max-w-full flex-wrap gap-2">{actions}</div>}
    </div>
);

export default PageHeader;
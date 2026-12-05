import React from 'react';

export interface Tab {
    id: string;
    label: string;
}

export interface TabsProps {
    tabs: Tab[];
    active: string;
    onChange: (id: string) => void;
    className?: string;
}

/** Underline tabs (2px), per the reference design. */
const Tabs: React.FC<TabsProps> = ({ tabs, active, onChange, className = '' }) => (
    <div className={`flex overflow-x-auto border-b border-line ${className}`} role="tablist">
        {tabs.map((t) => (
            <button
                key={t.id}
                role="tab"
                aria-selected={active === t.id}
                onClick={() => onChange(t.id)}
                className={`px-3.5 py-2.5 text-[13px] whitespace-nowrap border-b-2 transition-colors duration-150 focus-visible:ring-2 focus-visible:ring-line ${
                    active === t.id ? 'text-ink border-ink' : 'text-muted border-transparent hover:text-ink'
                }`}
            >
                {t.label}
            </button>
        ))}
    </div>
);

export default Tabs;
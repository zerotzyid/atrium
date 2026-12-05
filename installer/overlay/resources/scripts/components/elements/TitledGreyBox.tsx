import React, { memo } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { IconProp } from '@fortawesome/fontawesome-svg-core';
import isEqual from 'react-fast-compare';

interface Props {
    icon?: IconProp;
    title: string | React.ReactNode;
    className?: string;
    children: React.ReactNode;
}

const TitledGreyBox = ({ icon, title, children, className }: Props) => (
    <div
        className={className}
        style={{
            borderRadius: 12,
            border: '1px solid var(--border)',
            background: 'var(--surface)',
            overflow: 'hidden',
        }}
    >
        <div
            style={{
                padding: '0.75rem 1rem',
                borderBottom: '1px solid var(--border)',
            }}
        >
            {typeof title === 'string' ? (
                <p
                    style={{
                        fontSize: '11px',
                        letterSpacing: '0.08em',
                        textTransform: 'uppercase',
                        color: 'var(--text-muted)',
                        margin: 0,
                    }}
                >
                    {icon && (
                        <FontAwesomeIcon icon={icon} style={{ marginRight: '0.5rem', color: 'var(--text-muted)' }} />
                    )}
                    {title}
                </p>
            ) : (
                title
            )}
        </div>
        <div style={{ padding: '1rem' }}>{children}</div>
    </div>
);

export default memo(TitledGreyBox, isEqual);

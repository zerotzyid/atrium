import React from 'react';
import Icon from '@/components/elements/Icon';
import { IconDefinition } from '@fortawesome/free-solid-svg-icons';
import classNames from 'classnames';
import styles from './style.module.css';
import useFitText from 'use-fit-text';
import CopyOnClick from '@/components/elements/CopyOnClick';

interface StatBlockProps {
    title: string;
    copyOnClick?: string;
    color?: string | undefined;
    icon: IconDefinition;
    children: React.ReactNode;
    className?: string;
}

const colorMap: Record<string, { bar: string; iconBg: string; iconText: string }> = {
    'bg-red-500': { bar: 'var(--danger)', iconBg: 'var(--danger)', iconText: '#fff' },
    'bg-yellow-500': { bar: 'var(--warning)', iconBg: 'var(--warning)', iconText: '#111' },
    'bg-green-500': { bar: 'var(--success)', iconBg: 'var(--success)', iconText: '#111' },
};

export default ({ title, copyOnClick, icon, color, className, children }: StatBlockProps) => {
    const { fontSize, ref } = useFitText({ minFontSize: 8, maxFontSize: 500 });

    const mapped = color ? colorMap[color] : undefined;

    return (
        <CopyOnClick text={copyOnClick}>
            <div
                className={classNames(styles.stat_block, className)}
                style={{
                    background: 'var(--surface)',
                    border: '1px solid var(--border)',
                    borderRadius: 12,
                }}
            >
                <div className={styles.status_bar} style={{ background: mapped ? mapped.bar : 'var(--surface-2)' }} />
                <div
                    className={styles.icon}
                    style={{
                        background: mapped ? mapped.iconBg : 'var(--surface-2)',
                        color: mapped ? mapped.iconText : 'var(--text)',
                    }}
                >
                    <Icon icon={icon} className={mapped ? '' : 'text-[var(--text)]'} />
                </div>
                <div className={'flex flex-col justify-center overflow-hidden w-full'}>
                    <p
                        className={'font-header font-medium leading-tight text-xs md:text-sm'}
                        style={{ color: 'var(--text-muted)' }}
                    >
                        {title}
                    </p>
                    <div
                        ref={ref}
                        className={'h-[1.75rem] w-full font-semibold truncate'}
                        style={{ fontSize, color: 'var(--text)' }}
                    >
                        {children}
                    </div>
                </div>
            </div>
        </CopyOnClick>
    );
};

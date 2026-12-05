import React, { useState } from 'react';
import Icon from '@/components/ui/icons';
import useEventListener from '@/plugins/useEventListener';
import SearchModal from '@/components/dashboard/search/SearchModal';
import Tooltip from '@/components/elements/tooltip/Tooltip';

export default () => {
    const [visible, setVisible] = useState(false);

    useEventListener('keydown', (e: KeyboardEvent) => {
        if (['input', 'textarea'].indexOf(((e.target as HTMLElement).tagName || 'input').toLowerCase()) < 0) {
            if (!visible && ((e.metaKey && e.key.toLowerCase() === '/') || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k'))) {
                e.preventDefault();
                setVisible(true);
            }
        }
    });

    return (
        <>
            {visible && <SearchModal appear visible={visible} onDismissed={() => setVisible(false)} />}
            <Tooltip placement={'bottom'} content={'Search (⌘/)'}>
                <button
                    type='button'
                    onClick={() => setVisible(true)}
                    className='flex min-w-0 items-center gap-2 h-9 px-2 sm:px-3 rounded-lg border transition-colors w-full'
                    style={{ borderColor: 'var(--border)', background: 'var(--surface-2)', color: 'var(--text-muted)' }}
                    aria-label='Search'
                >
                    <Icon name='search' size={14} />
                    <span className='text-sm truncate'>Cari server...</span>
                </button>
            </Tooltip>
        </>
    );
};

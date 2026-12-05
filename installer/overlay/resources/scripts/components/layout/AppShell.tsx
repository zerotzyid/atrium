import React, { useState } from 'react';
import { useStoreState } from 'easy-peasy';
import useSWR from 'swr';
import Icon from '@/components/ui/icons';
import { ApplicationStore } from '@/state';
import Sidebar from '@/components/layout/Sidebar';
import BottomTabs from '@/components/layout/BottomTabs';
import SearchContainer from '@/components/dashboard/search/SearchContainer';
import { getInvoices } from '@/api/billing/getBillingData';
import getServers from '@/api/getServers';

export interface AppShellProps {
    children: React.ReactNode;
}

const AppShell: React.FC<AppShellProps> = ({ children }) => {
    const [mode, setMode] = useState<string>(() => {
        try {
            return localStorage.getItem('theme-mode') || document.documentElement.getAttribute('data-theme') || 'dark';
        } catch (e) {
            return 'dark';
        }
    });
    const username = useStoreState((state: ApplicationStore) => state.user.data?.username || 'User');

    const { data: invoices } = useSWR(['shell-invoices'], () => getInvoices(), { revalidateOnFocus: false });
    const { data: servers } = useSWR(['shell-servers'], () => getServers({ page: 1 }), { revalidateOnFocus: false });
    const pendingInvoices = (invoices || []).filter((i: { status: string }) => i.status === 'pending').length;
    const serverCount = servers?.pagination?.total ?? servers?.items?.length ?? 0;

    React.useEffect(() => {
        document.documentElement.setAttribute('data-theme', mode);
        document.body && document.body.setAttribute('data-theme', mode);
        try {
            localStorage.setItem('theme-mode', mode);
        } catch (e) {
            /* ignore */
        }
    }, [mode]);

    return (
        <div className="min-h-screen w-full max-w-full min-w-0 flex bg-canvas text-ink">
            <Sidebar pendingInvoices={pendingInvoices} serverCount={serverCount} />
            <div className="flex-1 flex flex-col min-w-0">
                <header
                    className="sticky top-0 z-20 flex min-w-0 items-center gap-2 sm:gap-3 px-4 md:px-8 py-3 border-b border-line"
                    style={{
                        background: 'color-mix(in srgb, var(--bg) 85%, transparent)',
                        backdropFilter: 'blur(10px)',
                    }}
                >
                    <div className="relative flex-1 min-w-0 max-w-md flex items-center gap-2">
                        <SearchContainer />
                        <span className="hidden sm:inline-flex mono text-[11px] px-2 py-0.5 rounded-full border border-line bg-surface2 text-muted">
                            Ctrl K
                        </span>
                    </div>
                    <button
                        onClick={() => setMode((m) => (m === 'dark' ? 'light' : 'dark'))}
                        className="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-line bg-surface2 text-ink transition-colors hover:border-muted"
                        aria-label="Ganti tema"
                    >
                        <Icon name="sun-moon" size={16} />
                    </button>
                    <button
                        className="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-line bg-surface2 text-ink transition-colors hover:border-muted"
                        aria-label="Notifikasi"
                    >
                        <Icon name="bell" size={16} />
                    </button>
                    <div className="hidden sm:flex items-center gap-2">
                        <div className="w-8 h-8 rounded-full grid place-items-center text-xs font-semibold border border-line bg-surface2 text-ink">
                            {username.slice(0, 2).toUpperCase()}
                        </div>
                    </div>
                </header>
                <main className="flex-1 min-w-0 max-w-full">
                    <div className="desktop-main-padding w-full max-w-6xl min-w-0 mx-auto px-4 md:px-8 py-6 pb-24">{children}</div>
                </main>
            </div>
            <BottomTabs />
        </div>
    );
};

export default AppShell;

import React, { useState } from 'react';
import { NavLink } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import Icon from '@/components/ui/icons';
import http from '@/api/http';

const tabs = [
    { to: '/', icon: 'layout-dashboard' as const, label: 'Home', exact: true },
    { to: '/billing', icon: 'wallet' as const, label: 'Billing' },
    { to: '/packages', icon: 'package' as const, label: 'Paket' },
    { to: '/servers', icon: 'server' as const, label: 'Server' },
    { to: '/tickets', icon: 'life-buoy' as const, label: 'Tiket' },
    { to: '/affiliate', icon: 'users' as const, label: 'Affiliate' },
    { to: '/account', icon: 'user' as const, label: 'Akun' },
];

/** Bottom tab bar for <860px, responsive with horizontal scroll on narrow screens. */
const BottomTabs: React.FC = () => {
    const rootAdmin = useStoreState((state: ApplicationStore) => Boolean(state.user.data?.rootAdmin));
    const [loggingOut, setLoggingOut] = useState(false);

    const handleLogout = () => {
        if (loggingOut) return;
        setLoggingOut(true);
        http.post('/auth/logout').finally(() => {
            window.location.href = '/auth/login';
        });
    };

    return (
        <nav
            className="mobile-bottom-tabs fixed bottom-0 inset-x-0 z-30 border-t border-line bg-surface overflow-x-auto px-2 pt-2"
            style={{
                paddingBottom: 'calc(8px + env(safe-area-inset-bottom, 0px))',
                scrollbarWidth: 'none',
            }}
            aria-label="Navigasi bawah"
        >
            <div className="flex w-full min-w-max items-center justify-around gap-1">
                {tabs.map((t) => (
                    <NavLink
                        key={t.label}
                        to={t.to}
                        exact={t.exact}
                        className="flex min-w-[58px] flex-1 flex-col items-center gap-1 px-2 py-1 text-[11px] text-muted rounded-lg transition-colors duration-150 whitespace-nowrap hover:text-ink"
                        activeClassName="!text-ink bg-surface2"
                    >
                        <Icon name={t.icon} size={19} />
                        <span>{t.label}</span>
                    </NavLink>
                ))}
                {rootAdmin && (
                    <a
                        href="/admin"
                        className="flex min-w-[58px] flex-1 flex-col items-center gap-1 px-2 py-1 text-[11px] text-muted rounded-lg transition-colors duration-150 whitespace-nowrap hover:text-ink"
                    >
                        <Icon name="shield-check" size={19} />
                        <span>Admin</span>
                    </a>
                )}
                <button
                    type="button"
                    onClick={handleLogout}
                    disabled={loggingOut}
                    className="flex min-w-[58px] flex-1 flex-col items-center gap-1 px-2 py-1 text-[11px] text-err rounded-lg transition-colors duration-150 whitespace-nowrap hover:bg-surface2 disabled:opacity-50"
                >
                    <Icon name="log-out" size={19} />
                    <span>{loggingOut ? 'Keluar...' : 'Logout'}</span>
                </button>
            </div>
        </nav>
    );
};

export default BottomTabs;

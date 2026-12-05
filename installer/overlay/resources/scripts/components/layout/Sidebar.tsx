import React from 'react';
import { NavLink } from 'react-router-dom';
import Icon from '@/components/ui/icons';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';

export interface SidebarProps {
    pendingInvoices: number;
    serverCount: number;
}

const Sidebar: React.FC<SidebarProps> = ({ pendingInvoices, serverCount }) => {
    const name = useStoreState((state: ApplicationStore) => state.settings.data!.name);
    const rootAdmin = useStoreState((state: ApplicationStore) => state.user.data!.rootAdmin);
    const username = useStoreState((state: ApplicationStore) => state.user.data?.username || 'User');

    const items = [
        { to: '/', icon: 'layout-dashboard' as const, label: 'Dashboard', exact: true },
        { to: '/servers', icon: 'server' as const, label: 'Server' },
        { to: '/billing', icon: 'wallet' as const, label: 'Billing', badge: pendingInvoices > 0 ? pendingInvoices : undefined },
        { to: '/packages', icon: 'package' as const, label: 'Paket' },
        { to: '/tickets', icon: 'life-buoy' as const, label: 'Tiket' },
        { to: '/affiliate', icon: 'users' as const, label: 'Affiliate' },
        { to: '/account/api', icon: 'key-round' as const, label: 'API Keys' },
    ];

    return (
        <aside
            className="desktop-sidebar w-60 shrink-0 border-r border-line bg-surface p-4 sticky top-0 h-screen flex-col gap-1"
            aria-label="Navigasi utama"
        >
            <div className="flex items-center gap-2 px-1 pb-4">
                <div className="w-7 h-7 rounded-lg grid place-items-center bg-accent text-accentink">
                    <Icon name="hexagon" size={16} />
                </div>
                <b className="tracking-tight text-ink truncate">{name}</b>
            </div>
            <div className="text-[11px] tracking-[0.08em] uppercase text-muted px-2 pb-1">Menu</div>
            <nav className="flex-1 space-y-1 overflow-y-auto">
                {items.map((it) => (
                    <NavLink
                        key={it.to + it.label}
                        to={it.to}
                        exact={(it as { exact?: boolean }).exact}
                        className="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-muted border border-transparent hover:text-ink hover:bg-surface2 transition-colors duration-150"
                        activeClassName="!text-ink !bg-surface2 !border-line"
                    >
                        <Icon name={it.icon} size={16} />
                        <span className="flex-1">{it.label}</span>
                        {it.badge !== undefined && (
                            <span className="text-[11px] px-2 py-0.5 rounded-full border border-line bg-surface2 text-muted mono">
                                {it.badge}
                            </span>
                        )}
                    </NavLink>
                ))}
                {rootAdmin && (
                    <a
                        href="/admin"
                        className="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-muted border border-transparent hover:text-ink hover:bg-surface2 transition-colors duration-150"
                    >
                        <Icon name="settings" size={16} />
                        <span>Admin</span>
                    </a>
                )}
            </nav>
            <div className="rounded-xl border border-line bg-surface p-3">
                <div className="flex justify-between mb-2">
                    <span className="text-[11px] tracking-[0.08em] uppercase text-muted">Server aktif</span>
                    <span className="mono text-xs text-ink">{serverCount}</span>
                </div>
                <div className="text-xs text-muted mt-1">Kelola server Anda dari menu Server.</div>
            </div>
            <NavLink
                to="/account"
                className="flex items-center gap-2 px-1 pt-3 rounded-lg"
                activeClassName="text-ink"
            >
                <div className="w-8 h-8 rounded-full grid place-items-center text-xs font-semibold border border-line bg-surface2 text-ink">
                    {username.slice(0, 2).toUpperCase()}
                </div>
                <div className="leading-tight">
                    <div className="text-sm font-medium text-ink">{username}</div>
                    <div className="text-xs text-muted">{rootAdmin ? 'Administrator' : 'Pelanggan'}</div>
                </div>
            </NavLink>
        </aside>
    );
};

export default Sidebar;

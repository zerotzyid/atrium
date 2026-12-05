import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Server } from '@/api/server/getServer';
import getServers from '@/api/getServers';
import useSWR from 'swr';
import { PaginatedResult } from '@/api/http';
import { useStoreState } from 'easy-peasy';
import { usePersistedState } from '@/plugins/usePersistedState';
import useFlash from '@/plugins/useFlash';
import { useActivityLogs } from '@/api/account/activity';
import { formatDistanceToNow } from 'date-fns';
import Icon from '@/components/ui/icons';
import { Chip } from '@/components/ui/Chip';
import Button from '@/components/ui/Button';
import StatCard from '@/components/ui/StatCard';
import { Card, SectionLabel } from '@/components/ui/Card';
import { SkeletonCard } from '@/components/ui/Skeleton';
import PageHeader from '@/components/ui/PageHeader';
import ServerTable from '@/components/dashboard/ServerTable';
import ServersUsageChart from '@/components/dashboard/ServersUsageChart';
import { formatIdr } from '@/utils/currency';
import { getBalance, getInvoices } from '@/api/billing/getBillingData';
import Pagination from '@/components/elements/Pagination';

const greetingFor = (): string => {
    const hour = new Date().getHours();
    return hour < 11 ? 'Selamat pagi' : hour < 15 ? 'Selamat siang' : hour < 18 ? 'Selamat sore' : 'Selamat malam';
};

const activityIcon = (event: string): 'log-in' | 'credit-card' | 'power' | 'package' => {
    if (event.includes('auth')) return 'log-in';
    if (event.includes('power')) return 'power';
    if (event.includes('server:install') || event.includes('egg')) return 'package';
    return 'credit-card';
};

export default () => {
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const uuid = useStoreState((state) => state.user.data!.uuid);
    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const username = useStoreState((state) => state.user.data?.username || 'User');
    const [showOnlyAdmin, setShowOnlyAdmin] = usePersistedState(`${uuid}:show_all_servers`, false);
    const [page, setPage] = useState(1);

    const { data: servers, error } = useSWR<PaginatedResult<Server>>(
        ['/api/client/servers', showOnlyAdmin && rootAdmin, page],
        () => getServers({ page, type: showOnlyAdmin && rootAdmin ? 'admin' : undefined })
    );

    // Real data only: balance, invoices, activity log.
    const { data: balance } = useSWR<number>(['billing-balance'], () => getBalance(), { revalidateOnFocus: false });
    const { data: invoices } = useSWR(['billing-invoices'], () => getInvoices(), { revalidateOnFocus: false });
    const { data: activityLogs } = useActivityLogs({ per_page: 5 } as any);

    useEffect(() => {
        if (error) clearAndAddHttpError({ key: 'dashboard', error });
        if (!error) clearFlashes('dashboard');
    }, [error]);

    const serverCount = servers?.pagination?.total ?? servers?.items?.length ?? 0;
    const pendingInvoices = (invoices || []).filter((i: { status: string }) => i.status === 'pending').length;
    const activityItems = (activityLogs?.items || []).slice(0, 5);

    return (
        <div className="space-y-5">
            <PageHeader
                chip={'Semua sistem normal'}
                chipTone="ok"
                title={`${greetingFor()}, ${username}`}
                description={'Ringkasan server, billing, dan aktivitas akun Anda.'}
                actions={
                    <>
                        <Link to="/billing">
                            <Button icon="plus">Topup</Button>
                        </Link>
                        <Link to="/packages">
                            <Button variant="primary" icon="rocket">
                                Buat Server
                            </Button>
                        </Link>
                    </>
                }
            />

            <div className="stats-grid grid grid-cols-2 lg:grid-cols-4 gap-3 mb-3">
                <StatCard label="Server aktif" value={String(serverCount)} unit="server" icon="server" />
                <StatCard
                    label="Saldo"
                    value={balance !== undefined ? formatIdr(balance) : '—'}
                    unit="IDR"
                    icon="wallet"
                />
                <StatCard label="Invoice" value={invoices ? String(pendingInvoices) : '—'} unit="pending" icon="receipt" />
                <StatCard
                    label="Aktivitas"
                    value={activityLogs ? String(activityItems.length) : '—'}
                    unit="terbaru"
                    icon="activity"
                />
            </div>

            <div className="grid lg:grid-cols-3 gap-3 min-w-0">
                <Card className="min-w-0 p-4 lg:col-span-2">
                    <div className="flex flex-wrap justify-between items-start gap-2 mb-3">
                        <div>
                            <SectionLabel>Pemantauan real-time</SectionLabel>
                            <div className="font-medium text-ink">CPU &amp; Memori</div>
                        </div>
                        <Chip tone="ok">Live</Chip>
                    </div>
                    <ServersUsageChart servers={servers?.items || []} />
                </Card>

                <Card className="min-w-0 p-4">
                    <SectionLabel className="mb-3">Aktivitas terbaru</SectionLabel>
                    <ul className="space-y-3">
                        {activityItems.length === 0 && <li className="text-sm text-muted">Belum ada aktivitas.</li>}
                        {activityItems.map((a) => (
                            <li key={a.id} className="flex gap-3 items-center">
                                <div className="w-7 h-7 shrink-0 rounded-lg grid place-items-center border border-line bg-surface2 text-ink">
                                    <Icon name={activityIcon(a.event || '')} size={12} />
                                </div>
                                <div className="min-w-0 flex-1 text-sm text-ink truncate">{a.event || 'Aktivitas'}</div>
                                <span className="text-xs text-muted whitespace-nowrap">
                                    {a.timestamp ? formatDistanceToNow(new Date(a.timestamp), { addSuffix: true }) : ''}
                                </span>
                            </li>
                        ))}
                    </ul>
                </Card>

                <div className="min-w-0 lg:col-span-3">
                    {rootAdmin && (
                        <div className="mb-2 flex justify-end items-center gap-2">
                            <span className="text-xs text-muted">
                                {showOnlyAdmin ? 'Menampilkan server pengguna lain' : 'Menampilkan server Anda'}
                            </span>
                            <button
                                onClick={() => setShowOnlyAdmin((s) => !s)}
                                className="px-2 py-1 rounded-lg border border-line bg-surface2 text-xs text-ink hover:border-muted transition-colors"
                            >
                                Ganti
                            </button>
                        </div>
                    )}
                    {!servers ? (
                        <Card>
                            <SkeletonCard />
                        </Card>
                    ) : (
                        <Pagination data={servers} onPageSelect={setPage}>
                            {({ items }) => <ServerTable servers={items} showAll={showOnlyAdmin} showUsage showViewAll />}
                        </Pagination>
                    )}
                </div>
            </div>
        </div>
    );
};

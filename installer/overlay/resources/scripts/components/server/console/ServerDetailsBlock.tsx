import React, { useEffect, useMemo, useState } from 'react';
import classNames from 'classnames';
import { bytesToString, mbToBytes } from '@/lib/formatters';
import { ServerContext } from '@/state/server';
import { SocketEvent, SocketRequest } from '@/components/server/events';
import UptimeDuration from '@/components/server/UptimeDuration';
import useWebsocketEvent from '@/plugins/useWebsocketEvent';
import { capitalize } from '@/lib/strings';

type Stats = Record<'memory' | 'cpu' | 'disk' | 'uptime' | 'rx' | 'tx', number>;

/** Reference-style small stat card: uppercase label + mono value. */
const StatCard: React.FC<{ label: string; children: React.ReactNode }> = ({ label, children }) => (
    <div className={'rounded-xl border border-line bg-surface p-3 min-w-0'}>
        <div className={'text-[11px] tracking-[0.08em] uppercase text-muted'}>{label}</div>
        <div className={'mono text-sm text-ink mt-1 break-words'}>{children}</div>
    </div>
);

const ServerDetailsBlock = ({ className }: { className?: string }) => {
    const [stats, setStats] = useState<Stats>({ memory: 0, cpu: 0, disk: 0, uptime: 0, tx: 0, rx: 0 });

    const status = ServerContext.useStoreState((state) => state.status.value);
    const connected = ServerContext.useStoreState((state) => state.socket.connected);
    const instance = ServerContext.useStoreState((state) => state.socket.instance);
    const limits = ServerContext.useStoreState((state) => state.server.data!.limits);

    const textLimits = useMemo(
        () => ({
            memory: limits?.memory ? bytesToString(mbToBytes(limits.memory)) : null,
            disk: limits?.disk ? bytesToString(mbToBytes(limits.disk)) : null,
        }),
        [limits]
    );

    const allocation = ServerContext.useStoreState((state) => {
        const match = state.server.data!.allocations.find((allocation) => allocation.isDefault);

        return !match ? 'n/a' : `${match.alias || match.ip}:${match.port}`;
    });

    useEffect(() => {
        if (!connected || !instance) {
            return;
        }

        instance.send(SocketRequest.SEND_STATS);
    }, [instance, connected]);

    useWebsocketEvent(SocketEvent.STATS, (data) => {
        let stats: any = {};
        try {
            stats = JSON.parse(data);
        } catch (e) {
            return;
        }

        setStats({
            memory: stats.memory_bytes,
            cpu: stats.cpu_absolute,
            disk: stats.disk_bytes,
            tx: stats.network.tx_bytes,
            rx: stats.network.rx_bytes,
            uptime: stats.uptime || 0,
        });
    });

    const offline = status === 'offline' || status === null;

    return (
        <div className={classNames('grid grid-cols-2 gap-3 content-start', className)}>
            <StatCard label={'Address'}>{allocation}</StatCard>
            <StatCard label={'Uptime'}>
                {status === null ? 'Offline' : stats.uptime > 0 ? <UptimeDuration uptime={stats.uptime / 1000} /> : capitalize(status)}
            </StatCard>
            <StatCard label={'CPU'}>{offline ? 'Offline' : `${stats.cpu.toFixed(2)}%`}</StatCard>
            <StatCard label={'Memori'}>
                {offline ? 'Offline' : `${bytesToString(stats.memory)} / ${textLimits.memory ?? '∞'}`}
            </StatCard>
            <StatCard label={'Disk'}>{`${bytesToString(stats.disk)} / ${textLimits.disk ?? '∞'}`}</StatCard>
            <StatCard label={'Network'}>
                {offline ? 'Offline' : `${bytesToString(stats.rx)} ↓ · ${bytesToString(stats.tx)} ↑`}
            </StatCard>
        </div>
    );
};

export default ServerDetailsBlock;
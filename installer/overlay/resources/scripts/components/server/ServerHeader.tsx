import React, { useEffect, useState } from 'react';
import { Chip, StatusTone } from '@/components/ui/Chip';
import Can from '@/components/elements/Can';
import { ServerContext } from '@/state/server';
import PowerButtons from '@/components/server/console/PowerButtons';
import { getServerSubscription } from '@/api/billing/getBillingData';
import { formatDate } from '@/utils/currency';

const statusChip = (status: string | null): { label: string; tone: StatusTone } => {
    switch (status) {
        case 'running':
            return { label: 'Online', tone: 'ok' };
        case 'starting':
            return { label: 'Starting', tone: 'warn' };
        case 'stopping':
            return { label: 'Stopping', tone: 'warn' };
        case 'offline':
            return { label: 'Offline', tone: 'err' };
        default:
            return { label: 'Tidak diketahui', tone: 'muted' };
    }
};

/**
 * Static server header rendered once by the server layout (above the tab bar):
 * status chip, server name, node + address, and power buttons. Tab navigation
 * only swaps the content below this header.
 */
const ServerHeader: React.FC = () => {
    const name = ServerContext.useStoreState((state) => state.server.data!.name);
    const serverId = ServerContext.useStoreState((state) => state.server.data!.id);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const node = ServerContext.useStoreState((state) => state.server.data!.node);
    const allocation = ServerContext.useStoreState((state) => {
        const match = state.server.data!.allocations.find((allocation) => allocation.isDefault);

        return !match ? null : `${match.alias || match.ip}:${match.port}`;
    });

    const [expiry, setExpiry] = useState<string | null>(null);

    useEffect(() => {
        let active = true;
        if (serverId) {
            getServerSubscription(serverId)
                .then((sub) => {
                    if (active) setExpiry(sub?.current_period_end ?? null);
                })
                .catch(() => {
                    /* no subscription */
                });
        }

        return () => {
            active = false;
        };
    }, [serverId]);

    const chip = statusChip(status);

    return (
        <div className={'flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-4'}>
            <div className={'min-w-0'}>
                <div className={'flex items-center gap-2 flex-wrap'}>
                    <Chip tone={chip.tone}>{chip.label}</Chip>
                    <span className={'text-xs text-muted mono'}>
                        {expiry ? `Berakhir ${formatDate(expiry.replace(' ', 'T'))}` : 'Unlimited'}
                    </span>
                </div>
                <h1 className={'text-2xl font-semibold tracking-tight mt-2 text-ink break-words'}>{name}</h1>
                <p className={'text-xs text-muted mono mt-0.5 break-all'}>
                    Node {node}
                    {allocation ? ` · ${allocation}` : ''}
                </p>
            </div>
            <Can action={['control.start', 'control.stop', 'control.restart']} matchAny>
                <PowerButtons className={'flex-nowrap'} />
            </Can>
        </div>
    );
};

export default ServerHeader;
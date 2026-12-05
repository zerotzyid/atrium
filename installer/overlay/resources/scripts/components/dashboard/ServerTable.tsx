import React from 'react';
import { Link } from 'react-router-dom';
import { bytesToString, mbToBytes } from '@/lib/formatters';
import { Server } from '@/api/server/getServer';
import Icon from '@/components/ui/icons';
import { Card, SectionLabel } from '@/components/ui/Card';
import { Chip, StatusTone } from '@/components/ui/Chip';
import Table, { Column } from '@/components/ui/Table';
import Button from '@/components/ui/Button';
import EmptyState from '@/components/ui/EmptyState';
import { useServerUsage, toPercentages } from '@/api/server/useServerUsage';

export interface ServerTableProps {
    servers: Server[];
    showAll?: boolean;
    showUsage?: boolean;
    showViewAll?: boolean;
}

type Row = { server: Server; address: string };

/** Reference-style usage bar: track + filled portion in currentColor. */
const Bar: React.FC<{ value: number }> = ({ value }) => (
    <div className="h-1 w-full min-w-[80px] rounded bg-surface2 overflow-hidden">
        <div className="h-full rounded bg-ink transition-[width] duration-500" style={{ width: `${value}%` }} />
    </div>
);

const CpuCell: React.FC<{ server: Server }> = ({ server }) => {
    const { data } = useServerUsage(server.identifier);

    if (!data) {
        return <span className="text-xs text-muted mono">—</span>;
    }

    const { cpu } = toPercentages(server.limits, data);

    return (
        <div>
            <Bar value={cpu} />
            <span className="text-xs text-muted mono">{Math.round(cpu)}%</span>
        </div>
    );
};

const MemoryCell: React.FC<{ server: Server }> = ({ server }) => {
    const { data } = useServerUsage(server.identifier);

    if (!data) {
        return <span className="text-xs text-muted mono">—</span>;
    }

    const { memory } = toPercentages(server.limits, data);

    return (
        <div>
            <Bar value={memory} />
            <span className="text-xs text-muted mono">
                {bytesToString(data.memoryUsageInBytes, 1)} / {bytesToString(mbToBytes(server.limits.memory), 1)}
            </span>
        </div>
    );
};

const StatusCell: React.FC<{ server: Server; live: boolean }> = ({ server, live }) => {
    const { data } = useServerUsage(live ? server.identifier : undefined);

    if (server.status === 'suspended') {
        return (
            <Chip tone="err">
                Suspended
            </Chip>
        );
    }

    const state = data?.status;
    const map: Record<string, { label: string; tone: StatusTone }> = {
        running: { label: 'Online', tone: 'ok' },
        starting: { label: 'Starting', tone: 'warn' },
        stopping: { label: 'Stopping', tone: 'warn' },
        offline: { label: 'Offline', tone: 'err' },
    };
    const entry = state ? map[state] : undefined;

    return (
        <Chip tone={entry ? entry.tone : 'muted'}>
            {entry ? entry.label : server.status || 'Aktif'}
        </Chip>
    );
};

/** Reference-style server table: Nama, Node, CPU, RAM, Status, aksi. */
const ServerTable: React.FC<ServerTableProps> = ({ servers, showAll = false, showUsage = false, showViewAll = false }) => {
    const rows: Row[] = servers.map((server) => {
        const allocation = server.allocations.find((a) => a.isDefault) || server.allocations[0];
        return {
            server,
            address: allocation ? `${allocation.alias || allocation.ip}:${allocation.port}` : '-',
        };
    });

    if (rows.length === 0) {
        return (
            <Card>
                <EmptyState
                    icon="server"
                    title={showAll ? 'Tidak ada server lain' : 'Belum ada server'}
                    description={
                        showAll
                            ? 'Tidak ada server milik pengguna lain untuk ditampilkan.'
                            : 'Server akan muncul di sini setelah pembelian paket selesai diproses.'
                    }
                    action={
                        <Link to="/packages">
                            <Button variant="primary" icon="package">
                                Lihat paket
                            </Button>
                        </Link>
                    }
                />
            </Card>
        );
    }

    const usageColumns: Array<Column<Row>> = showUsage
        ? [
              {
                  header: 'CPU',
                  cell: (r) => <CpuCell server={r.server} />,
                  className: 'hidden md:table-cell w-[140px]',
              },
              {
                  header: 'RAM',
                  cell: (r) => <MemoryCell server={r.server} />,
                  className: 'hidden md:table-cell w-[150px]',
              },
          ]
        : [];

    return (
        <Card>
            <div className="flex justify-between items-center p-4 pb-2">
                <div>
                    <SectionLabel>Server Anda</SectionLabel>
                    <div className="font-medium text-ink">{rows.length} server</div>
                </div>
                {showViewAll && (
                    <Link to="/servers">
                        <Button size="sm">Lihat semua</Button>
                    </Link>
                )}
            </div>
            <Table<Row>
                minWidth={420}
                rows={rows}
                rowKey={(r) => String(r.server.uuid)}
                columns={[
                    {
                        header: 'Nama',
                        cell: (r) => (
                            <div className="flex items-center gap-3">
                                <div className="w-8 h-8 rounded-lg grid place-items-center border border-line bg-surface2 text-muted">
                                    <Icon name="server" size={14} />
                                </div>
                                <div>
                                    <div className="font-medium text-ink">{r.server.name}</div>
                                    <div className="text-xs text-muted mono">{r.address}</div>
                                </div>
                            </div>
                        ),
                    },
                    {
                        header: 'Node',
                        className: 'hidden sm:table-cell',
                        cell: (r) => <span className="text-xs text-muted uppercase">{r.server.node}</span>,
                    },
                    ...usageColumns,
                    {
                        header: 'Status',
                        cell: (r) => <StatusCell server={r.server} live={showUsage} />,
                    },
                    {
                        header: '',
                        className: 'text-right',
                        cell: (r) => (
                            <Link to={`/server/${r.server.id}`}>
                                <Button size="sm">Kelola</Button>
                            </Link>
                        ),
                    },
                ]}
            />
        </Card>
    );
};

export default ServerTable;
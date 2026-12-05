import useSWR, { responseInterface } from 'swr';
import { AxiosError } from 'axios';
import getServerResourceUsage, { ServerStats } from '@/api/server/getServerResourceUsage';

export interface ServerUsagePercentages {
    cpu: number;
    memory: number;
}

/**
 * Live resource usage for a single server, refreshed on an interval. Requests are
 * cached server-side (20s) by the panel and deduped client-side through SWR, so
 * multiple components asking for the same server share one request.
 */
const useServerUsage = (
    identifier?: string,
    refreshInterval = 15000
): responseInterface<ServerStats, AxiosError> =>
    useSWR<ServerStats>(
        identifier ? ['server-usage', identifier] : null,
        () => getServerResourceUsage(identifier as string),
        {
            refreshInterval,
            revalidateOnFocus: false,
            shouldRetryOnError: false,
        }
    );

/**
 * Percentage of a server's limits that is currently in use.
 */
const toPercentages = (
    limits: { cpu: number; memory: number },
    stats: ServerStats
): ServerUsagePercentages => {
    const memoryLimitBytes = limits.memory * 1024 * 1024;

    return {
        cpu: Math.max(0, Math.min(100, stats.cpuUsagePercent)),
        memory:
            memoryLimitBytes > 0 ? Math.max(0, Math.min(100, (stats.memoryUsageInBytes / memoryLimitBytes) * 100)) : 0,
    };
};

export { useServerUsage, toPercentages };
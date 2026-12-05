import React, { useEffect, useMemo, useRef, useState } from 'react';
import { Line } from 'react-chartjs-2';
import {
    CategoryScale,
    Chart as ChartJS,
    ChartData,
    ChartOptions,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Title,
    Tooltip,
} from 'chart.js';
import { Server } from '@/api/server/getServer';
import { useServerUsage, toPercentages } from '@/api/server/useServerUsage';

ChartJS.register(CategoryScale, Filler, Legend, LineController, LineElement, LinearScale, PointElement, Title, Tooltip);

const MAX_SAMPLES = 24;
const EMPTY_SAMPLES = 2;
const MIN_PUSH_INTERVAL = 5000;

interface Sample {
    label: string;
    cpu: number;
    memory: number;
}

interface UsageValue {
    cpu: number;
    memory: number;
    status: string;
}

const timeLabel = () =>
    new Date().toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });

/**
 * Polls one server and records its latest usage in the shared map.
 */
const UsageSampler: React.FC<{ server: Server; onValue: (identifier: string, value: UsageValue) => void }> = ({
    server,
    onValue,
}) => {
    const { data } = useServerUsage(server.identifier);

    useEffect(() => {
        if (!data) {
            return;
        }
        onValue(server.uuid, { ...toPercentages(server.limits, data), status: data.status });
    }, [data, onValue, server.limits, server.uuid]);

    return null;
};

/**
 * "Penggunaan 24 jam" card body: live CPU & Memori lines across every server on the
 * dashboard. Samples accumulate while the dashboard is open, so the chart only ever
 * shows real values — before enough samples exist a short notice is displayed.
 */
const ServersUsageChart: React.FC<{ servers: Server[]; height?: number }> = ({ servers, height = 190 }) => {
    const [samples, setSamples] = useState<Sample[]>([]);
    const [colors, setColors] = useState({ ink: '#f4f4f5', muted: '#8b8b96', grid: 'rgba(128,128,128,.12)' });
    const values = useRef<Record<string, UsageValue>>({});
    const lastPush = useRef<number>(0);

    const onValue = React.useCallback((identifier: string, value: UsageValue) => {
        values.current[identifier] = value;

        if (Date.now() - lastPush.current < MIN_PUSH_INTERVAL) {
            return;
        }
        lastPush.current = Date.now();

        const running = Object.values(values.current).filter((v) => v.status === 'running');
        if (running.length === 0) {
            return;
        }

        const cpu = running.reduce((sum, v) => sum + v.cpu, 0) / running.length;
        const memory = running.reduce((sum, v) => sum + v.memory, 0) / running.length;
        setSamples((prev) => [...prev.slice(-(MAX_SAMPLES - 1)), { label: timeLabel(), cpu, memory }]);
    }, []);

    useEffect(() => {
        const isDark = () => document.documentElement.getAttribute('data-theme') !== 'light';

        const read = () => {
            const styles = getComputedStyle(document.documentElement);
            const value = (name: string, fallback: string) => styles.getPropertyValue(name).trim() || fallback;

            setColors({
                ink: value('--text', '#f4f4f5'),
                muted: value('--text-muted', '#8b8b96'),
                grid: isDark() ? 'rgba(128,128,128,.12)' : 'rgba(0,0,0,.08)',
            });
        };

        read();
        const observer = new MutationObserver(read);
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

        return () => observer.disconnect();
    }, []);

    const data = useMemo<ChartData<'line'>>(
        () => ({
            labels: samples.map((s) => s.label),
            datasets: [
                {
                    label: 'CPU',
                    data: samples.map((s) => Number(s.cpu.toFixed(2))),
                    borderColor: colors.ink,
                    backgroundColor: colors.ink + '14',
                    borderWidth: 1.5,
                    tension: 0.4,
                    pointRadius: 0,
                    fill: true,
                },
                {
                    label: 'RAM',
                    data: samples.map((s) => Number(s.memory.toFixed(2))),
                    borderColor: colors.muted,
                    borderDash: [4, 4],
                    borderWidth: 1.5,
                    tension: 0.4,
                    pointRadius: 0,
                    fill: false,
                },
            ],
        }),
        [samples, colors]
    );

    const options = useMemo<ChartOptions<'line'>>(
        () => ({
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'index' as const, intersect: false },
            plugins: {
                legend: {
                    position: 'bottom' as const,
                    labels: { boxWidth: 8, usePointStyle: true, color: colors.muted },
                },
                tooltip: { enabled: true },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { maxTicksLimit: 6, color: colors.muted },
                },
                y: {
                    min: 0,
                    max: 100,
                    grid: { color: colors.grid },
                    ticks: { callback: (value: number | string) => `${value}%`, color: colors.muted },
                },
            },
        }),
        [colors]
    );

    const hasUsageResponse = Object.keys(values.current).length > 0;
    const hasRunningServer = Object.values(values.current).some((v) => v.status === 'running');

    return (
        <>
            <div className="w-full min-w-0" style={{ height }}>
                {samples.length < EMPTY_SAMPLES ? (
                    <div className="flex h-full items-center justify-center px-2 text-center text-sm text-muted whitespace-nowrap overflow-hidden">
                        {servers.length === 0
                            ? 'Belum ada server untuk ditampilkan.'
                            : hasUsageResponse && !hasRunningServer
                            ? 'Tidak ada server yang sedang berjalan.'
                            : 'Mengumpulkan data penggunaan server…'}
                    </div>
                ) : (
                    <Line data={data} options={options} />
                )}
            </div>
            {servers.map((server) => (
                <UsageSampler key={server.uuid} server={server} onValue={onValue} />
            ))}
        </>
    );
};

export default ServersUsageChart;
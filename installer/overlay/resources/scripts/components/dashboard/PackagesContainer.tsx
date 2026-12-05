import React, { useEffect, useState } from 'react';
import { useHistory } from 'react-router-dom';
import { getTiers } from '@/api/billing/getBillingData';
import { BillingTier } from '@/api/billing/types';
import Button from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { Chip } from '@/components/ui/Chip';
import Icon from '@/components/ui/icons';
import PageHeader from '@/components/ui/PageHeader';
import { SkeletonCard } from '@/components/ui/Skeleton';
import EmptyState from '@/components/ui/EmptyState';
import FlashMessageRender from '@/components/FlashMessageRender';
import useFlash from '@/plugins/useFlash';
import { formatIdr } from '@/utils/currency';

const Stepper: React.FC<{ step: number }> = ({ step }) => {
    const labels = ['Pilih tier', 'Pilih RAM', 'Checkout'];
    return (
        <div className="flex gap-2 mb-5 overflow-x-auto">
            {labels.map((label, i) => {
                const n = i + 1;
                const done = step > n;
                const on = step === n;
                return (
                    <div
                        key={label}
                        className={`flex items-center gap-2 px-3 py-2 rounded-lg border whitespace-nowrap ${
                            on ? 'border-ink text-ink' : 'border-line text-muted'
                        }`}
                    >
                        <span
                            className={`w-5 h-5 rounded-full grid place-items-center text-[11px] border ${
                                done ? 'bg-ink text-surface border-ink' : 'border-line'
                            }`}
                        >
                            {done ? '✓' : n}
                        </span>
                        {label}
                    </div>
                );
            })}
        </div>
    );
};

const PackagesContainer: React.FC = () => {
    const history = useHistory();
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const [loading, setLoading] = useState(true);
    const [tiers, setTiers] = useState<BillingTier[]>([]);
    const [step, setStep] = useState(1);
    const [tier, setTier] = useState<BillingTier | null>(null);

    useEffect(() => {
        let active = true;
        clearFlashes('packages');
        (async () => {
            try {
                const list = await getTiers();
                if (active) setTiers(list);
            } catch (e) {
                clearAndAddHttpError({ key: 'packages', error: e });
            } finally {
                if (active) setLoading(false);
            }
        })();
        return () => {
            active = false;
        };
    }, []);

    if (loading) {
        return (
            <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-3">
                <SkeletonCard />
                <SkeletonCard />
                <SkeletonCard />
            </div>
        );
    }

    if (tiers.length === 0) {
        return (
            <Card>
                <EmptyState
                    icon="package"
                    title="Belum ada tier aktif"
                    description="Admin belum mengaktifkan tier apa pun. Hubungi admin panel untuk informasi paket."
                />
            </Card>
        );
    }

    return (
        <div>
            <PageHeader
                chip="Paket server"
                title="Pesan server"
                description="Pilih tier, pilih RAM, lalu checkout. Server dibuat otomatis setelah pembayaran lunas."
            />
            <FlashMessageRender byKey="packages" className="mb-4" />
            <Stepper step={step} />

            {step === 1 && (
                <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-3">
                    {tiers.map((t) => (
                        <Card key={t.id} className="p-5 flex flex-col">
                            <div className="flex items-center justify-between gap-2">
                                <div className="font-semibold text-ink">{t.name}</div>
                                {t.purchase_limit_per_user !== null && (
                                    <Chip tone="muted">Maks {t.purchase_limit_per_user}/user</Chip>
                                )}
                            </div>
                            <div className="text-sm text-muted mt-1">{t.description}</div>
                            <div className="my-4">
                                <div className="text-xs text-muted">Mulai dari</div>
                                <div className="text-2xl font-semibold mono text-ink">
                                    {formatIdr(t.starting_price)}
                                    <span className="text-muted text-sm font-normal"> /bln</span>
                                </div>
                            </div>
                            {t.features?.length > 0 && (
                                <ul className="space-y-2 mb-4 text-sm text-ink flex-1">
                                    {t.features.map((f) => (
                                        <li key={f} className="flex gap-2">
                                            <Icon name="check" size={14} className="mt-0.5 text-muted" />
                                            {f}
                                        </li>
                                    ))}
                                </ul>
                            )}
                            <Button
                                block
                                icon="arrow-right"
                                onClick={() => {
                                    setTier(t);
                                    setStep(2);
                                }}
                            >
                                Pilih tier
                            </Button>
                        </Card>
                    ))}
                </div>
            )}

            {step === 2 && tier && (
                <div>
                    <Card className="p-4 mb-3">
                        <div className="flex items-center justify-between gap-2">
                            <div>
                                <div className="font-semibold text-ink">{tier.name}</div>
                                <div className="text-xs text-muted">
                                    Harga dasar {formatIdr(tier.base_price)} + {formatIdr(tier.per_gb_price)} per GB RAM
                                </div>
                            </div>
                        </div>
                    </Card>
                    <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-3">
                        {tier.plans.map((p) => (
                            <Card key={p.id} className="p-5 flex flex-col">
                                <div className="mono text-lg text-ink">{p.ram_gb} GB</div>
                                <div className="text-2xl font-semibold mono text-ink mt-2">
                                    {formatIdr(p.price)}
                                    <span className="text-muted text-sm font-normal"> /bln</span>
                                </div>
                                <ul className="space-y-1.5 mt-3 text-sm text-muted flex-1">
                                    <li>CPU {p.cpu}%</li>
                                    <li>Disk {p.disk_gb} GB</li>
                                    <li>
                                        {p.databases} database · {p.backups} backup
                                    </li>
                                </ul>
                                <Button
                                    block
                                    className="mt-3"
                                    icon="arrow-right"
                                    onClick={() => history.push(`/checkout/tier/${tier.id}/${p.id}`)}
                                >
                                    Pilih RAM
                                </Button>
                            </Card>
                        ))}
                    </div>
                </div>
            )}

            <div className="flex justify-between mt-5">
                <Button icon="arrow-left" disabled={step === 1} onClick={() => setStep(1)}>
                    Kembali
                </Button>
            </div>
        </div>
    );
};

export default PackagesContainer;
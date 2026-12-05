import React, { useEffect, useState } from 'react';
import { ServerContext } from '@/state/server';
import {
    getBalance,
    getServerSubscription,
    renewSubscriptionNow,
    setAutoOrder,
} from '@/api/billing/getBillingData';
import { BillingSubscription } from '@/api/billing/types';
import { Card, SectionLabel } from '@/components/ui/Card';
import { Chip, StatusTone } from '@/components/ui/Chip';
import Button from '@/components/ui/Button';
import { formatIdr, formatDate } from '@/utils/currency';
import useFlash from '@/plugins/useFlash';

const resultTone: Record<string, StatusTone> = {
    ok: 'ok',
    insufficient: 'warn',
    suspended: 'err',
    error: 'err',
};

const resultLabel: Record<string, string> = {
    ok: 'Perpanjangan berhasil',
    insufficient: 'Saldo kurang, menunggu topup',
    suspended: 'Server disuspend',
    error: 'Gagal memproses',
};

const Toggle: React.FC<{ checked: boolean; disabled?: boolean; onChange: (v: boolean) => void; label: string }> = ({
    checked,
    disabled,
    onChange,
    label,
}) => (
    <button
        type="button"
        role="switch"
        aria-checked={checked}
        aria-label={label}
        disabled={disabled}
        onClick={() => onChange(!checked)}
        className={`relative inline-flex h-6 w-11 shrink-0 items-center rounded-full border transition-colors duration-150 focus-visible:ring-2 focus-visible:ring-line disabled:opacity-50 disabled:pointer-events-none ${
            checked ? 'bg-accent border-accent' : 'bg-surface2 border-line'
        }`}
    >
        <span
            className={`inline-block h-4 w-4 transform rounded-full transition-transform duration-150 ${
                checked ? 'translate-x-6 bg-accentink' : 'translate-x-1 bg-muted'
            }`}
        />
    </button>
);

const AutoOrderCard: React.FC = () => {
    const serverId = ServerContext.useStoreState((state) => state.server.data!.id);
    const { clearFlashes, clearAndAddHttpError, addFlash } = useFlash();
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [renewing, setRenewing] = useState(false);
    const [subscription, setSubscription] = useState<BillingSubscription | null>(null);
    const [balance, setBalance] = useState(0);

    const load = async () => {
        clearFlashes('settings');
        try {
            const [sub, bal] = await Promise.all([getServerSubscription(serverId), getBalance()]);
            setSubscription(sub);
            setBalance(bal);
        } catch (e) {
            clearAndAddHttpError({ key: 'settings', error: e });
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, [serverId]);

    const persist = async (autoRenew: boolean, autoTopup: boolean) => {
        if (!subscription) return;
        setSaving(true);
        try {
            const updated = await setAutoOrder(subscription.id, autoRenew, autoTopup);
            setSubscription(updated);
            addFlash({
                key: 'settings',
                type: 'success',
                message: autoRenew ? 'Auto order diaktifkan.' : 'Auto order dinonaktifkan.',
            });
        } catch (e) {
            clearAndAddHttpError({ key: 'settings', error: e });
        } finally {
            setSaving(false);
        }
    };

    const renewNow = async () => {
        if (!subscription) return;
        setRenewing(true);
        try {
            const res = await renewSubscriptionNow(subscription.id);
            setSubscription(res.data);
            addFlash({ key: 'settings', type: res.result === 'ok' ? 'success' : 'error', message: res.message });
            if (res.result === 'insufficient') {
                setBalance(await getBalance());
            }
        } catch (e) {
            clearAndAddHttpError({ key: 'settings', error: e });
        } finally {
            setRenewing(false);
        }
    };

    return (
        <Card className="p-5">
            <div className="flex items-center justify-between gap-3 mb-3">
                <SectionLabel>Auto order</SectionLabel>
                {subscription && (
                    <Chip tone={subscription.status === 'active' ? 'ok' : subscription.status === 'suspended' ? 'err' : 'muted'}>
                        {subscription.status}
                    </Chip>
                )}
            </div>

            {loading ? (
                <div className="text-sm text-muted">Memuat...</div>
            ) : !subscription ? (
                <p className="text-sm text-muted">Belum ada langganan untuk server ini.</p>
            ) : (
                <div className="space-y-3 text-sm">
                    <div className="space-y-1">
                        <div className="flex justify-between gap-3">
                            <span className="text-muted">Paket</span>
                            <span className="text-ink text-right">{subscription.package?.name || `Paket #${subscription.package_id}`}</span>
                        </div>
                        <div className="flex justify-between gap-3">
                            <span className="text-muted">Berakhir</span>
                            <span className="text-ink text-right">{formatDate(subscription.current_period_end)}</span>
                        </div>
                        <div className="flex justify-between gap-3">
                            <span className="text-muted">Saldo tersedia</span>
                            <span className="mono text-ink text-right">{formatIdr(balance)}</span>
                        </div>
                    </div>

                    <div className="border-t border-line pt-3 space-y-2">
                        <div className="flex items-center justify-between gap-3">
                            <div className="min-w-0">
                                <div className="text-ink">Perpanjangan otomatis</div>
                                <div className="text-xs text-muted">Potong saldo tiap periode.</div>
                            </div>
                            <Toggle
                                label="Perpanjangan otomatis"
                                checked={subscription.auto_renew}
                                disabled={saving}
                                onChange={(v) => persist(v, subscription.auto_topup || false)}
                            />
                        </div>
                        <div className="flex items-center justify-between gap-3">
                            <div className="min-w-0">
                                <div className="text-ink">Topup otomatis</div>
                                <div className="text-xs text-muted">Buat invoice topup bila saldo kurang.</div>
                            </div>
                            <Toggle
                                label="Topup otomatis"
                                checked={subscription.auto_topup || false}
                                disabled={saving || !subscription.auto_renew}
                                onChange={(v) => persist(subscription.auto_renew, v)}
                            />
                        </div>
                    </div>

                    {subscription.grace_until && (
                        <div className="text-xs text-warn">
                            Menunggu pembayaran topup hingga {formatDate(subscription.grace_until)}.
                        </div>
                    )}

                    {subscription.last_renew_result && (
                        <div className="flex items-center gap-2 flex-wrap">
                            <Chip tone={resultTone[subscription.last_renew_result] || 'muted'}>
                                {resultLabel[subscription.last_renew_result] || subscription.last_renew_result}
                            </Chip>
                            {subscription.last_renew_at && (
                                <span className="text-xs text-muted">{formatDate(subscription.last_renew_at)}</span>
                            )}
                        </div>
                    )}

                    <Button icon="clock" block loading={renewing} onClick={renewNow}>
                        {renewing ? 'Memproses...' : 'Perpanjang sekarang'}
                    </Button>
                </div>
            )}
        </Card>
    );
};

export default AutoOrderCard;
import React, { useEffect, useRef, useState } from 'react';
import { useHistory, useParams } from 'react-router-dom';
import { getInvoice, getProvisionStatus, retryProvision } from '@/api/billing/getBillingData';
import Button from '@/components/ui/Button';
import { Card, SectionLabel } from '@/components/ui/Card';
import useFlash from '@/plugins/useFlash';
import { formatIdr } from '@/utils/currency';

const POLL_MS = 2000;

const ProvisioningContainer: React.FC = () => {
    const history = useHistory();
    const { id } = useParams<{ id: string }>();
    const { clearFlashes } = useFlash();
    const [amount, setAmount] = useState<number | null>(null);
    const [failed, setFailed] = useState(false);
    const [error, setError] = useState('');
    const [retrying, setRetrying] = useState(false);
    const pollRef = useRef<number | null>(null);

    const stopPolling = () => {
        if (pollRef.current) {
            window.clearInterval(pollRef.current);
            pollRef.current = null;
        }
    };

    useEffect(() => {
        let active = true;
        clearFlashes('provisioning');

        (async () => {
            try {
                const inv = await getInvoice(id!);
                if (!active) return;
                if (inv.type !== 'package') {
                    history.replace('/billing');
                    return;
                }
                setAmount(inv.amount);

                const tick = async () => {
                    try {
                        const res = await getProvisionStatus(id!);
                        if (!active) return;
                        if (res.status === 'success' && res.server_uuid) {
                            stopPolling();
                            history.replace(`/server/${res.server_uuid}`);
                            return;
                        }
                        if (res.status === 'failed') {
                            stopPolling();
                            setError(res.error || 'Pembuatan server gagal.');
                            setFailed(true);
                        }
                    } catch (e) {
                        // keep polling on transient errors
                    }
                };

                tick();
                pollRef.current = window.setInterval(tick, POLL_MS);
            } catch (e) {
                if (active) {
                    setError('Gagal menyiapkan proses pembuatan server.');
                    setFailed(true);
                }
            }
        })();

        return () => {
            active = false;
            stopPolling();
        };
    }, [id]);

    const startPolling = () => {
        stopPolling();
        pollRef.current = window.setInterval(async () => {
            try {
                const r = await getProvisionStatus(id!);
                if (r.status === 'success' && r.server_uuid) {
                    stopPolling();
                    history.replace(`/server/${r.server_uuid}`);
                } else if (r.status === 'failed') {
                    stopPolling();
                    setError(r.error || 'Pembuatan server gagal.');
                    setFailed(true);
                }
            } catch (e) {
                // ignore transient errors
            }
        }, POLL_MS);
    };

    const handleRetry = async () => {
        setRetrying(true);
        setError('');
        try {
            const res = await retryProvision(id!);
            if (res.status === 'success' && res.server_uuid) {
                history.replace(`/server/${res.server_uuid}`);
                return;
            }
            if (res.status === 'failed') {
                setError(res.error || 'Pembuatan server gagal.');
                setFailed(true);
                return;
            }
            setFailed(false);
            startPolling();
        } catch (e) {
            setError('Gagal memproses ulang. Coba lagi.');
        } finally {
            setRetrying(false);
        }
    };

    if (failed) {
        return (
            <div className="max-w-lg mx-auto">
                <Card className="p-8 text-center space-y-4">
                    <div className="text-3xl">⚠️</div>
                    <div className="text-lg font-semibold text-ink">Pembuatan server gagal</div>
                    <p className="text-sm text-muted break-words">{error}</p>
                    {amount !== null && amount > 0 && (
                        <p className="text-xs text-muted">
                            Dana Anda dikembalikan/dikompensasi ke saldo sebesar {formatIdr(amount)}.
                        </p>
                    )}
                    <p className="text-xs text-muted">Jika masalah berlanjut, hubungi administrator panel.</p>
                    <div className="flex flex-col sm:flex-row gap-2 justify-center">
                        <Button variant="primary" icon="clock" loading={retrying} onClick={handleRetry}>
                            Coba lagi
                        </Button>
                        <Button onClick={() => history.replace('/billing')}>Kembali ke billing</Button>
                    </div>
                </Card>
            </div>
        );
    }

    return (
        <div className="max-w-lg mx-auto">
            <Card className="p-10 text-center space-y-5">
                <div className="mx-auto w-12 h-12 rounded-full border-4 border-line border-t-accent animate-spin" />
                <div className="space-y-1">
                    <div className="text-lg font-semibold text-ink">Membuat server Anda...</div>
                    <p className="text-sm text-muted">
                        Pembayaran diterima. Server sedang disiapkan, mohon tunggu sebentar.
                    </p>
                </div>
                {amount !== null && (
                    <div className="pt-2">
                        <SectionLabel>Total pembayaran</SectionLabel>
                        <div className="text-xl font-semibold mono text-ink">{formatIdr(amount)}</div>
                    </div>
                )}
            </Card>
        </div>
    );
};

export default ProvisioningContainer;
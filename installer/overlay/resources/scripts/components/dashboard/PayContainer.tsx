import React, { useEffect, useRef, useState } from 'react';
import { useHistory, useParams } from 'react-router-dom';
import QRCode from 'qrcode.react';
import { cancelInvoice, getInvoice, verifyInvoice } from '@/api/billing/getBillingData';
import { BillingInvoice } from '@/api/billing/types';
import Button from '@/components/ui/Button';
import { Card, SectionLabel } from '@/components/ui/Card';
import { Chip } from '@/components/ui/Chip';
import { SkeletonCard } from '@/components/ui/Skeleton';
import FlashMessageRender from '@/components/FlashMessageRender';
import { formatIdr, formatDate } from '@/utils/currency';
import useFlash from '@/plugins/useFlash';

const POLL_MS = 5000;

const blobToDataUrl = (blob: Blob): Promise<string> =>
    new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result || ''));
        reader.onerror = () => reject(reader.error || new Error('Gagal membaca berkas.'));
        reader.readAsDataURL(blob);
    });

const countdown = (deadline?: string | null): string => {
    if (!deadline) return '—';
    const diff = new Date(deadline).getTime() - Date.now();
    if (diff <= 0) return '00:00';
    const total = Math.floor(diff / 1000);
    const h = Math.floor(total / 3600);
    const m = Math.floor((total % 3600) / 60);
    const s = total % 60;
    const pad = (n: number) => String(n).padStart(2, '0');
    return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
};

const PayContainer: React.FC = () => {
    const history = useHistory();
    const { id } = useParams<{ id: string }>();
    const { clearFlashes, clearAndAddHttpError, addFlash } = useFlash();
    const [loading, setLoading] = useState(true);
    const [invoice, setInvoice] = useState<BillingInvoice | null>(null);
    const [error, setError] = useState('');
    const [checking, setChecking] = useState(false);
    const [statusNote, setStatusNote] = useState('');
    const [cancelling, setCancelling] = useState(false);
    const [remaining, setRemaining] = useState('');
    const pollRef = useRef<number | null>(null);
    const qrBoxRef = useRef<HTMLDivElement>(null);

    const stopPolling = () => {
        if (pollRef.current) {
            window.clearInterval(pollRef.current);
            pollRef.current = null;
        }
    };

    const check = async (silent = false) => {
        if (!silent) {
            setChecking(true);
            setStatusNote('');
        }
        try {
            const res = await verifyInvoice(id!);
            if (res.paid || res.status === 'paid') {
                stopPolling();
                addFlash({ key: 'billing', type: 'success', message: 'Pembayaran berhasil diterima.' });
                history.replace(`/provisioning/${id}`);
                return;
            }
            if (res.status === 'expired' || res.status === 'cancelled' || res.status === 'failed') {
                stopPolling();
                setError(`Tagihan berstatus ${res.status}.`);
                return;
            }
            if (!silent) {
                setStatusNote('Belum terdeteksi, coba lagi sebentar.');
            }
        } catch (e) {
            if (!silent) setStatusNote('Gagal menghubungi gateway, coba lagi.');
        } finally {
            if (!silent) setChecking(false);
        }
    };

    useEffect(() => {
        let active = true;
        clearFlashes('pay');
        (async () => {
            setError('');
            try {
                const inv = await getInvoice(id!, true);
                if (!active) return;
                if (inv.status === 'paid') {
                    history.replace('/billing');
                    return;
                }
                if (inv.status === 'cancelled' || inv.status === 'expired' || inv.status === 'failed') {
                    setError(`Tagihan ini berstatus ${inv.status}.`);
                    return;
                }
                setInvoice(inv);
            } catch (e) {
                if (active) {
                    setError('Gagal menyiapkan tagihan pembayaran dari gateway.');
                    clearAndAddHttpError({ key: 'pay', error: e });
                }
            } finally {
                if (active) setLoading(false);
            }
        })();
        return () => {
            active = false;
        };
    }, [id]);

    useEffect(() => {
        if (!invoice) return;
        const deadline = invoice.metadata?.expired_at || invoice.due_at || null;
        setRemaining(countdown(deadline));
        const tick = window.setInterval(() => setRemaining(countdown(deadline)), 1000);
        pollRef.current = window.setInterval(() => check(true), POLL_MS);
        return () => {
            window.clearInterval(tick);
            stopPolling();
        };
    }, [invoice]);

    const handleCancel = async () => {
        if (!invoice) return;
        setCancelling(true);
        try {
            stopPolling();
            await cancelInvoice(invoice.id);
            addFlash({ key: 'billing', type: 'success', message: `Tagihan INV-${invoice.id} dibatalkan.` });
            history.replace('/billing');
        } catch (e) {
            clearAndAddHttpError({ key: 'pay', error: e });
        } finally {
            setCancelling(false);
        }
    };

    const qrImage = invoice?.metadata?.qris_image || null;
    const qrString = invoice?.metadata?.qr_string || null;

    const downloadQris = async () => {
        if (!invoice) return;
        clearFlashes('pay');
        try {
            let dataUrl = '';
            if (qrImage) {
                if (qrImage.startsWith('data:')) {
                    dataUrl = qrImage;
                } else {
                    const resp = await fetch(qrImage);
                    dataUrl = await blobToDataUrl(await resp.blob());
                }
            } else if (qrString) {
                const canvas = qrBoxRef.current?.querySelector('canvas');
                if (canvas) dataUrl = canvas.toDataURL('image/png');
            }
            if (!dataUrl) {
                addFlash({ key: 'pay', type: 'error', message: 'QRIS belum tersedia untuk diunduh.' });
                return;
            }
            const link = document.createElement('a');
            link.href = dataUrl;
            link.download = `qris-INV-${invoice.id}.png`;
            document.body.appendChild(link);
            link.click();
            link.remove();
        } catch (e) {
            clearAndAddHttpError({ key: 'pay', error: e });
        }
    };

    if (loading) {
        return (
            <div className="max-w-3xl mx-auto">
                <SkeletonCard />
            </div>
        );
    }

    if (error || !invoice) {
        return (
            <div className="max-w-3xl mx-auto space-y-3">
                <FlashMessageRender byKey="pay" />
                <Card className="p-8 text-center space-y-3">
                    <div className="text-sm text-ink">{error || 'Invoice tidak ditemukan.'}</div>
                    <div className="flex justify-center gap-2">
                        <Button onClick={() => history.push('/billing')}>Kembali ke billing</Button>
                        <Button variant="primary" onClick={() => window.location.reload()}>
                            Coba lagi
                        </Button>
                    </div>
                </Card>
            </div>
        );
    }

    return (
        <div className="max-w-3xl mx-auto">
            <FlashMessageRender byKey="pay" className="mb-4" />
            <div className="text-center mb-5">
                <Chip icon="timer">
                    Selesaikan dalam <b className="mono text-ink ml-1">{remaining}</b>
                </Chip>
                <h1 className="text-2xl font-semibold tracking-tight mt-2 text-ink">Scan untuk membayar</h1>
            </div>
            <div className="grid md:grid-cols-2 gap-3">
                <Card className="p-5 text-center">
                    {qrImage ? (
                        <div className="mx-auto rounded-lg overflow-hidden bg-white p-2.5" style={{ width: 240, maxWidth: '100%' }}>
                            <img src={qrImage} alt="QRIS pembayaran" className="w-full h-auto block" />
                        </div>
                    ) : qrString ? (
                        <div ref={qrBoxRef} className="mx-auto rounded-lg overflow-hidden bg-white p-3 inline-block">
                            <QRCode value={qrString} size={216} />
                        </div>
                    ) : (
                        <div
                            className="mx-auto grid place-items-center rounded-lg border border-line bg-surface2 text-muted"
                            style={{ width: 240, height: 240, maxWidth: '100%' }}
                        >
                            <div className="text-xs px-4 text-center">
                                {invoice.metadata?.pixpayz_error ||
                                    'Kode QR belum tersedia dari gateway. Gunakan tautan pembayaran di bawah bila tersedia.'}
                            </div>
                        </div>
                    )}
                    {(qrImage || qrString) && (
                        <Button block className="mt-3" icon="download" onClick={downloadQris}>
                            Download QRIS
                        </Button>
                    )}
                    <SectionLabel className="mt-4">Total pembayaran</SectionLabel>
                    <div className="text-3xl font-semibold mono text-ink">{formatIdr(invoice.amount)}</div>
                    {invoice.payment_url && (
                        <a
                            href={invoice.payment_url}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-block mt-3 text-xs text-muted underline hover:text-ink"
                        >
                            Buka halaman pembayaran gateway
                        </a>
                    )}
                </Card>
                <Card className="p-5">
                    <SectionLabel className="mb-3">Detail tagihan</SectionLabel>
                    <dl className="text-sm space-y-2">
                        <div className="flex justify-between">
                            <dt className="text-muted">Invoice</dt>
                            <dd className="mono text-ink">INV-{invoice.id}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-muted">Item</dt>
                            <dd className="text-ink">
                                {invoice.package
                                    ? invoice.package.name
                                    : invoice.snapshot?.tier_name
                                    ? `${invoice.snapshot.tier_name} ${invoice.snapshot.ram_gb ?? ''}GB`.trim()
                                    : invoice.type === 'topup'
                                    ? 'Topup saldo'
                                    : 'Paket server'}
                            </dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-muted">Jatuh tempo</dt>
                            <dd className="text-ink">{formatDate(invoice.due_at)}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-muted">Status</dt>
                            <dd>
                                <Chip tone="warn">Menunggu pembayaran</Chip>
                            </dd>
                        </div>
                    </dl>
                    <div className="border-t border-line my-4" />
                    <ol className="space-y-3 text-sm text-ink">
                        <li className="flex gap-3">
                            <b className="mono text-muted">1</b>Buka e-wallet atau m-banking
                        </li>
                        <li className="flex gap-3">
                            <b className="mono text-muted">2</b>Pilih Scan QR, arahkan ke kode
                        </li>
                        <li className="flex gap-3">
                            <b className="mono text-muted">3</b>Konfirmasi nominal, lalu bayar
                        </li>
                    </ol>
                    <Button
                        variant="primary"
                        block
                        className="mt-4"
                        icon="refresh-cw"
                        loading={checking}
                        onClick={() => check()}
                    >
                        {checking ? 'Memeriksa...' : 'Cek status pembayaran'}
                    </Button>
                    {statusNote && <p className="text-xs text-muted text-center mt-2">{statusNote}</p>}
                    <Button block className="mt-2" loading={cancelling} onClick={handleCancel}>
                        Batalkan
                    </Button>
                </Card>
            </div>
        </div>
    );
};

export default PayContainer;

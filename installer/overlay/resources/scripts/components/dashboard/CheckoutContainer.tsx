import React, { useEffect, useState } from 'react';
import { useHistory, useParams } from 'react-router-dom';
import {
    applyPromoToInvoice,
    cancelInvoice,
    createTierInvoice,
    getBalance,
    getEggs,
    getInvoice,
    getInvoiceEggs,
    getNodes,
    getTier,
    getTierEggs,
    payInvoiceWithBalance,
    selectInvoiceEgg,
    selectInvoiceNode,
} from '@/api/billing/getBillingData';
import { BillingEgg, BillingInvoice, BillingNode, BillingPlan, BillingTier } from '@/api/billing/types';
import Button from '@/components/ui/Button';
import Input from '@/components/ui/Input';
import { Card, SectionLabel } from '@/components/ui/Card';
import { Chip } from '@/components/ui/Chip';
import Icon from '@/components/ui/icons';
import { SkeletonCard } from '@/components/ui/Skeleton';
import FlashMessageRender from '@/components/FlashMessageRender';
import { formatIdr } from '@/utils/currency';
import useFlash from '@/plugins/useFlash';

type PaymentMethod = 'qris' | 'balance';

const CheckoutContainer: React.FC = () => {
    const history = useHistory();
    const params = useParams<{ id?: string; tierId?: string; planId?: string }>();
    const isTierMode = !!params.tierId && !!params.planId;
    const { clearFlashes, clearAndAddHttpError, addFlash } = useFlash();

    const [loading, setLoading] = useState(true);
    const [invoice, setInvoice] = useState<BillingInvoice | null>(null);
    const [tier, setTier] = useState<BillingTier | null>(null);
    const [plan, setPlan] = useState<BillingPlan | null>(null);
    const [balance, setBalance] = useState<number>(0);
    const [method, setMethod] = useState<PaymentMethod>('qris');
    const [promoCode, setPromoCode] = useState('');
    const [applyingPromo, setApplyingPromo] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [eggs, setEggs] = useState<BillingEgg[]>([]);
    const [selectedEgg, setSelectedEgg] = useState<number | null>(null);
    const [savingEgg, setSavingEgg] = useState(false);
    const [nodes, setNodes] = useState<BillingNode[]>([]);
    const [selectedNode, setSelectedNode] = useState<number | null>(null);
    const [savingNode, setSavingNode] = useState(false);
    const [serverName, setServerName] = useState('');

    useEffect(() => {
        let active = true;
        clearFlashes('checkout');
        (async () => {
            try {
                if (isTierMode) {
                    const [tierData, bal, eggList, nodeList] = await Promise.all([
                        getTier(params.tierId!),
                        getBalance(),
                        getTierEggs(Number(params.tierId)),
                        getNodes(),
                    ]);
                    if (!active) return;
                    const planData = tierData.plans.find((p) => p.id === Number(params.planId)) ?? null;
                    if (!planData) {
                        history.replace('/packages');
                        return;
                    }
                    setTier(tierData);
                    setPlan(planData);
                    setBalance(bal);
                    setEggs(eggList);
                    setSelectedEgg(eggList[0]?.id ?? null);
                    setNodes(nodeList);
                    setSelectedNode(nodeList[0]?.id ?? null);
                } else {
                    const [inv, bal, nodeList] = await Promise.all([
                        getInvoice(params.id!),
                        getBalance(),
                        getNodes(),
                    ]);
                    if (!active) return;
                    if (inv.status === 'paid') {
                        history.replace('/billing');
                        return;
                    }
                    const eggList = inv.tier_id ? await getInvoiceEggs(inv.id) : await getEggs();
                    if (!active) return;
                    setInvoice(inv);
                    setBalance(bal);
                    setEggs(eggList);
                    setSelectedEgg(inv.egg_id ?? inv.package?.egg_id ?? eggList[0]?.id ?? null);
                    setNodes(nodeList);
                    setSelectedNode(inv.node_id ?? inv.package?.node_id ?? nodeList[0]?.id ?? null);
                }
            } catch (e) {
                clearAndAddHttpError({ key: 'checkout', error: e });
            } finally {
                if (active) setLoading(false);
            }
        })();
        return () => {
            active = false;
        };
    }, [isTierMode, params.id, params.tierId, params.planId]);

    const applyPromo = async () => {
        if (!invoice || !promoCode.trim()) return;
        clearFlashes('checkout');
        setApplyingPromo(true);
        try {
            const updated = await applyPromoToInvoice(invoice.id, promoCode.trim());
            setInvoice(updated);
            if (updated.status === 'paid') {
                addFlash({ key: 'billing', type: 'success', message: 'Promo diterapkan. Tagihan lunas dan server sedang diproses.' });
                history.replace('/billing');
                return;
            }
            addFlash({ key: 'checkout', type: 'success', message: 'Kode promo berhasil diterapkan.' });
        } catch (e) {
            clearAndAddHttpError({ key: 'checkout', error: e });
        } finally {
            setApplyingPromo(false);
        }
    };

    const handleEggChange = async (eggId: number) => {
        setSelectedEgg(eggId);
        if (!invoice) return;
        setSavingEgg(true);
        clearFlashes('checkout');
        try {
            const updated = await selectInvoiceEgg(invoice.id, eggId);
            setInvoice(updated);
        } catch (e) {
            clearAndAddHttpError({ key: 'checkout', error: e });
        } finally {
            setSavingEgg(false);
        }
    };

    const handleNodeChange = async (nodeId: number) => {
        setSelectedNode(nodeId);
        if (!invoice) return;
        setSavingNode(true);
        clearFlashes('checkout');
        try {
            const updated = await selectInvoiceNode(invoice.id, nodeId);
            setInvoice(updated);
        } catch (e) {
            clearAndAddHttpError({ key: 'checkout', error: e });
        } finally {
            setSavingNode(false);
        }
    };

    const handlePay = async () => {
        clearFlashes('checkout');
        if (!serverName.trim()) {
            addFlash({ key: 'checkout', type: 'error', message: 'Nama server wajib diisi.' });
            return;
        }

        setSubmitting(true);
        try {
            let target = invoice;
            if (isTierMode) {
                if (!tier || !plan || !selectedEgg || !selectedNode) {
                    addFlash({ key: 'checkout', type: 'error', message: 'Pilih egg dan node terlebih dahulu.' });
                    setSubmitting(false);
                    return;
                }
                target = await createTierInvoice({
                    tier_id: tier.id,
                    plan_id: plan.id,
                    node_id: selectedNode,
                    egg_id: selectedEgg,
                    server_name: serverName.trim(),
                    promo_code: promoCode.trim() || undefined,
                });
                setInvoice(target);
            }

            if (method === 'qris') {
                history.push(`/pay/${target!.id}`);
                return;
            }

            const res = await payInvoiceWithBalance(target!.id);
            if (res.paid) {
                addFlash({
                    key: 'billing',
                    type: 'success',
                    message: 'Pembayaran menggunakan saldo berhasil! Server Anda sedang diproses.',
                });
                history.replace(`/provisioning/${target!.id}`);
            }
        } catch (e) {
            clearAndAddHttpError({ key: 'checkout', error: e });
        } finally {
            setSubmitting(false);
        }
    };

    const handleCancel = async () => {
        if (!invoice) return;
        clearFlashes('checkout');
        setSubmitting(true);
        try {
            await cancelInvoice(invoice.id);
            addFlash({ key: 'billing', type: 'success', message: `Tagihan INV-${invoice.id} dibatalkan.` });
            history.replace('/packages');
        } catch (e) {
            clearAndAddHttpError({ key: 'checkout', error: e });
        } finally {
            setSubmitting(false);
        }
    };

    if (loading) {
        return (
            <div className="grid lg:grid-cols-5 gap-3">
                <SkeletonCard />
                <SkeletonCard />
            </div>
        );
    }

    if (!isTierMode && !invoice) {
        return (
            <Card className="p-6 text-center text-muted">
                Invoice tidak ditemukan.{' '}
                <Button size="sm" className="ml-2" onClick={() => history.push('/packages')}>
                    Kembali ke paket
                </Button>
            </Card>
        );
    }

    const pkg = invoice?.package;
    const snap = invoice?.snapshot;
    const specLine = pkg
        ? `${pkg.cpu / 100} vCPU · ${pkg.memory} MB RAM · ${Math.round(pkg.disk / 1024)} GB disk`
        : plan
        ? `${plan.cpu / 100} vCPU · ${plan.ram_gb} GB RAM · ${plan.disk_gb} GB disk`
        : snap && snap.ram_gb
        ? `${(snap.cpu ?? 0) / 100} vCPU · ${snap.ram_gb} GB RAM · ${snap.disk_gb ?? 0} GB disk`
        : invoice?.type === 'topup'
        ? 'Topup saldo akun'
        : 'Paket server';

    const total = invoice ? invoice.amount + (invoice.discount || 0) : plan?.price ?? 0;
    const discount = invoice?.discount ?? 0;
    const amount = invoice ? invoice.amount : plan?.price ?? 0;
    const summaryName = pkg
        ? pkg.name
        : tier && plan
        ? `${tier.name} ${plan.ram_gb}GB`
        : snap?.tier_name
        ? `${snap.tier_name} ${snap.ram_gb ?? ''}GB`.trim()
        : invoice?.type === 'topup'
        ? 'Topup saldo'
        : 'Paket server';

    const canPayBalance = (!invoice || invoice.type === 'package') && balance >= amount;
    const pending = invoice ? invoice.status === 'pending' : true;

    return (
        <div>
            <Button className="mb-4" icon="arrow-left" onClick={() => history.push('/packages')}>
                Kembali ke paket
            </Button>
            <h1 className="text-2xl font-semibold tracking-tight text-ink mb-4">Checkout</h1>
            <FlashMessageRender byKey="checkout" className="mb-4" />

            <div className="grid lg:grid-cols-5 gap-3">
                <div className="lg:col-span-3 space-y-3">
                    {isTierMode && (
                        <Card className="p-5">
                            <SectionLabel className="mb-3">Server</SectionLabel>
                            <div className="space-y-3">
                                <div>
                                    <label className="text-sm text-muted">Nama server</label>
                                    <Input
                                        className="mt-1"
                                        maxLength={191}
                                        placeholder="mis. Bot Telegram"
                                        value={serverName}
                                        onChange={(e) => setServerName(e.target.value)}
                                    />
                                </div>
                                <div>
                                    <label className="text-sm text-muted">Egg (software server)</label>
                                    <select
                                        className="w-full h-10 px-3 mt-1 rounded-lg border border-line bg-surface2 text-sm text-ink"
                                        value={selectedEgg ?? ''}
                                        disabled={savingEgg}
                                        onChange={(e) => handleEggChange(Number(e.target.value))}
                                    >
                                        {eggs.map((egg) => (
                                            <option key={egg.id} value={egg.id}>
                                                {egg.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="text-sm text-muted">Node (lokasi server)</label>
                                    <select
                                        className="w-full h-10 px-3 mt-1 rounded-lg border border-line bg-surface2 text-sm text-ink"
                                        value={selectedNode ?? ''}
                                        disabled={savingNode}
                                        onChange={(e) => handleNodeChange(Number(e.target.value))}
                                    >
                                        {nodes.map((node) => (
                                            <option key={node.id} value={node.id}>
                                                {node.name} ({node.free_allocations} slot)
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                        </Card>
                    )}

                    <Card className="p-5">
                        <SectionLabel className="mb-3">Metode pembayaran</SectionLabel>
                        <div className="space-y-2">
                            <button
                                type="button"
                                onClick={() => setMethod('qris')}
                                className={`w-full flex items-center gap-3 px-3 py-2.5 rounded-lg border text-left transition-colors ${
                                    method === 'qris' ? 'border-ink bg-surface2' : 'border-line hover:border-muted'
                                }`}
                            >
                                <Icon name="qr-code" size={16} />
                                <span className="flex-1 text-sm text-ink">
                                    QRIS
                                    <span className="block text-xs text-muted">Scan dengan e-wallet atau m-banking</span>
                                </span>
                                <Icon name={method === 'qris' ? 'circle-check' : 'circle'} size={16} />
                            </button>

                            {(!invoice || invoice.type === 'package') && (
                                <button
                                    type="button"
                                    disabled={!canPayBalance}
                                    onClick={() => canPayBalance && setMethod('balance')}
                                    className={`w-full flex items-center gap-3 px-3 py-2.5 rounded-lg border text-left transition-colors ${
                                        method === 'balance'
                                            ? 'border-ink bg-surface2'
                                            : 'border-line hover:border-muted'
                                    } ${!canPayBalance ? 'opacity-50 cursor-not-allowed' : ''}`}
                                >
                                    <Icon name="wallet" size={16} />
                                    <span className="flex-1 text-sm text-ink">
                                        Saldo akun
                                        <span className="block text-xs text-muted mono">
                                            Tersedia {formatIdr(balance)}
                                            {!canPayBalance ? ' (saldo belum mencukupi)' : ''}
                                        </span>
                                    </span>
                                    <Icon name={method === 'balance' ? 'circle-check' : 'circle'} size={16} />
                                </button>
                            )}
                        </div>
                    </Card>

                    {pending && (
                        <Card className="p-5">
                            <SectionLabel className="mb-3">Kode promo</SectionLabel>
                            {invoice ? (
                                <div className="flex gap-2">
                                    <Input
                                        className="mono"
                                        placeholder="Opsional"
                                        value={promoCode}
                                        onChange={(e) => setPromoCode(e.target.value.toUpperCase())}
                                    />
                                    <Button loading={applyingPromo} onClick={applyPromo}>
                                        Pakai
                                    </Button>
                                </div>
                            ) : (
                                <Input
                                    className="mono"
                                    placeholder="Opsional"
                                    value={promoCode}
                                    onChange={(e) => setPromoCode(e.target.value.toUpperCase())}
                                />
                            )}
                        </Card>
                    )}

                    {invoice && (
                        <Card className="p-5">
                            <SectionLabel className="mb-3">Detail tagihan</SectionLabel>
                            <dl className="text-sm space-y-2">
                                <div className="flex justify-between">
                                    <dt className="text-muted">Invoice</dt>
                                    <dd className="mono text-ink">INV-{invoice.id}</dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt className="text-muted">Tipe</dt>
                                    <dd className="capitalize text-ink">{invoice.type}</dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt className="text-muted">Status</dt>
                                    <dd>
                                        <Chip tone={invoice.status === 'pending' ? 'warn' : 'muted'}>{invoice.status}</Chip>
                                    </dd>
                                </div>
                            </dl>
                        </Card>
                    )}
                </div>

                <div className="lg:col-span-2">
                    <Card className="p-5 lg:sticky lg:top-20">
                        <SectionLabel className="mb-3">Ringkasan</SectionLabel>
                        <div className="flex justify-between gap-3">
                            <div className="min-w-0">
                                <div className="font-medium text-ink truncate">{summaryName}</div>
                                <div className="text-xs text-muted">{specLine}</div>
                            </div>
                            <span className="mono text-sm text-ink shrink-0">{formatIdr(total)}</span>
                        </div>
                        <div className="border-t border-line my-4" />
                        <div className="flex justify-between text-sm text-muted">
                            <span>Diskon</span>
                            <span className="mono">− {formatIdr(discount)}</span>
                        </div>
                        <div className="flex justify-between mt-2 text-lg font-semibold text-ink">
                            <span>Total</span>
                            <span className="mono">{formatIdr(amount)}</span>
                        </div>
                        <Button
                            variant="primary"
                            block
                            className="mt-4"
                            icon={method === 'balance' ? 'wallet' : 'qr-code'}
                            loading={submitting}
                            disabled={!pending}
                            onClick={handlePay}
                        >
                            {method === 'balance' ? 'Bayar dengan saldo' : 'Bayar sekarang'}
                        </Button>
                        {invoice && pending && (
                            <Button block className="mt-2" disabled={submitting} onClick={handleCancel}>
                                Batalkan tagihan
                            </Button>
                        )}
                        <p className="text-xs text-muted mt-3">
                            {method === 'balance'
                                ? 'Saldo dipotong langsung dan server dibuat otomatis setelah pembayaran.'
                                : 'Tagihan QRIS dibuat dan diverifikasi melalui gateway Pixpayz.'}
                        </p>
                    </Card>
                </div>
            </div>
        </div>
    );
};

export default CheckoutContainer;
import React, { useEffect, useState } from 'react';
import { useHistory } from 'react-router-dom';
import {
    createTopupInvoice,
    getBalance,
    getInvoices,
    getSubscriptions,
    getTransactions,
} from '@/api/billing/getBillingData';
import { BillingInvoice, BillingSubscription, BillingTransaction } from '@/api/billing/types';
import Button from '@/components/ui/Button';
import Input from '@/components/ui/Input';
import { Card, SectionLabel } from '@/components/ui/Card';
import { Chip } from '@/components/ui/Chip';
import Table from '@/components/ui/Table';
import PageHeader from '@/components/ui/PageHeader';
import { SkeletonCard, SkeletonTable } from '@/components/ui/Skeleton';
import Icon from '@/components/ui/icons';
import FlashMessageRender from '@/components/FlashMessageRender';
import { formatIdr, formatDate, shortIdr } from '@/utils/currency';
import useFlash from '@/plugins/useFlash';

const BillingContainer: React.FC = () => {
    const history = useHistory();
    const { clearFlashes, clearAndAddHttpError, addFlash } = useFlash();
    const [loading, setLoading] = useState(true);
    const [invoices, setInvoices] = useState<BillingInvoice[]>([]);
    const [transactions, setTransactions] = useState<BillingTransaction[]>([]);
    const [subscriptions, setSubscriptions] = useState<BillingSubscription[]>([]);
    const [balance, setBalance] = useState(0);
    const [topupAmount, setTopupAmount] = useState('50000');
    const [submitting, setSubmitting] = useState(false);

    const load = async () => {
        clearFlashes('billing');
        try {
            const [b, inv, tx, subs] = await Promise.all([
                getBalance(),
                getInvoices(),
                getTransactions(),
                getSubscriptions(),
            ]);
            setBalance(b);
            setInvoices(inv);
            setTransactions(tx);
            setSubscriptions(subs);
        } catch (e) {
            clearAndAddHttpError({ key: 'billing', error: e });
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, []);

    const topup = async () => {
        clearFlashes('billing');
        const amount = Number(topupAmount);
        if (!Number.isFinite(amount) || amount < 1000) {
            addFlash({ key: 'billing', type: 'error', message: 'Nominal minimal Rp 1.000.' });
            return;
        }
        setSubmitting(true);
        try {
            const inv = await createTopupInvoice(amount);
            history.push(`/pay/${inv.id}`);
        } catch (e) {
            clearAndAddHttpError({ key: 'billing', error: e });
        } finally {
            setSubmitting(false);
        }
    };

    if (loading) {
        return (
            <div className="space-y-3">
                <SkeletonCard />
                <div className="grid lg:grid-cols-3 gap-3">
                    <SkeletonCard />
                    <SkeletonCard />
                </div>
                <SkeletonTable rows={3} />
            </div>
        );
    }

    const quick = [25000, 50000, 100000];

    const now = new Date();
    const paidThisMonth = invoices.filter((inv) => {
        if (inv.status !== 'paid' || !inv.paid_at) return false;
        const d = new Date(inv.paid_at);
        return d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear();
    });
    const spendThisMonth = paidThisMonth.filter((i) => i.type !== 'topup').reduce((s, i) => s + (i.amount || 0), 0);
    const topupThisMonth = paidThisMonth.filter((i) => i.type === 'topup').reduce((s, i) => s + (i.amount || 0), 0);
    const lastTopup = invoices
        .filter((i) => i.type === 'topup' && i.status === 'paid')
        .sort((a, b) => new Date(b.paid_at || b.created_at || 0).getTime() - new Date(a.paid_at || a.created_at || 0).getTime())[0];

    const sortedInvoices = invoices
        .slice()
        .sort((a, b) => b.id - a.id);

    return (
        <div className="space-y-5">
            <PageHeader
                chip={'Pembayaran & Saldo'}
                title={'Billing'}
                description={'Kelola saldo, topup, langganan, dan riwayat invoice.'}
            />

            <FlashMessageRender byKey="billing" />

            <div className="grid lg:grid-cols-3 gap-3">
                <Card
                    className="p-5 lg:col-span-2 relative overflow-hidden"
                    style={{ background: 'linear-gradient(135deg, var(--surface-2), var(--surface))' }}
                >
                    <SectionLabel>Saldo tersedia</SectionLabel>
                    <div className="text-4xl font-semibold tracking-tight mono mt-1 text-ink">{formatIdr(balance)}</div>
                    <div className="flex flex-wrap gap-4 mt-4 text-xs text-muted">
                        <span>
                            Pengeluaran bulan ini <b className="mono text-ink">− {formatIdr(spendThisMonth)}</b>
                        </span>
                        <span>
                            Topup bulan ini <b className="mono text-ink">+ {formatIdr(topupThisMonth)}</b>
                        </span>
                        {lastTopup && (
                            <span>
                                Topup terakhir <b className="mono text-ink">+ {formatIdr(lastTopup.amount)}</b>
                            </span>
                        )}
                    </div>
                    <div className="mt-4 text-xs text-muted">
                        Semua transaksi saldo &amp; invoice tercatat langsung dari database.
                    </div>
                </Card>

                <Card className="p-5">
                    <SectionLabel className="mb-3">Topup cepat</SectionLabel>
                    <div className="grid grid-cols-3 gap-2 mb-3">
                        {quick.map((a) => (
                            <button
                                key={a}
                                type="button"
                                onClick={() => setTopupAmount(String(a))}
                                className={`px-2 py-2 rounded-lg border mono text-sm transition-colors duration-150 ${
                                    Number(topupAmount) === a
                                        ? 'border-ink bg-surface2 text-ink'
                                        : 'border-line text-muted hover:border-muted'
                                }`}
                            >
                                {shortIdr(a)}
                            </button>
                        ))}
                    </div>
                    <Input
                        className="mono mb-3"
                        value={topupAmount}
                        onChange={(e) => setTopupAmount(e.target.value.replace(/[^0-9]/g, ''))}
                        inputMode="numeric"
                        aria-label="Nominal"
                    />
                    <Button variant="primary" icon="qr-code" block loading={submitting} onClick={topup}>
                        {submitting ? 'Memproses...' : 'Bayar dengan QRIS'}
                    </Button>
                    <div className="flex gap-2 mt-3 flex-wrap">
                        <Chip icon="qr-code">QRIS Pixpayz</Chip>
                    </div>
                </Card>

                <Card className="lg:col-span-3">
                    <div className="p-4 pb-2">
                        <SectionLabel>Riwayat invoice</SectionLabel>
                    </div>
                    <Table<BillingInvoice>
                        minWidth={560}
                        rows={sortedInvoices}
                        rowKey={(inv) => String(inv.id)}
                        empty="Belum ada invoice."
                        columns={[
                            {
                                header: 'ID',
                                cell: (inv) => <span className="mono text-ink">INV-{inv.id}</span>,
                            },
                            {
                                header: 'Item',
                                cell: (inv) => (
                                    <span className="text-ink">
                                        {inv.package ? inv.package.name : inv.type === 'topup' ? 'Topup saldo' : inv.type}
                                    </span>
                                ),
                            },
                            {
                                header: 'Tanggal',
                                cell: (inv) => <span className="text-muted">{formatDate(inv.created_at)}</span>,
                            },
                            {
                                header: 'Jumlah',
                                cell: (inv) => <span className="mono text-ink">{formatIdr(inv.amount)}</span>,
                            },
                            {
                                header: 'Status',
                                cell: (inv) => (
                                    <Chip
                                        tone={
                                            inv.status === 'paid'
                                                ? 'ok'
                                                : inv.status === 'pending'
                                                ? 'warn'
                                                : inv.status === 'failed' || inv.status === 'expired'
                                                ? 'err'
                                                : 'muted'
                                        }
                                    >
                                        {inv.status}
                                    </Chip>
                                ),
                            },
                            {
                                header: '',
                                className: 'text-right',
                                cell: (inv) =>
                                    inv.status === 'pending' ? (
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                history.push(inv.type === 'package' ? `/checkout/${inv.id}` : `/pay/${inv.id}`)
                                            }
                                        >
                                            Bayar
                                        </Button>
                                    ) : inv.status === 'paid' ? (
                                        <span className="text-muted">
                                            <Icon name="circle-check" size={14} className="inline" />
                                        </span>
                                    ) : null,
                            },
                        ]}
                    />
                </Card>

                {subscriptions.length > 0 && (
                    <Card className="lg:col-span-3">
                        <div className="p-4 pb-2">
                            <SectionLabel>Langganan server</SectionLabel>
                        </div>
                        <Table<BillingSubscription>
                            minWidth={520}
                            rows={subscriptions}
                            rowKey={(s) => String(s.id)}
                            empty="Belum ada langganan."
                            columns={[
                                {
                                    header: 'Paket',
                                    cell: (s) => <span className="font-medium text-ink">{s.package?.name || `Paket #${s.package_id}`}</span>,
                                },
                                {
                                    header: 'Server',
                                    cell: (s) => <span className="text-muted">{s.server?.name || 'Menunggu provisioning'}</span>,
                                },
                                {
                                    header: 'Berakhir',
                                    cell: (s) => <span className="text-muted">{formatDate(s.current_period_end)}</span>,
                                },
                                {
                                    header: 'Status',
                                    cell: (s) => (
                                        <Chip tone={s.status === 'active' ? 'ok' : s.status === 'suspended' ? 'err' : 'muted'}>
                                            {s.status}
                                        </Chip>
                                    ),
                                },
                            ]}
                        />
                    </Card>
                )}

                {transactions.length > 0 && (
                    <Card className="lg:col-span-3">
                        <div className="p-4 pb-2">
                            <SectionLabel>Ledger transaksi saldo</SectionLabel>
                        </div>
                        <Table<BillingTransaction>
                            minWidth={520}
                            rows={transactions}
                            rowKey={(tx) => String(tx.id)}
                            empty="Belum ada transaksi saldo."
                            columns={[
                                {
                                    header: 'Keterangan',
                                    cell: (tx) => <span className="text-ink">{tx.description}</span>,
                                },
                                {
                                    header: 'Tanggal',
                                    cell: (tx) => <span className="text-muted">{formatDate(tx.created_at)}</span>,
                                },
                                {
                                    header: 'Nominal',
                                    cell: (tx) => (
                                        <span className={`mono ${tx.type === 'credit' ? 'text-ink' : 'text-muted'}`}>
                                            {tx.type === 'credit' ? '+' : '−'} {formatIdr(tx.amount)}
                                        </span>
                                    ),
                                },
                                {
                                    header: 'Saldo akhir',
                                    cell: (tx) => <span className="mono text-ink">{formatIdr(tx.balance_after)}</span>,
                                },
                            ]}
                        />
                    </Card>
                )}
            </div>
        </div>
    );
};

export default BillingContainer;

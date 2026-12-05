import React, { useEffect, useState } from 'react';
import useSWR from 'swr';
import copy from 'copy-to-clipboard';
import { getAffiliate, payoutAffiliate, AffiliateCommissionRow } from '@/api/affiliate/getAffiliateData';
import Button from '@/components/ui/Button';
import { Card, SectionLabel } from '@/components/ui/Card';
import { Chip } from '@/components/ui/Chip';
import Table from '@/components/ui/Table';
import Icon from '@/components/ui/icons';
import PageHeader from '@/components/ui/PageHeader';
import { SkeletonCard } from '@/components/ui/Skeleton';
import useFlash from '@/plugins/useFlash';
import { formatIdr, formatDate } from '@/utils/currency';

const AffiliateContainer: React.FC = () => {
    const { clearAndAddHttpError, addFlash } = useFlash();
    const { data, error, mutate } = useSWR(['affiliate'], () => getAffiliate(), { revalidateOnFocus: false });
    const [payouting, setPayouting] = useState(false);
    const [copied, setCopied] = useState(false);

    useEffect(() => {
        if (error) clearAndAddHttpError({ key: 'affiliate', error });
    }, [error]);

    if (!data) {
        return (
            <div className="grid lg:grid-cols-3 gap-3">
                <SkeletonCard />
                <SkeletonCard />
                <SkeletonCard />
            </div>
        );
    }

    const stats = data.stats;
    const link = `${window.location.origin}/?ref=${stats.code}`;

    const copyLink = () => {
        copy(link);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 2000);
    };

    const payout = async () => {
        setPayouting(true);
        try {
            const res = await payoutAffiliate();
            addFlash({
                key: 'affiliate',
                type: res.paid > 0 ? 'success' : 'error',
                message: res.paid > 0 ? `Komisi ${formatIdr(res.paid)} ditambahkan ke saldo.` : 'Komisi belum mencapai minimum payout.',
            });
            await mutate();
        } catch (e) {
            clearAndAddHttpError({ key: 'affiliate', error: e });
        } finally {
            setPayouting(false);
        }
    };

    return (
        <div>
            <PageHeader
                chip={'Affiliate & Reseller'}
                title={'Affiliate'}
                description={'Bagikan kode referral Anda dan dapatkan komisi dari setiap pembelian paket.'}
            />

            <div className="grid lg:grid-cols-3 gap-3 mb-3">
                <Card className="p-5">
                    <SectionLabel>Kode referral</SectionLabel>
                    <div className="flex items-center gap-2 mt-2">
                        <span className="mono text-2xl font-semibold text-ink">{stats.code}</span>
                        <Button size="sm" icon={copied ? 'check' : 'copy'} onClick={copyLink}>
                            {copied ? 'Tersalin' : 'Salin tautan'}
                        </Button>
                    </div>
                    <div className="text-xs text-muted mt-2 mono break-all">{link}</div>
                    <div className="text-xs text-muted mt-3">
                        Komisi {stats.commission_percent}% dari setiap pembelian paket yang memakai kode ini.
                    </div>
                </Card>
                <Card className="p-5">
                    <SectionLabel>Komisi tersedia</SectionLabel>
                    <div className="text-3xl font-semibold mono mt-1 text-ink">{formatIdr(stats.available)}</div>
                    <div className="text-xs text-muted mt-2">Sudah dibayar: {formatIdr(stats.paid)}</div>
                    <Button className="mt-3" variant="primary" icon="wallet" loading={payouting} onClick={payout}>
                        Tarik ke saldo
                    </Button>
                </Card>
                <Card className="p-5">
                    <SectionLabel>Pengguna direferensikan</SectionLabel>
                    <div className="text-3xl font-semibold mono mt-1 text-ink">{stats.referred_users}</div>
                    <div className="text-xs text-muted mt-2">Total komisi dibayar {formatIdr(stats.paid)}</div>
                </Card>
            </div>

            <Card>
                <div className="p-4 pb-2">
                    <SectionLabel>Riwayat komisi</SectionLabel>
                </div>
                <Table<AffiliateCommissionRow>
                    minWidth={480}
                    rows={data.history}
                    rowKey={(r) => String(r.id)}
                    empty="Belum ada komisi."
                    columns={[
                        {
                            header: 'Invoice',
                            cell: (r: { invoice_id: number | null }) => <span className="mono text-ink">{r.invoice_id ? `INV-${r.invoice_id}` : '-'}</span>,
                        },
                        {
                            header: 'Tanggal',
                            cell: (r: { created_at?: string }) => <span className="text-muted">{formatDate(r.created_at)}</span>,
                        },
                        {
                            header: 'Jumlah',
                            cell: (r: { amount: number }) => <span className="mono text-ink">{formatIdr(r.amount)}</span>,
                        },
                        {
                            header: 'Status',
                            cell: (r: { status: string }) => (
                                <Chip tone={r.status === 'paid' ? 'ok' : r.status === 'approved' ? 'warn' : 'muted'}>{r.status}</Chip>
                            ),
                        },
                    ]}
                />
            </Card>

            <p className="text-xs text-muted mt-3 flex items-center gap-1.5">
                <Icon name="alert-triangle" size={12} />
                Komisi dihitung dari harga paket sebelum diskon promo dan dicatat saat pembayaran lunas terverifikasi.
            </p>
        </div>
    );
};

export default AffiliateContainer;
import http from '@/api/http';

export interface AffiliateStats {
    code: string;
    commission_percent: number;
    referred_users: number;
    available: number;
    paid: number;
}

export interface AffiliateCommissionRow {
    id: number;
    amount: number;
    status: string;
    invoice_id: number | null;
    created_at?: string;
}

export interface AffiliateData {
    stats: AffiliateStats;
    history: AffiliateCommissionRow[];
}

export const getAffiliate = async (): Promise<AffiliateData> => {
    const { data } = await http.get('/api/client/affiliate');
    return data.data;
};

export const payoutAffiliate = async (): Promise<{ paid: number; balance: number }> => {
    const { data } = await http.post('/api/client/affiliate/payout');
    return data;
};
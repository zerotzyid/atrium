import http from '@/api/http';
import {
    BillingEgg,
    BillingInvoice,
    BillingNode,
    BillingPackage,
    BillingSubscription,
    BillingTier,
    BillingTransaction,
} from '@/api/billing/types';

export const getPackages = async (): Promise<BillingPackage[]> => {
    const { data } = await http.get('/api/client/billing/packages');
    return data.data || data;
};

export const getTiers = async (): Promise<BillingTier[]> => {
    const { data } = await http.get('/api/client/billing/tiers');
    return data.data || data;
};

export const getTier = async (tierId: number | string): Promise<BillingTier> => {
    const { data } = await http.get(`/api/client/billing/tiers/${tierId}`);
    return data.data || data;
};

export const getTierEggs = async (tierId: number): Promise<BillingEgg[]> => {
    const { data } = await http.get(`/api/client/billing/tiers/${tierId}/eggs`);
    return data.data || data;
};

export const getInvoiceEggs = async (invoiceId: number | string): Promise<BillingEgg[]> => {
    const { data } = await http.get(`/api/client/billing/invoices/${invoiceId}/eggs`);
    return data.data || data;
};

export const createTierInvoice = async (payload: {
    tier_id: number;
    plan_id: number;
    node_id: number;
    egg_id: number;
    server_name: string;
    promo_code?: string;
    referral_code?: string;
}): Promise<BillingInvoice> => {
    const { data } = await http.post('/api/client/billing/invoices/tier', payload);
    return data.data || data;
};

export const getEggs = async (): Promise<BillingEgg[]> => {
    const { data } = await http.get('/api/client/billing/eggs');
    return data.data || data;
};

export const getNodes = async (): Promise<BillingNode[]> => {
    const { data } = await http.get('/api/client/billing/nodes');
    return data.data || data;
};

export const selectInvoiceNode = async (id: number | string, nodeId: number): Promise<BillingInvoice> => {
    const { data } = await http.post(`/api/client/billing/invoices/${id}/node`, { node_id: nodeId });
    return data.data || data;
};

export const selectInvoiceEgg = async (id: number | string, eggId: number): Promise<BillingInvoice> => {
    const { data } = await http.post(`/api/client/billing/invoices/${id}/egg`, { egg_id: eggId });
    return data.data || data;
};

export const getBalance = async (): Promise<number> => {
    const { data } = await http.get('/api/client/billing/balance');
    return Number(data.balance ?? 0);
};

export const getInvoices = async (): Promise<BillingInvoice[]> => {
    const { data } = await http.get('/api/client/billing/invoices');
    return data.data || data;
};

export const getTransactions = async (): Promise<BillingTransaction[]> => {
    const { data } = await http.get('/api/client/billing/transactions');
    return data.data || data;
};

export const getSubscriptions = async (): Promise<BillingSubscription[]> => {
    const { data } = await http.get('/api/client/billing/subscriptions');
    return data.data || data;
};

export const getServerSubscription = async (serverId: number | string): Promise<BillingSubscription | null> => {
    const { data } = await http.get(`/api/client/billing/subscriptions/server/${serverId}`);
    return data.data ?? null;
};

export const setAutoOrder = async (
    subscriptionId: number | string,
    autoRenew: boolean,
    autoTopup: boolean
): Promise<BillingSubscription> => {
    const { data } = await http.post(`/api/client/billing/subscriptions/${subscriptionId}/auto-order`, {
        auto_renew: autoRenew,
        auto_topup: autoTopup,
    });
    return data.data || data;
};

export const renewSubscriptionNow = async (
    subscriptionId: number | string
): Promise<{ result: string; message: string; data: BillingSubscription }> => {
    const { data } = await http.post(`/api/client/billing/subscriptions/${subscriptionId}/renew`);
    return { result: String(data.result || ''), message: String(data.message || ''), data: data.data || data };
};

export const createPackageInvoice = async (
    packageId: number,
    promoCode?: string,
    referralCode?: string
): Promise<BillingInvoice> => {
    const { data } = await http.post('/api/client/billing/invoices/package', {
        package_id: packageId,
        promo_code: promoCode || undefined,
        referral_code: referralCode || undefined,
    });
    return data.data || data;
};

export const createTopupInvoice = async (amount: number): Promise<BillingInvoice> => {
    const { data } = await http.post('/api/client/billing/invoices/topup', { amount });
    return data.data || data;
};

export const getInvoice = async (id: number | string, prepareGateway = false): Promise<BillingInvoice> => {
    const { data } = await http.get(`/api/client/billing/invoices/${id}`, {
        params: prepareGateway ? { prepare_gateway: 1 } : undefined,
    });
    return data.data || data;
};

export const payInvoiceWithBalance = async (id: number | string): Promise<{ data: BillingInvoice; paid: boolean }> => {
    const { data } = await http.post(`/api/client/billing/invoices/${id}/pay-balance`);
    return { data: data.data || data, paid: !!data.paid };
};

export const applyPromoToInvoice = async (id: number | string, code: string): Promise<BillingInvoice> => {
    const { data } = await http.post(`/api/client/billing/invoices/${id}/promo`, { code });
    return data.data || data;
};

export const cancelInvoice = async (id: number | string): Promise<BillingInvoice> => {
    const { data } = await http.post(`/api/client/billing/invoices/${id}/cancel`);
    return data.data || data;
};

/** Poll Pixpayz (checkinvoice) via the panel; never trust client-side status. */
export const verifyInvoice = async (id: number | string): Promise<{ paid: boolean; status: string }> => {
    const { data } = await http.post(`/api/client/billing/invoices/${id}/verify`);
    return { paid: !!data.paid, status: String(data.status || '') };
};

export interface ProvisionStatus {
    status: string | null;
    server_uuid: string | null;
    error: string | null;
}

export const getProvisionStatus = async (id: number | string): Promise<ProvisionStatus> => {
    const { data } = await http.get(`/api/client/billing/invoices/${id}/provision`);
    return { status: data.status ?? null, server_uuid: data.server_uuid ?? null, error: data.error ?? null };
};

export const retryProvision = async (id: number | string): Promise<ProvisionStatus> => {
    const { data } = await http.post(`/api/client/billing/invoices/${id}/retry-provision`);
    return { status: data.status ?? null, server_uuid: data.server_uuid ?? null, error: data.error ?? null };
};

export default getPackages;

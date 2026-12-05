export interface BillingPackage {
    id: number;
    name: string;
    description: string | null;
    price: number;
    period: string;
    is_active: boolean;
    memory: number;
    disk: number;
    cpu: number;
    databases: number;
    backups: number;
    allocations: number;
    egg_id?: number | null;
    node_id?: number | null;
}

export interface BillingPlan {
    id: number;
    ram_gb: number;
    cpu: number;
    disk_gb: number;
    databases: number;
    backups: number;
    price: number;
}

export interface BillingTier {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    base_price: number;
    per_gb_price: number;
    features: string[];
    purchase_limit_per_user: number | null;
    plans: BillingPlan[];
    starting_price: number;
}

export interface BillingEggVariable {
    name: string;
    env_variable: string;
    default_value: string;
    user_viewable: boolean;
    user_editable: boolean;
    rules: string;
}

export interface BillingEgg {
    id: number;
    name: string;
    nest_id: number;
    startup: string | null;
    docker_images: Record<string, string> | null;
    variables: BillingEggVariable[];
}

export interface BillingNode {
    id: number;
    name: string;
    free_allocations: number;
}

export interface BillingInvoice {
    id: number;
    type: string;
    amount: number;
    discount?: number;
    status: string;
    payment_provider?: string | null;
    payment_url?: string | null;
    provider_invoice_id?: string | null;
    package_id?: number | null;
    tier_id?: number | null;
    plan_id?: number | null;
    ram_gb?: number | null;
    subscription_id?: number | null;
    egg_id?: number | null;
    node_id?: number | null;
    package?: BillingPackage | null;
    snapshot?: {
        tier_name?: string | null;
        ram_gb?: number | null;
        base_price?: number | null;
        per_gb_price?: number | null;
        cpu?: number | null;
        disk_gb?: number | null;
        databases?: number | null;
        backups?: number | null;
        total?: number | null;
        server_name?: string | null;
        renewal?: boolean;
    } | null;
    due_at?: string | null;
    paid_at?: string | null;
    metadata?: {
        qris_image?: string | null;
        qr_string?: string | null;
        expired_at?: string | null;
        pixpayz_error?: string | null;
        pixpayz?: Record<string, unknown>;
    } | null;
    provision_status?: string | null;
    provision_error?: string | null;
    server_id?: number | null;
    server_uuid?: string | null;
    created_at?: string;
}

export interface BillingTransaction {
    id: number;
    invoice_id: number | null;
    type: 'credit' | 'debit';
    amount: number;
    balance_after: number;
    description: string;
    created_at?: string;
}

export interface BillingSubscription {
    id: number;
    package_id: number;
    server_id: number | null;
    invoice_id: number | null;
    status: string;
    auto_renew: boolean;
    auto_topup?: boolean;
    current_period_start?: string | null;
    current_period_end?: string | null;
    grace_until?: string | null;
    last_renew_result?: string | null;
    last_renew_at?: string | null;
    metadata?: Record<string, unknown> | null;
    package?: BillingPackage | null;
    server?: {
        id: number;
        uuid: string;
        name: string;
    } | null;
}

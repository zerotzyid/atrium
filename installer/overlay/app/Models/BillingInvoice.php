<?php

namespace Pterodactyl\Models;

use Illuminate\Support\Str;

class BillingInvoice extends Model
{
    protected $table = 'billing_invoices';

    protected $fillable = [
        'user_id', 'package_id', 'tier_id', 'plan_id', 'ram_gb', 'subscription_id', 'egg_id', 'node_id',
        'promo_code_id', 'referral_code', 'type', 'amount', 'discount', 'status', 'payment_provider',
        'provider_invoice_id', 'payment_url', 'idempotency_key', 'due_at', 'paid_at', 'metadata', 'snapshot',
        'provision_status', 'provision_error', 'server_id', 'server_uuid',
    ];

    protected $casts = [
        'amount' => 'integer',
        'discount' => 'integer',
        'ram_gb' => 'integer',
        'metadata' => 'array',
        'snapshot' => 'array',
        'due_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(BillingPackage::class, 'package_id');
    }

    public function tier()
    {
        return $this->belongsTo(BillingTier::class, 'tier_id');
    }

    public function plan()
    {
        return $this->belongsTo(BillingPlan::class, 'plan_id');
    }

    public function subscription()
    {
        return $this->belongsTo(BillingSubscription::class, 'subscription_id');
    }

    public function egg()
    {
        return $this->belongsTo(\Pterodactyl\Models\Egg::class, 'egg_id');
    }

    public function node()
    {
        return $this->belongsTo(\Pterodactyl\Models\Node::class, 'node_id');
    }

    public function promoCode()
    {
        return $this->belongsTo(BillingPromoCode::class, 'promo_code_id');
    }

    public static function makeIdempotencyKey(): string
    {
        return (string) Str::uuid();
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
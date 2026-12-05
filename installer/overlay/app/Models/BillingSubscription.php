<?php

namespace Pterodactyl\Models;

class BillingSubscription extends Model
{
    protected $table = 'billing_subscriptions';

    protected $fillable = [
        'user_id', 'server_id', 'package_id', 'tier_id', 'plan_id', 'invoice_id', 'status',
        'auto_renew', 'auto_topup', 'current_period_start', 'current_period_end',
        'grace_until', 'last_renew_result', 'last_renew_at', 'metadata',
    ];

    protected $casts = [
        'auto_renew' => 'boolean',
        'auto_topup' => 'boolean',
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'grace_until' => 'datetime',
        'last_renew_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function server()
    {
        return $this->belongsTo(Server::class);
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

    public function invoice()
    {
        return $this->belongsTo(BillingInvoice::class, 'invoice_id');
    }
}
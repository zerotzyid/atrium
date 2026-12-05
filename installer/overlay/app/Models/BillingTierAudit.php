<?php

namespace Pterodactyl\Models;

class BillingTierAudit extends Model
{
    protected $table = 'billing_tier_audits';

    protected $fillable = ['tier_id', 'plan_id', 'action', 'before', 'after', 'admin_id'];

    protected $casts = [
        'before' => 'array',
        'after' => 'array',
    ];

    public function tier()
    {
        return $this->belongsTo(BillingTier::class, 'tier_id');
    }

    public function plan()
    {
        return $this->belongsTo(BillingPlan::class, 'plan_id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
<?php

namespace Pterodactyl\Models;

class BillingTier extends Model
{
    protected $table = 'billing_tiers';

    protected $fillable = [
        'name', 'slug', 'description', 'base_price', 'per_gb_price', 'features',
        'allowed_egg_ids', 'purchase_limit_per_user', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'base_price' => 'integer',
        'per_gb_price' => 'integer',
        'purchase_limit_per_user' => 'integer',
        'features' => 'array',
        'allowed_egg_ids' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function plans()
    {
        return $this->hasMany(BillingPlan::class, 'tier_id')->orderBy('ram_gb');
    }

    public function activePlans()
    {
        return $this->hasMany(BillingPlan::class, 'tier_id')->where('is_active', true)->orderBy('ram_gb');
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
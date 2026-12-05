<?php

namespace Pterodactyl\Models;

class BillingPlan extends Model
{
    protected $table = 'billing_plans';

    protected $fillable = [
        'tier_id', 'ram_gb', 'cpu', 'disk_gb', 'databases', 'backups',
        'swap', 'io', 'allocations', 'threads', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'ram_gb' => 'integer',
        'cpu' => 'integer',
        'disk_gb' => 'integer',
        'databases' => 'integer',
        'backups' => 'integer',
        'swap' => 'integer',
        'io' => 'integer',
        'allocations' => 'integer',
        'threads' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function tier()
    {
        return $this->belongsTo(BillingTier::class, 'tier_id');
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
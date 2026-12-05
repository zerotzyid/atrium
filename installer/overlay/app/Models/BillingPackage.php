<?php

namespace Pterodactyl\Models;

class BillingPackage extends Model
{
    protected $table = 'billing_packages';

    protected $fillable = [
        'name', 'description', 'egg_id', 'node_id', 'memory', 'swap', 'disk', 'io',
        'cpu', 'threads', 'databases', 'allocations', 'backups', 'price', 'period',
        'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'integer',
    ];

    public function egg()
    {
        return $this->belongsTo(Egg::class);
    }

    public function node()
    {
        return $this->belongsTo(Node::class);
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
<?php

namespace Pterodactyl\Models;

class BillingPromoCode extends Model
{
    protected $table = 'billing_promo_codes';

    protected $fillable = ['code', 'type', 'value', 'max_uses', 'max_uses_per_user', 'used_count', 'expires_at', 'is_active'];

    protected $casts = [
        'value' => 'integer',
        'max_uses' => 'integer',
        'max_uses_per_user' => 'integer',
        'used_count' => 'integer',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];
}
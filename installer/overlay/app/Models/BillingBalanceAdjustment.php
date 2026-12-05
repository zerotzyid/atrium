<?php

namespace Pterodactyl\Models;

class BillingBalanceAdjustment extends Model
{
    protected $table = 'billing_balance_adjustments';

    protected $fillable = [
        'user_id', 'admin_id', 'amount', 'balance_before', 'balance_after', 'reason',
    ];

    protected $casts = [
        'amount' => 'integer',
        'balance_before' => 'integer',
        'balance_after' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
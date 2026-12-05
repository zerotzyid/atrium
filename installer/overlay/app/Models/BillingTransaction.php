<?php

namespace Pterodactyl\Models;

class BillingTransaction extends Model
{
    protected $table = 'billing_transactions';

    protected $fillable = ['user_id', 'invoice_id', 'type', 'amount', 'balance_after', 'description'];

    protected $casts = [
        'amount' => 'integer',
        'balance_after' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function invoice()
    {
        return $this->belongsTo(BillingInvoice::class, 'invoice_id');
    }
}
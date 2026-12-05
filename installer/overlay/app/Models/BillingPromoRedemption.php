<?php

namespace Pterodactyl\Models;

class BillingPromoRedemption extends Model
{
    protected $table = 'billing_promo_redemptions';

    protected $fillable = ['promo_code_id', 'user_id', 'invoice_id', 'amount'];

    protected $casts = [
        'amount' => 'integer',
    ];

    public function promoCode()
    {
        return $this->belongsTo(BillingPromoCode::class, 'promo_code_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
<?php

namespace Pterodactyl\Models;

use Illuminate\Support\Str;

class AffiliateReferral extends Model
{
    protected $table = 'affiliate_referrals';

    protected $fillable = ['user_id', 'code', 'commission_percent'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function generateCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (self::where('code', $code)->exists());

        return $code;
    }
}
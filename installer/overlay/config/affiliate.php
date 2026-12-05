<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Affiliate / reseller defaults
    |--------------------------------------------------------------------------
    | Commission is credited to the referrer when a referred user pays a
    | package invoice. Percent is per-user overridable via the
    | affiliate_referrals table (admin-editable later).
    */
    'default_percent' => (int) env('AFFILIATE_DEFAULT_PERCENT', 10),
    'min_payout' => (int) env('AFFILIATE_MIN_PAYOUT', 10000),
];
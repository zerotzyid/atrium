<?php

return [
    // Default SEO values. Overridable from Admin > SEO (stored in theme_settings).
    'title' => env('SEO_TITLE', config('app.name', 'Pterodactyl')),
    'description' => env('SEO_DESCRIPTION', 'Panel hosting game modern dengan performa tinggi, dukungan 24/7, dan harga terjangkau.'),
    'keywords' => env('SEO_KEYWORDS', 'hosting game, panel pterodactyl, vps game, server minecraft, server ark, hosting termurah'),
    'og_image' => env('SEO_OG_IMAGE', ''),
    'logo' => env('SEO_LOGO', ''),
    'twitter' => env('SEO_TWITTER', ''),
    'theme_color' => env('SEO_THEME_COLOR', '#09090b'),
    'index' => env('SEO_INDEX', true),
    'sitemap' => env('SEO_SITEMAP', true),
    'ga4' => env('SEO_GA4', ''),
    'gtm' => env('SEO_GTM', ''),
    'google_verification' => env('SEO_GOOGLE_VERIFICATION', ''),
    'bing_verification' => env('SEO_BING_VERIFICATION', ''),
];
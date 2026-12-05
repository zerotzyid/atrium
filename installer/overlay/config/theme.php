<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Theme identity
    |--------------------------------------------------------------------------
    */
    'name' => env('THEME_NAME', 'Pterodactyl Theme'),
    'default_mode' => env('THEME_DEFAULT_MODE', 'dark'), // dark | light

    /*
    |--------------------------------------------------------------------------
    | Design tokens (CSS variables)
    |--------------------------------------------------------------------------
    | Values are emitted as CSS custom properties. Admin can override via
    | the theme_settings table (key prefixed with "token:").
    */
    'tokens' => [
        'dark' => [
            '--bg' => '#09090b',
            '--surface' => '#101013',
            '--surface-2' => '#17171b',
            '--border' => '#26262c',
            '--text' => '#f4f4f5',
            '--text-muted' => '#8b8b96',
            '--accent' => '#f4f4f5',
            '--accent-contrast' => '#09090b',
            '--success' => '#4ade80',
            '--warning' => '#fbbf24',
            '--danger' => '#f87171',
            '--grid' => 'rgba(255,255,255,.035)',
            '--radius' => '8px',
            '--radius-card' => '12px',
            '--font-sans' => 'Inter, system-ui, -apple-system, sans-serif',
            '--font-mono' => 'JetBrains Mono, ui-monospace, monospace',
        ],
        'light' => [
            '--bg' => '#f6f6f7',
            '--surface' => '#ffffff',
            '--surface-2' => '#f0f0f2',
            '--border' => '#e2e2e6',
            '--text' => '#111114',
            '--text-muted' => '#6b6b76',
            '--accent' => '#111114',
            '--accent-contrast' => '#ffffff',
            '--success' => '#22c55e',
            '--warning' => '#f59e0b',
            '--danger' => '#ef4444',
            '--grid' => 'rgba(0,0,0,.04)',
            '--radius' => '8px',
            '--radius-card' => '12px',
            '--font-sans' => 'Inter, system-ui, -apple-system, sans-serif',
            '--font-mono' => 'JetBrains Mono, ui-monospace, monospace',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | License
    |--------------------------------------------------------------------------
    */
    'license' => [
        'grace_days' => (int) env('THEME_LICENSE_GRACE_DAYS', 7),
        'check_interval_hours' => (int) env('THEME_LICENSE_CHECK_INTERVAL', 24),
        // Offline (PLN-token style): signed token verified locally with the seller's public key.
        'public_key' => env('THEME_LICENSE_PUBLIC_KEY'),
        'offline' => true,
        // HMAC-SHA256 shared secret (256-bit, server-side only — never sent to the browser).
        // Used by the license token generator (public/license-generator.html). Keep this file private.
        'secret' => env('THEME_LICENSE_SECRET', '322b05a38ec45cb2d60a7ed48f92b36033b78a33b70ee907ba1eef862b4ddb7d'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Language
    |--------------------------------------------------------------------------
    */
    'languages' => ['en', 'id'],
];

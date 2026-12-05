<?php

return [
    // Master switch. Set LICENSE_ENABLED=false to disable the gate entirely.
    'enabled' => env('LICENSE_ENABLED', true),

    // Optional override. When empty, the embedded theme secret
    // (config/theme.php -> license.secret) is used automatically.
    'secret' => env('LICENSE_SECRET', ''),

    // Optional domain/subject lock. If set, the token "sub" must match this value.
    'subject' => env('LICENSE_SUBJECT', null),

    // Bind the token to the panel domain/hostname (APP_URL). Recommended.
    'bind_domain' => env('LICENSE_BIND_DOMAIN', true),

    // Online license server (hybrid). Empty = offline HMAC only.
    // Example: https://license.example.com
    'server' => env('LICENSE_SERVER_URL', ''),

    // Offline grace (days) when the server cannot be reached.
    'grace_days' => env('LICENSE_GRACE_DAYS', 7),

    // How long a successful online check is cached (seconds).
    'cache_ttl' => env('LICENSE_CACHE_TTL', 21600), // 6 hours

    // The license token itself. Loaded from the database setting "license:key"
    // (Admin > Settings) via SettingsServiceProvider; falls back to LICENSE_KEY.
    'key' => env('LICENSE_KEY', null),
];
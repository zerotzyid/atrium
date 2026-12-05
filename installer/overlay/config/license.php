<?php

return [
    // Master switch. Set LICENSE_ENABLED=false to disable the gate entirely.
    'enabled' => env('LICENSE_ENABLED', true),

    // Optional override. When empty, the embedded theme secret
    // (config/theme.php -> license.secret) is used automatically.
    'secret' => env('LICENSE_SECRET', ''),

    // Optional domain/subject lock. If set, the token "sub" must match this value.
    'subject' => env('LICENSE_SUBJECT', null),

    // The license token itself. Loaded from the database setting "license:key"
    // (Admin > Settings) via SettingsServiceProvider; falls back to LICENSE_KEY.
    'key' => env('LICENSE_KEY', null),
];
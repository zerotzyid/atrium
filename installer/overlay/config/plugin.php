<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Plugin system (.zx)
    |--------------------------------------------------------------------------
    | Plugins are ZIP archives (.zx) extracted into a staging area, validated,
    | then installed under the plugins directory. Only active plugins are
    | booted (their entry PHP file is included in an isolated try/catch).
    */
    'enabled' => env('PLUGIN_SYSTEM_ENABLED', true),

    'path' => env('PLUGIN_PATH', storage_path('app/plugins')),
    'staging' => env('PLUGIN_STAGING', storage_path('app/plugins-staging')),

    'manifest' => 'plugin.json',
    'max_size' => (int) env('PLUGIN_MAX_SIZE', 5 * 1024 * 1024),        // 5 MB archive
    'max_file_size' => (int) env('PLUGIN_MAX_FILE_SIZE', 2 * 1024 * 1024), // 2 MB per file
    'max_files' => (int) env('PLUGIN_MAX_FILES', 200),
];
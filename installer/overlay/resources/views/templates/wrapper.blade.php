<!DOCTYPE html>
<html>
    <head>
        <title>{{ config('app.name', 'Pterodactyl') }}</title>

        @section('meta')
            <meta charset="utf-8">
            <meta http-equiv="X-UA-Compatible" content="IE=edge">
            <meta content="width=device-width, initial-scale=1, viewport-fit=cover" name="viewport">
            <meta name="csrf-token" content="{{ csrf_token() }}">
            <meta name="robots" content="noindex">
            <link rel="apple-touch-icon" sizes="180x180" href="/favicons/apple-touch-icon.png">
            <link rel="icon" type="image/png" href="/favicons/favicon-32x32.png" sizes="32x32">
            <link rel="icon" type="image/png" href="/favicons/favicon-16x16.png" sizes="16x16">
            <link rel="manifest" href="/favicons/manifest.json">
            <link rel="mask-icon" href="/favicons/safari-pinned-tab.svg" color="#bc6e3c">
            <link rel="shortcut icon" href="/favicons/favicon.ico">
            <meta name="msapplication-config" content="/favicons/browserconfig.xml">
            <meta name="theme-color" content="#0e4688">
        @show

        @section('user-data')
            @if(!is_null(Auth::user()))
                <script>
                    window.PterodactylUser = {!! json_encode(Auth::user()->toVueObject()) !!};
                </script>
            @endif
            @if(!empty($siteConfiguration))
                <script>
                    window.SiteConfiguration = {!! json_encode($siteConfiguration) !!};
                </script>
            @endif
        @show

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
        @yield('assets')

        <style id="theme-tokens">{!! app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->toCssAll() !!}</style>
        @if(app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->brandBackground())
        <style>body { background-image: url('{{ app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->brandBackground() }}'); background-size: cover; background-attachment: fixed; }</style>
        @else
        <style>
            body {
                background-color: var(--bg);
                background-image:
                    linear-gradient(var(--grid) 1px, transparent 1px),
                    linear-gradient(90deg, var(--grid) 1px, transparent 1px);
                background-size: 32px 32px;
            }

        </style>
        @endif
        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('theme-mode');
                    var initial = stored || '{{ app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->defaultMode() }}';
                    document.documentElement.setAttribute('data-theme', initial);
                    document.body && document.body.setAttribute('data-theme', initial);
                } catch (e) {}
            })();
        </script>

        @include('layouts.scripts')
        <style>
            #boot{position:fixed;inset:0;z-index:100;display:grid;place-items:center;background:var(--bg);transition:opacity .4s ease,visibility .4s}
            #boot.out{opacity:0;visibility:hidden;pointer-events:none}
            #boot .boot-card{display:flex;flex-direction:column;align-items:center;gap:1.25rem}
            #boot .boot-logo{width:3rem;height:3rem;border-radius:12px;display:grid;place-items:center;background:var(--accent);color:var(--accent-contrast);font-weight:600}
            #boot .boot-pg{width:180px;height:2px;background:var(--border);border-radius:2px;overflow:hidden}
            #boot .boot-pg>i{display:block;height:100%;width:100%;background:var(--text);transform-origin:left;animation:bootfill 1.4s cubic-bezier(.4,0,.2,1) forwards}
            #boot .boot-status{font-family:var(--font-mono);font-size:12px;color:var(--text-muted)}
            #boot .boot-name{font-weight:600;letter-spacing:-.01em;color:var(--text)}
            #boot .boot-error{max-width:320px;text-align:center;color:var(--text-muted);font-size:13px}
            #boot .boot-retry{margin-top:.75rem;padding:8px 14px;border-radius:8px;border:1px solid var(--border);background:var(--surface-2);color:var(--text);cursor:pointer;font-size:13px;font-weight:500}
            #boot .boot-retry:hover{border-color:var(--text-muted)}
            #boot .boot-pulse{animation:bootpulse 1.4s ease-in-out infinite}
            @keyframes bootfill{from{transform:scaleX(0)}to{transform:scaleX(1)}}
            @keyframes bootpulse{50%{opacity:.55}}
            @media (prefers-reduced-motion:reduce){#boot .boot-pulse{animation:none}#boot .boot-pg>i{animation-duration:.01s}#boot{transition:none}}
        </style>
    </head>
    <body class="{{ $css['body'] ?? 'bg-neutral-50' }}" data-theme="{{ app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->defaultMode() }}">
        <div id="boot" role="status" aria-live="polite">
            <div class="boot-card">
                <div class="boot-logo boot-pulse">{{ strtoupper(substr(config('app.name', 'P'), 0, 1)) }}</div>
                <div class="text-center">
                    <div class="boot-name">{{ config('app.name', 'Pterodactyl') }}</div>
                    <div class="boot-status" id="boot-status">Menghubungkan ke panel…</div>
                </div>
                <div class="boot-pg"><i></i></div>
            </div>
        </div>
        @section('content')
            {!! app(\Pterodactyl\Services\Plugin\PluginRegistry::class)->render('client.content.top') !!}
            @yield('above-container')
            @yield('container')
            @yield('below-container')
            {!! app(\Pterodactyl\Services\Plugin\PluginRegistry::class)->render('client.content.bottom') !!}
        @show
        @section('scripts')
            {!! $asset->js('main.js') !!}
            {!! app(\Pterodactyl\Services\Plugin\PluginRegistry::class)->render('client.scripts') !!}
        @show
    </body>
</html>

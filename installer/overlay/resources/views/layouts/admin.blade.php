<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <title>{{ config('app.name', 'Pterodactyl') }} - @yield('title')</title>
        <meta content="width=device-width, initial-scale=1, viewport-fit=cover" name="viewport">
        <meta name="robots" content="noindex, nofollow">
        <meta name="_token" content="{{ csrf_token() }}">

        <link rel="apple-touch-icon" sizes="180x180" href="/favicons/apple-touch-icon.png">
        <link rel="icon" type="image/png" href="/favicons/favicon-32x32.png" sizes="32x32">
        <link rel="icon" type="image/png" href="/favicons/favicon-16x16.png" sizes="16x16">
        <link rel="manifest" href="/favicons/manifest.json">
        <link rel="mask-icon" href="/favicons/safari-pinned-tab.svg" color="#bc6e3c">
        <link rel="shortcut icon" href="/favicons/favicon.ico">
        <meta name="msapplication-config" content="/favicons/browserconfig.xml">
        <meta name="theme-color" content="#0b0d10">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
        <style id="theme-tokens">{!! app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->toCssAll() !!}</style>
        @if(app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->brandBackground())
        <style>body { background-image: url('{{ app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->brandBackground() }}'); background-size: cover; background-attachment: fixed; }</style>
        @endif

        @include('layouts.scripts')

        @section('scripts')
            {!! Theme::css('vendor/select2/select2.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/bootstrap/bootstrap.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/adminlte/admin.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/adminlte/colors/skin-blue.min.css?t={cache-version}') !!}
            {!! Theme::css('css/admin-monochrome.css?t={cache-version}') !!}
            {!! Theme::css('css/admin-atrium.css?t={cache-version}') !!}
            {!! Theme::css('vendor/sweetalert/sweetalert.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/animate/animate.min.css?t={cache-version}') !!}
            {!! Theme::css('css/pterodactyl.css?t={cache-version}') !!}
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">

            <!--[if lt IE 9]>
            <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
            <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
            <![endif]-->
        @show
    </head>
    <body class="hold-transition" data-theme="{{ app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->defaultMode() }}">
        @php
            try {
                $lic = app(\Pterodactyl\Services\Licensing\LicenseService::class);
                $licActive = $lic->isLicensed();
            } catch (\Throwable $e) {
                $licActive = null;
            }
        @endphp
        <div class="atrium-shell">
            <aside class="atrium-side" id="atriumSide">
                <a href="{{ route('index') }}" class="atrium-logo">
                    @if(app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->brandLogo())
                        <img src="{{ app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->brandLogo() }}" alt="logo" style="max-height:28px;">
                    @else
                        <i><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8l-9-5-9 5v8l9 5 9-5z"/></svg></i>
                        <span>{{ app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->brandName() }}</span>
                    @endif
                    <span class="chip">Admin</span>
                </a>
                <nav class="atrium-nav">
                    <div class="atrium-lbl">Basic Administration</div>
                    <a href="{{ route('admin.index') }}" class="{{ Route::currentRouteName() === 'admin.index' ? 'on' : '' }}"><i class="fa fa-home"></i><span>Overview</span></a>
                    <a href="{{ route('admin.about') }}" class="{{ Route::currentRouteName() === 'admin.about' ? 'on' : '' }}"><i class="fa fa-info-circle"></i><span>About</span></a>
                    <a href="{{ route('admin.settings') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.settings') ? 'on' : '' }}"><i class="fa fa-wrench"></i><span>Settings</span></a>
                    <a href="{{ route('admin.theme') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.theme') ? 'on' : '' }}"><i class="fa fa-paint-brush"></i><span>Theme &amp; License</span></a>
                    <a href="{{ route('admin.seo') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.seo') ? 'on' : '' }}"><i class="fa fa-search"></i><span>SEO</span></a>
                    <a href="{{ route('admin.billing') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.billing') ? 'on' : '' }}"><i class="fa fa-credit-card"></i><span>Billing</span></a>
                    <a href="{{ route('admin.plugin') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.plugin') ? 'on' : '' }}"><i class="fa fa-puzzle-piece"></i><span>Plugin</span></a>
                    <a href="{{ route('admin.credits') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.credits') ? 'on' : '' }}"><i class="fa fa-info-circle"></i><span>Credits</span></a>
                    <a href="{{ route('admin.affiliate') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.affiliate') ? 'on' : '' }}"><i class="fa fa-share-alt"></i><span>Affiliate</span></a>
                    <a href="{{ route('admin.api.index') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.api') ? 'on' : '' }}"><i class="fa fa-gamepad"></i><span>Application API</span></a>

                    <div class="atrium-lbl">Management</div>
                    <a href="{{ route('admin.databases') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.databases') ? 'on' : '' }}"><i class="fa fa-database"></i><span>Databases</span></a>
                    <a href="{{ route('admin.locations') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.locations') ? 'on' : '' }}"><i class="fa fa-globe"></i><span>Locations</span></a>
                    <a href="{{ route('admin.nodes') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.nodes') ? 'on' : '' }}"><i class="fa fa-sitemap"></i><span>Nodes</span></a>
                    <a href="{{ route('admin.servers') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.servers') ? 'on' : '' }}"><i class="fa fa-server"></i><span>Servers</span></a>
                    <a href="{{ route('admin.users') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.users') ? 'on' : '' }}"><i class="fa fa-users"></i><span>Users</span></a>

                    <div class="atrium-lbl">Service Management</div>
                    <a href="{{ route('admin.mounts') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.mounts') ? 'on' : '' }}"><i class="fa fa-magic"></i><span>Mounts</span></a>
                    <a href="{{ route('admin.nests') }}" class="{{ starts_with(Route::currentRouteName(), 'admin.nests') ? 'on' : '' }}"><i class="fa fa-th-large"></i><span>Nests</span></a>

                    @php $pluginSidebar = app(\Pterodactyl\Services\Plugin\PluginRegistry::class)->sidebarItems(); @endphp
                    @if(count($pluginSidebar) > 0)
                        <div class="atrium-lbl">Plugin</div>
                        @foreach($pluginSidebar as $item)
                            <a href="{{ $item['url'] }}" class="{{ starts_with(Route::currentRouteName(), 'admin.plugin') && $item['section'] && starts_with(Route::currentRouteName(), $item['section']) ? 'on' : '' }}"><i class="{{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span></a>
                        @endforeach
                    @endif
                </nav>
                <div class="atrium-license">
                    <div class="atrium-lbl">Lisensi</div>
                    <div class="mono" style="margin-top:4px">
                        @if($licActive === null)
                            <span class="dot" style="background:var(--text-muted)"></span> -
                        @elseif($licActive)
                            <span class="dot" style="background:var(--success)"></span> Aktif
                        @else
                            <span class="dot" style="background:var(--danger)"></span> Tidak aktif
                        @endif
                    </div>
                </div>
            </aside>
            <div class="atrium-main">
                <header class="atrium-top">
                    <button class="atrium-icon-btn" id="atriumMenu" aria-label="Buka menu" aria-expanded="false">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                    <span class="chip">Panel Admin</span>
                    <span class="sp"></span>
                    {!! app(\Pterodactyl\Services\Plugin\PluginRegistry::class)->render('admin.topbar') !!}
                    <button type="button" class="theme-mode-toggle" id="themeModeToggle" title="Toggle theme mode">Dark/Light</button>
                    <a href="{{ route('account') }}" class="user">
                        <img src="https://www.gravatar.com/avatar/{{ md5(strtolower(Auth::user()->email)) }}?s=160" alt="User Image">
                        <span class="hidden-xs">{{ Auth::user()->name_first }} {{ Auth::user()->name_last }}</span>
                    </a>
                    <a href="{{ route('auth.logout') }}" id="logoutButton" title="Logout"><i class="fa fa-sign-out"></i></a>
                </header>
                <main class="atrium-page">
                    {!! app(\Pterodactyl\Services\Plugin\PluginRegistry::class)->render('admin.content.top') !!}
                    @if (count($errors) > 0)
                        <div class="alert alert-danger">
                            There was an error validating the data provided.<br><br>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @foreach (Alert::getMessages() as $type => $messages)
                        @foreach ($messages as $message)
                            <div class="alert alert-{{ $type }} alert-dismissable" role="alert">
                                {{ $message }}
                            </div>
                        @endforeach
                    @endforeach
                    @yield('content-header')
                    @yield('content')
                    {!! app(\Pterodactyl\Services\Plugin\PluginRegistry::class)->render('admin.content.bottom') !!}
                </main>
            </div>
        </div>
        <div class="atrium-scrim" id="atriumScrim"></div>
        @section('footer-scripts')
            <script>
                (function () {
                    var stored = null;
                    try { stored = localStorage.getItem('theme-mode'); } catch (e) {}
                    var initial = stored || document.body.getAttribute('data-theme') || 'dark';
                    document.body.setAttribute('data-theme', initial);
                    document.documentElement.setAttribute('data-theme', initial);
                    var btn = document.getElementById('themeModeToggle');
                    if (btn) {
                        btn.textContent = initial === 'dark' ? 'Light' : 'Dark';
                        btn.addEventListener('click', function () {
                            var next = document.body.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                            document.body.setAttribute('data-theme', next);
                            document.documentElement.setAttribute('data-theme', next);
                            try { localStorage.setItem('theme-mode', next); } catch (e) {}
                            btn.textContent = next === 'dark' ? 'Light' : 'Dark';
                        });
                    }
                })();
                (function () {
                    var side = document.getElementById('atriumSide');
                    var btn = document.getElementById('atriumMenu');
                    var scrim = document.getElementById('atriumScrim');
                    if (!side || !btn || !scrim) return;
                    function open(o) {
                        side.classList.toggle('open', o);
                        scrim.classList.toggle('show', o);
                        btn.setAttribute('aria-expanded', o ? 'true' : 'false');
                    }
                    btn.addEventListener('click', function () { open(!side.classList.contains('open')); });
                    scrim.addEventListener('click', function () { open(false); });
                    side.addEventListener('click', function (e) { if (e.target.closest('a')) open(false); });
                    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') open(false); });
                })();
            </script>
            <script src="/js/keyboard.polyfill.js" type="application/javascript"></script>
            <script>keyboardeventKeyPolyfill.polyfill();</script>

            {!! Theme::js('vendor/jquery/jquery.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/sweetalert/sweetalert.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/bootstrap/bootstrap.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/slimscroll/jquery.slimscroll.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/adminlte/app.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/bootstrap-notify/bootstrap-notify.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/select2/select2.full.min.js?t={cache-version}') !!}
            {!! Theme::js('js/admin/functions.js?t={cache-version}') !!}
            <script src="/js/autocomplete.js" type="application/javascript"></script>

            @if(Auth::user()->root_admin)
                <script>
                    $('#logoutButton').on('click', function (event) {
                        event.preventDefault();

                        var that = this;
                        swal({
                            title: 'Do you want to log out?',
                            type: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d9534f',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Log out'
                        }, function () {
                             $.ajax({
                                type: 'POST',
                                url: '{{ route('auth.logout') }}',
                                data: {
                                    _token: '{{ csrf_token() }}'
                                },complete: function () {
                                    window.location.href = '{{route('auth.login')}}';
                                }
                        });
                    });
                });
                </script>
            @endif

            <script>
                $(function () {
                    $('[data-toggle="tooltip"]').tooltip();
                })
            </script>
        @show
    </body>
</html>
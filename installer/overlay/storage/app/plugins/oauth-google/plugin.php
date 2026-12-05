<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Pterodactyl\Models\User;

$provider = 'google';
$cfg = [
    'client_id' => env('OAUTH_GOOGLE_CLIENT_ID'),
    'client_secret' => env('OAUTH_GOOGLE_CLIENT_SECRET'),
    'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
    'token' => 'https://oauth2.googleapis.com/token',
    'userinfo' => 'https://www.googleapis.com/oauth2/v3/userinfo',
    'scope' => 'openid email profile',
];

Route::middleware('web')->group(function () use ($provider, $cfg) {
    Route::get("/auth/oauth/{$provider}", function () use ($provider, $cfg) {
        if (empty($cfg['client_id']) || empty($cfg['client_secret'])) {
            return redirect('/auth/login')->with('error', 'OAuth Google belum dikonfigurasi (OAUTH_GOOGLE_CLIENT_ID/SECRET).');
        }

        $state = Str::random(40);
        session(["oauth_state_{$provider}" => $state]);

        $query = http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => url("/auth/oauth/{$provider}/callback"),
            'response_type' => 'code',
            'scope' => $cfg['scope'],
            'state' => $state,
        ]);

        return redirect("{$cfg['authorize']}?{$query}");
    });

    Route::get("/auth/oauth/{$provider}/callback", function () use ($provider, $cfg) {
        $state = session("oauth_state_{$provider}");
        if (empty($state) || ($_GET['state'] ?? null) !== $state) {
            return redirect('/auth/login')->with('error', 'State OAuth tidak valid.');
        }
        if (empty($_GET['code'])) {
            return redirect('/auth/login')->with('error', 'Kode otorisasi tidak ada.');
        }

        $tokenRes = Http::asForm()->post($cfg['token'], [
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'code' => $_GET['code'],
            'grant_type' => 'authorization_code',
            'redirect_uri' => url("/auth/oauth/{$provider}/callback"),
        ]);
        $token = $tokenRes->json('access_token');
        if (empty($token)) {
            return redirect('/auth/login')->with('error', 'Gagal menukar kode otorisasi.');
        }

        $me = Http::withToken($token)->get($cfg['userinfo'])->json();
        $email = $me['email'] ?? null;
        if (empty($email)) {
            return redirect('/auth/login')->with('error', 'Email tidak tersedia dari Google.');
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            $user = User::create([
                'username' => Str::slug(explode('@', $email)[0]) . '-' . Str::lower(Str::random(4)),
                'email' => $email,
                'name_first' => $me['given_name'] ?? 'User',
                'name_last' => $me['family_name'] ?? '',
                'password' => bcrypt(Str::random(32)),
                'root_admin' => false,
                'language' => 'en',
            ]);
        }

        Auth::guard('web')->login($user);

        return redirect('/account');
    });
});
$registry = app(\Pterodactyl\Services\Plugin\PluginRegistry::class);
$registry->sidebar('OAuth Google', url('/admin/plugin/oauth-google'), 'fa fa-google', 'admin.plugin.oauth-google');
$registry->hook('admin.content.bottom', function () {
    if (!request()->routeIs('admin.plugin.oauth-google')) {
        return '';
    }
    return '<div class="box"><div class="box-header with-border"><h3 class="box-title">Plugin OAuth Google</h3></div><div class="box-body">Plugin contoh. Atur OAUTH_GOOGLE_CLIENT_ID dan OAUTH_GOOGLE_CLIENT_SECRET, lalu aktifkan plugin ini.</div></div>';
});

Route::middleware('web')->get('/admin/plugin/oauth-google', function () {
    $configured = (bool) (env('OAUTH_GOOGLE_CLIENT_ID') && env('OAUTH_GOOGLE_CLIENT_SECRET'));
    return '<!doctype html><html><head><title>OAuth Google</title></head><body style="font-family:Inter,system-ui,sans-serif;background:#09090b;color:#f4f4f5;padding:40px"><h1>OAuth Google</h1><p>Status konfigurasi: ' . ($configured ? 'aktif' : 'belum dikonfigurasi') . '</p><p>Login: <a style="color:#f4f4f5" href="/auth/oauth/google">/auth/oauth/google</a></p><p><a style="color:#f4f4f5" href="/admin/plugin">Kembali ke Plugin</a></p></body></html>';
});

<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Pterodactyl\Models\User;

$provider = 'discord';
$cfg = [
    'client_id' => env('OAUTH_DISCORD_CLIENT_ID'),
    'client_secret' => env('OAUTH_DISCORD_CLIENT_SECRET'),
    'authorize' => 'https://discord.com/api/oauth2/authorize',
    'token' => 'https://discord.com/api/oauth2/token',
    'scope' => 'identify email',
];

Route::middleware('web')->group(function () use ($provider, $cfg) {
    Route::get("/auth/oauth/{$provider}", function () use ($provider, $cfg) {
        if (empty($cfg['client_id']) || empty($cfg['client_secret'])) {
            return redirect('/auth/login')->with('error', 'OAuth Discord belum dikonfigurasi (OAUTH_DISCORD_CLIENT_ID/SECRET).');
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
            'grant_type' => 'authorization_code',
            'code' => $_GET['code'],
            'redirect_uri' => url("/auth/oauth/{$provider}/callback"),
        ]);
        $token = $tokenRes->json('access_token');
        if (empty($token)) {
            return redirect('/auth/login')->with('error', 'Gagal menukar kode otorisasi.');
        }

        $me = Http::withToken($token)->get('https://discord.com/api/users/@me')->json();
        $email = $me['email'] ?? null;
        if (empty($email)) {
            return redirect('/auth/login')->with('error', 'Email tidak tersedia dari Discord.');
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            $username = $me['username'] ?? explode('@', $email)[0];
            $user = User::create([
                'username' => Str::slug($username) . '-' . Str::lower(Str::random(4)),
                'email' => $email,
                'name_first' => $me['global_name'] ?? $username,
                'name_last' => '',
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
$registry->sidebar('OAuth Discord', url('/admin/plugin/oauth-discord'), 'fa fa-discord', 'admin.plugin.oauth-discord');
$registry->hook('admin.content.bottom', function () {
    if (!request()->routeIs('admin.plugin.oauth-discord')) {
        return '';
    }
    return '<div class="box"><div class="box-header with-border"><h3 class="box-title">Plugin OAuth Discord</h3></div><div class="box-body">Plugin contoh. Atur OAUTH_DISCORD_CLIENT_ID dan OAUTH_DISCORD_CLIENT_SECRET, lalu aktifkan plugin ini.</div></div>';
});

Route::middleware('web')->get('/admin/plugin/oauth-discord', function () {
    $configured = (bool) (env('OAUTH_DISCORD_CLIENT_ID') && env('OAUTH_DISCORD_CLIENT_SECRET'));
    return '<!doctype html><html><head><title>OAuth Discord</title></head><body style="font-family:Inter,system-ui,sans-serif;background:#09090b;color:#f4f4f5;padding:40px"><h1>OAuth Discord</h1><p>Status konfigurasi: ' . ($configured ? 'aktif' : 'belum dikonfigurasi') . '</p><p>Login: <a style="color:#f4f4f5" href="/auth/oauth/discord">/auth/oauth/discord</a></p><p><a style="color:#f4f4f5" href="/admin/plugin">Kembali ke Plugin</a></p></body></html>';
});

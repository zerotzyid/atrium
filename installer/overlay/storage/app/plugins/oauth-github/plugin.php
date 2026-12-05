<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Pterodactyl\Models\User;

$provider = 'github';
$cfg = [
    'client_id' => env('OAUTH_GITHUB_CLIENT_ID'),
    'client_secret' => env('OAUTH_GITHUB_CLIENT_SECRET'),
    'authorize' => 'https://github.com/login/oauth/authorize',
    'token' => 'https://github.com/login/oauth/access_token',
    'scope' => 'read:user user:email',
];

Route::middleware('web')->group(function () use ($provider, $cfg) {
    Route::get("/auth/oauth/{$provider}", function () use ($provider, $cfg) {
        if (empty($cfg['client_id']) || empty($cfg['client_secret'])) {
            return redirect('/auth/login')->with('error', 'OAuth GitHub belum dikonfigurasi (OAUTH_GITHUB_CLIENT_ID/SECRET).');
        }

        $state = Str::random(40);
        session(["oauth_state_{$provider}" => $state]);

        $query = http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => url("/auth/oauth/{$provider}/callback"),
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

        $tokenRes = Http::asForm()
            ->withHeaders(['Accept' => 'application/json'])
            ->post($cfg['token'], [
                'client_id' => $cfg['client_id'],
                'client_secret' => $cfg['client_secret'],
                'code' => $_GET['code'],
                'redirect_uri' => url("/auth/oauth/{$provider}/callback"),
            ]);
        $token = $tokenRes->json('access_token');
        if (empty($token)) {
            return redirect('/auth/login')->with('error', 'Gagal menukar kode otorisasi.');
        }

        $me = Http::withToken($token)->get('https://api.github.com/user')->json();
        $email = $me['email'] ?? null;
        if (empty($email)) {
            $emails = Http::withToken($token)->get('https://api.github.com/user/emails')->json();
            foreach ((array) $emails as $e) {
                if (!empty($e['primary']) && !empty($e['verified'])) {
                    $email = $e['email'];
                    break;
                }
            }
        }
        if (empty($email)) {
            return redirect('/auth/login')->with('error', 'Email tidak tersedia dari GitHub.');
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            $name = trim(($me['name'] ?? '') . ' ' . ($me['login'] ?? ''));
            $parts = preg_split('/\s+/', $name !== '' ? $name : explode('@', $email)[0]);
            $user = User::create([
                'username' => Str::slug($me['login'] ?? explode('@', $email)[0]) . '-' . Str::lower(Str::random(4)),
                'email' => $email,
                'name_first' => $parts[0] ?? 'User',
                'name_last' => $parts[1] ?? '',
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
$registry->sidebar('OAuth GitHub', url('/admin/plugin/oauth-github'), 'fa fa-github', 'admin.plugin.oauth-github');
$registry->hook('admin.content.bottom', function () {
    if (!request()->routeIs('admin.plugin.oauth-github')) {
        return '';
    }
    return '<div class="box"><div class="box-header with-border"><h3 class="box-title">Plugin OAuth GitHub</h3></div><div class="box-body">Plugin contoh. Atur OAUTH_GITHUB_CLIENT_ID dan OAUTH_GITHUB_CLIENT_SECRET, lalu aktifkan plugin ini.</div></div>';
});

Route::middleware('web')->get('/admin/plugin/oauth-github', function () {
    $configured = (bool) (env('OAUTH_GITHUB_CLIENT_ID') && env('OAUTH_GITHUB_CLIENT_SECRET'));
    return '<!doctype html><html><head><title>OAuth GitHub</title></head><body style="font-family:Inter,system-ui,sans-serif;background:#09090b;color:#f4f4f5;padding:40px"><h1>OAuth GitHub</h1><p>Status konfigurasi: ' . ($configured ? 'aktif' : 'belum dikonfigurasi') . '</p><p>Login: <a style="color:#f4f4f5" href="/auth/oauth/github">/auth/oauth/github</a></p><p><a style="color:#f4f4f5" href="/admin/plugin">Kembali ke Plugin</a></p></body></html>';
});

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Aktifkan Lisensi - {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style id="theme-tokens">{!! app(\Pterodactyl\Services\Theme\ThemeTokenService::class)->toCssAll() !!}</style>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px 16px;background:var(--bg);color:var(--text);font-family:var(--font-sans)}
        .card{width:100%;max-width:460px;background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:24px}
        .lbl{font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--text-muted)}
        h1{font-size:22px;letter-spacing:-.02em;margin:8px 0 6px}
        p{margin:0 0 14px;color:var(--text-muted);font-size:14px;line-height:1.6}
        label{display:block;font-size:13px;margin-bottom:6px}
        input{width:100%;background:var(--surface-2);border:1px solid var(--border);border-radius:8px;padding:10px 12px;color:var(--text);font:14px var(--font-mono);min-height:40px}
        .btn{width:100%;margin-top:14px;padding:10px 14px;border-radius:8px;border:1px solid var(--accent);background:var(--accent);color:var(--accent-contrast);font-weight:600;font-size:14px;cursor:pointer;min-height:40px}
        .alert{border-radius:8px;padding:10px 12px;font-size:13px;margin-bottom:12px;border:1px solid var(--border)}
        .err{color:var(--danger);background:var(--surface-2)}
        .ok{color:var(--success);background:var(--surface-2)}
        .foot{margin-top:14px;font-size:12px;color:var(--text-muted);text-align:center}
    </style>
</head>
<body>
    <div class="card">
        <span class="lbl">Lisensi</span>
        <h1>Aktifkan panel</h1>
        <p>Masukkan token lisensi untuk membuka panel. Token diperiksa lokal (tanda tangan) + daring bila server lisensi dikonfigurasi, dengan ikatan domain dan grace offline.</p>
        @if($domain)
            <p style="font-size:12px">Domain terikat: <b class="mono">{{ $domain }}</b>@if($server) &middot; server lisensi aktif @endif</p>
        @endif

        @if(!empty($status['has_key']))
            @php
                $badge = $status['valid'] ? 'var(--success)' : 'var(--danger)';
                $badgeText = $status['valid'] ? 'Aktif' : 'Tidak valid';
                if ($status['expired']) { $badgeText = 'Kedaluwarsa'; }
            @endphp
            <div style="display:flex;justify-content:space-between;font-size:13px;padding:10px 12px;margin:12px 0;background:var(--surface-2);border:1px solid var(--border);border-radius:8px">
                <span style="color:var(--text-muted)">Status</span>
                <b style="color:{{ $badge }}">{{ $badgeText }}</b>
            </div>
            @if($status['expires_at'])
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:0 12px 10px">
                    <span style="color:var(--text-muted)">Kedaluwarsa</span>
                    <span class="mono">{{ $status['expires_at_human'] }}</span>
                </div>
            @else
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:0 12px 10px">
                    <span style="color:var(--text-muted)">Kedaluwarsa</span>
                    <span class="mono">Tanpa batas</span>
                </div>
            @endif
            @if($status['days_left'] !== null && $status['days_left'] >= 0)
                <p style="font-size:12px;margin:0 0 12px;color:var(--text-muted)">Sisa masa berlaku: <b>{{ $status['days_left'] }}</b> hari</p>
            @endif
            @if($status['last_check'])
                <p style="font-size:12px;margin:0 0 12px;color:var(--text-muted)">Pemeriksaan daring terakhir: {{ date('Y-m-d H:i', $status['last_check']) }}</p>
            @endif
        @endif

        @if(session('error'))
            <div class="alert err">{{ session('error') }}</div>
        @endif
        @if(session('success'))
            <div class="alert ok">{{ session('success') }}</div>
        @endif

        @if($enabled)
            <form action="{{ route('license.activate') }}" method="POST">
                @csrf
                <label for="key">Token lisensi</label>
                <input type="text" id="key" name="key" autocomplete="off" placeholder="payload.signature" value="{{ old('key') }}" required>
                <button type="submit" class="btn">Aktifkan</button>
            </form>
        @else
            <div class="alert err">Lisensi dinonaktifkan pada konfigurasi.</div>
        @endif

        <div class="foot">Panel ini menggunakan Atrium dari ZeroTzyID.</div>
    </div>
</body>
</html>
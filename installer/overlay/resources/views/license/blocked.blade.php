<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lisensi Tidak Valid</title>
    <style>
        :root{--bg:#09090b;--s1:#101013;--bd:#26262c;--tx:#f4f4f5;--mu:#8b8b96;--er:#f87171;color-scheme:dark}
        @media(prefers-color-scheme:light){:root{--bg:#f6f6f7;--s1:#fff;--bd:#e2e2e6;--tx:#111114;--mu:#6b6b76;color-scheme:light}}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:var(--bg);color:var(--tx);font:15px/1.6 Inter,system-ui,sans-serif;background-image:linear-gradient(rgba(255,255,255,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.035) 1px,transparent 1px);background-size:32px 32px;padding:24px}
        .card{width:100%;max-width:460px;background:var(--s1);border:1px solid var(--bd);border-radius:12px;padding:28px}
        .dot{width:10px;height:10px;border-radius:50%;background:var(--er);display:inline-block;margin-right:8px}
        h1{font-size:20px;margin:0 0 8px;letter-spacing:-.01em}
        p{color:var(--mu);margin:0 0 6px}
        code{font-family:"JetBrains Mono",ui-monospace,monospace;font-size:12px;color:var(--er)}
        .reason{margin-top:14px;padding-top:14px;border-top:1px solid var(--bd);font-size:13px;color:var(--mu)}
    </style>
</head>
<body>
    <div class="card">
        <h1><span class="dot"></span>Lisensi tidak valid atau kedaluwarsa</h1>
        <p>Akses ke panel dibatasi karena lisensi tidak aktif. Masukkan token lisensi untuk membuka panel.</p>
        <div class="reason">Kode alasan: <code>{{ $reason }}</code></div>
        <p style="margin-top:14px"><a href="/lisensi" style="color:var(--tx)">Buka halaman lisensi &rarr;</a></p>
    </div>
</body>
</html>
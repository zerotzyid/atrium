@extends('layouts.admin')
@section('title')
    Theme & License
@endsection

@section('content-header')
    <h1>Tema &amp; lisensi<small>Identitas tema, bawaan tampilan user, dan lisensi.</small></h1>
@endsection

@section('content')
@php
    $masked = '';
    $licenseKey = $license->key ?? null;
    if (!empty($licenseKey)) {
        $k = (string) $licenseKey;
        $masked = str_repeat('•', max(0, strlen($k) - 4)) . substr($k, -4);
    }
@endphp

<div style="display:grid;grid-template-columns:2fr 1fr;gap:12px" class="atrium-split">
    <div style="display:grid;gap:12px">
        <div class="box">
            <div class="box-header with-border"><h3 class="box-title">Identitas</h3></div>
            <div class="box-body">
                <form action="{{ route('admin.theme.branding') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label>Nama panel</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $brandName) }}" required>
                    </div>
                    <div class="form-group">
                        <label>Logo URL (opsional)</label>
                        <input type="text" name="logo" class="form-control" value="{{ old('logo', $brandLogo) }}">
                    </div>
                    <div class="form-group">
                        <label>Favicon URL (opsional)</label>
                        <input type="text" name="favicon" class="form-control" value="{{ old('favicon', $brandFavicon) }}">
                    </div>
                    <div class="form-group">
                        <label>Background Image URL (opsional)</label>
                        <input type="text" name="background" class="form-control" value="{{ old('background', $brandBackground) }}">
                    </div>
                    <div class="form-group">
                        <label>Label daemon di console</label>
                        <input type="text" name="daemon_label" class="form-control mono" value="{{ old('daemon_label', $daemonLabel) }}" maxlength="32" pattern="[A-Za-z0-9 ._-]+" required>
                        <p style="font-size:12px;color:var(--text-muted,#8b8b96);margin:4px 0 0">Maks 32 karakter: huruf, angka, spasi, titik, tanda hubung, garis bawah.</p>
                    </div>
                    <div class="form-group">
                        <label>Default mode</label>
                        <select name="default_mode" class="form-control">
                            <option value="dark" {{ $defaultMode === 'dark' ? 'selected' : '' }}>Gelap</option>
                            <option value="light" {{ $defaultMode === 'light' ? 'selected' : '' }}>Terang</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan identitas</button>
                </form>
            </div>
        </div>

        <div class="box">
            <div class="box-header with-border"><h3 class="box-title">Bawaan tampilan user</h3></div>
            <div class="box-body">
                <form action="{{ route('admin.theme.preferences') }}" method="POST">
                    @csrf
                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px" class="atrium-3">
                        <div class="form-group">
                            <label>Tema</label>
                            <select name="default_theme" class="form-control">
                                <option value="system" {{ $defaultTheme === 'system' ? 'selected' : '' }}>Ikuti sistem</option>
                                <option value="dark" {{ $defaultTheme === 'dark' ? 'selected' : '' }}>Gelap</option>
                                <option value="light" {{ $defaultTheme === 'light' ? 'selected' : '' }}>Terang</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Kepadatan</label>
                            <select name="default_density" class="form-control">
                                <option value="comfortable" {{ $defaultDensity === 'comfortable' ? 'selected' : '' }}>Nyaman</option>
                                <option value="compact" {{ $defaultDensity === 'compact' ? 'selected' : '' }}>Ringkas</option>
                                <option value="dense" {{ $defaultDensity === 'dense' ? 'selected' : '' }}>Padat</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Aksen</label>
                            <input type="text" name="accent" class="form-control mono" value="{{ old('accent', $accent) }}">
                        </div>
                    </div>
                    <p style="font-size:12px;color:var(--text-muted,#8b8b96);margin:0 0 10px">User boleh mengubahnya sendiri di halaman Tampilan.</p>
                    <button type="submit" class="btn btn-primary">Simpan preferensi</button>
                </form>
            </div>
        </div>

        <div class="box">
            <div class="box-header with-border"><h3 class="box-title">Pixpayz Settings</h3></div>
            <div class="box-body">
                <p><strong>Webhook URL:</strong> <code>{{ $webhookUrl }}</code></p>
                <form action="{{ route('admin.theme.pixpayz') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label>API Key</label>
                        <input type="text" name="api_key" class="form-control" value="{{ old('api_key', $pixpayzApiKey) }}">
                    </div>
                    <div class="form-group">
                        <label>Base URL</label>
                        <input type="text" name="base_url" class="form-control" value="{{ old('base_url', $pixpayzBaseUrl) }}">
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Pixpayz</button>
                </form>
            </div>
        </div>
        <div class="box">
            <div class="box-header with-border"><h3 class="box-title">Notifikasi Telegram</h3></div>
            <div class="box-body">
                <form action="{{ route('admin.theme.telegram') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label>Bot token</label>
                        <input type="text" name="bot_token" class="form-control mono" value="" autocomplete="off" placeholder="{{ $telegramHasToken ? '•••••••• (tersimpan, terenkripsi)' : 'Tempel bot token' }}">
                        <p style="font-size:12px;color:var(--text-muted,#8b8b96);margin:4px 0 0">Token disimpan terenkripsi dan tidak pernah ditampilkan utuh.</p>
                    </div>
                    <div class="form-group">
                        <label>Chat ID untuk tes</label>
                        <input type="text" name="test_chat" class="form-control mono" value="{{ old('test_chat', $telegramChatId) }}">
                    </div>
                    @foreach($telegramTemplates as $event => $tpl)
                        <div class="form-group">
                            <label>Template: {{ $event }}</label>
                            <textarea name="templates[{{ $event }}]" class="form-control mono" rows="2">{{ old('templates.' . $event, $tpl) }}</textarea>
                        </div>
                    @endforeach
                    <button type="submit" class="btn btn-primary">Simpan Telegram</button>
                </form>
                <form action="{{ route('admin.theme.telegram.test') }}" method="POST" style="margin-top:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                    @csrf
                    <input type="text" name="chat_id" class="form-control mono" style="flex:1;min-width:160px" placeholder="Chat ID" value="{{ $telegramChatId }}" required>
                    <button type="submit" class="btn btn-default">Kirim tes</button>
                </form>
            </div>
        </div>
    </div>

    <div style="display:grid;gap:12px;align-self:start">
        <div class="box">
            <div class="box-header with-border"><h3 class="box-title">Lisensi</h3></div>
            <div class="box-body">
                @php
                    $ls = $licenseStatus ?? [];
                    $statusValid = !empty($ls['valid']);
                    $statusColor = $statusValid ? 'var(--success,#4ade80)' : 'var(--danger,#f87171)';
                    $statusLabel = $statusValid ? 'Aktif' : 'Tidak valid';
                    if (!empty($ls['expired'])) { $statusLabel = 'Kedaluwarsa'; }
                    if (empty($ls['has_key'])) { $statusLabel = 'Belum diaktifkan'; $statusColor = 'var(--text-muted,#8b8b96)'; }
                @endphp
                <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                    <span style="color:var(--text-muted,#8b8b96)">Status</span>
                    <span class="chip" style="color:{{ $statusColor }}">{{ $statusLabel }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                    <span style="color:var(--text-muted,#8b8b96)">Mode</span>
                    <span class="mono">{{ strtoupper($ls['mode'] ?? 'offline') }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                    <span style="color:var(--text-muted,#8b8b96)">Domain terikat</span>
                    <span class="mono">{{ $ls['domain'] ?? $license->domain ?? '-' }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                    <span style="color:var(--text-muted,#8b8b96)">Kedaluwarsa</span>
                    <span class="mono">{{ $ls['expires_at_human'] ?? 'Tanpa batas' }}</span>
                </div>
                @if(($ls['days_left'] ?? null) !== null && ($ls['days_left'] ?? 0) >= 0)
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                        <span style="color:var(--text-muted,#8b8b96)">Sisa masa berlaku</span>
                        <span class="mono" style="color:{{ (($ls['days_left'] ?? 0) <= 7) ? 'var(--danger,#f87171)' : 'inherit' }}">{{ $ls['days_left'] }} hari</span>
                    </div>
                @endif
                @if(!empty($ls['last_check']))
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                        <span style="color:var(--text-muted,#8b8b96)">Cek daring</span>
                        <span class="mono">{{ date('Y-m-d H:i', $ls['last_check']) }}</span>
                    </div>
                @endif
                @if($ls['reason'] ?? null)
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                        <span style="color:var(--text-muted,#8b8b96)">Alasan</span>
                        <span class="mono">{{ $ls['reason'] }}</span>
                    </div>
                @endif
                <form action="{{ route('admin.theme.license.register') }}" method="POST" style="margin-top:12px">
                    @csrf
                    <div class="form-group">
                        <label>Token lisensi</label>
                        <input type="text" name="key" class="form-control mono" value="" placeholder="{{ ($ls['masked'] ?? '') !== '' ? ($ls['masked'] . ' (ganti)') : 'Tempel token lisensi' }}" autocomplete="off" required>
                        <p style="font-size:12px;color:var(--text-muted,#8b8b96);margin:4px 0 0">Token disimpan sebagian (masked); tidak ditampilkan utuh kembali.</p>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        <button type="submit" class="btn btn-primary">Aktifkan</button>
                        <button type="submit" formaction="{{ route('admin.theme.license.validate') }}" class="btn btn-default">Periksa status</button>
                    </div>
                </form>
                <p style="font-size:12px;color:var(--text-muted,#8b8b96);margin:10px 0 0">Grace offline: {{ $ls['grace_days'] ?? 7 }} hari. Masa berlaku dari token (exp) ditegakkan otomatis.</p>
            </div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px" class="atrium-split">
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Design Tokens (Dark)</h3></div>
        <div class="box-body">
            <form action="{{ route('admin.theme.tokens') }}" method="POST">
                @csrf
                <input type="hidden" name="mode" value="dark">
                <table class="table table-striped">
                    <thead><tr><th>Token</th><th>Value</th></tr></thead>
                    <tbody>
                    @foreach($tokens as $k => $v)
                        <tr><td><code>{{ $k }}</code></td><td><input type="text" name="tokens[{{ $k }}]" class="form-control" value="{{ $v }}"></td></tr>
                    @endforeach
                    </tbody>
                </table>
                <button type="submit" class="btn btn-primary">Simpan token gelap</button>
            </form>
        </div>
    </div>
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Design Tokens (Light)</h3></div>
        <div class="box-body">
            <form action="{{ route('admin.theme.tokens') }}" method="POST">
                @csrf
                <input type="hidden" name="mode" value="light">
                <table class="table table-striped">
                    <thead><tr><th>Token</th><th>Value</th></tr></thead>
                    <tbody>
                    @foreach($lightTokens as $k => $v)
                        <tr><td><code>{{ $k }}</code></td><td><input type="text" name="tokens[{{ $k }}]" class="form-control" value="{{ $v }}"></td></tr>
                    @endforeach
                    </tbody>
                </table>
                <button type="submit" class="btn btn-primary">Simpan token terang</button>
            </form>
        </div>
    </div>
</div>

<style>
@media(max-width:900px){.atrium-split{grid-template-columns:1fr!important}.atrium-3{grid-template-columns:1fr!important}}
</style>
@endsection
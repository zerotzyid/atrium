@extends('layouts.admin')
@section('title') Credits @endsection
@section('content-header')
    <h1>Credits<small>Informasi panel dan pengembang.</small></h1>
@endsection
@section('content')
<div class="box">
    <div class="box-header with-border"><h3 class="box-title">Panel</h3></div>
    <div class="box-body">
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
            <div style="width:44px;height:44px;border-radius:12px;background:var(--accent,#f4f4f5);display:grid;place-items:center;color:var(--accent-ink,#09090b);font-weight:700;font-size:18px">
                {{ strtoupper(substr($panelName, 0, 1)) }}
            </div>
            <div>
                <div style="font-size:18px;font-weight:600;color:var(--text,#f4f4f5)">{{ $panelName }}</div>
                <div style="font-size:12px;color:var(--text-muted,#8b8b96)">Ditenagai Pterodactyl</div>
            </div>
        </div>
    </div>
</div>

<div class="box" style="margin-top:12px">
    <div class="box-header with-border"><h3 class="box-title">Pengembang</h3></div>
    <div class="box-body">
        <div style="font-size:18px;font-weight:600;color:var(--text,#f4f4f5)">{{ $author }}</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;margin-top:12px">
            @foreach($links as $link)
                <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer"
                   style="display:flex;flex-direction:column;gap:2px;padding:12px 14px;border:1px solid var(--border,#26262c);border-radius:12px;text-decoration:none;color:inherit;background:var(--surface,#101013)">
                    <span style="font-size:12px;color:var(--text-muted,#8b8b96)">{{ $link['label'] }}</span>
                    <span class="mono" style="font-size:13px;color:var(--text,#f4f4f5)">{{ $link['handle'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
</div>

<div class="box" style="margin-top:12px">
    <div class="box-header with-border"><h3 class="box-title">Lisensi</h3></div>
    <div class="box-body" style="font-size:13px;color:var(--text-muted,#8b8b96)">
        <div>&copy; 2015 - {{ date('Y') }} Pterodactyl&reg;. Hak cipta Pterodactyl Software.</div>
        <div style="margin-top:4px">&copy; {{ date('Y') }} {{ $panelName }} &middot; {{ $author }}.</div>
    </div>
</div>
@endsection
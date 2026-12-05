@extends('layouts.admin')

@section('title')
    Dashboard
@endsection

@section('content-header')
    <h1>Dashboard admin<small>Kondisi bisnis dan sistem.</small></h1>
@endsection

@section('content')
@php
    $rp = function ($v) { return 'Rp ' . number_format((int) $v, 0, ',', '.'); };
@endphp

<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px" class="atrium-stats">
    <div class="box" style="padding:16px">
        <div class="atrium-lbl">Pendapatan bulan ini</div>
        <b class="mono" style="display:block;font-size:24px;letter-spacing:-.02em;margin-top:6px">{{ $rp($revenueMonth) }}</b>
    </div>
    <div class="box" style="padding:16px">
        <div class="atrium-lbl">Invoice menunggu</div>
        <b class="mono" style="display:block;font-size:24px;letter-spacing:-.02em;margin-top:6px">{{ $pendingInvoices }}</b>
    </div>
    <div class="box" style="padding:16px">
        <div class="atrium-lbl">User aktif</div>
        <b class="mono" style="display:block;font-size:24px;letter-spacing:-.02em;margin-top:6px">{{ $activeUsers }}</b>
    </div>
    <div class="box" style="padding:16px">
        <div class="atrium-lbl">Server aktif</div>
        <b class="mono" style="display:block;font-size:24px;letter-spacing:-.02em;margin-top:6px">{{ $activeServers }}</b>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:12px;margin-top:12px" class="atrium-split">
    <div class="box" style="padding:16px">
        <div style="display:flex;justify-content:space-between;margin-bottom:12px">
            <div>
                <div class="atrium-lbl">Pendapatan</div>
                <b>7 hari terakhir</b>
            </div>
        </div>
        <div style="display:flex;align-items:flex-end;gap:8px;height:120px">
            @foreach($days as $day)
                <div style="flex:1;background:var(--accent,#f4f4f5);border-radius:4px 4px 0 0;opacity:.85;min-height:4px;height:{{ $day['percent'] }}%"></div>
            @endforeach
        </div>
        <div style="display:flex;gap:8px;margin-top:6px">
            @foreach($days as $day)
                <span style="flex:1;text-align:center;font-size:11px;color:var(--text-muted,#8b8b96)">{{ $day['label'] }}</span>
            @endforeach
        </div>
    </div>
    <div class="box" style="padding:16px">
        <div class="atrium-lbl" style="margin-bottom:12px">Kesehatan node</div>
        <div style="display:grid;gap:14px">
            @forelse($nodes as $node)
                <div>
                    <div style="display:flex;justify-content:space-between;margin-bottom:6px">
                        <b>{{ $node['name'] }}</b>
                        <span class="chip" style="font-size:11px;padding:2px 9px;border:1px solid var(--border,#26262c);border-radius:999px;color:var(--text-muted,#8b8b96)">{{ $node['servers'] }} server</span>
                    </div>
                    <div class="atrium-lbl">RAM alokasi {{ $node['memory_percent'] }}%</div>
                    <div style="height:4px;background:var(--border,#26262c);border-radius:4px;overflow:hidden;margin:4px 0 8px"><i style="display:block;height:100%;width:{{ $node['memory_percent'] }}%;background:var(--accent,#f4f4f5)"></i></div>
                    <div class="atrium-lbl">Disk alokasi {{ $node['disk_percent'] }}%</div>
                    <div style="height:4px;background:var(--border,#26262c);border-radius:4px;overflow:hidden;margin-top:4px"><i style="display:block;height:100%;width:{{ $node['disk_percent'] }}%;background:var(--accent,#f4f4f5)"></i></div>
                </div>
            @empty
                <span style="font-size:12px;color:var(--text-muted,#8b8b96)">Belum ada node.</span>
            @endforelse
        </div>
    </div>
</div>

<div class="box" style="margin-top:12px">
    <div style="padding:16px;display:flex;justify-content:space-between;align-items:center">
        <div>
            <div class="atrium-lbl">Antrian</div>
            <b>Invoice menunggu</b>
        </div>
        <a href="{{ route('admin.billing') }}" class="btn btn-default btn-sm">Lihat semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover" style="min-width:560px">
            <thead>
                <tr><th>Invoice</th><th>User</th><th>Nominal</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($queue as $invoice)
                    <tr>
                        <td class="mono">{{ $invoice->id }}</td>
                        <td>{{ optional($invoice->user)->username ?? '-' }}</td>
                        <td class="mono">{{ $rp($invoice->amount) }}</td>
                        <td><span class="chip" style="font-size:11px;padding:2px 9px;border:1px solid var(--border,#26262c);border-radius:999px;color:var(--warning,#fbbf24)">Menunggu</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="color:var(--text-muted,#8b8b96)">Tidak ada invoice menunggu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<p style="font-size:12px;color:var(--text-muted,#8b8b96);margin-top:12px">
    Pterodactyl Panel <code>{{ config('app.version') }}</code>
    @if($version->isLatestPanel()) · terbaru @else · <a href="https://github.com/Pterodactyl/Panel/releases/v{{ $version->getPanel() }}" target="_blank">ada pembaruan</a> @endif
</p>

<style>
@media(max-width:900px){
  .atrium-stats{grid-template-columns:repeat(2,1fr)!important}
  .atrium-split{grid-template-columns:1fr!important}
}
</style>
@endsection
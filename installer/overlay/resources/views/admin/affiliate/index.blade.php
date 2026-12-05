@extends('layouts.admin')
@section('title') Affiliate & Reseller @endsection
@section('content-header')
    <h1>Affiliate &amp; reseller<small>Komisi, referral, dan reseller harga grosir.</small></h1>
@endsection
@section('content')
@php
    $rp = function ($v) { return 'Rp ' . number_format((int) $v, 0, ',', '.'); };
    $chip = function ($s) {
        $map = ['approved' => ['Disetujui', 'var(--success,#4ade80)'], 'pending' => ['Menunggu', 'var(--warning,#fbbf24)'], 'paid' => ['Dibayar', 'var(--text,#f4f4f5)'], 'rejected' => ['Ditolak', 'var(--danger,#f87171)'], 'reversed' => ['Dibatalkan', 'var(--text-muted,#8b8b96)']];
        [$l, $c] = $map[$s] ?? [$s, 'var(--text-muted,#8b8b96)'];
        return '<span class="chip" style="font-size:11px;padding:2px 9px;border:1px solid var(--border,#26262c);border-radius:999px;color:' . $c . '">' . $l . '</span>';
    };
@endphp

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">Komisi</h3></div>
    <div class="table-responsive">
        <table class="table table-hover" style="min-width:560px">
            <thead><tr><th>Afiliator</th><th>Pembeli</th><th>Invoice</th><th>Nominal</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($commissions as $c)
                <tr>
                    <td>{{ optional($c->user)->username ?? '-' }}</td>
                    <td>{{ optional($c->referredUser)->username ?? '-' }}</td>
                    <td class="mono">{{ $c->invoice_id }}</td>
                    <td class="mono">{{ $rp($c->amount) }}</td>
                    <td>{!! $chip($c->status) !!}</td>
                    <td>
                        @if($c->status === 'pending')
                            <form action="{{ route('admin.affiliate.approve', $c) }}" method="POST" style="display:inline">@csrf <button class="btn btn-xs btn-primary">Setujui</button></form>
                            <form action="{{ route('admin.affiliate.reject', $c) }}" method="POST" style="display:inline">@csrf <button class="btn btn-xs btn-danger">Tolak</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="color:var(--text-muted,#8b8b96)">Belum ada komisi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="box" style="margin-top:12px">
    <div class="box-header with-border"><h3 class="box-title">Referral</h3></div>
    <div class="table-responsive">
        <table class="table table-hover" style="min-width:560px">
            <thead><tr><th>User</th><th>Kode</th><th>Persen</th></tr></thead>
            <tbody>
            @forelse($referrals as $r)
                <tr>
                    <td>{{ optional($r->user)->username ?? '-' }}</td>
                    <td class="mono">{{ $r->code }}</td>
                    <td class="mono">{{ $r->commission_percent }}%</td>
                </tr>
            @empty
                <tr><td colspan="3" style="color:var(--text-muted,#8b8b96)">Belum ada referral.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px" class="atrium-split">
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Reseller (harga grosir)</h3></div>
        <div class="box-body">
            <form action="{{ route('admin.affiliate.reseller') }}" method="POST" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">
                @csrf
                <div class="form-group" style="flex:1;min-width:120px">
                    <label>User ID</label>
                    <input type="number" name="user_id" class="form-control" required>
                </div>
                <div class="form-group" style="width:120px">
                    <label>Diskon %</label>
                    <input type="number" name="wholesale_percent" class="form-control" min="0" max="100" required>
                </div>
                <button class="btn btn-primary">Simpan</button>
            </form>
        </div>
    </div>
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Daftar reseller</h3></div>
        <div class="table-responsive">
            <table class="table table-hover" style="min-width:0">
                <thead><tr><th>User</th><th>Diskon</th></tr></thead>
                <tbody>
                @forelse($resellers as $r)
                    <tr><td>{{ optional($r->user)->username ?? '-' }}</td><td class="mono">{{ $r->wholesale_percent }}%</td></tr>
                @empty
                    <tr><td colspan="2" style="color:var(--text-muted,#8b8b96)">Belum ada reseller.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
@media(max-width:900px){.atrium-split{grid-template-columns:1fr!important}}
</style>
@endsection
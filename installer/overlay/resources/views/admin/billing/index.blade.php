@extends('layouts.admin')
@section('title') Billing @endsection
@section('content-header')
    <h1>Billing<small>Paket, invoice, dan saldo user.</small></h1>
@endsection
@section('content')
@php
    $rp = function ($v) { return 'Rp ' . number_format((int) $v, 0, ',', '.'); };
    $statusChip = function ($s) {
        $map = ['paid' => ['Lunas', 'var(--success,#4ade80)'], 'pending' => ['Menunggu', 'var(--warning,#fbbf24)'], 'expired' => ['Kedaluwarsa', 'var(--danger,#f87171)'], 'failed' => ['Gagal', 'var(--danger,#f87171)']];
        [$label, $color] = $map[$s] ?? [$s, 'var(--text-muted,#8b8b96)'];
        return '<span class="chip" style="font-size:11px;padding:2px 9px;border:1px solid var(--border,#26262c);border-radius:999px;color:' . $color . '">' . $label . '</span>';
    };
@endphp

<div class="atrium-tabs" style="display:flex;gap:2px;border-bottom:1px solid var(--border,#26262c);margin:8px 0 16px;overflow-x:auto">
    <button class="atrium-tab on" data-tab="tier" style="padding:9px 14px;background:none;border:0;border-bottom:2px solid var(--accent,#f4f4f5);color:var(--text,#f4f4f5);cursor:pointer;white-space:nowrap">Tier</button>
    <button class="atrium-tab" data-tab="paket" style="padding:9px 14px;background:none;border:0;border-bottom:2px solid transparent;color:var(--text-muted,#8b8b96);cursor:pointer;white-space:nowrap">Paket lama</button>
    <button class="atrium-tab" data-tab="invoice" style="padding:9px 14px;background:none;border:0;border-bottom:2px solid transparent;color:var(--text-muted,#8b8b96);cursor:pointer;white-space:nowrap">Invoice</button>
    <button class="atrium-tab" data-tab="saldo" style="padding:9px 14px;background:none;border:0;border-bottom:2px solid transparent;color:var(--text-muted,#8b8b96);cursor:pointer;white-space:nowrap">Saldo user</button>
</div>

<div class="atrium-panel" data-panel="tier">
    <div class="box" style="margin-bottom:12px">
        <div class="box-header with-border"><h3 class="box-title">Buat tier</h3></div>
        <div class="box-body">
            <form method="POST" action="{{ route('admin.billing.tier.store') }}">
                @csrf
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px">
                    <div class="form-group">
                        <label>Nama</label>
                        <input type="text" name="name" class="form-control" maxlength="191" required>
                    </div>
                    <div class="form-group">
                        <label>Harga dasar (Rp)</label>
                        <input type="number" name="base_price" class="form-control mono" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Per GB RAM (Rp)</label>
                        <input type="number" name="per_gb_price" class="form-control mono" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Urutan</label>
                        <input type="number" name="sort_order" class="form-control" min="0" value="0" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <input type="text" name="description" class="form-control" maxlength="500">
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="is_active" value="1"> Aktif</label>
                </div>
                <button class="btn btn-primary">Buat tier</button>
            </form>
        </div>
    </div>
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Daftar tier</h3></div>
        <div class="table-responsive">
            <table class="table table-hover" style="min-width:560px">
                <thead><tr><th>Nama</th><th>Harga dasar</th><th>Per GB</th><th>Plan</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($tiers as $t)
                    <tr>
                        <td><b>{{ $t->name }}</b><div style="font-size:12px;color:var(--text-muted,#8b8b96)">{{ $t->description }}</div></td>
                        <td class="mono">{{ $rp($t->base_price) }}</td>
                        <td class="mono">{{ $rp($t->per_gb_price) }}</td>
                        <td class="mono">{{ $t->active_plans_count }}/{{ $t->plans_count }}</td>
                        <td>{!! $t->is_active ? $statusChip('paid') : $statusChip('pending') !!}</td>
                        <td><a href="{{ route('admin.billing.tier', $t) }}" class="btn btn-xs btn-default">Kelola</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:var(--text-muted,#8b8b96)">Belum ada tier. Instalasi baru otomatis membuat Basic/Pro/Business.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="atrium-panel" data-panel="paket" style="display:none">
    <div class="box">
        <div class="box-header with-border">
            <h3 class="box-title">Paket</h3>
            <div class="box-tools">
                <a href="{{ route('admin.billing.create') }}" class="btn btn-sm btn-primary">Paket baru</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover" style="min-width:560px">
                <thead><tr><th>Nama</th><th>Harga / bulan</th><th>Spesifikasi</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($packages as $p)
                    <tr>
                        <td><b>{{ $p->name }}</b></td>
                        <td class="mono">{{ $rp($p->price) }}</td>
                        <td style="color:var(--text-muted,#8b8b96)">{{ $p->cpu }} vCPU · {{ $p->memory }} MB · {{ $p->disk }} MB</td>
                        <td>{!! $p->is_active ? $statusChip('paid') : $statusChip('pending') !!}</td>
                        <td>
                            <a href="{{ route('admin.billing.edit', $p) }}" class="btn btn-xs btn-default">Edit</a>
                            <form action="{{ route('admin.billing.destroy', $p) }}" method="POST" style="display:inline;">
                                @csrf @method('DELETE')
                                <button class="btn btn-xs btn-danger" onclick="return confirm('Hapus paket ini?')">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color:var(--text-muted,#8b8b96)">Belum ada paket.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="atrium-panel" data-panel="invoice" style="display:none">
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Invoice</h3></div>
        <div style="padding:12px 16px;display:flex;gap:8px;flex-wrap:wrap" id="invFilters">
            <span class="chip inv-filter on" data-filter="all" style="cursor:pointer;color:var(--text,#f4f4f5)">Semua</span>
            <span class="chip inv-filter" data-filter="pending" style="cursor:pointer">Menunggu</span>
            <span class="chip inv-filter" data-filter="paid" style="cursor:pointer">Lunas</span>
            <span class="chip inv-filter" data-filter="expired" style="cursor:pointer">Kedaluwarsa</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover" style="min-width:560px">
                <thead><tr><th>Invoice</th><th>User</th><th>Nominal</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($invoices as $inv)
                    <tr data-status="{{ $inv->status }}">
                        <td class="mono">{{ $inv->id }}</td>
                        <td>{{ optional($inv->user)->username ?? '-' }}</td>
                        <td class="mono">{{ $rp($inv->amount) }}</td>
                        <td>{!! $statusChip($inv->status) !!}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="color:var(--text-muted,#8b8b96)">Belum ada invoice.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="atrium-panel" data-panel="saldo" style="display:none">
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:12px" class="atrium-split">
        <div class="box">
            <div class="box-header with-border"><h3 class="box-title">Cari user</h3></div>
            <div class="box-body">
                <form method="GET" action="{{ route('admin.billing') }}" style="display:flex;gap:8px;margin-bottom:12px">
                    <input type="text" name="q" value="{{ $q }}" placeholder="Username atau email" class="form-control" style="flex:1">
                    <button class="btn btn-primary">Cari</button>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover" style="min-width:0">
                        <tbody>
                        @forelse($users as $u)
                            <tr>
                                <td>{{ $u->username }}</td>
                                <td class="mono">{{ $rp(optional($balances->get($u->id))->balance ?? 0) }}</td>
                                <td><button type="button" class="btn btn-xs btn-default pick-user" data-id="{{ $u->id }}" data-name="{{ $u->username }}">Pilih</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="color:var(--text-muted,#8b8b96)">{{ $q === '' ? 'Ketik untuk mencari user.' : 'User tidak ditemukan.' }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="box">
            <div class="box-header with-border"><h3 class="box-title">Penyesuaian saldo</h3></div>
            <div class="box-body">
                <form method="POST" action="{{ route('admin.billing.balance') }}">
                    @csrf
                    <input type="hidden" name="user_id" id="adjustUserId" value="">
                    <div class="form-group">
                        <label>User terpilih</label>
                        <input type="text" id="adjustUserName" class="form-control" placeholder="Pilih user di kiri" readonly>
                    </div>
                    <div class="form-group">
                        <label>Nominal (+/-)</label>
                        <input type="number" name="amount" class="form-control" placeholder="mis. 25000 atau -25000" required>
                    </div>
                    <div class="form-group">
                        <label>Alasan (wajib)</label>
                        <input type="text" name="reason" class="form-control" placeholder="Alasan penyesuaian" maxlength="255" required>
                    </div>
                    <button class="btn btn-primary" style="width:100%">Terapkan</button>
                    <p style="font-size:12px;color:var(--text-muted,#8b8b96);margin:10px 0 0">Setiap penyesuaian tercatat di log audit.</p>
                </form>
            </div>
        </div>
    </div>
    <div class="box" style="margin-top:12px">
        <div class="box-header with-border"><h3 class="box-title">Riwayat penyesuaian</h3></div>
        <div class="table-responsive">
            <table class="table table-hover" style="min-width:560px">
                <thead><tr><th>Waktu</th><th>User</th><th>Admin</th><th>Nominal</th><th>Saldo</th><th>Alasan</th></tr></thead>
                <tbody>
                @forelse($adjustments as $adj)
                    <tr>
                        <td class="mono">{{ optional($adj->created_at)->format('Y-m-d H:i') }}</td>
                        <td>{{ optional($adj->user)->username ?? '-' }}</td>
                        <td>{{ optional($adj->admin)->username ?? '-' }}</td>
                        <td class="mono">{{ $rp($adj->amount) }}</td>
                        <td class="mono">{{ $adj->balance_before }} → {{ $adj->balance_after }}</td>
                        <td>{{ $adj->reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:var(--text-muted,#8b8b96)">Belum ada penyesuaian.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    var tabs = document.querySelectorAll('.atrium-tab');
    var panels = document.querySelectorAll('.atrium-panel');
    function show(name) {
        tabs.forEach(function (t) {
            var on = t.dataset.tab === name;
            t.classList.toggle('on', on);
            t.style.borderBottomColor = on ? 'var(--accent,#f4f4f5)' : 'transparent';
            t.style.color = on ? 'var(--text,#f4f4f5)' : 'var(--text-muted,#8b8b96)';
        });
        panels.forEach(function (p) { p.style.display = p.dataset.panel === name ? '' : 'none'; });
    }
    tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.tab); }); });

    var filters = document.querySelectorAll('.inv-filter');
    filters.forEach(function (f) {
        f.addEventListener('click', function () {
            filters.forEach(function (x) { x.classList.remove('on'); x.style.color = ''; });
            f.classList.add('on');
            f.style.color = 'var(--text,#f4f4f5)';
            var v = f.dataset.filter;
            document.querySelectorAll('[data-status]').forEach(function (row) {
                row.style.display = (v === 'all' || row.dataset.status === v) ? '' : 'none';
            });
        });
    });

    document.querySelectorAll('.pick-user').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('adjustUserId').value = b.dataset.id;
            document.getElementById('adjustUserName').value = b.dataset.name;
        });
    });

    if (location.hash === '#saldo') show('saldo');
    if (location.hash === '#invoice') show('invoice');
})();
</script>
<style>
@media(max-width:900px){.atrium-split{grid-template-columns:1fr!important}}
</style>
@endsection
@extends('layouts.admin')
@section('title') Kelola Tier @endsection
@section('content-header')
    <h1>{{ $tier->name }}<small>Kelola plan dan harga tier.</small></h1>
@endsection
@section('content')
@php
    $rp = function ($v) { return 'Rp ' . number_format((int) $v, 0, ',', '.'); };
    $price = function ($ram) use ($tier, $rp) { return $rp($tier->base_price + $tier->per_gb_price * $ram); };
@endphp

<div style="margin-bottom:12px">
    <a href="{{ route('admin.billing') }}" class="btn btn-sm btn-default">&larr; Semua tier</a>
</div>

<div class="box" style="margin-bottom:12px">
    <div class="box-header with-border"><h3 class="box-title">Pengaturan tier</h3></div>
    <div class="box-body">
        <form method="POST" action="{{ route('admin.billing.tier.update', $tier) }}">
            @csrf @method('PATCH')
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px">
                <div class="form-group">
                    <label>Nama</label>
                    <input type="text" name="name" class="form-control" value="{{ $tier->name }}" maxlength="191" required>
                </div>
                <div class="form-group">
                    <label>Harga dasar (Rp)</label>
                    <input type="number" name="base_price" class="form-control mono" value="{{ $tier->base_price }}" min="0" required>
                </div>
                <div class="form-group">
                    <label>Per GB RAM (Rp)</label>
                    <input type="number" name="per_gb_price" class="form-control mono" value="{{ $tier->per_gb_price }}" min="0" required>
                </div>
                <div class="form-group">
                    <label>Urutan</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ $tier->sort_order }}" min="0" required>
                </div>
                <div class="form-group">
                    <label>Batas beli / user</label>
                    <input type="number" name="purchase_limit_per_user" class="form-control" value="{{ $tier->purchase_limit_per_user }}" min="0" placeholder="kosong = tanpa batas">
                </div>
            </div>
            <div class="form-group">
                <label>Deskripsi</label>
                <input type="text" name="description" class="form-control" value="{{ $tier->description }}" maxlength="500">
            </div>
            <div class="form-group">
                <label>Egg diizinkan (kosong = semua)</label>
                <select name="allowed_egg_ids[]" class="form-control" multiple size="5">
                    @foreach($eggs as $egg)
                        <option value="{{ $egg->id }}" @if(in_array($egg->id, (array) $tier->allowed_egg_ids)) selected @endif>{{ $egg->name }}</option>
                    @endforeach
                </select>
                <small style="color:var(--text-muted,#8b8b96)">Tahan Ctrl/Cmd untuk memilih beberapa.</small>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="is_active" value="1" @if($tier->is_active) checked @endif> Aktif</label>
            </div>
            <button class="btn btn-primary">Simpan tier</button>
        </form>
    </div>
</div>

<div class="box" style="margin-bottom:12px">
    <div class="box-header with-border"><h3 class="box-title">Plan di tier ini</h3></div>
    <div class="table-responsive">
        <table class="table table-hover" style="min-width:720px">
            <thead><tr><th>RAM</th><th>CPU</th><th>Disk</th><th>DB</th><th>Backup</th><th>Harga / bln</th><th>Aktif</th><th></th></tr></thead>
            <tbody>
            @forelse($tier->plans as $plan)
                <tr>
                    <td class="mono">{{ $plan->ram_gb }} GB</td>
                    <td class="mono">{{ $plan->cpu }}%</td>
                    <td class="mono">{{ $plan->disk_gb }} GB</td>
                    <td>{{ $plan->databases }}</td>
                    <td>{{ $plan->backups }}</td>
                    <td class="mono">{{ $price($plan->ram_gb) }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.billing.plan.toggle', $plan) }}" style="display:inline">
                            @csrf
                            <button class="btn btn-xs {{ $plan->is_active ? 'btn-default' : 'btn-default' }}">{{ $plan->is_active ? 'Aktif' : 'Nonaktif' }}</button>
                        </form>
                    </td>
                    <td>
                        <details>
                            <summary class="btn btn-xs btn-default" style="cursor:pointer">Edit</summary>
                            <form method="POST" action="{{ route('admin.billing.plan.update', $plan) }}" style="margin-top:8px;min-width:220px">
                                @csrf @method('PATCH')
                                <div class="form-group"><label>RAM (GB)</label><input type="number" name="ram_gb" class="form-control" value="{{ $plan->ram_gb }}" min="1" max="256" required></div>
                                <div class="form-group"><label>CPU (%)</label><input type="number" name="cpu" class="form-control" value="{{ $plan->cpu }}" min="1" required></div>
                                <div class="form-group"><label>Disk (GB)</label><input type="number" name="disk_gb" class="form-control" value="{{ $plan->disk_gb }}" min="1" required></div>
                                <div class="form-group"><label>Database</label><input type="number" name="databases" class="form-control" value="{{ $plan->databases }}" min="0"></div>
                                <div class="form-group"><label>Backup</label><input type="number" name="backups" class="form-control" value="{{ $plan->backups }}" min="0"></div>
                                <button class="btn btn-xs btn-primary">Simpan</button>
                            </form>
                        </details>
                        <form method="POST" action="{{ route('admin.billing.plan.destroy', $plan) }}" style="display:inline" onsubmit="return confirm('Hapus plan ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-xs btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="color:var(--text-muted,#8b8b96)">Belum ada plan. Tambahkan plan di bawah.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="box" style="margin-bottom:12px">
    <div class="box-header with-border"><h3 class="box-title">Tambah plan</h3></div>
    <div class="box-body">
        <form method="POST" action="{{ route('admin.billing.plan.store', $tier) }}">
            @csrf
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px">
                <div class="form-group"><label>RAM (GB)</label><input type="number" name="ram_gb" class="form-control" min="1" max="256" required></div>
                <div class="form-group"><label>CPU (%)</label><input type="number" name="cpu" class="form-control" min="1" value="100" required></div>
                <div class="form-group"><label>Disk (GB)</label><input type="number" name="disk_gb" class="form-control" min="1" value="10" required></div>
                <div class="form-group"><label>Database</label><input type="number" name="databases" class="form-control" min="0" value="1"></div>
                <div class="form-group"><label>Backup</label><input type="number" name="backups" class="form-control" min="0" value="1"></div>
                <div class="form-group"><label>Swap (MB)</label><input type="number" name="swap" class="form-control" min="0" value="0"></div>
                <div class="form-group"><label>IO</label><input type="number" name="io" class="form-control" min="0" value="500"></div>
                <div class="form-group"><label>Alokasi</label><input type="number" name="allocations" class="form-control" min="0" value="1"></div>
            </div>
            <p style="font-size:12px;color:var(--text-muted,#8b8b96)">Harga dihitung otomatis: harga dasar + (RAM × harga per GB). Egg dipilih user saat checkout.</p>
            <button class="btn btn-primary">Tambah plan</button>
        </form>
    </div>
</div>

@if($audits->isNotEmpty())
<div class="box">
    <div class="box-header with-border"><h3 class="box-title">Log audit terbaru</h3></div>
    <div class="table-responsive">
        <table class="table table-hover" style="min-width:560px">
            <thead><tr><th>Waktu</th><th>Aksi</th><th>Admin</th></tr></thead>
            <tbody>
            @foreach($audits as $a)
                <tr>
                    <td class="mono">{{ optional($a->created_at)->format('Y-m-d H:i') }}</td>
                    <td class="mono">{{ $a->action }}</td>
                    <td>{{ optional($a->admin)->username ?? '-' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
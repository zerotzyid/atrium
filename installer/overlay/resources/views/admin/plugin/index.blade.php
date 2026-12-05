@extends('layouts.admin')
@section('title') Plugin @endsection
@section('content-header')
    <h1>Plugin manager<small>Kelola plugin berformat <span class="mono">.zx</span>.</small></h1>
@endsection
@section('content')
<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title">Unggah plugin</h3>
    </div>
    <div class="box-body">
        <form action="{{ route('admin.plugin.upload') }}" method="POST" enctype="multipart/form-data" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            @csrf
            <input type="file" name="plugin" accept=".zx" class="form-control" style="flex:1;min-width:200px" required>
            <button class="btn btn-primary">Unggah .zx</button>
        </form>
        <p style="font-size:12px;color:var(--text-muted,#8b8b96);margin:10px 0 0">
            Berkas diperiksa (checksum, manifest, kompatibilitas, keamanan arsip) sebelum dipasang. Plugin berjalan sebagai kode PHP penuh.
        </p>
    </div>
</div>

<div class="box" style="margin-top:12px">
    <div class="box-header with-border"><h3 class="box-title">Plugin terpasang</h3></div>
    <div class="table-responsive">
        <table class="table table-hover" style="min-width:560px">
            <thead><tr><th>Plugin</th><th>Versi</th><th>Status</th><th>Aktif</th><th></th></tr></thead>
            <tbody>
            @forelse($plugins as $p)
                <tr>
                    <td><b>{{ $p->name }}</b><br><span class="mono" style="font-size:12px;color:var(--text-muted,#8b8b96)">{{ $p->slug }}</span></td>
                    <td class="mono">{{ $p->version }}</td>
                    <td>{!! $p->is_active
                        ? '<span class="chip" style="font-size:11px;padding:2px 9px;border:1px solid var(--border,#26262c);border-radius:999px;color:var(--success,#4ade80)">Aktif</span>'
                        : '<span class="chip" style="font-size:11px;padding:2px 9px;border:1px solid var(--border,#26262c);border-radius:999px;color:var(--warning,#fbbf24)">Nonaktif</span>' !!}</td>
                    <td>
                        <form action="{{ route('admin.plugin.toggle', $p) }}" method="POST" style="display:inline">
                            @csrf
                            <button class="btn btn-xs {{ $p->is_active ? 'btn-default' : 'btn-primary' }}">{{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                    </td>
                    <td>
                        <form action="{{ route('admin.plugin.destroy', $p) }}" method="POST" style="display:inline">
                            @csrf @method('DELETE')
                            <label style="font-size:12px;color:var(--text-muted,#8b8b96);margin-right:6px"><input type="checkbox" name="with_data" value="1"> hapus data</label>
                            <button class="btn btn-xs btn-danger" onclick="return confirm('Hapus plugin ini?')">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:var(--text-muted,#8b8b96)">Belum ada plugin terpasang.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
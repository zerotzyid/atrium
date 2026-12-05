@extends('layouts.admin')
@section('title')
    SEO
@endsection

@section('content-header')
    <h1>SEO<small>Optimasi mesin pencari, meta tag, sitemap, dan analytics.</small></h1>
@endsection

@section('content')
@php
    $truthy = fn($v) => in_array(strtolower((string) $v), ['1', 'true', 'on', 'yes'], true);
@endphp

<div style="display:grid;grid-template-columns:2fr 1fr;gap:12px" class="atrium-split">
    <div style="display:grid;gap:12px">
        <div class="box">
            <div class="box-header with-border"><h3 class="box-title">Meta &amp; Identitas</h3></div>
            <div class="box-body">
                <form action="{{ route('admin.seo.update') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label>Judul situs (title)</label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $seo['title']) }}" maxlength="191" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi (meta description)</label>
                        <textarea name="description" class="form-control" rows="3" maxlength="500">{{ old('description', $seo['description']) }}</textarea>
                    </div>
                    <div class="form-group">
                        <label>Keywords (opsional)</label>
                        <input type="text" name="keywords" class="form-control" value="{{ old('keywords', $seo['keywords']) }}" maxlength="500">
                    </div>
                    <div class="form-group">
                        <label>Gambar OG / Twitter (URL absolut, opsional)</label>
                        <input type="text" name="og_image" class="form-control" value="{{ old('og_image', $seo['og_image']) }}" maxlength="500">
                    </div>
                    <div class="form-group">
                        <label>Logo (URL, opsional)</label>
                        <input type="text" name="logo" class="form-control" value="{{ old('logo', $seo['logo']) }}" maxlength="500">
                    </div>
                    <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div class="form-group">
                            <label>Twitter / X handle</label>
                            <input type="text" name="twitter" class="form-control" value="{{ old('twitter', $seo['twitter']) }}" placeholder="@username" maxlength="191">
                        </div>
                        <div class="form-group">
                            <label>Theme color</label>
                            <input type="text" name="theme_color" class="form-control" value="{{ old('theme_color', $seo['theme_color']) }}" placeholder="#09090b" maxlength="32">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="checkbox" style="display:flex;align-items:center;gap:8px;font-weight:400">
                            <input type="checkbox" name="index" value="1" @if($truthy(old('index', $seo['index']))) checked @endif>
                            Izinkan halaman publik di-index mesin pencari
                        </label>
                    </div>
                    <div class="form-group">
                        <label class="checkbox" style="display:flex;align-items:center;gap:8px;font-weight:400">
                            <input type="checkbox" name="sitemap" value="1" @if($truthy(old('sitemap', $seo['sitemap']))) checked @endif>
                            Aktifkan sitemap.xml
                        </label>
                    </div>

                    <div class="box-header with-border" style="margin-top:16px"><h3 class="box-title">Analytics &amp; Verifikasi</h3></div>
                    <div class="form-group">
                        <label>Google Analytics 4 (G-XXXXXXX)</label>
                        <input type="text" name="ga4" class="form-control" value="{{ old('ga4', $seo['ga4']) }}" maxlength="64">
                    </div>
                    <div class="form-group">
                        <label>Google Tag Manager (GTM-XXXXX)</label>
                        <input type="text" name="gtm" class="form-control" value="{{ old('gtm', $seo['gtm']) }}" maxlength="64">
                    </div>
                    <div class="form-group">
                        <label>Google Search Console verification</label>
                        <input type="text" name="google_verification" class="form-control" value="{{ old('google_verification', $seo['google_verification']) }}" maxlength="191">
                    </div>
                    <div class="form-group">
                        <label>Bing Webmaster verification</label>
                        <input type="text" name="bing_verification" class="form-control" value="{{ old('bing_verification', $seo['bing_verification']) }}" maxlength="191">
                    </div>

                    <div style="display:flex;gap:8px;margin-top:12px">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div style="display:grid;gap:12px;align-self:start">
        <div class="box">
            <div class="box-header with-border"><h3 class="box-title">URL Penting</h3></div>
            <div class="box-body">
                <p style="margin:0 0 6px"><a href="{{ $sitemapUrl }}" target="_blank" rel="noopener">sitemap.xml</a></p>
                <p style="margin:0 0 6px"><a href="{{ $robotsUrl }}" target="_blank" rel="noopener">robots.txt</a></p>
                <p style="font-size:12px;color:var(--text-muted,#8b8b96);margin:10px 0 0">Daftarkan <code>sitemap.xml</code> di Google Search Console &amp; Bing Webmaster agar cepat ter-index.</p>
            </div>
        </div>
        <div class="box">
            <div class="box-header with-border"><h3 class="box-title">Status</h3></div>
            <div class="box-body">
                <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                    <span style="color:var(--text-muted,#8b8b96)">Index publik</span>
                    <span class="mono">{{ $truthy($seo['index']) ? 'ON' : 'OFF' }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                    <span style="color:var(--text-muted,#8b8b96)">Sitemap</span>
                    <span class="mono">{{ $truthy($seo['sitemap']) ? 'ON' : 'OFF' }}</span>
                </div>
                <div style="display:flex;justify-content:space-between">
                    <span style="color:var(--text-muted,#8b8b96)">Panel</span>
                    <span class="mono">noindex</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
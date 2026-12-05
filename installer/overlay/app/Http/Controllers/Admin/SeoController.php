<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\ThemeSetting;
use Pterodactyl\Services\Seo\SeoService;

class SeoController extends Controller
{
    public function __construct(private SeoService $seo)
    {
    }

    public function index(): View
    {
        return view('admin.seo.index', [
            'seo' => [
                'title' => (string) $this->seo->get('title', ''),
                'description' => (string) $this->seo->get('description', ''),
                'keywords' => (string) $this->seo->get('keywords', ''),
                'og_image' => (string) $this->seo->get('og_image', ''),
                'logo' => (string) $this->seo->get('logo', ''),
                'twitter' => (string) $this->seo->get('twitter', ''),
                'theme_color' => (string) $this->seo->get('theme_color', '#09090b'),
                'index' => $this->seo->get('index', true),
                'sitemap' => $this->seo->get('sitemap', true),
                'ga4' => (string) $this->seo->get('ga4', ''),
                'gtm' => (string) $this->seo->get('gtm', ''),
                'google_verification' => (string) $this->seo->get('google_verification', ''),
                'bing_verification' => (string) $this->seo->get('bing_verification', ''),
            ],
            'sitemapUrl' => url('/sitemap.xml'),
            'robotsUrl' => url('/robots.txt'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:191',
            'description' => 'nullable|string|max:500',
            'keywords' => 'nullable|string|max:500',
            'og_image' => 'nullable|string|max:500',
            'logo' => 'nullable|string|max:500',
            'twitter' => 'nullable|string|max:191',
            'theme_color' => 'nullable|string|max:32',
            'ga4' => 'nullable|string|max:64',
            'gtm' => 'nullable|string|max:64',
            'google_verification' => 'nullable|string|max:191',
            'bing_verification' => 'nullable|string|max:191',
        ]);

        $map = [
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'keywords' => $data['keywords'] ?? '',
            'og_image' => $data['og_image'] ?? '',
            'logo' => $data['logo'] ?? '',
            'twitter' => $data['twitter'] ?? '',
            'theme_color' => $data['theme_color'] ?? '#09090b',
            'ga4' => $data['ga4'] ?? '',
            'gtm' => $data['gtm'] ?? '',
            'google_verification' => $data['google_verification'] ?? '',
            'bing_verification' => $data['bing_verification'] ?? '',
            'index' => $request->boolean('index') ? '1' : '0',
            'sitemap' => $request->boolean('sitemap') ? '1' : '0',
        ];

        foreach ($map as $key => $value) {
            ThemeSetting::updateOrCreate(
                ['key' => 'seo:' . $key],
                ['value' => (string) $value, 'type' => 'string']
            );
        }

        return redirect()->route('admin.seo')->with('success', 'Pengaturan SEO disimpan.');
    }
}
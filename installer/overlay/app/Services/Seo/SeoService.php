<?php

namespace Pterodactyl\Services\Seo;

use Pterodactyl\Models\ThemeSetting;

class SeoService
{
    /**
     * Read a single SEO setting from the database, falling back to config.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        try {
            $value = ThemeSetting::where('key', 'seo:' . $key)->value('value');
            if ($value !== null && $value !== '') {
                return $value;
            }
        } catch (\Throwable $e) {
            // DB not ready — fall through to config.
        }

        return $default ?? config('seo.' . $key);
    }

    public function title(): string
    {
        $title = (string) $this->get('title', config('app.name'));

        return $title !== '' ? $title : (string) config('app.name', 'Pterodactyl');
    }

    public function description(): string
    {
        $description = (string) $this->get('description', config('seo.description', ''));

        return $description !== '' ? $description : (string) config('seo.description', '');
    }

    public function keywords(): string
    {
        return (string) $this->get('keywords', '');
    }

    public function ogImage(): ?string
    {
        $image = (string) $this->get('og_image', '');

        return $image !== '' ? $image : null;
    }

    public function logo(): ?string
    {
        $logo = (string) $this->get('logo', '');

        return $logo !== '' ? $logo : null;
    }

    public function twitter(): ?string
    {
        $twitter = (string) $this->get('twitter', '');

        return $twitter !== '' ? $twitter : null;
    }

    public function themeColor(): string
    {
        $color = (string) $this->get('theme_color', '#09090b');

        return $color !== '' ? $color : '#09090b';
    }

    public function ga4(): ?string
    {
        $id = (string) $this->get('ga4', '');

        return $id !== '' ? $id : null;
    }

    public function gtm(): ?string
    {
        $id = (string) $this->get('gtm', '');

        return $id !== '' ? $id : null;
    }

    public function googleVerification(): ?string
    {
        $v = (string) $this->get('google_verification', '');

        return $v !== '' ? $v : null;
    }

    public function bingVerification(): ?string
    {
        $v = (string) $this->get('bing_verification', '');

        return $v !== '' ? $v : null;
    }

    /**
     * Public indexable pages (used by sitemap.xml).
     */
    public function publicPages(): array
    {
        return ['/', '/about', '/tos', '/privacy'];
    }

    /**
     * True when the current request targets a private panel area.
     */
    public function isPanelArea(): bool
    {
        $path = trim((string) request()->getPathInfo(), '/');

        if ($path === '') {
            return false;
        }

        foreach (['admin', 'server', 'account', 'auth', 'api', 'daemon'] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }

    public function robots(): string
    {
        if ($this->isPanelArea()) {
            return 'noindex, nofollow';
        }

        $index = $this->get('index', true);
        $index = !in_array(strtolower((string) $index), ['0', 'false', 'no', 'off'], true);

        return $index ? 'index, follow' : 'noindex, follow';
    }

    public function canonical(): string
    {
        $path = trim((string) request()->getPathInfo(), '/');

        return url('/' . $path);
    }

    /**
     * JSON-LD structured data (Organization + WebSite).
     */
    public function jsonLd(): string
    {
        $site = url('/');
        $name = $this->title();

        $graph = [
            [
                '@type' => 'Organization',
                '@id' => $site . '#organization',
                'name' => $name,
                'url' => $site,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $site . '#website',
                'name' => $name,
                'url' => $site,
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => $site . '?s={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];

        return json_encode([
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Render the <head> meta block (title, description, canonical, OG, Twitter,
     * robots, verification, JSON-LD, analytics).
     */
    public function renderHead(): string
    {
        $title = e($this->title());
        $description = e($this->description());
        $canonical = e($this->canonical());
        $robots = e($this->robots());
        $themeColor = e($this->themeColor());

        $html = "<title>{$title}</title>";
        $html .= "<meta name=\"description\" content=\"{$description}\">";
        $html .= "<meta name=\"robots\" content=\"{$robots}\">";
        $html .= "<link rel=\"canonical\" href=\"{$canonical}\">";
        $html .= "<meta name=\"theme-color\" content=\"{$themeColor}\">";

        if ($this->keywords() !== '') {
            $html .= "<meta name=\"keywords\" content=\"" . e($this->keywords()) . "\">";
        }

        if ($og = $this->ogImage()) {
            $html .= "<meta property=\"og:image\" content=\"" . e($og) . "\">";
        }

        $html .= "<meta property=\"og:type\" content=\"website\">";
        $html .= "<meta property=\"og:title\" content=\"{$title}\">";
        $html .= "<meta property=\"og:description\" content=\"{$description}\">";
        $html .= "<meta property=\"og:url\" content=\"{$canonical}\">";
        $html .= "<meta property=\"og:site_name\" content=\"{$title}\">";
        $html .= "<meta property=\"og:locale\" content=\"id_ID\">";

        if ($twitter = $this->twitter()) {
            $html .= "<meta name=\"twitter:card\" content=\"summary_large_image\">";
            $html .= "<meta name=\"twitter:site\" content=\"" . e($twitter) . "\">";
            $html .= "<meta name=\"twitter:title\" content=\"{$title}\">";
            $html .= "<meta name=\"twitter:description\" content=\"{$description}\">";
            if ($og = $this->ogImage()) {
                $html .= "<meta name=\"twitter:image\" content=\"" . e($og) . "\">";
            }
        }

        if ($v = $this->googleVerification()) {
            $html .= "<meta name=\"google-site-verification\" content=\"" . e($v) . "\">";
        }
        if ($v = $this->bingVerification()) {
            $html .= "<meta name=\"msvalidate.01\" content=\"" . e($v) . "\">";
        }

        $html .= "<script type=\"application/ld+json\">{$this->jsonLd()}</script>";

        if ($gtm = $this->gtm()) {
            $html .= "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . e($gtm) . "');</script>";
        } elseif ($ga4 = $this->ga4()) {
            $html .= "<script async src=\"https://www.googletagmanager.com/gtag/js?id=" . e($ga4) . "\"></script>";
            $html .= "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . e($ga4) . "');</script>";
        }

        return $html;
    }
}
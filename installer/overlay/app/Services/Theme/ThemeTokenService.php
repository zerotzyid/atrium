<?php

namespace Pterodactyl\Services\Theme;

use Pterodactyl\Models\ThemeSetting;

class ThemeTokenService
{
    public const OVERRIDE_PREFIX = 'token:';

    /**
     * Return merged token map for a given mode.
     *
     * @return array<string,string>
     */
    public function tokens(string $mode = 'dark'): array
    {
        $mode = in_array($mode, ['dark', 'light'], true) ? $mode : 'dark';
        $base = (array) config("theme.tokens.{$mode}", []);

        $overrides = [];
        try {
            foreach (ThemeSetting::where('key', 'like', self::OVERRIDE_PREFIX . '%')->get() as $setting) {
                $key = substr($setting->key, strlen(self::OVERRIDE_PREFIX));
                // keys stored as "dark:--bg" or just "--bg" (applies to both)
                if (str_contains($key, ':')) {
                    [$m, $var] = explode(':', $key, 2);
                    if ($m === $mode) {
                        $overrides[$var] = $setting->value;
                    }
                } else {
                    $overrides[$key] = $setting->value;
                }
            }
        } catch (\Throwable $e) {
            // DB may not be ready; fall back to defaults.
        }

        return array_merge($base, $overrides);
    }

    /**
     * Render tokens as a CSS :root / [data-theme] block.
     */
    public function toCss(string $mode = 'dark'): string
    {
        $selector = $mode === 'dark' ? ':root, [data-theme="dark"]' : '[data-theme="light"]';
        $lines = [];
        foreach ($this->tokens($mode) as $var => $value) {
            $lines[] = "    {$var}: {$value};";
        }

        return "{$selector} {\n" . implode("\n", $lines) . "\n}\n";
    }

    /**
     * Render tokens for both modes so a single stylesheet supports toggling.
     */
    public function toCssAll(): string
    {
        return $this->toCss('dark') . "\n" . $this->toCss('light') . "\n" . "body {\n    background-color: var(--bg);\n    color: var(--text);\n    font-family: var(--font-sans);\n}\n";
    }

    /**
     * Persist an override for a token.
     */
    public function setToken(string $mode, string $variable, string $value): void
    {
        ThemeSetting::updateOrCreate(
            ['key' => self::OVERRIDE_PREFIX . "{$mode}:{$variable}"],
            ['value' => $value, 'type' => 'token']
        );
    }

    /**
     * Branding helpers (stored in theme_settings).
     */
    public function brandName(): string
    {
        return $this->setting('brand:name', config('app.name', 'Pterodactyl'));
    }

    public function brandLogo(): ?string
    {
        return $this->setting('brand:logo');
    }

    public function brandFavicon(): ?string
    {
        return $this->setting('brand:favicon');
    }

    public function brandBackground(): ?string
    {
        return $this->setting('brand:background');
    }

    public function defaultMode(): string
    {
        $mode = $this->setting('theme:default_mode', config('theme.default_mode', 'dark'));
        return in_array($mode, ['dark', 'light'], true) ? $mode : 'dark';
    }

    public function setBranding(string $name, ?string $logo, ?string $favicon, ?string $background, string $defaultMode): void
    {
        ThemeSetting::updateOrCreate(['key' => 'brand:name'], ['value' => $name, 'type' => 'string']);
        ThemeSetting::updateOrCreate(['key' => 'brand:logo'], ['value' => $logo, 'type' => 'string']);
        ThemeSetting::updateOrCreate(['key' => 'brand:favicon'], ['value' => $favicon, 'type' => 'string']);
        ThemeSetting::updateOrCreate(['key' => 'brand:background'], ['value' => $background, 'type' => 'string']);
        ThemeSetting::updateOrCreate(['key' => 'theme:default_mode'], ['value' => $defaultMode, 'type' => 'string']);
    }

    /**
     * Generic setting access (for Pixpayz etc.).
     */
    public function getSetting(string $key, $default = null)
    {
        return $this->setting($key, $default === null ? null : (string) $default);
    }

    public function setSetting(string $key, ?string $value, string $type = 'string'): void
    {
        ThemeSetting::updateOrCreate(['key' => $key], ['value' => $value, 'type' => $type]);
    }

    public function pixpayzApiKey(): ?string
    {
        $v = $this->setting('pixpayz:api_key');
        return $v ?: config('pixpayz.api_key');
    }

    public function pixpayzBaseUrl(): string
    {
        $v = $this->setting('pixpayz:base_url');
        return $v ?: config('pixpayz.base_url', 'https://pixpayz.com');
    }

    protected function setting(string $key, ?string $default = null): ?string
    {
        try {
            $row = ThemeSetting::where('key', $key)->first();
            if ($row && $row->value !== null && $row->value !== '') {
                return $row->value;
            }
        } catch (\Throwable $e) {
            // ignore
        }

        return $default;
    }
}
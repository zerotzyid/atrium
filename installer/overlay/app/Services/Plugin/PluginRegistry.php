<?php

namespace Pterodactyl\Services\Plugin;

/**
 * Registry yang diisi plugin saat boot. Plugin (kode PHP penuh) dapat:
 *  - menambah item sidebar admin:  ->sidebar($label, $url, $icon)
 *  - menyuntik komponen/HTML ke hook: ->hook($hook, $content)
 *
 * Hook yang tersedia:
 *  admin.topbar, admin.sidebar, admin.content.top, admin.content.bottom
 *  client.content.top, client.content.bottom, client.scripts
 */
class PluginRegistry
{
    /** @var array<int, array{label:string,url:string,icon:string,section:?string}> */
    protected array $sidebar = [];

    /** @var array<string, array<int, mixed>> */
    protected array $hooks = [];

    public function sidebar(string $label, string $url, string $icon = 'fa fa-puzzle-piece', ?string $section = null): void
    {
        foreach ($this->sidebar as $item) {
            if ($item['label'] === $label && $item['url'] === $url) {
                return;
            }
        }

        $this->sidebar[] = compact('label', 'url', 'icon', 'section');
    }

    /**
     * $content dapat berupa: string HTML, callable(array $data): string,
     * atau ['view' => 'path', 'data' => [...]].
     */
    public function hook(string $hook, $content): void
    {
        if (in_array($content, $this->hooks[$hook] ?? [], true)) {
            return;
        }

        $this->hooks[$hook][] = $content;
    }

    public function sidebarItems(): array
    {
        return $this->sidebar;
    }

    public function has(string $hook): bool
    {
        return !empty($this->hooks[$hook]);
    }

    public function render(string $hook, array $data = []): string
    {
        $out = '';
        foreach ($this->hooks[$hook] ?? [] as $content) {
            if (is_string($content)) {
                $out .= $content;
            } elseif (is_callable($content)) {
                $out .= (string) $content($data);
            } elseif (is_array($content) && isset($content['view'])) {
                $out .= view($content['view'], $content['data'] ?? $data)->render();
            }
        }

        return $out;
    }
}
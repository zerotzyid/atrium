<?php

namespace Pterodactyl\Services\Plugin;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Pterodactyl\Models\Plugin;
use RuntimeException;
use ZipArchive;

class PluginService
{
    public function __construct()
    {
    }

    protected function basePath(): string
    {
        return (string) config('plugin.path');
    }

    protected function stagingPath(): string
    {
        return (string) config('plugin.staging');
    }

    /**
     * Validate and extract a .zx archive into $target, guarding against
     * zip-slip, symlinks, absolute paths and resource exhaustion.
     */
    public function extractSecure(UploadedFile $file, string $target): void
    {
        if (strtolower($file->getClientOriginalExtension()) !== 'zx') {
            throw new RuntimeException('Berkas harus berformat .zx.');
        }

        if ($file->getSize() > (int) config('plugin.max_size')) {
            throw new RuntimeException('Ukuran arsip melebihi batas.');
        }

        $tmp = rtrim($target, '/') . '.zip';
        @mkdir(dirname($tmp), 0755, true);
        $file->move(dirname($tmp), basename($tmp));

        $zip = new ZipArchive();
        if ($zip->open($tmp) !== true) {
            @unlink($tmp);
            throw new RuntimeException('Arsip tidak dapat dibaca.');
        }

        if ($zip->numFiles > (int) config('plugin.max_files')) {
            $zip->close();
            @unlink($tmp);
            throw new RuntimeException('Jumlah berkas melebihi batas.');
        }

        File::ensureDirectoryExists($target);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            $stat = $zip->statIndex($i);

            if ($name === '' || str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\') || str_contains($name, "\0")) {
                $zip->close();
                @unlink($tmp);
                throw new RuntimeException('Path tidak aman di dalam arsip.');
            }

            if (isset($stat['link']) && $stat['link'] !== '') {
                $zip->close();
                @unlink($tmp);
                throw new RuntimeException('Symlink tidak diizinkan.');
            }

            $dest = rtrim($target, '/') . '/' . $name;

            if (str_ends_with($name, '/')) {
                File::ensureDirectoryExists($dest);
                continue;
            }

            $size = (int) ($stat['size'] ?? 0);
            if ($size > (int) config('plugin.max_file_size')) {
                $zip->close();
                @unlink($tmp);
                throw new RuntimeException('Ada berkas yang melebihi batas ukuran.');
            }

            File::ensureDirectoryExists(dirname($dest));
            $stream = $zip->getStream($name);
            if ($stream === false) {
                $zip->close();
                @unlink($tmp);
                throw new RuntimeException('Gagal membaca berkas di dalam arsip.');
            }
            file_put_contents($dest, $stream);
            fclose($stream);
        }

        $zip->close();
        @unlink($tmp);
    }

    public function manifestFromDir(string $dir): array
    {
        $file = rtrim($dir, '/') . '/' . config('plugin.manifest');
        if (!is_file($file)) {
            throw new RuntimeException('Manifest plugin.json tidak ditemukan.');
        }

        $data = json_decode((string) file_get_contents($file), true);
        if (!is_array($data)) {
            throw new RuntimeException('Manifest tidak valid (JSON rusak).');
        }

        return $this->validateManifest($data);
    }

    public function validateManifest(array $m): array
    {
        foreach (['name', 'version'] as $key) {
            if (empty($m[$key])) {
                throw new RuntimeException("Manifest wajib menyertakan '{$key}'.");
            }
        }

        $panel = (string) config('app.version');
        if (!empty($m['min_panel']) && version_compare($panel, (string) $m['min_panel'], '<')) {
            throw new RuntimeException('Plugin tidak kompatibel dengan versi panel ini.');
        }

        $theme = (string) config('theme.name', '');
        if (!empty($m['min_theme']) && version_compare($theme, (string) $m['min_theme'], '<')) {
            throw new RuntimeException('Plugin tidak kompatibel dengan versi tema ini.');
        }

        return $m;
    }

    public function checksumFile(string $path): string
    {
        return (string) hash_file('sha256', $path);
    }

    public function upload(UploadedFile $file): Plugin
    {
        $staging = rtrim($this->stagingPath(), '/') . '/' . Str::uuid()->toString();
        $this->extractSecure($file, $staging);

        $manifest = $this->manifestFromDir($staging);
        $slug = (string) ($manifest['id'] ?? Str::slug((string) $manifest['name']));

        if (Plugin::where('slug', $slug)->exists()) {
            File::deleteDirectory($staging);
            throw new RuntimeException('Plugin dengan id tersebut sudah terpasang.');
        }

        $checksum = $this->checksumFile($staging . '/' . config('plugin.manifest'));

        $target = rtrim($this->basePath(), '/') . '/' . $slug;
        File::ensureDirectoryExists(dirname($target));
        File::moveDirectory($staging, $target);

        return Plugin::create([
            'slug' => $slug,
            'name' => (string) $manifest['name'],
            'version' => (string) $manifest['version'],
            'manifest' => $manifest,
            'checksum' => $checksum,
            'is_active' => false,
            'installed_at' => now(),
        ]);
    }

    public function activate(Plugin $plugin): void
    {
        $dir = rtrim($this->basePath(), '/') . '/' . $plugin->slug;
        $migrations = $dir . '/migrations';

        try {
            if (is_dir($migrations)) {
                Artisan::call('migrate', ['--path' => $migrations, '--realpath' => true]);
            }
        } catch (\Throwable $e) {
            $plugin->update(['is_active' => false]);
            throw new RuntimeException('Migrasi plugin gagal: ' . $e->getMessage());
        }

        $plugin->update(['is_active' => true]);
    }

    public function deactivate(Plugin $plugin): void
    {
        $plugin->update(['is_active' => false]);
    }

    public function delete(Plugin $plugin, bool $withData = false): void
    {
        $dir = rtrim($this->basePath(), '/') . '/' . $plugin->slug;
        $migrations = $dir . '/migrations';

        if ($withData && is_dir($migrations)) {
            try {
                Artisan::call('migrate:rollback', ['--path' => $migrations, '--realpath' => true]);
            } catch (\Throwable $e) {
                // best effort
            }
        }

        File::deleteDirectory($dir);
        $plugin->delete();
    }

    /**
     * Boot active plugins. A plugin that throws is isolated and auto-deactivated
     * so it cannot take down the whole panel.
     */
    public function bootActive(): void
    {
        if (!config('plugin.enabled')) {
            return;
        }

        try {
            $plugins = Plugin::where('is_active', true)->get();
        } catch (\Throwable $e) {
            return;
        }

        foreach ($plugins as $plugin) {
            $entry = (string) ($plugin->manifest['entry'] ?? 'plugin.php');
            $path = rtrim($this->basePath(), '/') . '/' . $plugin->slug . '/' . $entry;

            if (!is_file($path)) {
                continue;
            }

            try {
                include $path;
            } catch (\Throwable $e) {
                try {
                    $plugin->update(['is_active' => false]);
                } catch (\Throwable $ignored) {
                }
            }
        }
    }
}
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('plugins')) {
            return;
        }

        foreach (['oauth-google', 'oauth-github', 'oauth-discord'] as $slug) {
            $file = storage_path('app/plugins/' . $slug . '/plugin.json');
            if (!is_file($file)) {
                continue;
            }

            $manifest = json_decode((string) file_get_contents($file), true);
            if (!is_array($manifest) || empty($manifest['name'])) {
                continue;
            }

            $exists = DB::table('plugins')->where('slug', $slug)->exists();
            if ($exists) {
                continue;
            }

            DB::table('plugins')->insert([
                'slug' => $slug,
                'name' => (string) $manifest['name'],
                'version' => (string) ($manifest['version'] ?? '1.0.0'),
                'manifest' => json_encode($manifest),
                'checksum' => hash_file('sha256', $file),
                'is_active' => false,
                'installed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Biarkan data plugin tetap; uninstall menangani restore.
    }
};
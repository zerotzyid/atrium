<?php

namespace Pterodactyl\Console\Commands\Theme;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class InstallCommand extends Command
{
    protected $signature = 'theme:install {--no-backup : Skip automatic backup}';

    protected $description = 'Install the Pterodactyl Theme (backup, migrate, seed defaults)';

    public function handle(): int
    {
        $this->info('Starting theme installation...');

        if (!$this->option('no-backup')) {
            $backupDir = storage_path('app/theme-backups/' . date('Ymd_His'));
            File::ensureDirectoryExists($backupDir);
            // Best-effort backup of critical files.
            foreach (['app', 'resources', 'public/themes', 'routes', 'config'] as $path) {
                $src = base_path($path);
                if (File::exists($src)) {
                    File::copyDirectory($src, $backupDir . '/' . $path);
                }
            }
            $this->info("Backup created at {$backupDir}");
        }

        $this->info('Running migrations...');
        Artisan::call('migrate', ['--force' => true]);
        $this->line(Artisan::output());

        $this->info('Seeding default theme settings...');
        // Ensure a default mode setting exists.
        \Pterodactyl\Models\ThemeSetting::firstOrCreate(
            ['key' => 'theme:default_mode'],
            ['value' => config('theme.default_mode', 'dark'), 'type' => 'string']
        );

        $this->info('Theme installation complete.');
        return self::SUCCESS;
    }
}

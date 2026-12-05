<?php

namespace Pterodactyl\Console\Commands\Billing;

use Illuminate\Console\Command;
use Pterodactyl\Services\Billing\TierSeedService;

class SeedTiersCommand extends Command
{
    protected $signature = 'billing:seed-tiers {--force : Paksa buat ulang tier/plan bawaan yang hilang}';

    protected $description = 'Seed tier & plan bawaan (Basic/Pro/Business, RAM 1-12 GB). Idempoten.';

    public function handle(TierSeedService $seed): int
    {
        $result = $seed->seed((bool) $this->option('force'));

        if ($result['status'] === 'skipped') {
            $this->info('Seed sudah pernah dijalankan. Gunakan --force untuk memulihkan data bawaan yang hilang.');

            return 0;
        }

        $this->info("Seed selesai: {$result['tiers']} tier baru, {$result['plans']} plan baru.");

        return 0;
    }
}
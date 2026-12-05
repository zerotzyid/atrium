<?php

use Illuminate\Database\Migrations\Migration;
use Pterodactyl\Services\Billing\TierSeedService;

return new class extends Migration {
    public function up(): void
    {
        app(TierSeedService::class)->seed();
    }

    public function down(): void
    {
        // Seed data tidak dihapus otomatis agar riwayat/plan admin tetap utuh.
    }
};
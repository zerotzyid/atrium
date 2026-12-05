<?php

namespace Pterodactyl\Services\Billing;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pterodactyl\Models\BillingPlan;
use Pterodactyl\Models\BillingTier;
use Pterodactyl\Models\ThemeSetting;

class TierSeedService
{
    private const MARKER = 'seed:tier_plan:v1';

    /**
     * Idempoten. Hanya membuat data yang belum ada. Tidak menimpa perubahan admin.
     * Setelah penanda terpasang, pemanggilan ulang (tanpa $force) tidak melakukan apa pun.
     *
     * @return array{status:string, tiers:int, plans:int}
     */
    public function seed(bool $force = false): array
    {
        $done = ThemeSetting::where('key', self::MARKER)->exists();
        if ($done && !$force) {
            return ['status' => 'skipped', 'tiers' => 0, 'plans' => 0];
        }

        $createdTiers = 0;
        $createdPlans = 0;

        DB::transaction(function () use (&$createdTiers, &$createdPlans) {
            foreach ($this->definitions() as $def) {
                $tier = BillingTier::firstOrCreate(
                    ['slug' => $def['slug']],
                    [
                        'name' => $def['name'],
                        'description' => $def['description'],
                        'base_price' => $def['base_price'],
                        'per_gb_price' => $def['per_gb_price'],
                        'features' => $def['features'],
                        'allowed_egg_ids' => null,
                        'purchase_limit_per_user' => null,
                        'sort_order' => $def['sort_order'],
                        'is_active' => true,
                    ]
                );

                if ($tier->wasRecentlyCreated) {
                    $createdTiers++;
                }

                foreach (range(1, 12) as $ram) {
                    $plan = BillingPlan::firstOrCreate(
                        ['tier_id' => $tier->id, 'ram_gb' => $ram],
                        [
                            'cpu' => max(100, $ram * $def['cpu_factor']),
                            'disk_gb' => max(10, $ram * $def['disk_factor']),
                            'databases' => min(10, (int) ceil($ram / 2) + 1),
                            'backups' => $def['backups'],
                            'swap' => 0,
                            'io' => 500,
                            'allocations' => 1,
                            'threads' => null,
                            'is_active' => true,
                            'sort_order' => $ram,
                        ]
                    );

                    if ($plan->wasRecentlyCreated) {
                        $createdPlans++;
                    }
                }
            }

            ThemeSetting::updateOrCreate(
                ['key' => self::MARKER],
                ['value' => '1', 'type' => 'seed']
            );
        });

        return ['status' => 'seeded', 'tiers' => $createdTiers, 'plans' => $createdPlans];
    }

    private function definitions(): array
    {
        return [
            [
                'slug' => 'basic',
                'name' => 'Basic',
                'description' => 'Untuk bot dan proyek ringan',
                'base_price' => 10000,
                'per_gb_price' => 8000,
                'cpu_factor' => 50,
                'disk_factor' => 5,
                'backups' => 1,
                'features' => ['Backup 1 slot', 'Dukungan tiket'],
                'sort_order' => 1,
            ],
            [
                'slug' => 'pro',
                'name' => 'Pro',
                'description' => 'Untuk server yang aktif dipakai',
                'base_price' => 20000,
                'per_gb_price' => 10000,
                'cpu_factor' => 75,
                'disk_factor' => 10,
                'backups' => 3,
                'features' => ['Backup 3 slot', 'Prioritas tiket'],
                'sort_order' => 2,
            ],
            [
                'slug' => 'business',
                'name' => 'Business',
                'description' => 'Untuk beban kerja produksi',
                'base_price' => 40000,
                'per_gb_price' => 12000,
                'cpu_factor' => 100,
                'disk_factor' => 15,
                'backups' => 5,
                'features' => ['Backup 5 slot', 'Prioritas tiket'],
                'sort_order' => 3,
            ],
        ];
    }
}
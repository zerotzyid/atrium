<?php

namespace Pterodactyl\Services\Billing;

use Illuminate\Support\Facades\DB;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Models\BillingInvoice;
use Pterodactyl\Models\BillingPlan;
use Pterodactyl\Models\BillingPromoCode;
use Pterodactyl\Models\BillingPromoRedemption;
use Pterodactyl\Models\BillingSubscription;
use Pterodactyl\Models\BillingTier;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Affiliate\AffiliateService;

class TierBillingService
{
    public function __construct(
        private PixpayzService $pixpayz,
        private AffiliateService $affiliate,
    ) {
    }

    /**
     * Harga plan = harga dasar tier + (RAM GB × harga per GB tier). Selalu integer rupiah.
     */
    public function priceFor(BillingTier $tier, BillingPlan $plan): int
    {
        return (int) $tier->base_price + (int) $tier->per_gb_price * (int) $plan->ram_gb;
    }

    /**
     * Cek kapasitas node untuk RAM (MB) + disk (MB) + slot alokasi.
     */
    public function checkNodeCapacity(Node $node, int $ramMb, int $diskMb, int $allocations = 1): bool
    {
        $totalMemory = (int) ($node->memory * (100 + (int) $node->memory_overallocate) / 100);
        $totalDisk = (int) ($node->disk * (100 + (int) $node->disk_overallocate) / 100);

        $usedMemory = (int) $node->servers()->sum('memory');
        $usedDisk = (int) $node->servers()->sum('disk');

        $freeMemory = $totalMemory - $usedMemory;
        $freeDisk = $totalDisk - $usedDisk;

        $freeAllocations = (int) $node->allocations()->whereNull('server_id')->count();

        return $ramMb <= $freeMemory && $diskMb <= $freeDisk && $allocations <= $freeAllocations;
    }

    /**
     * Buat invoice paket tier/plan. Harga divalidasi ulang di backend, snapshot disimpan.
     *
     * @throws DisplayException
     */
    public function createTierInvoice(
        User $user,
        BillingTier $tier,
        BillingPlan $plan,
        int $nodeId,
        int $eggId,
        ?string $serverName = null,
        ?string $promoCode = null,
        ?string $referralCode = null,
    ): BillingInvoice {
        if (!$tier->is_active) {
            throw new DisplayException('Tier tidak tersedia.');
        }
        if ($plan->tier_id !== $tier->id || !$plan->is_active) {
            throw new DisplayException('Plan tidak tersedia pada tier ini.');
        }

        $node = Node::find($nodeId);
        if (!$node) {
            throw new DisplayException('Node tidak valid.');
        }

        $ramMb = (int) $plan->ram_gb * 1024;
        $diskMb = (int) $plan->disk_gb * 1024;
        if (!$this->checkNodeCapacity($node, $ramMb, $diskMb, (int) $plan->allocations)) {
            throw new DisplayException("Node {$node->name} tidak memiliki kapasitas yang cukup untuk plan ini.");
        }

        $egg = Egg::find($eggId);
        if (!$egg) {
            throw new DisplayException('Egg tidak valid.');
        }
        // Empty allowed_egg_ids = all eggs allowed.
        if (!empty($tier->allowed_egg_ids)) {
            $allowed = array_map('intval', (array) $tier->allowed_egg_ids);
            if (!in_array((int) $egg->id, $allowed, true)) {
                throw new DisplayException('Egg tidak diizinkan untuk tier ini.');
            }
        }

        // Batas pembelian per user (mis. paket gratis).
        if ($tier->purchase_limit_per_user !== null) {
            $purchased = BillingSubscription::where('user_id', $user->id)
                ->whereHas('invoice', function ($q) use ($tier) {
                    $q->where('tier_id', $tier->id)->where('status', 'paid');
                })
                ->count();
            if ($purchased >= (int) $tier->purchase_limit_per_user) {
                throw new DisplayException('Batas pembelian untuk tier ini sudah tercapai.');
            }
        }

        $total = $this->priceFor($tier, $plan);

        $normalizedPromo = $promoCode ? strtoupper(trim($promoCode)) : null;
        $promo = $this->findValidPromo($normalizedPromo, $user);
        $discount = $promo ? $this->computePromoDiscount($total, $promo) : 0;
        $amount = max(0, $total - $discount);

        $referral = null;
        if ($referralCode && $this->affiliate->resolveCode($referralCode, $user)) {
            $referral = $referralCode;
        }

        $snapshot = [
            'tier_id' => $tier->id,
            'tier_name' => $tier->name,
            'plan_id' => $plan->id,
            'ram_gb' => $plan->ram_gb,
            'base_price' => (int) $tier->base_price,
            'per_gb_price' => (int) $tier->per_gb_price,
            'cpu' => (int) $plan->cpu,
            'disk_gb' => (int) $plan->disk_gb,
            'databases' => (int) $plan->databases,
            'backups' => (int) $plan->backups,
            'swap' => (int) $plan->swap,
            'io' => (int) $plan->io,
            'allocations' => (int) $plan->allocations,
            'threads' => $plan->threads,
            'total' => $total,
            'server_name' => $serverName,
        ];

        return BillingInvoice::create([
            'user_id' => $user->id,
            'tier_id' => $tier->id,
            'plan_id' => $plan->id,
            'ram_gb' => $plan->ram_gb,
            'egg_id' => $egg->id,
            'node_id' => $node->id,
            'promo_code_id' => $promo?->id,
            'referral_code' => $referral,
            'type' => 'package',
            'amount' => $amount,
            'discount' => $discount,
            'status' => 'pending',
            'snapshot' => $snapshot,
            'idempotency_key' => BillingInvoice::makeIdempotencyKey(),
            'due_at' => now()->addDays(3),
        ]);
    }

    public function findValidPromo(?string $code, ?User $user = null): ?BillingPromoCode
    {
        if (!$code) {
            return null;
        }

        $promo = BillingPromoCode::whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])
            ->where('is_active', true)
            ->first();

        if (!$promo) {
            return null;
        }
        if ($promo->expires_at && $promo->expires_at->isPast()) {
            return null;
        }
        if ($promo->max_uses && $promo->used_count >= $promo->max_uses) {
            return null;
        }
        if ($user && $promo->max_uses_per_user !== null) {
            $used = BillingPromoRedemption::where('promo_code_id', $promo->id)
                ->where('user_id', $user->id)
                ->count();
            if ($used >= (int) $promo->max_uses_per_user) {
                return null;
            }
        }

        return $promo;
    }

    public function computePromoDiscount(int $price, BillingPromoCode $promo): int
    {
        if ($promo->type === 'percent') {
            return (int) round($price * $promo->value / 100);
        }

        return min($price, (int) $promo->value);
    }

    /**
     * Catat pemakaian promo (idempoten per invoice).
     */
    public function recordRedemption(BillingInvoice $invoice): void
    {
        if (!$invoice->promo_code_id) {
            return;
        }
        BillingPromoRedemption::firstOrCreate(
            ['promo_code_id' => $invoice->promo_code_id, 'invoice_id' => $invoice->id],
            ['user_id' => $invoice->user_id, 'amount' => (int) $invoice->discount]
        );
    }
}
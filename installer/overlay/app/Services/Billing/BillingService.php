<?php

namespace Pterodactyl\Services\Billing;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Models\Allocation;
use Pterodactyl\Models\BillingInvoice;
use Pterodactyl\Models\BillingPackage;
use Pterodactyl\Models\BillingPromoCode;
use Pterodactyl\Models\BillingSubscription;
use Pterodactyl\Models\BillingTier;
use Pterodactyl\Models\BillingTransaction;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\User;
use Pterodactyl\Models\UserBalance;
use Pterodactyl\Services\Affiliate\AffiliateService;
use Pterodactyl\Services\Servers\ServerCreationService;
use Pterodactyl\Services\Servers\SuspensionService;

class BillingService
{
    public function __construct(
        private PixpayzService $pixpayz,
        private ServerCreationService $serverCreation,
        private SuspensionService $suspension,
        private AffiliateService $affiliate,
        private TierBillingService $tierBilling,
    ) {
    }

    /**
     * Get or create a user's balance row.
     */
    public function getBalance(User $user): int
    {
        $row = UserBalance::firstOrCreate(['user_id' => $user->id], ['balance' => 0]);
        return (int) $row->balance;
    }

    /**
     * Create a package purchase invoice.
     */
    public function createPackageInvoice(User $user, BillingPackage $package, ?string $promoCode = null, ?string $referralCode = null): BillingInvoice
    {
        $normalizedPromo = $promoCode ? strtoupper(trim($promoCode)) : null;
        $promo = $this->findValidPromo($normalizedPromo);
        $discount = $promo ? $this->computePromoDiscount($package->price, $promo) : 0;
        $amount = max(0, $package->price - $discount);

        $referral = null;
        if ($referralCode) {
            $referral = $this->affiliate->resolveCode($referralCode, $user) ? $referralCode : null;
        }

        $invoice = BillingInvoice::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'promo_code_id' => $promo?->id,
            'referral_code' => $referral,
            'type' => 'package',
            'amount' => $amount,
            'discount' => $discount,
            'status' => 'pending',
            'idempotency_key' => BillingInvoice::makeIdempotencyKey(),
            'due_at' => now()->addDays(3),
        ]);

        // Free packages stay pending so the user still goes through checkout.
        return $invoice->fresh(['package']);
    }

    /**
     * Create a topup invoice via Pixpayz.
     *
     * @throws DisplayException
     */
    public function createTopupInvoice(User $user, int $amount): BillingInvoice
    {
        $invoice = BillingInvoice::create([
            'user_id' => $user->id,
            'type' => 'topup',
            'amount' => $amount,
            'status' => 'pending',
            'idempotency_key' => BillingInvoice::makeIdempotencyKey(),
            'due_at' => now()->addDays(3),
        ]);

        $result = $this->requestPixpayzInvoice($invoice);
        if (!$result['success']) {
            $invoice->update(['status' => 'failed']);
            throw new DisplayException($result['error'] ?: 'Gagal membuat tagihan QRIS di Pixpayz.');
        }

        return $invoice->fresh();
    }

    /**
     * Ensure a pending/failed invoice has an active Pixpayz invoice before showing /pay/{id}.
     *
     * @throws DisplayException
     */
    public function ensurePixpayzInvoice(BillingInvoice $invoice): BillingInvoice
    {
        if (!in_array($invoice->status, ['pending', 'failed'], true) || $invoice->amount <= 0) {
            return $invoice;
        }

        $meta = $invoice->metadata ?? [];
        $expiredAt = $meta['expired_at'] ?? null;
        $notExpired = !$expiredAt || strtotime((string) $expiredAt) > time();

        if (
            $invoice->status === 'pending' &&
            $invoice->provider_invoice_id &&
            $notExpired &&
            (!empty($meta['qris_image']) || !empty($meta['qr_string']) || !empty($invoice->payment_url))
        ) {
            return $invoice;
        }

        $result = $this->requestPixpayzInvoice($invoice);
        if (!$result['success']) {
            $invoice->update(['status' => 'failed']);
            Log::warning('Billing ensurePixpayzInvoice failed', [
                'invoice_id' => $invoice->id,
                'user_id' => $invoice->user_id,
                'status' => 'failed',
                'reason' => $result['error'],
            ]);
            throw new DisplayException($result['error'] ?: 'Gagal menghubungi gateway pembayaran Pixpayz.');
        }

        if ($invoice->status !== 'pending') {
            $invoice->update(['status' => 'pending']);
        }

        return $invoice->fresh(['package']);
    }

    /**
     * Request a QRIS invoice from Pixpayz and persist its metadata.
     *
     * @return array{success:bool, error:?string}
     */
    protected function requestPixpayzInvoice(BillingInvoice $invoice): array
    {
        $result = $this->pixpayz->createInvoice([
            'amount' => $invoice->amount,
        ]);

        $invoice->update([
            'payment_provider' => 'pixpayz',
            'provider_invoice_id' => $result['invoice_id'],
            'payment_url' => $result['payment_url'],
            'metadata' => array_merge($invoice->metadata ?? [], [
                'pixpayz' => $result['raw'],
                'qris_image' => $result['qris_image'],
                'qr_string' => $result['qr_string'] ?? null,
                'expired_at' => $result['expired_at'],
                'pixpayz_error' => $result['error'] ?? null,
            ]),
        ]);

        return [
            'success' => (bool) $result['success'],
            'error' => $result['error'] ?? null,
        ];
    }

    /**
     * Apply a promo code to an existing pending package invoice.
     *
     * @throws DisplayException
     */
    public function applyPromoToInvoice(User $user, BillingInvoice $invoice, string $code): BillingInvoice
    {
        if ($invoice->user_id !== $user->id || $invoice->status !== 'pending' || $invoice->type !== 'package' || !$invoice->package) {
            throw new DisplayException('Promo tidak dapat diterapkan pada tagihan ini.');
        }

        $promo = $this->findValidPromo(strtoupper(trim($code)));
        if (!$promo) {
            throw new DisplayException('Kode promo tidak valid atau sudah kedaluwarsa.');
        }

        $packagePrice = (int) $invoice->package->price;
        $discount = $this->computePromoDiscount($packagePrice, $promo);
        $newAmount = max(0, $packagePrice - $discount);

        $meta = $invoice->metadata ?? [];
        unset($meta['qris_image'], $meta['qr_string'], $meta['expired_at'], $meta['pixpayz'], $meta['pixpayz_error']);

        $invoice->update([
            'promo_code_id' => $promo->id,
            'discount' => $discount,
            'amount' => $newAmount,
            'provider_invoice_id' => null,
            'payment_url' => null,
            'metadata' => $meta,
        ]);

        if ($newAmount <= 0) {
            $this->markPaid($invoice);
            $this->provisionInvoice($invoice);
        }

        return $invoice->fresh(['package']);
    }

    /**
     * Pay a pending package invoice using the user's account balance.
     *
     * @throws DisplayException
     */
    public function payWithBalance(User $user, BillingInvoice $invoice): BillingInvoice
    {
        if ($invoice->user_id !== $user->id) {
            throw new DisplayException('Tagihan tidak ditemukan.');
        }

        if ($invoice->status === 'paid') {
            return $invoice->fresh(['package']);
        }

        if ($invoice->status !== 'pending' || !in_array($invoice->type, ['package', 'renewal'], true)) {
            throw new DisplayException('Tagihan ini tidak dapat dibayar dengan saldo.');
        }

        DB::transaction(function () use ($user, $invoice) {
            $invoice->refresh();
            if ($invoice->status !== 'pending') {
                return;
            }

            $balanceRow = UserBalance::where('user_id', $user->id)->lockForUpdate()->first();
            if (!$balanceRow) {
                $balanceRow = UserBalance::create(['user_id' => $user->id, 'balance' => 0]);
            }

            if ($balanceRow->balance < $invoice->amount) {
                throw new DisplayException('Saldo akun tidak mencukupi untuk membayar tagihan ini.');
            }

            if ($invoice->amount > 0) {
                $balanceRow->balance -= $invoice->amount;
                $balanceRow->save();

                $pkgName = $invoice->package ? $invoice->package->name : 'Paket server';
                BillingTransaction::create([
                    'user_id' => $user->id,
                    'invoice_id' => $invoice->id,
                    'type' => 'debit',
                    'amount' => $invoice->amount,
                    'balance_after' => $balanceRow->balance,
                    'description' => "Pembelian {$pkgName} (INV-{$invoice->id})",
                ]);
            }

            $invoice->update(['payment_provider' => 'balance']);
            $this->markPaid($invoice);
        });

        // Provision after the transaction commits (Wings calls back into the panel).
        $this->provisionInvoice($invoice);

        return $invoice->fresh(['package']);
    }

    /**
     * Cancel a pending invoice.
     *
     * @throws DisplayException
     */
    public function cancelInvoice(User $user, BillingInvoice $invoice): BillingInvoice
    {
        if ($invoice->user_id !== $user->id) {
            throw new DisplayException('Tagihan tidak ditemukan.');
        }
        if ($invoice->status !== 'pending') {
            throw new DisplayException('Hanya tagihan berstatus pending yang dapat dibatalkan.');
        }

        $invoice->update(['status' => 'cancelled']);
        return $invoice->fresh(['package']);
    }

    public function findValidPromo(?string $code): ?BillingPromoCode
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

        return $promo;
    }

    protected function computePromoDiscount(int $price, BillingPromoCode $promo): int
    {
        if ($promo->type === 'percent') {
            return (int) round($price * $promo->value / 100);
        }

        return min($price, (int) $promo->value);
    }

    /**
     * Confirm an invoice as paid (idempotent). Provisioning is handled separately
     * by provisionInvoice() AFTER this transaction commits, because Wings calls
     * back into the panel API and must see the committed server record.
     */
    public function markPaid(BillingInvoice $invoice): bool
    {
        $paid = DB::transaction(function () use ($invoice) {
            $invoice->refresh();
            if ($invoice->status === 'paid') {
                return false; // already paid; idempotent
            }

            $invoice->update(['status' => 'paid', 'paid_at' => now()]);

            if ($invoice->promo_code_id) {
                BillingPromoCode::where('id', $invoice->promo_code_id)->increment('used_count');
                $this->tierBilling->recordRedemption($invoice);
            }

            if ($invoice->type === 'topup') {
                $this->creditBalance($invoice->user, $invoice->amount, $invoice, 'Topup via Pixpayz');
            } elseif ($invoice->type === 'package') {
                $invoice->update(['provision_status' => 'pending']);
            } elseif ($invoice->type === 'renewal') {
                $subscription = $invoice->subscription;
                if ($subscription) {
                    $this->applyRenewal($subscription, $invoice);
                }
                $invoice->update(['provision_status' => 'success']);
            }

            return true;
        });

        if ($paid) {
            try {
                app(\Pterodactyl\Services\Telegram\TelegramService::class)->notify((int) $invoice->user_id, 'payment', [
                    'invoice' => $invoice->id,
                    'amount' => $invoice->amount,
                ]);
            } catch (\Throwable $e) {
                // never break payment flow
            }
        }

        return $paid;
    }

    /**
     * Provision a paid package invoice (server creation). Must be called AFTER
     * markPaid()'s transaction has committed so Wings can fetch the server config.
     */
    public function provisionInvoice(BillingInvoice $invoice): void
    {
        $invoice->refresh();
        if ($invoice->type !== 'package' || $invoice->status !== 'paid') {
            return;
        }
        // Idempotent: do not re-run or double-compensate.
        if (in_array($invoice->provision_status, ['success', 'failed'], true)) {
            return;
        }

        $success = $this->creditPurchase($invoice);

        if (!$success) {
            // Refund (balance) or compensate (QRIS) the amount as balance.
            $this->creditBalance(
                $invoice->user,
                $invoice->amount,
                $invoice,
                'Kompensasi pembuatan server gagal (INV-' . $invoice->id . ')'
            );
        }

        $this->affiliate->recordCommission($invoice);
    }

    protected function creditBalance(User $user, int $amount, BillingInvoice $invoice, string $desc): void
    {
        $balance = UserBalance::where('user_id', $user->id)->lockForUpdate()->first();
        if (!$balance) {
            $balance = UserBalance::create(['user_id' => $user->id, 'balance' => 0]);
        }
        $balance->balance += $amount;
        $balance->save();

        BillingTransaction::create([
            'user_id' => $user->id,
            'invoice_id' => $invoice->id,
            'type' => 'credit',
            'amount' => $amount,
            'balance_after' => $balance->balance,
            'description' => $desc,
        ]);
    }

    /**
     * Provision the server for a paid package invoice.
     *
     * @return bool true on success, false on failure
     */
    protected function creditPurchase(BillingInvoice $invoice): bool
    {
        $package = $invoice->package;
        $plan = $invoice->plan;
        $snapshot = $invoice->snapshot ?? [];
        $user = $invoice->user;
        if (!$user) {
            $invoice->update(['provision_status' => 'failed', 'provision_error' => 'Pengguna tidak ditemukan.']);

            return false;
        }

        // Resolve the egg: user-selected (invoice) or the package default.
        $egg = $invoice->egg_id
            ? Egg::with('variables')->find($invoice->egg_id)
            : ($package ? Egg::with('variables')->find($package->egg_id) : null);

        if (!$egg) {
            $invoice->update(['provision_status' => 'failed', 'provision_error' => 'Egg tidak ditemukan.']);

            return false;
        }

        // Resolve resource limits from the invoice snapshot (tier/plan) with a
        // fallback to the plan row, then the legacy package.
        $memory = (int) ($snapshot['ram_gb'] ?? $plan?->ram_gb ?? $invoice->ram_gb ?? 0) * 1024;
        if ($memory <= 0) {
            $memory = (int) ($package->memory ?? 0);
        }
        $swap = (int) ($snapshot['swap'] ?? $plan?->swap ?? $package?->swap ?? 0);
        $disk = (int) ($snapshot['disk_gb'] ?? $plan?->disk_gb ?? 0) * 1024;
        if ($disk <= 0) {
            $disk = (int) ($package?->disk ?? 0);
        }
        $io = (int) ($snapshot['io'] ?? $plan?->io ?? $package?->io ?? 500);
        $cpu = (int) ($snapshot['cpu'] ?? $plan?->cpu ?? $package?->cpu ?? 100);
        $threads = $snapshot['threads'] ?? $plan?->threads ?? $package?->threads ?? null;
        $databases = (int) ($snapshot['databases'] ?? $plan?->databases ?? $package?->databases ?? 0);
        $allocations = (int) ($snapshot['allocations'] ?? $plan?->allocations ?? $package?->allocations ?? 1);
        $backups = (int) ($snapshot['backups'] ?? $plan?->backups ?? $package?->backups ?? 0);

        $baseName = $package?->name
            ?: (($snapshot['tier_name'] ?? 'Paket') . ' ' . ($snapshot['ram_gb'] ?? $invoice->ram_gb ?? '') . 'GB');
        $serverName = $snapshot['server_name'] ?? null;
        if ($serverName) {
            $baseName = (string) $serverName;
        }

        // Pick an available allocation on the selected node (invoice) or the package's node.
        $preferredNode = $invoice->node_id ?: $package?->node_id;
        $allocationQuery = Allocation::whereNull('server_id');
        if ($preferredNode) {
            $allocationQuery->where('node_id', $preferredNode);
        }
        $allocation = $allocationQuery->first();

        // Auto-pull environment defaults from the egg.
        $environment = $egg->variables
            ->pluck('default_value', 'env_variable')
            ->map(fn ($v) => $v ?? '')
            ->toArray();

        // Auto-pull startup command and docker image from the egg.
        $startup = $egg->startup;
        $image = $this->resolveEggImage($egg);

        // Provision server
        $server = null;
        $error = null;
        if ($allocation) {
            $attempts = 2;
            for ($i = 1; $i <= $attempts; $i++) {
                try {
                    $server = $this->serverCreation->handle([
                        'name' => $serverName ? $baseName : $baseName . ' - ' . $user->username,
                        'owner_id' => $user->id,
                        'egg_id' => $egg->id,
                        'node_id' => $allocation->node_id,
                        'allocation_id' => $allocation->id,
                        'memory' => $memory,
                        'swap' => $swap,
                        'disk' => $disk,
                        'io' => $io,
                        'cpu' => $cpu,
                        'threads' => $threads,
                        'database_limit' => $databases,
                        'allocation_limit' => $allocations,
                        'backup_limit' => $backups,
                        'environment' => $environment,
                        'startup' => $startup,
                        'image' => $image,
                        'start_on_completion' => true,
                    ]);
                    $error = null;
                    break;
                } catch (\Throwable $e) {
                    $error = $e->getMessage();
                    Log::error('Provisioning attempt ' . $i . ' failed for invoice ' . $invoice->id . ': ' . $error);
                    if ($i < $attempts) {
                        usleep(500000);
                    }
                }
            }
        } else {
            $error = 'Tidak ada alokasi kosong pada node ' . ($preferredNode ?? 'mana pun') . '.';
            Log::error('Provisioning skipped for invoice ' . $invoice->id . ': ' . $error);
        }

        $periodStart = now();
        $periodEnd = now()->addMonth();

        BillingSubscription::create([
            'user_id' => $user->id,
            'server_id' => $server?->id,
            'package_id' => $package?->id,
            'tier_id' => $invoice->tier_id,
            'plan_id' => $invoice->plan_id,
            'invoice_id' => $invoice->id,
            'status' => 'active',
            'auto_renew' => false,
            'current_period_start' => $periodStart,
            'current_period_end' => $periodEnd,
        ]);

        if ($server) {
            $invoice->update([
                'provision_status' => 'success',
                'provision_error' => null,
                'server_id' => $server->id,
                'server_uuid' => $server->uuid,
            ]);

            return true;
        }

        $invoice->update([
            'provision_status' => 'failed',
            'provision_error' => $error ?: 'Pembuatan server gagal.',
        ]);

        return false;
    }

    /**
     * Resolve a docker image for an egg (first configured image).
     */
    protected function resolveEggImage(Egg $egg): ?string
    {
        $images = $egg->docker_images ?? [];
        if (is_array($images) && count($images) > 0) {
            $first = reset($images);

            return $first ?: null;
        }

        return $egg->docker_image ?: null;
    }

    /**
     * Retry provisioning a paid package invoice that previously failed.
     *
     * @throws DisplayException
     */
    public function retryProvisioning(User $user, BillingInvoice $invoice): BillingInvoice
    {
        if ($invoice->user_id !== $user->id) {
            throw new DisplayException('Tagihan tidak ditemukan.');
        }
        if ($invoice->status !== 'paid' || $invoice->type !== 'package') {
            throw new DisplayException('Tagihan ini tidak dapat diproses ulang.');
        }
        if ($invoice->provision_status === 'success' || $invoice->server_id) {
            return $invoice->fresh();
        }

        $invoice->update(['provision_status' => 'pending', 'provision_error' => null]);
        $this->creditPurchase($invoice);

        return $invoice->fresh();
    }

    /**
     * Verify an invoice with Pixpayz and mark paid if paid.
     */
    public function verifyInvoice(BillingInvoice $invoice): bool
    {
        if ($invoice->status === 'paid') {
            // Ensure provisioning happened (e.g. after a prior crash).
            $this->provisionInvoice($invoice);

            return true;
        }

        if (!$invoice->provider_invoice_id) {
            return false;
        }

        $result = $this->pixpayz->checkInvoice($invoice->provider_invoice_id);
        $status = strtolower((string) ($result['status'] ?? ''));

        if (in_array($status, ['paid', 'success', 'completed', 'settled'], true)) {
            $this->markPaid($invoice);
            // Provision after the markPaid transaction commits.
            $this->provisionInvoice($invoice);
            $invoice->refresh();

            return $invoice->status === 'paid';
        }

        if (in_array($status, ['expired', 'failed', 'cancelled'], true)) {
            $invoice->update(['status' => $status]);

            if ($status === 'expired') {
                try {
                    app(\Pterodactyl\Services\Telegram\TelegramService::class)->notify((int) $invoice->user_id, 'invoice_expired', [
                        'invoice' => $invoice->id,
                    ]);
                } catch (\Throwable $e) {
                    // ignore
                }
            }
        }

        return false;
    }

    /**
     * List eggs available for selection (with variables).
     */
    public function getAvailableEggs(): \Illuminate\Database\Eloquent\Collection
    {
        return Egg::with('variables')->orderBy('name')->get();
    }

    /**
     * Assign a user-selected egg to a pending package invoice.
     *
     * @throws DisplayException
     */
    public function setInvoiceEgg(User $user, BillingInvoice $invoice, int $eggId): BillingInvoice
    {
        if ($invoice->user_id !== $user->id) {
            throw new DisplayException('Tagihan tidak ditemukan.');
        }
        if ($invoice->status !== 'pending' || $invoice->type !== 'package') {
            throw new DisplayException('Egg hanya dapat dipilih untuk tagihan paket yang masih pending.');
        }
        if (!Egg::where('id', $eggId)->exists()) {
            throw new DisplayException('Egg tidak valid.');
        }

        // Egg restriction per tier (invoice tier).
        if ($invoice->tier_id) {
            $tier = BillingTier::find($invoice->tier_id);
            if ($tier && !empty($tier->allowed_egg_ids)) {
                $allowed = array_map('intval', (array) $tier->allowed_egg_ids);
                if (!in_array((int) $eggId, $allowed, true)) {
                    throw new DisplayException('Egg tidak diizinkan untuk tier ini.');
                }
            }
        }

        $invoice->update(['egg_id' => $eggId]);

        return $invoice->fresh(['package', 'egg', 'tier', 'plan']);
    }

    /**
     * List nodes available for selection (with free allocation counts).
     */
    public function getAvailableNodes(): \Illuminate\Database\Eloquent\Collection
    {
        return Node::withCount([
            'allocations as free_allocations_count' => fn ($q) => $q->whereNull('server_id'),
        ])->orderBy('name')->get();
    }

    /**
     * Assign a user-selected node to a pending package invoice.
     *
     * @throws DisplayException
     */
    public function setInvoiceNode(User $user, BillingInvoice $invoice, int $nodeId): BillingInvoice
    {
        if ($invoice->user_id !== $user->id) {
            throw new DisplayException('Tagihan tidak ditemukan.');
        }
        if ($invoice->status !== 'pending' || $invoice->type !== 'package') {
            throw new DisplayException('Node hanya dapat dipilih untuk tagihan paket yang masih pending.');
        }
        if (!Node::where('id', $nodeId)->exists()) {
            throw new DisplayException('Node tidak valid.');
        }

        $invoice->update(['node_id' => $nodeId]);

        return $invoice->fresh(['package', 'egg', 'node']);
    }

    /**
     * Get the subscription a user owns for a given server.
     */
    public function getServerSubscription(User $user, int $serverId): ?BillingSubscription
    {
        $sub = BillingSubscription::with(['package', 'server'])
            ->where('user_id', $user->id)
            ->where('server_id', $serverId)
            ->orderByDesc('id')
            ->first();

        if ($sub) {
            return $sub;
        }

        // Fallback: subscriptions not linked to a specific server (server_id null) —
        // use the user's latest active subscription so the server still shows an expiry.
        return BillingSubscription::with(['package', 'server'])
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Toggle auto order (auto-renew + optional auto-topup) for a subscription.
     *
     * @throws DisplayException
     */
    public function setAutoOrder(User $user, BillingSubscription $subscription, bool $autoRenew, bool $autoTopup): BillingSubscription
    {
        if ($subscription->user_id !== $user->id) {
            throw new DisplayException('Langganan tidak ditemukan.');
        }

        $subscription->update([
            'auto_renew' => $autoRenew,
            'auto_topup' => $autoRenew ? $autoTopup : false,
        ]);

        return $subscription->fresh(['package', 'server']);
    }

    /**
     * Create and pay a renewal order for a subscription from the user's balance.
     * Falls back to an auto-topup invoice or suspension when the balance is short.
     *
     * @return array{result:string, message:string}
     */
    public function renewSubscription(BillingSubscription $subscription): array
    {
        $subscription->refresh();
        $package = $subscription->package;
        $user = $subscription->user;

        if (!$package || !$user) {
            return ['result' => 'error', 'message' => 'Paket atau pengguna tidak ditemukan.'];
        }

        $price = (int) $package->price;

        $outcome = DB::transaction(function () use ($subscription, $package, $user, $price) {
            $subscription->refresh();

            $balanceRow = UserBalance::where('user_id', $user->id)->lockForUpdate()->first();
            if (!$balanceRow) {
                $balanceRow = UserBalance::create(['user_id' => $user->id, 'balance' => 0]);
            }

            // Always create a renewal invoice (order) for auditability.
            $invoice = BillingInvoice::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'type' => 'renewal',
                'amount' => $price,
                'status' => 'pending',
                'idempotency_key' => BillingInvoice::makeIdempotencyKey(),
                'due_at' => now(),
            ]);

            if ($price <= 0) {
                $invoice->update(['status' => 'paid', 'paid_at' => now(), 'payment_provider' => 'balance']);
                $this->applyRenewal($subscription, $invoice);
                $subscription->update(['last_renew_result' => 'ok', 'last_renew_at' => now()]);

                return ['result' => 'ok'];
            }

            if ($balanceRow->balance >= $price) {
                $balanceRow->balance -= $price;
                $balanceRow->save();

                BillingTransaction::create([
                    'user_id' => $user->id,
                    'invoice_id' => $invoice->id,
                    'type' => 'debit',
                    'amount' => $price,
                    'balance_after' => $balanceRow->balance,
                    'description' => "Perpanjangan {$package->name} (INV-{$invoice->id})",
                ]);

                $invoice->update(['status' => 'paid', 'paid_at' => now(), 'payment_provider' => 'balance']);
                $this->applyRenewal($subscription, $invoice);
                $subscription->update(['last_renew_result' => 'ok', 'last_renew_at' => now()]);

                return ['result' => 'ok'];
            }

            // Balance is not enough.
            if ($subscription->auto_topup && !$subscription->grace_until) {
                $subscription->update([
                    'grace_until' => now()->addDays(3),
                    'last_renew_result' => 'insufficient',
                    'last_renew_at' => now(),
                ]);

                return ['result' => 'insufficient'];
            }

            $subscription->update([
                'status' => 'suspended',
                'last_renew_result' => 'suspended',
                'last_renew_at' => now(),
            ]);

            return ['result' => 'suspended'];
        });

        if ($outcome['result'] === 'insufficient') {
            $topup = $this->createTopupInvoice($user, $price);
            $subscription->refresh();
            $meta = $subscription->metadata ?? [];
            $meta['topup_invoice_id'] = $topup->id;
            $meta['message'] = 'Saldo kurang. Invoice topup dibuat, menunggu pembayaran.';
            $subscription->update(['metadata' => $meta]);

            return ['result' => 'insufficient', 'message' => 'Saldo kurang. Invoice topup dibuat.'];
        }

        if ($outcome['result'] === 'suspended') {
            if ($subscription->server) {
                try {
                    $this->suspension->toggle($subscription->server, true);
                } catch (\Throwable $e) {
                    Log::error('Suspend failed: ' . $e->getMessage());
                }
            }

            return ['result' => 'suspended', 'message' => 'Saldo tidak mencukupi, server disuspend.'];
        }

        return ['result' => 'ok', 'message' => 'Perpanjangan berhasil, saldo terpotong.'];
    }

    /**
     * Extend a subscription period by one month from its current end (or now).
     */
    protected function applyRenewal(BillingSubscription $subscription, BillingInvoice $invoice): void
    {
        $start = $subscription->current_period_end && $subscription->current_period_end->isFuture()
            ? $subscription->current_period_end
            : now();

        $subscription->update([
            'invoice_id' => $invoice->id,
            'status' => 'active',
            'current_period_start' => $start,
            'current_period_end' => $start->copy()->addMonth(),
            'grace_until' => null,
        ]);
    }

    /**
     * Harga perpanjangan berdasarkan snapshot/plan/tier langganan, fallback paket lama.
     */
    public function subscriptionPrice(BillingSubscription $subscription): int
    {
        $plan = $subscription->plan;
        $tier = $subscription->tier;
        if ($plan && $tier) {
            return (int) $tier->base_price + (int) $tier->per_gb_price * (int) $plan->ram_gb;
        }

        return (int) ($subscription->package?->price ?? 0);
    }

    /**
     * Buat invoice perpanjangan manual (pending). User membayar via saldo atau QRIS.
     *
     * @throws DisplayException
     */
    public function createRenewalInvoice(User $user, BillingSubscription $subscription): BillingInvoice
    {
        if ($subscription->user_id !== $user->id) {
            throw new DisplayException('Langganan tidak ditemukan.');
        }
        if ($subscription->status === 'cancelled' || $subscription->status === 'expired') {
            throw new DisplayException('Langganan tidak dapat diperpanjang.');
        }

        $price = $this->subscriptionPrice($subscription);
        $plan = $subscription->plan;
        $tier = $subscription->tier;

        return BillingInvoice::create([
            'user_id' => $user->id,
            'package_id' => $subscription->package_id,
            'tier_id' => $subscription->tier_id,
            'plan_id' => $subscription->plan_id,
            'ram_gb' => $plan?->ram_gb,
            'subscription_id' => $subscription->id,
            'type' => 'renewal',
            'amount' => $price,
            'status' => 'pending',
            'snapshot' => [
                'tier_name' => $tier?->name,
                'ram_gb' => $plan?->ram_gb,
                'base_price' => (int) ($tier?->base_price ?? 0),
                'per_gb_price' => (int) ($tier?->per_gb_price ?? 0),
                'total' => $price,
                'renewal' => true,
            ],
            'idempotency_key' => BillingInvoice::makeIdempotencyKey(),
            'due_at' => now()->addDay(),
        ]);
    }

    /**
     * Process auto-renewals / suspensions for due subscriptions.
     */
    public function processDueSubscriptions(): array
    {
        $stats = ['renewed' => 0, 'suspended' => 0];
        $now = now();

        $expired = BillingSubscription::where('status', 'active')
            ->where('current_period_end', '<', $now)
            ->get();

        foreach ($expired as $sub) {
            // Still waiting for an auto-topup payment to land.
            if ($sub->grace_until && $sub->grace_until->isFuture()) {
                continue;
            }

            if ($sub->auto_renew) {
                $result = $this->renewSubscription($sub);
                if ($result['result'] === 'ok') {
                    $stats['renewed']++;
                } elseif ($result['result'] === 'suspended') {
                    $stats['suspended']++;
                }
                continue;
            }

            $sub->update(['status' => 'suspended', 'last_renew_result' => 'suspended', 'last_renew_at' => $now]);
            if ($sub->server) {
                try {
                    $this->suspension->toggle($sub->server, true);
                } catch (\Throwable $e) {
                    Log::error('Suspend failed: ' . $e->getMessage());
                }
            }
            $stats['suspended']++;
        }

        return $stats;
    }
}

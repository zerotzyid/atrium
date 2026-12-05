<?php

namespace Pterodactyl\Services\Affiliate;

use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\AffiliateCommission;
use Pterodactyl\Models\AffiliateReferral;
use Pterodactyl\Models\BillingInvoice;
use Pterodactyl\Models\User;
use Pterodactyl\Models\UserBalance;
use Pterodactyl\Models\BillingTransaction;

class AffiliateService
{
    /**
     * Get (or create) the referral code for a user.
     */
    public function codeFor(User $user): AffiliateReferral
    {
        return AffiliateReferral::firstOrCreate(
            ['user_id' => $user->id],
            [
                'code' => AffiliateReferral::generateCode(),
                'commission_percent' => (int) config('affiliate.default_percent', 10),
            ]
        );
    }

    /**
     * Resolve a referral code to the referrer user id, or null.
     * Self-referral is not allowed.
     */
    public function resolveCode(?string $code, ?User $buyer): ?int
    {
        if (!$code) {
            return null;
        }

        $row = AffiliateReferral::where('code', strtoupper(trim($code)))->first();
        if (!$row) {
            return null;
        }
        if ($buyer && (int) $row->user_id === (int) $buyer->id) {
            return null;
        }

        return (int) $row->user_id;
    }

    /**
     * Record commission for the referrer whose code was used on a paid
     * package invoice. Idempotent: one commission per invoice.
     */
    public function recordCommission(BillingInvoice $invoice): void
    {
        if ($invoice->type !== 'package' || (int) $invoice->amount <= 0) {
            return;
        }

        $code = $invoice->referral_code ?? null;
        if (!$code) {
            return;
        }

        try {
            $already = AffiliateCommission::where('invoice_id', $invoice->id)->exists();
            if ($already) {
                return;
            }

            $referrer = AffiliateReferral::where('code', strtoupper(trim($code)))->first();
            if (!$referrer || (int) $referrer->user_id === (int) $invoice->user_id) {
                return;
            }

            // "Persen, sekali": commission only on the referred user's first
            // paid package invoice.
            $hasPriorPaid = BillingInvoice::where('user_id', $invoice->user_id)
                ->where('type', 'package')
                ->where('status', 'paid')
                ->where('id', '!=', $invoice->id)
                ->exists();
            if ($hasPriorPaid) {
                return;
            }

            $percent = (int) ($referrer->commission_percent ?: config('affiliate.default_percent', 10));
            $amount = (int) floor($invoice->amount * $percent / 100);
            if ($amount <= 0) {
                return;
            }

            AffiliateCommission::create([
                'user_id' => $referrer->user_id,
                'referred_user_id' => $invoice->user_id,
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'status' => 'approved',
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Affiliate commission failed: ' . $e->getMessage());
        }
    }

    /**
     * Dashboard stats for a referrer.
     */
    public function statsFor(User $user): array
    {
        $referral = $this->codeFor($user);

        return [
            'code' => $referral->code,
            'commission_percent' => (int) $referral->commission_percent,
            'referred_users' => AffiliateCommission::where('user_id', $user->id)
                ->select('referred_user_id')
                ->distinct()
                ->count(),
            'available' => (int) AffiliateCommission::where('user_id', $user->id)->where('status', 'approved')->sum('amount'),
            'paid' => (int) AffiliateCommission::where('user_id', $user->id)->where('status', 'paid')->sum('amount'),
        ];
    }

    public function historyFor(User $user): array
    {
        return AffiliateCommission::where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->all();
    }

    /**
     * Convert approved commission into account balance (idempotent).
     *
     * @return array{paid:int, balance:int}
     */
    public function payout(User $user): array
    {
        $min = (int) config('affiliate.min_payout', 10000);

        return DB::transaction(function () use ($user, $min) {
            $approved = AffiliateCommission::where('user_id', $user->id)
                ->where('status', 'approved')
                ->lockForUpdate()
                ->get();

            $total = (int) $approved->sum('amount');
            if ($total < $min) {
                return ['paid' => 0, 'balance' => $this->balance($user)];
            }

            foreach ($approved as $commission) {
                $commission->update(['status' => 'paid']);
            }

            $balance = UserBalance::firstOrCreate(['user_id' => $user->id], ['balance' => 0]);
            $balance->balance += $total;
            $balance->save();

            BillingTransaction::create([
                'user_id' => $user->id,
                'type' => 'credit',
                'amount' => $total,
                'balance_after' => $balance->balance,
                'description' => 'Payout komisi affiliate',
            ]);

            return ['paid' => $total, 'balance' => (int) $balance->balance];
        });
    }

    protected function balance(User $user): int
    {
        return (int) (UserBalance::where('user_id', $user->id)->value('balance') ?? 0);
    }

    /**
     * Reverse commission when an invoice is refunded/expired after commission
     * was recorded. If already paid out, the balance is debited and a ledger
     * entry is written. Idempotent.
     */
    public function reverseForInvoice(BillingInvoice $invoice): void
    {
        $commission = AffiliateCommission::where('invoice_id', $invoice->id)->first();
        if (!$commission || $commission->status === 'reversed') {
            return;
        }

        DB::transaction(function () use ($commission) {
            $commission = AffiliateCommission::where('id', $commission->id)->lockForUpdate()->first();

            if ($commission->status === 'paid') {
                $balance = UserBalance::firstOrCreate(['user_id' => $commission->user_id], ['balance' => 0]);
                $balance->balance -= (int) $commission->amount;
                $balance->save();

                BillingTransaction::create([
                    'user_id' => $commission->user_id,
                    'type' => 'debit',
                    'amount' => (int) $commission->amount,
                    'balance_after' => (int) $balance->balance,
                    'description' => 'Pembalikan komisi affiliate (refund invoice #' . $commission->invoice_id . ')',
                ]);
            }

            $commission->update(['status' => 'reversed']);
        });
    }
}
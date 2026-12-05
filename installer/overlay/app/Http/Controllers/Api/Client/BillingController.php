<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\BillingInvoice;
use Pterodactyl\Models\BillingPackage;
use Pterodactyl\Models\BillingPlan;
use Pterodactyl\Models\BillingSubscription;
use Pterodactyl\Models\BillingTier;
use Pterodactyl\Models\BillingTransaction;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Billing\BillingService;
use Pterodactyl\Services\Billing\TierBillingService;

class BillingController extends Controller
{
    public function __construct(
        private BillingService $billing,
        private TierBillingService $tierBilling,
    ) {
    }

    public function packages(Request $request): JsonResponse
    {
        $packages = BillingPackage::where('is_active', true)->orderBy('sort_order')->get();
        return response()->json(['data' => $packages]);
    }

    public function tiers(Request $request): JsonResponse
    {
        $tiers = BillingTier::with(['activePlans'])->where('is_active', true)->orderBy('sort_order')->get();

        $data = $tiers->map(function (BillingTier $tier) {
            $plans = $tier->plans->map(function (BillingPlan $plan) use ($tier) {
                return [
                    'id' => $plan->id,
                    'ram_gb' => $plan->ram_gb,
                    'cpu' => $plan->cpu,
                    'disk_gb' => $plan->disk_gb,
                    'databases' => $plan->databases,
                    'backups' => $plan->backups,
                    'price' => $this->tierBilling->priceFor($tier, $plan),
                ];
            })->values();

            return [
                'id' => $tier->id,
                'name' => $tier->name,
                'slug' => $tier->slug,
                'description' => $tier->description,
                'base_price' => $tier->base_price,
                'per_gb_price' => $tier->per_gb_price,
                'features' => $tier->features ?? [],
                'purchase_limit_per_user' => $tier->purchase_limit_per_user,
                'plans' => $plans,
                'starting_price' => $plans->min('price') ?? 0,
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function showTier(Request $request, BillingTier $tier): JsonResponse
    {
        $tier->load('activePlans');
        $plans = $tier->plans->map(function (BillingPlan $plan) use ($tier) {
            return [
                'id' => $plan->id,
                'ram_gb' => $plan->ram_gb,
                'cpu' => $plan->cpu,
                'disk_gb' => $plan->disk_gb,
                'databases' => $plan->databases,
                'backups' => $plan->backups,
                'price' => $this->tierBilling->priceFor($tier, $plan),
            ];
        })->values();

        return response()->json([
            'data' => [
                'id' => $tier->id,
                'name' => $tier->name,
                'slug' => $tier->slug,
                'description' => $tier->description,
                'base_price' => $tier->base_price,
                'per_gb_price' => $tier->per_gb_price,
                'features' => $tier->features ?? [],
                'purchase_limit_per_user' => $tier->purchase_limit_per_user,
                'plans' => $plans,
                'starting_price' => $plans->min('price') ?? 0,
            ],
        ]);
    }

    public function tierEggs(Request $request, BillingTier $tier): JsonResponse
    {
        $eggs = $this->billing->getAvailableEggs()->map(function ($egg) {
            return [
                'id' => $egg->id,
                'name' => $egg->name,
                'nest_id' => $egg->nest_id,
                'startup' => $egg->startup,
                'docker_images' => $egg->docker_images,
                'variables' => $egg->variables->map(function ($v) {
                    return [
                        'name' => $v->name,
                        'env_variable' => $v->env_variable,
                        'default_value' => $v->default_value,
                        'user_viewable' => $v->user_viewable,
                        'user_editable' => $v->user_editable,
                        'rules' => $v->rules,
                    ];
                })->values(),
            ];
        });

        if (!empty($tier->allowed_egg_ids)) {
            $allowed = array_map('intval', (array) $tier->allowed_egg_ids);
            $eggs = $eggs->whereIn('id', $allowed)->values();
        }

        return response()->json(['data' => $eggs]);
    }

    public function createTierInvoice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tier_id' => 'required|integer|exists:billing_tiers,id',
            'plan_id' => 'required|integer|exists:billing_plans,id',
            'node_id' => 'required|integer|exists:nodes,id',
            'egg_id' => 'required|integer|exists:eggs,id',
            'server_name' => 'required|string|max:191',
            'promo_code' => 'nullable|string|max:64',
            'referral_code' => 'nullable|string|max:32',
        ]);

        $user = $request->user();
        $tier = BillingTier::findOrFail($data['tier_id']);
        $plan = BillingPlan::findOrFail($data['plan_id']);

        $invoice = $this->tierBilling->createTierInvoice(
            $user,
            $tier,
            $plan,
            (int) $data['node_id'],
            (int) $data['egg_id'],
            (string) $data['server_name'],
            $data['promo_code'] ?? null,
            $data['referral_code'] ?? null,
        );

        return response()->json(['data' => $invoice], 201);
    }

    public function balance(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json(['balance' => $this->billing->getBalance($user)]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $user = $request->user();
        $invoices = BillingInvoice::with('package')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();
        return response()->json(['data' => $invoices]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $user = $request->user();
        $transactions = BillingTransaction::where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get();
        return response()->json(['data' => $transactions]);
    }

    public function subscriptions(Request $request): JsonResponse
    {
        $user = $request->user();
        $subs = BillingSubscription::with(['package', 'server'])
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();
        return response()->json(['data' => $subs]);
    }

    public function serverSubscription(Request $request, Server $server): JsonResponse
    {
        $user = $request->user();
        $sub = $this->billing->getServerSubscription($user, $server->id);
        return response()->json(['data' => $sub]);
    }

    public function toggleAutoOrder(Request $request, BillingSubscription $subscription): JsonResponse
    {
        $data = $request->validate([
            'auto_renew' => 'required|boolean',
            'auto_topup' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $sub = $this->billing->setAutoOrder(
            $user,
            $subscription,
            (bool) $data['auto_renew'],
            (bool) ($data['auto_topup'] ?? false)
        );

        return response()->json(['data' => $sub]);
    }

    public function renewSubscription(Request $request, BillingSubscription $subscription): JsonResponse
    {
        $user = $request->user();
        if ($subscription->user_id !== $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $invoice = $this->billing->createRenewalInvoice($user, $subscription);

        return response()->json([
            'result' => 'invoice_created',
            'message' => 'Invoice perpanjangan dibuat. Selesaikan pembayaran.',
            'data' => $invoice,
        ], 201);
    }

    public function showInvoice(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $user = $request->user();
        if ($invoice->user_id !== $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if ($request->boolean('prepare_gateway') && in_array($invoice->status, ['pending', 'failed'], true)) {
            $invoice = $this->billing->ensurePixpayzInvoice($invoice);
        }

        $invoice->load('package');
        return response()->json(['data' => $invoice]);
    }

    public function createPackageInvoice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'package_id' => 'required|integer|exists:billing_packages,id',
            'promo_code' => 'nullable|string|max:64',
            'referral_code' => 'nullable|string|max:32',
        ]);

        $user = $request->user();
        $package = BillingPackage::where('is_active', true)->findOrFail($data['package_id']);

        $invoice = $this->billing->createPackageInvoice(
            $user,
            $package,
            $data['promo_code'] ?? null,
            $data['referral_code'] ?? null
        );

        return response()->json(['data' => $invoice], 201);
    }

    public function createTopupInvoice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount' => 'required|integer|min:1000',
        ]);

        $user = $request->user();
        $invoice = $this->billing->createTopupInvoice($user, (int) $data['amount']);

        return response()->json(['data' => $invoice], 201);
    }

    public function payWithBalance(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $user = $request->user();
        if ($invoice->user_id !== $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $invoice = $this->billing->payWithBalance($user, $invoice);
        return response()->json(['data' => $invoice, 'paid' => $invoice->status === 'paid']);
    }

    public function applyPromo(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:64',
        ]);

        $user = $request->user();
        if ($invoice->user_id !== $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $invoice = $this->billing->applyPromoToInvoice($user, $invoice, $data['code']);
        return response()->json(['data' => $invoice]);
    }

    public function cancelInvoice(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $user = $request->user();
        if ($invoice->user_id !== $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $invoice = $this->billing->cancelInvoice($user, $invoice);
        return response()->json(['data' => $invoice]);
    }

    public function verifyInvoice(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $user = $request->user();
        if ($invoice->user_id !== $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $paid = $this->billing->verifyInvoice($invoice);
        $invoice->refresh();

        return response()->json(['paid' => $paid, 'status' => $invoice->status]);
    }

    public function eggs(Request $request): JsonResponse
    {
        $eggs = $this->billing->getAvailableEggs()->map(function ($egg) {
            return [
                'id' => $egg->id,
                'name' => $egg->name,
                'nest_id' => $egg->nest_id,
                'startup' => $egg->startup,
                'docker_images' => $egg->docker_images,
                'variables' => $egg->variables->map(function ($v) {
                    return [
                        'name' => $v->name,
                        'env_variable' => $v->env_variable,
                        'default_value' => $v->default_value,
                        'user_viewable' => $v->user_viewable,
                        'user_editable' => $v->user_editable,
                        'rules' => $v->rules,
                    ];
                })->values(),
            ];
        });

        return response()->json(['data' => $eggs]);
    }

    public function invoiceEggs(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $user = $request->user();
        if ($invoice->user_id !== $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if ($invoice->tier_id) {
            $tier = BillingTier::find($invoice->tier_id);
            if ($tier) {
                return $this->tierEggs($request, $tier);
            }
        }

        return $this->eggs($request);
    }

    public function nodes(Request $request): JsonResponse
    {
        $nodes = $this->billing->getAvailableNodes()->map(function ($node) {
            return [
                'id' => $node->id,
                'name' => $node->name,
                'free_allocations' => $node->free_allocations_count,
            ];
        });

        return response()->json(['data' => $nodes]);
    }

    public function selectNode(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $data = $request->validate(['node_id' => 'required|integer']);

        $user = $request->user();
        $invoice = $this->billing->setInvoiceNode($user, $invoice, (int) $data['node_id']);

        return response()->json(['data' => $invoice]);
    }

    public function selectEgg(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $data = $request->validate(['egg_id' => 'required|integer']);

        $user = $request->user();
        $invoice = $this->billing->setInvoiceEgg($user, $invoice, (int) $data['egg_id']);

        return response()->json(['data' => $invoice]);
    }

    public function provisionStatus(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $user = $request->user();
        if ($invoice->user_id !== $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return response()->json([
            'status' => $invoice->provision_status,
            'server_uuid' => $invoice->server_uuid,
            'error' => $invoice->provision_error,
        ]);
    }

    public function retryProvision(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $user = $request->user();
        $invoice = $this->billing->retryProvisioning($user, $invoice);

        return response()->json([
            'status' => $invoice->provision_status,
            'server_uuid' => $invoice->server_uuid,
            'error' => $invoice->provision_error,
        ]);
    }

    public function validatePromo(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => 'required|string|max:64']);
        $promo = $this->billing->findValidPromo($data['code']);
        if (!$promo) {
            return response()->json(['valid' => false], 404);
        }
        return response()->json(['valid' => true, 'data' => $promo]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $pixpayz = app(\Pterodactyl\Services\Billing\PixpayzService::class);
        if (!$pixpayz->verifyWebhook($request)) {
            return response()->json(['error' => 'Invalid'], 403);
        }

        $payload = $request->all();
        $data = $payload['data'] ?? $payload;

        $event = $request->header('X-Webhook-Event') ?? ($payload['event'] ?? null);
        $providerId = $data['id'] ?? $data['invoice_id'] ?? $data['reference'] ?? $payload['invoice_id'] ?? null;
        $status = strtolower((string) ($data['status'] ?? $payload['status'] ?? ''));

        if ($event === 'deposit.paid') {
            $status = 'paid';
        } elseif ($event === 'deposit.expired') {
            $status = 'expired';
        }

        $invoice = null;
        if ($providerId) {
            $invoice = BillingInvoice::where('provider_invoice_id', $providerId)->first();
        }

        if (!$invoice) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }

        if (in_array($status, ['paid', 'success', 'completed', 'settled'], true)) {
            $this->billing->markPaid($invoice);
            $this->billing->provisionInvoice($invoice);
        } elseif (in_array($status, ['expired', 'failed', 'cancelled'], true)) {
            $invoice->update(['status' => $status]);
        }

        return response()->json(['ok' => true]);
    }
}

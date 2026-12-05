<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\BillingBalanceAdjustment;
use Pterodactyl\Models\BillingInvoice;
use Pterodactyl\Models\BillingPackage;
use Pterodactyl\Models\BillingPlan;
use Pterodactyl\Models\BillingTier;
use Pterodactyl\Models\BillingTierAudit;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\User;
use Pterodactyl\Models\UserBalance;

class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $invoices = BillingInvoice::with('user')->orderByDesc('id')->limit(50)->get();

        $users = $q !== ''
            ? User::query()
                ->where('username', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->limit(10)
                ->get()
            : collect();

        $balances = $users->isNotEmpty()
            ? UserBalance::whereIn('user_id', $users->pluck('id'))->get()->keyBy('user_id')
            : collect();

        $adjustments = BillingBalanceAdjustment::with(['user', 'admin'])->orderByDesc('id')->limit(20)->get();

        return view('admin.billing.index', [
            'packages' => BillingPackage::with(['egg', 'node'])->orderBy('sort_order')->get(),
            'tiers' => BillingTier::withCount(['plans', 'activePlans'])->orderBy('sort_order')->get(),
            'invoices' => $invoices,
            'users' => $users,
            'balances' => $balances,
            'adjustments' => $adjustments,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.billing.create', [
            'eggs' => Egg::orderBy('name')->get(),
            'nodes' => Node::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'egg_id' => 'required|integer|exists:eggs,id',
            'node_id' => 'nullable|integer|exists:nodes,id',
            'memory' => 'required|integer|min:0',
            'swap' => 'required|integer|min:0',
            'disk' => 'required|integer|min:0',
            'io' => 'required|integer|min:0',
            'cpu' => 'required|integer|min:0',
            'threads' => 'nullable|integer|min:0',
            'databases' => 'required|integer|min:0',
            'allocations' => 'required|integer|min:0',
            'backups' => 'required|integer|min:0',
            'price' => 'required|integer|min:0',
            'period' => 'required|string|in:monthly',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'required|integer|min:0',
        ]);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        BillingPackage::create($data);

        return redirect()->route('admin.billing')->with('success', 'Package created.');
    }

    public function edit(BillingPackage $package): View
    {
        return view('admin.billing.edit', [
            'package' => $package,
            'eggs' => Egg::orderBy('name')->get(),
            'nodes' => Node::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, BillingPackage $package)
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'egg_id' => 'required|integer|exists:eggs,id',
            'node_id' => 'nullable|integer|exists:nodes,id',
            'memory' => 'required|integer|min:0',
            'swap' => 'required|integer|min:0',
            'disk' => 'required|integer|min:0',
            'io' => 'required|integer|min:0',
            'cpu' => 'required|integer|min:0',
            'threads' => 'nullable|integer|min:0',
            'databases' => 'required|integer|min:0',
            'allocations' => 'required|integer|min:0',
            'backups' => 'required|integer|min:0',
            'price' => 'required|integer|min:0',
            'period' => 'required|string|in:monthly',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'required|integer|min:0',
        ]);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        $package->update($data);

        return redirect()->route('admin.billing')->with('success', 'Package updated.');
    }

    public function destroy(BillingPackage $package)
    {
        $package->delete();
        return redirect()->route('admin.billing')->with('success', 'Package deleted.');
    }

    public function adjustBalance(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'amount' => 'required|integer',
            'reason' => 'required|string|max:255',
        ]);

        $amount = (int) $data['amount'];
        $userId = (int) $data['user_id'];
        $reason = (string) $data['reason'];

        DB::transaction(function () use ($amount, $userId, $reason) {
            $balance = UserBalance::lockForUpdate()->firstOrCreate(
                ['user_id' => $userId],
                ['balance' => 0]
            );

            $before = (int) $balance->balance;
            $after = $before + $amount;
            $balance->update(['balance' => $after]);

            BillingBalanceAdjustment::create([
                'user_id' => $userId,
                'admin_id' => auth()->id(),
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'reason' => $reason,
            ]);
        });

        return redirect()->route('admin.billing')->with('success', 'Saldo user disesuaikan dan dicatat di log audit.');
    }

    public function showTier(BillingTier $tier): View
    {
        $tier->load(['plans' => fn ($q) => $q->orderBy('ram_gb')]);

        return view('admin.billing.tier', [
            'tier' => $tier,
            'eggs' => Egg::orderBy('name')->get(),
            'audits' => BillingTierAudit::where('tier_id', $tier->id)->orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function storeTier(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string|max:500',
            'base_price' => 'required|integer|min:0',
            'per_gb_price' => 'required|integer|min:0',
            'sort_order' => 'required|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        $slug = \Illuminate\Support\Str::slug($data['name']);
        $base = $slug !== '' ? $slug : 'tier';
        $slug = $base;
        $i = 1;
        while (BillingTier::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        $data['slug'] = $slug;

        $tier = BillingTier::create($data);
        $this->audit($tier->id, null, 'tier.create', null, $tier->toArray());

        return redirect()->route('admin.billing.tier', $tier)->with('success', 'Tier dibuat.');
    }

    public function updateTier(Request $request, BillingTier $tier)
    {
        $before = $tier->toArray();
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string|max:500',
            'base_price' => 'required|integer|min:0',
            'per_gb_price' => 'required|integer|min:0',
            'sort_order' => 'required|integer|min:0',
            'is_active' => 'sometimes|boolean',
            'allowed_egg_ids' => 'nullable|array',
            'purchase_limit_per_user' => 'nullable|integer|min:0',
        ]);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        if (array_key_exists('allowed_egg_ids', $data) && is_array($data['allowed_egg_ids'])) {
            $data['allowed_egg_ids'] = array_values(array_map('intval', $data['allowed_egg_ids']));
        }

        $tier->update($data);
        $this->audit($tier->id, null, 'tier.update', $before, $tier->fresh()->toArray());

        return back()->with('success', 'Tier diperbarui.');
    }

    public function storePlan(Request $request, BillingTier $tier)
    {
        $data = $request->validate([
            'ram_gb' => 'required|integer|min:1|max:256',
            'cpu' => 'required|integer|min:1|max:3200',
            'disk_gb' => 'required|integer|min:1|max:4096',
            'databases' => 'required|integer|min:0|max:100',
            'backups' => 'required|integer|min:0|max:100',
            'swap' => 'nullable|integer|min:0',
            'io' => 'nullable|integer|min:0',
            'allocations' => 'nullable|integer|min:0',
            'threads' => 'nullable|integer|min:0',
        ]);

        if (BillingPlan::where('tier_id', $tier->id)->where('ram_gb', $data['ram_gb'])->exists()) {
            return back()->withErrors(['ram_gb' => 'Plan dengan RAM tersebut sudah ada di tier ini.'])->withInput();
        }

        $data['tier_id'] = $tier->id;
        $data['is_active'] = true;
        $data['swap'] = $data['swap'] ?? 0;
        $data['io'] = $data['io'] ?? 500;
        $data['allocations'] = $data['allocations'] ?? 1;

        $plan = BillingPlan::create($data);
        $this->audit($tier->id, $plan->id, 'plan.create', null, $plan->toArray());

        return back()->with('success', 'Plan ditambahkan.');
    }

    public function updatePlan(Request $request, BillingPlan $plan)
    {
        $before = $plan->toArray();
        $data = $request->validate([
            'ram_gb' => 'required|integer|min:1|max:256',
            'cpu' => 'required|integer|min:1|max:3200',
            'disk_gb' => 'required|integer|min:1|max:4096',
            'databases' => 'required|integer|min:0|max:100',
            'backups' => 'required|integer|min:0|max:100',
            'swap' => 'nullable|integer|min:0',
            'io' => 'nullable|integer|min:0',
            'allocations' => 'nullable|integer|min:0',
            'threads' => 'nullable|integer|min:0',
        ]);

        if (BillingPlan::where('tier_id', $plan->tier_id)->where('ram_gb', $data['ram_gb'])->where('id', '!=', $plan->id)->exists()) {
            return back()->withErrors(['ram_gb' => 'Plan dengan RAM tersebut sudah ada di tier ini.'])->withInput();
        }

        $plan->update($data);
        $this->audit($plan->tier_id, $plan->id, 'plan.update', $before, $plan->fresh()->toArray());

        return back()->with('success', 'Plan diperbarui.');
    }

    public function togglePlan(BillingPlan $plan)
    {
        $before = $plan->toArray();
        $plan->update(['is_active' => !$plan->is_active]);
        $this->audit($plan->tier_id, $plan->id, 'plan.toggle', $before, $plan->fresh()->toArray());

        return back()->with('success', $plan->is_active ? 'Plan diaktifkan.' : 'Plan dinonaktifkan.');
    }

    public function destroyPlan(BillingPlan $plan)
    {
        $used = BillingInvoice::where('plan_id', $plan->id)->exists()
            || BillingSubscription::where('plan_id', $plan->id)->exists();

        if ($used) {
            $plan->update(['is_active' => false]);
            $this->audit($plan->tier_id, $plan->id, 'plan.archive', $plan->toArray(), null);

            return back()->with('success', 'Plan sudah dipakai pesanan, diarsipkan (dinonaktifkan).');
        }

        $tierId = $plan->tier_id;
        $snapshot = $plan->toArray();
        $plan->delete();
        $this->audit($tierId, null, 'plan.delete', $snapshot, null);

        return back()->with('success', 'Plan dihapus.');
    }

    private function audit(?int $tierId, ?int $planId, string $action, ?array $before, ?array $after): void
    {
        BillingTierAudit::create([
            'tier_id' => $tierId,
            'plan_id' => $planId,
            'action' => $action,
            'before' => $before,
            'after' => $after,
            'admin_id' => auth()->id(),
        ]);
    }
}
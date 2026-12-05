<?php

namespace Pterodactyl\Http\Controllers\Base;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\BillingInvoice;
use Pterodactyl\Models\BillingPackage;
use Pterodactyl\Services\Billing\BillingService;

class BillingController extends Controller
{
    public function __construct(private BillingService $billing)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        return view('templates.billing.index', [
            'packages' => BillingPackage::where('is_active', true)->orderBy('sort_order')->get(),
            'invoices' => BillingInvoice::where('user_id', $user->id)->orderByDesc('id')->get(),
            'balance' => $this->billing->getBalance($user),
        ]);
    }

    public function purchase(Request $request)
    {
        $data = $request->validate([
            'package_id' => 'required|integer|exists:billing_packages,id',
            'promo_code' => 'nullable|string|max:64',
        ]);
        $user = $request->user();
        $package = BillingPackage::findOrFail($data['package_id']);
        $invoice = $this->billing->createPackageInvoice($user, $package, $data['promo_code'] ?? null);

        if ($invoice->payment_url) {
            return redirect()->away($invoice->payment_url);
        }
        return redirect()->route('billing.index')->with('success', 'Invoice created.');
    }

    public function topup(Request $request)
    {
        $data = $request->validate(['amount' => 'required|integer|min:1000']);
        $user = $request->user();
        $invoice = $this->billing->createTopupInvoice($user, (int) $data['amount']);
        if ($invoice->payment_url) {
            return redirect()->away($invoice->payment_url);
        }
        return redirect()->route('billing.index')->with('success', 'Invoice created.');
    }

    public function show(Request $request, BillingInvoice $invoice)
    {
        $user = $request->user();
        if ($invoice->user_id !== $user->id) {
            abort(403);
        }
        $this->billing->verifyInvoice($invoice);
        $invoice->refresh();
        return view('templates.billing.invoice', ['invoice' => $invoice]);
    }

    public function verify(Request $request, BillingInvoice $invoice)
    {
        $user = $request->user();
        if ($invoice->user_id !== $user->id) {
            abort(403);
        }
        $this->billing->verifyInvoice($invoice);
        return redirect()->route('billing.invoice', $invoice)->with('success', 'Verified.');
    }
}
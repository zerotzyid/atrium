<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\AffiliateCommission;
use Pterodactyl\Models\AffiliateReferral;
use Pterodactyl\Models\Reseller;

class AffiliateController extends Controller
{
    public function index(): View
    {
        return view('admin.affiliate.index', [
            'commissions' => AffiliateCommission::with(['user', 'referredUser'])->orderByDesc('id')->limit(100)->get(),
            'referrals' => AffiliateReferral::with('user')->orderByDesc('id')->limit(100)->get(),
            'resellers' => Reseller::with('user')->orderByDesc('id')->get(),
        ]);
    }

    public function approve(AffiliateCommission $commission)
    {
        $commission->update(['status' => 'approved']);

        return redirect()->route('admin.affiliate')->with('success', 'Komisi disetujui.');
    }

    public function reject(AffiliateCommission $commission)
    {
        $commission->update(['status' => 'rejected']);

        return redirect()->route('admin.affiliate')->with('success', 'Komisi ditolak.');
    }

    public function addReseller(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'wholesale_percent' => 'required|integer|min:0|max:100',
        ]);

        Reseller::updateOrCreate(
            ['user_id' => $data['user_id']],
            ['wholesale_percent' => $data['wholesale_percent']]
        );

        return redirect()->route('admin.affiliate')->with('success', 'Reseller disimpan.');
    }
}
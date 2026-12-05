<?php

namespace Pterodactyl\Http\Controllers\Base;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\License\LicenseService;
use Pterodactyl\Services\Licensing\LicenseService as LicensingService;

class LicenseController extends Controller
{
    /**
     * Public license activation page. Always reachable while the panel is locked.
     */
    public function index(): View
    {
        $svc = new LicenseService();
        $result = $svc->validate();
        $hasKey = (string) ($svc->key() ?? '') !== '';

        return view('license.page', [
            'reason' => $hasKey ? $result['reason'] : 'missing',
            'enabled' => (bool) config('license.enabled'),
        ]);
    }

    /**
     * Validate and persist a license token, then unlock the panel.
     */
    public function activate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => 'required|string|max:8000',
        ]);

        $key = trim((string) $data['key']);

        // Test the candidate token without persisting it first.
        config(['license.key' => $key]);
        $result = (new LicenseService())->validate();

        if (!$result['valid']) {
            return redirect()->route('license.page')
                ->with('error', 'Token lisensi tidak valid (' . $result['reason'] . ').');
        }

        DB::table('settings')->updateOrInsert(
            ['key' => 'settings::license:key'],
            ['value' => $key]
        );

        // Keep the admin-facing license record in sync.
        try {
            app(LicensingService::class)->register($key);
        } catch (\Throwable $e) {
            // non-fatal
        }

        return redirect()->route('index')->with('success', 'Lisensi berhasil diaktifkan.');
    }
}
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
        $status = $svc->status();

        return view('license.page', [
            'reason' => $status['has_key'] ? $result['reason'] : 'missing',
            'enabled' => (bool) config('license.enabled'),
            'domain' => $svc->currentDomain(),
            'server' => (bool) config('license.server'),
            'status' => $status,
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
        $domain = (new LicenseService())->currentDomain();

        // Test the candidate token without persisting it first (offline format/signature/domain).
        config(['license.key' => $key]);
        $result = (new LicenseService())->validate();

        if (!$result['valid']) {
            return redirect()->route('license.page')
                ->with('error', 'Token lisensi tidak valid (' . $result['reason'] . ').');
        }

        // Online activation (hybrid). Reject only when the server explicitly says invalid.
        $activation = (new LicenseService())->activate($key, $domain);
        if (!$activation['valid'] && $activation['reason'] !== 'offline') {
            return redirect()->route('license.page')
                ->with('error', 'Aktivasi online gagal (' . $activation['reason'] . ').');
        }

        DB::table('settings')->updateOrInsert(
            ['key' => 'settings::license:key'],
            ['value' => $key]
        );

        // Audit perubahan lisensi (append ringkas).
        try {
            $audit = DB::table('settings')->where('key', 'license:audit')->value('value');
            $rows = is_string($audit) && $audit !== '' ? (json_decode($audit, true) ?: []) : [];
            $rows[] = [
                'at' => now()->toIso8601String(),
                'domain' => $domain,
                'action' => 'activate',
                'reason' => $activation['reason'],
            ];
            DB::table('settings')->updateOrInsert(
                ['key' => 'license:audit'],
                ['value' => json_encode(array_slice($rows, -50))]
            );
        } catch (\Throwable $e) {
            // non-fatal
        }

        // Keep the admin-facing license record in sync.
        try {
            app(LicensingService::class)->register($key);
        } catch (\Throwable $e) {
            // non-fatal
        }

        return redirect()->route('index')->with('success', 'Lisensi berhasil diaktifkan.');
    }
}
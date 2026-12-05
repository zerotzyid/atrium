<?php

namespace Pterodactyl\Http\Controllers\Base;

use Illuminate\Http\JsonResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\BillingPackage;

class PublicController extends Controller
{
    /**
     * Public list of active billing packages for the landing page. No auth required.
     */
    public function packages(): JsonResponse
    {
        $packages = BillingPackage::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get([
                'id',
                'name',
                'description',
                'price',
                'period',
                'memory',
                'cpu',
                'disk',
                'allocations',
                'backups',
            ]);

        return response()->json(['data' => $packages]);
    }

    /**
     * Public site content (panel name) for the landing page. The panel name
     * automatically follows the name configured in the panel settings.
     */
    public function content(): JsonResponse
    {
        return response()->json([
            'data' => [
                'name' => config('app.name'),
            ],
        ]);
    }

    /**
     * Public license status. The SPA redirects to /lisensi when not licensed.
     */
    public function license(): JsonResponse
    {
        $svc = new \Pterodactyl\Services\License\LicenseService();
        $result = $svc->validate();
        $hasKey = (string) ($svc->key() ?? '') !== '';
        $enabled = (bool) config('license.enabled');
        $licensed = $enabled && $hasKey && $result['valid'];

        return response()->json([
            'data' => [
                'enabled' => $enabled,
                'licensed' => $licensed,
                'reason' => $hasKey ? $result['reason'] : 'missing',
            ],
        ]);
    }
}
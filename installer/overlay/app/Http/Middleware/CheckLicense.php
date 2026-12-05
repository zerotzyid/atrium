<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pterodactyl\Services\License\LicenseService;

class CheckLicense
{
    /**
     * Paths that must always remain reachable while the panel is locked.
     * Only the license page, public license status, and static assets.
     */
    protected array $publicPrefixes = [
        'lisensi',
        'api/public',
        'api/client/billing/webhook',
        'locales/locale.json',
        'assets',
        'favicons',
        'robots.txt',
        'sitemap.xml',
    ];

    public function __construct(private LicenseService $license)
    {
    }

    public function handle(Request $request, Closure $next): mixed
    {
        if (!config('license.enabled')) {
            return $next($request);
        }

        $path = trim($request->getPathInfo(), '/');

        foreach ($this->publicPrefixes as $prefix) {
            if ($prefix === '') {
                if ($path === '') {
                    return $next($request);
                }
                continue;
            }

            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return $next($request);
            }
        }

        $result = $this->license->validate();
        $hasKey = (string) ($this->license->key() ?? '') !== '';

        // Locked when the token is missing, or present but invalid.
        if (!$hasKey || !$result['valid']) {
            if ($request->expectsJson() || $request->isJson() || str_starts_with($path, 'api/')) {
                return response()->json([
                    'error' => 'Lisensi tidak aktif.',
                    'reason' => $hasKey ? $result['reason'] : 'missing',
                ], 403);
            }

            return redirect()->route('license.page');
        }

        return $next($request);
    }
}
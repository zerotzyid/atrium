<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Base;
use Pterodactyl\Http\Middleware\RequireTwoFactorAuthentication;

Route::get('/', [Base\IndexController::class, 'index'])->name('index')->fallback();
Route::get('/account', [Base\IndexController::class, 'index'])
    ->withoutMiddleware(RequireTwoFactorAuthentication::class)
    ->name('account');

Route::post('/billing/webhook/pixpayz', [\Pterodactyl\Http\Controllers\Api\Client\BillingController::class, 'webhook'])
    ->withoutMiddleware(['auth.session', RequireTwoFactorAuthentication::class])
    ->name('billing.webhook.pixpayz');

Route::get('/locales/locale.json', Base\LocaleController::class)
    ->withoutMiddleware(['auth', RequireTwoFactorAuthentication::class])
    ->where('namespace', '.*');

// Public landing data (no auth) — active billing packages.
Route::get('/api/public/packages', [Base\PublicController::class, 'packages']);

// Public landing content (panel name, about, TOS, privacy policy).
Route::get('/api/public/content', [Base\PublicController::class, 'content']);

// Public license status (used by the SPA to redirect to /lisensi when locked).
Route::get('/api/public/license', [Base\PublicController::class, 'license']);

// License activation page (always reachable while the panel is locked).
Route::get('/lisensi', [Base\LicenseController::class, 'index'])->name('license.page');
Route::post('/lisensi', [Base\LicenseController::class, 'activate'])->name('license.activate');

// Billing pages are handled by the React SPA. Webhook stays server-side.

// Public SEO endpoints (indexable).
Route::get('/sitemap.xml', [Base\SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [Base\RobotsController::class, 'index'])->name('robots');

Route::get('/{react}', [Base\IndexController::class, 'index'])
    ->where('react', '^(?!(\/)?(api|auth|admin|daemon)).+');

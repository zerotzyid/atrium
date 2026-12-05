<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Theme\ThemeTokenService;
use Pterodactyl\Services\Licensing\LicenseService;

class ThemeController extends Controller
{
    public function __construct(
        private ThemeTokenService $tokens,
        private LicenseService $license,
        private \Pterodactyl\Services\Telegram\TelegramService $telegram,
    ) {
    }

    public function index(): View
    {
        return view('admin.theme.index', [
            'license' => $this->license->current(),
            'isLicensed' => $this->license->isLicensed(),
            'tokens' => $this->tokens->tokens('dark'),
            'lightTokens' => $this->tokens->tokens('light'),
            'brandName' => $this->tokens->brandName(),
            'brandLogo' => $this->tokens->brandLogo(),
            'brandFavicon' => $this->tokens->brandFavicon(),
            'brandBackground' => $this->tokens->brandBackground(),
            'defaultMode' => $this->tokens->defaultMode(),
            'pixpayzApiKey' => $this->tokens->pixpayzApiKey(),
            'pixpayzBaseUrl' => $this->tokens->pixpayzBaseUrl(),
            'webhookUrl' => url('/billing/webhook/pixpayz'),
            'daemonLabel' => $this->tokens->getSetting('daemon:label', 'atrium-core'),
            'defaultTheme' => $this->tokens->getSetting('user:default_theme', 'system'),
            'defaultDensity' => $this->tokens->getSetting('user:default_density', 'comfortable'),
            'accent' => $this->tokens->getSetting('user:accent', '#f4f4f5'),
            'telegramHasToken' => $this->telegram->token() !== '',
            'telegramChatId' => $this->tokens->getSetting('telegram:test_chat', ''),
            'telegramTemplates' => config('telegram.templates'),
        ]);
    }

    public function registerLicense(Request $request)
    {
        $data = $request->validate([
            'key' => 'required|string|max:191',
        ]);

        $license = $this->license->register($data['key']);
        $this->license->validate($license);

        return redirect()->route('admin.theme')->with('success', 'License registered.');
    }

    public function validateLicense()
    {
        $this->license->validate();

        return redirect()->route('admin.theme')->with('success', 'License validated.');
    }

    public function updateBranding(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'logo' => 'nullable|string|max:500',
            'favicon' => 'nullable|string|max:500',
            'background' => 'nullable|string|max:500',
            'default_mode' => 'required|in:dark,light',
        ]);

        $this->tokens->setBranding(
            $data['name'],
            $data['logo'] ?: null,
            $data['favicon'] ?: null,
            $data['background'] ?: null,
            $data['default_mode']
        );

        return redirect()->route('admin.theme')->with('success', 'Branding updated.');
    }

    public function updatePixpayz(Request $request)
    {
        $data = $request->validate([
            'api_key' => 'nullable|string|max:255',
            'base_url' => 'nullable|string|max:255',
        ]);

        $this->tokens->setSetting('pixpayz:api_key', $data['api_key'] ?: null);
        $this->tokens->setSetting('pixpayz:base_url', $data['base_url'] ?: null);

        return redirect()->route('admin.theme')->with('success', 'Pixpayz settings updated.');
    }

    public function updatePreferences(Request $request)
    {
        $data = $request->validate([
            'daemon_label' => 'required|string|max:32|regex:/^[A-Za-z0-9 ._-]+$/',
            'default_theme' => 'required|in:system,dark,light',
            'default_density' => 'required|in:comfortable,compact,dense',
            'accent' => 'required|string|max:32',
        ]);

        $this->tokens->setSetting('daemon:label', $data['daemon_label']);
        $this->tokens->setSetting('user:default_theme', $data['default_theme']);
        $this->tokens->setSetting('user:default_density', $data['default_density']);
        $this->tokens->setSetting('user:accent', $data['accent']);

        return redirect()->route('admin.theme')->with('success', 'Preferensi diperbarui.');
    }

    public function updateTelegram(Request $request)
    {
        $data = $request->validate([
            'bot_token' => 'nullable|string|max:255',
            'test_chat' => 'nullable|string|max:64',
            'templates' => 'nullable|array',
            'templates.*' => 'nullable|string|max:2000',
        ]);

        if ($data['bot_token'] !== null && trim((string) $data['bot_token']) !== '') {
            $this->telegram->setToken($data['bot_token']);
        }
        $this->tokens->setSetting('telegram:test_chat', $data['test_chat'] ?: null);

        foreach ((array) ($data['templates'] ?? []) as $event => $tpl) {
            if (in_array($event, config('telegram.events'), true)) {
                $this->telegram->setTemplate($event, $tpl);
            }
        }

        return redirect()->route('admin.theme')->with('success', 'Pengaturan Telegram diperbarui.');
    }

    public function testTelegram(Request $request)
    {
        $data = $request->validate([
            'chat_id' => 'required|string|max:64',
        ]);

        $this->telegram->sendTest($data['chat_id']);

        return redirect()->route('admin.theme')->with('success', 'Tes Telegram diantrekan.');
    }

    public function updateTokens(Request $request)
    {
        $data = $request->validate([
            'mode' => 'required|in:dark,light',
            'tokens' => 'required|array',
            'tokens.*' => 'nullable|string|max:255',
        ]);

        foreach ($data['tokens'] as $var => $value) {
            $var = trim((string) $var);
            if ($var === '' || $value === null || $value === '') {
                continue;
            }
            $this->tokens->setToken($data['mode'], $var, $value);
        }

        return redirect()->route('admin.theme')->with('success', 'Tokens updated.');
    }
}
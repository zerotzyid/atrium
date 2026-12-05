<?php

namespace Pterodactyl\Services\Telegram;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Jobs\SendTelegram;
use Pterodactyl\Models\TelegramSubscription;
use Pterodactyl\Services\Theme\ThemeTokenService;

class TelegramService
{
    public function __construct(private ThemeTokenService $tokens)
    {
    }

    /**
     * Decrypt and return the bot token, or empty string when unset.
     */
    public function token(): string
    {
        $enc = (string) $this->tokens->getSetting('telegram:bot_token', '');
        if ($enc === '') {
            return '';
        }

        try {
            return (string) Crypt::decrypt($enc);
        } catch (\Throwable $e) {
            return '';
        }
    }

    public function setToken(?string $token): void
    {
        $token = $token ? trim($token) : '';
        $this->tokens->setSetting('telegram:bot_token', $token === '' ? null : Crypt::encrypt($token));
    }

    public function setTemplate(string $event, ?string $template): void
    {
        $this->tokens->setSetting('telegram:template:' . $event, $template ?: null);
    }

    public function template(string $event): string
    {
        $custom = (string) $this->tokens->getSetting('telegram:template:' . $event, '');
        if ($custom !== '') {
            return $custom;
        }

        return (string) config('telegram.templates.' . $event, '');
    }

    /**
     * Queue a notification for all subscriptions of a user that opted into $event.
     * Never throws: failures must not affect the main flow.
     */
    public function notify(int $userId, string $event, array $vars = []): void
    {
        try {
            $subs = TelegramSubscription::where('user_id', $userId)->get();
            if ($subs->isEmpty()) {
                return;
            }

            $text = $this->render($this->template($event), $vars);

            foreach ($subs as $sub) {
                $events = (array) ($sub->events ?? []);
                if (!in_array($event, $events, true)) {
                    continue;
                }
                SendTelegram::dispatch((string) $sub->chat_id, $text);
            }
        } catch (\Throwable $e) {
            Log::notice('Telegram notify skipped: ' . $e->getMessage());
        }
    }

    public function render(string $template, array $vars): string
    {
        $replace = [];
        foreach ($vars as $k => $v) {
            $replace['{' . $k . '}'] = (string) $v;
        }
        $replace['{panel}'] = (string) config('app.name');

        return strtr($template, $replace);
    }

    public function sendTest(string $chatId): void
    {
        SendTelegram::dispatch($chatId, 'Tes notifikasi dari panel.');
    }
}
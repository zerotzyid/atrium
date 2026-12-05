<?php

namespace Pterodactyl\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendTelegram implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(private string $chatId, private string $text)
    {
    }

    /**
     * Retry with exponential backoff (seconds).
     */
    public function backoff(): array
    {
        return [10, 30, 60, 300, 600];
    }

    public function handle(): void
    {
        $token = (string) config('telegram.bot_token');
        if ($token === '') {
            return;
        }

        $response = Http::timeout(10)->post(rtrim((string) config('telegram.api'), '/') . "/bot{$token}/sendMessage", [
            'chat_id' => $this->chatId,
            'text' => $this->text,
        ]);

        if (!$response->successful()) {
            Log::warning('Telegram send failed: ' . $response->body());
            throw new \RuntimeException('Telegram send failed.');
        }
    }
}
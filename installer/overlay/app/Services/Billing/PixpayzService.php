<?php

namespace Pterodactyl\Services\Billing;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PixpayzService
{
    protected string $baseUrl;
    protected ?string $apiKey;

    public function __construct()
    {
        try {
            $tokens = app(\Pterodactyl\Services\Theme\ThemeTokenService::class);
            $this->baseUrl = rtrim((string) $tokens->pixpayzBaseUrl(), '/');
            $this->apiKey = $tokens->pixpayzApiKey();
        } catch (\Throwable $e) {
            $this->baseUrl = rtrim((string) config('pixpayz.base_url'), '/');
            $this->apiKey = config('pixpayz.api_key');
        }
    }

    /**
     * Create an invoice on Pixpayz.
     *
     * @return array{success:bool, invoice_id:?string, payment_url:?string, qris_image:?string, qr_string:?string, status:?string, expired_at:?string, total:?int, error:?string, raw:array}
     */
    public function createInvoice(array $payload): array
    {
        $amount = (int) ($payload['amount'] ?? 0);

        if (empty($this->apiKey) || empty($this->baseUrl)) {
            return [
                'success' => false,
                'invoice_id' => null,
                'payment_url' => null,
                'qris_image' => null,
                'qr_string' => null,
                'status' => null,
                'expired_at' => null,
                'total' => $amount,
                'error' => 'Konfigurasi Pixpayz (base URL / API key) belum diisi oleh admin.',
                'raw' => [],
            ];
        }

        try {
            $response = Http::timeout(15)
                ->retry(2, 300, null, false)
                ->get($this->baseUrl . config('pixpayz.create_invoice_path'), [
                    'apikey' => $this->apiKey,
                    'amount' => $amount,
                ]);

            $json = $response->json() ?: [];
            $data = is_array($json['data'] ?? null) ? $json['data'] : $json;

            $invoiceId = $data['invoice_id'] ?? $data['id'] ?? $data['reference'] ?? $json['invoice_id'] ?? null;
            $paymentUrl = $data['payment_link'] ?? $data['payment_url'] ?? $json['payment_link'] ?? $json['payment_url'] ?? null;
            $qrisImage = $data['qris_image'] ?? $data['qr_image'] ?? $data['qr_url'] ?? $json['qris_image'] ?? null;
            $qrString = $data['qr_string'] ?? $data['qris_string'] ?? $json['qr_string'] ?? null;
            $expiredAt = $data['expired_at'] ?? $json['expired_at'] ?? null;
            $status = $data['status'] ?? $json['status'] ?? null;
            $ok = (bool) ($json['success'] ?? ($response->successful() && !empty($invoiceId)));
            $error = !$ok ? ($json['message'] ?? $json['error'] ?? 'Gagal membuat tagihan di Pixpayz.') : null;

            Log::info('Pixpayz createInvoice response', [
                'http_status' => $response->status(),
                'success' => $ok,
                'provider_invoice_id' => $invoiceId,
                'gateway_status' => $status,
            ]);

            return [
                'success' => $ok,
                'invoice_id' => $invoiceId ? (string) $invoiceId : null,
                'payment_url' => $paymentUrl,
                'qris_image' => $qrisImage,
                'qr_string' => $qrString,
                'status' => $status,
                'expired_at' => $expiredAt,
                'total' => isset($data['total']) ? (int) $data['total'] : $amount,
                'error' => $error,
                'raw' => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('Pixpayz createInvoice failed: ' . $e->getMessage());
            return [
                'success' => false,
                'invoice_id' => null,
                'payment_url' => null,
                'qris_image' => null,
                'qr_string' => null,
                'status' => null,
                'expired_at' => null,
                'total' => $amount,
                'error' => 'Koneksi ke Pixpayz gagal: ' . $e->getMessage(),
                'raw' => ['error' => $e->getMessage()],
            ];
        }
    }

    /**
     * Check invoice status on Pixpayz.
     *
     * @return array{success:bool, status:?string, total:?int, completed_at:?string, raw:array}
     */
    public function checkInvoice(string $invoiceId): array
    {
        if (empty($this->apiKey) || empty($this->baseUrl)) {
            return ['success' => false, 'status' => null, 'total' => null, 'completed_at' => null, 'raw' => ['error' => 'Pixpayz not configured']];
        }

        try {
            $response = Http::timeout(15)
                ->retry(2, 300, null, false)
                ->get($this->baseUrl . config('pixpayz.check_invoice_path'), [
                    'apikey' => $this->apiKey,
                    'id' => $invoiceId,
                ]);

            $json = $response->json() ?: [];
            $data = is_array($json['data'] ?? null) ? $json['data'] : $json;
            $gatewayStatus = $data['status'] ?? $json['status'] ?? null;

            Log::info('Pixpayz checkInvoice response', [
                'http_status' => $response->status(),
                'provider_invoice_id' => $invoiceId,
                'gateway_status' => $gatewayStatus,
            ]);

            return [
                'success' => $response->successful(),
                'status' => $gatewayStatus,
                'total' => isset($data['total']) ? (int) $data['total'] : null,
                'completed_at' => $data['completed_at'] ?? $json['completed_at'] ?? null,
                'raw' => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('Pixpayz checkInvoice failed: ' . $e->getMessage());
            return ['success' => false, 'status' => null, 'total' => null, 'completed_at' => null, 'raw' => ['error' => $e->getMessage()]];
        }
    }

    /**
     * Webhook verification. Pixpayz docs do not specify a signature, so accept.
     */
    public function verifyWebhook(\Illuminate\Http\Request $request): bool
    {
        return true;
    }
}

<?php

namespace Pterodactyl\Services\License;

class LicenseService
{
    /**
     * Per-request memoized validation result.
     */
    protected ?array $result = null;

    /**
     * Resolve the license token. Prefer the database setting (always fresh,
     * avoids stale config cache), then config, then env.
     */
    public function key(): ?string
    {
        try {
            $db = \Illuminate\Support\Facades\DB::table('settings')
                ->where('key', 'settings::license:key')
                ->value('value');
            if (is_string($db) && trim($db) !== '') {
                return trim($db);
            }
        } catch (\Throwable $e) {
            // DB not ready — fall through.
        }

        $key = config('license.key');
        if (is_string($key) && trim($key) !== '') {
            return trim($key);
        }

        $env = env('LICENSE_KEY');

        return is_string($env) && trim($env) !== '' ? trim($env) : null;
    }

    /**
     * Validate the current license token.
     *
     * @return array{valid: bool, reason: string, payload: ?array}
     */
    public function validate(): array
    {
        if ($this->result !== null) {
            return $this->result;
        }

        if (!config('license.enabled')) {
            return $this->result = ['valid' => true, 'reason' => 'disabled', 'payload' => null];
        }

        // Priority: explicit license.secret (env) → theme.license.secret (embedded, server-side) → env fallback.
        $secret = (string) (config('license.secret') ?: config('theme.license.secret') ?: env('LICENSE_SECRET'));
        if ($secret === '') {
            // Not configured yet — do not lock the panel out.
            return $this->result = ['valid' => true, 'reason' => 'unconfigured', 'payload' => null];
        }

        $token = (string) ($this->key() ?? '');
        // Tolerate tokens pasted with spaces/newlines (e.g. wrapped in a textarea).
        $token = preg_replace('/\s+/', '', $token);
        if ($token === '') {
            // No token installed yet — allow access (license not activated). Paste a key in
            // Admin > Settings to enforce; an invalid/expired key will then block access.
            return $this->result = ['valid' => true, 'reason' => 'missing', 'payload' => null];
        }

        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return $this->result = ['valid' => false, 'reason' => 'format', 'payload' => null];
        }

        [$payload, $signature] = $parts;

        if (!hash_equals($this->sign($payload, $secret), $signature)) {
            return $this->result = ['valid' => false, 'reason' => 'signature', 'payload' => null];
        }

        $data = json_decode($this->b64urlDecode($payload), true);
        if (!is_array($data)) {
            return $this->result = ['valid' => false, 'reason' => 'payload', 'payload' => null];
        }

        $exp = (int) ($data['exp'] ?? 0);
        if ($exp > 0 && $exp < time()) {
            return $this->result = ['valid' => false, 'reason' => 'expired', 'payload' => $data];
        }

        $subject = config('license.subject');
        if ($subject && isset($data['sub']) && $data['sub'] !== $subject) {
            return $this->result = ['valid' => false, 'reason' => 'subject', 'payload' => $data];
        }

        return $this->result = ['valid' => true, 'reason' => 'ok', 'payload' => $data];
    }

    public function isValid(): bool
    {
        return (bool) $this->validate()['valid'];
    }

    protected function sign(string $payload, string $secret): string
    {
        return $this->b64urlEncode(hash_hmac('sha256', $payload, $secret, true));
    }

    protected function b64urlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    protected function b64urlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/')) ?: '';
    }
}
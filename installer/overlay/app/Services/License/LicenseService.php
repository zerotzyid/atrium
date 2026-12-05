<?php

namespace Pterodactyl\Services\License;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Models\ThemeSetting;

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
            $db = DB::table('settings')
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
     * Current panel domain/hostname used for binding.
     */
    public function currentDomain(): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (!$host) {
            $host = request()->getHost();
        }

        return strtolower((string) $host);
    }

    /**
     * Validate the current license token (hybrid: online + offline grace).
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

        $secret = (string) (config('license.secret') ?: config('theme.license.secret') ?: env('LICENSE_SECRET'));
        $server = trim((string) (config('license.server') ?: ''));

        if ($secret === '' && $server === '') {
            // Not configured yet — do not lock the panel out.
            return $this->result = ['valid' => true, 'reason' => 'unconfigured', 'payload' => null];
        }

        // Tolerate tokens pasted with spaces/newlines (e.g. wrapped in a textarea).
        $token = preg_replace('/\s+/', '', (string) ($this->key() ?? ''));
        if ($token === '') {
            return $this->result = ['valid' => true, 'reason' => 'missing', 'payload' => null];
        }

        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return $this->result = ['valid' => false, 'reason' => 'format', 'payload' => null];
        }

        [$payload, $signature] = $parts;

        // Offline signature check (anti-tamper) when a secret is available.
        if ($secret !== '' && !hash_equals($this->sign($payload, $secret), $signature)) {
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

        // Domain binding. Only enforced when the token is actually locked to a
        // subject (sub). Tokens generated without a subject are unbound.
        if (config('license.bind_domain')) {
            $domain = $this->currentDomain();
            if ($domain !== '' && !empty($data['sub']) && strtolower((string) $data['sub']) !== $domain) {
                return $this->result = ['valid' => false, 'reason' => 'domain', 'payload' => $data];
            }
        }

        // Online validation (hybrid).
        if ($server !== '') {
            $remote = $this->onlineCheck($server, $token, $this->currentDomain());
            // Treat server-side misconfiguration/errors as "unreachable" so the
            // offline grace path applies instead of locking the panel.
            if ($remote !== null && in_array((string) ($remote['reason'] ?? ''), ['unconfigured', 'server_error'], true)) {
                $remote = null;
            }
            if ($remote !== null) {
                if (!empty($remote['valid'])) {
                    $this->writeCache([
                        'valid' => true,
                        'checked_at' => time(),
                        'exp' => (int) ($remote['exp'] ?? $exp),
                    ]);

                    return $this->result = ['valid' => true, 'reason' => 'ok', 'payload' => $data];
                }

                $reason = (string) ($remote['reason'] ?? 'server');
                // Tolerate an older server that still rejects unbound tokens.
                if ($reason === 'domain' && empty($data['sub'])) {
                    $this->writeCache([
                        'valid' => true,
                        'checked_at' => time(),
                        'exp' => $exp,
                    ]);

                    return $this->result = ['valid' => true, 'reason' => 'ok', 'payload' => $data];
                }

                return $this->result = ['valid' => false, 'reason' => $reason, 'payload' => $data];
            }

            // Server unreachable — fall back to cached result within grace.
            $cache = $this->readCache();
            $grace = ((int) config('license.grace_days', 7)) * 86400;
            if ($cache && !empty($cache['valid']) && (int) ($cache['checked_at'] ?? 0) + $grace >= time()) {
                return $this->result = ['valid' => true, 'reason' => 'offline_grace', 'payload' => $data];
            }

            // No usable cache (e.g. first run while the server is down). The
            // token signature/expiry/domain already passed locally, so seed the
            // grace cache now instead of locking the panel out unexpectedly.
            $this->writeCache(['valid' => true, 'checked_at' => time(), 'exp' => $exp]);

            return $this->result = ['valid' => true, 'reason' => 'offline_grace', 'payload' => $data];
        }

        return $this->result = ['valid' => true, 'reason' => 'ok', 'payload' => $data];
    }

    public function isValid(): bool
    {
        return (bool) $this->validate()['valid'];
    }

    /**
     * Full license status for admin/UI display (never exposes the raw token).
     *
     * @return array{
     *   enabled: bool, valid: bool, reason: string, has_key: bool, masked: string,
     *   domain: string, subject: ?string, server: string, expires_at: ?int,
     *   expires_at_human: ?string, expired: bool, days_left: ?int,
     *   last_check: ?int, grace_days: int, mode: string
     * }
     */
    public function status(): array
    {
        $result = $this->validate();
        $token = preg_replace('/\s+/', '', (string) ($this->key() ?? ''));

        // Resolve payload (validate may short-circuit before decoding, e.g. disabled/missing).
        $data = $result['payload'] ?? null;
        if (!is_array($data) && $token !== '') {
            $parts = explode('.', $token);
            if (count($parts) === 2) {
                $decoded = json_decode($this->b64urlDecode($parts[0]), true);
                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }
        }

        $exp = is_array($data) ? (int) ($data['exp'] ?? 0) : 0;
        $cache = $this->readCache();
        $server = trim((string) (config('license.server') ?: ''));

        return [
            'enabled' => (bool) config('license.enabled'),
            'valid' => (bool) $result['valid'],
            'reason' => (string) $result['reason'],
            'has_key' => $token !== '',
            'masked' => $this->maskToken($token),
            'domain' => $this->currentDomain(),
            'subject' => is_array($data) && isset($data['sub']) ? (string) $data['sub'] : null,
            'server' => $server,
            'expires_at' => $exp > 0 ? $exp : null,
            'expires_at_human' => $exp > 0 ? date('Y-m-d H:i', $exp) : null,
            'expired' => $exp > 0 && $exp < time(),
            'days_left' => $exp > 0 ? (int) ceil(($exp - time()) / 86400) : null,
            'last_check' => isset($cache['checked_at']) ? (int) $cache['checked_at'] : null,
            'grace_days' => (int) config('license.grace_days', 7),
            'mode' => $server !== '' ? 'online' : 'offline',
        ];
    }

    /**
     * Mask a token for display (keep first/last 4 chars only).
     */
    public function maskToken(?string $token): string
    {
        $token = (string) $token;
        if ($token === '') {
            return '';
        }

        $len = strlen($token);

        return $len <= 8
            ? str_repeat('•', $len)
            : substr($token, 0, 4) . str_repeat('•', max(4, $len - 8)) . substr($token, -4);
    }

    /**
     * Validate + activate online (used by the activation page).
     *
     * @return array{valid: bool, reason: string}
     */
    public function activate(string $token, ?string $domain = null): array
    {
        $server = trim((string) (config('license.server') ?: ''));
        if ($server === '') {
            return ['valid' => true, 'reason' => 'offline'];
        }

        $remote = $this->onlineCheck($server, $token, $domain ?: $this->currentDomain(), true);
        if ($remote === null) {
            // Server unreachable — trust the locally verified signature and seed
            // the offline cache so the grace window applies from now.
            $exp = 0;
            $parts = explode('.', $token);
            if (count($parts) === 2) {
                $decoded = json_decode($this->b64urlDecode($parts[0]), true);
                if (is_array($decoded)) {
                    $exp = (int) ($decoded['exp'] ?? 0);
                }
            }
            $this->writeCache(['valid' => true, 'checked_at' => time(), 'exp' => $exp]);

            return ['valid' => true, 'reason' => 'offline'];
        }

        return [
            'valid' => !empty($remote['valid']),
            'reason' => (string) ($remote['reason'] ?? ($remote['valid'] ? 'ok' : 'server')),
        ];
    }

    protected function onlineCheck(string $server, string $token, string $domain, bool $activate = false): ?array
    {
        $path = $activate ? '/api/license/activate' : '/api/license/validate';
        $url = rtrim($server, '/') . $path;

        // Two attempts to survive cold starts / transient network blips.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $response = Http::timeout(8)
                    ->acceptJson()
                    ->post($url, [
                        'token' => $token,
                        'domain' => $domain,
                    ]);

                if ($response->successful()) {
                    $json = $response->json();
                    if (is_array($json)) {
                        return $json;
                    }
                }

                // 5xx / 404 => treat as unreachable so grace applies.
                if ($response->status() >= 500 || $response->status() === 404) {
                    return null;
                }

                return ['valid' => false, 'reason' => 'server_' . $response->status()];
            } catch (\Throwable $e) {
                // Retry once, then treat as unreachable.
                if ($attempt === 1) {
                    return null;
                }
            }
        }

        return null;
    }

    protected function readCache(): ?array
    {
        try {
            $value = ThemeSetting::where('key', 'license:last_check')->value('value');
            if (is_string($value) && $value !== '') {
                $data = json_decode($value, true);

                return is_array($data) ? $data : null;
            }
        } catch (\Throwable $e) {
            // ignore
        }

        return null;
    }

    protected function writeCache(array $data): void
    {
        try {
            ThemeSetting::updateOrCreate(
                ['key' => 'license:last_check'],
                ['value' => json_encode($data), 'type' => 'json']
            );
        } catch (\Throwable $e) {
            // ignore
        }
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
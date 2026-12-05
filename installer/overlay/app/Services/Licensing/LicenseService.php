<?php

namespace Pterodactyl\Services\Licensing;

use Pterodactyl\Models\License;
use Pterodactyl\Models\LicenseCheck;

class LicenseService
{
    /**
     * Determine whether the installation is currently allowed to use licensed features.
     */
    public function isLicensed(): bool
    {
        $license = $this->current();
        if ($license === null) {
            return false;
        }

        if ($license->isValid()) {
            return true;
        }

        if ($license->inGracePeriod()) {
            return true;
        }

        return false;
    }

    public function current(): ?License
    {
        return License::orderByDesc('id')->first();
    }

    /**
     * Register or update a license key for this installation.
     * Parses the token locally; does not contact any server.
     */
    public function register(string $key, ?string $domain = null, ?string $ip = null): License
    {
        $domain = $domain ?? request()->getHost();
        $ip = $ip ?? request()->ip();

        $license = License::updateOrCreate(
            ['key' => $key],
            [
                'domain' => $domain,
                'ip' => $ip,
                'status' => License::STATUS_INVALID,
            ]
        );

        // Validate immediately.
        $this->validate($license);

        return $license->fresh();
    }

    /**
     * Validate a license token locally (offline, PLN-token style).
     */
    public function validate(?License $license = null): bool
    {
        $license = $license ?? $this->current();
        if ($license === null) {
            return false;
        }

        $publicKey = config('theme.license.public_key');
        $result = 'unknown';
        $message = null;

        // Dev mode: no public key configured -> accept any non-empty key.
        if (empty($publicKey)) {
            $license->status = License::STATUS_VALID;
            $result = 'local';
            $license->save();
            LicenseCheck::create([
                'license_id' => $license->id,
                'checked_at' => now(),
                'result' => $result,
                'message' => 'no public key configured (dev mode)',
                'ip' => request()->ip(),
            ]);
            return true;
        }

        $parsed = $this->parseToken($license->key, $publicKey);

        if ($parsed === null) {
            $license->status = License::STATUS_INVALID;
            $result = 'invalid';
            $message = 'invalid token signature or format';
        } else {
            // Domain binding.
            if (!empty($parsed['domain']) && $parsed['domain'] !== $license->domain) {
                $license->status = License::STATUS_INVALID;
                $result = 'domain_mismatch';
                $message = 'token domain does not match installation';
            } elseif (!empty($parsed['ip']) && $parsed['ip'] !== $license->ip) {
                $license->status = License::STATUS_INVALID;
                $result = 'ip_mismatch';
                $message = 'token ip does not match installation';
            } elseif (isset($parsed['expires_at']) && $parsed['expires_at'] !== null && now()->gt(\Carbon\Carbon::parse($parsed['expires_at']))) {
                $license->status = License::STATUS_EXPIRED;
                $result = 'expired';
                $message = 'token expired';
            } else {
                $license->status = License::STATUS_VALID;
                $license->expires_at = isset($parsed['expires_at']) && $parsed['expires_at'] !== null
                    ? \Carbon\Carbon::parse($parsed['expires_at'])
                    : null;
                $license->metadata = [
                    'features' => $parsed['features'] ?? [],
                    'issued_at' => $parsed['issued_at'] ?? null,
                    'nonce' => $parsed['nonce'] ?? null,
                ];
                $result = 'valid';
            }
        }

        $license->save();

        LicenseCheck::create([
            'license_id' => $license->id,
            'checked_at' => now(),
            'result' => $result,
            'message' => $message,
            'ip' => request()->ip(),
        ]);

        return $license->isValid() || $license->inGracePeriod();
    }

    /**
     * Parse and verify a signed token. Returns payload array on success, null on failure.
     *
     * Token format: base64url(payload_json) + "." + base64url(signature)
     * Signature = sodium_crypto_sign_detached(payload, private_key) (Ed25519).
     */
    public function parseToken(string $token, string $publicKey): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }

        $payloadB64 = $parts[0];
        $sigB64 = $parts[1];

        $payload = $this->b64urlDecode($payloadB64);
        $signature = $this->b64urlDecode($sigB64);
        if ($payload === false || $signature === false) {
            return null;
        }

        // Public key may be base64-encoded raw 32 bytes.
        $pk = $this->b64urlDecode($publicKey);
        if ($pk === false || strlen($pk) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            // Try base64 (standard) fallback.
            $pk = base64_decode($publicKey, true);
            if ($pk === false || strlen($pk) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                return null;
            }
        }

        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return null;
        }

        if (!sodium_crypto_sign_verify_detached($signature, $payload, $pk)) {
            return null;
        }

        $data = json_decode($payload, true);
        if (!is_array($data)) {
            return null;
        }

        return $data;
    }

    protected function b64urlDecode(string $s)
    {
        $s = strtr($s, '-_', '+/');
        $pad = strlen($s) % 4;
        if ($pad) {
            $s .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode($s, true);
        return $decoded === false ? false : $decoded;
    }

    /**
     * Feature gate helper.
     */
    public function hasFeature(string $feature): bool
    {
        if (!$this->isLicensed()) {
            return false;
        }
        $license = $this->current();
        $features = $license?->metadata['features'] ?? [];
        if (empty($features)) {
            // Empty features list means all features allowed.
            return true;
        }
        return in_array($feature, $features, true) || in_array('*', $features, true);
    }
}
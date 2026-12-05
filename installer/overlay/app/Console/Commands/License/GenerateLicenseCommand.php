<?php

namespace Pterodactyl\Console\Commands\License;

use Illuminate\Console\Command;

class GenerateLicenseCommand extends Command
{
    protected $signature = 'license:generate
        {domain : Domain the license is bound to}
        {--days=365 : Validity in days}
        {--ip= : Optional IP binding}
        {--features=* : Feature list (empty = all)}
        {--private-key= : Base64url-encoded Ed25519 private key (or set THEME_LICENSE_PRIVATE_KEY)}';

    protected $description = 'Generate an offline PLN-token style license key (seller tool).';

    public function handle(): int
    {
        $domain = (string) $this->argument('domain');
        $days = (int) $this->option('days');
        $ip = $this->option('ip') ?: null;
        $features = $this->option('features');

        $privateKeyB64 = $this->option('private-key') ?: env('THEME_LICENSE_PRIVATE_KEY');
        if (empty($privateKeyB64)) {
            $this->error('Private key required. Set THEME_LICENSE_PRIVATE_KEY or pass --private-key.');
            return 1;
        }

        $sk = $this->b64urlDecode($privateKeyB64);
        if ($sk === false || strlen($sk) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            $sk = base64_decode($privateKeyB64, true);
            if ($sk === false || strlen($sk) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
                $this->error('Invalid private key length.');
                return 1;
            }
        }

        $payload = [
            'domain' => $domain,
            'ip' => $ip,
            'expires_at' => now()->addDays($days)->toIso8601String(),
            'features' => $features ?: [],
            'issued_at' => now()->toIso8601String(),
            'nonce' => bin2hex(random_bytes(8)),
        ];

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $signature = sodium_crypto_sign_detached($json, $sk);

        $token = $this->b64urlEncode($json) . '.' . $this->b64urlEncode($signature);

        $this->info('License key:');
        $this->line($token);
        $this->newLine();
        $this->info('Public key (put in buyer panel env THEME_LICENSE_PUBLIC_KEY):');
        // Derive public key from secret key.
        $pk = sodium_crypto_sign_publickey_from_secretkey($sk);
        $this->line($this->b64urlEncode($pk));

        return 0;
    }

    protected function b64urlEncode(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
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
}
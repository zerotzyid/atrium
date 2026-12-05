<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pterodactyl\Models\License.
 *
 * @property int $id
 * @property string $key
 * @property string|null $domain
 * @property string|null $ip
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon|null $grace_until
 * @property array|null $metadata
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Database\Eloquent\Collection|\Pterodactyl\Models\LicenseCheck[] $checks
 */
class License extends Model
{
    public const STATUS_VALID = 'valid';
    public const STATUS_INVALID = 'invalid';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_GRACE = 'grace';

    protected $table = 'licenses';

    protected $fillable = ['key', 'domain', 'ip', 'status', 'expires_at', 'grace_until', 'metadata'];

    protected $casts = [
        'expires_at' => 'datetime',
        'grace_until' => 'datetime',
        'metadata' => 'array',
    ];

    public static array $validationRules = [
        'key' => 'required|string',
        'domain' => 'nullable|string|max:191',
        'ip' => 'nullable|string|max:45',
        'status' => 'required|string|in:valid,invalid,expired,grace',
    ];

    public function checks(): HasMany
    {
        return $this->hasMany(LicenseCheck::class);
    }

    public function isValid(): bool
    {
        return $this->status === self::STATUS_VALID
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function inGracePeriod(): bool
    {
        return $this->status === self::STATUS_GRACE
            && $this->grace_until !== null
            && $this->grace_until->isFuture();
    }
}

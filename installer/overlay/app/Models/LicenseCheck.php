<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pterodactyl\Models\LicenseCheck.
 *
 * @property int $id
 * @property int|null $license_id
 * @property \Illuminate\Support\Carbon $checked_at
 * @property string $result
 * @property string|null $message
 * @property string|null $ip
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Pterodactyl\Models\License|null $license
 */
class LicenseCheck extends Model
{
    protected $table = 'license_checks';

    protected $fillable = ['license_id', 'checked_at', 'result', 'message', 'ip'];

    protected $casts = [
        'checked_at' => 'datetime',
    ];

    public static array $validationRules = [
        'result' => 'required|string|max:32',
    ];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}

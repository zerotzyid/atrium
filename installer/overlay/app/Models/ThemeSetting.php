<?php

namespace Pterodactyl\Models;

/**
 * Pterodactyl\Models\ThemeSetting.
 *
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property string $type
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class ThemeSetting extends Model
{
    protected $table = 'theme_settings';

    protected $fillable = ['key', 'value', 'type'];

    public static array $validationRules = [
        'key' => 'required|string|between:1,191',
        'type' => 'required|string|max:32',
    ];
}

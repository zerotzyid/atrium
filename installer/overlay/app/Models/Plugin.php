<?php

namespace Pterodactyl\Models;

class Plugin extends Model
{
    protected $table = 'plugins';

    protected $fillable = [
        'slug', 'name', 'version', 'manifest', 'checksum', 'is_active', 'installed_at',
    ];

    protected $casts = [
        'manifest' => 'array',
        'is_active' => 'boolean',
        'installed_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
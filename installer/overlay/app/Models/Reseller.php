<?php

namespace Pterodactyl\Models;

class Reseller extends Model
{
    protected $table = 'resellers';

    protected $fillable = ['user_id', 'wholesale_percent'];

    protected $casts = ['wholesale_percent' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
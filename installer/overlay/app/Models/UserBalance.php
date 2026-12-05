<?php

namespace Pterodactyl\Models;

class UserBalance extends Model
{
    protected $table = 'user_balances';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['user_id', 'balance'];

    protected $casts = ['balance' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

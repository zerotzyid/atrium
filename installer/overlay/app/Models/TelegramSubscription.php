<?php

namespace Pterodactyl\Models;

class TelegramSubscription extends Model
{
    protected $table = 'telegram_subscriptions';

    protected $fillable = ['user_id', 'chat_id', 'events'];

    protected $casts = ['events' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
<?php

namespace Pterodactyl\Models;

class Ticket extends Model
{
    protected $table = 'tickets';

    protected $fillable = [
        'user_id', 'subject', 'category', 'priority', 'status', 'last_reply_at',
    ];

    protected $casts = [
        'last_reply_at' => 'datetime',
    ];

    public const CATEGORIES = ['general', 'billing', 'technical', 'abuse'];

    public const PRIORITIES = ['low', 'normal', 'high'];

    public const STATUSES = ['open', 'answered', 'closed'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function replies()
    {
        return $this->hasMany(TicketReply::class)->orderBy('id');
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
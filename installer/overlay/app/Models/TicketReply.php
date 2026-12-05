<?php

namespace Pterodactyl\Models;

class TicketReply extends Model
{
    protected $table = 'ticket_replies';

    protected $fillable = [
        'ticket_id', 'user_id', 'is_staff', 'body',
    ];

    protected $casts = [
        'is_staff' => 'boolean',
    ];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
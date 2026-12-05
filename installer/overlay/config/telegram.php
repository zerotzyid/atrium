<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Telegram notifications
    |--------------------------------------------------------------------------
    | Bot token is stored encrypted in theme_settings (telegram:bot_token) and
    | never rendered in full. Messages are queued with retry/backoff so a send
    | failure never breaks the main transaction.
    */
    'api' => env('TELEGRAM_API', 'https://api.telegram.org'),

    'events' => ['payment', 'invoice_expired', 'ticket_reply', 'server_status'],

    'templates' => [
        'payment' => "Pembayaran berhasil diterima. Terima kasih telah menggunakan {panel}.",
        'invoice_expired' => "Invoice {invoice} telah kedaluwarsa. Silakan buat pesanan baru bila masih berminat.",
        'ticket_reply' => "Ada balasan untuk tiket #{ticket} di {panel}.",
        'server_status' => "Status server {server} berubah menjadi {status}.",
    ],
];
<?php

return [
    'base_url' => env('PIX_PAYZ_BASE_URL', 'https://pixpayz.com'),
    'api_key' => env('PIX_PAYZ_API_KEY'),
    'create_invoice_path' => env('PIX_PAYZ_CREATE_PATH', '/api/createinvoice'),
    'check_invoice_path' => env('PIX_PAYZ_CHECK_PATH', '/api/checkinvoice'),
];
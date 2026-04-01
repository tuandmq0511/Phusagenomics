<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Bank Transfer Configuration
    |--------------------------------------------------------------------------
    |
    | Thông tin chuyển khoản ngân hàng cho thanh toán online
    |
    */

    'bank_name' => env('BANK_TRANSFER_NAME', 'Ngân hàng TMCP Ngoại thương Việt Nam (Vietcombank)'),
    
    'account_number' => env('BANK_TRANSFER_ACCOUNT', '1234567890'),
    
    'account_holder' => env('BANK_TRANSFER_HOLDER', 'CONG TY TNHH ABC'),
    
    'branch' => env('BANK_TRANSFER_BRANCH', 'Vùng KV Hà Nội'),
    
    // QR Code settings
    'qr_code' => [
        'enabled' => env('BANK_TRANSFER_QR_ENABLED', true),
        'image_path' => env('BANK_TRANSFER_QR_IMAGE', '/images/qr-payment.png'),
        // Hoặc sử dụng dynamic QR từ API
        'use_api' => env('BANK_TRANSFER_QR_USE_API', false),
        'api_url' => env('BANK_TRANSFER_QR_API', 'https://api.qrserver.com/v1/create-qr-code/'),
        // Sử dụng chuỗi VietQR EMV (ưu tiên cao nhất nếu có)
        'vietqr_string' => env('BANK_TRANSFER_VIETQR_STRING', null),
        'use_vietqr' => env('BANK_TRANSFER_USE_VIETQR', false),
    ],
    
    // Hotline support
    'hotline' => env('BANK_TRANSFER_HOTLINE', '1900 xxxx'),
    
    // Email support
    'support_email' => env('BANK_TRANSFER_SUPPORT_EMAIL', 'support@example.com'),
];


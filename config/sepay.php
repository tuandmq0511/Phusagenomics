<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SePay Webhook Configuration
    |--------------------------------------------------------------------------
    |
    | Cấu hình webhook nhận thông báo chuyển khoản từ SePay để tự động xác nhận
    | thanh toán đơn hàng (chuyển khoản ngân hàng / VietQR).
    |
    */

    'enabled' => env('SEPAY_WEBHOOK_ENABLED', true),

    /*
    | API Key (optional): Nếu bật, SePay gửi trong header - dùng để xác thực webhook
    | Xem cấu hình tại SePay Dashboard > WebHooks > Authentication
    */
    'api_key' => env('SEPAY_WEBHOOK_API_KEY', null),

    /*
    | Cho phép sai lệch số tiền (VNĐ) khi so khớp với tổng đơn hàng (làm tròn, chênh lệch ngân hàng)
    */
    'amount_tolerance' => (int) env('SEPAY_AMOUNT_TOLERANCE', 1000),

    /*
    | Chỉ xử lý giao dịch "tiền vào" (transferType = in)
    */
    'transfer_type_in' => 'in',
];

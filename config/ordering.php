<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Đồng bộ sequence PO từ orders (legacy) khi bảng po_code_sequences mới trong ngày
    |--------------------------------------------------------------------------
    |
    | false (mặc định): không quét bảng orders — tránh timeout khi có hàng nghìn đơn/ngày.
    |   Sau khi migrate, có thể chỉnh tay last_sequence hoặc bật tạm true một lần nếu cần.
    |
    | true: lần đầu trong ngày (last_sequence = 0) sẽ đọc MAX suffix từ po_codes trong orders
    |   — chạy TRƯỚC khi lock hàng sequence, không giữ khóa trong lúc quét.
    |
    */
    'po_sequence_sync_from_orders' => filter_var(
        env('PO_SEQUENCE_SYNC_FROM_ORDERS', false),
        FILTER_VALIDATE_BOOLEAN
    ),

];

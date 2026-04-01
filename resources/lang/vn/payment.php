<?php   
    return [
        'method' => [
            [
                'name' => 'online',
                'image' => 'frontend/resources/core/img/online-payment.svg',
                'title' => 'Thanh toán Trực tuyến',
                'description' => 'Bạn phải thanh toán đầy đủ trước khi Phù Sa giao hàng.'
            ],
            [
                'name' => 'debt',
                'image' => 'frontend/resources/core/img/debt-payment.svg',
                'title' => 'Công nợ',
                'description' => 'Đơn hàng được thực hiện ngay và được lưu công nợ trong vòng 30 ngày.'
            ],
            [
                'name' => 'accumulated_fund',
                'image' => 'frontend/resources/core/img/accumulated-fund.svg',
                'title' => 'Quỹ tích luỹ',
                'description' => 'Sử dụng Quỹ tích luỹ để nhận được nhiều ưu đãi hơn từ Phù Sa Genomics.',
                'balance' => 0
            ],
            [
                'name' => 'promotional_account',
                'image' => 'frontend/resources/core/img/promotional-account.svg',
                'title' => 'TK khuyến mãi',
                'description' => 'Tài khoản này dành tri ân khách hàng thường xuyên của Phù Sa Genomics.',
                'balance' => 0,
                'note' => 'Lưu ý: Khi dùng tài khoản này sẽ không xuất được hoá đơn VAT'
            ],
            [
                'name' => 'internal',
                'image' => 'frontend/resources/core/img/debt-payment.svg',
                'title' => 'Thanh toán nội bộ',
                'description' => 'Đơn hàng được thực hiện ngay và được lưu công nợ nội bộ (không tính vào doanh thu và báo cáo).'
            ],
        ],
        'return' => 'Nếu bạn không hài lòng với sản phẩm của chúng tôi? Bạn hoàn toàn có thể trả lại sản phẩm <a href="" title="Trả sản phẩm">Tại đây</a>',
        'vat_invoice' => [
            'label' => 'Tôi cần xuất hóa đơn VAT',
            'note' => '(thời hạn xuất hoá đơn trong 3 ngày)'
        ]
    ];


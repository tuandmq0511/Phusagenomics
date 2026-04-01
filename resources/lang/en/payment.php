<?php   
    return [
        'method' => [
            [
                'name' => 'online',
                'image' => 'frontend/resources/core/img/online-payment.svg',
                'title' => 'Online Payment',
                'description' => 'You must pay in full before Phu Sa delivers the goods.'
            ],
            [
                'name' => 'debt',
                'image' => 'frontend/resources/core/img/debt-payment.svg',
                'title' => 'Debt/Credit',
                'description' => 'The order will be processed immediately and recorded as debt within 30 days.'
            ],
            [
                'name' => 'accumulated_fund',
                'image' => 'frontend/resources/core/img/accumulated-fund.svg',
                'title' => 'Accumulated Fund',
                'description' => 'Use Accumulated Fund to receive more offers from Phu Sa Genomics.',
                'balance' => 0
            ],
            [
                'name' => 'promotional_account',
                'image' => 'frontend/resources/core/img/promotional-account.svg',
                'title' => 'Promotional Account',
                'description' => 'This account is for loyal customers of Phu Sa Genomics.',
                'balance' => 0,
                'note' => 'Note: When using this account, a VAT invoice cannot be issued'
            ],
            [
                'name' => 'internal',
                'image' => 'frontend/resources/core/img/debt-payment.svg',
                'title' => 'Internal Payment',
                'description' => 'Orders are processed immediately and recorded as internal debt (not included in revenue and reports).'
            ],
        ],
        'return' => 'Not satisfied with our product? You can return it <a href="" title="Return product">Here</a>',
        'vat_invoice' => [
            'label' => 'I need to issue a VAT invoice',
            'note' => '(VAT invoice issuance period within 25 days)'
        ]
    ];

<?php   

    return [
        'model' => [
            'PostCatalogue' => 'Post category',
            'Post' => 'Post',
            'ProductCatalogue' => 'Product category',
            'Product' => 'Product',
        ],
        'type' => [
            'dropdown-menu' => 'Dropdown Menu',
            'mega-menu' => 'Mega Menu'
        ],
        'effect' => [
            'fade' => 'Fade',
            'cube' => 'Cube',
            'coverflow' => 'Coverflow',
            'flip' => 'Flip',
            'cards' => 'Cards',
            'creative' => 'Creative',
        ],
        'navigate' => [
            'hide' => 'Hide',
            'dots' => 'Dots',
            'thumbnails' => 'Image Thumbnails'
        ],
        'promotion' => [
            'order_amount_range' => 'Discount by total order amount',
            'product_and_quantity' => 'Discount by product and quantity',
            'product_quantity_range' => 'Discount by product quantity range',
            'goods_discount_by_quantity' => 'Buy product - discount product',
            'voucher' => 'Voucher discount code',
        ],
        'item' => [
            'Product' => 'Product variant',
            'ProductCatalogue' => 'Product category',
        ],
        'gender' => [
            [
                'id' => 1,
                'name' => 'Nam'
            ],
            [
                'id' => 2,
                'name' => 'Nữ'
            ],
        ],
        'day' => array_map(function($value){
            return ['id' => $value-1, 'name' => $value];
        }, range(1, 31)),
        'applyStatus' => [
            [
                'id' => 'staff_take_care_customer',
                'name' => 'Staff in charge'
            ],
            [
                'id' => 'customer_group',
                'name' => 'Customer group'
            ],
            [
                'id' => 'customer_gender',
                'name' => 'Gender'
            ],
            [
                'id' => 'customer_birthday',
                'name' => 'Birthday'
            ],
        ],
    ];


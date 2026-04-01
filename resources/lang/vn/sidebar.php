<?php   
return [
    'groups' => [
        [
            'title' => 'Hoạt động kinh doanh',
            'icon' => 'fa fa-briefcase',
            'items' => ['report', 'order', 'production']
        ],
        [
            'title' => 'Sản phẩm & Dịch vụ',
            'icon' => 'fa fa-cubes',
            'items' => ['product', 'lab', 'accumulated-fund']
        ],
        [
            'title' => 'Khách hàng & Marketing',
            'icon' => 'fa fa-users',
            'items' => ['customer', 'promotion', 'user']
        ],
        [
            'title' => 'Nội dung',
            'icon' => 'fa fa-file-text',
            'items' => ['post', 'reviews', 'admin-chat', 'contact']
        ],
        [
            'title' => 'Hệ thống',
            'icon' => 'fa fa-cog',
            'items' => ['slide', 'menu', 'system']
        ]
    ],
    'module' => [
        // ========== DASHBOARD ==========
        [
            'title' => 'Dashboard',
            'icon' => 'fa fa-dashboard',
            'name' => ['dashboard'],
            'route' => 'dashboard/index',
            'class' => 'special',
            'permission' => null,
            'group' => null
        ],
        
        // ========== HOẠT ĐỘNG KINH DOANH ==========
        [
            'title' => 'Báo cáo',
            'icon' => 'fa fa-line-chart',
            'name' => ['report'],
            'permission' => 'report.index',
            'group' => 'report',
            'subModule' => [
                [
                    'title' => 'Theo thời gian',
                    'route' => 'report/time',
                    'permission' => 'report.index'
                ],
                [
                    'title' => 'Theo sản phẩm',
                    'route' => 'report/product',
                    'permission' => 'report.index'
                ],
                [
                    'title' => 'Theo tổng thu',
                    'route' => 'report/customer',
                    'permission' => 'report.index'
                ],
                [
                    'title' => 'Công nợ khách hàng',
                    'route' => 'report/debt',
                    'permission' => 'report.index'
                ],
                [
                    'title' => 'TK nội bộ',
                    'route' => 'report/internal',
                    'permission' => 'report.index'
                ],
            ]
        ],
        [
            'title' => 'Đơn hàng',
            'icon' => 'fa fa-shopping-bag',
            'name' => ['order', 'price-quote'],
            'route' => 'order/index',
            'permission' => 'order.index',
            'group' => 'order',
            'subModule' => [
                [
                    'title' => 'Danh sách đơn hàng',
                    'route' => 'order/index',
                    'permission' => 'order.index',
                ],
                [
                    'title' => 'Tạo đơn hàng',
                    'route' => 'order/create',
                    'permission' => 'order.index',
                ],
                [
                    'title' => 'Quản lý báo giá',
                    'route' => 'price-quote/index',
                    'permission' => 'order.index',
                ],
            ],
        ],
        [
            'title' => 'Sản xuất',
            'icon' => 'fa fa-industry',
            'name' => ['production'],
            'route' => 'production/index',
            'permission' => 'production.index',
            'group' => 'production'
        ],
        
        // ========== SẢN PHẨM & DỊCH VỤ ==========
        [
            'title' => 'Sản phẩm',
            'icon' => 'fa fa-cube',
            'name' => ['product'],
            'permission' => 'product.index',
            'group' => 'product',
            'subModule' => [
                [
                    'title' => 'Nhóm sản phẩm',
                    'route' => 'product/catalogue/index',
                    'permission' => 'product.catalogue.index'
                ],
                [
                    'title' => 'Sản phẩm',
                    'route' => 'product/index',
                    'permission' => 'product.index'
                ],
                [
                    'title' => 'Cấu hình Oligo',
                    'route' => 'oligo-settings',
                    'permission' => 'oligo.settings'
                ],
            ]
        ],
        [
            'title' => 'Lab',
            'icon' => 'fas fa-flask',
            'name' => ['lab'],
            'permission' => 'lab.index',
            'group' => 'lab',
            'subModule' => [
                [
                    'title' => 'Địa điểm',
                    'route' => 'location/index',
                    'permission' => 'location.index'
                ],
                [
                    'title' => 'Phòng Lab',
                    'route' => 'lab/index',
                    'permission' => 'lab.index'
                ],
                [
                    'title' => 'Thiết bị',
                    'route' => 'device/index',
                    'permission' => 'device.index'
                ],
                [
                    'title' => 'Đặt phòng',
                    'route' => 'booking-slot/index',
                    'permission' => 'booking.index'
                ],
                [
                    'title' => 'Hóa chất & VTTH',
                    'route' => 'chemical-supplies/index',
                    'permission' => 'chemical.index'
                ],
            ]
        ],
        [
            'title' => 'Quỹ tích lũy',
            'icon' => 'fas fa-wallet',
            'name' => ['accumulated-fund', 'token-wallet'],
            'permission' => 'accumulated_fund.index',
            'group' => 'accumulated-fund',
            'subModule' => [
                [
                    'title' => 'Dashboard',
                    'route' => 'admin/accumulated-fund',
                    'permission' => 'accumulated_fund.index'
                ],
                [
                    'title' => 'Giao dịch',
                    'route' => 'admin/accumulated-fund/transactions',
                    'permission' => 'accumulated_fund.index'
                ],
                [
                    'title' => 'Danh sách quỹ',
                    'route' => 'admin/accumulated-fund/funds',
                    'permission' => 'accumulated_fund.index'
                ],
                [
                    'title' => 'Khuyến mãi',
                    'route' => 'admin/accumulated-fund/promotions',
                    'permission' => 'accumulated_fund.promotion'
                ],
                [
                    'title' => 'Báo cáo',
                    'route' => 'admin/accumulated-fund/reports',
                    'permission' => 'accumulated_fund.index'
                ],
            ]
        ],
        
        // ========== KHÁCH HÀNG & MARKETING ==========
        [
            'title' => 'Tài khoản',
            'icon' => 'fa fa-users',
            'name' => ['customer', 'distribution', 'user', 'permission'],
            'permission' => 'customer.index',
            'group' => 'customer',
            'subModule' => [
                [
                    'title' => 'Nhóm khách hàng',
                    'route' => 'admin/customer/catalogue/index',
                    'permission' => 'customer.catalogue.index'
                ],
                [
                    'title' => 'Khách hàng',
                    'route' => 'admin/customer/index',
                    'permission' => 'customer.index'
                ],
                [
                    'title' => 'Vùng KV',
                    'route' => 'distribution/index',
                    'permission' => 'distribution.index'
                ],
                [
                    'title' => 'Nhóm Thành viên',
                    'route' => 'user/catalogue/index',
                    'permission' => 'user.catalogue.index'
                ],
                [
                    'title' => 'Thành viên',
                    'route' => 'user/index',
                    'permission' => 'user.index'
                ],
                [
                    'title' => 'Quyền',
                    'route' => 'permission/index',
                    'permission' => 'permission.index'
                ],
            ]
        ],
        [
            'title' => 'Marketing',
            'icon' => 'fa fa-bullhorn',
            'name' => ['promotion', 'source', 'newsletter'],
            'permission' => 'promotion.index',
            'group' => 'promotion',
            'subModule' => [
                [
                    'title' => 'Khuyến mại',
                    'route' => 'promotion/index',
                    'permission' => 'promotion.index'
                ],
                [
                    'title' => 'Nguồn khách',
                    'route' => 'source/index',
                    'permission' => 'source.index'
                ],
                [
                    'title' => 'Newsletter',
                    'route' => 'newsletter/',
                    'permission' => 'promotion.index'
                ],
            ]
        ],
        
        // ========== NỘI DUNG ==========
        [
            'title' => 'Nội dung',
            'icon' => 'fa fa-file-text',
            'name' => ['post', 'reviews', 'admin-chat', 'contact'],
            'permission' => 'post.index',
            'group' => 'content',
            'subModule' => [
                [
                    'title' => 'Nhóm Bài viết',
                    'route' => 'post/catalogue/index',
                    'permission' => 'post.catalogue.index'
                ],
                [
                    'title' => 'Bài viết',
                    'route' => 'post/index',
                    'permission' => 'post.index'
                ],
                [
                    'title' => 'Bình luận',
                    'route' => 'review/index',
                    'permission' => 'review.index'
                ],
                [
                    'title' => 'Chat Admin',
                    'route' => 'admin-chat/',
                    'permission' => 'chat.index'
                ],
                [
                    'title' => 'Tin nhắn liên hệ',
                    'route' => 'admin/contact',
                    'permission' => 'contact.index'
                ],
            ]
        ],
        
        // ========== HỆ THỐNG ==========
        [
            'title' => 'Cấu hình',
            'icon' => 'fa fa-cog',
            'name' => ['language', 'generate', 'system', 'widget', 'slide', 'menu'],
            'permission' => 'system.index',
            'group' => 'system',
            'subModule' => [
                [
                    'title' => 'Banner & Slide',
                    'route' => 'slide/index',
                    'permission' => 'slide.index'
                ],
                [
                    'title' => 'Menu',
                    'route' => 'menu/index',
                    'permission' => 'menu.index'
                ],
                [
                    'title' => 'Ngôn ngữ',
                    'route' => 'language/index',
                    'permission' => 'language.index'
                ],
                [
                    'title' => 'Hệ thống',
                    'route' => 'system/index',
                    'permission' => 'system.index'
                ],
                [
                    'title' => 'Widget',
                    'route' => 'widget/index',
                    'permission' => 'widget.index'
                ],
            ]
        ]
    ],
];
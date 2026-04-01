<?php 
	return [
		'status' => [
			'0' => 'Chọn tình trạng',
			'1' => 'Đã kích hoạt',
			'2' => 'Kích hoạt bảo hành',
		],
		'publish' => [
			'0' => 'Chọn tình trạng',
			'1' => 'Không xuất bản',
			'2' => 'Xuất bản',
		],
		'follow' => [
			'1' => 'Follow',
			'2' => 'Nofollow',
			
		],
		'suffix' => '.html',
		'defaultPublish' => ['publish','=', 2],
		'homepage_logo' => '/userfiles/image/logo/PHUSA.png',
		'homepage_favicon' => '/userfiles/image/logo/PHUSA.png',
		'homepage_title' => 'Lịch sử đặt lịch',
		'homepage_company' => 'CÔNG TY CỔ PHẦN PHÙ SA GENOMICS',
		'contact_address' => 'K1.15-16, Võ Nguyên Giáp, phường Hưng Phú, TP. Cần Thơ',
		'contact_hotline' => '02926515678',
	//'contact_email' => 'cskh@phusagenomics.com',
	// Email CC cho mail xác nhận đặt hàng (OrderMail)
	'order_confirmation_email_cc' => 'support@phusagenomics.com',
	// Mapping email CC theo nhóm sản phẩm cho mail thanh toán thành công (OLI, BIO, SER, IST)
	// 'order_email_cc_by_group' => [
	// 	'OLI' => 'oligo@phusagenomics.com', // Email CC cho nhóm Oligo (ví dụ: 'oligo@phusagenomics.com')
	// 	'BIO' => 'bio@phusagenomics.com', // Email CC cho nhóm Bio (ví dụ: 'bio@phusagenomics.com')
	// 	'SER' => 'services@phusagenomics.com', // Email CC cho nhóm Service (ví dụ: 'service@phusagenomics.com')
	// 	'IST' => 'tech@phusagenomics.com', // Email CC cho nhóm Equipment/Instrument (ví dụ: 'equipment@phusagenomics.com')
	// ],
	'contact_website' => 'phusagenomics.com',
		'homepage_brand' => 'Công Ty Cổ Phần Phù Sa Genomics',
		'display_lab_booking_banner' => env('DISPLAY_LAB_BOOKING_BANNER', false),
		'lab_booking_banner' => env('LAB_BOOKING_BANNER', ''),
		'width_lab_booking_banner' => env('WIDTH_LAB_BOOKING_BANNER', '100%'),
		'height_lab_booking_banner' => env('HEIGHT_LAB_BOOKING_BANNER', 'auto'),
	];

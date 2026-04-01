@extends('frontend.homepage.layout')

@section('title', __('messages.order_detail.oligo_detail_short'))

@section('content')
<div class="cart-details-container main-content">
    <div class="page-breadcrumb background">      
        <div class="uk-container uk-container-center">
            <ul class="uk-list uk-clearfix">
                <li><a href="/"><i class="fi-rs-home mr5"></i>{{ __('messages.cart.homepage') }}</a></li>
                <li><a href="{{ route('cart.checkout') }}" title="{{ __('messages.meta.cart_page') }}">{{ __('messages.meta.cart_page') }}</a></li>
                <li><span>{{ __('messages.order_detail.oligo_detail_short') }}</span></li>
            </ul>
        </div>
    </div>

    <div class="uk-container uk-container-center">
        <div class="panel-cart">
                   <div class="panel-head">
                       <h2 class="cart-heading">
                           <span>{{ __('messages.order_detail.oligo_detail_short') }}: {{ $oligoDetails[0]['product_name'] ?? 'N/A' }}</span>
                       </h2>
                   </div>
            
            <div class="panel-body">
                @if(empty($oligoDetails))
                    <div class="uk-alert uk-alert-warning">
                        <p>{{ __('messages.error.no_oligo_in_cart') }}</p>
                    </div>
                @else
                    <div class="oligo-summary" style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #007bff;">
                        <p><strong>{{ __('messages.order_detail.total_oligos') }}:</strong> {{ count($oligoDetails) }}</p>
                        @if(isset($plateCount) && $plateCount > 0)
                            <p><strong>{{ app()->getLocale() === 'en' ? 'Number of plates' : 'Số lượng khay' }}:</strong> {{ $plateCount }} {{ app()->getLocale() === 'en' ? 'plate(s)' : 'khay' }}</p>
                        @endif
                        <p><strong>{{ __('messages.mail_order.subtotal') }}:</strong> {{ number_format(array_sum(array_column($oligoDetails, 'totalPrice'))) }}đ</p>
                        
                        
                        @if(isset($packagingFeeInfo) && $packagingFeeInfo['applied'])
                            <p><strong>{{ app()->getLocale() === 'en' ? 'Packaging fee' : 'Phí đóng gói' }}:</strong> {{ number_format($packagingFeeInfo['fee']) }}đ</p>
                        @endif
                        
                        <hr style="margin: 10px 0;">
                        @php
                            $subtotal = array_sum(array_column($oligoDetails, 'totalPrice'));
                            $packagingFee = isset($packagingFeeInfo) && $packagingFeeInfo['applied'] ? $packagingFeeInfo['fee'] : 0;
                            $totalPayment = $subtotal + $packagingFee;
                        @endphp
                        <p style="font-size: 18px; color: #dc3545;"><strong>{{ __('messages.mail_order.total_payment') }}: {{ number_format($totalPayment) }}đ</strong></p>
                    </div>
                        
                        
                        @if(isset($packagingFeeInfo) && $packagingFeeInfo['threshold'] > 0)
                            <div style="background-color: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0;">
                                <strong>{{ app()->getLocale() === 'en' ? 'Packaging fee' : 'Phí đóng gói' }}:</strong>
                                @if($packagingFeeInfo['applied'])
                                    <br>• {{ app()->getLocale() === 'en' ? 'Orders below' : 'Đơn hàng dưới' }} {{ number_format($packagingFeeInfo['threshold']) }}đ: +{{ number_format($packagingFeeInfo['fee']) }}đ
                                @else
                                    <br>• {{ app()->getLocale() === 'en' ? 'Free' : 'Miễn phí' }} ({{ app()->getLocale() === 'en' ? 'orders from' : 'đơn hàng từ' }} {{ number_format($packagingFeeInfo['threshold']) }}đ)
                                @endif
                            </div>
                        @endif
                        
                        <div style="background-color: #e8f5e8; padding: 10px; border-radius: 5px; margin: 10px 0; font-size: 13px;">
                            <strong>{{ app()->getLocale() === 'en' ? 'Pricing formula' : 'Cách tính giá' }}:</strong> {{ __('messages.order_detail.length') }} x {{ __('messages.order_detail.unit_price') }} + {{ __('messages.order_detail.surcharge') }}<br>
                            <em>{{ app()->getLocale() === 'en' ? 'Example' : 'Ví dụ' }}: 35 bases x 4,700đ + 30,000đ = 194,500đ</em>
                        </div>
                    </div>
                    
                    <div class="oligo-table-wrapper" style="overflow-x: auto;">
                        <table class="oligo-table" id="oligo-sequence-table">
                            <thead id="oligo-table-header">
                                <!-- Header sẽ được tạo bởi JavaScript -->
                            </thead>
                            <tbody id="oligo-table-body">
                                <!-- Body sẽ được tạo bởi JavaScript -->
                            </tbody>
                        </table>
                    </div>
                    
                    {{-- ✅ Hiển thị Plate Grid cho Genomic Plate (nằm dưới bảng) --}}
                    @if(isset($productType) && ($productType === 'genomic-plate' || $productType === 'gspga' || $productType === 'genomic'))
                        <div id="plates-container-cart" style="margin: 20px 0;"></div>
                    @endif
                    
                    <div class="oligo-actions" style="margin-top: 20px; text-align: center;">
                        <a href="{{ route('cart.checkout') }}" class="uk-button uk-button-primary">
                            <i class="fa fa-arrow-left"></i> {{ app()->getLocale() === 'en' ? 'Back to cart' : 'Quay lại giỏ hàng' }}
                        </a>
                        <a href="/" class="uk-button uk-button-default">
                            <i class="fa fa-home"></i> {{ app()->getLocale() === 'en' ? 'Back to home' : 'Về trang chủ' }}
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<style>
/* Import oligo table styles from general.blade.php */
.oligo-table-wrapper {
    margin: 20px 0;
    overflow-x: auto;
    max-width: 100%;
    width: 100%;
    box-sizing: border-box;
}

/* Responsive table container */
@media (min-width: 1200px) {
    .oligo-table-wrapper {
        overflow-x: visible;
    }
}

/* Mobile responsive */
@media (max-width: 768px) {
    .oligo-table-wrapper {
        font-size: 12px;
        overflow-x: auto;
    }
    
    .oligo-table {
        min-width: 1000px;
    }
    
    .oligo-th-sequence {
        width: 200px;
        min-width: 200px;
    }
    
    .oligo-table td:nth-child(3) {
        width: 200px;
        min-width: 200px;
    }
}

.oligo-table {
    width: 100%;
    max-width: 100%;
    border-collapse: collapse;
    background: #fff;
    font-size: 13px;
    table-layout: auto;
    min-width: 1200px;
}

/* Header Styles */
.oligo-th {
    background: #f8f9fa;
    color: #333;
    font-weight: 600;
    padding: 12px 8px;
    text-align: center;
    border: 1px solid #ddd;
    font-size: 13px;
}

/* Cột số thứ tự */
.oligo-th-number {
    width: 60px;
    min-width: 60px;
    padding: 8px 4px;
    text-align: center;
}

/* Cột tên */
.oligo-th-name {
    width: 150px;
    min-width: 150px;
    text-align: left;
    padding: 8px 6px;
}

/* Cột chuỗi trình tự */
.oligo-th-sequence {
    width: 280px;
    min-width: 280px;
    text-align: left;
    padding: 8px 6px;
}

/* Cột độ dài */
.oligo-th-length {
    width: 80px;
    min-width: 80px;
    padding: 8px 4px;
    text-align: center;
}

/* Cột OD */
.oligo-th-od {
    width: 70px;
    min-width: 70px;
    padding: 8px 4px;
    text-align: center;
}

/* Cột loại oligo */
.oligo-th-type {
    width: 130px;
    min-width: 130px;
    text-align: center;
    padding: 8px 4px;
}

/* Cột dạng oligo */
.oligo-th-form {
    width: 100px;
    min-width: 100px;
    text-align: center;
    padding: 8px 4px;
}

/* Cột tùy chỉnh */
.oligo-th-customization {
    width: 100px;
    min-width: 100px;
    text-align: center;
    padding: 8px 4px;
}

/* Cột đơn giá */
.oligo-th-price {
    width: 110px;
    min-width: 110px;
    padding: 8px 4px;
    text-align: center;
}

/* Cột phụ phí */
.oligo-th-surcharge {
    width: 100px;
    min-width: 100px;
    padding: 8px 4px;
    text-align: center;
}

/* Cột tổng tiền */
.oligo-th-total {
    width: 130px;
    min-width: 130px;
    padding: 8px 4px;
    text-align: center;
}

/* Body Styles */
.oligo-table tbody tr {
    border-bottom: 1px solid #ddd;
}

.oligo-table tbody tr:hover {
    background: #f5f5f5;
}

.oligo-table tbody tr:nth-child(even) {
    background: #fafafa;
}

.oligo-table td {
    padding: 10px 8px;
    text-align: center;
    vertical-align: middle;
    border: 1px solid #ddd;
}

/* Cell Content Styles */
.oligo-table td:nth-child(1) { /* Number */
    text-align: center;
    font-weight: 600;
    color: #666;
    width: 60px;
    min-width: 60px;
    padding: 8px 4px;
    font-size: 12px;
}

.oligo-table td:nth-child(2) { /* Name */
    text-align: left;
    font-weight: 600;
    color: #333;
    width: 150px;
    min-width: 150px;
    padding: 8px 6px;
    word-break: break-word;
    vertical-align: middle;
}

.oligo-table td:nth-child(3) { /* Sequence */
    text-align: left;
    font-family: 'Courier New', monospace;
    font-size: 12px;
    background: #f8f9fa;
    color: #333;
    word-break: break-all;
    width: 280px;
    min-width: 280px;
    padding: 8px 6px;
    line-height: 1.4;
    vertical-align: middle;
}

/* Modification columns */
.oligo-table td[data-column="modified5prime"] {
    text-align: center !important;
    font-weight: 600;
    color: #fd7e14;
    background-color: #fff3e0;
    width: 120px !important;
    min-width: 120px !important;
    max-width: 120px !important;
    vertical-align: middle !important;
    font-size: 11px;
    padding: 6px 4px !important;
}

.oligo-table td[data-column="modified3prime"] {
    text-align: center !important;
    font-weight: 600;
    color: #e83e8c;
    background-color: #fce4ec;
    width: 120px !important;
    min-width: 120px !important;
    max-width: 120px !important;
    vertical-align: middle !important;
    font-size: 11px;
    padding: 6px 4px !important;
}

.oligo-table td[data-column="probe"] {
    text-align: center !important;
    font-weight: 600;
    color: #6f42c1;
    background-color: #f8f9fa;
    width: 130px !important;
    min-width: 130px !important;
    max-width: 130px !important;
    font-size: 11px;
    padding: 6px 4px !important;
}

/* Header cho modification columns */
.oligo-th-modification-5prime {
    background-color: #fff3e0;
    color: #e65100;
    width: 120px !important;
    min-width: 120px !important;
    max-width: 120px !important;
}

.oligo-th-modification-3prime {
    background-color: #fce4ec;
    color: #ad1457;
    width: 120px !important;
    min-width: 120px !important;
    max-width: 120px !important;
}

.oligo-th-probe {
    background-color: #f8f9fa;
    color: #6f42c1;
    width: 130px !important;
    min-width: 130px !important;
    max-width: 130px !important;
}

/* Price columns */
.oligo-table td[data-column="sequencePrice"] {
    text-align: center !important;
    font-weight: 600;
    color: #007bff;
    background-color: #e3f2fd;
    width: 110px !important;
    min-width: 110px !important;
    max-width: 110px !important;
    font-size: 11px;
    padding: 6px 4px !important;
}

.oligo-table td[data-column="modifiedPrice"] {
    text-align: center !important;
    font-weight: 600;
    color: #6f42c1;
    background-color: #f3e5f5;
    width: 110px !important;
    min-width: 110px !important;
    max-width: 110px !important;
    font-size: 11px;
    padding: 6px 4px !important;
}

.oligo-details-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.oligo-details-table th,
.oligo-details-table td {
    padding: 12px 8px;
    text-align: left;
    border-bottom: 1px solid #ddd;
    vertical-align: top;
}

.oligo-details-table th {
    background-color: #f8f9fa;
    font-weight: 600;
    color: #333;
    position: sticky;
    top: 0;
    z-index: 10;
}

.oligo-details-table tr:hover {
    background-color: #f5f5f5;
}

.oligo-th-number {
    width: 50px;
    text-align: center;
}

.oligo-th-name {
    width: 150px;
    min-width: 120px;
}

.oligo-th-sequence {
    width: 200px;
    min-width: 150px;
    font-family: 'Courier New', monospace;
    word-break: break-all;
}

.oligo-th-length,
.oligo-th-od {
    width: 80px;
    text-align: center;
}

.oligo-th-type,
.oligo-th-form {
    width: 120px;
    min-width: 100px;
}

.oligo-th-customization {
    width: 100px;
    text-align: center;
}

.oligo-th-price,
.oligo-th-surcharge,
.oligo-th-total {
    width: 100px;
    text-align: right;
}

.oligo-th-date {
    width: 120px;
    text-align: center;
}

.oligo-summary {
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    border-left: 4px solid #007bff;
}

.oligo-actions .uk-button {
    margin: 0 5px;
}

.sequence-text {
    font-family: 'Courier New', monospace;
    font-size: 12px;
    word-break: break-all;
    max-width: 200px;
    display: inline-block;
}

.price-text {
    font-weight: 600;
    color: #28a745;
}

.surcharge-text {
    color: #ffc107;
}

.oligo-td-modification {
    background-color: #fff3cd;
    border-radius: 4px;
    padding: 6px 8px !important;
    font-weight: 600;
    color: #856404;
    text-align: center;
}

.oligo-td-sequence {
    background-color: #f8f9fa;
    font-family: 'Courier New', monospace;
    font-size: 13px;
    border-radius: 4px;
    padding: 8px !important;
}

.oligo-th-modification {
    background-color: #fff3cd !important;
    color: #856404 !important;
    font-weight: 700 !important;
    text-align: center !important;
}

.oligo-th-modification-5prime,
.oligo-th-modification-3prime {
    width: 120px;
    min-width: 100px;
}

.oligo-th-probe {
    width: 120px;
    min-width: 100px;
}

.oligo-td-probe {
    background-color: #e3f2fd;
    border-radius: 4px;
    padding: 6px 8px !important;
    font-weight: 600;
    color: #1976d2;
    text-align: center;
}

@media (max-width: 768px) {
    .oligo-table-wrapper {
        font-size: 12px;
    }
    
    .oligo-details-table th,
    .oligo-details-table td {
        padding: 8px 4px;
    }
    
    .oligo-th-sequence {
        max-width: 100px;
    }
    
    .sequence-text {
        max-width: 100px;
        font-size: 10px;
    }
}

/* Cart detail: tuned widths per oligo table type */
#oligo-sequence-table[data-oligo-table-type] {
    width: 100%;
    table-layout: fixed !important;
    min-width: 0 !important;
}

#oligo-sequence-table[data-oligo-table-type] th,
#oligo-sequence-table[data-oligo-table-type] td {
    min-width: 0 !important;
    max-width: none !important;
    padding: 7px 5px !important;
    font-size: 11px;
    overflow-wrap: anywhere;
    word-break: break-word;
    vertical-align: middle;
}

#oligo-sequence-table[data-oligo-table-type] th[data-column="id"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="id"] { width: 4% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="name"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="name"] { width: 8% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="length"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="length"] { width: 4% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="od"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="od"] { width: 5% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="oligoForm"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="oligoForm"] { width: 6% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="customization"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="customization"] { width: 6% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="unitPrice"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="unitPrice"] { width: 7% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="surcharge"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="surcharge"] { width: 7% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="totalPrice"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="totalPrice"] { width: 8% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="oligoType"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="oligoType"] { width: 9% !important; font-size: 10px !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="probe"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="probe"] { width: 8% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="modified5prime"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="modified5prime"] { width: 8% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="modified3prime"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="modified3prime"] { width: 8% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="sequencePrice"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="sequencePrice"] { width: 7% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="modifiedPrice"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="modifiedPrice"] { width: 7% !important; }
#oligo-sequence-table[data-oligo-table-type] th[data-column="position"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="position"] { width: 7% !important; font-family: 'Courier New', monospace; }

#oligo-sequence-table[data-oligo-table-type] th[data-column="sequence"],
#oligo-sequence-table[data-oligo-table-type] td[data-column="sequence"] {
    width: 24% !important;
    font-family: 'Courier New', monospace !important;
    word-break: break-all;
    line-height: 1.35;
}

#oligo-sequence-table[data-oligo-table-type="endo_exo"] th[data-column="sequence"],
#oligo-sequence-table[data-oligo-table-type="endo_exo"] td[data-column="sequence"] { width: 18% !important; }
#oligo-sequence-table[data-oligo-table-type="single_fluor"] th[data-column="sequence"],
#oligo-sequence-table[data-oligo-table-type="single_fluor"] td[data-column="sequence"] { width: 20% !important; }
#oligo-sequence-table[data-oligo-table-type="probe"] th[data-column="sequence"],
#oligo-sequence-table[data-oligo-table-type="probe"] td[data-column="sequence"] { width: 20% !important; }
#oligo-sequence-table[data-oligo-table-type="genomic"] th[data-column="sequence"],
#oligo-sequence-table[data-oligo-table-type="genomic"] td[data-column="sequence"],
#oligo-sequence-table[data-oligo-table-type="gspga"] th[data-column="sequence"],
#oligo-sequence-table[data-oligo-table-type="gspga"] td[data-column="sequence"] { width: 16% !important; }

@media (max-width: 1200px) {
    #oligo-sequence-table[data-oligo-table-type] th,
    #oligo-sequence-table[data-oligo-table-type] td {
        font-size: 10px !important;
        padding: 6px 4px !important;
    }
    #oligo-sequence-table[data-oligo-table-type] th[data-column="sequence"],
    #oligo-sequence-table[data-oligo-table-type] td[data-column="sequence"] { width: 22% !important; }
}
</style>

<script src="{{ asset('js/oligo-table-manager.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Khởi tạo OligoTableManager với error handling
        try {
            if (typeof OligoTableManager !== 'undefined') {
                window.oligoTableManager = new OligoTableManager();
                console.log('✅ OligoTableManager initialized successfully');
            } else {
                console.error('❌ OligoTableManager class not found');
                // Fallback: hiển thị bảng đơn giản
                showFallbackTable();
                return;
            }
        } catch (error) {
            console.error('❌ Error initializing OligoTableManager:', error);
            showFallbackTable();
            return;
        }
        
        // Dữ liệu oligo từ PHP
        const oligoData = @json($oligoDetails ?? []);
        const cartProductType = '{{ $productType }}';
        const cartOligoType = '{{ $oligoType }}';
        
        console.log('🔍 Cart Details Debug:', {
            oligoData: oligoData,
            productType: cartProductType,
            oligoType: cartOligoType,
            dataLength: oligoData ? oligoData.length : 0
        });

        if (oligoData && oligoData.length > 0) {
            // ✅ SỬ DỤNG PRODUCT TYPE TỪ PHP (đã được xác định chính xác từ backend)
            let tableProductType = cartProductType.toLowerCase().replace('-', '_');
            
            // Kiểm tra các giá trị đặc biệt
            const productTypeLower = cartProductType.toLowerCase();
            
            // Map product type về đúng format của OligoTableManager
            const productTypeMapping = {
                'premium': 'premium',
                'hiod': 'hiod',
                'long': 'long',
                'genomic': 'genomic',
                'gspga': 'genomic',  // GSPGA uses genomic config (with position column)
                'genomic-plate': 'genomic',  // Genomic Plate also uses genomic config
                'osp': 'osp',
                'endo-exo': 'endo_exo',
                'endo_exo': 'endo_exo',
                'single-fluorescence': 'single_fluor',
                'single_fluor': 'single_fluor',
                'taqman': 'probe',
                'taqman-probe': 'probe',
                'probe': 'probe'
            };
            
            // Sử dụng mapping nếu có, nếu không thì kiểm tra keywords
            if (productTypeMapping[productTypeLower]) {
                tableProductType = productTypeMapping[productTypeLower];
            } else if (productTypeLower.includes('endo') || productTypeLower.includes('exo')) {
                tableProductType = 'endo_exo';
            } else if (productTypeLower.includes('single') || productTypeLower.includes('fluor')) {
                tableProductType = 'single_fluor';
            } else if (productTypeLower.includes('probe') || productTypeLower.includes('taqman')) {
                tableProductType = 'probe';
            } else {
                // Final fallback
                tableProductType = 'standard';
            }
            
            console.log('🔍 Cart Details Product Type Detection:', {
                phpProductType: cartProductType,
                phpOligoType: cartOligoType,
                detectedTableType: tableProductType,
                firstSequence: {
                    name: oligoData[0].name,
                    oligoType: oligoData[0].oligoType,
                    oligoForm: oligoData[0].oligoForm,
                    modified5prime: oligoData[0].modified5prime,
                    modified3prime: oligoData[0].modified3prime,
                    probe: oligoData[0].probe,
                    od: oligoData[0].od,
                    purity: oligoData[0].purity,
                    customization: oligoData[0].customization
                }
            });
            
            // Tạo header bảng với product type đúng (không hiển thị cột thao tác)
            window.oligoTableManager.createTableHeader(tableProductType, 'oligo-table-header', false);
            
            // Cập nhật bảng với product type đúng (không hiển thị cột thao tác)
            window.oligoTableManager.updateOligoTable(oligoData, 'oligo-table-body', tableProductType, false);
            
            console.log('✅ Cart details table created:', {
                productType: tableProductType,
                sequencesCount: oligoData.length,
                tableConfig: window.oligoTableManager.tableConfigs[tableProductType]
            });
            
            // ✅ Render plate grid SAU KHI bảng đã render xong (nếu là Genomic Plate)
            setTimeout(() => {
                if (productTypeLower === 'genomic-plate' || productTypeLower === 'gspga' || productTypeLower === 'genomic') {
                    renderCartPlates(oligoData);
                }
            }, 100); // Delay 100ms để đảm bảo bảng đã render xong
        } else {
            console.log('⚠️ No oligo data found');
        }
        
        // Fallback function nếu OligoTableManager không hoạt động
        function showFallbackTable() {
            const oligoData = @json($oligoDetails ?? []);
            
            if (!oligoData || oligoData.length === 0) {
                console.log('No oligo data for fallback table');
                return;
            }
            
            const tableHeader = document.getElementById('oligo-table-header');
            const tableBody = document.getElementById('oligo-table-body');
            
            if (!tableHeader || !tableBody) {
                console.error('Table elements not found');
                return;
            }
            
            // Simple fallback header
            tableHeader.innerHTML = `
                <tr>
                    <th class="oligo-th">№</th>
                    <th class="oligo-th">{{ strtoupper(__('messages.order_detail.name')) }}</th>
                    <th class="oligo-th">{{ strtoupper(__('messages.order_detail.sequence')) }}</th>
                    <th class="oligo-th">{{ strtoupper(__('messages.order_detail.length')) }}</th>
                    <th class="oligo-th">{{ strtoupper(__('messages.order_detail.oligo_type')) }}</th>
                    <th class="oligo-th">{{ strtoupper(__('messages.order_detail.oligo_form')) }}</th>
                    <th class="oligo-th">{{ strtoupper(__('messages.mail_order.subtotal')) }}</th>
                </tr>
            `;
            
            // Simple fallback body
            tableBody.innerHTML = '';
            oligoData.forEach((seq, index) => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${seq.name || 'N/A'}</td>
                    <td style="font-family: monospace; word-break: break-all;">${seq.sequenceWithS || seq.sequence || 'N/A'}</td>
                    <td>${seq.length || 'N/A'}</td>
                    <td>${seq.oligoType || 'N/A'}</td>
                    <td>${seq.oligoForm || 'N/A'}</td>
                    <td style="font-weight: bold; color: #dc3545;">${seq.totalPrice ? seq.totalPrice.toLocaleString() : '0'}₫</td>
                `;
                tableBody.appendChild(row);
            });
            
            console.log('✅ Fallback table created with', oligoData.length, 'sequences');
        }
        
        // Debug function để kiểm tra table manager và dữ liệu pricing
        window.debugCartOligoDisplay = function() {
            const oligoData = @json($oligoDetails ?? []);
            const debugProductType = '{{ $productType }}';
            
            console.log('🐛 Debug Cart Oligo Display:', {
                oligoData: oligoData,
                productType: debugProductType,
                oligoTableManager: window.oligoTableManager,
                tableConfigs: window.oligoTableManager ? window.oligoTableManager.tableConfigs : 'Not available'
            });
            
            if (oligoData && oligoData.length > 0) {
                oligoData.forEach((seq, index) => {
                    console.log(`📊 Sequence ${index + 1} - PRICING DEBUG:`, {
                        name: seq.name,
                        sequence: seq.sequence,
                        sequenceWithS: seq.sequenceWithS,
                        oligoType: seq.oligoType,
                        oligoForm: seq.oligoForm,
                        // Pricing data - kiểm tra kỹ
                        totalPrice: seq.totalPrice,
                        unitPrice: seq.unitPrice,
                        surcharge: seq.surcharge,
                        sequencePrice: seq.sequencePrice,
                        modifiedPrice: seq.modifiedPrice,
                        basePrice: seq.basePrice,
                        // Modification data
                        modified5prime: seq.modified5prime,
                        modified3prime: seq.modified3prime,
                        five_prime_mod: seq.five_prime_mod,
                        three_prime_mod: seq.three_prime_mod,
                        probe: seq.probe,
                        // Other data
                        od: seq.od,
                        purity: seq.purity,
                        tat: seq.tat,
                        length: seq.length
                    });
                });
            }
        };
        
        // Auto-run debug on page load
        window.debugCartOligoDisplay();
        
        // Validate data structure if OligoTableManager is available
        if (window.oligoTableManager) {
            const oligoData = @json($oligoDetails ?? []);
            const productType = '{{ $productType }}';
            
            if (oligoData && oligoData.length > 0) {
                const isValid = window.oligoTableManager.validateDataStructure(oligoData, productType);
                console.log('📊 Data structure validation:', isValid ? 'VALID' : 'INVALID');
                
                // Log detailed field mapping for troubleshooting
                oligoData.forEach((seq, index) => {
                    console.log(`🔍 Sequence ${index + 1} field mapping:`, {
                        name: seq.name,
                        sequence: seq.sequence,
                        sequenceWithS: seq.sequenceWithS,
                        oligoType: seq.oligoType,
                        oligoTypeName: seq.oligoTypeName,
                        oligoForm: seq.oligoForm,
                        oligo_form: seq.oligo_form,
                        modified5prime: seq.modified5prime,
                        five_prime_mod: seq.five_prime_mod,
                        modified3prime: seq.modified3prime,
                        three_prime_mod: seq.three_prime_mod,
                        unitPrice: seq.unitPrice,
                        unit_price: seq.unit_price,
                        totalPrice: seq.totalPrice,
                        total_price: seq.total_price,
                        sequencePrice: seq.sequencePrice,
                        sequence_price: seq.sequence_price,
                        modifiedPrice: seq.modifiedPrice,
                        modified_price: seq.modified_price,
                        surcharge: seq.surcharge,
                        od: seq.od,
                        purity: seq.purity,
                        tat: seq.tat,
                        customization: seq.customization
                    });
                });
            }
        }
        
        // Add global debug functions for user troubleshooting
        window.checkCartDataConsistency = function() {
            const oligoData = @json($oligoDetails ?? []);
            
            console.log('🔍 CART DATA CONSISTENCY CHECK:');
            console.log('📊 Total sequences in cart:', oligoData.length);
            
            oligoData.forEach((seq, index) => {
                console.log(`\n📋 Sequence ${index + 1}:`);
                console.log('  Name:', seq.name);
                console.log('  Sequence:', seq.sequence);
                console.log('  SequenceWithS:', seq.sequenceWithS);
                console.log('  Length:', seq.length);
                console.log('  OligoType:', seq.oligoType);
                console.log('  OligoForm:', seq.oligoForm);
                console.log('  5\' Mod:', seq.modified5prime || seq.five_prime_mod);
                console.log('  3\' Mod:', seq.modified3prime || seq.three_prime_mod);
                console.log('  Unit Price:', seq.unitPrice || seq.unit_price);
                console.log('  Total Price:', seq.totalPrice || seq.total_price);
                console.log('  Surcharge:', seq.surcharge);
                console.log('  OD:', seq.od);
                console.log('  Purity:', seq.purity);
                console.log('  TAT:', seq.tat);
            });
            
            console.log('\n💡 Run this command to check data consistency');
        };
        
        // Add to window for easy access
        window.checkCartDataConsistency();
        
        // Add comprehensive oligo type verification
        window.verifyOligoTypeDisplay = function() {
            const oligoData = @json($oligoDetails ?? []);
            const productType = '{{ $productType }}';
            
            console.log('\n🔍 OLIGO TYPE DISPLAY VERIFICATION:');
            console.log('📋 Product Type:', productType);
            console.log('📊 Total Sequences:', oligoData.length);
            
            if (oligoData && oligoData.length > 0) {
                oligoData.forEach((seq, index) => {
                    console.log(`\n🧬 Sequence ${index + 1}:`);
                    console.log('  📝 Name:', seq.name);
                    console.log('  🧬 Sequence:', seq.sequence);
                    console.log('  📏 Length:', seq.length);
                    console.log('  🏷️ OligoType (clean):', seq.oligoType);
                    console.log('  🏷️ OligoTypeName (may be concatenated):', seq.oligoTypeName);
                    console.log('  💧 OligoForm:', seq.oligoForm);
                    console.log('  🔬 OD:', seq.od);
                    console.log('  ⚗️ Purity:', seq.purity);
                    console.log('  ⏱️ TAT:', seq.tat);
                    
                    // Modification-specific fields
                    if (seq.modified5prime || seq.five_prime_mod) {
                        console.log('  🔬 5\' Modification:', seq.modified5prime || seq.five_prime_mod);
                    }
                    if (seq.modified3prime || seq.three_prime_mod) {
                        console.log('  🔬 3\' Modification:', seq.modified3prime || seq.three_prime_mod);
                    }
                    if (seq.probe) {
                        console.log('  🎯 Probe:', seq.probe);
                    }
                    if (seq.position && seq.position !== 'A1') {
                        console.log('  📍 Position:', seq.position);
                    }
                    if (seq.output_amount || seq.outputAmount) {
                        console.log('  📤 Output Amount:', seq.output_amount || seq.outputAmount);
                    }
                    
                    // Price fields
                    console.log('  💰 Unit Price:', seq.unitPrice || seq.unit_price);
                    console.log('  💰 Sequence Price:', seq.sequencePrice || seq.sequence_price);
                    console.log('  💰 Modified Price:', seq.modifiedPrice || seq.modified_price);
                    console.log('  💰 Surcharge:', seq.surcharge);
                    console.log('  💰 Total Price:', seq.totalPrice || seq.total_price);
                });
                
                // Verify table config
                if (window.oligoTableManager) {
                    const tableConfigs = window.oligoTableManager.tableConfigs;
                    const detectedTableType = productType.toLowerCase().replace('-', '_');
                    
                    console.log('\n📋 TABLE CONFIGURATION:');
                    console.log('  🎯 Detected Table Type:', detectedTableType);
                    console.log('  ✅ Config Exists:', !!tableConfigs[detectedTableType]);
                    
                    if (tableConfigs[detectedTableType]) {
                        console.log('  📊 Headers:', tableConfigs[detectedTableType].headers);
                        console.log('  📋 Columns:', tableConfigs[detectedTableType].columns);
                    }
                }
            }
            
            console.log('\n💡 Use this function to verify display issues');
        };
        
        // Run verification
        window.verifyOligoTypeDisplay();
        
        // ✅ Function để render plate grid từ cart data
        function renderCartPlates(oligoData) {
            const container = document.getElementById('plates-container-cart');
            if (!container) {
                console.log('⚠️ Plate container not found');
                return;
            }
            
            // Parse position để tạo plate structure
            const plates = {};
            
            oligoData.forEach((seq, index) => {
                const position = seq.position || seq.Position || null;
                
                if (position) {
                    // Parse position: "1 A01" -> plateNumber = 1, well = "A01"
                    // Hoặc "A01" (chỉ có well, không có plate number)
                    let plateNumber = 1;
                    let well = null;
                    
                    const match = position.match(/^(\d+)\s+(.+)$/);
                    if (match) {
                        plateNumber = parseInt(match[1]);
                        well = match[2].trim();
                    } else {
                        // Nếu không có plate number, thử parse well trực tiếp
                        const wellMatch = position.match(/^([A-H])(\d{1,2})$/i);
                        if (wellMatch) {
                            well = wellMatch[0].toUpperCase();
                            // Nếu well có format A01, A1, etc., normalize thành A01
                            if (well.length === 2) {
                                well = well.charAt(0) + '0' + well.charAt(1);
                            }
                        }
                    }
                    
                    if (well) {
                        if (!plates[plateNumber]) {
                            plates[plateNumber] = {};
                        }
                        plates[plateNumber][well] = seq;
                    }
                }
            });
            
            // Nếu không có position, tính dựa trên số lượng sequences
            if (Object.keys(plates).length === 0) {
                const sequencesPerPlate = 96;
                const numPlates = Math.ceil(oligoData.length / sequencesPerPlate);
                const rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
                const cols = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
                
                let seqIdx = 0;
                for (let plateIdx = 1; plateIdx <= numPlates; plateIdx++) {
                    if (!plates[plateIdx]) {
                        plates[plateIdx] = {};
                    }
                    
                    for (let colIdx = 0; colIdx < cols.length && seqIdx < oligoData.length; colIdx++) {
                        for (let rowIdx = 0; rowIdx < rows.length && seqIdx < oligoData.length; rowIdx++) {
                            const wellId = `${rows[rowIdx]}${cols[colIdx]}`;
                            plates[plateIdx][wellId] = oligoData[seqIdx];
                            seqIdx++;
                        }
                    }
                }
            }
            
            // Render plates
            container.innerHTML = '';
            const plateNumbers = Object.keys(plates).sort((a, b) => parseInt(a) - parseInt(b));
            
            plateNumbers.forEach(plateNum => {
                const plateData = plates[plateNum];
                const plateDiv = document.createElement('div');
                plateDiv.className = 'plate-container';
                plateDiv.style.cssText = 'border: 1px solid #ddd; margin: 20px 0; padding: 15px; border-radius: 5px; background: #fff;';
                
                plateDiv.innerHTML = `
                    <div class="plate-title" style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                        <span style="font-weight: bold; font-size: 16px;">{{ app()->getLocale() === 'en' ? 'Add label for plate' : 'Thêm nhãn cho plate' }}</span>
                        <span style="font-weight: bold; font-size: 20px; color: #007bff;">${plateNum}</span>
                    </div>
                    ${generate96WellPlateForCart(parseInt(plateNum), plateData)}
                `;
                
                container.appendChild(plateDiv);
            });
        }
        
        // ✅ Function để generate 96-well plate grid
        function generate96WellPlateForCart(plateNumber, plateData) {
            const rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
            const cols = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
            
            let gridHTML = '<div class="plate-grid" style="display: grid; grid-template-columns: 30px repeat(12, 1fr); grid-template-rows: 30px repeat(8, 1fr); gap: 1px; background: #ddd; overflow-x: auto;">';
            
            // Empty corner cell
            gridHTML += '<div class="plate-label" style="display: flex; align-items: center; justify-content: center; background: #f8f9fa; font-weight: bold;"></div>';
            
            // Column headers (01-12)
            cols.forEach(col => {
                gridHTML += `<div class="plate-label plate-col-header" style="display: flex; align-items: center; justify-content: center; background: #f8f9fa; font-weight: bold; padding: 4px;">${col}</div>`;
            });
            
            // Rows A-H with wells
            rows.forEach(row => {
                // Row label
                gridHTML += `<div class="plate-label plate-row-header" style="display: flex; align-items: center; justify-content: center; background: #f8f9fa; font-weight: bold; padding: 4px;">${row}</div>`;
                
                // Wells
                cols.forEach(col => {
                    const wellId = `${row}${col}`;
                    const sequence = plateData[wellId];
                    const isFilled = !!sequence;
                    const wellClass = isFilled ? 'filled' : 'empty';
                    const wellText = isFilled ? (sequence.name || wellId) : wellId;
                    const wellStyle = isFilled 
                        ? 'background: #d1ecf1; font-weight: bold; color: #333; font-size: 10px; padding: 2px;'
                        : 'background: #f8f9fa; color: #999; font-size: 10px; padding: 2px;';
                    
                    gridHTML += `<div class="plate-well ${wellClass}" data-well="${wellId}" data-plate="${plateNumber}" style="min-width: 40px; min-height: 40px; display: flex; align-items: center; justify-content: center; ${wellStyle} word-break: break-word; overflow: hidden; text-overflow: ellipsis;" title="${isFilled ? (sequence.name || '') : ''}">${wellText}</div>`;
                });
            });
            
            gridHTML += '</div>';
            return gridHTML;
        }
    });
</script>

@endsection
@extends('frontend.homepage.layout')
@section('content')
<div class="container my-order-container">
    <div class="row">
        <div class="col-12 col-md-4 col-lg-3">
            @include('frontend.auth.customer.components.sidebar')
        </div>
        <div class="col-12 col-md-8 col-lg-9">
            <h2 class="text-center mb-4 page-title">
                <i class="fas fa-comments"></i>
                Hỗ Trợ Đơn Hàng Của Bạn
            </h2>
            
            <div class="order-support-section">
                <div class="ibox">
                    <div class="ibox-title" style="background: #EEFFFF; border-bottom: 2px solid #72ACD6;">
                        <h3 style="margin: 0; color: #0D0C55; font-family: 'Montserrat', sans-serif; font-weight: 700;">
                            <i class="fa fa-shopping-bag" style="color: #72ACD6; margin-right: 10px;"></i>
                            Chọn đơn hàng cần hỗ trợ
                        </h3>
                        <p style="margin: 10px 0 0 0; color: #666; font-size: 14px;">
                            Vui lòng chọn đơn hàng bạn muốn được hỗ trợ (ví dụ: thay đổi địa chỉ nhận hàng, số điện thoại, ...)
                        </p>
                    </div>
                    <div class="ibox-content" style="padding: 20px;">
                        @if($orders->count() > 0)
                            <div class="orders-list" style="display: grid; gap: 15px;">
                                @foreach($orders as $order)
                                    @php
                                        $statusBadge = '';
                                        $statusText = 'Mới';
                                        $badgeClass = 'badge-primary';
                                        
                                        if($order->confirm === 'cancle') {
                                            $statusText = 'Đã hủy';
                                            $badgeClass = 'badge-danger';
                                        } elseif($order->confirm === 'confirm') {
                                            $statusText = 'Đã xác nhận';
                                            $badgeClass = 'badge-warning';
                                        } elseif($order->payment === 'paid') {
                                            $statusText = 'Đã thanh toán';
                                            $badgeClass = 'badge-success';
                                        }
                                    @endphp
                                    <div class="order-item-card" onclick="selectOrderForSupport({{ $order->id }}, '{{ $order->code ?? $order->id }}')" style="padding: 20px; background: white; border: 2px solid #EEFFFF; border-radius: 12px; cursor: pointer; transition: all 0.3s ease; position: relative;">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                            <div>
                                                <h4 style="margin: 0; color: #0D0C55; font-size: 18px; font-weight: 700;">
                                                    <i class="fa fa-shopping-bag" style="color: #72ACD6; margin-right: 8px;"></i>
                                                    Đơn hàng #{{ $order->code ?? $order->id }}
                                                </h4>
                                            </div>
                                            <span class="badge {{ $badgeClass }}" style="padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                                                {{ $statusText }}
                                            </span>
                                        </div>
                                        <div style="display: flex; gap: 20px; font-size: 14px; color: #666;">
                                            <div>
                                                <i class="fa fa-calendar" style="margin-right: 5px; color: #72ACD6;"></i>
                                                {{ \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }}
                                            </div>
                                            <div>
                                                <i class="fa fa-chevron-right" style="color: #72ACD6;"></i>
                                                <span style="color: #72ACD6; font-weight: 600;">Click để chat hỗ trợ</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div style="text-align: center; padding: 40px;">
                                <i class="fa fa-shopping-bag" style="font-size: 64px; color: #ddd; margin-bottom: 20px;"></i>
                                <p style="color: #666; font-size: 16px;">Bạn chưa có đơn hàng nào.</p>
                                <a href="{{ route('product.catalogue.index') }}" class="btn btn-primary" style="margin-top: 20px; padding: 10px 30px; border-radius: 25px;">
                                    <i class="fa fa-shopping-cart" style="margin-right: 8px;"></i>
                                    Tiếp tục mua sắm
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
function selectOrderForSupport(orderId, orderCode) {
    // Kiểm tra xem chat widget có tồn tại không
    if (typeof toggleAdminChat === 'function') {
        // Mở chat
        toggleAdminChat();
        // Đợi một chút để chat mở hoàn toàn, sau đó hiển thị order selection
        setTimeout(function() {
            if (typeof showOrderSelection === 'function') {
                showOrderSelection();
            }
            // Tự động chọn đơn hàng sau khi danh sách load xong
            setTimeout(function() {
                if (typeof selectOrder === 'function') {
                    selectOrder(orderId, orderCode);
                }
            }, 500);
        }, 300);
    } else {
        // Nếu chat widget chưa load, thử lại sau 1 giây
        setTimeout(function() {
            if (typeof toggleAdminChat === 'function') {
                toggleAdminChat();
                setTimeout(function() {
                    if (typeof showOrderSelection === 'function') {
                        showOrderSelection();
                    }
                    setTimeout(function() {
                        if (typeof selectOrder === 'function') {
                            selectOrder(orderId, orderCode);
                        }
                    }, 500);
                }, 300);
            } else {
                alert(@json(__('messages.chat.widget_loading')));
            }
        }, 1000);
    }
}
</script>
@endsection

@section('css')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
    /* Fonts */
    * {
        font-family: 'SVN-Shape', sans-serif;
    }
    
    /* Ensure Bootstrap grid works correctly - only if Bootstrap is not loaded */
    .my-order-container .row {
        display: flex !important;
        flex-wrap: wrap !important;
        margin-right: -15px;
        margin-left: -15px;
    }
    
    .my-order-container .row > [class*="col-"] {
        position: relative;
        width: 100%;
        padding-right: 15px;
        padding-left: 15px;
    }
    
    @media (min-width: 768px) {
        .my-order-container .col-md-4 {
            flex: 0 0 auto;
            width: 33.33333333% !important;
        }
        .my-order-container .col-md-8 {
            flex: 0 0 auto;
            width: 66.66666667% !important;
        }
    }
    
    @media (min-width: 992px) {
        .my-order-container .col-lg-3 {
            flex: 0 0 auto;
            width: 25% !important;
        }
        .my-order-container .col-lg-9 {
            flex: 0 0 auto;
            width: 75% !important;
        }
    }
    
    /* Container styling */
    .my-order-container {
        padding-bottom: 80px !important;
        margin-bottom: 50px;
    }
    
    /* Page title styling */
    .page-title {
        font-family: 'Montserrat', sans-serif;
        color: #0D0C55;
        font-weight: 700;
        font-size: 32px;
        margin-bottom: 30px !important;
        letter-spacing: 0.5px;
    }
    
    .page-title i {
        color: #72ACD6;
        margin-right: 10px;
    }
    
    /* Sidebar styling */
    .list-group {
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        border-radius: 16px;
        overflow: hidden;
        background: white;
        margin-bottom: 20px;
    }
    
    .list-group-item {
        border: none;
        border-bottom: 1px solid #f0f0f0;
        padding: 15px 20px;
        transition: all 0.3s ease;
        font-weight: 500;
        color: #4b5563;
    }
    
    .list-group-item:last-child {
        border-bottom: none;
    }
    
    .list-group-item:hover {
        background: linear-gradient(to right, #EEFFFF 0%, #fff 100%);
        padding-left: 28px;
        color: #0D0C55;
    }
    
    .list-group-item.active {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        font-weight: 600;
        box-shadow: 0 4px 12px rgba(13, 12, 85, 0.4);
    }
    
    .list-group-item.active:hover {
        background: linear-gradient(135deg, #72ACD6 0%, #0D0C55 100%);
        padding-left: 28px;
    }
    
    .list-group-item i {
        margin-right: 8px;
        width: 20px;
        text-align: center;
    }
    
    body { 
        background-color: #f5f5f5; 
    }
    
    /* Order Support Section */
    .order-support-section {
        background-color: #fff;
        padding: 20px;
        border-radius: 5px;
    }
    
    .ibox {
        background-color: #fff;
        border: 1px solid #ddd;
        border-radius: 5px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }
    
    .ibox-title {
        background: #EEFFFF;
        padding: 20px;
        border-top-left-radius: 5px;
        border-top-right-radius: 5px;
        border-bottom: 2px solid #72ACD6;
    }
    
    .ibox-title h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 600;
        color: #333;
    }
    
    .ibox-content {
        padding: 20px;
    }
    
    /* Order Item Card */
    .order-item-card {
        padding: 20px;
        background: white;
        border: 2px solid #EEFFFF;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
    }
    
    .order-item-card:hover {
        border-color: #72ACD6 !important;
        transform: translateX(5px);
        box-shadow: 0 4px 12px rgba(114, 172, 214, 0.2);
    }
    
    /* Badge Styles */
    .badge {
        display: inline-block;
        padding: 6px 12px;
        font-size: 14px;
        font-weight: 600;
        line-height: 1;
        text-align: center;
        white-space: nowrap;
        vertical-align: baseline;
        border-radius: 4px;
    }
    
    .badge-primary {
        background-color: #3b82f6;
        color: white;
    }
    
    .badge-danger {
        background-color: #e74c3c;
        color: white;
    }
    
    .badge-warning {
        background-color: #f39c12;
        color: white;
    }
    
    .badge-success {
        background-color: #27ae60;
        color: white;
    }
    
    .badge i {
        margin-right: 5px;
    }
    
    /* Button Styles */
    .btn-primary {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        border: none;
        padding: 10px 30px;
        border-radius: 25px;
        font-weight: 600;
        text-decoration: none;
        display: inline-block;
        transition: all 0.3s ease;
        font-family: 'Montserrat', sans-serif;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(13, 12, 85, 0.3);
        color: white;
        text-decoration: none;
    }
    
    /* Orders List */
    .orders-list {
        display: grid;
        gap: 15px;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .page-title {
            font-size: 24px;
        }
        
        .order-item-card {
            padding: 15px;
        }
        
        .order-item-card h4 {
            font-size: 16px;
        }
        
        .orders-list {
            gap: 10px;
        }
    }
</style>
@endsection


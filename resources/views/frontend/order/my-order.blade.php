@extends('frontend.homepage.layout')
@php
    // Kiểm tra route name (chỉ dùng .html suffix)
    $isMyOrderRoute = request()->routeIs('my-order.index.html');
    $isBookingRoute = request()->routeIs('customer.bookings.html');
@endphp
@section('title', $isBookingRoute ? __('messages.my_order.booking_history') : __('messages.my_order.my_orders'))
@section('content')
<div class="container my-order-container">
    <div class="row">
        <div class="col-12 col-md-4 col-lg-3">
            @include('frontend.auth.customer.components.sidebar')
        </div>
        <div class="col-12 col-md-8 col-lg-9">
            <h2 class="text-center mb-4 page-title">
                <i class="fas fa-shopping-bag"></i>
                {{ $isBookingRoute ? __('messages.my_order.booking_history') : __('messages.my_order.my_orders') }}
            </h2>
            
            <style>
                /* Fonts */
                * {
                    font-family: 'SVN-Shape', sans-serif;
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
                
                .alert-info {
                    min-height: 80px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 18px;
                    border-radius: 12px;
                    background: linear-gradient(135deg, rgba(13, 12, 85, 0.1) 0%, rgba(114, 172, 214, 0.1) 100%);
                    border: 2px dashed #72ACD6;
                    color: #0D0C55;
                    font-weight: 600;
                }
                .alert-success {
                    min-height: 64px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 16px;
                    border-radius: 12px;
                    background: linear-gradient(135deg, rgba(16,185,129,0.10) 0%, rgba(59,130,246,0.06) 100%);
                    border: 2px dashed #10b981;
                    color: #065f46;
                    font-weight: 600;
                }
                .alert-danger {
                    min-height: 64px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 16px;
                    border-radius: 12px;
                    background: linear-gradient(135deg, rgba(239,68,68,0.08) 0%, rgba(249,115,22,0.06) 100%);
                    border: 2px dashed #ef4444;
                    color: #991b1b;
                    font-weight: 600;
                }
                /* Pagination */
                .pagination-container {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 12px;
                    background: #fff;
                    padding: 12px 16px;
                    border-radius: 12px;
                    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
                    margin-top: -10px;
                    margin-bottom: 24px;
                }
                .pagination-summary { color: #6b7280; font-size: 14px; }
                .pagination { list-style: none; display: flex; gap: 6px; margin: 0; padding: 0; }
                .page-link {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    min-width: 38px;
                    height: 38px;
                    padding: 0 12px;
                    border-radius: 10px;
                    text-decoration: none;
                    color: #374151;
                    background: #f3f4f6;
                    transition: all 0.2s ease;
                    font-weight: 600;
                    border: none;
                }
                .page-link:hover { background: #e5e7eb; }
                .page-item.active .page-link { background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%); color: #fff; box-shadow: 0 2px 8px rgba(13,12,85,0.35); }
                .page-item.disabled .page-link { opacity: 0.5; pointer-events: none; }
            </style>
            @if(session('success') || session('error'))
                <div class="mb-3">
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                </div>
            @endif
            @if($isMyOrderRoute)
                <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
                <style>
                /* Order filter bar - same as booking */
                .booking-filter { display:flex; flex-wrap:wrap; gap: 14px 16px; }
                .filters-row {
                    display:flex;
                    align-items:center;
                    gap: 12px;
                    flex-wrap: nowrap;
                    white-space: nowrap;
                    overflow-x: auto;
                    width: 100%;
                }
                .filters-row .filter-item { display:flex; align-items:center; flex: 0 0 auto; margin: 0 !important; }
                .filters-row .filter-item > * { display:inline-block; vertical-align: middle; align-self: center; }
                .booking-filter .filter-item { margin-right: 0; }
                .booking-filter .form-select,
                .booking-filter .form-control {
                    width: auto;
                    max-width: none;
                    height: 38px !important;
                    background: #fff;
                    border: 1px solid #D1D5DB;
                    border-radius: 6px;
                    padding: 6px 12px !important;
                    font-size: 14px;
                    color: #111827;
                    line-height: 1.25;
                    margin: 0 !important;
                    box-sizing: border-box;
                    transition: border-color .15s ease, box-shadow .15s ease;
                }
                .booking-filter .form-select {
                    appearance: none;
                    -webkit-appearance: none;
                    -moz-appearance: none;
                    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' viewBox='0 0 24 24' stroke='%236B7280' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
                    background-repeat: no-repeat;
                    background-position: right 10px center;
                    background-size: 14px 14px;
                    padding-right: 34px;
                }
                .booking-filter .w-status { min-width: 160px; }
                .booking-filter .w-date { min-width: 180px; }
                .booking-filter .form-select:hover,
                .booking-filter .form-control:hover { border-color: #94A3B8; }
                .booking-filter .form-select:focus,
                .booking-filter .form-control:focus {
                    border-color: #72ACD6;
                    box-shadow: 0 0 0 2px rgba(114,172,214,.25);
                    outline: none;
                }
                .booking-filter .form-control::placeholder { color: #6B7280; }
                @media (max-width: 576px){
                    .booking-filter .form-select,
                    .booking-filter .form-control { height: 34px; }
                }
                </style>
                <form method="get" class="booking-filter mb-3">
                    <div class="filters-row">
                        <div class="filter-item">
                            <select name="status" class="form-select w-status" onchange="this.form.submit()">
                                <option value="">{{ __('messages.my_order.filter_select_status') }}</option>
                                <option value="pending" {{ ($activeStatus ?? '')==='pending' ? 'selected' : '' }}>{{ __('messages.my_order.pending_confirmation') }}</option>
                                <option value="confirmed" {{ ($activeStatus ?? '')==='confirmed' ? 'selected' : '' }}>{{ __('messages.my_order.confirmed') }}</option>
                                <option value="paid" {{ ($activeStatus ?? '')==='paid' ? 'selected' : '' }}>{{ __('messages.my_order.paid') }}</option>
                                <option value="cancelled" {{ ($activeStatus ?? '')==='cancelled' ? 'selected' : '' }}>{{ __('messages.my_order.cancelled') }}</option>
                    </select>
                        </div>
                        <div class="filter-item">
                            <input type="text" class="form-control w-date" name="q" value="{{ $orderFilters['q'] ?? '' }}" placeholder="{{ __('messages.my_order.filter_order_id_placeholder') }}" onchange="this.form.submit()">
                        </div>
                    </div>
                </form>
            @endif
            @php
                // Kiểm tra route name (hỗ trợ cả .html suffix)
                $isMyOrderRoute = request()->routeIs('my-order.index') || request()->routeIs('my-order.index.html');
                $isBookingRoute = request()->routeIs('customer.bookings') || request()->routeIs('customer.bookings.html');
                
                // Kiểm tra orders có dữ liệu không (hỗ trợ pagination object)
                $hasOrders = false;
                if ($isMyOrderRoute && isset($orders)) {
                    $hasOrders = ($orders instanceof \Illuminate\Pagination\LengthAwarePaginator) 
                        ? $orders->count() > 0 
                        : (is_array($orders) ? count($orders) > 0 : !empty($orders));
                }
                
                // Kiểm tra bookings có dữ liệu không
                $hasBookings = false;
                if ($isBookingRoute && isset($bookingGroups)) {
                    $hasBookings = is_array($bookingGroups) ? count($bookingGroups) > 0 : !empty($bookingGroups);
                }
            @endphp
            
            @if(($isMyOrderRoute && !$hasOrders) || ($isBookingRoute && !$hasBookings))
                <div class="alert alert-info text-center mt-4">
                    {{ $isBookingRoute ? __('messages.my_order.no_bookings') : __('messages.my_order.no_orders') }}
                    @if($isMyOrderRoute)
                        <div class="mt-3">
                            <a href="{{ write_url('san-pham') }}" class="btn btn-primary" style="border-radius: 999px; padding: 10px 18px; font-weight: 600;">{{ __('messages.my_order.continue_shopping') }}</a>
                        </div>
                    @endif
                </div>
            @endif
            @if($isMyOrderRoute && $hasOrders)
                <style>
                /* Order table - same styling as booking table */
                .booking-table {
                    width: 100%;
                    border-collapse: separate;
                    border-spacing: 0;
                    background: #fff;
                    border-radius: 16px;
                    box-shadow: 0 4px 24px #e0e7ef;
                    overflow: hidden;
                    margin-bottom: 32px;
                }
                .booking-table th, .booking-table td {
                    padding: 16px 18px;
                    border-bottom: 1px solid #f0f0f0;
                    text-align: left;
                    vertical-align: middle;
                    font-size: 15px;
                }
                .booking-table th {
                    background: #EEFFFF;
                    font-weight: 600;
                    color: #0D0C55;
                    letter-spacing: 0.5px;
                    font-family: 'Montserrat', sans-serif;
                }
                .booking-table tr:last-child td {
                    border-bottom: none;
                }
                .booking-table tbody tr:hover {
                    background: #EEFFFF;
                    transition: background 0.2s;
                }
                .booking-table tbody td:nth-child(2) {
                    font-weight: 700;
                    color: #0D0C55;
                    font-size: 16px;
                }
                /* Order button styles - same as booking */
                .order-btn {
                    display: inline-block;
                    padding: 6px 18px;
                    border-radius: 5px;
                    color: #fff;
                    font-weight: 600;
                    font-size: 14px;
                    border: none;
                    margin-right: 6px;
                    margin-bottom: 2px;
                }
                .order-btn.paid { background: #1c84c6; }
                .order-btn.pending { background: #3b82f6; } /* Mới đặt - Xanh dương */
                .order-btn.cancelled { background: #e74c3c; } /* Đã hủy - Đỏ */
                .order-btn.shipping { background: #2ecc71; } /* Đang giao hàng - Xanh lá nhạt */
                .order-btn.completed { background: #27ae60; } /* Đã hoàn thành - Xanh lá đậm */
                .order-btn.processing { background: #f39c12; } /* Đang xử lý - Vàng */
                .order-btn.awaiting-payment { background: #9b59b6; } /* Chờ xác nhận/Chờ thanh toán - Tím */
                .order-btn.unknown { background: #888; }
                .order-btn.price { background: #72ACD6; color: #fff; }
                .order-btn.price.price-paid { background: #16a34a; }
                /* Action buttons */
                .btn-action {
                    border: none;
                    border-radius: 50%;
                    width: 38px;
                    height: 38px;
                    color: #fff;
                    font-size: 18px;
                    background: #72ACD6;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    transition: all 0.2s;
                    box-shadow: 0 2px 8px rgba(13, 12, 85, 0.2);
                    margin-right: 6px;
                    cursor: pointer;
                    text-decoration: none;
                }
                .btn-action:hover { 
                    background: #0D0C55; 
                    transform: translateY(-1px);
                }
                .btn-cancel-action {
                    background: #F4763E !important;
                }
                .btn-cancel-action:hover {
                    background: #d85f28 !important;
                }
                .btn-chat-action {
                    background: #17a2b8 !important;
                }
                .btn-chat-action:hover {
                    background: #138496 !important;
                }
                @media (max-width: 900px) {
                    .booking-table th, .booking-table td { padding: 10px 8px; font-size: 13px; }
                }
                @media (max-width: 768px) {
                    .booking-table {
                        display: block;
                        overflow-x: auto;
                        -webkit-overflow-scrolling: touch;
                    }
                    .booking-table thead,
                    .booking-table tbody,
                    .booking-table tr {
                        display: table;
                        width: 100%;
                        table-layout: fixed;
                    }
                    .booking-table th, .booking-table td {
                        padding: 10px 6px;
                        font-size: 12px;
                    }
                    .order-btn {
                        font-size: 12px;
                        padding: 4px 12px;
                    }
                    .btn-action {
                        width: 32px;
                        height: 32px;
                        font-size: 14px;
                    }
                }
                @media (max-width: 480px) {
                    .booking-table th, .booking-table td {
                        padding: 8px 4px;
                        font-size: 11px;
                    }
                    .order-btn {
                        font-size: 11px;
                        padding: 3px 10px;
                    }
                    .btn-action {
                        width: 28px;
                        height: 28px;
                        font-size: 12px;
                    }
                }
                </style>
                <table class="booking-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('messages.my_order.order_code') }}</th>
                            <th>{{ __('messages.my_order.order_date') }}</th>
                            <th>{{ __('messages.my_order.order_group') }}</th>
                            <th>{{ __('messages.my_order.total_amount') }}</th>
                            <th>{{ __('messages.my_order.status') }}</th>
                            <th>{{ __('messages.my_order.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($orders as $order)
                                @php
                                    $createdAt = $order->created_at instanceof \Carbon\Carbon ? $order->created_at : \Carbon\Carbon::parse($order->created_at);
                                    $minutesDiff = now()->diffInMinutes($createdAt);
                                    $withinTwoHours = $minutesDiff <= 120;
                                    
                                    // Logic hủy đơn hàng: tất cả đơn hàng (kể cả công nợ) chỉ hủy khi chưa thanh toán, trong vòng 2 tiếng và chưa chuyển vào QL sản xuất
                                    // Đảm bảo load relationship productions nếu chưa có
                                    if (!$order->relationLoaded('productions')) {
                                        $order->load('productions');
                                    }
                                    $hasProductions = $order->productions->isNotEmpty();
                                    
                                    $canCancel = $order->payment !== 'paid' && 
                                               $order->confirm !== 'cancle' && 
                                               $withinTwoHours &&
                                               !$hasProductions;
                                    $cancelTitle = $withinTwoHours ? __('messages.my_order.cancel_order_time_remaining') . ' ' . (120 - $minutesDiff) . ' ' . __('messages.my_order.minutes') : __('messages.my_order.cancel_time_expired');

                                    // Chuẩn hóa trạng thái đơn hàng cho cả badge và màu tiền
                                    $orderStatusInfo = \App\Helpers\OrderHelper::getOrderStatus($order, 'frontend');
                                    $statusText = $orderStatusInfo['text'];
                                    $statusClass = '';
                                    switch($orderStatusInfo['status']) {
                                        case 'cancelled':
                                            $statusClass = 'cancelled';
                                            break;
                                        case 'completed':
                                            $statusClass = 'completed';
                                            break;
                                        case 'shipping':
                                            $statusClass = 'shipping';
                                            break;
                                        case 'processing':
                                            $statusClass = 'processing';
                                            break;
                                        case 'awaiting_payment':
                                            $statusClass = 'awaiting-payment';
                                            break;
                                        case 'new':
                                            $statusClass = 'pending';
                                            break;
                                        default:
                                            $statusClass = 'unknown';
                                            break;
                                    }

                                    // Chỉ đổi màu khi đơn online đã xác nhận thanh toán
                                    $amountBadgeClass = ($order->method === 'online' && $order->payment === 'paid')
                                        ? 'price-paid'
                                        : '';
                                @endphp
                                <tr>
                                <td>{{ $loop->iteration }}</td>
                                    <td>#{{ $order->code ?? $order->id }}</td>
                                    <td>{{ $order->created_at->format('d/m/Y') }}</td>
                                    <td>
                                        @php
                                            // Lấy tất cả nhóm sản phẩm từ các sản phẩm trong đơn hàng
                                            $catalogueNames = [];
                                            if ($order->products) {
                                                foreach ($order->products as $product) {
                                                    if ($product->product_catalogue_id && isset($productCatalogues[$product->product_catalogue_id])) {
                                                        $catalogueName = $productCatalogues[$product->product_catalogue_id];
                                                        if (!in_array($catalogueName, $catalogueNames)) {
                                                            $catalogueNames[] = $catalogueName;
                                                        }
                                                    }
                                                }
                                            }
                                            $displayName = !empty($catalogueNames) ? implode(', ', $catalogueNames) : 'N/A';
                                        @endphp
                                        <span style="color: #666; font-size: 14px;">{{ e($displayName) }}</span>
                                    </td>
                                <td>
                                    @php
                                        $cartTotal = (int)($order->cart['cartTotal'] ?? 0); // Đã trừ discount
                                        $shippingFee = (int)($order->shipping ?? 0);
                                        $vatAmount = (float)($order->vat_amount ?? 0);
                                        
                                        // ✅ Logic mới: Giá sản phẩm đã bao gồm VAT
                                        // Chỉ hiển thị VAT như một dòng riêng nếu đơn hàng cũ có vat_amount > 0
                                        if ($vatAmount > 0) {
                                            // Đơn hàng cũ: Tính vat_rate từ vat_amount đã lưu
                                            if ($order->vat_rate !== null && $order->vat_rate > 0) {
                                                $vatRate = (float)$order->vat_rate;
                                            } elseif ($vatAmount > 0 && $cartTotal > 0) {
                                                // Tính ngược lại từ vat_amount và cartTotal để lấy rate cũ
                                                $vatRate = round(($vatAmount / ($cartTotal - $vatAmount)) * 100, 2);
                                            } else {
                                                $vatRate = 10; // VAT rate mặc định (không dùng system config nữa)
                                            }
                                            // Tổng thanh toán = cartTotal (chưa có VAT) + VAT + Phí giao hàng
                                            $totalPayment = max(($cartTotal - $vatAmount) + $vatAmount + $shippingFee, 0);
                                        } else {
                                            // Đơn hàng mới: Giá đã bao gồm VAT, không cần hiển thị VAT riêng
                                            $vatRate = null;
                                            // Tổng thanh toán = cartTotal (đã bao gồm VAT) + Phí giao hàng
                                            $totalPayment = max($cartTotal + $shippingFee, 0);
                                        }
                                    @endphp
                                    <span class="order-btn price {{ $amountBadgeClass }}">{{ number_format($totalPayment, 0, ',', '.') }} VNĐ</span>
                                </td>
                                    <td>
                                        <span class="order-btn {{ $statusClass }}">{{ $statusText }}</span>
                                    </td>
                                    <td>
                                            @if($canCancel)
                                                <form method="POST" action="{{ route('my-order.cancel', ['code' => $order->code]) }}" style="display: inline-block;" onsubmit="return confirm(@json(__('messages.my_order.cancel_order_confirm_code', ['code' => $order->code ?? $order->id])))">
                                                    @csrf
                                            <button type="submit" class="btn-action btn-cancel-action" title="{{ $cancelTitle }}">
                                                <i class="fa fa-times"></i>
                                                    </button>
                                                </form>
                                            @endif
                                    <a href="{{ route('my-order.detail', $order->code) }}" class="btn-action" title="{{ __('messages.my_order.view') }}">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <button type="button" class="btn-action btn-chat-action btn-chat-order" data-order-id="{{ $order->id }}" data-order-code="{{ $order->code ?? $order->id }}" title="{{ __('messages.my_order.chat_order_support') }}">
                                        <i class="fa fa-comments"></i>
                                    </button>
                                    </td>
                                </tr>
                            @endforeach
                    </tbody>
                </table>
                @if($orders->hasPages())
                    <div class="pagination-container">
                        <span class="pagination-summary">{{ __('messages.my_order.pagination_showing', ['from' => $orders->firstItem(), 'to' => $orders->lastItem(), 'total' => $orders->total()]) }}</span>
                        <ul class="pagination">
                            <li class="page-item {{ $orders->onFirstPage() ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ $orders->previousPageUrl() ?: '#' }}" aria-label="Previous">&laquo;</a>
                            </li>
                            @php
                                $start = max(1, $orders->currentPage() - 2);
                                $end = min($orders->lastPage(), $orders->currentPage() + 2);
                            @endphp
                            @for($i = $start; $i <= $end; $i++)
                                <li class="page-item {{ $i == $orders->currentPage() ? 'active' : '' }}">
                                    <a class="page-link" href="{{ $orders->url($i) }}">{{ $i }}</a>
                                </li>
                            @endfor
                            <li class="page-item {{ $orders->currentPage() == $orders->lastPage() ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ $orders->nextPageUrl() ?: '#' }}" aria-label="Next">&raquo;</a>
                            </li>
                        </ul>
                    </div>
                @endif
            @else
            <br>
            @endif
            @if(request()->routeIs('customer.bookings') || request()->routeIs('customer.bookings.html'))
                <h3>{{ __('messages.my_order.booking_history') }}</h3>
                <form method="get" class="booking-filter mb-3">
                    <div class="filters-row">
                    <div class="filter-item">
                        <select name="device_id" class="form-select w-device" onchange="this.form.submit()">
                            <option value="">{{ __('messages.my_order.select_device') }}</option>
                            @foreach(($devices ?? []) as $device)
                                <option value="{{ $device->id }}" {{ ($filters['device_id'] ?? '')==$device->id ? 'selected' : '' }}>{{ $device->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-item">
                        <select name="status" class="form-select w-status" onchange="this.form.submit()">
                            <option value="">{{ __('messages.my_order.filter_select_status') }}</option>
                            <option value="paid" {{ ($filters['status'] ?? '')==='paid' ? 'selected' : '' }}>{{ __('messages.my_order.paid') }}</option>
                            <option value="pending" {{ ($filters['status'] ?? '')==='pending' ? 'selected' : '' }}>{{ __('messages.my_order.pending_confirmation') }}</option>
                            <option value="cancelled" {{ ($filters['status'] ?? '')==='cancelled' ? 'selected' : '' }}>{{ __('messages.my_order.cancelled') }}</option>
                        </select>
                    </div>
                    <div class="filter-item">
                        <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="form-control w-date" placeholder="dd/mm/yyyy" onchange="this.form.submit()">
                    </div>
                    <div class="filter-item">
                        <select name="slot" class="form-select w-slot" onchange="this.form.submit()">
                            <option value="">{{ __('messages.my_order.select_time_slot') }}</option>
                            @foreach(($timeRanges ?? []) as $range)
                                <option value="{{ $range }}" {{ ($filters['slot'] ?? '')==$range ? 'selected' : '' }}>{{ $range }}</option>
                            @endforeach
                        </select>
                    </div>
                    </div>
                </form>
            @endif
            @if((request()->routeIs('customer.bookings') || request()->routeIs('customer.bookings.html')) && isset($bookingGroups) && count($bookingGroups))
                <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
                <style>
                /* Booking filter bar */
                .booking-filter { display:flex; flex-wrap:wrap; gap: 14px 16px; }
                .filters-row {
                    display:flex;
                    align-items:center;
                    gap: 12px;
                    flex-wrap: nowrap;    /* keep in one line */
                    white-space: nowrap;  /* guard against wrapping */
                    overflow-x: auto;
                    width: 100%;
                }
                .filters-row .filter-item { display:flex; align-items:center; flex: 0 0 auto; margin: 0 !important; }
                .filters-row .filter-item > * { display:inline-block; vertical-align: middle; align-self: center; }
                .booking-filter .filter-item { margin-right: 0; }
                .booking-filter .form-select,
                .booking-filter .form-control {
                    width: auto;          /* override bootstrap 100% width */
                    max-width: none;
                    height: 38px !important;
                    background: #fff;
                    border: 1px solid #D1D5DB; /* gray-300 */
                    border-radius: 6px;
                    padding: 6px 12px !important;
                    font-size: 14px;
                    color: #111827;
                    line-height: 1.25;
                    margin: 0 !important;
                    box-sizing: border-box;
                    transition: border-color .15s ease, box-shadow .15s ease;
                }
                /* custom arrow for selects */
                .booking-filter .form-select {
                    appearance: none;
                    -webkit-appearance: none;
                    -moz-appearance: none;
                    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' viewBox='0 0 24 24' stroke='%236B7280' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
                    background-repeat: no-repeat;
                    background-position: right 10px center;
                    background-size: 14px 14px;
                    padding-right: 34px;
                }
                /* wider controls */
                .booking-filter .w-device { min-width: 180px; }
                .booking-filter .w-status { min-width: 160px; }
                .booking-filter .w-date { min-width: 140px; }
                .booking-filter .w-slot { min-width: 160px; }
                .booking-filter .form-select:hover,
                .booking-filter .form-control:hover { border-color: #94A3B8; /* slate-400 */ }
                .booking-filter .form-select:focus,
                .booking-filter .form-control:focus {
                    border-color: #72ACD6;
                    box-shadow: 0 0 0 2px rgba(114,172,214,.25);
                    outline: none;
                }
                .booking-filter .form-control::placeholder { color: #6B7280; }
                @media (max-width: 576px){
                    .booking-filter .form-select,
                    .booking-filter .form-control { height: 34px; }
                }
                /* End filter bar */
                .booking-table {
                    width: 100%;
                    border-collapse: separate;
                    border-spacing: 0;
                    background: #fff;
                    border-radius: 16px;
                    box-shadow: 0 4px 24px #e0e7ef;
                    overflow: hidden;
                    margin-bottom: 32px;
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                }
                .booking-table th, .booking-table td {
                    padding: 16px 18px;
                    border-bottom: 1px solid #f0f0f0;
                    text-align: left;
                    vertical-align: middle;
                    font-size: 15px;
                }
                .booking-table th {
                    background: #EEFFFF;
                    font-weight: 600;
                    color: #0D0C55;
                    letter-spacing: 0.5px;
                }
                .booking-table tr:last-child td {
                    border-bottom: none;
                }
                .booking-table tr:hover {
                    background: #EEFFFF;
                    transition: background 0.2s;
                }
                .badge-status {
                    display: inline-block;
                    padding: 6px 18px;
                    border-radius: 16px;
                    font-size: 14px;
                    font-weight: 500;
                    box-shadow: 0 1px 4px #eee;
                }
                .badge-paid { background: #e6f4ea; color: #219653; }
                .badge-pending { background: #fff8e1; color: #e6a700; }
                .badge-cancelled { background: #fdecea; color: #dc3545; }
                .btn-action {
                    border: none;
                    border-radius: 50%;
                    width: 38px;
                    height: 38px;
                    color: #fff;
                    font-size: 18px;
                    background: #17a2b8;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    transition: background 0.2s;
                    box-shadow: 0 2px 8px #e0e7ef;
                }
                .btn-action:hover { background: #138496; }
                /* ID order/booking styling */
                .booking-table tbody td:nth-child(2) {
                    font-weight: 700;
                    color: #0D0C55;
                    font-size: 16px;
                }
                
                @media (max-width: 900px) {
                    .booking-table th, .booking-table td { padding: 10px 8px; font-size: 13px; }
                }
                @media (max-width: 768px) {
                    .booking-table {
                        display: block;
                        overflow-x: auto;
                        -webkit-overflow-scrolling: touch;
                    }
                    .booking-table thead,
                    .booking-table tbody,
                    .booking-table tr {
                        display: table;
                        width: 100%;
                        table-layout: fixed;
                    }
                    .booking-table th, .booking-table td {
                        padding: 10px 6px;
                        font-size: 12px;
                    }
                    .order-btn {
                        font-size: 12px;
                        padding: 4px 12px;
                    }
                    .btn-action {
                        width: 32px;
                        height: 32px;
                        font-size: 14px;
                    }
                }
                @media (max-width: 480px) {
                    .booking-table th, .booking-table td {
                        padding: 8px 4px;
                        font-size: 11px;
                    }
                    .order-btn {
                        font-size: 11px;
                        padding: 3px 10px;
                    }
                    .btn-action {
                        width: 28px;
                        height: 28px;
                        font-size: 12px;
                    }
                }
                </style>
                <table class="booking-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('messages.my_order.device') }}</th>
                            <th>{{ __('messages.my_order.lab_room') }}</th>
                            <th>{{ __('messages.my_order.booking_date') }}</th>
                            <th>{{ __('messages.my_order.time_slots') }}</th>
                            <th>{{ __('messages.my_order.status') }}</th>
                            <th>{{ __('messages.my_order.total_cost') }}</th>
                            <th>{{ __('messages.my_order.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bookingGroups as $i => $slots)
                            @php
                                $first = $slots->first();
                                $group = $first->booking_group;
                                $device = $first->device->name ?? '-';
                                $lab = $first->lab->name ?? ($first->device->lab->name ?? '-');
                                $date = \Carbon\Carbon::parse($first->booking_date)->format('d/m/Y');
                                $status = $first->status;
                                $slotsPerGroup = $first->device->required_slots ?? 1;
                                $totalGroups = ceil($slots->count() / $slotsPerGroup);
                                $devicePrice = $first->device->price ?? 0;
                                $deviceTotal = $totalGroups * $devicePrice;
                                // Lấy tổng tiền hóa chất cho group này
                                $chemicalTotal = \DB::table('booking_chemical_supply')
                                    ->where('booking_group', $group)
                                    ->sum(\DB::raw('price_at_booking * quantity'));
                                $total = $deviceTotal + $chemicalTotal;
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $device }}</td>
                                <td>{{ $lab }}</td>
                                <td>{{ $date }}</td>
                                <td>
                                    @php
                                        $sortedSlots = $slots->sortBy(function($slot) { return optional($slot->timeSlot)->start_time; })->values();
                                        $timeGroups = [];
                                        $currentGroup = [];
                                        foreach ($sortedSlots as $idx => $slot) {
                                            if (!optional($slot->timeSlot)) continue;
                                            if (empty($currentGroup)) {
                                                $currentGroup[] = $slot;
                                            } else {
                                                $prev = $currentGroup[count($currentGroup)-1];
                                                $prevEnd = optional($prev->timeSlot)->end_time ? \Carbon\Carbon::parse(optional($prev->timeSlot)->end_time)->format('H:i:s') : null;
                                                $currStart = optional($slot->timeSlot)->start_time ? \Carbon\Carbon::parse(optional($slot->timeSlot)->start_time)->format('H:i:s') : null;
                                                if ($prevEnd === $currStart) {
                                                    $currentGroup[] = $slot;
                                                } else {
                                                    $timeGroups[] = $currentGroup;
                                                    $currentGroup = [$slot];
                                                }
                                            }
                                        }
                                        if (!empty($currentGroup)) $timeGroups[] = $currentGroup;
                                    @endphp
                                    @foreach($timeGroups as $group)
                                        {{ \Carbon\Carbon::parse(optional($group[0]->timeSlot)->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse(optional($group[count($group)-1]->timeSlot)->end_time)->format('H:i') }}<br>
                                    @endforeach
                                </td>
                                <td>
                                    @if($first->status == 'paid')
                                        <span class="order-btn paid">{{ __('messages.my_order.paid') }}</span>
                                    @elseif($first->status == 'pending')
                                        <span class="order-btn pending">{{ __('messages.my_order.pending_confirmation') }}</span>
                                    @elseif($first->status == 'cancelled')
                                        <span class="order-btn cancelled">{{ __('messages.my_order.cancelled') }}</span>
                                    @else
                                        <span class="order-btn unknown">{{ __('messages.my_order.unknown') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="order-btn price">{{ number_format($total, 0, ',', '.') }} VNĐ</span>
                                </td>
                                <td>
                                    @php
                                        // Lấy booking_group thực tế (không phải individual_xxx)
                                        $actualGroup = $first->booking_group;
                                        if ($actualGroup) {
                                            $successRoute = (in_array($first->payment_method, ['token_wallet', 'accumulated_fund']))
                                                ? route('lab-booking.success-token.html', ['bookingId' => $actualGroup])
                                                : route('lab-booking.success.html', ['bookingId' => $actualGroup]);
                                        } else {
                                            // Nếu không có booking_group, dùng ID của booking đầu tiên
                                            $successRoute = route('customer.bookings.show', ['id' => $first->id]);
                                        }
                                    @endphp
                                    <a href="{{ $successRoute }}" class="btn-action" title="{{ __('messages.my_order.view') }}"><i class="fa fa-eye"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>

@endsection

@section('css')
<style>
    /* Container animation */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .container {
        animation: fadeInUp 0.6s ease-out;
    }
    
    /* Prevent overlap with footer */
    .my-order-container {
        padding-bottom: 80px !important;
        margin-bottom: 50px;
    }
    
    /* Background styling - removed to avoid footer overlap */
    
    
    /* Content area card - removed background to avoid footer overlap */
    .col-12.col-md-8.col-lg-9 {
        border-radius: 16px;
        padding: 30px 15px;
    }
    
    /* Ensure order table has white background */
    .order-table,
    .booking-table {
        background: white !important;
    }
    
    /* Page title spacing */
    .page-title {
        margin-top: 20px;
    }
    
    /* Responsive - đảm bảo sidebar hiển thị */
    @media (max-width: 767px) {
        .my-order-container {
            padding-bottom: 100px !important;
            margin-bottom: 70px;
        }
        
        .col-12.col-md-4.col-lg-3 {
            margin-bottom: 20px;
        }
        
        .col-12.col-md-8.col-lg-9 {
            padding: 20px 15px;
        }
    }
    
    /* Smooth scrollbar */
    ::-webkit-scrollbar {
        width: 10px;
        height: 10px;
    }
    
    ::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    
    ::-webkit-scrollbar-thumb {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        border-radius: 10px;
    }
    
    ::-webkit-scrollbar-thumb:hover {
        background: linear-gradient(135deg, #72ACD6 0%, #0D0C55 100%);
    }
</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
@endsection

@section('script')
<script>
/**
 * Mở chat hỗ trợ cho đơn hàng cụ thể
 * @param {number} orderId - ID của đơn hàng
 * @param {string} orderCode - Mã đơn hàng (để hiển thị)
 */
function openChatForOrder(orderId, orderCode) {
    // Kiểm tra xem chat widget có tồn tại không
    if (typeof selectOrder === 'undefined' || typeof openAdminChat === 'undefined') {
        // Nếu chat widget chưa được load, thử load lại hoặc hiển thị thông báo
        alert(@json(__('messages.chat.widget_loading')));
        return;
    }
    
    // Kiểm tra đăng nhập
    if (!window.isUserLoggedIn) {
        if (confirm(@json(__('messages.chat.login_required')))) {
            window.location.href = '{{ route("fe.auth.login.template") }}';
        }
        return;
    }
    
    // Mở chat widget
    if (!isAdminChatOpen) {
        openAdminChat();
    }
    
    // Chọn đơn hàng và load tin nhắn
    // Sử dụng setTimeout để đảm bảo chat đã mở hoàn toàn trước khi chọn đơn hàng
    setTimeout(function() {
        selectOrder(orderId, orderCode);
    }, 300);
}

// Gắn event listener cho các nút chat đơn hàng
document.addEventListener('DOMContentLoaded', function() {
    const chatButtons = document.querySelectorAll('.btn-chat-order');
    chatButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            const orderId = parseInt(this.getAttribute('data-order-id'));
            const orderCode = this.getAttribute('data-order-code');
            openChatForOrder(orderId, orderCode);
        });
    });
});
</script>
@endsection

<script>
    window.orderBackendI18n = @json(trans('order.backend.js'));
</script>
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']])

<div class="row" style="margin-bottom: 15px;">
    <div class="col-lg-12">
        <a href="{{ route('order.index') }}" class="btn btn-default btn-sm">
            <i class="fa fa-arrow-left"></i> {{ __('messages.order.detail.back_to_list') }}
        </a>
        
        @php
            $productionsCount = $order->productions()->count();
            $productsCount = $order->products()->count();
            $hasAllProductions = $productionsCount >= $productsCount && $productsCount > 0;
        @endphp
        
        @can('modules', 'production.index')
            @if(!$hasAllProductions)
                <form action="{{ route('order.transfer-to-production', $order->id) }}" method="POST" style="display: inline-block; margin-left: 10px;" onsubmit="return confirm(@json(__('order.backend.detail.confirm_transfer_production')));">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa fa-industry"></i> {{ __('order.backend.detail.btn_transfer_production') }}
                    </button>
                </form>
            @else
                <a href="{{ route('production.index') }}" class="btn btn-info btn-sm" style="margin-left: 10px;">
                    <i class="fa fa-industry"></i> {{ __('order.backend.detail.btn_view_production') }}
                </a>
            @endif
        @endcan

        <a href="{{ route('order.export-quote-from-detail', $order->id) }}" class="btn btn-success btn-sm" style="margin-left: 10px;" title="{{ __('order.backend.detail.export_quote_title') }}">
            <i class="fa fa-file-excel-o"></i> {{ __('order.backend.detail.btn_export_quote') }}
        </a>
    </div>
</div>

@php
    $logs = $order->notes ? (is_array($order->notes) ? $order->notes : json_decode($order->notes, true)) : [];
    $paymentLogs = collect($logs)->where('type','payment')->values();
    $paidAmount = $paymentLogs->sum(function($i){ return (float)($i['amount'] ?? 0); });
    $cartTotal = (int)($order->cart['cartTotal'] ?? 0); // Đã trừ discount (đã bao gồm VAT)
    $discount = (int)($order->promotion['discount'] ?? 0);
    $discountPercentStored = isset($order->promotion['discount_percent']) ? (float) $order->promotion['discount_percent'] : null;
    $orderPreVatSubtotal = 0;
    foreach ($order->products as $_p) {
        $_qty = (int) ($_p->pivot->qty ?? 1);
        $_po = is_array($_p->pivot->option ?? null) ? $_p->pivot->option : (json_decode($_p->pivot->option ?? '', true) ?: []);
        $_uIn = (float) ($_p->pivot->price ?? 0);
        $_uEx = (float) ($_p->pivot->priceOriginal ?? 0);
        $_vr = isset($_po['vat_rate']) && is_numeric($_po['vat_rate']) ? (float) $_po['vat_rate'] : null;
        if (!empty($_po['multiple_variants']) && $_uEx <= 0 && $_uIn > 0) {
            $_uEx = $_vr ? $_uIn / (1 + $_vr / 100) : $_uIn;
        } elseif ($_uEx <= 0 && $_uIn > 0) {
            $_vr = $_vr ?? (float) ($_p->vat_rate ?? 10);
            $_uEx = $_uIn / (1 + $_vr / 100);
        }
        $orderPreVatSubtotal += (int) round($_uEx * $_qty);
    }
    $discountPercentDisplay = null;
    if ($discount > 0 && $orderPreVatSubtotal > 0) {
        if ($discountPercentStored !== null && $discountPercentStored > 0) {
            $discountPercentDisplay = $discountPercentStored;
        } else {
            $discountPercentDisplay = round(($discount / $orderPreVatSubtotal) * 100, 2);
        }
    }
    $shippingRaw = $order->shipping ?? 0;
    $shippingFee = is_array($shippingRaw) ? (int)($shippingRaw['fee'] ?? 0) : (int)$shippingRaw;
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
        $totalPayable = max(($cartTotal - $vatAmount) + $vatAmount + $shippingFee, 0);
    } else {
        // Đơn hàng mới: Giá đã bao gồm VAT, không cần hiển thị VAT riêng
        $vatRate = null;
        // Tổng thanh toán = cartTotal (đã bao gồm VAT) + Phí giao hàng
        $totalPayable = max($cartTotal + $shippingFee, 0);
    }
    $isOligo = $oligoSequences->count() > 0;
    
    // Helper function để format date
    $formatDate = function($dateStr, $includeTime = false) {
        if (empty($dateStr)) {
            return $includeTime ? now()->format('d/m/Y H:i') : now()->format('d/m/Y');
        }
        
        // Nếu đã có format d/m/Y hoặc d/m/Y H:i thì giữ nguyên
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})(\s+\d{2}:\d{2})?$/', $dateStr, $matches)) {
            $firstPart = (int)$matches[1];
            $secondPart = (int)$matches[2];
            $timePart = $matches[4] ?? '';
            
            // Nếu số đầu tiên > 12, chắc chắn là d/m/Y (ngày), giữ nguyên
            if ($firstPart > 12) {
                return $dateStr;
            }
            
            // Nếu số thứ hai > 12, chắc chắn là m/d/Y (tháng), cần chuyển đổi
            if ($secondPart > 12) {
                return $matches[2] . '/' . $matches[1] . '/' . $matches[3] . $timePart;
            }
            
            // Nếu cả hai đều <= 12, ưu tiên parse như m/d/Y (vì controller lưu m/d/Y)
            // Thử parse như m/d/Y trước
            try {
                $carbon = \Carbon\Carbon::createFromFormat('m/d/Y', $matches[1] . '/' . $matches[2] . '/' . $matches[3]);
                return $carbon->format('d/m/Y') . $timePart;
            } catch (\Exception $e) {
                // Nếu không parse được, giữ nguyên (có thể đã là d/m/Y)
                return $dateStr;
            }
        }
        
        // Nếu có format m/d/Y hoặc d/m/Y (không có leading zero)
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $dateStr, $matches)) {
            $firstPart = (int)$matches[1];
            $secondPart = (int)$matches[2];
            $year = $matches[3];
            
            // Nếu số đầu tiên > 12, chắc chắn là d/m/Y, giữ nguyên
            if ($firstPart > 12) {
                return str_pad($firstPart, 2, '0', STR_PAD_LEFT) . '/' . str_pad($secondPart, 2, '0', STR_PAD_LEFT) . '/' . $year;
            }
            
            // Nếu số thứ hai > 12, chắc chắn là m/d/Y, cần chuyển đổi
            if ($secondPart > 12) {
                return str_pad($secondPart, 2, '0', STR_PAD_LEFT) . '/' . str_pad($firstPart, 2, '0', STR_PAD_LEFT) . '/' . $year;
            }
            
            // Nếu cả hai đều <= 12, ưu tiên parse như m/d/Y
            try {
                $carbon = \Carbon\Carbon::createFromFormat('m/d/Y', $dateStr);
                return $carbon->format('d/m/Y');
            } catch (\Exception $e) {
                // Nếu không parse được, giữ nguyên format
                return str_pad($firstPart, 2, '0', STR_PAD_LEFT) . '/' . str_pad($secondPart, 2, '0', STR_PAD_LEFT) . '/' . $year;
            }
        }
        
        // Thử parse với Carbon (sẽ tự động detect format)
        try {
            $carbon = \Carbon\Carbon::parse($dateStr);
            return $includeTime ? $carbon->format('d/m/Y H:i') : $carbon->format('d/m/Y');
        } catch (\Exception $e) {
            return $includeTime ? now()->format('d/m/Y H:i') : now()->format('d/m/Y');
        }
    };
    
    // Helper function để parse date thành timestamp để sort
    $parseDateToTimestamp = function($dateStr) {
        if (empty($dateStr)) {
            return now()->timestamp;
        }
        
        // Format d/m/Y H:i
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})\s+(\d{2}):(\d{2})$/', $dateStr, $matches)) {
            try {
                return \Carbon\Carbon::createFromFormat('d/m/Y H:i', $dateStr)->timestamp;
            } catch (\Exception $e) {
                // Fallback
            }
        }
        
        // Format d/m/Y
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $dateStr, $matches)) {
            try {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $dateStr)->timestamp;
            } catch (\Exception $e) {
                // Fallback
            }
        }
        
        // Format m/d/Y
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $dateStr, $matches)) {
            try {
                return \Carbon\Carbon::createFromFormat('m/d/Y', $dateStr)->timestamp;
            } catch (\Exception $e) {
                // Fallback
            }
        }
        
        // Thử parse với Carbon
        try {
            return \Carbon\Carbon::parse($dateStr)->timestamp;
        } catch (\Exception $e) {
            return now()->timestamp;
        }
    };
    
    // Lấy tất cả các log liên quan đến thanh toán (payment, cancel, restore, payment_confirmed)
    // và sắp xếp theo thời gian để hiển thị
    $allPaymentRelatedLogs = collect($logs)->filter(function($log) {
        return in_array($log['type'] ?? '', ['payment', 'cancel', 'restore', 'payment_confirmed']);
    })->map(function($log) use ($formatDate, $parseDateToTimestamp) {
        // Format lại để hiển thị trong bảng
        $formatted = [];
        
        if ($log['type'] === 'payment') {
            // Payment transaction
            $dateStr = $log['date'] ?? '';
            $actionDateStr = $log['action_date'] ?? null;
            $formatted = [
                'type' => 'payment',
                'date' => $formatDate($dateStr, false),
                'content' => $log['content'] ?? __('order.backend.detail.log_payment_default'),
                'method' => $log['method'] ?? '',
                'collector' => $log['collector'] ?? ($log['by'] ?? ''),
                // Ngày thao tác thực tế của admin (không dùng ngày giao dịch)
                'collector_date' => !empty($actionDateStr) ? $formatDate($actionDateStr, false) : null,
                'amount' => (float)($log['amount'] ?? 0),
                'sort_date' => $parseDateToTimestamp($dateStr)
            ];
        } elseif ($log['type'] === 'cancel') {
            // Cancel order
            $dateStr = $log['date'] ?? '';
            $formatted = [
                'type' => 'cancel',
                'date' => $formatDate($dateStr, true),
                'content' => __('order.backend.detail.log_cancelled') . (isset($log['reason']) && !empty($log['reason']) ? ': ' . $log['reason'] : ''),
                'method' => '',
                'collector' => $log['by'] ?? 'Admin',
                'collector_date' => $formatDate($dateStr, false),
                'amount' => 0,
                'sort_date' => $parseDateToTimestamp($dateStr)
            ];
        } elseif ($log['type'] === 'restore') {
            // Restore order
            $dateStr = $log['date'] ?? '';
            $formatted = [
                'type' => 'restore',
                'date' => $formatDate($dateStr, true),
                'content' => __('order.backend.detail.log_restored') . (isset($log['reason']) && !empty($log['reason']) ? ': ' . $log['reason'] : ''),
                'method' => '',
                'collector' => $log['by'] ?? 'Admin',
                'collector_date' => $formatDate($dateStr, false),
                'amount' => 0,
                'sort_date' => $parseDateToTimestamp($dateStr)
            ];
        } elseif ($log['type'] === 'payment_confirmed') {
            // Payment confirmed
            $dateStr = $log['date'] ?? '';
            $formatted = [
                'type' => 'payment_confirmed',
                'date' => $formatDate($dateStr, true),
                'content' => __('order.backend.detail.log_online_confirmed') . (isset($log['note']) && !empty($log['note']) ? ': ' . $log['note'] : ''),
                'method' => 'online',
                'collector' => $log['by'] ?? 'Admin',
                'collector_date' => $formatDate($dateStr, false),
                'amount' => 0,
                'sort_date' => $parseDateToTimestamp($dateStr)
            ];
        }
        
        return $formatted;
    })->filter(function($item) {
        return !empty($item);
    })->sortBy('sort_date')->values();
@endphp

<div class="wrapper wrapper-content animated fadeInRight">

<style>
    .order-summary .ibox{ margin-bottom:15px; }
    .order-summary .ibox-title{ padding:10px 15px; border-bottom:1px solid #eee; }
    .order-summary .ibox-content{ padding:12px 15px; }
    .table-order-detail th, .table-order-detail td{ vertical-align: middle; }
    .table-order-detail tfoot th{ font-weight:600; }
    .badge-oligo{ background:#eef2ff; color:#3730a3; border:1px solid #c7d2fe; border-radius:6px; padding:2px 6px; font-size:12px; }
    .actions-sticky{ position:sticky; bottom:0; background:#fff; padding:10px 0; border-top:1px solid #e5e7eb; z-index:2; }
    .summary-title{ font-weight:600; margin-bottom:8px; color:#374151; font-size:14px; }
    .muted{ color:#6b7280; font-size:12px; }
    .text-right{ text-align:right; }
    .badge{ font-size:11px; padding:4px 8px; }
    .badge-primary{ background:#3b82f6; color:white; } /* Mới đặt - Xanh dương */
    .badge-purple{ background:#9b59b6; color:white; } /* Chờ thanh toán - Tím */
    .badge-warning{ background:#f39c12; color:white; } /* Đang xử lý - Vàng */
    .badge-info{ background:#2ecc71; color:white; } /* Đang giao hàng - Xanh lá nhạt */
    .badge-success{ background:#27ae60; color:white; } /* Đã hoàn thành - Xanh lá đậm */
    .badge-danger{ background:#e74c3c; color:white; } /* Đã hủy - Đỏ */
    .order-info-section{ background:#f8f9fa; border-radius:6px; padding:15px; margin-bottom:15px; }
    .order-info-section .summary-title{ color:#1f2937; margin-bottom:12px; }
    .order-info-section div{ margin-bottom:6px; font-size:13px; }
    .order-info-section strong{ color:#374151; }
    
    /* Responsive styles */
    @media (max-width: 768px) {
        .order-info-section {
            padding: 10px;
            margin-bottom: 10px;
        }
        .order-info-section .summary-title {
            font-size: 13px;
            margin-bottom: 8px;
        }
        .order-info-section div {
            font-size: 12px;
            margin-bottom: 4px;
        }
        .actions-sticky {
            position: relative;
            padding: 10px 0;
        }
        .actions-sticky .d-flex {
            flex-direction: column;
        }
        .actions-sticky .btn {
            width: 100%;
            margin-bottom: 5px;
        }
        .table-order-detail {
            font-size: 11px;
        }
        .table-order-detail th,
        .table-order-detail td {
            padding: 6px 3px;
        }
    }
</style>

<div class="order-summary">
    <div class="ibox">
        <div class="ibox-title">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <strong>{{ __('order.backend.detail.order_title', ['code' => $order->code ?? $order->id]) }}</strong>
                <button type="button" class="btn btn-info btn-sm" onclick="openOrderChatModal({{ $order->id }}, '{{ $order->code ?? $order->id }}')" style="margin-left: 10px;">
                    <i class="fa fa-comments"></i> {{ __('order.backend.detail.btn_chat_customer') }}
                </button>
            </div>
        </div>
        <div class="ibox-content">
            @php
                $notes = is_string($order->notes) ? json_decode($order->notes, true) : $order->notes;
                $differentShippingAddress = isset($notes['different_shipping_address']) ? $notes['different_shipping_address'] : false;
                $paymentInfo = isset($notes['payment_info']) ? $notes['payment_info'] : null;
                $shippingInfo = isset($notes['shipping_info']) ? $notes['shipping_info'] : null;
            @endphp
            @php
                $billingAddressBase = $paymentInfo['address'] ?? ($order->customer->address ?? $order->address);
                $billingWard = $paymentInfo['ward_name'] ?? ($notes['ward_name'] ?? $order->ward_name ?? '');
                $billingProvince = $paymentInfo['province_name'] ?? ($notes['province_name'] ?? $order->province_name ?? '');
                $billingFullAddress = implode(', ', array_filter([$billingAddressBase, $billingWard, $billingProvince]));

                $shippingAddressBase = $shippingInfo['address'] ?? $order->address;
                $shippingWard = $shippingInfo['ward_name'] ?? ($notes['ward_name'] ?? $order->ward_name ?? '');
                $shippingProvince = $shippingInfo['province_name'] ?? ($notes['province_name'] ?? $order->province_name ?? '');
                $shippingFullAddress = implode(', ', array_filter([$shippingAddressBase, $shippingWard, $shippingProvince]));
            @endphp
            
            <div class="row">
                <div class="col-md-4">
                    <div class="order-info-section">
                        <div class="summary-title">
                            @if($differentShippingAddress)
                                {{ __('order.backend.detail.section_payment') }}
                            @else
                                {{ __('order.backend.detail.badge_orderer') }}
                            @endif
                        </div>
                        @if($differentShippingAddress && $paymentInfo)
                            {{-- Layout 2 cột: Hiển thị thông tin thanh toán --}}
                            <div><strong>{{ __('order.backend.detail.label_name') }}</strong> {{ $paymentInfo['fullname'] ?? '' }}</div>
                            <div><strong>{{ __('order.backend.detail.label_org') }}</strong> {{ $paymentInfo['company'] ?? __('order.backend.detail.no_info') }}</div>
                            <div><strong>{{ __('order.backend.detail.label_phone') }}</strong> {{ $paymentInfo['phone'] ?? '' }}</div>
                            <div><strong>{{ __('order.backend.detail.label_address') }}</strong> {{ $billingFullAddress }}</div>
                            <div><strong>{{ __('order.backend.detail.label_email') }}</strong> {{ $paymentInfo['email'] ?? '' }}</div>
                        @else
                            {{-- Layout 1 cột: Hiển thị thông tin người đặt hàng --}}
                            @if($order->customer)
                                <div><strong>{{ __('order.backend.detail.label_name') }}</strong> {{ $order->customer->name }}</div>
                                <div><strong>{{ __('order.backend.detail.label_org') }}</strong> {{ $order->customer->vat_company ?? __('order.backend.detail.no_info') }}</div>
                                <div><strong>{{ __('order.backend.detail.label_phone') }}</strong> {{ $order->customer->phone }}</div>
                                <div><strong>{{ __('order.backend.detail.label_address') }}</strong> {{ $billingFullAddress }}</div>
                                <div><strong>{{ __('order.backend.detail.label_email') }}</strong> {{ $order->customer->email }}</div>
                            @else
                                <div><strong>{{ __('order.backend.detail.label_name') }}</strong> {{ $order->fullname }}</div>
                                <div><strong>{{ __('order.backend.detail.label_org') }}</strong> {{ $order->company ?? __('order.backend.detail.no_info') }}</div>
                                <div><strong>{{ __('order.backend.detail.label_phone') }}</strong> {{ $order->phone }}</div>
                                <div><strong>{{ __('order.backend.detail.label_address') }}</strong> {{ $billingFullAddress }}</div>
                                <div><strong>{{ __('order.backend.detail.label_email') }}</strong> {{ $order->email }}</div>
                                <div class="muted text-warning">{{ __('order.backend.detail.guest_not_registered') }}</div>
                            @endif
                        @endif
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="order-info-section">
                        <div class="summary-title">
                            @if($differentShippingAddress)
                                {{ __('order.backend.detail.section_shipping') }}
                            @else
                                {{ __('order.backend.detail.badge_recipient') }}
                            @endif
                        </div>
                        @if($differentShippingAddress && $shippingInfo)
                            {{-- Layout 2 cột: Hiển thị thông tin giao hàng --}}
                            <div><strong>{{ __('order.backend.detail.label_name') }}</strong> {{ $shippingInfo['fullname'] ?? '' }}</div>
                            <div><strong>{{ __('order.backend.detail.label_org') }}</strong> {{ $shippingInfo['company'] ?? __('order.backend.detail.no_info') }}</div>
                            <div><strong>{{ __('order.backend.detail.label_phone') }}</strong> {{ $shippingInfo['phone'] ?? '' }}</div>
                            <div><strong>{{ __('order.backend.detail.label_address') }}</strong> {{ $shippingFullAddress }}</div>
                            <div><strong>{{ __('order.backend.detail.label_email') }}</strong> {{ $shippingInfo['email'] ?? '' }}</div>
                            @if(!empty($order->description))
                                <div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed #ddd;">
                                    <strong>{{ __('order.backend.detail.label_note') }}</strong> <em>{{ $order->description }}</em>
                                </div>
                            @endif
                        @else
                            {{-- Layout 1 cột: Hiển thị thông tin người nhận hàng (giống người đặt) --}}
                            <div><strong>{{ __('order.backend.detail.label_name') }}</strong> {{ $order->fullname }}</div>
                            <div><strong>{{ __('order.backend.detail.label_org') }}</strong> {{ $order->company ?? __('order.backend.detail.no_info') }}</div>
                            <div><strong>{{ __('order.backend.detail.label_phone') }}</strong> {{ $order->phone }}</div>
                            <div><strong>{{ __('order.backend.detail.label_address') }}</strong> {{ $shippingFullAddress }}</div>
                            <div><strong>{{ __('order.backend.detail.label_email') }}</strong> {{ $order->email }}</div>
                            @if(!empty($order->description))
                                <div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed #ddd;">
                                    <strong>{{ __('order.backend.detail.label_note') }}</strong> <em>{{ $order->description }}</em>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="order-info-section">
                        <div class="summary-title">{{ __('order.backend.detail.section_other') }}</div>
                        <div><strong>{{ __('order.backend.detail.label_payment_method') }}</strong> {{ array_column(__('payment.method'), 'title', 'name')[$order->method] ?? '-' }}</div>
                        <div><strong>{{ __('order.backend.detail.label_processing_status') }}</strong> 
                            @php
                                // Xác định trạng thái đơn hàng (giống logic trong order management table)
                                $orderStatus = 'new'; // Mặc định là mới đặt
                                $statusText = __('order.backend.index.status_new');
                                $statusClass = 'badge-primary';
                                
                                // Kiểm tra trạng thái hủy đơn trước (ưu tiên cao nhất)
                                if($order->confirm === 'cancle') {
                                    $orderStatus = 'cancelled';
                                    $statusText = __('order.backend.index.status_cancelled');
                                    $statusClass = 'badge-danger';
                                }
                                // Kiểm tra trạng thái giao hàng (ưu tiên cao - không phụ thuộc vào confirm)
                                elseif($order->delivery === 'shipping') {
                                    $orderStatus = 'shipping';
                                    $statusText = __('order.backend.index.status_shipping');
                                    $statusClass = 'badge-info';
                                }
                                elseif($order->delivery === 'delivered') {
                                    $orderStatus = 'completed';
                                    $statusText = __('order.backend.index.status_delivered');
                                    $statusClass = 'badge-success';
                                }
                                // Kiểm tra trạng thái xác nhận
                                elseif($order->confirm === 'confirm') {
                                    // Kiểm tra trạng thái production để phân biệt "đang xử lý" và "đã hoàn thành"
                                    $productions = $order->productions;
                                    $allCompleted = true;
                                    $hasProcessing = false;
                                    
                                    foreach($productions as $production) {
                                        if($production->status === 'processing') {
                                            $hasProcessing = true;
                                            $allCompleted = false;
                                        } elseif($production->status !== 'completed' && $production->status !== 'shipping' && $production->status !== 'delivered') {
                                            $allCompleted = false;
                                        }
                                    }
                                    
                                    if($allCompleted && !$hasProcessing) {
                                        // Tất cả production đã hoàn thành
                                        $orderStatus = 'completed';
                                        $statusText = __('order.backend.index.status_completed');
                                        $statusClass = 'badge-success';
                                    } else {
                                        // Vẫn đang xử lý
                                        $orderStatus = 'processing';
                                        $statusText = __('order.backend.index.status_processing');
                                        $statusClass = 'badge-warning';
                                    }
                                }
                                // Trạng thái pending hoặc chưa xác nhận
                                elseif($order->confirm === 'pending') {
                                    // Phân biệt đơn hàng online chưa thanh toán
                                    if($order->method === 'online' && $order->payment === 'unpaid') {
                                        $orderStatus = 'awaiting_payment';
                                        $statusText = __('order.backend.index.status_awaiting_payment');
                                        $statusClass = 'badge-purple';
                                    } else {
                                        $orderStatus = 'new';
                                        $statusText = __('order.backend.index.status_new');
                                        $statusClass = 'badge-primary';
                                    }
                                }
                                // Fallback: kiểm tra trường status nếu có
                                elseif($order->status) {
                                    switch($order->status) {
                                        case 'processing':
                                        case 'confirmed':
                                            $orderStatus = 'processing';
                                            $statusText = __('order.backend.index.status_processing');
                                            $statusClass = 'badge-warning';
                                            break;
                                        case 'completed':
                                        case 'delivered':
                                            $orderStatus = 'completed';
                                            $statusText = __('order.backend.index.status_completed');
                                            $statusClass = 'badge-success';
                                            break;
                                        case 'cancelled':
                                        case 'canceled':
                                            $orderStatus = 'cancelled';
                                            $statusText = __('order.backend.index.status_cancelled');
                                            $statusClass = 'badge-danger';
                                            break;
                                    }
                                }
                            @endphp
                            <span class="badge {{ $statusClass }}">{{ $statusText }}</span>
                        </div>
                        @if($order->vat_invoice || $order->tax_company_name || $order->tax_code || $order->tax_address)
                            <div><strong>{{ __('order.backend.detail.label_tax_reg_name') }}</strong> {{ $order->tax_company_name ?? __('order.backend.detail.no_info') }}</div>
                            <div><strong>{{ __('order.backend.detail.label_tax_code') }}</strong> {{ $order->tax_code ?? __('order.backend.detail.no_info') }}</div>
                            <div><strong>{{ __('order.backend.detail.label_tax_address') }}</strong> {{ $order->tax_address ?? __('order.backend.detail.no_info') }}</div>
                        @endif
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e7eaec;">
                            <div><strong>{{ __('order.backend.detail.label_invoice_number') }}</strong></div>
                            <div style="display: flex; gap: 10px; margin-top: 5px;">
                                <input type="text" 
                                       id="invoice-number-input" 
                                       class="form-control form-control-sm" 
                                       value="{{ $order->invoice_number ?? '' }}" 
                                       placeholder="{{ __('order.backend.detail.placeholder_invoice_number') }}"
                                       style="flex: 1; max-width: 250px;">
                                <button type="button" 
                                        class="btn btn-sm btn-primary" 
                                        onclick="updateInvoiceNumber()">
                                    <i class="fa fa-save"></i> {{ __('order.backend.detail.btn_save') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="ibox">
        <div class="ibox-title"><h5>{{ __('order.backend.detail.line_items_title') }}</h5></div>
        <div class="ibox-content">
            <div class="table-responsive">
                <table class="table table-bordered table-order-detail">
                    <thead>
                        <tr>
                            <th>{{ __('order.backend.detail.th_product_name') }}</th>
                            <th class="text-center" style="width:90px;">{{ __('order.backend.detail.th_qty') }}</th>
                            <th class="text-right" style="width:130px;">{{ __('order.backend.detail.th_unit_price_ex_vat') }} <small class="text-muted font-weight-normal">{{ __('order.backend.detail.small_ex_vat') }}</small></th>
                            <th class="text-center" style="width:72px;">{{ __('order.backend.detail.th_vat_pct') }}</th>
                            <th class="text-right" style="width:120px;">{{ __('order.backend.detail.th_vat_amount') }}</th>
                            <th class="text-right" style="width:140px;">{{ __('order.backend.detail.th_line_total_inc_vat') }} <small class="text-muted font-weight-normal">{{ __('order.backend.detail.small_inc_vat') }}</small></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->products as $productIndex => $product)
                            @php
                                $name = $product->pivot->name;
                                $qty = (int)$product->pivot->qty;
                                $unitInclVat = (float)$product->pivot->price;
                                $unitExclVat = (float)($product->pivot->priceOriginal ?? 0);
                                $subtotal = (int)round($unitInclVat * $qty);
                                
                                // Xác định xem sản phẩm này có phải là Oligo hay không
                                // Ưu tiên 1: dựa trên product_type trong pivot->option
                                $option = [];
                                $productTypeFromOption = '';
                                $isManualOrder = false;
                                if (isset($product->pivot->option)) {
                                    $option = is_array($product->pivot->option) ? $product->pivot->option : (json_decode($product->pivot->option, true) ?: []);
                                    $productTypeFromOption = strtolower($option['product_type'] ?? '');
                                    $isManualOrder = !empty($option['manual_order'] ?? false);
                                }
                                
                                $vatRateLine = isset($option['vat_rate']) && is_numeric($option['vat_rate']) ? (float)$option['vat_rate'] : null;
                                if ($vatRateLine === null && !empty($option['selected_variants']) && is_array($option['selected_variants'])) {
                                    $variantVatRates = [];
                                    foreach ($option['selected_variants'] as $sv) {
                                        if (is_array($sv) && isset($sv['vatRate']) && is_numeric($sv['vatRate'])) {
                                            $variantVatRates[] = (float)$sv['vatRate'];
                                        }
                                    }
                                    if (!empty($variantVatRates)) {
                                        // Lấy VAT đại diện theo trung bình để hiển thị nhất quán với dữ liệu biến thể.
                                        $vatRateLine = round(array_sum($variantVatRates) / count($variantVatRates), 2);
                                    }
                                }
                                if (!empty($option['multiple_variants'])) {
                                    $unitExclVat = (float)($product->pivot->priceOriginal ?? 0);
                                    if ($unitExclVat <= 0 && $unitInclVat > 0) {
                                        $unitExclVat = $vatRateLine ? $unitInclVat / (1 + $vatRateLine / 100) : $unitInclVat;
                                        $vatRateLine = $vatRateLine ?? null;
                                    }
                                } elseif ($unitExclVat <= 0 && $unitInclVat > 0) {
                                    $vr = $vatRateLine ?? (float)($product->vat_rate ?? 10);
                                    $unitExclVat = $unitInclVat / (1 + $vr / 100);
                                    $vatRateLine = $vr;
                                } elseif ($unitExclVat > 0 && $unitInclVat > 0) {
                                    if ($vatRateLine === null) {
                                        $vatRateLine = round(($unitInclVat / $unitExclVat - 1) * 100, 2);
                                    }
                                }
                                if ($vatRateLine === null) {
                                    $vatRateLine = (float)($product->vat_rate ?? 10);
                                }
                                $lineNet = (int)round($unitExclVat * $qty);
                                $lineVatAmount = max(0, $subtotal - $lineNet);

                                // Ưu tiên 2: kiểm tra trong danh sách oligoSequences (sản phẩm oligo đã mapping)
                                // Lưu ý: Đơn tạo tay dùng determineProductType() có thể trả về 'oli' (từ prefix OLI)
                                // nên cần coi cả 'oli' và 'oligo' là sản phẩm Oligo.
                                $isProductOligo = (
                                    in_array($productTypeFromOption, ['oli', 'oligo']) ||
                                    in_array($product->id, $oligoSequences->pluck('product_id')->toArray())
                                );
                                
                                // Badge "Oligo" chỉ hiển thị khi thật sự là sản phẩm Oligo
                                $showOligoBadge = $isProductOligo;
                            @endphp
                            <tr>
                                <td>
                                    {{ $name }}
                                    @if($showOligoBadge)
                                        <span class="badge-oligo ml-1">Oligo</span>
                                    @endif
                                    
                                    {{-- ✅ Hiển thị danh sách variants nếu có multiple_variants --}}
                                    @if(isset($option['multiple_variants']) && $option['multiple_variants'] && isset($option['selected_variants']))
                                        <div style="margin-top: 10px; padding: 12px; background-color: #f8f9fa; border-left: 3px solid #007bff; border-radius: 4px; font-size: 13px;">
                                            <div style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                                <i class="fa fa-list" style="color: #007bff; margin-right: 6px;"></i>
                                                {{ __('order.backend.detail.variant_attributes_heading', ['count' => count($option['selected_variants'])]) }}
                                            </div>
                                            <ul style="margin: 0; padding-left: 0; list-style: none;">
                                                @foreach($option['selected_variants'] as $vIndex => $variant)
                                                    @php
                                                        $variantQuantity = isset($variant['quantity']) && $variant['quantity'] > 0 ? (int)$variant['quantity'] : 1;
                                                        $variantPrice = (float)($variant['price'] ?? 0);
                                                        $variantTotalPrice = $variantPrice * $variantQuantity;
                                                    @endphp
                                                    <li style="padding: 8px 0; border-bottom: 1px solid #dee2e6; font-size: 12px;">
                                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px;">
                                                            <div style="flex: 1; min-width: 200px;">
                                                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap;">
                                                                    <span style="font-weight: 600; color: #495057;">{{ $vIndex + 1 }}. {{ $variant['code'] ?? 'N/A' }}</span>
                                                                    <span style="color: #1e5ba8; font-weight: 600; font-size: 11px; background: #e3f2fd; padding: 2px 8px; border-radius: 4px; white-space: nowrap;">
                                                                        <i class="fa fa-shopping-cart" style="margin-right: 4px;"></i>{{ __('order.backend.detail.variant_qty') }} {{ $variantQuantity }}
                                                                    </span>
                                                                </div>
                                                                @if(!empty($variant['spec']))
                                                                    <div style="color: #6c757d; font-size: 11px; margin-top: 2px; margin-left: 15px;">
                                                                        <i class="fa fa-info-circle" style="margin-right: 4px;"></i>Spec: {{ $variant['spec'] }}
                                                                    </div>
                                                                @endif
                                                                @if(!empty($variant['delivery']))
                                                                    <div style="color: #6c757d; font-size: 11px; margin-top: 2px; margin-left: 15px;">
                                                                        <i class="fa fa-clock-o" style="margin-right: 4px;"></i>Delivery: {{ $variant['delivery'] }}
                                                                    </div>
                                                                @endif
                                                            </div>
                                                            <div style="text-align: right; min-width: 120px;">
                                                                <div style="font-size: 11px; color: #6c757d; margin-bottom: 2px;">
                                                                    {{ __('order.backend.detail.variant_unit_price') }} {{ number_format($variantPrice, 0, ',', '.') }}{{ __('order.backend.index.currency_suffix') }}
                                                                </div>
                                                                @if($variantQuantity > 1)
                                                                    <div style="font-size: 11px; color: #6c757d;">
                                                                        × {{ $variantQuantity }} = 
                                                                    </div>
                                                                @endif
                                                                <div style="color: #28a745; font-weight: 600; font-size: 13px; margin-top: 2px;">
                                                                    {{ number_format($variantTotalPrice, 0, ',', '.') }}{{ __('order.backend.index.currency_suffix') }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    {{-- Đơn tay có mô tả: hiển thị thuộc tính theo cùng format "Chi tiết X thuộc tính" như multiple_variants --}}
                                    @if(!empty($option['gblock_items']) && is_array($option['gblock_items']))
                                        <div style="margin-top: 10px; padding: 12px; background-color: #f8f9fa; border-left: 3px solid #007bff; border-radius: 4px; font-size: 13px;">
                                            <div style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                                <i class="fa fa-list" style="color: #007bff; margin-right: 6px;"></i>
                                                {{ __('order.backend.detail.variant_attributes_heading', ['count' => count($option['gblock_items'])]) }}
                                            </div>
                                            <ul style="margin: 0; padding-left: 0; list-style: none;">
                                                @foreach($option['gblock_items'] as $vIndex => $item)
                                                    @php
                                                        $itemQuantity = isset($item['sl']) && (int)$item['sl'] > 0 ? (int)$item['sl'] : 1;
                                                        $itemPrice = (float)($item['don_gia'] ?? 0);
                                                        $itemTotalPrice = (float)($item['thanh_tien'] ?? ($itemPrice * $itemQuantity));
                                                    @endphp
                                                    <li style="padding: 8px 0; border-bottom: 1px solid #dee2e6; font-size: 12px;">
                                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px;">
                                                            <div style="flex: 1; min-width: 200px;">
                                                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap;">
                                                                    <span style="font-weight: 600; color: #495057;">{{ $item['stt'] ?? ($vIndex + 1) }}. {{ $item['ten'] ?? 'N/A' }}</span>
                                                                    <span style="color: #1e5ba8; font-weight: 600; font-size: 11px; background: #e3f2fd; padding: 2px 8px; border-radius: 4px; white-space: nowrap;">
                                                                        <i class="fa fa-shopping-cart" style="margin-right: 4px;"></i>{{ __('order.backend.detail.variant_qty') }} {{ $itemQuantity }}
                                                                    </span>
                                                                </div>
                                                                @if(!empty($item['mo_ta']))
                                                                    <div style="color: #6c757d; font-size: 11px; margin-top: 2px; margin-left: 15px;">
                                                                        <i class="fa fa-info-circle" style="margin-right: 4px;"></i>{{ __('order.backend.detail.detail_desc_label') }} {{ $item['mo_ta'] }}
                                                                    </div>
                                                                @endif
                                                                @if(!empty($item['chieu_dai']) || !empty($item['khoi_luong']) || !empty($item['dvt']))
                                                                    <div style="color: #6c757d; font-size: 11px; margin-top: 2px; margin-left: 15px;">
                                                                        @if(!empty($item['chieu_dai'])) Chiều dài: {{ $item['chieu_dai'] }} @endif
                                                                        @if(!empty($item['khoi_luong'])) · Khối lượng: {{ $item['khoi_luong'] }} ng @endif
                                                                        @if(!empty($item['dvt'])) · ĐVT: {{ $item['dvt'] }} @endif
                                                                    </div>
                                                                @endif
                                                            </div>
                                                            <div style="text-align: right; min-width: 120px;">
                                                                <div style="font-size: 11px; color: #6c757d; margin-bottom: 2px;">
                                                                    {{ __('order.backend.detail.variant_unit_price') }} {{ number_format($itemPrice, 0, ',', '.') }}{{ __('order.backend.index.currency_suffix') }}
                                                                </div>
                                                                @if($itemQuantity > 1)
                                                                    <div style="font-size: 11px; color: #6c757d;">
                                                                        × {{ $itemQuantity }} =
                                                                    </div>
                                                                @endif
                                                                <div style="color: #28a745; font-weight: 600; font-size: 13px; margin-top: 2px;">
                                                                    {{ number_format($itemTotalPrice, 0, ',', '.') }}{{ __('order.backend.index.currency_suffix') }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @elseif(!$showOligoBadge && !empty(trim((string)($option['mo_ta'] ?? ''))))
                                        {{-- Sản phẩm có mô tả cấp sản phẩm (vd: PHUSA DirectBac Extract / P-BactEx-50) — hiển thị thuộc tính --}}
                                        <div style="margin-top: 10px; padding: 12px; background-color: #f8f9fa; border-left: 3px solid #007bff; border-radius: 4px; font-size: 13px;">
                                            <div style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                                <i class="fa fa-list" style="color: #007bff; margin-right: 6px;"></i>
                                                {{ __('order.backend.detail.variant_attributes_simple') }}
                                            </div>
                                            <ul style="margin: 0; padding-left: 0; list-style: none;">
                                                <li style="padding: 8px 0; font-size: 12px;">
                                                    <div style="color: #6c757d; font-size: 12px;">
                                                        <i class="fa fa-info-circle" style="margin-right: 4px;"></i><strong>{{ __('order.backend.detail.detail_desc_label') }}</strong> {{ $option['mo_ta'] }}
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    @endif

                                    @php
                                        // Kiểm tra file đính kèm từ bảng order_product_files (database)
                                        $hasExcelFile = false;
                                        $excelFileName = null;
                                        $hasImageFile = false;
                                        $imageFileRecords = collect();
                                        $orderProductId = $product->pivot->id ?? null;
                                        
                                        if ($orderProductId) {
                                            $excelFile = \App\Models\OrderProductFile::where('order_product_id', $orderProductId)
                                                ->where('file_type', 'excel')
                                                ->first();
                                            if ($excelFile && $excelFile->fileExists()) {
                                                $hasExcelFile = true;
                                                $excelFileName = $excelFile->file_name;
                                            }
                                            $imageFileRecords = \App\Models\OrderProductFile::where('order_product_id', $orderProductId)
                                                ->where('file_type', 'image')
                                                ->get()
                                                ->filter(function ($rec) { return $rec->fileExists(); });
                                            if ($imageFileRecords->isNotEmpty()) {
                                                $hasImageFile = true;
                                            }
                                        }
                                        
                                        // Fallback: Kiểm tra format cũ (option JSON) nếu không có trong database
                                        if (!$hasExcelFile && isset($product->pivot->option)) {
                                            $option = json_decode($product->pivot->option, true);
                                            if (!empty($option['excel_file_path'] ?? null)) {
                                                $hasExcelFile = true;
                                                $excelFileName = $option['excel_file_name'] ?? 'file.xlsx';
                                            }
                                        }
                                    @endphp
                                    @php
                                        // ✅ Logic hiển thị nút:
                                        // - Nếu có file Excel: chỉ hiển thị nút "Tải Excel"
                                        // - Nếu KHÔNG có file Excel VÀ (có oligo_sequences/gblock_items trong option HOẶC là oligo từ frontend): hiển thị "Xuất Excel" và "Xem chi tiết"
                                        $hasOligoSequences = !empty($option['oligo_sequences']) && is_array($option['oligo_sequences']);
                                        $hasGblockItems = !empty($option['gblock_items']) && is_array($option['gblock_items']);
                                        $showDetailExportButtons = !$hasExcelFile && (
                                            $hasOligoSequences ||
                                            $hasGblockItems ||
                                            ($isProductOligo && !$isManualOrder)
                                        );
                                        
                                        $orderProductId = null;
                                        $productId = null;
                                        $productName = '';
                                        $productIdentifier = '';
                                        $productType = '';
                                        $poCode = null;
                                        
                                        if ($showDetailExportButtons) {
                                            $orderProductId = $product->pivot->id ?? null;
                                            $productId = $product->pivot->product_id ?? $product->id;
                                            $productName = $product->pivot->name ?? $product->name ?? '';
                                            $productIdentifier = $product->pivot->uuid ?? ('item_' . $productIndex);
                                            $productType = $option['product_type'] ?? '';
                                            if ($order->po_codes && is_array($order->po_codes) && isset($order->po_codes[$productIndex])) {
                                                $poCode = $order->po_codes[$productIndex]['po_code'] ?? null;
                                            }
                                            if (!$poCode) {
                                                $poCode = 'PO_' . $order->id . '_' . $productIndex;
                                            }
                                        }
                                    @endphp
                                    
                                    @if($hasImageFile && $imageFileRecords->isNotEmpty())
                                        {{-- Hiển thị nhiều ảnh sản phẩm --}}
                                        @foreach($imageFileRecords as $imgRec)
                                            <a href="{{ $imgRec->public_url }}" target="_blank" class="d-inline-block ml-1" title="{{ __('order.backend.detail.title_view_image') }}">
                                                <img src="{{ $imgRec->public_url }}" alt="" style="max-width: 60px; max-height: 40px; object-fit: contain; border: 1px solid #ddd; border-radius: 4px;">
                                            </a>
                                        @endforeach
                                    @endif
                                    @if($hasExcelFile)
                                        {{-- Nút tải Excel --}}
                                        <a href="{{ route('order.download-excel', ['id' => $order->id, 'productIndex' => $productIndex]) }}" class="btn btn-xs btn-warning ml-1" title="{{ __('order.backend.detail.title_download_excel', ['name' => $excelFileName]) }}">
                                            <i class="fa fa-file-excel-o"></i>
                                        </a>
                                    @elseif($showDetailExportButtons)
                                        {{-- Nút xuất Excel và xem chi tiết: oligo_sequences, gblock_items hoặc oligo từ frontend --}}
                                        <a href="{{ route('admin.oligo.order-detail') }}?order_id={{ $order->id }}&order_product_id={{ $orderProductId }}&product_name={{ urlencode($productName) }}&po_code={{ urlencode($poCode) }}&product_type={{ urlencode($productType) }}&product_identifier={{ urlencode($productIdentifier) }}&po_index={{ $productIndex }}" class="btn btn-xs btn-info ml-1" target="_blank"
                                           title="{{ __('order.backend.detail.title_oligo_product', ['product' => $productName, 'po' => $poCode]) }}">
                                            <i class="fa fa-list"></i>
                                        </a>
                                        <a target="_blank" href="{{ route('admin.oligo.export') }}?order_id={{ $order->id }}&order_product_id={{ $orderProductId }}&product_id={{ $productId }}&po_code={{ urlencode($poCode) }}&product_name={{ urlencode($productName) }}&product_identifier={{ urlencode($productIdentifier) }}&product_type={{ urlencode($productType) }}&po_index={{ $productIndex }}" class="btn btn-xs btn-success ml-1" title="{{ __('order.backend.detail.title_export_excel') }}">
                                            <i class="fa fa-download"></i>
                                        </a>
                                    @endif
                                </td>
                                <td class="text-center">{{ $qty }}</td>
                                <td class="text-right">{{ convert_price($unitExclVat, true) }}{{ __('order.backend.index.currency_suffix') }}</td>
                                <td class="text-center">{{ number_format($vatRateLine, abs($vatRateLine - round($vatRateLine)) < 0.001 ? 0 : 1, ',', '.') }}%</td>
                                <td class="text-right">{{ convert_price($lineVatAmount, true) }}{{ __('order.backend.index.currency_suffix') }}</td>
                                <td class="text-right font-weight-bold">{{ convert_price($subtotal, true) }}{{ __('order.backend.index.currency_suffix') }}</td>
                            </tr>
                        @endforeach
                        @if($discount > 0)
                        <tr>
                            <td colspan="5">
                                @if($discountPercentDisplay !== null)
                                    <strong>{{ __('order.backend.detail.discount_percent', ['percent' => number_format($discountPercentDisplay, abs($discountPercentDisplay - round($discountPercentDisplay)) < 0.001 ? 0 : 1, ',', '.')]) }}</strong>
                                    <small class="text-muted">{{ __('order.backend.detail.discount_on_pre_vat') }}</small>
                                @else
                                    <strong>{{ __('order.backend.detail.discount_label') }}</strong>
                                    <small class="text-muted">{{ __('order.backend.detail.discount_on_pre_vat') }}</small>
                                @endif
                            </td>
                            <td class="text-right text-danger">-{{ convert_price($discount, true) }}{{ __('order.backend.index.currency_suffix') }}</td>
                        </tr>
                        @endif
                        @if($vatAmount > 0)
                        <tr>
                            <td colspan="5">{{ __('order.backend.detail.old_order_vat_row', ['rate' => $vatRate]) }}</td>
                            <td class="text-right">{{ convert_price($vatAmount, true) }}{{ __('order.backend.index.currency_suffix') }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td colspan="5">{{ __('order.backend.detail.shipping_fee') }}</td>
                            <td class="text-right">{{ convert_price($shippingFee, true) }}{{ __('order.backend.index.currency_suffix') }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5" class="align-middle">
                                <div class="mb0"><strong>{{ __('order.backend.detail.grand_total') }}</strong></div>
                                <small class="text-muted font-weight-normal d-block mt5" style="line-height: 1.45;">
                                    <i class="fa fa-info-circle"></i>
                                    {{ __('order.backend.detail.grand_total_hint') }}
                                </small>
                            </th>
                            <th class="text-right align-middle" style="vertical-align: middle !important; font-size: 1.1em;">{{ convert_price($totalPayable, true) }}{{ __('order.backend.index.currency_suffix') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>


    <div class="ibox">
        <div class="ibox-title"><h5>{{ __('order.backend.detail.payments_section_title') }}</h5></div>
        <div class="ibox-content">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>{{ __('order.backend.detail.th_payment_date') }}</th>
                            <th>{{ __('order.backend.detail.th_payment_content') }}</th>
                            <th>{{ __('order.backend.detail.th_payment_method_col') }}</th>
                            <th>{{ __('order.backend.detail.th_handled_by') }}</th>
                            <th class="text-right">{{ __('order.backend.detail.th_payment_amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allPaymentRelatedLogs as $p)
                            <tr class="{{ $p['type'] === 'cancel' ? 'table-danger' : ($p['type'] === 'restore' ? 'table-success' : ($p['type'] === 'payment_confirmed' ? 'table-info' : '')) }}">
                                <td>{{ $p['date'] ?? '' }}</td>
                                <td>
                                    @if($p['type'] === 'cancel')
                                        <span class="text-danger"><i class="fa fa-ban me-1"></i>{{ $p['content'] ?? '' }}</span>
                                    @elseif($p['type'] === 'restore')
                                        <span class="text-success"><i class="fa fa-undo me-1"></i>{{ $p['content'] ?? '' }}</span>
                                    @elseif($p['type'] === 'payment_confirmed')
                                        <span class="text-info"><i class="fa fa-check-circle me-1"></i>{{ $p['content'] ?? '' }}</span>
                                    @else
                                        {{ $p['content'] ?? '' }}
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $methodValue = $p['method'] ?? '';
                                        $methodDisplay = '';
                                        switch($methodValue) {
                                            case 'transfer':
                                                $methodDisplay = __('order.backend.index.method_transfer');
                                                break;
                                            case 'cash':
                                                $methodDisplay = __('order.backend.index.method_cash');
                                                break;
                                            case 'online':
                                                $methodDisplay = __('order.backend.detail.method_online_display');
                                                break;
                                            default:
                                                $methodDisplay = $methodValue ?: '-';
                                                break;
                                        }
                                    @endphp
                                    {{ $methodDisplay }}
                                </td>
                                <td>
                                    {{ $p['collector'] ?? '' }}
                                    @if(!empty($p['collector_date']))
                                        ({{ $p['collector_date'] }})
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if(isset($p['amount']) && $p['amount'] > 0)
                                        {{ number_format($p['amount']) }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5"><em>{{ __('order.backend.detail.no_transactions') }}</em></td>
                            </tr>
                        @endforelse
                        <tr>
                            <td colspan="4"><strong>{{ __('order.backend.detail.payment_collected') }}</strong></td>
                            <td class="text-right"><strong>{{ number_format($paidAmount) }}</strong></td>
                        </tr>
                        <tr>
                            <td colspan="4"><strong>{{ __('order.backend.detail.payment_remaining') }}</strong></td>
                            <td class="text-right"><strong>{{ number_format(max($totalPayable - $paidAmount, 0)) }}</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="actions-sticky">
                <div class="d-flex gap-2">
                    @if($order->confirm === 'cancle')
                        <button class="btn btn-success" 
                                onclick="openRestoreModal()" 
                                data-bs-toggle="modal" data-bs-target="#restoreOrderModal">
                            <i class="fa fa-undo me-1"></i> {{ __('order.backend.detail.btn_restore_order') }}
                        </button>
                    @else
                        {{-- ✅ Admin luôn có thể hủy đơn hàng (bỏ qua tất cả điều kiện) --}}
                        <button class="btn btn-danger" 
                                onclick="openCancelModal()"
                                data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
                            <i class="fa fa-ban me-1"></i> {{ __('order.backend.detail.btn_cancel_order') }}
                        </button>
                    @endif
                    
                    {{-- Nút xác nhận thanh toán online - hiển thị cho đơn hàng online chưa thanh toán --}}
                    @if($order->confirm !== 'cancle' && $order->method === 'online' && $order->payment === 'unpaid')
                        <button class="btn btn-success" 
                                onclick="openConfirmPaymentModal()" 
                                data-bs-toggle="modal" data-bs-target="#confirmPaymentModal">
                            <i class="fa fa-check-circle me-1"></i> {{ __('order.backend.detail.btn_confirm_payment') }}
                        </button>
                    @endif
                    
                    {{-- Nút thêm giao dịch - hiển thị khi chưa thanh toán hoặc thanh toán chưa đủ --}}
                    @if($order->confirm !== 'cancle' && $paidAmount < $totalPayable)
                        <button class="btn btn-primary" 
                                onclick="openAddPaymentModal()" 
                                data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                            <i class="fa fa-dollar-sign me-1"></i> {{ __('order.backend.detail.btn_add_transaction') }}
                        </button>
                    @endif
                    
                    <button class="btn btn-success" data-open-payment-modal="1" data-bs-toggle="modal" data-bs-target="#paymentMethodModal">
                        <i class="fa fa-credit-card me-1"></i> {{ __('order.backend.detail.btn_change_payment_method') }}
                    </button>
                    @php
                        $resendSendsOrderConfirmation = $order->method === 'online' && $order->payment !== 'paid';
                    @endphp
                    <button type="button" class="btn btn-info" onclick="resendOrderEmail()" data-resend-mail-type="{{ $resendSendsOrderConfirmation ? 'confirmation' : 'success' }}">
                        <i class="fa fa-envelope me-1"></i>
                        @if($resendSendsOrderConfirmation)
                            {{ __('order.backend.detail.btn_email_confirmation') }}
                        @else
                            {{ __('order.backend.detail.btn_email_success') }}
                        @endif
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Old layout kept for reference (disabled) --}}
{{--
<div class="order-wrapper">
    <div class="row">
        <div class="col-lg-8">
            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs" id="orderTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="products-tab" data-bs-toggle="tab" data-bs-target="#products" type="button" role="tab">
                        Sản phẩm
                    </button>
                </li>
                @if($oligoSequences->count() > 0)
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="oligo-tab" data-bs-toggle="tab" data-bs-target="#oligo" type="button" role="tab">
                        Oligo Sequences ({{ $oligoSequences->count() }})
                    </button>
                </li>
                @endif
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="orderTabsContent">
                <!-- Products Tab -->
                <div class="tab-pane fade show active" id="products" role="tabpanel">
                    <div class="ibox">
                        <div class="ibox-title">
                            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                <div class="ibox-title-left">
                                    <span>{{ __('order.backend.detail.order_detail_heading', ['code' => $order->code]) }}</span>
                                    <span class="badge">
                                        <div class="badge__tip"></div>
                                        <div class="badge-text"> {{ __('cart.delivery')[$order->delivery] }}</div>
                                    </span>
                                    <span class="badge">
                                        <div class="badge__tip"></div>
                                        <div class="badge-text"> {{ __('cart.payment')[$order->payment] }}</div>
                                    </span>
                                </div>
                                <div class="ibox-title-right">
                                    Nguồn: Website
                                </div>
                            </div>
                        </div>
                <div class="ibox-content">
                    <table class="table-order">
                        <tbody>
                            @foreach($order->products as $key => $val)
                            @php
                                $name = $val->pivot->name;
                                $qty = $val->pivot->qty;
                                $price = convert_price($val->pivot->price, true);
                                $priceOriginal = convert_price($val->pivot->priceOriginal, true);
                                $subtotal = convert_price($val->pivot->price * $qty, true);
                                $image = image($val->image);
                            @endphp
                            <tr class="order-item">
                                <td>
                                   <div class="image">
                                        <span class="image img-scaledown"><img src="{{ $image; }}" alt=""></span>
                                    </div> 
                                </td>
                                <td style="width:285px;">
                                    <div class="order-item-name" title=""{{ $name }}">{{ $name }}</div>
                                    <div class="order-item-voucher">Mã giảm giá: Không có</div>
                                </td>
                                <td>
                                    <div class="order-item-price">{{ $price }} ₫</div>
                                </td>
                                <td>
                                    <div class="order-item-times">x</div>
                                </td>
                                <td>
                                    <div class="order-item-qty">{{ $qty }}</div>
                                </td>
                                <td>
                                    <div class="order-item-subtotal">
                                        {{ $subtotal }} ₫
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                            <tr>
                                <td colspan="5" class="text-right">Tổng tạm</td>
                                <td class="text-right">{{ convert_price($order->cart['cartTotal'], true) }} ₫</td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-right">Giảm giá</td>
                                <td class="text-right">- {{ convert_price($order->promotion['discount'], true) }} ₫</td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-right">Vận chuyển</td>
                                <td class="text-right">{{ convert_price($shippingFee, true) }} ₫</td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-right" ><strong>Tổng cuối</strong></td>
                                <td class="text-right" style="font-size:18px;"><strong style="color:blue;">{{ convert_price($totalPayable, true) }} ₫</strong></td>
                            </tr>
                        </tbody>
                        
                    </table>
                </div>
                <div class="payment-confirm confirm-box">
                    <div class="uk-flex uk-flex-middle uk-flex-space-between">
                        <div class="uk-flex uk-flex-middle">
                            <span class="icon"><img src="{{ ($order->confirm == 'pending') ? asset('backend/img/warning.png') : asset('backend/img/correct.png') }}" alt=""></span>
                            <div class="payment-title">
                                <div class="text_1">
                                    <span class="isConfirm">{{ __('order.confirm')[$order->confirm] }}</span>
                                    {{ convert_price($order->cart['cartTotal'] - $order->promotion['discount'], true) }}₫
                                </div>
                                <div class="text_2">{{ array_column(__('payment.method'), 'title', 'name')[$order->method] ?? '-' }}</div>
                            </div>
                        </div>
                        <div class="cancle-block">
                            
                            @if($order->confirm == 'confirm' && $order->payment != 'paid')
                                <button class="button updateField" data-field="confirm" data-value="cancle" data-title="{{ __('messages.order_detail.cancel_payment_title') }}">{{ __('messages.order_detail.cancel_order') }}</button>
                            @elseif($order->payment == 'paid')
                                {{ __('messages.order_detail.order_paid') }}
                            @elseif($order->confirm == 'cancle')
                                {{ __('messages.order_detail.order_cancelled') }}
                            @endif


                        </div>
                    </div>
                </div>
                <div class="payment-confirm">
                    <div class="uk-flex uk-flex-middle uk-flex-space-between">
                        <div class="uk-flex uk-flex-middle">
                            <span class="icon"><i class="fa fa-truck"></i></span>
                            <div class="payment-title">
                                <div class="text_1">{{ __('messages.order_detail.confirm_order') }}</div>
                            </div>
                        </div>
                        <div class="confirm-block">
                            @if($order->confirm == 'pending')
                                <button class="button confirm updateField" data-field="confirm" data-value="confirm" data-title="{{ __('messages.order_detail.confirm_order_title') }}">{{ __('messages.order_detail.confirm') }}</button>
                            @else
                                {{ __('messages.order_detail.confirmed') }}
                            @endif
                            
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Oligo Tab -->
        @if($oligoSequences->count() > 0)
        <div class="tab-pane fade" id="oligo" role="tabpanel">
            <div class="ibox">
                <div class="ibox-title">
                    <div class="uk-flex uk-flex-middle uk-flex-space-between">
                        <div class="ibox-title-left">
                            <span>{{ __('messages.order_detail.oligo_sequences_order', ['code' => $order->code]) }}</span>
                        </div>
                        <div class="ibox-title-right">
                            <a href="{{ route('admin.oligo.export') }}?order_id={{ $order->id }}" class="btn btn-sm btn-success">
                                <i class="fas fa-download"></i> {{ __('messages.order_detail.export_excel') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="ibox-content">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>{{ __('messages.order_detail.name') }}</th>
                                    <th>{{ __('messages.order_detail.sequence') }}</th>
                                    <th>{{ __('messages.order_detail.length') }}</th>
                                    <th>{{ __('messages.order_detail.oligo_type') }}</th>
                                    <th>{{ __('messages.order_detail.oligo_form') }}</th>
                                    <th>{{ __('messages.order_detail.unit_price') }}</th>
                                    <th>{{ __('messages.order_detail.surcharge') }}</th>
                                    <th>{{ __('messages.order_detail.amount') }}</th>
                                    <th>{{ __('messages.order_detail.status') }}</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($oligoSequences as $sequence)
                                <tr>
                                    <td>{{ $sequence->id }}</td>
                                    <td>{{ $sequence->name }}</td>
                                    <td>
                                        <span class="font-monospace">{{ $sequence->sequence }}</span>
                                        <button class="btn btn-sm btn-outline-secondary ml-1" 
                                                onclick="copyToClipboard('{{ $sequence->sequence }}')">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </td>
                                    <td>{{ $sequence->length }}</td>
                                    <td>{{ $sequence->oligo_type }}</td>
                                    <td>{{ $sequence->oligo_form }}</td>
                                    <td>{{ number_format($sequence->unit_price) }} ₫</td>
                                    <td>{{ number_format($sequence->surcharge) }} ₫</td>
                                    <td>{{ number_format($sequence->total_price) }} ₫</td>
                                    <td>
                                        <span class="badge badge-{{ $sequence->status == 'pending' ? 'warning' : ($sequence->status == 'processing' ? 'primary' : ($sequence->status == 'completed' ? 'success' : 'danger')) }}">
                                            {{ ucfirst($sequence->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-primary dropdown-toggle" data-toggle="dropdown">
                                                Thao tác
                                            </button>
                                            <div class="dropdown-menu">
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#oligoQuickModal" data-oligo-id="{{ $sequence->id }}">
                                                    <i class="fas fa-eye"></i> Xem chi tiết
                                                </a>
                                                <a class="dropdown-item" href="{{ route('admin.oligo.edit', $sequence->id) }}">
                                                    <i class="fas fa-edit"></i> Chỉnh sửa
                                                </a>
                                                <div class="dropdown-divider"></div>
                                                <h6 class="dropdown-header">Cập nhật trạng thái</h6>
                                                <a class="dropdown-item update-oligo-status" href="#" data-id="{{ $sequence->id }}" data-status="processing">
                                                    <i class="fas fa-cogs"></i> Đang xử lý
                                                </a>
                                                <a class="dropdown-item update-oligo-status" href="#" data-id="{{ $sequence->id }}" data-status="completed">
                                                    <i class="fas fa-check"></i> Hoàn thành
                                                </a>
                                                <a class="dropdown-item update-oligo-status" href="#" data-id="{{ $sequence->id }}" data-status="cancelled">
                                                    <i class="fas fa-times"></i> Hủy
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
</div>
--}}

</div>
<input type="hidden" class="orderId" value="{{ $order->id }}">
<input type="hidden" class="ward_id" value="{{ $order->ward_id }}">
<input type="hidden" class="province_id" value="{{ $order->province_id }}">
<input type="hidden" class="remaining-amount" value="{{ max($totalPayable - $paidAmount, 0) }}">
<script>
    // provinces is currently unused; keep for potential edit dialogs

    // Oligo functions
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(function() {
            toastr.success(@json(__('order.backend.detail.js_copy_sequence_success')));
        }, function(err) {
            console.error('Could not copy text: ', err);
        });
    }

    // Open cancel modal function
    function openCancelModal() {
        const modalEl = document.getElementById('cancelOrderModal');
        if (!modalEl) {
            console.error('Cancel modal not found');
            return;
        }
        
        // Try jQuery first (most reliable in this admin panel)
        if (window.$ && typeof $.fn.modal === 'function') {
            try {
                $(modalEl).modal('show');
                return;
            } catch (err) {
                console.log('jQuery modal failed, trying other methods');
            }
        }
        
        // Try Bootstrap 5
        if (typeof window.bootstrap !== 'undefined' && window.bootstrap.Modal) {
            try {
                const modal = new window.bootstrap.Modal(modalEl);
                modal.show();
                return;
            } catch (err) {
                console.log('Bootstrap 5 modal failed, trying fallback');
            }
        }
        
        // Manual fallback
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        
        // Add backdrop
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        backdrop.id = 'cancel-modal-backdrop';
        document.body.appendChild(backdrop);
    }

    // Open restore modal function
    function openRestoreModal() {
        const modalEl = document.getElementById('restoreOrderModal');
        if (!modalEl) {
            console.error('Restore modal not found');
            return;
        }
        
        // Try jQuery first (most reliable in this admin panel)
        if (window.$ && typeof $.fn.modal === 'function') {
            try {
                $(modalEl).modal('show');
                return;
            } catch (err) {
                console.log('jQuery modal failed, trying other methods');
            }
        }
        
        // Try Bootstrap 5
        if (typeof window.bootstrap !== 'undefined' && window.bootstrap.Modal) {
            try {
                const modal = new window.bootstrap.Modal(modalEl);
                modal.show();
                return;
            } catch (err) {
                console.log('Bootstrap 5 modal failed, trying fallback');
            }
        }
        
        // Manual fallback
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        
        // Add backdrop
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        backdrop.id = 'restore-modal-backdrop';
        document.body.appendChild(backdrop);
    }

    // Open add payment modal function
    function openAddPaymentModal() {
        const modalEl = document.getElementById('addPaymentModal');
        if (!modalEl) {
            console.error('Add payment modal not found');
            return;
        }
        
        // Set default amount to remaining balance
        const remainingAmount = parseInt(document.querySelector('.remaining-amount').value) || 0;
        const amountInput = document.getElementById('payment-amount');
        if (amountInput && remainingAmount > 0) {
            amountInput.value = remainingAmount.toLocaleString('vi-VN');
        }
        
        // Try jQuery first (most reliable in this admin panel)
        if (window.$ && typeof $.fn.modal === 'function') {
            try {
                $(modalEl).modal('show');
                return;
            } catch (err) {
                console.log('jQuery modal failed, trying other methods');
            }
        }
        
        // Try Bootstrap 5
        if (typeof window.bootstrap !== 'undefined' && window.bootstrap.Modal) {
            try {
                const modal = new window.bootstrap.Modal(modalEl);
                modal.show();
                return;
            } catch (err) {
                console.log('Bootstrap 5 modal failed, trying fallback');
            }
        }
        
        // Manual fallback
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        
        // Add backdrop
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        backdrop.id = 'add-payment-modal-backdrop';
        document.body.appendChild(backdrop);
    }

    // Open confirm payment modal function
    function openConfirmPaymentModal() {
        const modalEl = document.getElementById('confirmPaymentModal');
        if (!modalEl) {
            console.error('Confirm payment modal not found');
            return;
        }
        
        // Try jQuery first (most reliable in this admin panel)
        if (window.$ && typeof $.fn.modal === 'function') {
            try {
                $(modalEl).modal('show');
                return;
            } catch (err) {
                console.log('jQuery modal failed, trying other methods');
            }
        }
        
        // Try Bootstrap 5
        if (typeof window.bootstrap !== 'undefined' && window.bootstrap.Modal) {
            try {
                const modal = new window.bootstrap.Modal(modalEl);
                modal.show();
                return;
            } catch (err) {
                console.log('Bootstrap 5 modal failed, trying fallback');
            }
        }
        
        // Manual fallback
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        
        // Add backdrop
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        backdrop.id = 'confirm-payment-modal-backdrop';
        document.body.appendChild(backdrop);
    }

    // Close modal function - luôn dọn sạch backdrop và body để tránh trang bị khóa
    function closeModal(modalId) {
        const modalEl = modalId ? document.getElementById(modalId) : null;
        
        // Try jQuery first
        if (modalEl && window.$ && typeof $.fn.modal === 'function') {
            try {
                $(modalEl).modal('hide');
            } catch (err) {
                console.log('jQuery modal close failed');
            }
        }
        
        // Manual close (hoặc khi jQuery/Bootstrap không xử lý được)
        if (modalEl) {
            modalEl.classList.remove('show');
            modalEl.style.display = 'none';
            modalEl.setAttribute('aria-hidden', 'true');
        }
        
        // Luôn dọn sạch: remove class modal-open, xóa TẤT CẢ backdrop (Bootstrap tạo backdrop không có ID)
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.querySelectorAll('.modal-backdrop').forEach(function(backdrop) {
            backdrop.remove();
        });
    }

    // Add close event listeners
    document.addEventListener('click', function(e) {
        // Close button clicked
        if (e.target.matches('[data-bs-dismiss="modal"]') || e.target.closest('[data-bs-dismiss="modal"]')) {
            const modal = e.target.closest('.modal');
            if (modal) {
                closeModal(modal.id);
            }
        }
        
        // Backdrop clicked - Bootstrap backdrop có thể không có ID
        if (e.target.matches('.modal-backdrop')) {
            const backdropId = e.target.id || '';
            const modalId = backdropId ? backdropId.replace('-modal-backdrop', 'Modal') : null;
            const visibleModal = document.querySelector('.modal.show, .modal[style*="display: block"]');
            closeModal(modalId || (visibleModal ? visibleModal.id : null));
        }
    });

    // Fallback open modal on click in case data attributes don't work (BS4/BS5 compatibility)
    document.addEventListener('click', function(e){
        const btn = e.target.closest('[data-open-payment-modal]');
        if(!btn) return;
        const modalEl = document.getElementById('paymentMethodModal');
        if(!modalEl) return;
        try{
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            } else if (window.$ && $(modalEl).modal) {
                $(modalEl).modal('show');
            }
        }catch(_err){
            modalEl.classList.add('show');
            modalEl.style.display = 'block';
        }
    });

    // No modal open handler needed because we navigate to a full page for oligo details now

    document.addEventListener('click', function(e){
        const a = e.target.closest('.update-oligo-status');
        if(!a) return;
        e.preventDefault();
        const id = a.getAttribute('data-id');
        const status = a.getAttribute('data-status');
        if(!confirm(@json(__('order.backend.detail.js_confirm_update_status')))) return;
        fetch('/admin/oligo/' + id + '/status', {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ status: status })
        })
        .then(r=>r.json()).then(d=>{ if(d.success){ location.reload(); } else { alert(@json(__('order.backend.detail.js_error_generic'))); } })
        .catch(()=>alert(@json(__('order.backend.detail.js_error_generic'))));
    });

    // Load quick oligo detail into modal when opened
    const oligoQuickModal = document.getElementById('oligoQuickModal');
    if(oligoQuickModal){
        oligoQuickModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const id = button && button.getAttribute('data-oligo-id');
            const body = document.getElementById('oligoQuickBody');
            body.innerHTML = '<div class="text-center p-4">{{ __('order.backend.detail.js_loading') }}</div>';
            if(!id) return;
            fetch(`/admin/oligo/${id}/quick`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(r=>r.text()).then(html => {
                body.innerHTML = html;
            }).catch(()=>{
                body.innerHTML = '<div class="text-danger">{{ __('order.backend.detail.js_cannot_load_data') }}</div>';
            });
        });
    }

    // Resend order email
    function resendOrderEmail() {
        const sendsConfirmation = @json($resendSendsOrderConfirmation ?? false);
        const confirmMsg = sendsConfirmation
            ? @json(__('order.backend.detail.js_confirm_resend_email_confirmation'))
            : @json(__('order.backend.detail.js_confirm_resend_email_success'));
        if (!confirm(confirmMsg)) {
            return;
        }
        
        // Disable button to prevent double click
        const emailBtn = document.querySelector('button[data-resend-mail-type]');
        const originalText = emailBtn ? emailBtn.innerHTML : '';
        if (emailBtn) {
            emailBtn.disabled = true;
            emailBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> {{ __('order.backend.detail.js_sending') }}';
        }
        
        fetch(`/admin/order/${document.querySelector('.orderId').value}/resend-mail`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const okMsg = sendsConfirmation
                    ? @json(__('order.backend.detail.js_resend_toast_confirmation'))
                    : @json(__('order.backend.detail.js_resend_toast_success'));
                toastr.success(okMsg);
            } else {
                toastr.error(data.message || @json(__('order.backend.detail.js_resend_email_error')));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            toastr.error(@json(__('order.backend.detail.js_resend_email_error')));
        })
        .finally(() => {
            if (emailBtn) {
                emailBtn.disabled = false;
                emailBtn.innerHTML = originalText;
            }
        });
    }

    // Submit payment method from modal
    function submitPaymentMethod(){
        const checkedRadio = document.querySelector('input[name="payment-method"]:checked');
        if(!checkedRadio) { toastr.error(@json(__('order.backend.detail.js_select_payment_method'))); return; }
        const method = checkedRadio.value;
        fetch(`/admin/order/${document.querySelector('.orderId').value}/method`,{
            method:'PATCH',
            headers:{
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept':'application/json',
                'Content-Type':'application/json'
            },
            body: JSON.stringify({method})
        }).then(r=>r.json()).then(d=>{
            if(d.success){ toastr.success(@json(__('order.backend.detail.js_update_method_success'))); location.reload(); }else{ toastr.error(d.message||@json(__('order.backend.detail.js_error_generic'))); }
        }).catch(()=>toastr.error(@json(__('order.backend.detail.js_error_generic'))))
    }

    // Confirm cancel order
    function confirmCancelOrder() {
        const reason = document.querySelector('#cancel-reason').value.trim();
        
        if (!reason) {
            toastr.error(@json(__('order.backend.detail.js_input_cancel_reason')));
            return;
        }
        
        if (!confirm(@json(__('order.backend.detail.js_confirm_cancel_order')))) {
            return;
        }
        
        // Disable button to prevent double click
        const cancelBtn = document.querySelector('#cancelOrderModal .btn-danger');
        cancelBtn.disabled = true;
        cancelBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> {{ __('order.backend.detail.js_processing') }}';
        
        fetch(`/admin/order/${document.querySelector('.orderId').value}/cancel`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ reason: reason })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toastr.success(@json(__('order.backend.detail.js_cancel_success')));
                // Close modal
                closeModal('cancelOrderModal');
                // Reload page to show updated status
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                toastr.error(data.message || @json(__('order.backend.detail.js_cancel_error')));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            toastr.error(@json(__('order.backend.detail.js_cancel_error')));
        })
        .finally(() => {
            // Re-enable button
            cancelBtn.disabled = false;
            cancelBtn.innerHTML = '<i class="fa fa-ban me-1"></i> Xác nhận hủy đơn hàng';
        });
    }

    // Confirm restore order
    function confirmRestoreOrder() {
        const reason = document.querySelector('#restore-reason').value.trim();
        
        if (!reason) {
            toastr.error(@json(__('order.backend.detail.js_input_restore_reason')));
            return;
        }
        
        if (!confirm(@json(__('order.backend.detail.js_confirm_restore_order')))) {
            return;
        }
        
        // Disable button to prevent double click
        const restoreBtn = document.querySelector('#restoreOrderModal .btn-success');
        restoreBtn.disabled = true;
        restoreBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> {{ __('order.backend.detail.js_processing') }}';
        
        fetch(`/admin/order/${document.querySelector('.orderId').value}/restore`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ reason: reason })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toastr.success(@json(__('order.backend.detail.js_restore_success')));
                // Close modal
                closeModal('restoreOrderModal');
                // Reload page to show updated status
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                toastr.error(data.message || @json(__('order.backend.detail.js_restore_error')));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            toastr.error(@json(__('order.backend.detail.js_restore_error')));
        })
        .finally(() => {
            // Re-enable button
            restoreBtn.disabled = false;
            restoreBtn.innerHTML = '<i class="fa fa-undo me-1"></i> Xác nhận khôi phục';
        });
    }

    // Confirm online payment
    function confirmOnlinePayment() {
        const note = document.querySelector('#confirm-payment-note').value.trim();
        
        if (!confirm(@json(__('order.backend.detail.js_confirm_online_payment')))) {
            return;
        }
        
        // Disable button to prevent double click
        const confirmBtn = document.querySelector('#confirmPaymentModal .btn-success');
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> {{ __('order.backend.detail.js_processing') }}';
        
        fetch(`/admin/order/${document.querySelector('.orderId').value}/confirm-payment`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ 
                note: note
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toastr.success(@json(__('order.backend.detail.js_confirm_payment_success')));
                // Close modal
                closeModal('confirmPaymentModal');
                // Reload page to show updated status
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                toastr.error(data.message || @json(__('order.backend.detail.js_confirm_payment_error')));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            toastr.error(@json(__('order.backend.detail.js_confirm_payment_error')));
        })
        .finally(() => {
            // Re-enable button
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '<i class="fa fa-check-circle me-1"></i> Xác nhận đã thanh toán';
        });
    }

    // Auto-open date picker when clicking on date input
    document.addEventListener('DOMContentLoaded', function() {
        const dateInput = document.getElementById('payment-date');
        if (dateInput) {
            dateInput.addEventListener('click', function() {
                // Try modern showPicker() method first
                if (typeof this.showPicker === 'function') {
                    this.showPicker();
                } else {
                    // Fallback: focus and trigger click on calendar icon
                    this.focus();
                    // Try to trigger the calendar picker
                    const event = new Event('focus', { bubbles: true });
                    this.dispatchEvent(event);
                }
            });
        }
    });

    // Format currency input
    function formatCurrency(input) {
        // Remove all non-numeric characters
        let value = input.value.replace(/[^\d]/g, '');
        
        // Add commas for thousands separator
        if (value) {
            value = parseInt(value).toLocaleString('vi-VN');
        }
        
        input.value = value;
    }

    // Get numeric value from formatted currency
    function getNumericValue(formattedValue) {
        return parseInt(formattedValue.replace(/[^\d]/g, '')) || 0;
    }

    // Open update document modal
    function openUpdateDocumentModal() {
        const modalEl = document.getElementById('updateDocumentModal');
        if (!modalEl) {
            console.error('Update document modal not found');
            return;
        }
        
        // Load current document link if exists
        const documentLinkInput = document.getElementById('document-link');
        if (documentLinkInput) {
            documentLinkInput.value = '{{ $order->document_link ?? "" }}';
        }
        
        // Try jQuery first (most reliable in this admin panel)
        if (window.$ && typeof $.fn.modal === 'function') {
            try {
                $(modalEl).modal('show');
                return;
            } catch (err) {
                console.log('jQuery modal failed, trying other methods');
            }
        }
        
        // Try Bootstrap 5
        if (typeof window.bootstrap !== 'undefined' && window.bootstrap.Modal) {
            try {
                const modal = new window.bootstrap.Modal(modalEl);
                modal.show();
                return;
            } catch (err) {
                console.log('Bootstrap 5 modal failed, trying fallback');
            }
        }
        
        // Manual fallback
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        
        // Add backdrop
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        backdrop.id = 'update-document-modal-backdrop';
        document.body.appendChild(backdrop);
    }

    // Update invoice number

    function updateInvoiceNumber() {
        const invoiceNumberInput = document.querySelector('#invoice-number-input');
        const invoiceNumber = invoiceNumberInput ? invoiceNumberInput.value.trim() : '';
        
        // Get order ID from hidden input or from URL
        const orderIdElement = document.querySelector('.orderId');
        const orderId = orderIdElement ? orderIdElement.value : window.location.pathname.split('/').pop();
        
        if (!confirm(@json(__('order.backend.detail.js_confirm_update_invoice')))) {
            return;
        }
        
        // Disable button to prevent double click
        const saveBtn = document.querySelector('button[onclick="updateInvoiceNumber()"]');
        const originalText = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> {{ __('order.backend.detail.js_saving') }}';
        
        fetch(`/admin/order/${orderId}/update-invoice-number`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ 
                invoice_number: invoiceNumber
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toastr.success(@json(__('order.backend.detail.js_update_invoice_success')));
            } else {
                toastr.error(data.message || @json(__('order.backend.detail.js_update_invoice_error')));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            toastr.error(@json(__('order.backend.detail.js_update_invoice_error')));
        })
        .finally(() => {
            // Re-enable button
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalText;
        });
    }

    // Save document link
    function saveDocumentLink() {
        const documentLink = document.querySelector('#document-link').value.trim();
        
        if (!documentLink) {
            toastr.error(@json(__('order.backend.detail.js_input_document_link')));
            return;
        }
        
        if (!confirm(@json(__('order.backend.detail.js_confirm_save_document_link')))) {
            return;
        }
        
        // Disable button to prevent double click
        const saveBtn = document.querySelector('#updateDocumentModal .btn-primary');
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> {{ __('order.backend.detail.js_saving') }}';
        
        fetch(`/admin/order/${document.querySelector('.orderId').value}/update-document-link`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ 
                document_link: documentLink
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toastr.success(@json(__('order.backend.detail.js_save_document_success')));
                // Close modal
                closeModal('updateDocumentModal');
            } else {
                toastr.error(data.message || @json(__('order.backend.detail.js_save_document_error')));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            toastr.error(@json(__('order.backend.detail.js_save_document_error')));
        })
        .finally(() => {
            // Re-enable button
            saveBtn.disabled = false;
            saveBtn.innerHTML = 'Lưu';
        });
    }

    // Add payment transaction
    function addPaymentTransaction() {
        const amountInput = document.querySelector('#payment-amount').value.trim();
        const amount = getNumericValue(amountInput);
        const method = document.querySelector('#payment-method-select').value.trim();
        const content = document.querySelector('#payment-content').value.trim();
        const collector = document.querySelector('#payment-collector').value.trim();
        const date = document.querySelector('#payment-date').value.trim();
        
        if (!amountInput || !method || !content || !date) {
            toastr.error(@json(__('order.backend.detail.js_fill_transaction_info')));
            return;
        }
        
        if (amount <= 0) {
            toastr.error(@json(__('order.backend.detail.js_amount_must_be_positive')));
            return;
        }
        
        if (!confirm(@json(__('order.backend.detail.js_confirm_add_transaction')))) {
            return;
        }
        
        // Disable button to prevent double click
        const addBtn = document.querySelector('#addPaymentModal .btn-primary');
        addBtn.disabled = true;
        addBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> {{ __('order.backend.detail.js_processing') }}';
        
        fetch(`/admin/order/${document.querySelector('.orderId').value}/add-payment`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ 
                amount: amount,
                method: method,
                content: content,
                collector: collector,
                date: date
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toastr.success(@json(__('order.backend.detail.js_add_transaction_success')));
                // Close modal
                closeModal('addPaymentModal');
                // Reload page to show updated status
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                toastr.error(data.message || @json(__('order.backend.detail.js_add_transaction_error')));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            toastr.error(@json(__('order.backend.detail.js_add_transaction_error')));
        })
        .finally(() => {
            // Re-enable button
            addBtn.disabled = false;
            addBtn.innerHTML = 'Lưu';
        });
    }

</script>

<!-- Oligo Quick Modal -->
<div class="modal fade" id="oligoQuickModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">{{ __('order.backend.detail.modal_oligo_quick_title') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="oligoQuickBody">
        <div class="text-center p-4">{{ __('order.backend.detail.js_loading') }}</div>
      </div>
    </div>
  </div>
</div>

<!-- Oligo All Modal -->
<div class="modal fade" id="oligoAllModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">{{ __('order.backend.detail.modal_oligo_all_title', ['code' => $order->code]) }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        @if($oligoSequences->isEmpty())
            <em>{{ __('order.backend.detail.modal_oligo_empty') }}</em>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>{{ __('order.backend.detail.th_oligo_name') }}</th>
                            <th>{{ __('order.backend.detail.th_oligo_sequence') }}</th>
                            <th class="text-center">{{ __('order.backend.detail.th_oligo_length') }}</th>
                            <th class="text-center">OD</th>
                            <th class="text-center">{{ __('order.backend.detail.th_oligo_form') }}</th>
                            <th class="text-center">{{ __('order.backend.detail.th_oligo_custom') }}</th>
                            <th class="text-right">Đơn giá</th>
                            <th class="text-right">{{ __('order.backend.detail.th_surcharge') }}</th>
                            <th class="text-right">Thành tiền</th>
                            <th>{{ __('order.backend.detail.th_oligo_type') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($oligoSequences as $sequence)
                            @php
                                $spec = [];
                                if (!empty($sequence->oligo_type)) {
                                    try {
                                        $spec = \App\Models\OligoSequence::getSpecificationsSafe($sequence->oligo_type) ?? [];
                                    } catch (\Exception $e) {
                                        $spec = ['od' => 'N/A', 'purity' => 'N/A', 'tat' => 'N/A', 'base_range' => 'N/A'];
                                    }
                                }
                                $odSpec = $spec['od'] ?? '-';
                                $customize = $sequence->output_amount ?? 100;
                            @endphp
                            <tr>
                                <td>{{ $sequence->name }}</td>
                                <td class="font-monospace">{{ $sequence->sequence }}</td>
                                <td class="text-center">{{ $sequence->length }}</td>
                                <td class="text-center">{{ $odSpec }}</td>
                                <td class="text-center">{{ $sequence->oligo_form }}</td>
                                <td class="text-center">{{ $customize }}</td>
                                <td class="text-right">{{ number_format($sequence->unit_price) }}</td>
                                <td class="text-right">{{ number_format($sequence->surcharge) }}</td>
                                <td class="text-right">{{ number_format($sequence->total_price) }}</td>
                                <td>{{ $sequence->oligo_type }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
      </div>
    </div>
  </div>
</div>

<!-- Payment Method Modal -->
<div class="modal fade" id="paymentMethodModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h5 class="modal-title" style="margin: 0;">{{ __('order.backend.detail.modal_change_payment_title') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 18px; font-weight: bold; margin-left: auto;">×</button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info">
          <i class="fa fa-info-circle me-2"></i>
          {!! __('order.backend.detail.modal_change_payment_help', ['code' => $order->code ?? $order->id]) !!}
        </div>
        
        <div class="mb-3">
          <label class="form-label fw-semibold mb-3">{{ __('order.backend.detail.modal_order_info') }}</label>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">{{ __('order.backend.detail.modal_customer') }}</label>
              <input type="text" class="form-control" value="{{ $order->fullname }}" readonly style="background-color: #f8f9fa; font-weight: 500;">
            </div>
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">{{ __('order.backend.detail.modal_current_method') }}</label>
              @php
                $currentMethodTitle = collect(__('payment.method'))->firstWhere('name', $order->method)['title'] ?? $order->method;
              @endphp
              <input type="text" class="form-control text-primary fw-bold" value="{{ $currentMethodTitle }}" readonly style="background-color: #f8f9fa; font-size: 1.1rem;">
            </div>
          </div>
        </div>
        
        <div class="mb-3">
          <label class="form-label fw-semibold mb-3">{{ __('order.backend.detail.modal_select_method') }}</label>
          @php
              // Kiểm tra xem customer có được phép công nợ không
              $canUseDebt = false;
              $canUseInternal = false;
              if ($order->customer_id) {
                  $customer = \App\Models\Customer::with('customer_catalogues')->find($order->customer_id);
                  if ($customer && $customer->customer_catalogues) {
                      $debtDays = (int)($customer->customer_catalogues->debt_payment_days ?? 0);
                      $canUseDebt = $debtDays > 0;
                      
                      // Kiểm tra xem customer có thuộc nhóm TK Nội Bộ không
                      $customerGroupName = $customer->customer_catalogues->name ?? '';
                      $canUseInternal = stripos($customerGroupName, 'TK Nội Bộ') !== false || stripos($customerGroupName, 'nội bộ') !== false;
                  }
              }
          @endphp
          @foreach(array_column(__('payment.method'), 'title', 'name') as $key => $title)
              @php
                  // Chỉ hiển thị phương thức công nợ nếu customer được phép
                  // Chỉ hiển thị phương thức nội bộ nếu customer thuộc nhóm TK Nội Bộ
                  $showMethod = true;
                  if ($key === 'debt' && !$canUseDebt) {
                      $showMethod = false;
                  }
                  if ($key === 'internal' && !$canUseInternal) {
                      $showMethod = false;
                  }
              @endphp
              @if($showMethod)
              @php
                  $isCurrentMethod = $order->method === $key;
                  $bgColor = $isCurrentMethod ? '#e7f3ff' : '#fff';
                  $itemStyle = 'border: 1px solid #dee2e6; border-radius: 0.375rem; transition: all 0.2s; background-color: ' . $bgColor . ';';
              @endphp
              <div class="form-check mb-3 p-3" style="{{ $itemStyle }}">
                  <input class="form-check-input" type="radio" name="payment-method" id="payment-{{ $key }}" value="{{ $key }}" {{ $isCurrentMethod ? 'checked' : '' }} style="margin-top: 0.5rem;">
                  <label class="form-check-label" for="payment-{{ $key }}" style="width: 100%; cursor: pointer; font-weight: 500;">
                      {{ $title }}
                      @if($isCurrentMethod)
                        <span class="badge bg-primary ms-2">{{ __('order.backend.detail.badge_current') }}</span>
                      @endif
                  </label>
              </div>
              @endif
          @endforeach
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('order.backend.detail.btn_cancel') }}</button>
        <button type="button" class="btn btn-primary" onclick="submitPaymentMethod()">
          <i class="fa fa-save me-1"></i>{{ __('order.backend.detail.btn_save_changes') }}
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Cancel Order Modal -->
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h5 class="modal-title" style="margin: 0;">{{ __('order.backend.detail.modal_cancel_title') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 18px; font-weight: bold; margin-left: auto;">×</button>
      </div>
      <div class="modal-body">
        <div class="alert alert-warning">
          <i class="fa fa-exclamation-triangle me-2"></i>
          {!! __('order.backend.detail.modal_cancel_warning', ['code' => $order->code ?? $order->id]) !!}
        </div>
        
        <div class="mb-3">
          <label class="form-label fw-semibold mb-3">{{ __('order.backend.detail.modal_order_info') }}</label>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">{{ __('order.backend.detail.modal_payer') }}</label>
              @php
                $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
                $hasDiff = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
                $paymentInfo = $notes['payment_info'] ?? null;
                $payerFullname = $hasDiff && $paymentInfo && !empty($paymentInfo['fullname']) 
                  ? $paymentInfo['fullname'] 
                  : $order->fullname;
              @endphp
              <input type="text" class="form-control" value="{{ $payerFullname }}" readonly style="background-color: #f8f9fa; font-weight: 500;">
            </div>
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">{{ __('order.backend.detail.modal_total_amount') }}</label>
              <input type="text" class="form-control text-primary fw-bold" value="{{ number_format($totalPayable) }}{{ __('order.backend.index.currency_suffix') }}" readonly style="background-color: #f8f9fa; font-size: 1.1rem;">
            </div>
          </div>
        </div>
        
        <div class="mb-3">
          <label class="form-label fw-semibold">{{ __('order.backend.detail.modal_cancel_reason') }} <span class="text-danger">*</span></label>
          <textarea class="form-control" id="cancel-reason" rows="4" placeholder="{{ __('order.backend.detail.modal_cancel_reason_placeholder') }}" required></textarea>
          <div class="form-text text-muted mt-1">{{ __('order.backend.detail.modal_cancel_reason_help') }}</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('order.backend.detail.btn_cancel') }}</button>
        <button type="button" class="btn btn-danger" onclick="confirmCancelOrder()">
          <i class="fa fa-ban me-1"></i>{{ __('order.backend.detail.btn_confirm_cancel_order') }}
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Restore Order Modal -->
<div class="modal fade" id="restoreOrderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h5 class="modal-title" style="margin: 0;">{{ __('order.backend.detail.modal_restore_title') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 18px; font-weight: bold; margin-left: auto;">×</button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info">
          <i class="fa fa-info-circle me-2"></i>
          {!! __('order.backend.detail.modal_restore_warning', ['code' => $order->code ?? $order->id]) !!}
        </div>
        
        <div class="mb-3">
          <label class="form-label fw-semibold mb-3">{{ __('order.backend.detail.modal_order_info') }}</label>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">{{ __('order.backend.detail.modal_payer') }}</label>
              @php
                $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
                $hasDiff = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
                $paymentInfo = $notes['payment_info'] ?? null;
                $payerFullname = $hasDiff && $paymentInfo && !empty($paymentInfo['fullname']) 
                  ? $paymentInfo['fullname'] 
                  : $order->fullname;
              @endphp
              <input type="text" class="form-control" value="{{ $payerFullname }}" readonly style="background-color: #f8f9fa; font-weight: 500;">
            </div>
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">{{ __('order.backend.detail.modal_total_amount') }}</label>
              <input type="text" class="form-control text-primary fw-bold" value="{{ number_format($totalPayable) }}{{ __('order.backend.index.currency_suffix') }}" readonly style="background-color: #f8f9fa; font-size: 1.1rem;">
            </div>
          </div>
        </div>
        
        <div class="mb-3">
          <label class="form-label fw-semibold">{{ __('order.backend.detail.modal_restore_reason') }}</label>
          <textarea class="form-control" id="restore-reason" rows="4" placeholder="{{ __('order.backend.detail.modal_restore_reason_placeholder') }}"></textarea>
          <div class="form-text text-muted mt-1">{{ __('order.backend.detail.modal_restore_reason_help') }}</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('order.backend.detail.btn_cancel') }}</button>
        <button type="button" class="btn btn-success" onclick="confirmRestoreOrder()">
          <i class="fa fa-undo me-1"></i>{{ __('order.backend.detail.btn_confirm_restore_order') }}
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Add Payment Modal -->
<div class="modal fade" id="addPaymentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h5 class="modal-title" style="margin: 0;">{{ __('order.backend.detail.modal_payment_title') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 18px; font-weight: bold; margin-left: auto;">×</button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
            <label class="form-label">{{ __('order.backend.detail.modal_order') }}</label>
            <input type="text" class="form-control" value="{{ $order->code ?? $order->id }} - {{ $order->fullname }} - {{ $order->created_at->format('d/m/Y') }}" readonly>
        </div>
        
        <div class="mb-3">
            <label class="form-label">{{ __('order.backend.detail.modal_amount') }} <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="payment-amount" placeholder="{{ __('order.backend.detail.modal_amount_placeholder') }}" oninput="formatCurrency(this)">
        </div>
        
        <div class="mb-3" style="display: flex; gap: 15px; align-items: end;">
            <div style="flex: 1;">
                <label class="form-label">{{ __('order.backend.detail.modal_method') }} <span class="text-danger">*</span></label>
                <select class="form-select" id="payment-method-select" style="width: 100%; height: 38px;">
                    <option value="">{{ __('order.backend.detail.modal_method_placeholder') }}</option>
                    <option value="transfer">{{ __('order.backend.detail.modal_method_transfer') }}</option>
                    <option value="cash">{{ __('order.backend.detail.modal_method_cash') }}</option>
                </select>
            </div>
            <div style="flex: 1;">
                <label class="form-label">{{ __('order.backend.detail.modal_transaction_date') }} <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="payment-date" value="{{ now()->format('Y-m-d') }}" onclick="this.showPicker()" style="width: 100%; height: 38px;">
            </div>
        </div>
        
        <div class="mb-3">
            <label class="form-label">{{ __('order.backend.detail.modal_cashier') }} <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="payment-collector" value="{{ currentAdminUser()->name ?? 'Admin' }}" readonly>
        </div>
        
        <div class="mb-3">
            <label class="form-label">{{ __('order.backend.detail.modal_content') }} <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="payment-content" placeholder="{{ __('order.backend.detail.modal_content_placeholder', ['code' => $order->code ?? $order->id]) }}">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" onclick="addPaymentTransaction()">{{ __('order.backend.detail.btn_save') }}</button>
      </div>
    </div>
  </div>
</div>

<!-- Confirm Payment Online Modal -->
<div class="modal fade" id="confirmPaymentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h5 class="modal-title" style="margin: 0;">{{ __('order.backend.detail.modal_confirm_online_title') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 18px; font-weight: bold; margin-left: auto;">×</button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info">
          <i class="fa fa-info-circle me-2"></i>
          {!! __('order.backend.detail.modal_confirm_online_warning', ['code' => $order->code ?? $order->id]) !!}
        </div>
        
        <div class="mb-3">
          <label class="form-label fw-semibold mb-3">{{ __('order.backend.detail.modal_order_info') }}</label>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">{{ __('order.backend.detail.modal_payer') }}</label>
              @php
                $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
                $hasDiff = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
                $paymentInfo = $notes['payment_info'] ?? null;
                $payerFullname = $hasDiff && $paymentInfo && !empty($paymentInfo['fullname']) 
                  ? $paymentInfo['fullname'] 
                  : $order->fullname;
              @endphp
              <input type="text" class="form-control" value="{{ $payerFullname }}" readonly style="background-color: #f8f9fa; font-weight: 500;">
            </div>
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">{{ __('order.backend.detail.modal_remaining_amount') }}</label>
              @php
                $remainingAmount = max($totalPayable - $paidAmount, 0);
              @endphp
              <input type="text" class="form-control text-primary fw-bold" value="{{ number_format($remainingAmount) }}{{ __('order.backend.index.currency_suffix') }}" readonly style="background-color: #f8f9fa; font-size: 1.1rem;">
              @if($paidAmount > 0)
                <small class="text-muted mt-1 d-block">
                  <i class="fa fa-check-circle text-success me-1"></i>{{ __('order.backend.detail.modal_collected_amount', ['amount' => number_format($paidAmount) . __('order.backend.index.currency_suffix')]) }}
                </small>
              @endif
            </div>
          </div>
        </div>
        
        <div class="mb-3">
          <label class="form-label fw-semibold">{{ __('order.backend.detail.modal_note') }}</label>
          <textarea class="form-control" id="confirm-payment-note" rows="4" placeholder="{{ __('order.backend.detail.modal_note_placeholder') }}"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('order.backend.detail.btn_cancel') }}</button>
        <button type="button" class="btn btn-success" onclick="confirmOnlinePayment()">
          <i class="fa fa-check-circle me-1"></i>{{ __('order.backend.detail.btn_confirm_paid') }}
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Update Document Link Modal -->
<div class="modal fade" id="updateDocumentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">{{ __('order.backend.detail.modal_document_title') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <div class="nav nav-tabs" role="tablist">
            <button class="nav-link active" id="product-docs-tab" data-bs-toggle="tab" data-bs-target="#product-docs" type="button" role="tab">
              {{ __('order.backend.detail.tab_product_documents') }}
            </button>
          </div>
          <div class="tab-content mt-3">
            <div class="tab-pane fade show active" id="product-docs" role="tabpanel">
              <input type="text" class="form-control" id="document-link" placeholder="{{ __('order.backend.detail.placeholder_document_link') }}">
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" onclick="saveDocumentLink()">{{ __('order.backend.detail.btn_save_document') }}</button>
      </div>
    </div>
  </div>
</div>

@include('backend.order.detail-chat-modal')
@include('backend.order.component.po-modal')

<script>
$(document).ready(function() {
    // Tự động mở PO Modal khi có query parameter open_po
    const urlParams = new URLSearchParams(window.location.search);
    const openPoCode = urlParams.get('open_po');
    const orderId = {{ $order->id }};
    
    if (openPoCode && typeof loadPODetails === 'function' && $('#poModal').length > 0) {
        // Đợi một chút để đảm bảo DOM đã load xong
        setTimeout(function() {
            $('#poCode').text(openPoCode);
            $('#poModal').modal('show');
            loadPODetails(orderId, openPoCode, 0); // po_index = 0 mặc định
            
            // Xóa query parameter để không mở lại khi refresh
            const newUrl = window.location.pathname;
            window.history.replaceState({}, document.title, newUrl);
        }, 500);
    }
});
</script>

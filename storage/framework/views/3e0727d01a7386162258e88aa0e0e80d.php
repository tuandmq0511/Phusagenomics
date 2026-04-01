<style>
    .po-badge { display:inline-block; padding:6px 12px; border:1px solid #007bff; border-radius:4px; font-size:12px; background:#fff; color:#000000; margin-right:6px; margin-bottom:6px; }
    .po-clickable { cursor: pointer; transition: all 0.2s; }
    .po-clickable:hover { background: #007bff; color: white; border-color: #007bff; transform: translateY(-1px); box-shadow: 0 2px 4px rgba(0,123,255,0.3); }
    .tracking-info { line-height: 1.3; }
    .tracking-code { margin-bottom: 2px; }
    .paid-amount { color:#16a34a; font-weight:600; }
    .cell-customer small{ color:#6b7280; display:block; }
    .table-order-admin td, .table-order-admin th { vertical-align: middle; }
    .table-order-admin { overflow: visible; }
    @media (max-width: 992px){ .hide-md { display:none; } }
    
    /* Column search styles */
    .column-search-icon {
        cursor: pointer;
        margin-left: 5px;
        color: #337ab7;
        display: inline-block;
        vertical-align: middle;
        font-size: 14px;
    }
    
    .column-search-icon:hover {
        color: #23527c;
    }
    
    .table-order-admin th {
        white-space: nowrap;
        position: relative;
    }
    
    .column-search-row {
        display: none;
        background-color: #f9f9f9;
    }
    
    .column-search-row th {
        padding: 8px !important;
    }
    
    .column-search-input {
        font-size: 12px;
        padding: 5px 8px !important;
        width: 100%;
    }
    
    .column-search-input.mt5 {
        margin-top: 5px;
    }
    
    /* Filter responsive styles */
    @media (max-width: 992px) {
        .filter-wrapper .uk-flex-space-between {
            flex-direction: column;
            gap: 15px;
        }
        
        .filter-wrapper .uk-flex-middle {
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .filter-wrapper .action {
            width: 100%;
        }
        
        .filter-wrapper .action .uk-flex {
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .filter-wrapper .mr10 {
            width: 100%;
            margin-right: 0;
        }
        
        .filter-wrapper .mr10 .form-control,
        .filter-wrapper .mr10 select {
            width: 100% !important;
            margin-left: 0 !important;
            margin-bottom: 10px;
        }
        
        .filter-wrapper .date-item-box {
            width: 100%;
        }
        
        .filter-wrapper .date-item-box .form-control {
            width: 100% !important;
            max-width: 100% !important;
        }
        
        .filter-wrapper .perpage {
            width: 100%;
        }
    }
    
    @media (max-width: 768px) {
        .filter-wrapper .uk-flex-space-between {
            flex-direction: column;
            gap: 10px;
        }
        
        .filter-wrapper .uk-flex-middle {
            flex-direction: column;
            align-items: stretch;
            width: 100%;
        }
        
        .filter-wrapper .action {
            width: 100%;
        }
        
        .filter-wrapper .action .uk-flex {
            flex-direction: column;
            width: 100%;
        }
        
        .filter-wrapper .mr10 {
            width: 100%;
        }
        
        .filter-wrapper .mr10 .form-control,
        .filter-wrapper .mr10 select {
            width: 100% !important;
            margin-left: 0 !important;
            margin-bottom: 10px;
        }
        
        .filter-wrapper .date-item-box {
            width: 100%;
        }
        
        .filter-wrapper .date-item-box .form-control {
            width: 100% !important;
            max-width: 100% !important;
        }
        
        .filter-wrapper .perpage {
            width: 100%;
        }
        
        .filter-wrapper .perpage select {
            width: 100% !important;
        }
    }
    
    /* Order Status Tooltip Styles */
    .customer-name-tooltip {
        position: relative;
        display: inline-block;
        cursor: pointer;
    }
    
    .order-status-tooltip {
        visibility: hidden;
        opacity: 0;
        position: absolute;
        z-index: 9999;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        margin-bottom: 8px;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 6px;
        pointer-events: none;
    }
    
    .order-status-tooltip::after {
        content: "";
        position: absolute;
        top: 100%;
        left: 50%;
        transform: translateX(-50%);
        border: 5px solid transparent;
    }
    
    /* Status Colors */
    .status-new { background: #3b82f6; color: white; } /* Mới đặt - Xanh dương */
    .status-new::after { border-top-color: #3b82f6; }
    
    .status-awaiting-payment { background: #9b59b6; color: white; } /* Chờ thanh toán - Tím */
    .status-awaiting-payment::after { border-top-color: #9b59b6; }
    
    .status-processing { background: #f39c12; color: white; } /* Đang xử lý - Vàng */
    .status-processing::after { border-top-color: #f39c12; }
    
    .status-completed { background: #27ae60; color: white; } /* Đã hoàn thành - Xanh lá đậm */
    .status-completed::after { border-top-color: #27ae60; }
    
    .status-cancelled { background: #e74c3c; color: white; } /* Đã hủy - Đỏ */
    .status-cancelled::after { border-top-color: #e74c3c; }
    
    .status-shipping { background: #2ecc71; color: white; } /* Đang giao hàng - Xanh lá nhạt */
    .status-shipping::after { border-top-color: #2ecc71; }
    
    /* Status Icons - Hiển thị trước tên khách hàng */
    .customer-status-icon {
        font-size: 16px;
        display: inline-block;
        margin-right: 8px;
        vertical-align: middle;
        background: none !important;
        border: none !important;
        padding: 0 !important;
    }
    
    .customer-status-icon i {
        background: none !important;
        border: none !important;
        padding: 0 !important;
    }
    
    /* Customer name color based on status */
    .customer-name-new {
        color: #3b82f6 !important; /* Mới đặt - Xanh dương */
    }
    
    .customer-name-new strong {
        color: #3b82f6 !important;
    }
    
    .customer-name-cancelled {
        color: #e74c3c !important; /* Đã hủy - Đỏ */
    }
    
    .customer-name-cancelled strong {
        color: #e74c3c !important;
    }
    
    .customer-name-awaiting_payment {
        color: #9b59b6 !important; /* Chờ thanh toán - Tím */
    }
    
    .customer-name-awaiting_payment strong {
        color: #9b59b6 !important;
    }
    
    .customer-name-processing {
        color: #f39c12 !important; /* Đang xử lý - Vàng */
    }
    
    .customer-name-processing strong {
        color: #f39c12 !important;
    }
    
    .customer-name-completed {
        color: #27ae60 !important; /* Đã hoàn thành - Xanh lá đậm */
    }
    
    .customer-name-completed strong {
        color: #27ae60 !important;
    }
    
    .customer-name-shipping {
        color: #2ecc71 !important; /* Đang giao hàng - Xanh lá nhạt */
    }
    
    .customer-name-shipping strong {
        color: #2ecc71 !important;
    }
    
    .customer-name-tooltip:hover .order-status-tooltip {
        visibility: visible;
        opacity: 1;
    }
    
    /* Tăng width cột Khách hàng để thông tin không bị xuống dòng */
    .table-order-admin th:nth-child(3),
    .table-order-admin td:nth-child(3) {
        width: 280px !important;
        min-width: 280px !important;
        max-width: 280px !important;
        position: relative;
    }
    
    /* Đảm bảo nội dung cột khách hàng hiển thị tốt */
    .table-order-admin td:nth-child(3) {
        white-space: normal;
        overflow: visible;
    }
    
    /* Cho phép xuống dòng cho thông tin khách hàng */
    .table-order-admin td:nth-child(3) small {
        white-space: normal;
        display: block;
        margin-top: 4px;
        line-height: 1.3;
    }
    
    /* Responsive styles for table */
    @media (max-width: 1200px) {
        .table-order-admin th:nth-child(3),
        .table-order-admin td:nth-child(3) {
            width: 250px !important;
            min-width: 250px !important;
            max-width: 250px !important;
        }
    }
    
    @media (max-width: 992px) {
        .table-order-admin th:nth-child(3),
        .table-order-admin td:nth-child(3) {
            width: 200px !important;
            min-width: 200px !important;
            max-width: 200px !important;
        }
        
        .table-order-admin th,
        .table-order-admin td {
            font-size: 12px;
            padding: 8px 6px !important;
        }
        
        .table-order-admin th:nth-child(2),
        .table-order-admin td:nth-child(2) {
            white-space: nowrap;
        }
    }
    
    @media (max-width: 768px) {
        .table-order-admin th:nth-child(3),
        .table-order-admin td:nth-child(3) {
            width: 180px !important;
            min-width: 180px !important;
            max-width: 180px !important;
        }
        
        .table-order-admin th,
        .table-order-admin td {
            font-size: 11px;
            padding: 6px 4px !important;
        }
        
        .po-badge {
            font-size: 10px;
            padding: 4px 8px;
            margin-right: 4px;
            margin-bottom: 4px;
        }
        
        .customer-status-icon {
            font-size: 14px;
            margin-right: 4px;
        }
    }
    
    @media (max-width: 576px) {
        .table-order-admin th:nth-child(3),
        .table-order-admin td:nth-child(3) {
            width: 150px !important;
            min-width: 150px !important;
            max-width: 150px !important;
        }
        
        .table-order-admin th,
        .table-order-admin td {
            font-size: 10px;
            padding: 5px 3px !important;
        }
        
        .table-order-admin td:nth-child(3) small {
            font-size: 9px;
        }
        
        .paid-amount {
            font-size: 10px;
        }
    }
    
    /* Header (ibox-title) responsive */
    @media (max-width: 768px) {
        .ibox-title.uk-flex-space-between {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        
        .ibox-title .uk-flex-middle {
            width: 100%;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .ibox-title h5 {
            margin-bottom: 0;
            width: 100%;
        }
        
        .ibox-title .btn {
            width: 100%;
            margin-left: 0 !important;
            margin-top: 10px;
        }
        
        .ibox-title .toolbox {
            width: 100%;
        }
    }
    
</style>
<div class="table-responsive">
<table class="table table-striped table-bordered table-order-admin">
    <thead>
        <tr>
            <th>
                <?php echo e(__('order.backend.index.th_id')); ?>

                <i class="fa fa-search column-search-icon" data-column="code" title="<?php echo e(__('order.backend.index.search_by_code')); ?>"></i>
            </th>
            <th><?php echo e(__('order.backend.index.th_time')); ?></th>
            <th>
                <?php echo e(__('order.backend.index.th_customer')); ?>

                <i class="fa fa-search column-search-icon" data-column="fullname" title="<?php echo e(__('order.backend.index.search_by_customer')); ?>"></i>
            </th>
            <th class="hide-md">
                <?php echo e(__('order.backend.index.th_po_list')); ?>

                <i class="fa fa-search column-search-icon" data-column="po_code" title="<?php echo e(__('order.backend.index.placeholder_po')); ?>"></i>
            </th>
            <th class="hide-md">
                <?php echo e(__('order.backend.index.th_tracking')); ?>

                <i class="fa fa-search column-search-icon" data-column="tracking_code" title="<?php echo e(__('order.backend.index.placeholder_tracking')); ?>"></i>
            </th>
            <th class="hide-md text-center"><?php echo e(__('order.backend.index.th_region')); ?></th>
            <th class="text-center">
                <?php echo e(__('order.backend.index.th_payment_method')); ?>

                <i class="fa fa-search column-search-icon" data-column="company" title="<?php echo e(__('order.backend.index.search_by_company_tax')); ?>"></i>
            </th>
            <th class="hide-md text-center"><?php echo e(__('order.backend.index.th_debt_due')); ?></th>
            <th class="text-right"><?php echo e(__('order.backend.index.th_paid')); ?></th>
        </tr>
        
        <tr class="column-search-row">
            <th>
                <input type="text" name="search_code" value="<?php echo e(request('search_code') ?: old('search_code')); ?>" placeholder="<?php echo e(__('order.backend.index.placeholder_order_code')); ?>" class="form-control column-search-input">
            </th>
            <th></th>
            <th>
                <input type="text" name="search_fullname" value="<?php echo e(request('search_fullname') ?: old('search_fullname')); ?>" placeholder="<?php echo e(__('order.backend.index.placeholder_customer_name')); ?>" class="form-control column-search-input">
                <input type="text" name="search_phone" value="<?php echo e(request('search_phone') ?: old('search_phone')); ?>" placeholder="<?php echo e(__('order.backend.index.placeholder_phone')); ?>" class="form-control column-search-input mt5">
                <input type="text" name="search_email" value="<?php echo e(request('search_email') ?: old('search_email')); ?>" placeholder="<?php echo e(__('order.backend.index.placeholder_email')); ?>" class="form-control column-search-input mt5">
            </th>
            <th class="hide-md">
                <input type="text" name="search_po_code" value="<?php echo e(request('search_po_code') ?: old('search_po_code')); ?>" placeholder="<?php echo e(__('order.backend.index.placeholder_po')); ?>" class="form-control column-search-input">
            </th>
            <th class="hide-md">
                <input type="text" name="search_tracking_code" value="<?php echo e(request('search_tracking_code') ?: old('search_tracking_code')); ?>" placeholder="<?php echo e(__('order.backend.index.placeholder_tracking')); ?>" class="form-control column-search-input">
            </th>
            <th class="hide-md text-center"></th>
            <th class="text-center">
                <input type="text" name="search_company" value="<?php echo e(request('search_company') ?: old('search_company')); ?>" placeholder="<?php echo e(__('order.backend.index.placeholder_company')); ?>" class="form-control column-search-input">
                <input type="text" name="search_tax_code" value="<?php echo e(request('search_tax_code') ?: old('search_tax_code')); ?>" placeholder="<?php echo e(__('order.backend.index.placeholder_tax')); ?>" class="form-control column-search-input mt5">
            </th>
            <th class="hide-md text-center"></th>
            <th class="text-right">
                <button type="submit" class="btn btn-sm btn-primary" style="font-size: 11px; padding: 3px 8px; margin-right: 5px;">
                    <i class="fa fa-search"></i> <?php echo e(__('order.backend.index.btn_search')); ?>

                </button>
                <button type="button" class="btn btn-sm btn-default clear-column-search" style="font-size: 11px; padding: 3px 8px;"><?php echo e(__('order.backend.index.btn_clear')); ?></button>
            </th>
        </tr>
    </thead>
    <tbody>
        <?php if(isset($orders) && is_object($orders)): ?>
            <?php $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    // Payments logs are saved in notes JSON (type = payment)
                    $logs = $order->notes ?? null;
                    if(!is_array($logs)){
                        $logs = $logs ? json_decode($logs, true) : [];
                    }
                    $paidAmount = collect($logs)->where('type','payment')->sum(function($i){ return (float)($i['amount'] ?? 0); });
                    
                    // ✅ Lấy cartSubtotal (tổng trước giảm giá) nếu có, nếu không thì dùng cartTotal
                    $cartSubtotal = (int)($order->cart['cartSubtotal'] ?? $order->cart['cartTotal'] ?? 0);
                    $cartTotal = (int)($order->cart['cartTotal'] ?? 0); // Đã trừ discount (đã bao gồm VAT)
                    $orderDiscount = (int)($order->promotion['discount'] ?? 0);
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
                        $totalPayable = max(($cartTotal - $vatAmount) + $vatAmount + $shippingFee, 0);
                    } else {
                        // Đơn hàng mới: Giá đã bao gồm VAT, không cần hiển thị VAT riêng
                        $vatRate = null;
                        // Tổng thanh toán = cartTotal (đã bao gồm VAT) + Phí giao hàng
                        $totalPayable = max($cartTotal + $shippingFee, 0);
                    }
                    $oligoCount = \App\Models\OligoSequence::where('order_id', $order->id)->count();
                    
                    // Lấy thông tin hình thức thanh toán
                    $paymentMethod = $order->method ?? '';
                    $debtDeadline = $order->debt_payment_deadline;
                    
                    // Định dạng hiển thị hình thức thanh toán
                    $pmFromConfig = collect(__('payment.method'))->firstWhere('name', $paymentMethod);
                    $paymentMethodDisplay = data_get($pmFromConfig, 'title');
                    if ($paymentMethodDisplay === null) {
                        switch ($paymentMethod) {
                            case 'cash':
                                $paymentMethodDisplay = __('order.backend.index.method_cash');
                                break;
                            case 'transfer':
                                $paymentMethodDisplay = __('order.backend.index.method_transfer');
                                break;
                            case 'wallet':
                                $paymentMethodDisplay = __('order.backend.index.method_wallet');
                                break;
                            default:
                                $paymentMethodDisplay = __('order.backend.index.method_unknown');
                        }
                    }
                    $paymentMethodClass = '';
                    $paymentMethodStyle = '';
                    switch($paymentMethod) {
                        case 'debt':
                            $paymentMethodClass = 'badge-warning';
                            break;
                        case 'online':
                            $paymentMethodClass = 'badge-primary';
                            break;
                        case 'accumulated_fund':
                            $paymentMethodClass = 'badge-info';
                            break;
                        case 'promotional_account':
                            $paymentMethodClass = 'badge-success';
                            break;
                        case 'internal':
                            $paymentMethodClass = 'badge';
                            $paymentMethodStyle = 'background-color: #9b59b6; color: white;';
                            break;
                        case 'cash':
                            $paymentMethodClass = 'badge-success';
                            break;
                        case 'transfer':
                            $paymentMethodClass = 'badge-info';
                            break;
                        case 'wallet':
                            $paymentMethodClass = 'badge-primary';
                            break;
                        default:
                            $paymentMethodClass = 'badge-secondary';
                            break;
                    }
                    
                    // Định dạng hiển thị hạn công nợ
                    $debtDeadlineDisplay = '-';
                    $debtDeadlineClass = '';
                    if($paymentMethod === 'debt' && $debtDeadline) {
                        $deadlineDate = \Carbon\Carbon::parse($debtDeadline);
                        $now = \Carbon\Carbon::now();
                        $daysLeft = $now->diffInDays($deadlineDate, false);
                        
                        if($daysLeft > 0) {
                            $debtDeadlineDisplay = $deadlineDate->format('d/m/Y');
                            $debtDeadlineClass = $daysLeft <= 3 ? 'text-danger' : ($daysLeft <= 7 ? 'text-warning' : 'text-success');
                        } else {
                            $debtDeadlineDisplay = $deadlineDate->format('d/m/Y') . __('order.backend.index.debt_overdue');
                            $debtDeadlineClass = 'text-danger';
                        }
                    }
                    
                    // Xác định trạng thái đơn hàng cho tooltip
                    $orderStatus = 'new'; // Mặc định là mới đặt
                    $statusText = __('order.backend.index.status_new');
                    $statusClass = 'status-new';
                    $statusIcon = '<i class="fa fa-exclamation-circle" style="color: #3b82f6;"></i>';
                    
                    // Kiểm tra trạng thái hủy đơn trước (ưu tiên cao nhất)
                    if($order->confirm === 'cancle') {
                        $orderStatus = 'cancelled';
                        $statusText = __('order.backend.index.status_cancelled');
                        $statusClass = 'status-cancelled';
                        $statusIcon = '<i class="fa fa-times-circle" style="color: #e74c3c;"></i>';
                    }
                    // Kiểm tra trạng thái giao hàng (ưu tiên cao - không phụ thuộc vào confirm)
                    elseif($order->delivery === 'shipping') {
                        $orderStatus = 'shipping';
                        $statusText = __('order.backend.index.status_shipping');
                        $statusClass = 'status-shipping';
                        $statusIcon = '<i class="fa fa-truck" style="color: #2ecc71;"></i>';
                    }
                    elseif($order->delivery === 'delivered') {
                        $orderStatus = 'completed';
                        $statusText = __('order.backend.index.status_delivered');
                        $statusClass = 'status-completed';
                        $statusIcon = '<i class="fa fa-check-circle" style="color: #27ae60;"></i>';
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
                            $statusClass = 'status-completed';
                            $statusIcon = '<i class="fa fa-check-circle" style="color: #27ae60;"></i>';
                        } else {
                            // Vẫn đang xử lý
                            $orderStatus = 'processing';
                            $statusText = __('order.backend.index.status_processing');
                            $statusClass = 'status-processing';
                            $statusIcon = '<i class="fa fa-clock-o" style="color: #f39c12;"></i>';
                        }
                    }
                    // Trạng thái pending hoặc chưa xác nhận
                    elseif($order->confirm === 'pending') {
                        // Phân biệt đơn hàng online chưa thanh toán
                        if($order->method === 'online' && $order->payment === 'unpaid') {
                            $orderStatus = 'awaiting_payment';
                            $statusText = __('order.backend.index.status_awaiting_payment');
                            $statusClass = 'status-awaiting-payment';
                            $statusIcon = '<i class="fa fa-credit-card" style="color: #9b59b6;"></i>';
                        } else {
                            $orderStatus = 'new';
                            $statusText = __('order.backend.index.status_new');
                            $statusClass = 'status-new';
                            $statusIcon = '<i class="fa fa-exclamation-circle" style="color: #3b82f6;"></i>';
                        }
                    }
                    // Fallback: kiểm tra trường status nếu có
                    elseif($order->status) {
                        switch($order->status) {
                            case 'processing':
                            case 'confirmed':
                                $orderStatus = 'processing';
                                $statusText = __('order.backend.index.status_processing');
                                $statusClass = 'status-processing';
                                $statusIcon = '<i class="fa fa-clock-o" style="color: #f39c12;"></i>';
                                break;
                            case 'completed':
                            case 'delivered':
                                $orderStatus = 'completed';
                                $statusText = __('order.backend.index.status_completed');
                                $statusClass = 'status-completed';
                                $statusIcon = '<i class="fa fa-check-circle" style="color: #27ae60;"></i>';
                                break;
                            case 'cancelled':
                            case 'canceled':
                                $orderStatus = 'cancelled';
                                $statusText = __('order.backend.index.status_cancelled');
                                $statusClass = 'status-cancelled';
                                $statusIcon = '<i class="fa fa-times-circle" style="color: #e74c3c;"></i>';
                                break;
                        }
                    }
                ?>
                <tr>
                    <td>
                        <a href="<?php echo e(route('order.detail', $order->id)); ?>"><?php echo e($order->code ?? $order->id); ?></a>
                    </td>
                    <td><?php echo e(convertDateTime($order->created_at, 'd/m/Y H:i')); ?></td>
                    <td class="cell-customer">
                        <?php
                            // Kiểm tra xem có thông tin thanh toán riêng biệt không
                            $notes = is_string($order->notes) ? json_decode($order->notes, true) : $order->notes;
                            $differentShippingAddress = isset($notes['different_shipping_address']) ? $notes['different_shipping_address'] : false;
                            $paymentInfo = isset($notes['payment_info']) ? $notes['payment_info'] : null;
                            
                            // Hiển thị thông tin người thanh toán
                            if ($differentShippingAddress && $paymentInfo) {
                                $customerName = $paymentInfo['fullname'] ?? $order->fullname;
                                $customerPhone = $paymentInfo['phone'] ?? $order->phone;
                                $customerAddress = $paymentInfo['address'] ?? $order->address;
                                $customerWard = $paymentInfo['ward_name'] ?? null;
                                $customerProvince = $paymentInfo['province_name'] ?? null;
                            } else {
                                // Layout 1 cột hoặc không có thông tin thanh toán riêng - hiển thị thông tin chính
                                $customerName = $order->fullname;
                                $customerPhone = $order->phone;
                                $customerAddress = $order->address;
                                $customerWard = $notes['ward_name'] ?? $order->ward_name ?? null;
                                $customerProvince = $notes['province_name'] ?? $order->province_name ?? null;
                            }
                            
                            // Ghép địa chỉ đầy đủ
                            $customerAddressParts = array_filter([
                                $customerAddress,
                                $customerWard ?? '',
                                $customerProvince ?? ''
                            ]);
                            $customerFullAddress = implode(', ', $customerAddressParts);
                        ?>
                        <div class="customer-name-tooltip">
                            <a href="<?php echo e(route('order.detail', $order->id)); ?>" class="customer-name-<?php echo e($orderStatus); ?>">
                                <span class="customer-status-icon"><?php echo $statusIcon; ?></span>
                                <strong><?php echo e($customerName); ?></strong>
                            </a>
                            <div class="order-status-tooltip <?php echo e($statusClass); ?>">
                                <?php echo e($statusText); ?>

                            </div>
                        </div>
                        <small><?php echo e($customerPhone); ?> · <?php echo e($customerFullAddress); ?></small>
                    </td>
                    <td class="hide-md">
                        <?php if($order->po_codes && is_array($order->po_codes) && count($order->po_codes) > 0): ?>
                            <?php $__currentLoopData = $order->po_codes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $poData): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    // Count how many PO codes of the same type come before this one
                                    $sameTypeCount = 0;
                                    for ($i = 0; $i < $index; $i++) {
                                        if (isset($order->po_codes[$i]) && $order->po_codes[$i]['product_type'] === $poData['product_type']) {
                                            $sameTypeCount++;
                                        }
                                    }
                                    
                                    // Find matching product in order to get product_id, product_identifier, and REAL product name
                                    $productId = null;
                                    $productIdentifier = null;
                                    $productName = 'N/A';
                                    
                                    // NEW LOGIC: Use po_index to directly map to the correct product
                                    // This handles cases where multiple PO codes have the same po_code but different po_index
                                    if (isset($order->products[$index])) {
                                        $product = $order->products[$index];
                                        $productId = $product->pivot->product_id ?? $product->id;
                                        $productIdentifier = $product->pivot->uuid ?? ('item_' . $index);
                                        $productName = $product->pivot->name ?? $product->name ?? 'N/A';
                                    } else {
                                        // Fallback: Try to find the product that matches this PO using old logic
                                        foreach ($order->products as $productIndex => $product) {
                                            $productNameLower = strtolower($product->pivot->name ?? $product->name ?? '');
                                            $poProductType = $poData['product_type'] ?? '';
                                            
                                            // Check if this product matches the PO product type
                                            $matches = false;
                                            switch($poProductType) {
                                                case 'hiod':
                                                    $matches = strpos($productNameLower, 'hiod') !== false;
                                                    break;
                                                case 'long':
                                                    $matches = strpos($productNameLower, 'long') !== false;
                                                    break;
                                                case 'premium':
                                                    $matches = strpos($productNameLower, 'premium') !== false;
                                                    break;
                                                case 'probe':
                                                    $matches = strpos($productNameLower, 'probe') !== false || strpos($productNameLower, 'taqman') !== false;
                                                    break;
                                                case 'endo_exo':
                                                    $matches = strpos($productNameLower, 'endo') !== false || strpos($productNameLower, 'exo') !== false;
                                                    break;
                                                case 'single_fluor':
                                                    $matches = strpos($productNameLower, 'single') !== false && (strpos($productNameLower, 'fluor') !== false || strpos($productNameLower, 'flourescene') !== false);
                                                    break;
                                            }
                                            
                                            if ($matches) {
                                                // Count how many products of the same type come before this one
                                                $sameTypeProductCount = 0;
                                                for ($j = 0; $j < $productIndex; $j++) {
                                                    $prevProductNameLower = strtolower($order->products[$j]->pivot->name ?? $order->products[$j]->name ?? '');
                                                    $prevMatches = false;
                                                    switch($poProductType) {
                                                        case 'hiod':
                                                            $prevMatches = strpos($prevProductNameLower, 'hiod') !== false;
                                                            break;
                                                        case 'long':
                                                            $prevMatches = strpos($prevProductNameLower, 'long') !== false;
                                                            break;
                                                        case 'premium':
                                                            $prevMatches = strpos($prevProductNameLower, 'premium') !== false;
                                                            break;
                                                        case 'probe':
                                                            $prevMatches = strpos($prevProductNameLower, 'probe') !== false || strpos($prevProductNameLower, 'taqman') !== false;
                                                            break;
                                                        case 'endo_exo':
                                                            $prevMatches = strpos($prevProductNameLower, 'endo') !== false || strpos($prevProductNameLower, 'exo') !== false;
                                                            break;
                                                        case 'single_fluor':
                                                            $prevMatches = strpos($prevProductNameLower, 'single') !== false && (strpos($prevProductNameLower, 'fluor') !== false || strpos($prevProductNameLower, 'flourescene') !== false);
                                                            break;
                                                    }
                                                    if ($prevMatches) {
                                                        $sameTypeProductCount++;
                                                    }
                                                }
                                                
                                                // If this is the right product based on same type count
                                                if ($sameTypeProductCount === $sameTypeCount) {
                                                    $productId = $product->pivot->product_id ?? $product->id;
                                                    $productIdentifier = $product->pivot->uuid ?? ('item_' . $productIndex);
                                                    $productName = $product->pivot->name ?? $product->name ?? 'N/A';
                                                    
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                    
                                    
                                    // Create unique identifier for this PO
                                    $poIdentifier = $poData['po_code'] . '_' . $index;
                                ?>
                                <span class="po-badge po-clickable" 
                                      data-po-code="<?php echo e($poData['po_code']); ?>" 
                                      data-order-id="<?php echo e($order->id); ?>"
                                      data-product-type="<?php echo e($poData['product_type'] ?? 'Unknown'); ?>"
                                      data-product-count="<?php echo e($poData['product_count'] ?? 0); ?>"
                                      data-po-index="<?php echo e($index); ?>"
                                      data-product-name="<?php echo e($productName); ?>"
                                      data-product-id="<?php echo e($productId); ?>"
                                      data-product-identifier="<?php echo e($productIdentifier); ?>"
                                      title="<?php echo e(__('order.backend.index.po_title_detail', ['product' => $productName, 'index' => $index + 1])); ?>">
                                    <?php echo e($poData['po_code']); ?>

                                </span>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php elseif($order->po_code): ?>
                            <?php
                                // For single po_code, try to find matching product
                                $productId = null;
                                $productIdentifier = null;
                                $productName = 'N/A';
                                
                                // Try to find the first oligo product
                                foreach ($order->products as $productIndex => $product) {
                                    $productNameLower = strtolower($product->pivot->name ?? $product->name ?? '');
                                    if (strpos($productNameLower, 'oligo') !== false) {
                                        $productId = $product->pivot->product_id ?? $product->id;
                                        $productIdentifier = $product->pivot->uuid ?? ('item_' . $productIndex);
                                        $productName = $product->pivot->name ?? $product->name ?? 'N/A';
                                        break;
                                    }
                                }
                            ?>
                            <span class="po-badge po-clickable" 
                                  data-po-code="<?php echo e($order->po_code); ?>" 
                                  data-order-id="<?php echo e($order->id); ?>"
                                  data-product-id="<?php echo e($productId); ?>"
                                  data-product-identifier="<?php echo e($productIdentifier); ?>"
                                  data-product-name="<?php echo e($productName); ?>"
                                  title="<?php echo e(__('order.backend.index.po_title_detail_simple', ['product' => $productName])); ?>">
                                <?php echo e($order->po_code); ?>

                            </span>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="hide-md">
                        <?php
                            $poCodes = $order->po_codes ? (is_array($order->po_codes) ? $order->po_codes : json_decode($order->po_codes, true)) : [];
                            $hasTrackingCodes = false;
                            $trackingCodes = [];
                            
                            // Lấy mã vận đơn từ po_codes - chỉ lấy những PO có tracking_code
                            foreach($poCodes as $po) {
                                if(isset($po['tracking_code']) && !empty($po['tracking_code'])) {
                                    $trackingCodes[] = [
                                        'po_code' => $po['po_code'] ?? '',
                                        'tracking_code' => $po['tracking_code'],
                                        'shipping_company' => $po['shipping_company'] ?? '',
                                        'shipping_updated_at' => $po['shipping_updated_at'] ?? ''
                                    ];
                                    $hasTrackingCodes = true;
                                }
                            }
                            
                            // Nếu không có mã vận đơn từ PO nào, kiểm tra mã chung của đơn hàng
                            if(!$hasTrackingCodes && $order->tracking_code) {
                                $trackingCodes[] = [
                                    'po_code' => '',
                                    'tracking_code' => $order->tracking_code,
                                    'shipping_company' => $order->shipping_company ?? '',
                                    'shipping_updated_at' => $order->shipping_updated_at ? $order->shipping_updated_at->format('Y-m-d H:i:s') : ''
                                ];
                                $hasTrackingCodes = true;
                            }
                        ?>
                        
                        <?php if($hasTrackingCodes): ?>
                            <div class="tracking-info">
                                <?php $__currentLoopData = $trackingCodes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $tracking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="tracking-code" style="<?php echo e($index > 0 ? 'margin-top: 4px;' : ''); ?>">
                                        <?php if($tracking['po_code']): ?>
                                            <button type="button" 
                                                    class="tracking-code-clickable" 
                                                    data-po-code="<?php echo e($tracking['po_code']); ?>" 
                                                    data-order-id="<?php echo e($order->id); ?>"
                                                    data-po-index="<?php echo e(array_search($tracking, $trackingCodes)); ?>"
                                                    title="<?php echo e(__('order.backend.index.tracking_title_view')); ?>"
                                                    style="padding: 6px 12px; border: 1px solid #dc3545; background: white; color: #000000; border-radius: 4px; font-size: 12px; cursor: pointer; transition: all 0.2s ease; margin: 2px;"
                                                    onmouseover="this.style.background='#dc3545'; this.style.color='white'; this.style.boxShadow='0 2px 4px rgba(220,53,69,0.3)';"
                                                    onmouseout="this.style.background='white'; this.style.color='#000000'; this.style.boxShadow='none';">
                                                <?php echo e($tracking['tracking_code']); ?>

                                            </button>
                                        <?php else: ?>
                                            <button type="button" 
                                                    class="tracking-code-clickable" 
                                                    data-po-code="<?php echo e($order->po_code ?? ''); ?>" 
                                                    data-order-id="<?php echo e($order->id); ?>"
                                                    data-po-index=""
                                                    title="<?php echo e(__('order.backend.index.tracking_title_view')); ?>"
                                                    style="padding: 6px 12px; border: 1px solid #dc3545; background: white; color: #000000; border-radius: 4px; font-size: 12px; cursor: pointer; transition: all 0.2s ease; margin: 2px;"
                                                    onmouseover="this.style.background='#dc3545'; this.style.color='white'; this.style.boxShadow='0 2px 4px rgba(220,53,69,0.3)';"
                                                    onmouseout="this.style.background='white'; this.style.color='#000000'; this.style.boxShadow='none';">
                                                <?php echo e($tracking['tracking_code']); ?>

                                            </button>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php else: ?>
                            <span class="text-muted"><?php echo e(__('order.backend.index.no_tracking_yet')); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="hide-md text-center">
                        <?php if($order->distribution): ?>
                            <span class="badge badge-primary" style="font-size:11px;"><?php echo e($order->distribution->name); ?></span>
                        <?php else: ?>
                            <span class="text-muted" style="font-size:12px;">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <span class="badge <?php echo e($paymentMethodClass); ?>" <?php if($paymentMethodStyle): ?> style="<?php echo e($paymentMethodStyle); ?>" <?php endif; ?>><?php echo e($paymentMethodDisplay); ?></span>
                    </td>
                    <td class="hide-md text-center">
                        <span class="<?php echo e($debtDeadlineClass); ?>"><?php echo e($debtDeadlineDisplay); ?></span>
                    </td>
                    <td class="text-right">
                        <span><?php echo e(number_format($paidAmount)); ?><?php echo e(__('order.backend.index.currency_suffix')); ?></span>
                        <span class="paid-amount"> / <?php echo e(number_format($totalPayable)); ?><?php echo e(__('order.backend.index.currency_suffix')); ?></span>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
    </tbody>
</table>
</div>
<?php echo e($orders->links('pagination::bootstrap-4')); ?>

<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/order/component/table.blade.php ENDPATH**/ ?>
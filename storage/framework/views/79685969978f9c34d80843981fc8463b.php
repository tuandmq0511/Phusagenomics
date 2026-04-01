<?php $__env->startSection('content'); ?>
    <div class="container my-order-container">
        <div class="row">
            <div class="col-12 col-md-4 col-lg-3">
                <?php echo $__env->make('frontend.auth.customer.components.sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
            <div class="col-12 col-md-8 col-lg-9">
                <h2 class="text-center mb-4 page-title">
                    <i class="fas fa-shopping-bag"></i>
                    <?php echo e(__('messages.mail_order.order_detail')); ?> #<?php echo e($order->code ?? $order->id); ?>

                </h2>
    <div class="order-section">

        
        <div class="ibox">
            <div class="ibox-title">
                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                    <div class="ibox-title-left">   
                        <span><?php echo e(__('messages.my_order.order_detail')); ?> #<?php echo e($order->code ?? $order->id); ?></span>
                        
                    </div>
                    <div class="ibox-title-right">
                        <?php echo e($order->created_at); ?>

                    </div>
                </div>
                
                
                <?php
                    // Xác định trạng thái đơn hàng
                    $orderStatus = 'new'; // Mặc định là mới đặt
                    $statusText = __('messages.my_order.status_new');
                    $statusClass = 'badge-primary';
                    $statusIcon = '<i class="fa fa-exclamation-circle"></i>';
                    
                    // Kiểm tra trạng thái hủy đơn trước (ưu tiên cao nhất)
                    if($order->confirm === 'cancle') {
                        $orderStatus = 'cancelled';
                        $statusText = __('messages.my_order.status_cancelled');
                        $statusClass = 'badge-danger';
                        $statusIcon = '<i class="fa fa-times-circle"></i>';
                    }
                    // Kiểm tra trạng thái giao hàng (ưu tiên cao - không phụ thuộc vào confirm)
                    elseif($order->delivery === 'shipping') {
                        $orderStatus = 'shipping';
                        $statusText = __('messages.my_order.status_shipping');
                        $statusClass = 'badge-info';
                        $statusIcon = '<i class="fa fa-truck"></i>';
                    }
                    elseif($order->delivery === 'delivered') {
                        $orderStatus = 'completed';
                        $statusText = __('messages.my_order.status_delivered');
                        $statusClass = 'badge-success';
                        $statusIcon = '<i class="fa fa-check-circle"></i>';
                    }
                    // Kiểm tra trạng thái xác nhận
                    elseif($order->confirm === 'confirm') {
                        // Kiểm tra trạng thái production để phân biệt "đang xử lý" và "đã hoàn thành"
                        $productions = $order->productions ?? collect();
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
                        
                        if($allCompleted && !$hasProcessing && $productions->count() > 0) {
                            // Tất cả production đã hoàn thành
                            $orderStatus = 'completed';
                            $statusText = __('messages.my_order.status_completed');
                            $statusClass = 'badge-success';
                            $statusIcon = '<i class="fa fa-check-circle"></i>';
                        } else {
                            // Vẫn đang xử lý
                            $orderStatus = 'processing';
                            $statusText = __('messages.my_order.status_processing');
                            $statusClass = 'badge-warning';
                            $statusIcon = '<i class="fa fa-clock-o"></i>';
                        }
                    }
                    // Trạng thái pending hoặc chưa xác nhận
                    elseif($order->confirm === 'pending') {
                        // Phân biệt đơn hàng online chưa thanh toán
                        if($order->method === 'online' && $order->payment === 'unpaid') {
                            $orderStatus = 'awaiting_payment';
                            $statusText = __('messages.my_order.status_awaiting_payment');
                            $statusClass = 'badge-purple';
                            $statusIcon = '<i class="fa fa-credit-card"></i>';
                        } else {
                            $orderStatus = 'new';
                            $statusText = __('messages.my_order.status_new');
                            $statusClass = 'badge-primary';
                            $statusIcon = '<i class="fa fa-exclamation-circle"></i>';
                        }
                    }
                    // Fallback: kiểm tra trường status nếu có
                    elseif(isset($order->status) && $order->status) {
                        switch($order->status) {
                            case 'processing':
                            case 'confirmed':
                                $orderStatus = 'processing';
                                $statusText = __('messages.my_order.status_processing');
                                $statusClass = 'badge-warning';
                                $statusIcon = '<i class="fa fa-clock-o"></i>';
                                break;
                            case 'completed':
                            case 'delivered':
                                $orderStatus = 'completed';
                                $statusText = __('messages.my_order.status_completed');
                                $statusClass = 'badge-success';
                                $statusIcon = '<i class="fa fa-check-circle"></i>';
                                break;
                            case 'cancelled':
                            case 'canceled':
                                $orderStatus = 'cancelled';
                                $statusText = __('messages.my_order.status_cancelled');
                                $statusClass = 'badge-danger';
                                $statusIcon = '<i class="fa fa-times-circle"></i>';
                                break;
                        }
                    }
                ?>
                <div style="margin-top: 15px; padding: 10px; background-color: #f8f9fa; border-radius: 5px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="font-weight: 600; color: #0D0C55;"><?php echo e(__('messages.my_order.order_status')); ?></div>
                        <span class="badge <?php echo e($statusClass); ?>" style="font-size: 14px; padding: 6px 12px;">
                            <?php echo $statusIcon; ?> <?php echo e($statusText); ?>

                        </span>
                    </div>
                    <div style="margin-top: 8px; font-size: 13px; color: #666;">
                        <strong><?php echo e(__('messages.my_order.payment_method_label')); ?></strong> <?php echo e(array_column(__('payment.method'), 'title', 'name')[$order->method] ?? __('messages.my_order.payment_method_unknown')); ?>

                    </div>
                </div>
                
                
                <?php if($order->method === 'online' && $order->payment !== 'paid'): ?>
                    <div class="payment-qr-section" style="margin-top: 15px; padding: 15px; background-color: #f8f9fa; border-radius: 5px; border: 1px solid #dee2e6;">
                        <h5 style="margin: 0 0 10px 0; color: #0D0C55; font-size: 16px; font-family: 'Montserrat', sans-serif; font-weight: 600;">
                            <i class="fa fa-qrcode" style="margin-right: 8px; color: #72ACD6;"></i>
                            <?php echo e(__('messages.booking.qr_payment_code')); ?>

                        </h5>
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="flex-shrink: 0;">
                                <?php
                                    $cartTotal = (float) ($order->cart['cartTotal'] ?? 0);
                                    $vatAmount = (float) ($order->vat_amount ?? 0);
                                    $shippingFee = (float) ($order->shipping ?? 0);
                                    $totalAmount = $vatAmount > 0
                                        ? (($cartTotal - $vatAmount) + $vatAmount + $shippingFee)
                                        : ($cartTotal + $shippingFee);

                                    // Đồng bộ nội dung CK với payment/mail
                                    $transferContent = ($order->fullname ?? '') . ' thanh toan don hang #' . ($order->code ?? $order->id);
                                    $qrCodeUrl = null;

                                    if (config('bank_transfer.qr_code.enabled', true)) {
                                        if (config('bank_transfer.qr_code.use_vietqr', false)) {
                                            $qrCodeUrl = \App\Helpers\PaymentQrCodeHelper::getDynamicVietQrUrlFromOrderInfo(
                                                [
                                                    'code' => $order->code ?? $order->id,
                                                    'created_at' => optional($order->created_at)->format('d/m/Y H:i'),
                                                    'method' => $order->method,
                                                ],
                                                $totalAmount,
                                                $transferContent,
                                                120
                                            );

                                            if (!$qrCodeUrl) {
                                                $vietQrString = config('bank_transfer.qr_code.vietqr_string');
                                                if (!empty($vietQrString)) {
                                                    $qrCodeUrl = \App\Helpers\PaymentQrCodeHelper::getQrCodeUrlFromVietQrString($vietQrString, 120, 'svg');
                                                }
                                            }
                                        }

                                        if (!$qrCodeUrl && config('bank_transfer.qr_code.use_api', false)) {
                                            $qrContent = config('bank_transfer.bank_name', '') . "\n"
                                                . config('bank_transfer.account_number', '') . "\n"
                                                . config('bank_transfer.account_holder', '') . "\n"
                                                . "Số tiền: " . number_format($totalAmount) . "đ\n"
                                                . "Nội dung: " . $transferContent;
                                            $qrApiUrl = config('bank_transfer.qr_code.api_url', 'https://api.qrserver.com/v1/create-qr-code/');
                                            $qrCodeUrl = $qrApiUrl . '?size=120x120&data=' . urlencode($qrContent);
                                        }

                                        if (!$qrCodeUrl) {
                                            $qrImagePath = config('bank_transfer.qr_code.image_path', '/images/qr-payment.png');
                                            if ($qrImagePath && file_exists(public_path($qrImagePath))) {
                                                $qrCodeUrl = asset($qrImagePath);
                                            }
                                        }
                                    }
                                ?>
                                <?php if($qrCodeUrl): ?>
                                    <img src="<?php echo e($qrCodeUrl); ?>" alt="QR Code thanh toán" style="width: 120px; height: 120px; border: 1px solid #ddd; border-radius: 5px;">
                                <?php else: ?>
                                    <div style="width: 120px; height: 120px; border: 1px solid #ddd; border-radius: 5px; display: flex; align-items: center; justify-content: center; background-color: #f8f9fa; color: #666;">
                                        <span style="font-size: 12px; text-align: center;"><?php echo e(__('messages.booking.qr_code_unavailable')); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div style="flex: 1;">
                                <p style="margin: 0 0 8px 0; font-size: 14px; color: #666;">
                                    <strong><?php echo e(__('messages.booking.payment_guide')); ?></strong>
                                </p>
                                <?php
                                    // Xác định tên người đặt hàng (người thanh toán)
                                    $payerNameForTransfer = '';
                                    $notes = is_array($order->notes) ? $order->notes : (is_string($order->notes) ? json_decode($order->notes, true) : []);
                                    $hasDifferentShipping = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
                                    $paymentInfo = $notes['payment_info'] ?? null;
                                    
                                    if ($hasDifferentShipping && $paymentInfo) {
                                        $payerNameForTransfer = $paymentInfo['fullname'] ?? '';
                                    } else {
                                        // Nếu không có địa chỉ khác, người đặt = người nhận
                                        $payerNameForTransfer = $order->fullname;
                                    }
                                ?>
                                <ul style="margin: 0; padding-left: 20px; font-size: 13px; color: #666;">
                                    <li><?php echo e(__('messages.booking.scan_qr_bank')); ?></li>
                                    <li><?php echo e(__('messages.booking.enter_amount')); ?> <strong><?php echo e(number_format($totalAmount)); ?>đ</strong></li>
                                    <li><?php echo e(__('messages.booking.transfer_content')); ?> <strong><?php echo e(e($transferContent)); ?></strong></li>
                                    <li><?php echo e(__('messages.booking.payment_auto_confirm')); ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="products-container">
            <?php $__currentLoopData = $order->products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    // Lấy index số của sản phẩm trong mảng để map với po_codes
                    $productIndex = $loop->index;
                ?>
                <div class="product-item">
                    <?php
                        $name = $val->pivot->name;
                        $qty = $val->pivot->qty;
                        $price = convert_price($val->pivot->price, true);
                        $image = image($val->image);
                    ?>

                    <img alt="Product image of <?php echo e($name); ?>" height="60"
                        src="<?php echo e($image); ?>" width="60" />
                    <div class="product-details">
                         <p class="product-quantity" style="font-weight: bold">
                            <?php echo e(e($name)); ?>

                        </p>
                        
                        <p class="product-quantity">
                            x<?php echo e($qty); ?>

                        </p>
                        <p class="text-danger product-quantity">
                            <?php echo e($price); ?>đ
                        </p>
                        
                        <?php if(isset($val->pivot->option) && is_string($val->pivot->option)): ?>
                            <?php
                                $option = json_decode($val->pivot->option, true);
                            ?>
                            <?php if(isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])): ?>
                                <div class="oligo-sequences mt-2">
                                    <a href="<?php echo e(route('my-order.oligo-detail', ['code' => $order->code, 'productKey' => $key])); ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                        <i class="fa fa-external-link" style="margin-right: 5px;"></i>
                                        <?php echo e(__('messages.order_detail.view_oligo_sequences', ['count' => count($option['oligo_sequences'])])); ?>

                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        
                        <?php
                            $productTrackingCode = null;
                            $productShippingCompany = null;
                            $productShippingUpdatedAt = null;
                            $productShippingNote = null;
                            
                            // Tìm thông tin vận chuyển cho sản phẩm này từ po_codes
                            // Sử dụng index để map với po_codes (giống như backend)
                            // CHỈ hiển thị mã vận đơn khi sản phẩm thực sự có mã riêng, KHÔNG fallback về mã chung
                            if ($order->po_codes && is_array($order->po_codes)) {
                                // Ưu tiên 1: Tìm theo index trực tiếp (mapping theo thứ tự sản phẩm)
                                if (isset($order->po_codes[$productIndex])) {
                                    $po = $order->po_codes[$productIndex];
                                    // Chỉ lấy thông tin nếu có tracking_code (không rỗng)
                                    if (!empty($po['tracking_code'])) {
                                        $productTrackingCode = $po['tracking_code'];
                                        $productShippingCompany = $po['shipping_company'] ?? null;
                                        $productShippingUpdatedAt = $po['shipping_updated_at'] ?? null;
                                        $productShippingNote = $po['shipping_note'] ?? null;
                                    }
                                } else {
                                    // Ưu tiên 2: Tìm theo product_id (backward compatibility)
                                    foreach ($order->po_codes as $po) {
                                        if (isset($po['product_id']) && $po['product_id'] == $val->id) {
                                            // Chỉ lấy thông tin nếu có tracking_code (không rỗng)
                                            if (!empty($po['tracking_code'])) {
                                                $productTrackingCode = $po['tracking_code'];
                                                $productShippingCompany = $po['shipping_company'] ?? null;
                                                $productShippingUpdatedAt = $po['shipping_updated_at'] ?? null;
                                                $productShippingNote = $po['shipping_note'] ?? null;
                                            }
                                            break;
                                        }
                                    }
                                }
                            }
                        ?>
                        
                        <?php if($productTrackingCode): ?>
                        <div class="product-shipping-info mt-2" style="background-color: #EEFFFF; padding: 10px; border-radius: 5px; border-left: 3px solid #72ACD6;">
                            <div style="font-weight: bold; color: #0D0C55; margin-bottom: 8px;">
                                <i class="fa fa-truck" style="color: #72ACD6;"></i> <?php echo e(__('messages.order_detail.shipping_information')); ?>

                            </div>
                            <div style="font-size: 13px; margin-bottom: 4px;">
                                <strong><?php echo e(__('messages.order_detail.tracking_code')); ?>:</strong> 
                                <span style="color: #0D0C55; font-weight: bold;"><?php echo e(e($productTrackingCode)); ?></span>
                            </div>
                            <?php if($productShippingCompany): ?>
                            <div style="font-size: 13px; margin-bottom: 4px;">
                                <strong><?php echo e(__('messages.order_detail.shipping_company')); ?>:</strong> <?php echo e(e($productShippingCompany)); ?>

                            </div>
                            <?php endif; ?>
                            <?php if($productShippingUpdatedAt): ?>
                            <div style="font-size: 12px; color: #6c757d;">
                                <strong><?php echo e(__('messages.order_detail.updated_at')); ?>:</strong> <?php echo e(\Carbon\Carbon::parse($productShippingUpdatedAt)->format('d/m/Y H:i')); ?>

                            </div>
                            <?php endif; ?>
                            <?php if($productShippingNote): ?>
                            <div style="font-size: 12px; color: #6c757d; margin-top: 4px;">
                                <strong><?php echo e(__('messages.order_detail.note')); ?>:</strong> <?php echo e(e($productShippingNote)); ?>

                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        
                        <?php
                            $productDocumentLinks = [];
                            
                            // Tìm tài liệu cho sản phẩm này từ po_codes
                            // Sử dụng index để map với po_codes (giống như backend)
                            if ($order->po_codes && is_array($order->po_codes)) {
                                // Ưu tiên 1: Tìm theo index trực tiếp (mapping theo thứ tự sản phẩm)
                                if (isset($order->po_codes[$productIndex])) {
                                    $po = $order->po_codes[$productIndex];
                                    // Kiểm tra document_links array
                                    if (isset($po['document_links']) && is_array($po['document_links'])) {
                                        foreach ($po['document_links'] as $doc) {
                                            $productDocumentLinks[] = [
                                                'url' => $doc['url'],
                                                'title' => 'PO ' . ($po['po_code'] ?? 'N/A'),
                                                'added_at' => $doc['added_at'] ?? 'N/A',
                                                'added_by' => $doc['added_by'] ?? 'Admin'
                                            ];
                                        }
                                    } elseif (isset($po['document_link']) && $po['document_link']) {
                                        // Backward compatibility với document_link đơn
                                        $productDocumentLinks[] = [
                                            'url' => $po['document_link'],
                                            'title' => 'PO ' . ($po['po_code'] ?? 'N/A'),
                                            'added_at' => $po['document_updated_at'] ?? 'N/A'
                                        ];
                                    }
                                } else {
                                    // Ưu tiên 2: Tìm theo product_id (backward compatibility)
                                    foreach ($order->po_codes as $po) {
                                        if (isset($po['product_id']) && $po['product_id'] == $val->id) {
                                            // Kiểm tra document_links array
                                            if (isset($po['document_links']) && is_array($po['document_links'])) {
                                                foreach ($po['document_links'] as $doc) {
                                                    $productDocumentLinks[] = [
                                                        'url' => $doc['url'],
                                                        'title' => 'PO ' . ($po['po_code'] ?? 'N/A'),
                                                        'added_at' => $doc['added_at'] ?? 'N/A',
                                                        'added_by' => $doc['added_by'] ?? 'Admin'
                                                    ];
                                                }
                                            } elseif (isset($po['document_link']) && $po['document_link']) {
                                                // Backward compatibility với document_link đơn
                                                $productDocumentLinks[] = [
                                                    'url' => $po['document_link'],
                                                    'title' => 'PO ' . ($po['po_code'] ?? 'N/A'),
                                                    'added_at' => $po['document_updated_at'] ?? 'N/A'
                                                ];
                                            }
                                            break;
                                        }
                                    }
                                }
                            }
                            
                            // Fallback: nếu không tìm thấy trong po_codes, dùng tài liệu chung
                            if (empty($productDocumentLinks) && $order->document_link) {
                                $productDocumentLinks[] = [
                                    'url' => $order->document_link,
                                    'title' => __('messages.order_detail.general_document'),
                                    'added_at' => $order->document_updated_at ?? $order->updated_at
                                ];
                            }
                        ?>
                        
                        <?php if(!empty($productDocumentLinks)): ?>
                        <div class="product-document-info mt-2" style="background-color: #EEFFFF; padding: 10px; border-radius: 5px; border-left: 3px solid #72ACD6;">
                            <div style="font-weight: bold; color: #0D0C55; margin-bottom: 8px;">
                                <i class="fa fa-file-text" style="color: #72ACD6;"></i> <?php echo e(__('messages.order_detail.attachments')); ?>

                            </div>
                            <?php $__currentLoopData = $productDocumentLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $doc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div style="margin-bottom: 10px; padding: 10px; background-color: white; border-radius: 5px; border: 1px solid #e9ecef;">
                                <div style="font-size: 13px; font-weight: 600; color: #495057; margin-bottom: 6px;">
                                    <i class="fa fa-file" style="color: #72ACD6; margin-right: 5px;"></i>
                                    <?php echo e(e($doc['title'])); ?>

                                </div>
                                <a href="<?php echo e(e($doc['url'])); ?>" target="_blank" class="btn-view-document" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background-color: #72ACD6; color: white; text-decoration: none; border-radius: 4px; font-size: 13px; font-weight: 500; transition: all 0.3s ease;">
                                    <i class="fa fa-external-link"></i>
                                    <span><?php echo e(__('messages.order_detail.view_file')); ?></span>
                                </a>
                                <?php if(isset($doc['added_at']) && $doc['added_at'] !== 'N/A'): ?>
                                <div style="font-size: 11px; color: #6c757d; margin-top: 6px;">
                                    <?php if(isset($doc['added_by'])): ?>
                                        <i class="fa fa-user" style="margin-right: 3px;"></i><?php echo e(e($doc['added_by'])); ?> - 
                                    <?php endif; ?>
                                    <i class="fa fa-clock-o" style="margin-right: 3px;"></i><?php echo e(\Carbon\Carbon::parse($doc['added_at'])->format('d/m/Y H:i')); ?>

                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        
        <?php $__currentLoopData = $order->products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if(isset($val->pivot->option) && is_string($val->pivot->option)): ?>
                <?php
                    $option = json_decode($val->pivot->option, true);
                ?>
                <?php if(isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])): ?>
                    <div class="modal fade" id="oligoModal<?php echo e($key); ?>" tabindex="-1" role="dialog" aria-labelledby="oligoModalLabel<?php echo e($key); ?>" aria-hidden="true">
                        <div class="modal-dialog modal-fullscreen" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="oligoModalLabel<?php echo e($key); ?>">
                                        <?php echo e(__('messages.order_detail.oligo_sequences_detail')); ?> - <?php echo e($val->pivot->name); ?>

                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                        <div class="modal-body">
                            <!-- JavaScript table -->
                            <div class="oligo-table-wrapper">
                                <table class="oligo-table" id="oligo-sequence-table-<?php echo e($key); ?>">
                                    <thead id="oligo-table-header-<?php echo e($key); ?>">
                                        <!-- Header sẽ được tạo bởi JavaScript -->
                                    </thead>
                                    <tbody id="oligo-table-body-<?php echo e($key); ?>">
                                        <!-- Body sẽ được tạo bởi JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Fallback table -->
                            <?php if(isset($option['oligo_sequences']) && is_array($option['oligo_sequences']) && count($option['oligo_sequences']) > 0): ?>
                                <div class="table-responsive" style="margin-top: 20px;">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>№</th>
                                                <th>Tên</th>
                                                <th>Chuỗi trình tự</th>
                                                <th>Độ dài</th>
                                                <th>OD</th>
                                                <th>Dạng oligo</th>
                                                <th>Tùy chỉnh</th>
                                                <th>Đơn giá</th>
                                                <th>Phụ phí</th>
                                                <th>Thành tiền</th>
                                                <th>Loại oligo</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $__currentLoopData = $option['oligo_sequences']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $sequence): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <tr>
                                                    <td><?php echo e($index + 1); ?></td>
                                                    <td><?php echo e($sequence['name'] ?? 'N/A'); ?></td>
                                                    <td style="font-family: monospace; font-size: 12px;"><?php echo e($sequence['sequence'] ?? 'N/A'); ?></td>
                                                    <td><?php echo e($sequence['length'] ?? 'N/A'); ?></td>
                                                    <td><?php echo e($sequence['od'] ?? 'N/A'); ?></td>
                                                    <td><?php echo e($sequence['oligo_form'] ?? 'N/A'); ?></td>
                                                    <td><?php echo e($sequence['customization'] ?? 'N/A'); ?></td>
                                                    <td><?php echo e(number_format($sequence['unit_price'] ?? 0)); ?>đ</td>
                                                    <td><?php echo e(number_format($sequence['surcharge'] ?? 0)); ?>đ</td>
                                                    <td><strong><?php echo e(number_format($sequence['total_price'] ?? 0)); ?>đ</strong></td>
                                                    <td><?php echo e($sequence['oligo_type'] ?? 'N/A'); ?></td>
                                                </tr>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    <strong>Không có dữ liệu oligo!</strong><br>
                                    Product: <?php echo e($val->pivot->name); ?><br>
                                    Has option: <?php echo e(isset($val->pivot->option) ? 'Yes' : 'No'); ?><br>
                                    Option type: <?php echo e(isset($val->pivot->option) ? gettype($val->pivot->option) : 'N/A'); ?>

                                </div>
                            <?php endif; ?>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo e(__('messages.chat.close')); ?></button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <?php
            $cartTotal = (int)($order->cart['cartTotal'] ?? 0); // Đã trừ discount (đã bao gồm VAT)
            $cartSubtotal = (int)($order->cart['cartSubtotal'] ?? ($cartTotal + ($order->promotion['discount'] ?? 0))); // Tổng trước giảm giá (đã bao gồm VAT)
            $discount = (int)($order->promotion['discount'] ?? 0);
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
        ?>
        <table class="summary-table">
            <tr>
                <td><?php echo e(__('messages.order_detail.product_total_value')); ?></td>
                <td class="total-amount-cell">
                    ₫<?php echo e(convert_price($cartSubtotal, true)); ?>

                </td>
            </tr>
            <?php if($discount > 0): ?>
            <tr>
                <td><?php echo e(__('messages.cart.discount')); ?></td>
                <td class="total-amount-cell">
                    -₫<?php echo e(convert_price($discount, true)); ?>

                </td>
            </tr>
            <?php endif; ?>
            <?php if($vatAmount > 0): ?>
            <tr>
                <td>VAT (<?php echo e($vatRate); ?>%)</td>
                <td class="total-amount-cell">
                    ₫<?php echo e(convert_price($vatAmount, true)); ?>

                </td>
            </tr>
            <?php endif; ?>
            <tr>
                <td><?php echo e(__('messages.cart.shipping_fee')); ?></td>
                <td class="total-amount-cell">
                    ₫<?php echo e(convert_price($shippingFee, true)); ?>

                </td>
            </tr>
            <tr>
                <td><?php echo e(__('messages.cart.subtotal')); ?></td>
                <td class="total-amount total-amount-cell">
                    ₫<?php echo e(convert_price($totalPayment, true)); ?>

                </td>
            </tr>
        </table>

        <div class="payment-method">
            <span>
                <?php echo e(__('messages.order_detail.please_pay')); ?> 
                <span class="payment-amount">
                    ₫<?php echo e(convert_price($totalPayment, true)); ?>

                </span>
                <?php echo e(__('messages.order_detail.on_delivery')); ?>

            </span>
        </div>

        <hr>



        
        <?php
            $createdAt = $order->created_at instanceof \Carbon\Carbon ? $order->created_at : \Carbon\Carbon::parse($order->created_at);
            $minutesDiff = now()->diffInMinutes($createdAt);
            $withinTwoHours = $minutesDiff <= 120;
            
            // Logic hủy đơn hàng: có thể hủy khi chưa thanh toán, chưa bị hủy, trong vòng 2 tiếng và chưa chuyển vào QL sản xuất
            // Đảm bảo load relationship productions nếu chưa có
            if (!$order->relationLoaded('productions')) {
                $order->load('productions');
            }
            $hasProductions = $order->productions->isNotEmpty();
            
            // Tất cả đơn hàng (bao gồm công nợ): chỉ hủy trong vòng 2 tiếng và chưa chuyển vào QL sản xuất
            $canCancel = $order->payment !== 'paid' && 
                       $order->confirm !== 'cancle' && 
                       $withinTwoHours &&
                       !$hasProductions;
        ?>
        
        <?php if($canCancel): ?>
            <div class="ibox" style="margin-bottom: 20px;">
                <div class="ibox-content">
                    <div class="alert alert-warning" style="margin-bottom: 15px;">
                        <strong><?php echo e(__('messages.cart.note')); ?></strong> <?php echo e(__('messages.my_order.cancel_order_note')); ?>

                        <br><?php echo e(__('messages.my_order.time_remaining')); ?> <?php echo e(max(0, 120 - $minutesDiff)); ?> <?php echo e(__('messages.my_order.minutes')); ?>

                    </div>
                    <form method="POST" action="<?php echo e(route('my-order.cancel', ['code' => $order->code])); ?>" onsubmit="return confirm(<?php echo json_encode(__('messages.my_order.cancel_order_confirm')); ?>)">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="btn btn-danger">
                            <i class="fa fa-times"></i> <?php echo e(__('messages.my_order.cancel_order')); ?>

                        </button>
                    </form>
                </div>
            </div>
        <?php elseif($order->confirm === 'cancle'): ?>
            <div class="ibox" style="margin-bottom: 20px;">
                <div class="ibox-content">
                    <div class="alert alert-danger">
                        <strong><?php echo e(__('messages.order_detail.order_cancelled')); ?></strong>
                    </div>
                </div>
            </div>
        <?php elseif($hasProductions): ?>
            <div class="ibox" style="margin-bottom: 20px;">
                <div class="ibox-content">
                    <div class="alert alert-info">
                        <strong><?php echo e(__('messages.order_detail.order_moved_to_production')); ?></strong> - <?php echo e(__('messages.order_detail.cannot_cancel')); ?>

                    </div>
                </div>
            </div>
        <?php elseif($order->payment === 'paid'): ?>
            <div class="ibox" style="margin-bottom: 20px;">
                <div class="ibox-content">
                    <div class="alert alert-info">
                        <strong><?php echo e(__('messages.order_detail.order_paid')); ?></strong> - <?php echo e(__('messages.order_detail.cannot_cancel')); ?>

                    </div>
                </div>
            </div>
        <?php elseif(!$withinTwoHours): ?>
            <div class="ibox" style="margin-bottom: 20px;">
                <div class="ibox-content">
                    <div class="alert alert-warning">
                        <strong><?php echo e(__('messages.order_detail.cancel_time_expired')); ?></strong> - <?php echo e(__('messages.order_detail.cancel_within_two_hours')); ?>

                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php
            $notes = is_array($order->notes) ? $order->notes : (is_string($order->notes) ? json_decode($order->notes, true) : []);
            $differentShippingAddress = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
            $shippingInfo = $notes['shipping_info'] ?? null;
            $paymentInfo = $notes['payment_info'] ?? null;
            
            // Xây dựng địa chỉ đầy đủ cho người đặt hàng/thanh toán
            $billingAddressBase = $paymentInfo['address'] ?? ($order->customer->address ?? $order->address ?? '');
            $billingWard = $paymentInfo['ward_name'] ?? ($notes['ward_name'] ?? $order->resolved_ward_name ?? '');
            $billingProvince = $paymentInfo['province_name'] ?? ($notes['province_name'] ?? $order->resolved_province_name ?? '');
            $billingFullAddress = implode(', ', array_filter([$billingAddressBase, $billingWard, $billingProvince]));
            
            // Xây dựng địa chỉ đầy đủ cho người nhận hàng
            $shippingAddressBase = $shippingInfo['address'] ?? $order->address ?? '';
            $shippingWard = $shippingInfo['ward_name'] ?? ($notes['ward_name'] ?? $order->resolved_ward_name ?? '');
            $shippingProvince = $shippingInfo['province_name'] ?? ($notes['province_name'] ?? $order->resolved_province_name ?? '');
            $shippingFullAddress = implode(', ', array_filter([$shippingAddressBase, $shippingWard, $shippingProvince]));
        ?>

        <?php if($differentShippingAddress && $shippingInfo && $paymentInfo): ?>
            
            
            
            <div class="ibox">
                <div class="ibox-title">
                    <div class="uk-flex uk-flex-middle uk-flex-space-between">
                        <h5><?php echo e(__('messages.cart.payment_information_title')); ?></h5>
                    </div>
                </div>
                <div class="ibox-content order-customer-information">
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.full_name')); ?>:</strong>
                        <span class="fullname"><?php echo e(e($paymentInfo['fullname'] ?? '')); ?></span>
                    </div>
                    <?php
                        $paymentCompany = $paymentInfo['company'] ?? null;
                    ?>
                    <?php if(!empty($paymentCompany)): ?>
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.company_organization')); ?>:</strong>
                        <span><?php echo e(e($paymentCompany)); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.email')); ?>:</strong>
                        <span class="email"><?php echo e(e($paymentInfo['email'] ?? '')); ?></span>
                    </div>
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.phone')); ?>:</strong>
                        <span class="phone"><?php echo e(e($paymentInfo['phone'] ?? '')); ?></span>
                    </div>
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.address')); ?>:</strong>
                        <span class="address"><?php echo e(e($billingFullAddress)); ?></span>
                    </div>
                </div>
            </div>

            
            <div class="ibox">
                <div class="ibox-title">
                    <div class="uk-flex uk-flex-middle uk-flex-space-between">
                        <h5><?php echo e(__('messages.cart.shipping_information_title')); ?></h5>
                    </div>
                </div>
                <div class="ibox-content order-customer-information">
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.full_name')); ?>:</strong>
                        <span class="fullname"><?php echo e(e($shippingInfo['fullname'] ?? '')); ?></span>
                    </div>
                    <?php
                        $shippingCompany = $shippingInfo['company'] ?? null;
                    ?>
                    <?php if(!empty($shippingCompany)): ?>
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.company_organization')); ?>:</strong>
                        <span><?php echo e(e($shippingCompany)); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.email')); ?>:</strong>
                        <span class="email"><?php echo e(e($shippingInfo['email'] ?? '')); ?></span>
                    </div>
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.phone')); ?>:</strong>
                        <span class="phone"><?php echo e(e($shippingInfo['phone'] ?? '')); ?></span>
                    </div>
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.address')); ?>:</strong>
                        <span class="address"><?php echo e(e($shippingFullAddress)); ?></span>
                    </div>
                    <?php if(!empty($order->description)): ?>
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.additional_note')); ?>:</strong>
                        <span class="phone"><?php echo e(e($order->description)); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            
            <div class="ibox">
                <div class="ibox-title">
                    <div class="uk-flex uk-flex-middle uk-flex-space-between">
                        <h5><?php echo e(__('messages.cart.shipping_information_title')); ?></h5>
                    </div>
                </div>
                <div class="ibox-content order-customer-information">
                    <?php if($order->customer): ?>
                        <div class="customer-line">
                            <strong><?php echo e(__('messages.cart.full_name')); ?>:</strong>
                            <span class="fullname"><?php echo e(e($order->customer->name)); ?></span>
                        </div>
                        <?php if(!empty($order->customer->vat_company)): ?>
                        <div class="customer-line">
                            <strong><?php echo e(__('messages.cart.company_organization')); ?>:</strong>
                            <span><?php echo e(e($order->customer->vat_company)); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="customer-line">
                            <strong><?php echo e(__('messages.cart.email')); ?>:</strong>
                            <span class="email"><?php echo e(e($order->customer->email)); ?></span>
                        </div>
                        <div class="customer-line">
                            <strong><?php echo e(__('messages.cart.phone')); ?>:</strong>
                            <span class="phone"><?php echo e(e($order->customer->phone)); ?></span>
                        </div>
                        <div class="customer-line">
                            <strong><?php echo e(__('messages.cart.address')); ?>:</strong>
                            <span class="address"><?php echo e(e($shippingFullAddress)); ?></span>
                        </div>
                    <?php else: ?>
                        <div class="customer-line">
                            <strong><?php echo e(__('messages.cart.full_name')); ?>:</strong>
                            <span class="fullname"><?php echo e(e($order->fullname)); ?></span>
                        </div>
                        <?php if(!empty($order->company)): ?>
                        <div class="customer-line">
                            <strong><?php echo e(__('messages.cart.company_organization')); ?>:</strong>
                            <span><?php echo e(e($order->company)); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="customer-line">
                            <strong><?php echo e(__('messages.cart.email')); ?>:</strong>
                            <span class="email"><?php echo e(e($order->email)); ?></span>
                        </div>
                        <div class="customer-line">
                            <strong><?php echo e(__('messages.cart.phone')); ?>:</strong>
                            <span class="phone"><?php echo e(e($order->phone)); ?></span>
                        </div>
                        <div class="customer-line">
                            <strong><?php echo e(__('messages.cart.address')); ?>:</strong>
                            <span class="address"><?php echo e(e($shippingFullAddress)); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if(!empty($order->description)): ?>
                    <div class="customer-line">
                        <strong><?php echo e(__('messages.cart.additional_note')); ?>:</strong>
                        <span class="phone"><?php echo e(e($order->description)); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        
        <?php if($order->vat_invoice || $order->tax_company_name || $order->tax_code || $order->tax_address): ?>
        <div class="ibox">
            <div class="ibox-title">
                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                    <h5>
                        <i class="fa fa-file-invoice" style="color: #72ACD6; margin-right: 8px;"></i>
                        <?php echo e(__('messages.cart.vat_invoice_information')); ?>

                    </h5>
                </div>
            </div>
            <div class="ibox-content order-customer-information">
                <?php if($order->tax_company_name): ?>
                <div class="customer-line">
                    <strong><?php echo e(__('messages.cart.tax_registration_name')); ?>:</strong>
                    <span><?php echo e(e($order->tax_company_name)); ?></span>
                </div>
                <?php endif; ?>
                <?php if($order->tax_code): ?>
                <div class="customer-line">
                    <strong><?php echo e(__('messages.cart.tax_id')); ?>:</strong>
                    <span><?php echo e(e($order->tax_code)); ?></span>
                </div>
                <?php endif; ?>
                <?php if($order->tax_address): ?>
                <div class="customer-line">
                    <strong><?php echo e(__('messages.cart.tax_registration_address')); ?>:</strong>
                    <span><?php echo e(e($order->tax_address)); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        
        <div class="ibox" style="margin-top: 20px;">
            <div class="ibox-title" style="background: #EEFFFF; border-bottom: 2px solid #72ACD6;">
                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                    <h5 style="margin: 0; color: #0D0C55; font-family: 'Montserrat', sans-serif; font-weight: 700;">
                        <i class="fa fa-comments" style="color: #72ACD6; margin-right: 8px;"></i>
                        <?php echo e(__('messages.order_detail.chat_about_order')); ?>

                    </h5>
                </div>
            </div>
            <div class="ibox-content" style="padding: 20px; text-align: center;">
                <button type="button" id="chat-order-btn" class="btn btn-primary" onclick="if(typeof window.openChatForOrder === 'function') { window.openChatForOrder(<?php echo e($order->id); ?>, '<?php echo e(addslashes($order->code ?? $order->id)); ?>'); } else { console.error('openChatForOrder not found'); } return false;" style="background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%); border: none; padding: 12px 30px; font-size: 16px; font-weight: 600; border-radius: 25px; box-shadow: 0 4px 15px rgba(13, 12, 85, 0.3); transition: all 0.3s ease; cursor: pointer; position: relative; z-index: 1000; pointer-events: auto;">
                    <i class="fa fa-comments" style="margin-right: 8px;"></i>
                    <?php echo e(__('messages.order_detail.chat_about_order_with_code', ['code' => $order->code ?? $order->id])); ?>

                </button>
            </div>
        </div>
        
        <script>
        // Định nghĩa hàm sớm để có thể gọi từ onclick
        (function() {
            if (typeof window.openChatForOrder === 'undefined') {
                window.openChatForOrder = function(orderId, orderCode) {
                    console.log('openChatForOrder called with:', orderId, orderCode);
                    // Set order_id và mở chat
                    if (typeof adminChatOrderId !== 'undefined') {
                        adminChatOrderId = orderId;
                    }
                    
                    // Mở chat widget
                    if (typeof toggleAdminChat === 'function') {
                        const container = document.getElementById('admin-chat-container');
                        if (container && !container.classList.contains('show')) {
                            toggleAdminChat();
                        }
                    } else {
                        console.warn('toggleAdminChat function not found');
                    }
                    
                    // Load messages của order này
                    setTimeout(function() {
                        if (typeof selectOrder === 'function') {
                            selectOrder(orderId, orderCode);
                        } else {
                            console.warn('selectOrder function not found');
                        }
                    }, 300);
                };
            }
        })();
        </script>

        <style>
            /* Thông tin giao hàng */
            .ibox {
                background-color: #fff;
                border: 1px solid #ddd;
                border-radius: 5px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                margin-bottom: 20px;
            }

            /* Tiêu đề của khối */
            .ibox-title {
                background: #EEFFFF;
                padding: 15px;
                border-top-left-radius: 5px;
                border-top-right-radius: 5px;
                border-bottom: 2px solid #72ACD6;
            }

            .uk-flex {
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .uk-flex-middle {
                align-items: center;
            }

            .uk-flex-space-between {
                justify-content: space-between;
            }

            /* Tiêu đề h5 */
            .ibox-title h5 {
                margin: 0;
                font-size: 18px;
                font-weight: 600;
                color: #333;
            }

            /* Chỉnh sửa liên kết */
            .edit-order {
                cursor: pointer;
                color: #72ACD6;
                font-weight: 500;
            }

            .edit-order:hover {
                color: #0D0C55;
                text-decoration: underline;
            }

            /* Nội dung thông tin khách hàng */
            .ibox-content {
                padding: 20px;
            }

            .customer-line {
                display: flex;
                justify-content: space-between;
                margin-bottom: 10px;
                font-size: 14px;
                color: #333;
            }

            /* Phần mạnh mẽ (strong) để làm nổi bật tên trường */
            .customer-line strong {
                font-weight: 600;
                color: #555;
            }

            /* Phần giá trị của thông tin khách hàng */
            .customer-line span {
                color: #666;
                font-weight: 400;
            }
        </style>


        
    </div>
</div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('css'); ?>
<!-- Bootstrap CSS for modal -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
    /* Fonts */
    * {
        font-family: 'SVN-Shape', sans-serif;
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
    
    body { background-color: #f5f5f5; }
    .profile-section { background-color: #fff; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
    .profile-section img { border-radius: 50%; }
    .nav-link { color: #333; font-size: 16px; }
    .nav-link.active { color: #ee4d2d; }
    .order-section { background-color: #fff; padding: 20px; border-radius: 5px; }
    .order-item { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .order-item img { width: 100px; height: 100px; object-fit: cover; }
    .order-footer { display: flex; justify-content: space-between; align-items: center; }
    .order-footer .total-price { font-size: 18px; font-weight: bold; color: #ee4d2d; }
    .products-container { display: flex; flex-direction: column; gap: 20px; }
    .product-item { display: flex; align-items: flex-start; margin-bottom: 20px; padding: 15px; border: 1px solid #e0e0e0; border-radius: 8px; background-color: #fafafa; }
    .product-item img { width: 60px; height: 60px; margin-right: 15px; border-radius: 4px; }
    .product-item .badge { background-color: #ff424f; color: #fff; font-size: 12px; margin-right: 5px; }
    .product-item .product-details { flex-grow: 1; }
    .product-item .product-details p { margin: 0 0 5px 0; }
    .product-item .product-details .product-name { font-size: 14px; font-weight: bold; }
    .product-item .product-details .product-type, .product-item .product-details .product-quantity { font-size: 12px; color: #666; }
    .summary-table { width: 100%; margin-top: 20px; }
    .summary-table td { padding: 10px 0; }
    .summary-table .total-amount { font-size: 18px; color: #0D0C55; font-weight: bold; }
    .summary-table .total-amount-cell { text-align: right; }
    .summary-table .info-icon { font-size: 12px; color: #999; }
    .payment-method { margin-top: 20px; padding: 10px; background: linear-gradient(135deg, rgba(13, 12, 85, 0.1) 0%, rgba(114, 172, 214, 0.1) 100%); border: 2px dashed #72ACD6; color: #0D0C55; font-size: 14px; border-radius: 8px; }
    .payment-method .payment-amount { font-size: 18px; color: #0D0C55; font-weight: bold; }
    .ibox { background-color: #fff; border: 1px solid #ddd; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
    .ibox-title { background-color: #f5f5f5; padding: 15px; border-top-left-radius: 5px; border-top-right-radius: 5px; }
    .uk-flex { display: flex; justify-content: space-between; align-items: center; }
    .ibox-title h5 { margin: 0; font-size: 18px; font-weight: 600; color: #333; }
    .edit-order { cursor: pointer; color: #007bff; font-weight: 500; }
    .edit-order:hover { text-decoration: underline; }
    .ibox-content { padding: 20px; }
    .customer-line { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; color: #333; }
    .customer-line strong { font-weight: 600; color: #555; }
    .customer-line span { color: #666; font-weight: 400; }
    
    /* Oligo sequences styling */
    .oligo-sequences {
        margin-top: 10px;
    }
    
    .btn-outline-primary {
        border-color: #72ACD6;
        color: #0D0C55;
        font-size: 12px;
        padding: 5px 10px;
    }
    
    .btn-outline-primary:hover {
        background-color: #72ACD6;
        color: white;
    }
    
    /* Oligo table styling for modal */
        .oligo-table-wrapper {
            margin: 20px 0;
            overflow-x: auto;
            max-width: 100%;
            width: 100%;
            box-sizing: border-box;
        }
        
        .oligo-table {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            background: #fff;
            font-size: 14px;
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
        width: 300px;
        min-width: 300px;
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
        font-size: 13px;
        background: #f8f9fa;
        color: #333;
        word-break: break-all;
        width: 300px;
        min-width: 300px;
        padding: 8px 6px;
        line-height: 1.4;
        vertical-align: middle;
    }
    
    /* Cancel order styling */
    .alert {
        padding: 15px;
        margin-bottom: 20px;
        border: 1px solid transparent;
        border-radius: 4px;
    }
    
    .alert-warning {
        color: #856404;
        background-color: #fff3cd;
        border-color: #ffeaa7;
    }
    
    .alert-danger {
        color: #721c24;
        background-color: #f8d7da;
        border-color: #f5c6cb;
    }
    
    /* Fullscreen modal styling */
    .modal-fullscreen .modal-content {
        height: 100vh;
        border: 0;
        border-radius: 0;
    }
    
    .modal-fullscreen .modal-header {
        border-bottom: 1px solid #dee2e6;
        padding: 1rem 1.5rem;
    }
    
    .modal-fullscreen .modal-body {
        padding: 1.5rem;
        overflow-y: auto;
        flex: 1;
    }
    
    .modal-fullscreen .modal-footer {
        border-top: 1px solid #dee2e6;
        padding: 1rem 1.5rem;
    }
    
    /* Responsive for modal */
    @media (min-width: 1200px) {
        .oligo-table-wrapper {
            overflow-x: visible;
        }
    }
    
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
    
    .alert-info {
        color: #0c5460;
        background-color: #d1ecf1;
        border-color: #bee5eb;
    }
    
    .btn-danger {
        color: #fff;
        background-color: #F4763E;
        border-color: #F4763E;
        padding: 8px 16px;
        border-radius: 20px;
        border: none;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-danger:hover {
        background-color: #d85f28;
        border-color: #d85f28;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(244, 118, 62, 0.3);
    }
    
    /* Bootstrap 5 modal close button styling */
    .btn-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1;
        color: #000;
        text-shadow: 0 1px 0 #fff;
        opacity: 0.5;
        padding: 0.25rem 0.25rem;
        margin: -0.25rem -0.25rem -0.25rem auto;
    }
    
    .btn-close:hover {
        color: #000;
        text-decoration: none;
        opacity: 0.75;
    }
    
    .btn-close:focus {
        outline: 0;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        opacity: 1;
    }
    
    /* Order status badges */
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
    
    .badge-info {
        background-color: #2ecc71;
        color: white;
    }
    
    .badge-success {
        background-color: #27ae60;
        color: white;
    }
    
    .badge-warning {
        background-color: #f39c12;
        color: white;
    }
    
    .badge-purple {
        background-color: #9b59b6;
        color: white;
    }
    
    .badge i {
        margin-right: 5px;
    }
    
    /* Document view button styling */
    .btn-view-document {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        background-color: #72ACD6;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }
    
    .btn-view-document:hover {
        background-color: #0D0C55;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(13, 12, 85, 0.3);
    }
    
    .btn-view-document:active {
        transform: translateY(0);
    }
    
    .btn-view-document i {
        font-size: 12px;
    }
</style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('script'); ?>
<!-- Bootstrap JS for modal -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo e(asset('js/oligo-table-manager.js')); ?>"></script>
<script>
    // Hàm đơn giản: mở chat widget với order_id - Định nghĩa sớm để có thể gọi từ onclick
    function openChatForOrder(orderId, orderCode) {
        console.log('openChatForOrder called with:', orderId, orderCode);
        // Set order_id và mở chat
        if (typeof adminChatOrderId !== 'undefined') {
            adminChatOrderId = orderId;
        }
        
        // Mở chat widget
        if (typeof toggleAdminChat === 'function') {
            const container = document.getElementById('admin-chat-container');
            if (container && !container.classList.contains('show')) {
                toggleAdminChat();
            }
        } else {
            console.warn('toggleAdminChat function not found');
        }
        
        // Load messages của order này
        setTimeout(function() {
            if (typeof selectOrder === 'function') {
                selectOrder(orderId, orderCode);
            } else {
                console.warn('selectOrder function not found');
            }
        }, 300);
    }
    
    // Gắn hàm vào window để có thể gọi từ onclick
    window.openChatForOrder = openChatForOrder;
    
    document.addEventListener('DOMContentLoaded', function() {
        console.log('🔍 Order detail page loaded');
        
        // Khởi tạo OligoTableManager
        if (typeof OligoTableManager !== 'undefined') {
            window.oligoTableManager = new OligoTableManager();
            console.log('✅ OligoTableManager initialized for order detail');
        } else {
            console.error('❌ OligoTableManager class not found');
            return;
        }
        
        // Debug: Kiểm tra có bao nhiêu modal
        const modals = document.querySelectorAll('[id^="oligoModal"]');
        console.log('🔍 Found modals:', modals.length);
        
        // Xử lý từng modal oligo
        <?php if(isset($order->products)): ?>
            <?php $__currentLoopData = $order->products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(isset($val->pivot->option) && is_string($val->pivot->option)): ?>
                    <?php
                        $option = json_decode($val->pivot->option, true);
                    ?>
                    <?php if(isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])): ?>
                        console.log('🔍 Processing modal <?php echo e($key); ?>');
                        
                        // Dữ liệu oligo từ PHP
                        const oligoData<?php echo e($key); ?> = <?php echo json_encode($option['oligo_sequences'], 15, 512) ?>;
                        const productType<?php echo e($key); ?> = '<?php echo e(e($option['product_type'] ?? 'premium')); ?>';
                        
                        console.log('🔍 Modal <?php echo e($key); ?> data:', {
                            oligoData: oligoData<?php echo e($key); ?>,
                            productType: productType<?php echo e($key); ?>,
                            dataLength: oligoData<?php echo e($key); ?> ? oligoData<?php echo e($key); ?>.length : 0
                        });

                        if (oligoData<?php echo e($key); ?> && oligoData<?php echo e($key); ?>.length > 0) {
                            // Xác định product type - replace tất cả dấu '-' thành '_'
                            let tableProductType<?php echo e($key); ?> = productType<?php echo e($key); ?>.toLowerCase().replace(/-/g, '_');
                            
                            // Map product type về đúng format của OligoTableManager
                            const productTypeMapping = {
                                'premium': 'premium',
                                'hiod': 'hiod',
                                'long': 'long',
                                'genomic': 'genomic',
                                'gspga': 'gspga',
                                'osp': 'osp',
                                'endo-exo': 'endo_exo',
                                'endo_exo': 'endo_exo',
                                'single-fluorescence': 'single_fluor',
                                'single_fluor': 'single_fluor',
                                'taqman': 'probe',
                                'taqman-probe': 'probe',
                                'probe': 'probe'
                            };
                            
                            if (productTypeMapping[tableProductType<?php echo e($key); ?>]) {
                                tableProductType<?php echo e($key); ?> = productTypeMapping[tableProductType<?php echo e($key); ?>];
                            } else {
                                tableProductType<?php echo e($key); ?> = 'standard';
                            }
                            
                            // Tạo header và body cho modal <?php echo e($key); ?>

                            try {
                                window.oligoTableManager.createTableHeader(tableProductType<?php echo e($key); ?>, 'oligo-table-header-<?php echo e($key); ?>', false);
                                window.oligoTableManager.updateOligoTable(oligoData<?php echo e($key); ?>, 'oligo-table-body-<?php echo e($key); ?>', tableProductType<?php echo e($key); ?>, false);
                                
                                console.log('✅ Modal <?php echo e($key); ?> table created successfully');
                            } catch (error) {
                                console.error('❌ Error creating table for modal <?php echo e($key); ?>:', error);
                            }
                        } else {
                            console.warn('⚠️ No oligo data for modal <?php echo e($key); ?>');
                        }
                    <?php endif; ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
    });
    
    // Thêm event listener cho nút chat (fallback nếu onclick không hoạt động)
    document.addEventListener('DOMContentLoaded', function() {
        const chatBtn = document.getElementById('chat-order-btn');
        if (chatBtn) {
            chatBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const orderId = <?php echo e($order->id); ?>;
                const orderCode = '<?php echo e($order->code ?? $order->id); ?>';
                console.log('Button clicked, opening chat for order:', orderId, orderCode);
                openChatForOrder(orderId, orderCode);
                return false;
            });
        }
    });
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('frontend.homepage.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/order/detail.blade.php ENDPATH**/ ?>
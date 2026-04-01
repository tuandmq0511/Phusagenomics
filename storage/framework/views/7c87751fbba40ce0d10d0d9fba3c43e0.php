<style>
    .production-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .production-table th,
    .production-table td {
        padding: 12px 8px;
        text-align: left;
        border-bottom: 1px solid #e5e7eb;
        vertical-align: middle;
    }
    
    .production-table th {
        background-color: #f9fafb;
        font-weight: 600;
        color: #374151;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    
    .production-table th .sort-icon {
        color: #9ca3af;
        margin-left: 4px;
        font-size: 12px;
    }
    
    .status-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
        text-transform: uppercase;
    }
    
    .status-pending {
        background-color: #fef3c7;
        color: #92400e;
    }
    
    .status-processing {
        background-color: #dbeafe;
        color: #1e40af;
    }
    
    .status-completed {
        background-color: #d1fae5;
        color: #065f46;
    }
    
    .status-shipping {
        background-color: #e9d5ff;
        color: #6b21a8;
    }
    
    .status-cancelled {
        background-color: #fee2e2;
        color: #991b1b;
    }
    
    .status-waiting-delivery {
        background-color: #e0e7ff;
        color: #3730a3;
    }
    
    .status-delivered {
        background-color: #c7d2fe;
        color: #4338ca;
    }
    
    .empty-message {
        text-align: center;
        padding: 40px;
        color: #6b7280;
        font-style: italic;
    }
    
    .table-container {
        overflow-x: auto;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }
    
    .table-scroll-controls {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 16px;
        padding: 8px 16px;
        background-color: #f9fafb;
        border-top: 1px solid #e5e7eb;
    }
    
    .scroll-buttons {
        display: flex;
        gap: 8px;
    }
    
    .scroll-btn {
        width: 32px;
        height: 32px;
        border: 1px solid #d1d5db;
        background: white;
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #6b7280;
        font-size: 14px;
    }
    
    .scroll-btn:hover {
        background-color: #f3f4f6;
        color: #374151;
    }
    
    .per-page-control {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        color: #6b7280;
    }
    
    .per-page-input {
        width: 60px;
        height: 32px;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        text-align: center;
        font-size: 14px;
    }
    
    .search-input {
        width: 250px;
        height: 32px;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        padding: 0 12px;
        font-size: 14px;
    }
    
    .search-input::placeholder {
        color: #9ca3af;
    }
    
    /* Modal styles */
    .modal-lg {
        max-width: 900px;
    }
    
    .modal-header {
        background-color: white;
        border-bottom: none;
        padding: 20px 24px 0 24px;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
    }
    
    .modal-title-section {
        flex: 1;
    }
    
    .modal-header .modal-title {
        font-size: 20px;
        font-weight: 600;
        color: #212529;
        margin-bottom: 4px;
    }
    
    .modal-subtitle {
        font-size: 14px;
        color: #6c757d;
        margin-bottom: 0;
    }
    
    .modal-header-actions {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .modal-header .btn-success,
    .modal-header .btn-info {
        margin: 0;
        padding: 8px 16px;
        font-size: 14px;
    }
    
    .modal-header .btn-info {
        margin-right: 8px;
    }
    
    .modal-body {
        padding: 24px;
        background-color: white;
    }
    
    .modal-footer {
        background-color: white;
        border-top: none;
        padding: 0 24px 24px 24px;
        text-align: right;
    }
    
    /* Order details styling */
    .order-details-section {
        margin-bottom: 24px;
    }
    
    .section-title {
        font-size: 16px;
        font-weight: 600;
        color: #212529;
        margin-bottom: 12px;
        padding-bottom: 8px;
        border-bottom: 1px solid #e9ecef;
    }
    
    .detail-row {
        display: flex;
        margin-bottom: 8px;
        align-items: flex-start;
    }
    
    .detail-label {
        font-weight: 500;
        color: #6c757d;
        min-width: 140px;
        margin-right: 12px;
    }
    
    .detail-value {
        color: #212529;
        flex: 1;
    }
    
    .product-badges {
        margin-left: 8px;
    }
    
    .product-badges .badge {
        margin-right: 4px;
        padding: 2px 6px;
        font-size: 10px;
    }
    
    .po-code-btn {
        font-size: 12px;
        padding: 4px 8px;
        border-radius: 4px;
        font-weight: 500;
        border: 1px solid #007bff;
        background-color: transparent;
        color: #007bff;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .po-code-btn:hover {
        background-color: #007bff;
        color: white;
        border-color: #007bff;
    }
    
    .po-code-btn:focus {
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        outline: none;
    }
    
    .sort-link {
        color: inherit;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .sort-link:hover {
        color: #007bff;
        text-decoration: none;
    }
    
    .sort-icon.active {
        color: #007bff;
        font-weight: bold;
    }
    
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
    
    .production-table th {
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
</style>

<div class="table-container">
    <table class="production-table">
        <thead>
            <tr>
                <th>
                    <span style="display: inline-flex; align-items: center; gap: 5px;">
                        <a href="<?php echo e(request()->fullUrlWithQuery(['sortBy' => 'order_id', 'sortOrder' => request('sortBy') == 'order_id' && request('sortOrder') == 'desc' ? 'asc' : 'desc'])); ?>" class="sort-link">
                            <?php echo e(__('production.backend.table.th_order')); ?>

                            <?php if(request('sortBy') == 'order_id'): ?>
                                <?php if(request('sortOrder') == 'desc'): ?>
                                    <span class="sort-icon active">↓</span>
                                <?php else: ?>
                                    <span class="sort-icon active">↑</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="sort-icon">↕</span>
                            <?php endif; ?>
                        </a>
                        <i class="fa fa-search column-search-icon" data-column="order_id" title="<?php echo e(__('production.backend.table.search_order')); ?>"></i>
                    </span>
                </th>
                <th>
                    <span style="display: inline-flex; align-items: center; gap: 5px;">
                        <a href="<?php echo e(request()->fullUrlWithQuery(['sortBy' => 'customer_id', 'sortOrder' => request('sortBy') == 'customer_id' && request('sortOrder') == 'desc' ? 'asc' : 'desc'])); ?>" class="sort-link">
                            <?php echo e(__('production.backend.table.th_customer')); ?>

                            <?php if(request('sortBy') == 'customer_id'): ?>
                                <?php if(request('sortOrder') == 'desc'): ?>
                                    <span class="sort-icon active">↓</span>
                                <?php else: ?>
                                    <span class="sort-icon active">↑</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="sort-icon">↕</span>
                            <?php endif; ?>
                        </a>
                        <i class="fa fa-search column-search-icon" data-column="customer_name" title="<?php echo e(__('production.backend.table.search_customer')); ?>"></i>
                    </span>
                </th>
                <th>
                    <span style="display: inline-flex; align-items: center; gap: 5px;">
                        <a href="<?php echo e(request()->fullUrlWithQuery(['sortBy' => 'po_code', 'sortOrder' => request('sortBy') == 'po_code' && request('sortOrder') == 'desc' ? 'asc' : 'desc'])); ?>" class="sort-link">
                            <?php echo e(__('production.backend.table.th_po_code')); ?>

                            <?php if(request('sortBy') == 'po_code'): ?>
                                <?php if(request('sortOrder') == 'desc'): ?>
                                    <span class="sort-icon active">↓</span>
                                <?php else: ?>
                                    <span class="sort-icon active">↑</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="sort-icon">↕</span>
                            <?php endif; ?>
                        </a>
                        <i class="fa fa-search column-search-icon" data-column="po_code" title="<?php echo e(__('production.backend.table.search_po')); ?>"></i>
                    </span>
                </th>
                <th>
                    <span style="display: inline-flex; align-items: center; gap: 5px;">
                        <a href="<?php echo e(request()->fullUrlWithQuery(['sortBy' => 'product_id', 'sortOrder' => request('sortBy') == 'product_id' && request('sortOrder') == 'desc' ? 'asc' : 'desc'])); ?>" class="sort-link">
                            <?php echo e(__('production.backend.table.th_product')); ?>

                            <?php if(request('sortBy') == 'product_id'): ?>
                                <?php if(request('sortOrder') == 'desc'): ?>
                                    <span class="sort-icon active">↓</span>
                                <?php else: ?>
                                    <span class="sort-icon active">↑</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="sort-icon">↕</span>
                            <?php endif; ?>
                        </a>
                        <i class="fa fa-search column-search-icon" data-column="product_name" title="<?php echo e(__('production.backend.table.search_product')); ?>"></i>
                    </span>
                </th>
                <th>
                    <a href="<?php echo e(request()->fullUrlWithQuery(['sortBy' => 'quantity', 'sortOrder' => request('sortBy') == 'quantity' && request('sortOrder') == 'desc' ? 'asc' : 'desc'])); ?>" class="sort-link">
                        <?php echo e(__('production.backend.table.th_qty')); ?>

                        <?php if(request('sortBy') == 'quantity'): ?>
                            <?php if(request('sortOrder') == 'desc'): ?>
                                <span class="sort-icon active">↓</span>
                            <?php else: ?>
                                <span class="sort-icon active">↑</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="sort-icon">↕</span>
                        <?php endif; ?>
                    </a>
                </th>
                <th>
                    <a href="<?php echo e(request()->fullUrlWithQuery(['sortBy' => 'group', 'sortOrder' => request('sortBy') == 'group' && request('sortOrder') == 'desc' ? 'asc' : 'desc'])); ?>" class="sort-link">
                        <?php echo e(__('production.backend.table.th_group')); ?>

                        <?php if(request('sortBy') == 'group'): ?>
                            <?php if(request('sortOrder') == 'desc'): ?>
                                <span class="sort-icon active">↓</span>
                            <?php else: ?>
                                <span class="sort-icon active">↑</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="sort-icon">↕</span>
                        <?php endif; ?>
                    </a>
                </th>
                <th>
                    <span style="display: inline-flex; align-items: center; gap: 5px;">
                        <a href="<?php echo e(request()->fullUrlWithQuery(['sortBy' => 'status', 'sortOrder' => request('sortBy') == 'status' && request('sortOrder') == 'desc' ? 'asc' : 'desc'])); ?>" class="sort-link">
                            <?php echo e(__('production.backend.table.th_status')); ?>

                            <?php if(request('sortBy') == 'status'): ?>
                                <?php if(request('sortOrder') == 'desc'): ?>
                                    <span class="sort-icon active">↓</span>
                                <?php else: ?>
                                    <span class="sort-icon active">↑</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="sort-icon">↕</span>
                            <?php endif; ?>
                        </a>
                        <i class="fa fa-search column-search-icon" data-column="status" title="<?php echo e(__('production.backend.table.search_status')); ?>"></i>
                    </span>
                </th>
                <th>
                    <?php echo e(__('production.backend.table.th_deadline')); ?>

                </th>
                <th>
                    <span style="display: inline-flex; align-items: center; gap: 5px;">
                        <a href="<?php echo e(request()->fullUrlWithQuery(['sortBy' => 'branch', 'sortOrder' => request('sortBy') == 'branch' && request('sortOrder') == 'desc' ? 'asc' : 'desc'])); ?>" class="sort-link">
                            <?php echo e(__('production.backend.table.th_branch')); ?>

                            <?php if(request('sortBy') == 'branch'): ?>
                                <?php if(request('sortOrder') == 'desc'): ?>
                                    <span class="sort-icon active">↓</span>
                                <?php else: ?>
                                    <span class="sort-icon active">↑</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="sort-icon">↕</span>
                            <?php endif; ?>
                        </a>
                        <i class="fa fa-search column-search-icon" data-column="branch" title="<?php echo e(__('production.backend.table.search_branch')); ?>"></i>
                    </span>
                </th>
            </tr>
            
            <tr class="column-search-row">
                <th>
                    <input type="text" name="search_order_id" value="<?php echo e(request('search_order_id') ?: old('search_order_id')); ?>" placeholder="<?php echo e(__('production.backend.table.search_order')); ?>" class="form-control column-search-input">
                </th>
                <th>
                    <input type="text" name="search_customer_name" value="<?php echo e(request('search_customer_name') ?: old('search_customer_name')); ?>" placeholder="<?php echo e(__('production.backend.table.search_customer')); ?>" class="form-control column-search-input">
                    <input type="text" name="search_customer_phone" value="<?php echo e(request('search_customer_phone') ?: old('search_customer_phone')); ?>" placeholder="<?php echo e(__('production.backend.js.label_phone')); ?>" class="form-control column-search-input mt5">
                </th>
                <th>
                    <input type="text" name="search_po_code" value="<?php echo e(request('search_po_code') ?: old('search_po_code')); ?>" placeholder="<?php echo e(__('production.backend.table.search_po')); ?>" class="form-control column-search-input">
                </th>
                <th>
                    <input type="text" name="search_product_name" value="<?php echo e(request('search_product_name') ?: old('search_product_name')); ?>" placeholder="<?php echo e(__('production.backend.table.search_product')); ?>" class="form-control column-search-input">
                </th>
                <th></th>
                <th></th>
                <th>
                    <input type="text" name="search_status" value="<?php echo e(request('search_status') ?: old('search_status')); ?>" placeholder="<?php echo e(__('production.backend.table.search_status')); ?>" class="form-control column-search-input">
                </th>
                <th></th>
                <th>
                    <input type="text" name="search_branch" value="<?php echo e(request('search_branch') ?: old('search_branch')); ?>" placeholder="<?php echo e(__('production.backend.table.search_branch')); ?>" class="form-control column-search-input">
                </th>
                <th class="text-right">
                    <button type="submit" class="btn btn-sm btn-primary" style="font-size: 11px; padding: 3px 8px; margin-right: 5px;">
                        <i class="fa fa-search"></i> <?php echo e(__('production.backend.table.search_btn')); ?>

                    </button>
                    <button type="button" class="btn btn-sm btn-default clear-column-search" style="font-size: 11px; padding: 3px 8px;"><?php echo e(__('production.backend.table.clear_btn')); ?></button>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php if(isset($productions) && $productions->count() > 0): ?>
                <?php $__currentLoopData = $productions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $production): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td>
                            <?php if($production->order_id): ?>
                                <?php
                                    // Load order để lấy code nếu chưa có
                                    if (!$production->relationLoaded('order')) {
                                        $production->load('order');
                                    }
                                    $orderCode = $production->order->code ?? $production->order_id;
                                ?>
                                <a href="<?php echo e(route('order.detail', $production->order_id)); ?>" class="text-primary">
                                    #<?php echo e($orderCode); ?>

                                </a>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div>
                                <strong><?php echo e($production->customer->name ?? 'N/A'); ?></strong>
                                <?php if($production->customer && $production->customer->phone): ?>
                                    <br><small class="text-muted"><?php echo e($production->customer->phone); ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-primary po-code-btn" data-production-id="<?php echo e($production->id); ?>" data-po-code="<?php echo e($production->po_code ?? '-'); ?>">
                                <?php echo e($production->po_code ?? '-'); ?>

                            </button>
                        </td>
                        <td>
                            <div>
                                <?php
                                    $productName = 'N/A';
                                    $isManualOrder = false;
                                    
                                    // Kiểm tra xem có phải là đơn tạo thủ công (manual order) không
                                    if($production->order_id) {
                                        if(!$production->relationLoaded('order')) {
                                            $production->load('order');
                                        }
                                        $order = $production->order;
                                        
                                        if($order) {
                                            // Kiểm tra trong order notes
                                            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
                                            $notes = is_array($notes) ? $notes : [];
                                            $isManualOrder = isset($notes['manual_order']) && $notes['manual_order'] === true;
                                            
                                            // Nếu chưa có trong notes, kiểm tra trong order_product option
                                            if(!$isManualOrder && $production->product_id) {
                                                if(!$order->relationLoaded('products')) {
                                                    $order->load('products');
                                                }
                                                foreach($order->products as $orderProduct) {
                                                    if($orderProduct->pivot->product_id == $production->product_id) {
                                                        $option = json_decode($orderProduct->pivot->option ?? '{}', true);
                                                        $isManualOrder = isset($option['manual_order']) && $option['manual_order'] === true;
                                                        if($isManualOrder) {
                                                            break;
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                    
                                    // Nếu là đơn tạo thủ công, hiển thị "đơn tay"
                                    if($isManualOrder) {
                                        $productName = __('production.backend.table.manual_order');
                                    } elseif($production->product && $production->product->languages) {
                                        $vnProduct = $production->product->languages->where('canonical', 'vn')->first();
                                        if($vnProduct) {
                                            $productName = $vnProduct->pivot->name;
                                        } else {
                                            $productName = $production->product->languages->first()->pivot->name ?? 'N/A';
                                        }
                                    }
                                ?>
                                <strong><?php echo e($productName); ?></strong>
                                <?php if($production->product && $production->product->code && !$isManualOrder): ?>
                                    <br><small class="text-muted"><?php echo e($production->product->code); ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge badge-info"><?php echo e($production->quantity ?? 0); ?></span>
                        </td>
                        <td>
                            <?php
                                $catalogueName = 'N/A';
                                $productCatalogueId = null;
                                $isManualOrder = false;
                                
                                // Kiểm tra xem có phải là đơn tạo thủ công (manual order) không
                                if($production->order_id) {
                                    if(!$production->relationLoaded('order')) {
                                        $production->load('order');
                                    }
                                    $order = $production->order;
                                    
                                    if($order) {
                                        // Kiểm tra trong order notes
                                        $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
                                        $notes = is_array($notes) ? $notes : [];
                                        $isManualOrder = isset($notes['manual_order']) && $notes['manual_order'] === true;
                                        
                                        if(!$order->relationLoaded('products')) {
                                            $order->load('products');
                                        }
                                        
                                        // Tìm order_product tương ứng và lấy product_catalogue_id
                                        foreach($order->products as $orderProduct) {
                                            if($orderProduct->pivot->product_id == $production->product_id) {
                                                $option = json_decode($orderProduct->pivot->option ?? '{}', true);
                                                
                                                // Kiểm tra xem có phải là đơn tay không (từ order_product option)
                                                if(!$isManualOrder && isset($option['manual_order']) && $option['manual_order'] === true) {
                                                    $isManualOrder = true;
                                                }
                                                
                                                // Lấy product_catalogue_id từ option
                                                if(isset($option['product_catalogue_id'])) {
                                                    $productCatalogueId = $option['product_catalogue_id'];
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                }
                                
                                // Nếu không có trong order_product, lấy từ product master
                                if(!$productCatalogueId && $production->product) {
                                    $productCatalogueId = $production->product->product_catalogue_id;
                                }
                                
                                // Lấy tên nhóm sản phẩm từ product_catalogue_id
                                if($productCatalogueId && $productCatalogueId != 0) {
                                    $productCatalogue = \App\Models\ProductCatalogue::with(['languages' => function($query) {
                                        $query->where('language_id', 1); // Vietnamese
                                    }])->find($productCatalogueId);
                                    
                                    if($productCatalogue && $productCatalogue->languages) {
                                        $vnCatalogue = $productCatalogue->languages->where('canonical', 'vn')->first();
                                        if($vnCatalogue) {
                                            $catalogueName = $vnCatalogue->pivot->name;
                                        } else {
                                            $catalogueName = $productCatalogue->languages->first()->pivot->name ?? 'N/A';
                                        }
                                    }
                                } elseif($isManualOrder || (!$productCatalogueId || $productCatalogueId == 0)) {
                                    // ✅ Nếu là đơn tay hoặc sản phẩm tự do không có nhóm, hiển thị "Đơn tay"
                                    $catalogueName = __('production.backend.table.manual_order');
                                }
                            ?>
                            <span class="badge badge-secondary"><?php echo e($catalogueName); ?></span>
                        </td>
                        <td>
                            <?php
                                $statusClass = 'status-pending';
                                $statusText = __('production.backend.table.status_unprocessed');
                                
                                switch($production->status) {
                                    case 'processing':
                                        $statusClass = 'status-processing';
                                        $statusText = __('production.backend.table.status_processing');
                                        break;
                                    case 'completed':
                                        $statusClass = 'status-completed';
                                        $statusText = __('production.backend.table.status_completed');
                                        break;
                                    case 'shipping':
                                        $statusClass = 'status-shipping';
                                        $statusText = __('production.backend.table.status_shipping');
                                        break;
                                    case 'waiting_delivery':
                                        $statusClass = 'status-waiting-delivery';
                                        $statusText = __('production.backend.table.status_waiting_delivery');
                                        break;
                                    case 'delivered':
                                        $statusClass = 'status-delivered';
                                        $statusText = __('production.backend.table.status_delivered');
                                        break;
                                    case 'cancelled':
                                        $statusClass = 'status-cancelled';
                                        $statusText = __('production.backend.table.status_cancelled');
                                        break;
                                }
                            ?>
                            <span class="status-badge <?php echo e($statusClass); ?>"><?php echo e($statusText); ?></span>
                        </td>
                        <td>
                            <?php
                                // Load product để tính deadline
                                if (!$production->relationLoaded('product')) {
                                    $production->load('product');
                                }
                                
                                $deadline = $production->getProcessingDeadline();
                                $isOverdue = $production->isOverdue();
                                $daysUntilDeadline = $production->getDaysUntilDeadline();
                                $hasDeadline = $deadline !== null;
                                
                                // Chỉ hiển thị cảnh báo quá hạn nếu có deadline, đã quá hạn, và chưa completed/shipping
                                $showOverdue = $hasDeadline && $isOverdue && $production->status !== 'completed' && $production->status !== 'shipping';
                            ?>
                            
                            <?php if($hasDeadline): ?>
                                <div style="font-size: 12px;">
                                    <div style="font-weight: 500; color: #374151;">
                                        <?php echo e($deadline ? $deadline->format('d/m/Y') : 'N/A'); ?>

                                    </div>
                                    <?php if($showOverdue): ?>
                                        <span class="badge badge-danger" style="font-size: 10px; padding: 2px 6px; margin-top: 4px; display: inline-block;">
                                            <i class="fa fa-exclamation-triangle"></i> <?php echo e(__('production.backend.table.overdue')); ?> <?php echo e(abs($daysUntilDeadline ?? 0)); ?> <?php echo e(__('production.backend.table.day')); ?>

                                        </span>
                                    <?php elseif(!$isOverdue): ?>
                                        <span class="badge badge-success" style="font-size: 10px; padding: 2px 6px; margin-top: 4px; display: inline-block;">
                                            <i class="fa fa-check-circle"></i> <?php echo e(__('production.backend.table.remaining')); ?> <?php echo e($daysUntilDeadline ?? 0); ?> <?php echo e(__('production.backend.table.day')); ?>

                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted" style="font-size: 11px;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-primary"><?php echo e($production->distribution->name ?? __('production.backend.table.unassigned')); ?></span>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" class="empty-message">
                        <?php echo e(__('production.backend.table.empty')); ?>

                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if(isset($productions) && $productions->count() > 0): ?>
    <div class="table-scroll-controls">
        <div class="per-page-control">
            <span>20</span>
            <input type="number" class="per-page-input" value="20" min="10" max="100">
            <span><?php echo e(__('production.backend.table.lines_per_page')); ?></span>
        </div>
        
        <div class="scroll-buttons">
            <button class="scroll-btn" onclick="scrollTableLeft()">‹</button>
            <button class="scroll-btn" onclick="scrollTableRight()">›</button>
        </div>
    </div>
    
    <?php echo e($productions->links('pagination::bootstrap-4')); ?>

<?php endif; ?>

<script>
function scrollTableLeft() {
    const container = document.querySelector('.table-container');
    container.scrollLeft -= 200;
}

function scrollTableRight() {
    const container = document.querySelector('.table-container');
    container.scrollLeft += 200;
}
</script>

<!-- Order Details Modal -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1" role="dialog" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title-section">
                    <h4 class="modal-title mb-0"><?php echo e(__('production.backend.table.modal_order_details')); ?></h4>
                    <h6 class="modal-subtitle" id="modal-po-code"></h6>
                </div>
                <div class="modal-header-actions">
                    <button type="button" class="btn btn-info" id="startProcessingBtnHeader">
                        <i class="fa fa-play"></i> <?php echo e(__('production.backend.table.btn_start_processing')); ?>

                    </button>
                    <button type="button" class="btn btn-success" id="finishProcessingBtnHeader">
                        <i class="fa fa-check"></i> <?php echo e(__('production.backend.table.btn_finish_processing')); ?>

                    </button>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
            <div class="modal-body" id="orderDetailsContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo e(__('production.backend.table.close')); ?></button>
            </div>
        </div>
    </div>
</div>




<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/production/component/table.blade.php ENDPATH**/ ?>
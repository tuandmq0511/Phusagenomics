<?php $__env->startSection('title', __('accumulated_fund.transactions_title')); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('backend.dashboard.component.breadcrumb', ['title' => __('accumulated_fund.transactions_title')], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<style>
    .table {
        table-layout: fixed;
        width: 100%;
        min-width: 1200px;
    }
    
    .table-responsive {
        overflow-x: auto;
    }
    
    .table th:nth-child(1) { width: 5%; } /* TT */
    .table th:nth-child(2) { width: 15%; } /* Tài khoản */
    .table th:nth-child(3) { width: 20%; } /* Nội dung */
    .table th:nth-child(4) { width: 12%; } /* Quỹ tích luỹ */
    .table th:nth-child(5) { width: 12%; } /* Khuyến mãi */
    .table th:nth-child(6) { width: 8%; }  /* Trạng thái */
    .table th:nth-child(7) { width: 6%; } /* Thao tác */
    .table th:nth-child(8) { width: 12%; } /* Ngày tạo */
    
    .table td {
        word-wrap: break-word;
        overflow: hidden;
        vertical-align: middle;
        font-size: 13px;
    }
    
    .account-badge {
        display: inline-block;
        padding: 4px 10px;
        background: #d1fae5;
        color: #065f46;
        border-radius: 12px;
        font-weight: 600;
        font-size: 12px;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .account-badge:hover {
        background: #a7f3d0;
        transform: scale(1.05);
    }
    
    .amount-positive {
        color: #059669;
        font-weight: 600;
    }
    
    .amount-negative {
        color: #dc2626;
        font-weight: 600;
    }
    
    .status-badge {
        padding: 4px 10px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 11px;
        display: inline-block;
    }
    
    .status-2 {
        background: #fee2e2;
        color: #991b1b;
    }
    
    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }
    
    .status-completed {
        background: #d1fae5;
        color: #065f46;
    }

    .af-search-form {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .af-search-form .form-control {
        min-width: 220px;
        flex: 1 1 220px;
    }

    .af-filter-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .af-filter-actions .btn {
        white-space: nowrap;
    }

    .af-row-spacing {
        margin-bottom: 12px;
    }

    .af-filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }

    .af-filter-field {
        flex: 1 1 160px;
        min-width: 160px;
    }

    .af-filter-field.date {
        flex: 1 1 150px;
        min-width: 150px;
    }

    .af-filter-actions {
        flex: 0 0 auto;
    }

    @media (max-width: 991px) {
        .af-top-search {
            margin-top: 12px;
        }

        .af-search-form .form-control {
            min-width: 100%;
            flex-basis: 100%;
        }

        .af-filter-field,
        .af-filter-field.date,
        .af-filter-actions {
            flex: 1 1 100%;
            min-width: 100%;
        }
    }
</style>

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5><?php echo e(__('accumulated_fund.transactions_title')); ?></h5>
                    <div class="ibox-tools">
                        <a href="<?php echo e(route('admin.accumulated-fund.index')); ?>" class="btn btn-secondary">
                            <i class="fa fa-arrow-left"></i> <?php echo e(__('accumulated_fund.back')); ?>

                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    <!-- Filter và Search -->
                    <div class="row af-row-spacing">
                        <div class="col-md-2">
                            <label><?php echo e(__('accumulated_fund.showing')); ?></label>
                            <select name="per_page" class="form-control" onchange="window.location.href='<?php echo e(route('admin.accumulated-fund.transactions')); ?>?per_page=' + this.value + '&<?php echo e(http_build_query(request()->except('per_page'))); ?>'">
                                <option value="10" <?php echo e(request('per_page', 20) == 10 ? 'selected' : ''); ?>>10 <?php echo e(__('accumulated_fund.items')); ?></option>
                                <option value="20" <?php echo e(request('per_page', 20) == 20 ? 'selected' : ''); ?>>20 <?php echo e(__('accumulated_fund.items')); ?></option>
                                <option value="50" <?php echo e(request('per_page', 20) == 50 ? 'selected' : ''); ?>>50 <?php echo e(__('accumulated_fund.items')); ?></option>
                                <option value="100" <?php echo e(request('per_page', 20) == 100 ? 'selected' : ''); ?>>100 <?php echo e(__('accumulated_fund.items')); ?></option>
                            </select>
                        </div>
                        <div class="col-md-6"></div>
                        <div class="col-md-4 af-top-search">
                            <label><?php echo e(__('accumulated_fund.search')); ?></label>
                            <form method="GET" action="<?php echo e(route('admin.accumulated-fund.transactions')); ?>" class="af-search-form">
                                <input type="text" name="search" class="form-control" placeholder="<?php echo e(__('accumulated_fund.search_placeholder')); ?>" value="<?php echo e(request('search')); ?>">
                                <input type="hidden" name="per_page" value="<?php echo e(request('per_page', 20)); ?>">
                                <?php if(request('type')): ?>
                                    <input type="hidden" name="type" value="<?php echo e(request('type')); ?>">
                                <?php endif; ?>
                                <?php if(request('status')): ?>
                                    <input type="hidden" name="status" value="<?php echo e(request('status')); ?>">
                                <?php endif; ?>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i>
                                </button>
                                <?php if(request('search')): ?>
                                    <a href="<?php echo e(route('admin.accumulated-fund.transactions', request()->except('search'))); ?>" class="btn btn-secondary">
                                        <i class="fa fa-times"></i>
                                    </a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <!-- Filter Form -->
                    <form method="GET" action="<?php echo e(route('admin.accumulated-fund.transactions')); ?>" class="af-row-spacing">
                        <div class="af-filter-row">
                            <div class="af-filter-field">
                                <select name="type" class="form-control">
                                    <option value=""><?php echo e(__('accumulated_fund.select')); ?></option>
                                    <option value="deposit" <?php echo e(request('type') == 'deposit' ? 'selected' : ''); ?>><?php echo e(__('accumulated_fund.deposit')); ?></option>
                                    <option value="payment" <?php echo e(request('type') == 'payment' ? 'selected' : ''); ?>><?php echo e(__('accumulated_fund.payment')); ?></option>
                                    <option value="bonus" <?php echo e(request('type') == 'bonus' ? 'selected' : ''); ?>><?php echo e(__('accumulated_fund.bonus')); ?></option>
                                    <option value="refund" <?php echo e(request('type') == 'refund' ? 'selected' : ''); ?>><?php echo e(__('accumulated_fund.refund')); ?></option>
                                </select>
                            </div>
                            <div class="af-filter-field">
                                <select name="status" class="form-control">
                                    <option value=""><?php echo e(__('accumulated_fund.all')); ?></option>
                                    <option value="pending" <?php echo e(request('status') == 'pending' ? 'selected' : ''); ?>><?php echo e(__('accumulated_fund.pending')); ?></option>
                                    <option value="completed" <?php echo e(request('status') == 'completed' ? 'selected' : ''); ?>><?php echo e(__('accumulated_fund.completed')); ?></option>
                                    <option value="failed" <?php echo e(request('status') == 'failed' ? 'selected' : ''); ?>><?php echo e(__('accumulated_fund.failed')); ?></option>
                                    <option value="cancelled" <?php echo e(request('status') == 'cancelled' ? 'selected' : ''); ?>><?php echo e(__('accumulated_fund.cancelled')); ?></option>
                                </select>
                            </div>
                            <div class="af-filter-field">
                                <select name="customer_id" class="form-control">
                                    <option value=""><?php echo e(__('accumulated_fund.all')); ?> <?php echo e(__('accumulated_fund.customer')); ?></option>
                                    <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($customer->id); ?>" <?php echo e(request('customer_id') == $customer->id ? 'selected' : ''); ?>>
                                            <?php echo e($customer->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="af-filter-field date">
                                <input type="date" name="date_from" class="form-control" placeholder="<?php echo e(__('accumulated_fund.date_from')); ?>" value="<?php echo e(request('date_from')); ?>">
                            </div>
                            <div class="af-filter-field date">
                                <input type="date" name="date_to" class="form-control" placeholder="<?php echo e(__('accumulated_fund.date_to')); ?>" value="<?php echo e(request('date_to')); ?>">
                            </div>
                            <div class="af-filter-actions">
                                <button type="submit" class="btn btn-primary"><?php echo e(__('accumulated_fund.filter')); ?></button>
                                <a href="<?php echo e(route('admin.accumulated-fund.transactions')); ?>" class="btn btn-secondary"><?php echo e(__('accumulated_fund.reset')); ?></a>
                            </div>
                        </div>
                        <?php if(request('per_page')): ?>
                            <input type="hidden" name="per_page" value="<?php echo e(request('per_page')); ?>">
                        <?php endif; ?>
                        <?php if(request('search')): ?>
                            <input type="hidden" name="search" value="<?php echo e(request('search')); ?>">
                        <?php endif; ?>
                    </form>

                    <!-- Transactions Table -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover" style="text-align:center;">
                            <thead>
                                <tr>
                                    <th style="text-align:center;">TT</th>
                                    <th style="text-align:center;"><?php echo e(__('accumulated_fund.customer')); ?></th>
                                    <th style="text-align:center;"><?php echo e(__('accumulated_fund.description')); ?></th>
                                    <th style="text-align:center;"><?php echo e(__('accumulated_fund.fund_balance')); ?></th>
                                    <th style="text-align:center;"><?php echo e(__('accumulated_fund.promotion')); ?></th>
                                    <th style="text-align:center;"><?php echo e(__('accumulated_fund.status')); ?></th>
                                    <th style="text-align:center;"><?php echo e(__('accumulated_fund.actions')); ?></th>
                                    <th style="text-align:center;"><?php echo e(__('accumulated_fund.created_at')); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__empty_1 = true; $__currentLoopData = $transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $transaction): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr style="text-align:center; vertical-align:middle;">
                                    <td>
                                        <?php echo e($transactions->firstItem() + $index); ?>

                                    </td>
                                    <td>
                                        <?php if($transaction->customer): ?>
                                            <span class="account-badge"><?php echo e($transaction->customer->name); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:left;">
                                        <?php if($transaction->type == 'deposit'): ?>
                                            <?php echo e($transaction->customer ? $transaction->customer->name : ''); ?> nộp tiền quỹ tích lũy
                                            <?php if($transaction->promotion): ?>
                                                <br><small class="badge badge-info">KM: <?php echo e($transaction->promotion->code); ?></small>
                                            <?php endif; ?>
                                        <?php elseif($transaction->type == 'payment'): ?>
                                            <?php echo e($transaction->order_id ? 'thanh toán đơn hàng ' . ($transaction->order ? $transaction->order->code : '') : 'thanh toán đặt lịch ' . ($transaction->booking_group ?? '')); ?>

                                        <?php elseif($transaction->type == 'bonus'): ?>
                                            <?php echo e($transaction->description ?: 'Thưởng khuyến mãi'); ?>

                                        <?php elseif($transaction->type == 'refund'): ?>
                                            <?php echo e($transaction->order_id ? 'hoàn tiền đơn hàng ' . ($transaction->order ? $transaction->order->code : '') : 'hoàn tiền đặt lịch ' . ($transaction->booking_group ?? '')); ?>

                                        <?php endif; ?>
                                        <?php if($transaction->transaction_code): ?>
                                            <br><small class="text-muted">Mã: <?php echo e($transaction->transaction_code); ?></small>
                                        <?php endif; ?>
                                        <?php if($transaction->approver): ?>
                                            <br><small class="text-info">
                                                <i class="fa fa-user"></i> Thực hiện bởi: <strong><?php echo e($transaction->approver->name); ?></strong>
                                                <?php if($transaction->approver->email): ?>
                                                    (<?php echo e($transaction->approver->email); ?>)
                                                <?php endif; ?>
                                                <?php if($transaction->approved_at): ?>
                                                    - <?php echo e($transaction->approved_at->format('d/m/Y H:i')); ?>

                                                <?php endif; ?>
                                            </small>
                                        <?php endif; ?>
                                        <?php if($transaction->admin_note): ?>
                                            <br><small class="text-muted">
                                                <i class="fa fa-sticky-note"></i> Lý do: <?php echo e($transaction->admin_note); ?>

                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if(in_array($transaction->type, ['deposit', 'bonus', 'refund'])): ?>
                                            <span class="amount-positive">+<?php echo e(number_format($transaction->amount)); ?>₫</span>
                                        <?php elseif($transaction->type == 'payment'): ?>
                                            <span class="amount-negative">-<?php echo e(number_format($transaction->amount)); ?>₫</span>
                                        <?php else: ?>
                                            <span><?php echo e(number_format($transaction->amount)); ?>₫</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                            $promotionBonus = 0;
                                            $autoBonus = 0;
                                            
                                            // Phân biệt giao dịch nạp tiền từ khách hàng vs admin điều chỉnh
                                            // Admin điều chỉnh: description chứa "Cộng tiền vào quỹ tích lũy" hoặc "Trừ tiền vào quỹ tích lũy" và có "Thực hiện bởi"
                                            $description = $transaction->description ?? '';
                                            $isAdminAdjustment = $transaction->type == 'deposit' 
                                                && (
                                                    strpos($description, 'Cộng tiền vào quỹ tích lũy') !== false 
                                                    || strpos($description, 'Trừ tiền vào quỹ tích lũy') !== false
                                                )
                                                && strpos($description, 'Thực hiện bởi:') !== false;
                                            
                                            // Chỉ tính khuyến mãi cho giao dịch nạp tiền từ khách hàng (KHÔNG phải admin điều chỉnh)
                                            if ($transaction->type == 'deposit' && !$isAdminAdjustment) {
                                                // Tính bonus từ mã khuyến mãi (nếu có)
                                                if ($transaction->promotion_id && $transaction->promotion) {
                                                    $promotion = $transaction->promotion;
                                                    if ($promotion->isValid()) {
                                                        $promotionBonus = $promotion->calculateBonus($transaction->amount);
                                                    }
                                                }
                                                
                                                // Tính 5% tự động (chỉ cho nạp tiền từ khách hàng)
                                                $autoBonus = round($transaction->amount * 0.05, 2);
                                            }
                                            
                                            $totalPromotionalBonus = $promotionBonus + $autoBonus;
                                        ?>
                                        
                                        <?php if($transaction->type == 'bonus'): ?>
                                            
                                            <span class="amount-positive">+<?php echo e(number_format($transaction->amount)); ?>₫</span>
                                        <?php elseif($transaction->type == 'deposit' && $totalPromotionalBonus > 0): ?>
                                            
                                            <span class="amount-positive" title="Dự kiến cộng vào Khuyến mãi khi phê duyệt">
                                                +<?php echo e(number_format($totalPromotionalBonus)); ?>₫
                                                <?php if($transaction->status == 'pending'): ?>
                                                    <small class="text-muted" style="display:block; font-size:10px;">(dự kiến)</small>
                                                <?php endif; ?>
                                            </span>
                                            <?php if($promotionBonus > 0 || $autoBonus > 0): ?>
                                                <small class="text-muted" style="display:block; font-size:10px;">
                                                    <?php if($promotionBonus > 0 && $autoBonus > 0): ?>
                                                        <?php echo e(number_format($promotionBonus)); ?>₫ KM + <?php echo e(number_format($autoBonus)); ?>₫ (5%)
                                                    <?php elseif($promotionBonus > 0): ?>
                                                        <?php echo e(number_format($promotionBonus)); ?>₫ từ KM
                                                    <?php else: ?>
                                                        <?php echo e(number_format($autoBonus)); ?>₫ (5% tự động)
                                                    <?php endif; ?>
                                                </small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">0₫</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($transaction->status == 'pending'): ?>
                                            <span class="status-badge status-pending"><?php echo e(__('accumulated_fund.not_confirmed')); ?></span>
                                        <?php elseif($transaction->status == 'completed'): ?>
                                            <span class="status-badge status-completed"><?php echo e(__('accumulated_fund.confirmed')); ?></span>
                                        <?php elseif($transaction->status == 'failed'): ?>
                                            <span class="status-badge status-2"><?php echo e(__('accumulated_fund.failed')); ?></span>
                                        <?php elseif($transaction->status == 'cancelled'): ?>
                                            <span class="status-badge status-2"><?php echo e(__('accumulated_fund.cancelled')); ?></span>
                                        <?php else: ?>
                                            <span class="status-badge status-2"><?php echo e($transaction->status); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($transaction->type == 'deposit' && $transaction->status == 'pending'): ?>
                                            <button type="button" class="btn btn-sm btn-success" onclick="approveTransaction(<?php echo e($transaction->id); ?>)" title="<?php echo e(__('accumulated_fund.approve')); ?>">
                                                <i class="fa fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="rejectTransaction(<?php echo e($transaction->id); ?>)" title="<?php echo e(__('accumulated_fund.reject')); ?>">
                                                <i class="fa fa-times"></i>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo e($transaction->created_at->format('d-m-Y H:i')); ?>

                                    </td>
                                </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="8" class="text-center"><?php echo e(__('accumulated_fund.empty')); ?></td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center mt-3">
                        <?php echo e($transactions->appends(request()->query())->links('pagination::bootstrap-4')); ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Approve Modal -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo e(__('accumulated_fund.approve')); ?></h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="approveForm" method="POST">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> Sau khi phê duyệt, hệ thống sẽ tự động cộng 5% số tiền nạp vào tài khoản khuyến mãi của khách hàng.
                    </div>
                    <div class="form-group">
                        <label>Ghi chú (tùy chọn)</label>
                        <textarea name="admin_note" class="form-control" rows="3" placeholder="Nhập ghi chú nếu cần"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-success"><?php echo e(__('accumulated_fund.approve')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo e(__('accumulated_fund.reject')); ?></h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="rejectForm" method="POST">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Lý do từ chối (tùy chọn)</label>
                        <textarea name="admin_note" class="form-control" rows="3" placeholder="Nhập lý do từ chối"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger"><?php echo e(__('accumulated_fund.reject')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function approveTransaction(id) {
    $('#approveForm').attr('action', '<?php echo e(url("admin/accumulated-fund/transaction")); ?>/' + id + '/approve');
    $('#approveModal').modal('show');
}

function rejectTransaction(id) {
    $('#rejectForm').attr('action', '<?php echo e(url("admin/accumulated-fund/transaction")); ?>/' + id + '/reject');
    $('#rejectModal').modal('show');
}

// Thông báo success/error
<?php if(session('success')): ?>
    toastr.success('<?php echo e(session('success')); ?>');
<?php endif; ?>

<?php if($errors->any()): ?>
    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        toastr.error('<?php echo e($error); ?>');
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>
</script>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('backend.dashboard.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/accumulated-fund/transactions.blade.php ENDPATH**/ ?>
<?php $__env->startSection('title', __('messages.accumulated_fund_ui.title')); ?>

<?php $__env->startSection('content'); ?>
<div class="container my-order-container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-12 col-md-4 col-lg-3">
                <?php echo $__env->make('frontend.auth.customer.components.sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
            
        <!-- Main Content -->
        <div class="col-12 col-md-8 col-lg-9">
            <h2 class="text-center mb-4 page-title">
                    <i class="fas fa-piggy-bank"></i>
                    <?php echo e(__('messages.accumulated_fund_ui.title')); ?>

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
                margin-bottom: 24px;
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
                margin-bottom: 24px;
            }
            </style>
            
            <?php if(session('success')): ?>
                <div class="alert alert-success"><?php echo e(session('success')); ?></div>
            <?php endif; ?>
            <?php if($errors->any()): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Balance Cards -->
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <div class="balance-card balance-card-accumulated">
                        <div class="balance-icon">
                            <i class="fas fa-piggy-bank"></i>
                        </div>
                        <div class="balance-info">
                            <div class="balance-label"><?php echo e(__('messages.accumulated_fund_ui.balance_accumulated')); ?></div>
                            <div class="balance-amount"><?php echo e(number_format($accumulatedStats['balance'])); ?>₫</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="balance-card balance-card-promotional">
                        <div class="balance-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="balance-info">
                            <div class="balance-label"><?php echo e(__('messages.accumulated_fund_ui.balance_promotional')); ?></div>
                            <div class="balance-amount"><?php echo e(number_format($promotionalStats['balance'])); ?>₫</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="mb-4 d-flex gap-3 flex-wrap">
                <button type="button" class="wallet-btn wallet-btn-primary" data-bs-toggle="modal" data-bs-target="#depositModal">
                    <i class="fas fa-plus-circle"></i>
                    <span><?php echo e(__('messages.accumulated_fund_ui.btn_deposit')); ?></span>
                </button>
                <a href="<?php echo e(route('lab-booking.index.html')); ?>" class="wallet-btn wallet-btn-secondary">
                    <i class="fas fa-calendar-alt"></i>
                    <span><?php echo e(__('messages.accumulated_fund_ui.btn_booking')); ?></span>
                </a>
            </div>

            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs mb-4" id="fundTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="accumulated-tab" data-bs-toggle="tab" data-bs-target="#accumulated" type="button" role="tab">
                        <?php echo e(__('messages.accumulated_fund_ui.tab_accumulated')); ?>

                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="promotional-tab" data-bs-toggle="tab" data-bs-target="#promotional" type="button" role="tab">
                        <?php echo e(__('messages.accumulated_fund_ui.tab_promotional')); ?>

                    </button>
                </li>
            </ul>

            <!-- Tabs Content -->
            <div class="tab-content" id="fundTabsContent">
                <!-- Tab 1: Quỹ tích lũy -->
                <div class="tab-pane fade show active" id="accumulated" role="tabpanel">
                    <div class="transactions-section">
                        <?php if($accumulatedTransactions->count() > 0): ?>
                            <?php $__currentLoopData = $accumulatedTransactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transaction): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="transaction-item">
                                <div class="transaction-icon <?php echo e($transaction->type == 'deposit' ? 'icon-deposit' : ($transaction->type == 'payment' ? 'icon-payment' : ($transaction->type == 'bonus' ? 'icon-bonus' : 'icon-refund'))); ?>">
                                        <i class="fas <?php echo e($transaction->type == 'deposit' ? 'fa-piggy-bank' : ($transaction->type == 'payment' ? 'fa-shopping-cart' : ($transaction->type == 'bonus' ? 'fa-gift' : 'fa-redo'))); ?>"></i>
                                    </div>
                                <div class="transaction-info">
                                    <div class="transaction-type">
                                        <span class="transaction-amount <?php echo e(in_array($transaction->type, ['deposit', 'bonus', 'refund']) ? 'amount-positive' : 'amount-negative'); ?>">
                                            <?php echo e(in_array($transaction->type, ['deposit', 'bonus', 'refund']) ? '+' : '-'); ?><?php echo e(number_format($transaction->amount)); ?>₫
                                        </span>
                                        <?php if($transaction->type == 'deposit'): ?>
                                            <?php echo e(__('messages.accumulated_fund_ui.tx_deposit')); ?>

                                        <?php elseif($transaction->type == 'payment'): ?>
                                            <?php if($transaction->order_id): ?>
                                                <?php echo e(__('messages.accumulated_fund_ui.tx_order_payment', ['code' => $transaction->order?->code ?? $transaction->order_id])); ?>

                                            <?php else: ?>
                                                <?php echo e(__('messages.accumulated_fund_ui.tx_booking_payment', ['code' => $transaction->booking_group ?? '-'])); ?>

                                            <?php endif; ?>
                                        <?php elseif($transaction->type == 'bonus'): ?>
                                            <?php echo e(__('messages.accumulated_fund_ui.tx_bonus')); ?>

                                        <?php elseif($transaction->type == 'refund'): ?>
                                            <?php if($transaction->order_id): ?>
                                                <?php echo e(__('messages.accumulated_fund_ui.tx_order_refund', ['code' => $transaction->order?->code ?? $transaction->order_id])); ?>

                                            <?php else: ?>
                                                <?php echo e(__('messages.accumulated_fund_ui.tx_booking_refund', ['code' => $transaction->booking_group ?? '-'])); ?>

                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="transaction-date">
                                        <i class="far fa-clock"></i> <?php echo e($transaction->created_at->format('d/m/Y H:i')); ?>

                                        </div>
                                    <div class="transaction-details">
                                        <small class="text-muted">
                                            <?php echo e(__('messages.accumulated_fund_ui.label_tx_code')); ?> <?php echo e($transaction->transaction_code); ?> | 
                                            <?php echo e(__('messages.accumulated_fund_ui.label_balance')); ?> <?php echo e(number_format($transaction->balance_after)); ?>₫
                                        </small>
                                        </div>
                                </div>
                                <div class="transaction-status">
                                                <?php if($transaction->status == 'pending'): ?>
                                        <span class="status-badge status-pending"><?php echo e(__('messages.accumulated_fund_ui.status_pending')); ?></span>
                                                <?php elseif($transaction->status == 'completed'): ?>
                                        <span class="status-badge status-completed"><?php echo e(__('messages.accumulated_fund_ui.status_completed')); ?></span>
                                                <?php elseif($transaction->status == 'failed'): ?>
                                        <span class="status-badge status-failed"><?php echo e(__('messages.accumulated_fund_ui.status_failed')); ?></span>
                                                <?php else: ?>
                                        <span class="status-badge status-pending"><?php echo e($transaction->status_name); ?></span>
                                                <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <p><?php echo e(__('messages.accumulated_fund_ui.empty_accumulated')); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tab 2: Tài khoản khuyến mãi -->
                <div class="tab-pane fade" id="promotional" role="tabpanel">
                    <div class="transactions-section">
                        <?php if($promotionalTransactions->count() > 0): ?>
                            <?php $__currentLoopData = $promotionalTransactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transaction): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="transaction-item">
                                <div class="transaction-icon <?php echo e($transaction->type == 'bonus' ? 'icon-bonus' : 'icon-payment'); ?>">
                                    <i class="fas <?php echo e($transaction->type == 'bonus' ? 'fa-gift' : 'fa-shopping-cart'); ?>"></i>
                                </div>
                                <div class="transaction-info">
                                    <div class="transaction-type">
                                        <span class="transaction-amount <?php echo e($transaction->type == 'bonus' ? 'amount-positive' : 'amount-negative'); ?>">
                                            <?php echo e($transaction->type == 'bonus' ? '+' : '-'); ?><?php echo e(number_format($transaction->amount)); ?>₫
                                        </span>
                                        <?php if($transaction->type == 'bonus'): ?>
                                            <?php echo e(__('messages.accumulated_fund_ui.tx_promo_refund')); ?>

                                        <?php elseif($transaction->type == 'payment'): ?>
                                            <?php echo e(__('messages.accumulated_fund_ui.tx_order_payment_simple')); ?>

                                        <?php else: ?>
                                            <?php echo e(ucfirst($transaction->type)); ?>

                                        <?php endif; ?>
                                    </div>
                                    <div class="transaction-date">
                                        <i class="far fa-clock"></i> <?php echo e($transaction->created_at->format('d/m/Y H:i')); ?>

                                    </div>
                                    <div class="transaction-details">
                                        <small class="text-muted">
                                            <?php echo e(__('messages.accumulated_fund_ui.label_tx_code')); ?> <?php echo e($transaction->transaction_code); ?> | 
                                            <?php echo e(__('messages.accumulated_fund_ui.label_balance')); ?> <?php echo e(number_format($transaction->balance_after)); ?>₫
                                            <?php if($transaction->description && app()->getLocale() !== 'en'): ?>
                                                <br><?php echo e($transaction->description); ?>

                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="transaction-status">
                                    <?php if($transaction->status == 'pending'): ?>
                                        <span class="status-badge status-pending"><?php echo e(__('messages.accumulated_fund_ui.status_pending')); ?></span>
                                    <?php elseif($transaction->status == 'completed'): ?>
                                        <span class="status-badge status-completed"><?php echo e(__('messages.accumulated_fund_ui.status_completed')); ?></span>
                                    <?php elseif($transaction->status == 'failed'): ?>
                                        <span class="status-badge status-failed"><?php echo e(__('messages.accumulated_fund_ui.status_failed')); ?></span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending"><?php echo e($transaction->status); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <p><?php echo e(__('messages.accumulated_fund_ui.empty_promotional')); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Modal 1: Nhập số tiền -->
            <div class="modal fade" id="depositModal" tabindex="-1" aria-labelledby="depositModalLabel" aria-hidden="true">
              <div class="modal-dialog">
                <div class="modal-content deposit-modal-content">
                  <div class="modal-header deposit-modal-header">
                    <h5 class="modal-title deposit-modal-title" id="depositModalLabel">
                        <i class="fas fa-piggy-bank"></i> <?php echo e(__('messages.accumulated_fund_ui.modal_deposit_title')); ?>

                    </h5>
                    <button type="button" class="btn-close deposit-btn-close" id="closeDepositModal" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body deposit-modal-body">
                    <form id="depositForm">
                      <div class="mb-3">
                        <label for="amount" class="form-label deposit-form-label"><?php echo e(__('messages.accumulated_fund_ui.modal_amount_label')); ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control deposit-form-input" id="amountInput" name="amount" placeholder="<?php echo e(__('messages.accumulated_fund_ui.modal_amount_placeholder')); ?>" required>
                        <div class="form-text text-danger d-none" id="amountError"><?php echo e(__('messages.accumulated_fund_ui.modal_amount_min_error')); ?></div>
                      </div>
                      <div class="mb-3">
                        <label for="promotionCode" class="form-label deposit-form-label"><?php echo e(__('messages.accumulated_fund_ui.modal_promo_label')); ?></label>
                        <div class="input-group promotion-input-group">
                          <input type="text" class="form-control deposit-form-input" id="promotionCodeInput" name="promotion_code" placeholder="<?php echo e(__('messages.accumulated_fund_ui.modal_promo_placeholder')); ?>" maxlength="50">
                          <button type="button" class="btn check-promotion-btn" id="checkPromotionBtn">
                              <i class="fas fa-search"></i> <?php echo e(__('messages.accumulated_fund_ui.modal_check')); ?>

                          </button>
                        </div>
                        <div id="promotionInfo" class="mt-2 d-none">
                          <div class="promotion-success-alert mb-0 d-none" id="promotionSuccess"></div>
                          <div class="promotion-error-alert mb-0 d-none" id="promotionError"></div>
                        </div>
                      </div>
                      <button type="submit" class="btn deposit-btn-submit w-100">
                          <i class="fas fa-arrow-right"></i> <?php echo e(__('messages.accumulated_fund_ui.modal_continue')); ?>

                      </button>
                    </form>
                  </div>
                </div>
              </div>
            </div>

            <!-- Modal 2: QR Code -->
            <div class="modal fade" id="qrModal" tabindex="-1" aria-labelledby="qrModalLabel" aria-hidden="true">
              <div class="modal-dialog">
                <div class="modal-content qr-modal-content">
                  <div class="modal-header qr-modal-header">
                    <h5 class="modal-title qr-modal-title" id="qrModalLabel">
                        <i class="fas fa-qrcode"></i> <?php echo e(__('messages.accumulated_fund_ui.modal_payment_info_title')); ?>

                    </h5>
                    <button type="button" class="btn-close qr-btn-close" id="closeQrModal" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body qr-modal-body text-center">
                      <div id="qrContainer" class="qr-container"></div>
                      <div class="payment-info">
                          <div class="payment-info-item">
                              <span class="payment-info-label"><?php echo e(__('messages.accumulated_fund_ui.payment_bank')); ?></span>
                              <span id="bankName" class="payment-info-value"></span>
                          </div>
                          <div class="payment-info-item">
                              <span class="payment-info-label"><?php echo e(__('messages.accumulated_fund_ui.payment_account_holder')); ?></span>
                              <span id="accountHolder" class="payment-info-value"></span>
                          </div>
                          <div class="payment-info-item">
                              <span class="payment-info-label"><?php echo e(__('messages.accumulated_fund_ui.payment_account_number')); ?></span>
                              <span id="accountNumber" class="payment-info-value"></span>
                          </div>
                          <div class="payment-info-item">
                              <span class="payment-info-label"><?php echo e(__('messages.accumulated_fund_ui.payment_amount')); ?></span>
                              <span id="amount" class="payment-info-amount"></span>
                          </div>
                          <div class="payment-info-item">
                              <span class="payment-info-label"><?php echo e(__('messages.accumulated_fund_ui.payment_content')); ?></span>
                              <span id="paymentContent" class="payment-info-content"></span>
                          </div>
                      </div>
                      <div class="payment-note">
                          <i class="fas fa-info-circle"></i>
                          <small><strong><?php echo e(__('messages.cart.note')); ?></strong> <?php echo e(__('messages.accumulated_fund_ui.payment_note')); ?></small>
                      </div>
                      <button class="btn qr-btn-paid w-100" id="paidBtn">
                          <i class="fas fa-check-circle"></i> <?php echo e(__('messages.accumulated_fund_ui.payment_mark_paid')); ?>

                      </button>
                  </div>
                </div>
              </div>
            </div>

        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('css'); ?>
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
    
/* Balance Cards */
    .balance-card {
        background: white;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 24px #e0e7ef;
        display: flex;
        align-items: center;
        gap: 20px;
        transition: all 0.3s ease;
    }
    
    .balance-card:hover {
        box-shadow: 0 6px 28px rgba(13, 12, 85, 0.15);
        transform: translateY(-3px);
    }
    
    .balance-card-accumulated {
        border-left: 4px solid #72ACD6;
    }
    
    .balance-card-promotional {
        border-left: 4px solid #F4763E;
    }
    
    .balance-icon {
        width: 64px;
        height: 64px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        box-shadow: 0 4px 12px rgba(13, 12, 85, 0.2);
    }
    
    .balance-card-accumulated .balance-icon {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
    }
    
    .balance-card-promotional .balance-icon {
        background: linear-gradient(135deg, #F4763E 0%, #ff8c5a 100%);
        color: white;
    }
    
    .balance-info {
        flex: 1;
    }
    
    .balance-label {
        font-size: 14px;
        color: #6b7280;
        margin-bottom: 8px;
        font-weight: 500;
    }
    
    .balance-amount {
        font-size: 32px;
        font-weight: 700;
        color: #0D0C55;
        font-family: 'Montserrat', sans-serif;
    }
    
/* Action Button */
.wallet-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    border: none;
    border-radius: 25px;
    font-weight: 600;
    font-size: 15px;
    text-decoration: none;
    transition: all 0.3s ease;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(13, 12, 85, 0.3);
}

.wallet-btn-primary {
    background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
    color: white;
}

.wallet-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(13, 12, 85, 0.4);
    color: white;
}

.wallet-btn-secondary {
    background: linear-gradient(135deg, #F4763E 0%, #ff8c5a 100%);
    color: white;
}

.wallet-btn-secondary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(244, 118, 62, 0.4);
    color: white;
}

/* Tabs */
    .nav-tabs {
        border-bottom: 2px solid #EEFFFF;
    }
    
    .nav-tabs .nav-link {
        border: none;
        border-bottom: 3px solid transparent;
        color: #6b7280;
        font-weight: 600;
        padding: 14px 24px;
        transition: all 0.3s ease;
    }
    
    .nav-tabs .nav-link:hover {
        color: #0D0C55;
        border-bottom-color: #72ACD6;
    }
    
    .nav-tabs .nav-link.active {
        color: #0D0C55;
        border-bottom-color: #72ACD6;
        font-weight: 700;
    }
    
/* Transactions Section */
.transactions-section {
    background: white;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 4px 24px #e0e7ef;
}

.transaction-item {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 16px 0;
    border-bottom: 1px solid #f3f4f6;
}

.transaction-item:last-child {
    border-bottom: none;
}

.transaction-icon {
    width: 48px;
    height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
    }
    
    .icon-deposit {
    background: #EEFFFF;
        color: #0D0C55;
    }
    
    .icon-payment {
    background: #fee2e2;
    color: #F4763E;
    }
    
.icon-bonus, .icon-refund {
    background: #EEFFFF;
        color: #0D0C55;
    }
    
.transaction-info {
    flex: 1;
}

.transaction-type {
        font-size: 16px;
        color: #0D0C55;
    margin-bottom: 6px;
        font-weight: 500;
    }
    
    .transaction-amount {
        font-weight: 700;
        font-size: 18px;
        margin-right: 6px;
    }
    
    .amount-positive {
        color: #059669;
    }
    
    .amount-negative {
        color: #F4763E;
    }
    
.transaction-date {
    font-size: 13px;
        color: #6b7280;
        display: flex;
        align-items: center;
    gap: 6px;
}

.transaction-details {
    margin-top: 4px;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
    }
    
    .status-pending {
    background: #fef3c7;
    color: #92400e;
    }
    
    .status-completed {
        background: #d1fae5;
    color: #065f46;
    }
    
    .status-failed {
        background: #fee2e2;
    color: #991b1b;
}

/* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #9ca3af;
    }
    
    .empty-state i {
        font-size: 48px;
        margin-bottom: 16px;
        opacity: 0.5;
    }
    
/* Modal Fixes */
.modal-backdrop {
    display: none !important;
}

.modal {
    z-index: 10050 !important;
    pointer-events: none !important;
}

.modal-dialog {
    pointer-events: auto !important;
    max-height: min(95vh, 100%);
    height: auto;
    margin: auto;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    pointer-events: auto !important;
    max-height: min(95vh, 100%);
    height: auto;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.qr-modal-content {
    max-height: min(95vh, 100%);
    height: auto;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.deposit-modal-body {
    padding: 20px 16px;
    overflow-y: auto;
    flex: 1 1 auto;
}

.qr-modal-body {
    padding: clamp(8px, 1.5vh, 16px) clamp(12px, 2vw, 20px);
    overflow-y: auto;
    overflow-x: hidden;
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    min-height: 0;
    max-height: calc(95vh - 60px);
}

/* Responsive */
@media (max-width: 768px) {
    .my-order-container {
        padding-bottom: 100px !important;
        margin-bottom: 70px;
    }
    
    .col-12.col-md-4.col-lg-3 {
        margin-bottom: 20px;
    }
    
    .balance-card {
        flex-direction: column;
        text-align: center;
    }
    
    .balance-amount {
        font-size: 28px;
    }
    
    .modal-dialog {
        max-width: 95%;
        margin: 15px auto;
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

    /* ===== Modal Nạp tiền Styling ===== */
    .deposit-modal-content,
    .qr-modal-content {
        border-radius: 20px;
        border: none;
        box-shadow: 0 10px 40px rgba(13, 12, 85, 0.15);
    }
    
    .deposit-modal-header,
    .qr-modal-header {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        border-radius: 20px 20px 0 0;
        border: none;
        padding: clamp(10px, 2vh, 20px) clamp(16px, 2.5vw, 24px);
        flex-shrink: 0;
    }
    
    .deposit-modal-title,
    .qr-modal-title {
        font-family: 'Montserrat', sans-serif;
        font-weight: 700;
        font-size: clamp(14px, 2.5vw, 18px);
        color: white;
        display: flex;
        align-items: center;
        gap: clamp(6px, 1.5vw, 10px);
    }
    
    .qr-modal-title {
        font-size: clamp(13px, 2.2vw, 16px);
    }
    
    .deposit-btn-close,
    .qr-btn-close {
        background-color: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 1;
        transition: all 0.3s ease;
        filter: brightness(0) invert(1);
        cursor: pointer;
        border: none;
        padding: 0;
        position: relative;
        z-index: 1;
    }
    
    .deposit-btn-close:hover,
    .qr-btn-close:hover {
        background-color: #F4763E;
        transform: rotate(90deg) scale(1.1);
        filter: brightness(0) invert(1);
    }
    
    .deposit-btn-close:focus,
    .qr-btn-close:focus {
        outline: none;
        box-shadow: 0 0 0 3px rgba(244, 118, 62, 0.3);
    }
    
    
    .deposit-form-label {
        font-family: 'Instrument Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        font-weight: 600;
        color: #0D0C55;
        font-size: 15px;
        margin-bottom: 8px;
    }
    
    .deposit-form-input {
        font-family: 'Instrument Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        padding: 12px 16px;
        font-size: 15px;
        transition: all 0.3s ease;
    }
    
    .deposit-form-input:focus {
        border-color: #72ACD6;
        box-shadow: 0 0 0 4px rgba(114, 172, 214, 0.1);
        outline: none;
    }
    
    .deposit-form-input.is-invalid {
        border-color: #F4763E;
    }
    
    .deposit-form-input.is-invalid:focus {
        border-color: #F4763E;
        box-shadow: 0 0 0 4px rgba(244, 118, 62, 0.1);
    }
    
    .promotion-input-group {
        display: flex;
        gap: 8px;
    }
    
    .promotion-input-group .deposit-form-input {
        flex: 1;
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
    }
    
    .check-promotion-btn {
        background: linear-gradient(135deg, #72ACD6 0%, #0D0C55 100%);
        color: white;
        border: none;
        border-radius: 10px;
        padding: 12px 20px;
        font-family: 'Instrument Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        font-weight: 600;
        font-size: 14px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }
    
    .check-promotion-btn:hover {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(114, 172, 214, 0.3);
    }
    
    .promotion-success-alert {
        font-family: 'Instrument Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        color: #059669;
        background: #d1fae5;
        border: 1px solid #059669;
        border-radius: 8px;
        padding: 12px;
        font-size: 13px;
    }
    
    .promotion-error-alert {
        font-family: 'Instrument Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        color: #991b1b;
        background: #fee2e2;
        border: 1px solid #F4763E;
        border-radius: 8px;
        padding: 12px;
        font-size: 13px;
    }
    
    .deposit-btn-submit {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        border: none;
        border-radius: 12px;
        padding: 14px 24px;
        font-family: 'Montserrat', sans-serif;
        font-weight: 600;
        font-size: 16px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin: 0 auto;
        box-shadow: 0 4px 12px rgba(13, 12, 85, 0.3);
    }
    
    .deposit-btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(13, 12, 85, 0.4);
        background: linear-gradient(135deg, #72ACD6 0%, #0D0C55 100%);
    }
    
    /* ===== Modal QR Styling ===== */
    .qr-container {
        margin-bottom: clamp(6px, 1vh, 12px);
        padding: clamp(6px, 1vh, 10px);
        background: #EEFFFF;
        border-radius: 10px;
        display: inline-block;
        flex-shrink: 0;
        text-align: center;
    }
    
    .qr-container img {
        max-width: min(160px, 30vw, 25vh);
        width: auto;
        height: auto;
        max-height: min(160px, 25vh);
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(13, 12, 85, 0.1);
    }
    
    .payment-info {
        margin-bottom: clamp(6px, 1vh, 10px);
        text-align: left;
        flex-shrink: 0;
    }
    
    .payment-info-item {
        display: flex;
        justify-content: flex-start;
        align-items: center;
        padding: clamp(4px, 0.8vh, 8px) clamp(8px, 1.5vw, 12px);
        margin-bottom: clamp(2px, 0.5vh, 4px);
        background: #f9fafb;
        border-radius: 6px;
        font-family: 'Instrument Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        text-align: left;
    }
    
    .payment-info-label {
        font-weight: 600;
        color: #0D0C55;
        font-size: clamp(10px, 1.5vw, 13px);
        white-space: nowrap;
        flex-shrink: 0;
        min-width: clamp(80px, 15vw, 100px);
        margin-right: clamp(8px, 1.5vw, 12px);
        text-align: left;
    }
    
    .payment-info-value {
        color: #111827;
        font-weight: 600;
        font-size: clamp(10px, 1.5vw, 13px);
        text-align: right;
        word-break: break-word;
        flex: 1;
    }
    
    .payment-info-amount {
        color: #10b981;
        font-weight: 700;
        font-size: clamp(12px, 2vw, 15px);
        text-align: right;
        word-break: break-word;
        flex: 1;
    }
    
    .payment-info-content {
        color: #72ACD6;
        font-weight: 700;
        font-size: clamp(10px, 1.5vw, 13px);
        background: #EEFFFF;
        padding: clamp(2px, 0.5vh, 4px) clamp(6px, 1.5vw, 10px);
        border-radius: 4px;
        text-align: right;
        word-break: break-word;
        flex: 1;
        display: block;
    }
    
    .payment-note {
        background: #EEFFFF;
        border-left: 4px solid #72ACD6;
        border-radius: 8px;
        padding: clamp(4px, 1vh, 8px) clamp(6px, 1.5vw, 10px);
        margin-bottom: clamp(8px, 1.5vh, 12px);
        text-align: left;
        font-family: 'Instrument Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        flex-shrink: 0;
    }
    
    .payment-note i {
        color: #72ACD6;
        margin-right: clamp(6px, 1vw, 8px);
        font-size: clamp(10px, 1.5vw, 12px);
    }
    
    .payment-note small {
        color: #0D0C55;
        line-height: 1.4;
        font-size: clamp(9px, 1.3vw, 12px);
    }
    
    .qr-btn-paid {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        border: none;
        border-radius: 10px;
        padding: clamp(8px, 1.5vh, 12px) clamp(14px, 3vw, 20px);
        font-family: 'Montserrat', sans-serif;
        font-weight: 600;
        font-size: clamp(12px, 2vw, 15px);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: clamp(4px, 1vw, 8px);
        margin: 0 auto;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        flex-shrink: 0;
        width: 100%;
    }
    
    .qr-btn-paid:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        background: linear-gradient(135deg, #059669 0%, #10b981 100%);
    }
    
    .qr-btn-paid:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }
    
    /* Modal responsive - Mobile */
    @media (max-width: 576px) {
        .modal-dialog {
            margin: auto 5px;
            max-width: calc(100% - 10px);
            max-height: min(95vh, 100%);
            align-items: center;
        }
        
        .modal-content {
            max-height: min(95vh, 100%);
        }
        
        .qr-modal-content {
            max-height: min(95vh, 100%);
        }
        
        .deposit-modal-body {
            padding: clamp(12px, 2vh, 16px) clamp(10px, 2vw, 14px);
            overflow-y: auto;
        }
        
        .qr-modal-body {
            padding: clamp(8px, 1.5vh, 12px) clamp(10px, 2vw, 14px);
            overflow-y: auto;
            overflow-x: hidden;
            max-height: calc(95vh - 50px);
        }
        
        .qr-container img {
            max-width: min(140px, 35vw, 22vh);
            max-height: min(140px, 22vh);
        }
        
        .payment-info {
            margin-bottom: 12px;
        }
        
        .payment-info-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
            padding: 6px 10px;
            margin-bottom: 4px;
        }
        
        .payment-info-label {
            font-size: 11px;
            width: 100%;
            white-space: normal;
            margin-right: 0;
            min-width: auto;
            flex-shrink: 1;
        }
        
        .payment-info-value {
            font-size: 11px;
            word-break: break-word;
            width: 100%;
            text-align: left;
            flex: none;
        }
        
        .payment-info-amount {
            font-size: 14px;
        }
        
        .payment-info-content {
            font-size: 11px;
            padding: 2px 8px;
            display: inline-block;
            word-break: break-word;
            max-width: 100%;
        }
        
        .payment-note {
            padding: 8px 10px;
            font-size: 11px;
        }
        
        .payment-note small {
            font-size: 10px;
            line-height: 1.4;
        }
        
        .qr-btn-paid {
            padding: 12px 20px;
            font-size: 14px;
        }
        
        .promotion-input-group {
            flex-direction: column;
        }
        
        .check-promotion-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<?php $__env->stopSection(); ?>

<?php $__env->startSection('script'); ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('=== ACCUMULATED FUND PAGE LOADED ===');
    
    // Check Bootstrap loaded
    if (typeof bootstrap === 'undefined') {
        console.error('❌ Bootstrap not loaded');
        return;
    }
    console.log('✓ Bootstrap loaded');
    
    // Check all required elements
    const elements = {
        depositForm: document.getElementById('depositForm'),
        amountInput: document.getElementById('amountInput'),
        amountError: document.getElementById('amountError'),
        depositModal: document.getElementById('depositModal'),
        qrModal: document.getElementById('qrModal'),
        checkPromotionBtn: document.getElementById('checkPromotionBtn'),
        promotionCodeInput: document.getElementById('promotionCodeInput'),
        promotionInfo: document.getElementById('promotionInfo'),
        promotionSuccess: document.getElementById('promotionSuccess'),
        promotionError: document.getElementById('promotionError')
    };
    
    console.log('=== ELEMENTS CHECK ===');
    Object.keys(elements).forEach(key => {
        if (elements[key]) {
            console.log(`✓ ${key} found`);
        } else {
            console.error(`❌ ${key} NOT FOUND!`);
        }
    });
    
    var depositForm = elements.depositForm;
    var amountInput = elements.amountInput;
    var amountError = elements.amountError;
    var depositModal = new bootstrap.Modal(elements.depositModal, {
        backdrop: 'static',
        keyboard: false
    });
    var qrModal = new bootstrap.Modal(elements.qrModal, {
        backdrop: 'static',
        keyboard: false
    });

    // Amount validation
    function validateAmount(value) {
        const minAmount = 500000;
        if (!value || value < minAmount) {
            amountError.textContent = "<?php echo e(__('messages.accumulated_fund_ui.modal_amount_min_error')); ?>";
            amountError.classList.remove('d-none');
            amountInput.classList.add('is-invalid');
            return false;
        }
        amountError.classList.add('d-none');
        amountInput.classList.remove('is-invalid');
        return true;
    }

    // Format VND
    function formatVND(value) {
        if (!value) return '';
        return value.toString().replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }
    
    function unformatVND(value) {
        return value.replace(/\./g, '');
    }
    
    amountInput.addEventListener('input', function() {
        let raw = unformatVND(amountInput.value);
        if (raw.length > 9) raw = raw.slice(0, 9);
        amountInput.value = formatVND(raw);
        validateAmount(parseInt(raw, 10));
    });

    // Check promotion - Using addEventListener for better compatibility
    const checkPromotionBtn = document.getElementById('checkPromotionBtn');
    
    if (!checkPromotionBtn) {
        console.error('❌ checkPromotionBtn not found!');
        return;
    }
    
    console.log('✓ checkPromotionBtn found, attaching event listener');
    
    // Remove any existing listeners
    const newBtn = checkPromotionBtn.cloneNode(true);
    checkPromotionBtn.parentNode.replaceChild(newBtn, checkPromotionBtn);
    
    newBtn.addEventListener('click', async function(e) {
        e.preventDefault();
        e.stopPropagation();
        console.log('=== CHECK PROMOTION CLICKED ===');
        
        const code = document.getElementById('promotionCodeInput').value.trim().toUpperCase();
        console.log('Code entered:', code);
        
        if (!code) {
            alert('Vui lòng nhập mã khuyến mãi');
            return;
        }
        
        const amount = parseInt(unformatVND(amountInput.value), 10);
        console.log('Amount:', amount);
        
        if (!amount || amount < 500000) {
            alert(<?php echo json_encode(__('messages.accumulated_fund_ui.js_enter_valid_amount'), 15, 512) ?>);
            return;
        }
        
        // Disable button và hiển thị loading
        this.disabled = true;
        this.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${<?php echo json_encode(__('messages.accumulated_fund_ui.js_checking'), 15, 512) ?>}`;
        console.log('Button disabled, fetching...');
        
        try {
            const url = "<?php echo e(route('accumulated-fund.check-promotion')); ?>";
            console.log('Fetching URL:', url);
            
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
                },
                body: JSON.stringify({ code: code, amount: amount })
            });

            console.log('Response status:', res.status);
            const data = await res.json();
            console.log('=== RESPONSE DATA ===', data);
            
            // Hiển thị container promotion info
            const promotionInfo = document.getElementById('promotionInfo');
            const promotionSuccess = document.getElementById('promotionSuccess');
            const promotionError = document.getElementById('promotionError');
            
            console.log('Elements found:', {
                promotionInfo: !!promotionInfo,
                promotionSuccess: !!promotionSuccess,
                promotionError: !!promotionError
            });
            
            promotionInfo.classList.remove('d-none');
            console.log('promotionInfo now visible');
            
            if (data.valid) {
                // Khuyến mãi hợp lệ
                console.log('✓ Valid promotion');
                promotionError.classList.add('d-none');
                promotionSuccess.classList.remove('d-none');
                
                let message = data.description || data.message;
                if (data.bonus_amount && data.bonus_amount > 0) {
                    message = `<strong>✓ ${<?php echo json_encode(__('messages.accumulated_fund_ui.js_valid_promo'), 15, 512) ?>}</strong><br>${data.description}<br><strong>${<?php echo json_encode(__('messages.accumulated_fund_ui.js_you_will_receive'), 15, 512) ?>} ${Number(data.bonus_amount).toLocaleString('vi-VN')} VNĐ</strong>`;
                }
                
                promotionSuccess.innerHTML = `<i class="fas fa-check-circle"></i> ${message}`;
                console.log('Success message set:', message);
            } else {
                // Khuyến mãi không hợp lệ
                console.log('✗ Invalid promotion:', data.message);
                promotionSuccess.classList.add('d-none');
                promotionError.classList.remove('d-none');
                promotionError.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${data.message || <?php echo json_encode(__('messages.accumulated_fund_ui.js_invalid_promo'), 15, 512) ?>}`;
                console.log('Error message set');
            }
        } catch (error) {
            console.error('=== ERROR ===', error);
            const promotionInfo = document.getElementById('promotionInfo');
            const promotionSuccess = document.getElementById('promotionSuccess');
            const promotionError = document.getElementById('promotionError');
            
            promotionInfo.classList.remove('d-none');
            promotionSuccess.classList.add('d-none');
            promotionError.classList.remove('d-none');
            promotionError.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${<?php echo json_encode(__('messages.accumulated_fund_ui.js_error_prefix'), 15, 512) ?>} ${error.message}`;
        } finally {
            this.disabled = false;
            this.innerHTML = `<i class="fas fa-search"></i> ${<?php echo json_encode(__('messages.accumulated_fund_ui.modal_check'), 15, 512) ?>}`;
            console.log('Button re-enabled');
        }
    });
    
    console.log('✓ Event listener "click" đã được gắn vào checkPromotionBtn');

    // Submit deposit form
    depositForm.onsubmit = async function(e) {
        e.preventDefault();
        console.log('=== DEPOSIT FORM SUBMITTED ===');
        
        const amount = parseInt(unformatVND(amountInput.value), 10);
        console.log('Amount:', amount);
        
        if (!validateAmount(amount)) {
            console.log('❌ Amount validation failed');
            return;
        }

        const promotionCode = document.getElementById('promotionCodeInput').value.trim().toUpperCase() || null;
        console.log('Promotion code:', promotionCode || 'None');
        
        try {
        const res = await fetch("<?php echo e(route('accumulated-fund.process-deposit')); ?>", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
            },
                body: JSON.stringify({ amount: amount, promotion_code: promotionCode })
        });
        
        console.log('Response status:', res.status);
        const data = await res.json();
        console.log('=== PROCESS DEPOSIT RESPONSE ===', data);
        
        if (data.success) {
            console.log('✓ Deposit request successful');
            window.tempPaymentData = {
                    amount: amount,
                temp_transaction_code: data.temp_transaction_code,
                promotion_code: promotionCode
            };
            console.log('Temp payment data saved:', window.tempPaymentData);
            
                document.getElementById('paymentContent').textContent = data.qr_data?.content || data.temp_transaction_code;
                
                if (data.qr_data) {
                    const qrImg = document.createElement('img');
                    qrImg.src = data.qr_data.qr_url;
                    qrImg.alt = <?php echo json_encode(__('messages.accumulated_fund_ui.modal_payment_info_title'), 15, 512) ?>;
                    qrImg.style.maxWidth = '250px';
                    qrImg.style.height = 'auto';
                    
                    qrImg.onerror = function() {
                        document.getElementById('qrContainer').innerHTML = `<div class="alert alert-warning">${<?php echo json_encode(__('messages.accumulated_fund_ui.js_qr_load_failed'), 15, 512) ?>}</div>`;
                    };
                    
                    document.getElementById('qrContainer').innerHTML = '';
                    document.getElementById('qrContainer').appendChild(qrImg);
                    document.getElementById('bankName').textContent = data.qr_data.bank_name;
                    document.getElementById('accountHolder').textContent = data.qr_data.account_holder || '';
                    document.getElementById('accountNumber').textContent = data.qr_data.account_number;
                    document.getElementById('amount').textContent = data.qr_data.amount || '';
                }
            
            // Set flag để KHÔNG hiển thị confirm dialog khi đóng modal
            console.log('✓ Đóng depositModal và mở qrModal');
            isConfirmedClose = true;
            depositModal.hide();
            qrModal.show();

                // Tự động polling trạng thái giao dịch để hiển thị "thanh toán thành công"
                startDepositStatusPolling();
        } else {
                console.log('❌ Deposit request failed:', data.message);
                alert(data.message || <?php echo json_encode(__('messages.accumulated_fund_ui.js_generic_error'), 15, 512) ?>);
            }
        } catch (error) {
            console.error('=== SUBMIT FORM ERROR ===', error);
            alert(<?php echo json_encode(__('messages.accumulated_fund_ui.js_error_prefix'), 15, 512) ?> + ' ' + error.message);
        }
    };

    // Confirm payment
    document.getElementById('paidBtn').onclick = async function() {
        if (!window.tempPaymentData) {
            alert(<?php echo json_encode(__('messages.accumulated_fund_ui.js_no_payment_info'), 15, 512) ?>);
            return;
        }
        
        this.textContent = <?php echo json_encode(__('messages.accumulated_fund_ui.js_processing'), 15, 512) ?>;
        this.disabled = true;
        
        try {
            const res = await fetch("<?php echo e(route('accumulated-fund.confirm-payment')); ?>", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
                },
                body: JSON.stringify(window.tempPaymentData)
            });
            
            const data = await res.json();
            if (data.success) {
                alert(<?php echo json_encode(__('messages.success.accumulated_fund_transaction_created_pending'), 15, 512) ?>);
                delete window.tempPaymentData;
                window.location.reload();
            } else {
                alert(data.message || <?php echo json_encode(__('messages.accumulated_fund_ui.js_generic_error'), 15, 512) ?>);
            }
        } catch (error) {
            console.error('Error:', error);
            alert(<?php echo json_encode(__('messages.accumulated_fund_ui.js_generic_error'), 15, 512) ?>);
        } finally {
            this.textContent = <?php echo json_encode(__('messages.accumulated_fund_ui.payment_mark_paid'), 15, 512) ?>;
            this.disabled = false;
        }
    };

    // === Polling trạng thái nạp quỹ (webhook SePay tự duyệt) ===
    let depositPollTimer = null;
    let pollingStartedAt = null;
    let depositPollCount = 0;

    function stopDepositStatusPolling() {
        if (depositPollTimer) {
            clearInterval(depositPollTimer);
            depositPollTimer = null;
        }
        pollingStartedAt = null;
        depositPollCount = 0;
    }

    function showDepositConfirmedOverlay() {
        const depositSuccessTitle = <?php echo json_encode(__('messages.accumulated_fund_ui.deposit_success_title'), 15, 512) ?>;
        const depositSuccessSub = <?php echo json_encode(__('messages.accumulated_fund_ui.deposit_success_sub'), 15, 512) ?>;
        const depositSuccessUpdating = <?php echo json_encode(__('messages.accumulated_fund_ui.deposit_success_updating'), 15, 512) ?>;

        const style = document.createElement('style');
        style.textContent =
            '@keyframes psOverlayFadeIn{from{opacity:0}to{opacity:1}}' +
            '@keyframes psCardSlideUp{from{opacity:0;transform:translateY(30px) scale(0.95)}to{opacity:1;transform:translateY(0) scale(1)}}' +
            '@keyframes psCheckDraw{0%{stroke-dashoffset:100}100%{stroke-dashoffset:0}}' +
            '@keyframes psCirclePop{0%{transform:scale(0)}60%{transform:scale(1.15)}100%{transform:scale(1)}}' +
            '@keyframes psProgressBar{from{width:0}to{width:100%}}' +
            '.ps-overlay{position:fixed;inset:0;background:rgba(15,23,42,0.65);backdrop-filter:blur(4px);z-index:99999;display:flex;align-items:center;justify-content:center;animation:psOverlayFadeIn .3s ease}' +
            '.ps-card{background:#fff;border-radius:20px;padding:44px 40px 36px;text-align:center;max-width:360px;width:90%;box-shadow:0 24px 60px rgba(0,0,0,0.18);animation:psCardSlideUp .4s cubic-bezier(.34,1.56,.64,1) .1s both}' +
            '.ps-icon-wrap{width:88px;height:88px;border-radius:50%;background:linear-gradient(135deg,#22c55e,#16a34a);margin:0 auto 20px;display:flex;align-items:center;justify-content:center;box-shadow:0 8px 24px rgba(34,197,94,.35);animation:psCirclePop .5s cubic-bezier(.34,1.56,.64,1) .2s both}' +
            '.ps-checkmark{width:40px;height:40px;stroke:#fff;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:100;stroke-dashoffset:100;animation:psCheckDraw .5s ease .55s forwards}' +
            '.ps-title{font-size:22px;font-weight:700;color:#15803d;margin:0 0 8px}' +
            '.ps-sub{font-size:14px;color:#64748b;margin:0 0 24px;line-height:1.6}' +
            '.ps-progress-track{height:4px;background:#e2e8f0;border-radius:99px;overflow:hidden;margin-bottom:10px}' +
            '.ps-progress-bar{height:100%;background:linear-gradient(90deg,#22c55e,#16a34a);border-radius:99px;animation:psProgressBar 2s linear forwards}' +
            '.ps-redirect-note{font-size:12px;color:#94a3b8}';
        document.head.appendChild(style);

        const overlay = document.createElement('div');
        overlay.className = 'ps-overlay';
        overlay.innerHTML =
            '<div class="ps-card">' +
                '<div class="ps-icon-wrap">' +
                    '<svg class="ps-checkmark" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>' +
                '</div>' +
                '<p class="ps-title">' + depositSuccessTitle + '</p>' +
                '<p class="ps-sub">' + depositSuccessSub + '</p>' +
                '<div class="ps-progress-track"><div class="ps-progress-bar"></div></div>' +
                '<p class="ps-redirect-note">' + depositSuccessUpdating + '</p>' +
            '</div>';
        document.body.appendChild(overlay);

        setTimeout(function () {
            delete window.tempPaymentData;
            window.location.reload();
        }, 2200);
    }

    async function pollDepositStatusOnce() {
        if (!window.tempPaymentData) return;

        // Stop polling sau ~12 phút để tránh chạy mãi (giống trang thanh toán đơn hàng)
        depositPollCount++;
        if (depositPollCount > 144) {
            stopDepositStatusPolling();
            return;
        }

        try {
            const res = await fetch("<?php echo e(route('accumulated-fund.check-deposit-status')); ?>", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
                },
                body: JSON.stringify({
                    amount: window.tempPaymentData.amount,
                    temp_transaction_code: window.tempPaymentData.temp_transaction_code
                })
            });

            const data = await res.json();
            if (data && data.confirmed) {
                stopDepositStatusPolling();
                showDepositConfirmedOverlay();
                return;
            }

            if (data && data.found && data.status && data.status !== 'pending' && data.status !== 'completed') {
                // cancelled/failed...
                stopDepositStatusPolling();
                alert(<?php echo json_encode(__('messages.accumulated_fund_ui.js_generic_error'), 15, 512) ?> + ' (' + data.status + ')');
            }
        } catch (e) {
            // im lặng để tiếp tục polling
            console.warn('Poll deposit status failed', e);
        }
    }

    function startDepositStatusPolling() {
        if (depositPollTimer) return; // tránh tạo nhiều timer
        pollingStartedAt = Date.now();
        // Bắt đầu polling sau 10 giây (giống trang thanh toán đơn hàng)
        setTimeout(function () {
            depositPollTimer = setInterval(pollDepositStatusOnce, 5000);
        }, 10000);
    }

    // Khi đóng qrModal thì dừng polling
    document.getElementById('qrModal').addEventListener('hidden.bs.modal', function() {
        stopDepositStatusPolling();
    });

    // Close modals - Xử lý sự kiện trước khi đóng
    var isConfirmedClose = false;
    
    document.getElementById('depositModal').addEventListener('hide.bs.modal', function(e) {
        if (!isConfirmedClose) {
            e.preventDefault();
            if (confirm(<?php echo json_encode(__('messages.accumulated_fund_ui.js_close_confirm'), 15, 512) ?>)) {
                isConfirmedClose = true;
                depositForm.reset();
                amountInput.value = '';
                document.getElementById('promotionCodeInput').value = '';
                document.getElementById('promotionInfo').classList.add('d-none');
                amountError.classList.add('d-none');
                amountInput.classList.remove('is-invalid');
                delete window.tempPaymentData;
                depositModal.hide();
            }
        } else {
            isConfirmedClose = false;
        }
    });

    document.getElementById('qrModal').addEventListener('hide.bs.modal', function(e) {
        if (!isConfirmedClose) {
            e.preventDefault();
            if (confirm(<?php echo json_encode(__('messages.accumulated_fund_ui.js_close_confirm'), 15, 512) ?>)) {
                isConfirmedClose = true;
                delete window.tempPaymentData;
                qrModal.hide();
            }
        } else {
            isConfirmedClose = false;
        }
    });
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('frontend.homepage.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\phusa\resources\views/accumulated-fund/index.blade.php ENDPATH**/ ?>
<!-- Shipping Modal -->
<div class="modal fade" id="shippingModal" tabindex="-1" role="dialog" aria-labelledby="shippingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="shippingModalLabel"><?php echo e(__('order.backend.js.shipping_modal_title')); ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="shippingForm">
                    <div class="form-group">
                        <label for="orderCode"><?php echo e(__('order.backend.js.shipping_order_code')); ?></label>
                        <input type="text" class="form-control" id="orderCode" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="shippingCompany"><?php echo e(__('order.backend.js.shipping_company_label')); ?> <span class="text-danger">*</span></label>
                        <select class="form-control" id="shippingCompany" required>
                            <option value=""><?php echo e(__('order.backend.js.shipping_company_placeholder')); ?></option>
                            <option value="247 Express">247 Express</option>
                            <option value="VN Post">VN Post</option>
                            <option value="Giao Hàng Nhanh"><?php echo e(__('order.backend.js.shipping_company_ghn')); ?></option>
                            <option value="J&T Express">J&T Express</option>
                            <option value="Viettel Post">Viettel Post</option>
                            <option value="EMS">EMS</option>
                            <option value="DHL">DHL</option>
                            <option value="FedEx">FedEx</option>
                            <option value="Khác"><?php echo e(__('order.backend.js.shipping_company_other')); ?></option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="trackingCode"><?php echo e(__('order.backend.js.shipping_tracking_code_label')); ?> <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="trackingCode" required>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" id="generateTrackingBtn">
                                    <i class="fa fa-refresh"></i> <?php echo e(__('order.backend.js.shipping_generate_code')); ?>

                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="shippingNote"><?php echo e(__('order.backend.js.shipping_note_label')); ?></label>
                        <textarea class="form-control" id="shippingNote" rows="2" placeholder="<?php echo e(__('order.backend.js.shipping_note_placeholder')); ?>"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo e(__('order.backend.js.shipping_btn_cancel')); ?></button>
                <button type="button" class="btn btn-primary" id="updateShippingBtn">
                    <i class="fa fa-truck"></i> <?php echo e(__('order.backend.js.shipping_btn_update')); ?>

                </button>
            </div>
        </div>
    </div>
</div>

<style>
#shippingModal .modal-dialog {
    max-width: 500px;
}

#shippingModal .modal-header {
    padding: 15px 20px;
    border-bottom: 1px solid #dee2e6;
}

#shippingModal .modal-title {
    font-size: 16px;
    font-weight: 600;
    color: #495057;
}

#shippingModal .modal-body {
    padding: 20px;
}

#shippingModal .modal-footer {
    padding: 15px 20px;
    border-top: 1px solid #dee2e6;
}

#shippingModal .form-group {
    margin-bottom: 15px;
}

#shippingModal .form-group label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 6px;
    font-size: 13px;
}

#shippingModal .form-control {
    border: 1px solid #ced4da;
    border-radius: 4px;
    padding: 8px 12px;
    font-size: 13px;
    height: auto;
}

#shippingModal .form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.15rem rgba(0, 123, 255, 0.25);
}

#shippingModal .input-group .btn {
    border-color: #ced4da;
    color: #6c757d;
    padding: 8px 12px;
    font-size: 12px;
}

#shippingModal .input-group .btn:hover {
    background-color: #e9ecef;
    border-color: #adb5bd;
}

#shippingModal .btn {
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 500;
    border-radius: 4px;
}

#shippingModal .btn-primary {
    background-color: #007bff;
    border-color: #007bff;
}

#shippingModal .btn-primary:hover {
    background-color: #0056b3;
    border-color: #004085;
}

#shippingModal .btn-secondary {
    background-color: #6c757d;
    border-color: #6c757d;
}

#shippingModal .btn-secondary:hover {
    background-color: #545b62;
    border-color: #4e555b;
}

#shippingModal .text-danger {
    color: #dc3545 !important;
}

#shippingModal .input-group-append .btn {
    border-left: 0;
}

#shippingModal textarea.form-control {
    resize: vertical;
    min-height: 60px;
}
</style><?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/order/component/shipping-modal.blade.php ENDPATH**/ ?>
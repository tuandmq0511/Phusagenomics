<!-- Document Modal -->
<div class="modal fade" id="documentModal" tabindex="-1" role="dialog" aria-labelledby="documentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="documentModalLabel"><?php echo e(__('order.backend.js.po_add_doc_link')); ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Document Input Row -->
                <div class="document-input-row">
                    <div class="document-type-label">
                        <span class="document-type-text"><?php echo e(__('order.backend.js.po_document_link_label')); ?></span>
                    </div>
                    <div class="document-link-input">
                        <form id="documentLinkForm">
                            <div class="form-group">
                                <input type="url" class="form-control" id="documentLink" placeholder="<?php echo e(__('order.backend.js.po_enter_doc_link')); ?>" required>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="saveDocumentBtn">
                    <?php echo e(__('order.backend.js.po_add_link_btn')); ?>

                </button>
            </div>
        </div>
    </div>
</div>

<style>
#documentModal .modal-dialog {
    max-width: 500px;
}

#documentModal .modal-header {
    padding: 15px 20px;
    border-bottom: 1px solid #dee2e6;
}

#documentModal .modal-title {
    font-size: 16px;
    font-weight: 600;
    color: #495057;
}

#documentModal .modal-body {
    padding: 20px;
}

#documentModal .modal-footer {
    padding: 15px 20px;
    border-top: 1px solid #dee2e6;
    display: flex;
    align-items: center;
    justify-content: flex-end;
}

/* Document input row - horizontal layout */
#documentModal .document-input-row {
    display: flex;
    gap: 0;
    margin-bottom: 20px;
}

/* Document type label styling */
#documentModal .document-type-label {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 4px 0 0 4px;
    padding: 12px 16px;
    flex: 0 0 auto;
    min-width: 120px;
    height: 48px;
    display: flex;
    align-items: center;
}

#documentModal .document-type-text {
    color: #495057;
    font-weight: 500;
    font-size: 14px;
    margin: 0;
}

/* Document link input styling */
#documentModal .document-link-input {
    flex: 1;
}

#documentModal .document-link-input .form-control {
    border-radius: 0 4px 4px 0;
    border-left: none;
}

/* Form styling */
#documentModal .form-group {
    margin-bottom: 0;
}

#documentModal .form-control {
    border: 1px solid #ced4da;
    border-radius: 4px;
    padding: 12px 16px;
    font-size: 14px;
    height: 48px;
}

#documentModal .form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.15rem rgba(0, 123, 255, 0.25);
}

#documentModal .btn {
    padding: 10px 20px;
    font-size: 14px;
    font-weight: 500;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
}

#documentModal .btn-primary {
    background-color: #007bff;
    border-color: #007bff;
}

#documentModal .btn-primary:hover {
    background-color: #0056b3;
    border-color: #004085;
}

/* Alert styling */
#documentModal .alert {
    padding: 12px 16px;
    margin-bottom: 15px;
    border-radius: 4px;
    font-size: 13px;
}

#documentModal .alert-info {
    background-color: #d1ecf1;
    border-color: #bee5eb;
    color: #0c5460;
}

/* Notification animation */
@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
</style>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/order/component/document-modal.blade.php ENDPATH**/ ?>
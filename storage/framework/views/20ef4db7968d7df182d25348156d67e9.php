<!-- Purchase Order Modal -->
<div class="modal fade" id="poModal" tabindex="-1" role="dialog" aria-labelledby="poModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="poModalLabel">Purchase Order <span id="poCode"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="poModalContent">
                    <div class="text-center">
                        <i class="fa fa-spinner fa-spin fa-2x"></i>
                        <p>Đang tải dữ liệu...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.po-modal-content {
    background: #f8f9fa;
    border-radius: 6px;
    padding: 15px;
}

.po-section {
    background: white;
    border-radius: 4px;
    padding: 15px;
    margin-bottom: 15px;
    border: 1px solid #e9ecef;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
}

.po-section h6 {
    color: #495057;
    font-weight: 600;
    margin-bottom: 12px;
    border-bottom: 1px solid #dee2e6;
    padding-bottom: 6px;
    font-size: 14px;
}

.po-info-row {
    display: flex;
    margin-bottom: 8px;
    align-items: flex-start;
}

.po-info-label {
    font-weight: 600;
    min-width: 120px;
    color: #6c757d;
    font-size: 13px;
}

.po-info-value {
    flex: 1;
    color: #495057;
    font-size: 13px;
}

.po-buttons {
    display: flex;
    gap: 8px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

.po-btn {
    padding: 8px 16px;
    border: 1px solid #007bff;
    background: white;
    color: #007bff;
    border-radius: 4px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.po-btn:hover {
    background: #007bff;
    color: white;
    text-decoration: none;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,123,255,0.3);
}

.po-btn i {
    font-size: 12px;
}

/* Tài liệu đính kèm */
.po-document-info {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
}

.po-document-link {
    color: #007bff;
    text-decoration: none;
    font-size: 13px;
    word-break: break-all;
    flex: 1;
    min-width: 200px;
}

.po-document-link:hover {
    color: #0056b3;
    text-decoration: underline;
}

.po-document-link i {
    margin-right: 5px;
    font-size: 11px;
}

.po-document-actions {
    display: flex;
    gap: 5px;
    flex-shrink: 0;
}

.po-document-actions .btn {
    font-size: 12px;
    padding: 4px 8px;
    border-radius: 3px;
}

.po-document-actions .btn i {
    font-size: 10px;
    margin-right: 3px;
}

.po-status {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 3px;
    font-size: 11px;
    font-weight: 500;
}

.po-status-new {
    background: #3b82f6;
    color: white;
    border: 1px solid #2563eb;
}

.po-status-awaiting-payment {
    background: #9b59b6;
    color: white;
    border: 1px solid #8e44ad;
}

.po-status-processing {
    background: #f39c12;
    color: white;
    border: 1px solid #e67e22;
}

.po-status-shipping {
    background: #2ecc71;
    color: white;
    border: 1px solid #27ae60;
}

.po-status-completed {
    background: #27ae60;
    color: white;
    border: 1px solid #229954;
}

.po-status-cancelled {
    background: #e74c3c;
    color: white;
    border: 1px solid #c0392b;
}

.po-product-info {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.po-product-name {
    font-weight: 600;
    color: #495057;
    font-size: 13px;
}

.po-product-icons {
    display: flex;
    gap: 6px;
}

.po-icon {
    width: 20px;
    height: 20px;
    border-radius: 3px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 10px;
    cursor: pointer;
    transition: all 0.2s;
}

.po-icon:hover {
    transform: scale(1.1);
}

.po-icon-list {
    background: #007bff;
}

.po-icon-excel {
    background: #28a745;
}

/* Layout cho 2 cột ngang */
.po-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-top: 15px;
}

.po-layout .po-section {
    margin-bottom: 0;
}

/* Responsive */
@media (max-width: 768px) {
    .po-layout {
        grid-template-columns: 1fr;
    }
    
    .po-layout .po-section {
        margin-bottom: 15px;
    }
}

/* Company info styling */
.po-company-info {
    background: #f8f9fa;
    padding: 12px;
    border-radius: 4px;
    margin-bottom: 12px;
    border-left: 3px solid #007bff;
}

.po-company-name {
    font-weight: 700;
    color: #495057;
    font-size: 14px;
    margin-bottom: 6px;
}

.po-company-details {
    font-size: 12px;
    color: #6c757d;
    line-height: 1.4;
}

/* Product detail styling */
.po-product-detail {
    background: #f8f9fa;
    padding: 12px;
    border-radius: 4px;
    margin-top: 8px;
}

.po-price-info {
    font-size: 13px;
    font-weight: 600;
    color: #495057;
}

.po-total-amount {
    font-size: 15px;
    font-weight: 700;
    color: #dc3545;
}

/* Product detail and export buttons for oligo products */
.po-product-info {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.po-product-name {
    font-weight: 600;
    color: #495057;
    font-size: 13px;
}

.po-product-icons {
    display: flex;
    gap: 6px;
}

.po-icon {
    width: 24px;
    height: 24px;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
}

.po-icon:hover {
    transform: scale(1.1);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.po-icon-list {
    background: #007bff;
}

.po-icon-list:hover {
    background: #0056b3;
}

.po-icon-excel {
    background: #28a745;
}

.po-icon-excel:hover {
    background: #1e7e34;
}
</style>

<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/order/component/po-modal.blade.php ENDPATH**/ ?>
<div class="panel-voucher">
    <!-- Phần nhập mã giảm giá -->
    <div class="voucher-input-section">
        <div class="voucher-form">
            <button type="button" class="apply-voucher-btn" id="apply-voucher-btn">{{ __('messages.common.apply') }}</button>
            <input 
                type="text" 
                placeholder="{{ __('messages.cart.voucher_placeholder') }}" 
                name="voucher" 
                value="{{ old('voucher') }}" 
                id="voucher-input"
                class="voucher-input"
            >
        </div>
    </div>
    
    <!-- Phần hiển thị voucher hấp dẫn -->
    <div class="voucher-list-section">
        <h3 class="voucher-section-title">{{ __('messages.cart.available_vouchers') }}</h3>
        <div class="voucher-list" id="voucher-list">
            @if(isset($availableVouchers) && count($availableVouchers) > 0)
                @foreach($availableVouchers as $voucher)
                <div class="voucher-item" data-voucher-code="{{ $voucher->code }}">
                    <div class="voucher-discount">
                        @if($voucher->discountType == 'percentage' || $voucher->discountType == 'percent')
                            {{ $voucher->discountValue }}%
                        @else
                            {{ number_format($voucher->discountValue) }}đ
                        @endif
                    </div>
                    <div class="voucher-info">
                        <div class="voucher-code">{{ $voucher->code }}</div>
                        <div class="voucher-description">{{ $voucher->name }}</div>
                        @if($voucher->usage_limit > 0)
                            <div class="voucher-remaining">{{ __('messages.cart.remaining_voucher') }} {{ $voucher->usage_limit - $voucher->used_count }}</div>
                        @endif
                    </div>
                    <div class="voucher-arrow">→</div>
                </div>
                @endforeach
            @else
                <div class="no-vouchers">
                    <p>{{ __('messages.cart.no_available_voucher') }}</p>
                </div>
            @endif
        </div>
    </div>
</div>

<style>
.panel-voucher {
    margin: 15px 0;
    padding: 15px;
    background-color: #f8f9fa;
    border-radius: 6px;
    border: 1px solid #dee2e6;
}

.voucher-input-section {
    margin-bottom: 15px;
}

.voucher-form {
    display: flex;
    gap: 8px;
    align-items: center;
    width: 100%;
    position: relative;
    flex-direction: row-reverse;
}

.voucher-input {
    flex: 1;
    padding: 12px 16px;
    border: 1px solid #ced4da;
    border-radius: 6px;
    font-size: 14px;
    min-width: 200px;
    max-width: calc(100% - 108px);
    width: auto;
}

.apply-voucher-btn {
    padding: 12px 24px;
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    white-space: nowrap;
    flex-shrink: 0;
    min-width: 100px;
    z-index: 10;
    position: relative;
}

.apply-voucher-btn:hover {
    background-color: #0056b3;
}

.voucher-section-title {
    font-size: 14px;
    font-weight: 600;
    color: #333;
    margin-bottom: 12px;
}

.voucher-list {
    display: flex;
    flex-direction: row;
    flex-wrap: wrap;
    gap: 8px;
}

.voucher-item {
    display: flex;
    align-items: center;
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    padding: 8px 10px;
    cursor: pointer;
    flex: 1;
    min-width: 180px;
    max-width: 250px;
}

.voucher-item:hover {
    border-color: #007bff;
}

.voucher-item.selected {
    border-color: #28a745;
    background-color: #f8fff9;
}

.voucher-discount {
    background: #ff4757;
    color: white;
    padding: 3px 6px;
    border-radius: 3px;
    font-weight: bold;
    font-size: 10px;
    min-width: 40px;
    text-align: center;
    margin-right: 8px;
}

.voucher-info {
    flex: 1;
}

.voucher-code {
    font-weight: 600;
    color: #333;
    font-size: 11px;
    margin-bottom: 1px;
}

.voucher-description {
    color: #666;
    font-size: 10px;
    line-height: 1.2;
}

.voucher-remaining {
    color: #28a745;
    font-size: 9px;
    margin-top: 1px;
}

.voucher-arrow {
    color: #ccc;
    font-size: 12px;
    margin-left: 4px;
}

.no-vouchers {
    text-align: center;
    padding: 15px;
    color: #6c757d;
    font-style: italic;
    font-size: 12px;
}

.voucher-success {
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
    padding: 8px 12px;
    border-radius: 4px;
    margin-top: 8px;
    font-size: 12px;
}

.voucher-error {
    background-color: #f8d7da;
    border: 1px solid #f5c6cb;
    color: #721c24;
    padding: 8px 12px;
    border-radius: 4px;
    margin-top: 8px;
    font-size: 12px;
}

/* Responsive cho mobile */
@media (max-width: 768px) {
    .voucher-form {
        flex-direction: column;
        gap: 0px;
    }
    
    .voucher-input {
        width: 100% !important;
        max-width: 100% !important;
        min-width: auto !important;
    }
    
    .apply-voucher-btn {
        width: 100%;
    }
    
    .voucher-list {
        flex-direction: column;
    }
    
    .voucher-item {
        flex-direction: row;
        min-width: auto;
        max-width: none;
        padding: 6px 8px;
    }
    
    .voucher-discount {
        padding: 2px 4px;
        font-size: 9px;
        min-width: 35px;
        margin-right: 6px;
    }
    
    .voucher-code {
        font-size: 10px;
    }
    
    .voucher-description {
        font-size: 9px;
    }
    
    .voucher-remaining {
        font-size: 8px;
    }
    
    .voucher-arrow {
        font-size: 10px;
        margin-left: 3px;
    }
}

/* Responsive cho desktop nhỏ */
@media (max-width: 1200px) and (min-width: 1025px) {
    .voucher-input {
        min-width: 250px;
        max-width: calc(100% - 108px);
    }
}

/* Responsive cho tablet */
@media (max-width: 1024px) and (min-width: 769px) {
    .voucher-input {
        min-width: 200px;
        max-width: calc(100% - 108px);
    }
    
    .voucher-item {
        min-width: 160px;
        max-width: 220px;
        padding: 7px 9px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const voucherInput = document.getElementById('voucher-input');
    const applyBtn = document.getElementById('apply-voucher-btn');
    const voucherList = document.getElementById('voucher-list');
    
    console.log('Voucher Input:', voucherInput);
    console.log('Apply Button:', applyBtn);
    
    // Xử lý click vào voucher item
    const voucherItems = document.querySelectorAll('.voucher-item');
    voucherItems.forEach(function(item) {
        item.addEventListener('click', function() {
            // Bỏ chọn tất cả
            voucherItems.forEach(v => v.classList.remove('selected'));
            // Chọn item hiện tại
            this.classList.add('selected');
            
            // Lấy mã voucher và điền vào input
            const voucherCode = this.getAttribute('data-voucher-code');
            if (voucherCode) {
                voucherInput.value = voucherCode;
            }
        });
    });
    
    // Xử lý nút áp dụng
    if (applyBtn) {
        applyBtn.addEventListener('click', function() {
            const voucherCode = voucherInput.value.trim();
            if (!voucherCode) {
                alert('{{ __("messages.error.voucher_code_required") }}');
                return;
            }
            
            // Gọi API để áp dụng voucher
            applyVoucher(voucherCode);
        });
    }
    
    // Xử lý Enter trong input
    if (voucherInput) {
        voucherInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (applyBtn) {
                    applyBtn.click();
                }
            }
        });
    }
    
    function applyVoucher(code) {
        // Hiển thị loading
        applyBtn.disabled = true;
        applyBtn.textContent = '{{ __("messages.common.processing") }}';
        
        // Lấy CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        console.log('CSRF Token element:', csrfToken);
        if (!csrfToken) {
            alert('{{ __("messages.error.csrf_token_not_found") }}');
            return;
        }
        console.log('CSRF Token value:', csrfToken.getAttribute('content'));
        
        // Gọi API áp dụng voucher
        fetch('{{ route("cart.apply-voucher") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                voucher_code: code
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                // Reload trang để cập nhật tổng tiền
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                alert(data.message);
            }
        })
        .catch(error => {
            alert('{{ __("messages.error.voucher_apply_error") }}');
        })
        .finally(() => {
            applyBtn.disabled = false;
            applyBtn.textContent = '{{ __("messages.common.apply") }}';
        });
    }
});
</script>
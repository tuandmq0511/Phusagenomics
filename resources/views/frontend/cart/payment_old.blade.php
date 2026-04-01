@extends('frontend.homepage.layout')
@section('content')
<div class="payment-page main-content">
    <style>
        .payment-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .payment-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .payment-header h1 {
            font-size: 28px;
            color: #2f5acf;
            margin-bottom: 10px;
        }
        
        .payment-header p {
            color: #666;
            font-size: 16px;
        }
        
        .payment-box {
            background: white;
            border: 2px solid #2f5acf;
            border-radius: 12px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .payment-section {
            margin-bottom: 30px;
        }
        
        .payment-section h3 {
            font-size: 18px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .order-info-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            border-radius: 8px;
            color: white;
        }
        
        .info-row-summary {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .info-row-summary:last-child {
            border-bottom: none;
        }
        
        .info-label-summary {
            font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
        }
        
        .info-value-summary {
            color: white;
            font-weight: 500;
        }
        
        .customer-info,
        .order-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
        }
        
        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            flex: 0 0 150px;
            font-weight: 600;
            color: #555;
        }
        
        .info-value {
            flex: 1;
            color: #333;
        }
        
        .order-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        
        .order-table thead {
            background: #2f5acf;
            color: white;
        }
        
        .order-table th {
            padding: 12px;
            font-weight: 600;
        }
        
        .order-table tbody tr {
            border-bottom: 1px solid #e0e0e0;
        }
        
        .order-table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .order-table td {
            padding: 12px;
        }
        
        .order-table tfoot {
            background: #f8f9fa;
        }
        
        .order-table tfoot td {
            padding: 10px 12px;
        }
        
        .order-table .summary-row-table {
            border-top: 1px solid #ddd;
        }
        
        .order-table .total-row {
            background: #fff3cd;
            border-top: 2px solid #f39c12;
        }
        
        .payment-summary {
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            border: 2px solid #2f5acf;
        }
        
        .summary-row-detail {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
            font-size: 15px;
        }
        
        .summary-row-detail:last-child {
            border-bottom: none;
        }
        
        .summary-row-detail.discount {
            color: #28a745;
        }
        
        .summary-row-detail.total-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            margin: 10px -20px -20px -20px;
            border-radius: 0 0 6px 6px;
            font-size: 18px;
            font-weight: 700;
        }
        
        .qr-code-container {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .qr-code-container img {
            max-width: 300px;
            height: auto;
            border: 4px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .transfer-info {
            background: #fff3cd;
            padding: 25px;
            border-radius: 8px;
            border-left: 4px solid #f39c12;
        }
        
        .transfer-info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }
        
        .transfer-info-row:last-child {
            border-bottom: none;
        }
        
        .transfer-info-label {
            font-weight: 600;
            color: #333;
        }
        
        .transfer-info-value {
            color: #2f5acf;
            font-weight: 700;
            font-size: 16px;
        }
        
        .transfer-info-value.amount {
            font-size: 20px;
            color: #e74c3c;
        }
        
        .copy-btn {
            background: #2f5acf;
            color: white;
            border: none;
            padding: 4px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin-left: 8px;
        }
        
        .copy-btn:hover {
            background: #1e4bb8;
        }
        
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #f39c12;
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 4px;
        }
        
        .warning-box h4 {
            color: #856404;
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        .warning-box ul {
            margin: 10px 0;
            padding-left: 20px;
            color: #856404;
        }
        
        .warning-box ul li {
            margin-bottom: 8px;
        }
        
        .order-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .order-summary h4 {
            font-size: 16px;
            margin-bottom: 15px;
            color: #333;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
        }
        
        .summary-row.total {
            border-top: 2px solid #ddd;
            margin-top: 10px;
            padding-top: 10px;
            font-weight: 700;
            font-size: 18px;
            color: #e74c3c;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn-confirm {
            flex: 1;
            background: #28a745;
            color: white;
            border: none;
            padding: 16px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-confirm:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
        }
        
        .btn-cancel {
            flex: 1;
            background: #dc3545;
            color: white;
            border: none;
            padding: 16px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-cancel:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
        }
        
        .loading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .loading.active {
            display: flex;
        }
        
        .loading-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            text-align: center;
        }
        
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #2f5acf;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
    
    <div class="payment-container">
        <div class="payment-header">
            <h1>🏦 Thanh Toán Chuyển Khoản</h1>
            <p>Vui lòng quét mã QR hoặc chuyển khoản theo thông tin bên dưới</p>
        </div>
        
        <div class="payment-box">
            <!-- Order Info Summary -->
            <div class="payment-section">
                <h3>📋 Thông tin đơn hàng</h3>
                <div class="order-info-summary">
                    <div class="info-row-summary">
                        <span class="info-label-summary">Mã đơn hàng:</span>
                        <span class="info-value-summary"><strong style="color: #2f5acf;">#{{ $orderInfo['code'] }}</strong></span>
                    </div>
                    <div class="info-row-summary">
                        <span class="info-label-summary">Thời gian đặt:</span>
                        <span class="info-value-summary">{{ $orderInfo['created_at'] }}</span>
                    </div>
                    <div class="info-row-summary">
                        <span class="info-label-summary">Phương thức thanh toán:</span>
                        <span class="info-value-summary"><strong style="color: #f39c12;">{{ $orderInfo['method_name'] }}</strong></span>
                    </div>
                    @if(!empty($promotionInfo['code']))
                    <div class="info-row-summary">
                        <span class="info-label-summary">Mã giảm giá:</span>
                        <span class="info-value-summary"><strong style="color: #28a745;">{{ $promotionInfo['code'] }}</strong> 
                            @if(!empty($promotionInfo['name']))
                                ({{ $promotionInfo['name'] }})
                            @endif
                        </span>
                    </div>
                    @endif
                </div>
            </div>
            
            <!-- Customer Info Section -->
            <div class="payment-section">
                <h3>👤 Thông tin người đặt hàng</h3>
                <div class="customer-info">
                    <div class="info-row">
                        <span class="info-label">Họ và tên:</span>
                        <span class="info-value">{{ $customerInfo['fullname'] ?? 'N/A' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value">{{ $customerInfo['email'] ?? 'N/A' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Số điện thoại:</span>
                        <span class="info-value">{{ $customerInfo['phone'] ?? 'N/A' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Địa chỉ:</span>
                        <span class="info-value">
                            {{ $customerInfo['address'] ?? '' }}
                            @if(!empty($customerInfo['ward_name']))
                                , {{ $customerInfo['ward_name'] }}
                            @endif
                            @if(!empty($customerInfo['district_name']))
                                , {{ $customerInfo['district_name'] }}
                            @endif
                            @if(!empty($customerInfo['province_name']))
                                , {{ $customerInfo['province_name'] }}
                            @endif
                        </span>
                    </div>
                    @if(!empty($customerInfo['description']))
                    <div class="info-row">
                        <span class="info-label">Ghi chú:</span>
                        <span class="info-value">{{ $customerInfo['description'] }}</span>
                    </div>
                    @endif
                </div>
            </div>
            
            <!-- Order Details Section -->
            <div class="payment-section">
                <h3>📦 Chi tiết đơn hàng</h3>
                <div class="order-details">
                    <table class="order-table">
                        <thead>
                            <tr>
                                <th style="text-align: left;">Sản phẩm</th>
                                <th style="text-align: center; width: 100px;">Số lượng</th>
                                <th style="text-align: right; width: 120px;">Đơn giá</th>
                                <th style="text-align: right; width: 120px;">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cartItems as $item)
                            <tr>
                                <td>{{ $item->name }}</td>
                                <td style="text-align: center;">{{ $item->qty }}</td>
                                <td style="text-align: right;">{{ number_format($item->price) }}đ</td>
                                <td style="text-align: right;"><strong>{{ number_format($item->subtotal) }}đ</strong></td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="summary-row-table">
                                <td colspan="3" style="text-align: right;"><strong>Tổng cộng:</strong></td>
                                <td style="text-align: right;"><strong>{{ number_format($cartTotal) }}đ</strong></td>
                            </tr>
                            @if($discount > 0)
                            <tr class="summary-row-table">
                                <td colspan="3" style="text-align: right;"><strong>Giảm giá:</strong></td>
                                <td style="text-align: right; color: #28a745;"><strong>-{{ number_format($discount) }}đ</strong></td>
                            </tr>
                            @endif
                            <tr class="summary-row-table total-row">
                                <td colspan="3" style="text-align: right;"><strong>Tổng thanh toán:</strong></td>
                                <td style="text-align: right; color: #e74c3c; font-size: 18px;"><strong>{{ number_format($totalAmount) }}đ</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            <!-- QR Code Section -->
            @if(config('bank_transfer.qr_code.enabled'))
            <div class="payment-section">
                <h3>📱 Quét mã QR để thanh toán</h3>
                <div class="qr-code-container">
                    @if(config('bank_transfer.qr_code.use_api'))
                        @php
                            $qrContent = config('bank_transfer.bank_name') . "\n" . 
                                         config('bank_transfer.account_number') . "\n" . 
                                         config('bank_transfer.account_holder') . "\n" .
                                         "Số tiền: " . number_format($totalAmount ?? 0) . "đ\n" .
                                         "Nội dung: " . ($transferContent ?? '');
                            $qrUrl = config('bank_transfer.qr_code.api_url') . '?size=300x300&data=' . urlencode($qrContent);
                        @endphp
                        <img src="{{ $qrUrl }}" alt="QR Code" id="qr-code">
                    @else
                        <img src="{{ config('bank_transfer.qr_code.image_path') }}" alt="QR Code" id="qr-code">
                    @endif
                    <p style="margin-top: 15px; color: #666;">Sử dụng app ngân hàng để quét mã</p>
                </div>
            </div>
            @endif
            
            <!-- Transfer Info Section -->
            <div class="payment-section">
                <h3>💳 Thông tin chuyển khoản</h3>
                <div class="transfer-info">
                    <div class="transfer-info-row">
                        <span class="transfer-info-label">Ngân hàng:</span>
                        <span class="transfer-info-value">
                            <span id="bank-name">{{ config('bank_transfer.bank_name') }}</span>
                            <button class="copy-btn" onclick="copyText(document.getElementById('bank-name').innerText)">Copy</button>
                        </span>
                    </div>
                    <div class="transfer-info-row">
                        <span class="transfer-info-label">Số tài khoản:</span>
                        <span class="transfer-info-value">
                            <span id="account-number">{{ config('bank_transfer.account_number') }}</span>
                            <button class="copy-btn" onclick="copyText(document.getElementById('account-number').innerText)">Copy</button>
                        </span>
                    </div>
                    <div class="transfer-info-row">
                        <span class="transfer-info-label">Chủ tài khoản:</span>
                        <span class="transfer-info-value">
                            <span id="account-holder">{{ config('bank_transfer.account_holder') }}</span>
                            <button class="copy-btn" onclick="copyText(document.getElementById('account-holder').innerText)">Copy</button>
                        </span>
                    </div>
                    @if(config('bank_transfer.branch'))
                    <div class="transfer-info-row">
                        <span class="transfer-info-label">Vùng KV:</span>
                        <span class="transfer-info-value">
                            {{ config('bank_transfer.branch') }}
                        </span>
                    </div>
                    @endif
                    <div class="transfer-info-row">
                        <span class="transfer-info-label">Nội dung:</span>
                        <span class="transfer-info-value">
                            <span id="transfer-content">{{ $transferContent }}</span>
                            <button class="copy-btn" onclick="copyText(document.getElementById('transfer-content').innerText)">Copy</button>
                        </span>
                    </div>
                    <div class="transfer-info-row">
                        <span class="transfer-info-label">Số tiền:</span>
                        <span class="transfer-info-value amount">
                            <span id="transfer-amount">{{ number_format($totalAmount ?? 0) }}đ</span>
                            <button class="copy-btn" onclick="copyText(document.getElementById('transfer-amount').innerText)">Copy</button>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Payment Summary -->
            <div class="payment-section">
                <h3>💰 Tóm tắt thanh toán</h3>
                <div class="payment-summary">
                    <div class="summary-row-detail">
                        <span>Tổng giá trị sản phẩm:</span>
                        <span>{{ number_format($cartTotal) }}đ</span>
                    </div>
                    @if($discount > 0)
                    <div class="summary-row-detail discount">
                        <span>Giảm giá 
                            @if(!empty($promotionInfo['code']))
                                ({{ $promotionInfo['code'] }})
                            @endif:
                        </span>
                        <span>-{{ number_format($discount) }}đ</span>
                    </div>
                    @endif
                    <div class="summary-row-detail">
                        <span>Phí vận chuyển:</span>
                        <span>{{ number_format($shippingFee) }}đ</span>
                    </div>
                    <div class="summary-row-detail total-summary">
                        <span>TỔNG THANH TOÁN:</span>
                        <span>{{ number_format($totalAmount) }}đ</span>
                    </div>
                </div>
            </div>
            
            <!-- Warning Box -->
            <div class="warning-box">
                <h4>⚠️ Lưu ý quan trọng:</h4>
                <ul>
                    <li><strong>Nhập đúng nội dung chuyển khoản</strong> để hệ thống xác nhận tự động</li>
                    <li>Sau khi chuyển khoản, vui lòng nhấn nút <strong>"Tôi đã thanh toán"</strong></li>
                    <li>Chúng tôi sẽ kiểm tra và xác nhận đơn hàng của bạn trong thời gian sớm nhất</li>
                    <li>Nếu cần hỗ trợ, vui lòng liên hệ:
                        <ul style="margin-top: 5px;">
                            <li>Hotline: <strong>{{ config('bank_transfer.hotline') }}</strong></li>
                            <li>Email: <strong>{{ config('bank_transfer.support_email') }}</strong></li>
                        </ul>
                    </li>
                </ul>
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <button class="btn-confirm" onclick="confirmPayment()">
                    ✓ Tôi đã thanh toán
                </button>
                <button class="btn-cancel" onclick="cancelPayment()">
                    ✕ Hủy thanh toán
                </button>
            </div>
        </div>
    </div>
    
    <!-- Loading Overlay -->
    <div class="loading" id="loading">
        <div class="loading-content">
            <div class="spinner"></div>
            <p>Đang xử lý...</p>
        </div>
    </div>
    
    <script>
        const paymentOldI18n = {
            copied: @json(__('messages.cart.copied_prefix')),
            confirmPayment: @json(__('messages.cart.confirm_payment_transfer')),
            confirmCancel: @json(__('messages.cart.confirm_cancel_payment')),
            errorPrefix: @json(__('messages.cart.error_prefix')),
            errorFallback: @json(__('messages.error.request_fail')),
        };

        function copyText(text) {
            navigator.clipboard.writeText(text).then(function() {
                alert(paymentOldI18n.copied + text);
            }).catch(function(err) {
                console.error('Lỗi copy:', err);
            });
        }
        
        function confirmPayment() {
            if (!confirm(paymentOldI18n.confirmPayment)) {
                return;
            }
            
            document.getElementById('loading').classList.add('active');
            
            // Submit form to create order
            fetch('{{ route("cart.process-payment") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    confirm: true
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    alert(paymentOldI18n.errorPrefix + (data.message || paymentOldI18n.errorFallback));
                    document.getElementById('loading').classList.remove('active');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert(paymentOldI18n.errorFallback);
                document.getElementById('loading').classList.remove('active');
            });
        }
        
        function cancelPayment() {
            if (!confirm(paymentOldI18n.confirmCancel)) {
                return;
            }
            
            document.getElementById('loading').classList.add('active');
            
            // Cancel and return to cart
            fetch('{{ route("cart.cancel-payment") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    cancel: true
                })
            })
            .then(response => response.json())
            .then(data => {
                window.location.href = '{{ route("cart.checkout") }}';
            })
            .catch(error => {
                console.error('Error:', error);
                window.location.href = '{{ route("cart.checkout") }}';
            });
        }
    </script>
</div>
@endsection


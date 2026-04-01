@extends('backend.dashboard.layout')

@section('title', __('accumulated_fund.funds_title'))

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => __('accumulated_fund.funds_title')])

<style>
    .table {
        table-layout: fixed;
        width: 100%;
        min-width: 800px;
    }
    
    .table-responsive {
        overflow-x: auto;
    }
    
    .table th:nth-child(1) { width: 18%; } /* Khách hàng */
    .table th:nth-child(2) { width: 10%; } /* Số dư */
    .table th:nth-child(3) { width: 10%; } /* Tích lũy */
    .table th:nth-child(4) { width: 10%; } /* Tổng chi tiêu */
    .table th:nth-child(5) { width: 10%; } /* Hoàn trả */
    .table th:nth-child(6) { width: 10%; } /* Khuyến mãi */
    .table th:nth-child(7) { width: 10%; } /* Ngày tạo */
    .table th:nth-child(8) { width: 22%; } /* Thao tác */
    
    .table td {
        word-wrap: break-word;
        overflow: hidden;
        vertical-align: middle;
    }
    
    .table td:nth-child(1) {
        white-space: normal;
    }
    
    .table td:nth-child(8) {
        white-space: nowrap;
        overflow: visible;
        text-align: center;
    }
    
    .btn-sm {
        font-size: 10px;
        padding: 3px 6px;
        margin: 1px;
        display: inline-block;
        white-space: nowrap;
    }

    .af-funds-row-spacing {
        margin-bottom: 10px;
    }

    .af-funds-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    @media (max-width: 991px) {
        .af-funds-row-spacing > [class*="col-"] {
            margin-bottom: 8px;
        }
    }
</style>

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>{{ __('accumulated_fund.funds_title') }}</h5>
                    <div class="ibox-tools">
                        <a href="{{ route('admin.accumulated-fund.index') }}" class="btn btn-secondary">
                            <i class="fa fa-arrow-left"></i> {{ __('accumulated_fund.back') }}
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('admin.accumulated-fund.funds') }}">
                        <div class="row af-funds-row-spacing">
                            <div class="col-md-3">
                                <select name="customer_id" class="form-control">
                                    <option value="">{{ __('accumulated_fund.all_customers') }}</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->name }} ({{ $customer->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="min_balance" class="form-control" placeholder="{{ __('accumulated_fund.min_balance_vnd') }}" value="{{ request('min_balance') }}">
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="max_balance" class="form-control" placeholder="{{ __('accumulated_fund.max_balance_vnd') }}" value="{{ request('max_balance') }}">
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="search" class="form-control" placeholder="{{ __('accumulated_fund.search') }}..." value="{{ request('search') }}">
                            </div>
                        </div>
                        <div class="row af-funds-row-spacing">
                            <div class="col-md-12">
                                <div class="af-funds-actions">
                                    <button type="submit" class="btn btn-primary">{{ __('accumulated_fund.filter') }}</button>
                                    <a href="{{ route('admin.accumulated-fund.funds') }}" class="btn btn-secondary">Reset</a>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Funds Table -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>{{ __('accumulated_fund.customer') }}</th>
                                    <th>{{ __('accumulated_fund.amount') }}</th>
                                    <th>{{ __('accumulated_fund.transactions_title') }}</th>
                                    <th>{{ __('accumulated_fund.spending') }}</th>
                                    <th>{{ __('accumulated_fund.refunded') }}</th>
                                    <th>{{ __('accumulated_fund.promotion') }}</th>
                                    <th>{{ __('accumulated_fund.created_at') }}</th>
                                    <th>{{ __('accumulated_fund.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($funds as $fund)
                                <tr>
                                    <td>
                                        <div><strong>{{ $fund->customer?->name ?? __('accumulated_fund.customer_not_found') }}</strong></div>
                                        <small class="text-muted">{{ $fund->customer?->email ?? 'N/A' }}</small>
                                        <br>
                                        <small class="text-muted">{{ $fund->customer?->phone ?? 'N/A' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary" style="font-size: 14px;">
                                            {{ number_format($fund->balance) }} VNĐ
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-success">{{ number_format($fund->total_deposited) }} VNĐ</span>
                                    </td>
                                    <td>
                                        <span class="text-danger">{{ number_format($fund->total_spent) }} VNĐ</span>
                                    </td>
                                    <td>
                                        <span class="text-success">{{ number_format($fund->total_refunded ?? 0) }} VNĐ</span>
                                    </td>
                                    <td>
                                        @php
                                            $promotionalAccount = $fund->customer?->promotionalAccount;
                                            $promotionalBalance = $promotionalAccount?->balance ?? 0;
                                        @endphp
                                        <span class="text-info">{{ number_format($promotionalBalance) }} VNĐ</span>
                                    </td>
                                    <td>
                                        {{ $fund->created_at->format('d/m/Y H:i') }}
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.accumulated-fund.transactions') }}?customer_id={{ $fund->customer_id }}" 
                                           class="btn btn-sm btn-info">
                                            <i class="fa fa-history"></i> {{ __('accumulated_fund.history') }}
                                        </a>
                                        <button type="button" class="btn btn-sm btn-success" 
                                                data-toggle="modal" 
                                                data-target="#adjustBalanceModal{{ $fund->id }}"
                                                data-fund-id="{{ $fund->id }}"
                                                data-customer-name="{{ $fund->customer?->name ?? __('accumulated_fund.customer_not_found') }}"
                                                data-current-balance="{{ $fund->balance }}">
                                            <i class="fa fa-plus"></i> +
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                data-toggle="modal" 
                                                data-target="#adjustBalanceModal{{ $fund->id }}"
                                                data-fund-id="{{ $fund->id }}"
                                                data-customer-name="{{ $fund->customer?->name ?? __('accumulated_fund.customer_not_found') }}"
                                                data-current-balance="{{ $fund->balance }}"
                                                data-type="subtract">
                                            <i class="fa fa-minus"></i> -
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center">{{ __('accumulated_fund.empty') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $funds->appends(request()->query())->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Balance adjustment modal -->
@foreach($funds as $fund)
<div class="modal fade" id="adjustBalanceModal{{ $fund->id }}" tabindex="-1" role="dialog" aria-labelledby="adjustBalanceModalLabel{{ $fund->id }}">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="adjustBalanceModalLabel{{ $fund->id }}">
                    <span class="adjust-type-text">{{ __('accumulated_fund.add_money') }}</span> <span class="account-type-text">{{ __('accumulated_fund.accumulated_account') }}</span>
                </h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('admin.accumulated-fund.adjust-balance', $fund->id) }}" method="POST" id="adjustBalanceForm{{ $fund->id }}">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <!-- Cột trái -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('accumulated_fund.customer') }}:</label>
                                <input type="text" class="form-control" value="{{ $fund->customer?->name ?? __('accumulated_fund.customer_not_found') }} ({{ $fund->customer?->email ?? 'N/A' }})" readonly>
                            </div>
                            <div class="form-group">
                                <label>{{ __('accumulated_fund.account_type') }}: <span class="text-danger">*</span></label>
                                <select name="account_type" class="form-control account-type-select" required>
                                    <option value="accumulated_fund">{{ __('accumulated_fund.accumulated_account') }}</option>
                                    <option value="promotional_account">{{ __('accumulated_fund.promotional_account') }}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>{{ __('accumulated_fund.current_balance') }}:</label>
                                <input type="text" class="form-control current-balance-input" 
                                       value="{{ number_format($fund->balance) }} VNĐ" 
                                       data-accumulated-balance="{{ $fund->balance }}"
                                       data-promotional-balance="{{ $fund->customer?->promotionalAccount?->balance ?? 0 }}"
                                       readonly>
                            </div>
                            <div class="form-group">
                                <label>{{ __('accumulated_fund.action_type') }}:</label>
                                <select name="type" class="form-control adjust-type-select" required>
                                    <option value="add">{{ __('accumulated_fund.add_money') }}</option>
                                    <option value="subtract">{{ __('accumulated_fund.subtract_money') }}</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Cột phải -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('accumulated_fund.money_amount_vnd') }}: <span class="text-danger">*</span></label>
                                <input type="text" class="form-control amount-input" required placeholder="{{ __('accumulated_fund.money_amount_placeholder') }}">
                                <input type="hidden" name="amount" class="amount-raw">
                            </div>
                            <div class="form-group">
                                <label>{{ __('accumulated_fund.adjust_reason') }}: <span class="text-danger">*</span></label>
                                <textarea name="reason" class="form-control" rows="3" placeholder="{{ __('accumulated_fund.adjust_reason_placeholder') }}" maxlength="500" required></textarea>
                                <small class="text-muted">Tối đa 500 ký tự</small>
                            </div>
                            <div class="form-group">
                                <label>{{ __('accumulated_fund.performed_by') }}:</label>
                                <input type="text" class="form-control" 
                                       value="{{ Auth::user()->name }} ({{ Auth::user()->email }})" 
                                       readonly>
                                <small class="text-muted">{{ __('accumulated_fund.performed_by') }}</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Thông báo lưu ý - full width -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-info">
                                <strong>{{ __('accumulated_fund.note') }}:</strong>
                                <ul class="mb-0">
                                    <li>{{ __('accumulated_fund.note_line_1') }}</li>
                                    <li>{{ __('accumulated_fund.note_line_2') }}</li>
                                    <li>{{ __('accumulated_fund.note_line_3') }}</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('accumulated_fund.cancel') }}</button>
                    <button type="submit" class="btn btn-primary adjust-submit-btn">{{ __('accumulated_fund.confirm') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<script>
$(document).ready(function() {
    // Xử lý khi mở modal
    $('[data-target^="#adjustBalanceModal"]').on('click', function() {
        var modalId = $(this).data('target');
        var type = $(this).data('type') || 'add';
        var customerName = $(this).data('customer-name');
        var currentBalance = $(this).data('current-balance');
        
        var modal = $(modalId);
        var typeSelect = modal.find('.adjust-type-select');
        var accountTypeSelect = modal.find('.account-type-select');
        var typeText = modal.find('.adjust-type-text');
        var accountTypeText = modal.find('.account-type-text');
        var submitBtn = modal.find('.adjust-submit-btn');
        var balanceInput = modal.find('.current-balance-input');
        
        // Set type
        typeSelect.val(type);
        accountTypeSelect.val('accumulated_fund');
        
        // Update balance display và tiêu đề
        updateBalanceDisplay(modal);
        
        // Update text
        if (type === 'add') {
            typeText.text(@json(__('accumulated_fund.add_money')));
            submitBtn.removeClass('btn-warning').addClass('btn-success').html('<i class="fa fa-plus"></i> ' + @json(__('accumulated_fund.confirm_add_money')));
        } else {
            typeText.text(@json(__('accumulated_fund.subtract_money')));
            submitBtn.removeClass('btn-success').addClass('btn-warning').html('<i class="fa fa-minus"></i> ' + @json(__('accumulated_fund.confirm_subtract_money')));
        }
        
        // Reset form
        modal.find('.amount-input').val('');
        modal.find('.amount-raw').val('');
        modal.find('textarea[name="reason"]').val('');
    });
    
    // Hàm format số tiền theo định dạng Việt Nam (100.000)
    function formatCurrency(value) {
        // Loại bỏ tất cả ký tự không phải số
        var number = value.toString().replace(/[^\d]/g, '');
        if (!number) return '';
        // Format với dấu chấm phân cách hàng nghìn
        return number.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    
    // Hàm parse số tiền (loại bỏ dấu chấm)
    function parseCurrency(value) {
        return parseInt(value.toString().replace(/[^\d]/g, '')) || 0;
    }
    
    // Xử lý format số tiền khi nhập
    $(document).on('input', '.amount-input', function() {
        var $input = $(this);
        var value = $input.val();
        var formatted = formatCurrency(value);
        var raw = parseCurrency(value);
        
        $input.val(formatted);
        $input.closest('form').find('.amount-raw').val(raw);
    });
    
    // Hàm cập nhật hiển thị số dư và tiêu đề
    function updateBalanceDisplay(modal) {
        var accountType = modal.find('.account-type-select').val();
        var balanceInput = modal.find('.current-balance-input');
        var accountTypeText = modal.find('.account-type-text');
        var accumulatedBalance = parseFloat(balanceInput.data('accumulated-balance') || 0);
        var promotionalBalance = parseFloat(balanceInput.data('promotional-balance') || 0);
        
        if (accountType === 'accumulated_fund') {
            balanceInput.val(accumulatedBalance.toLocaleString('vi-VN') + ' VNĐ');
            accountTypeText.text(@json(__('accumulated_fund.accumulated_account')));
        } else {
            balanceInput.val(promotionalBalance.toLocaleString('vi-VN') + ' VNĐ');
            accountTypeText.text(@json(__('accumulated_fund.promotional_account')));
        }
    }
    
    // Xử lý khi thay đổi loại tài khoản
    $('.account-type-select').on('change', function() {
        var modal = $(this).closest('.modal');
        updateBalanceDisplay(modal);
    });
    
    // Xử lý khi thay đổi loại thao tác
    $('.adjust-type-select').on('change', function() {
        var type = $(this).val();
        var modal = $(this).closest('.modal');
        var typeText = modal.find('.adjust-type-text');
        var submitBtn = modal.find('.adjust-submit-btn');
        
        if (type === 'add') {
            typeText.text(@json(__('accumulated_fund.add_money')));
            submitBtn.removeClass('btn-warning').addClass('btn-success').html('<i class="fa fa-plus"></i> ' + @json(__('accumulated_fund.confirm_add_money')));
        } else {
            typeText.text(@json(__('accumulated_fund.subtract_money')));
            submitBtn.removeClass('btn-success').addClass('btn-warning').html('<i class="fa fa-minus"></i> ' + @json(__('accumulated_fund.confirm_subtract_money')));
        }
    });
    
    // Validate form trước khi submit
    $('[id^="adjustBalanceForm"]').on('submit', function(e) {
        var form = $(this);
        var amountInput = form.find('.amount-input'); // Input hiển thị (có format)
        var amountRaw = form.find('.amount-raw'); // Input ẩn để gửi lên server
        
        // Lấy số tiền thực tế (đã parse từ input hiển thị)
        var amount = parseCurrency(amountInput.val());
        var type = form.find('select[name="type"]').val();
        var accountType = form.find('select[name="account_type"]').val();
        var balanceInput = form.closest('.modal').find('.current-balance-input');
        
        var currentBalance = 0;
        if (accountType === 'accumulated_fund') {
            currentBalance = parseFloat(balanceInput.data('accumulated-balance') || 0);
        } else {
            currentBalance = parseFloat(balanceInput.data('promotional-balance') || 0);
        }
        
        // Validate số tiền
        if (!amount || amount < 1000) {
            e.preventDefault();
            alert(@json(__('accumulated_fund.money_amount_placeholder')));
            amountInput.focus();
            return false;
        }
        
        if (type === 'subtract' && amount > currentBalance) {
            e.preventDefault();
            var accountName = accountType === 'accumulated_fund' ? @json(__('accumulated_fund.accumulated_account')) : @json(__('accumulated_fund.promotional_account'));
            var formattedBalance = currentBalance.toLocaleString('vi-VN');
            alert(@json(__('accumulated_fund.subtract_money')) + ' > ' + @json(__('accumulated_fund.current_balance')) + ' (' + formattedBalance + ' VNĐ)');
            return false;
        }
        
        // Cập nhật giá trị vào input ẩn để gửi lên server
        form.find('.amount-raw').val(amount);
        
        // Confirm
        var actionText = type === 'add' ? @json(__('accumulated_fund.add_money')) : @json(__('accumulated_fund.subtract_money'));
        var accountName = accountType === 'accumulated_fund' ? @json(__('accumulated_fund.accumulated_account')) : @json(__('accumulated_fund.promotional_account'));
        var formattedAmount = amount.toLocaleString('vi-VN');
        if (!confirm(actionText + ' ' + formattedAmount + ' VNĐ - ' + accountName + '?')) {
            e.preventDefault();
            return false;
        }
    });
});
</script>
@endsection


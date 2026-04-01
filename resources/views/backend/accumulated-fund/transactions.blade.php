@extends('backend.dashboard.layout')

@section('title', __('accumulated_fund.transactions_title'))

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => __('accumulated_fund.transactions_title')])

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
                    <h5>{{ __('accumulated_fund.transactions_title') }}</h5>
                    <div class="ibox-tools">
                        <a href="{{ route('admin.accumulated-fund.index') }}" class="btn btn-secondary">
                            <i class="fa fa-arrow-left"></i> {{ __('accumulated_fund.back') }}
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    <!-- Filter và Search -->
                    <div class="row af-row-spacing">
                        <div class="col-md-2">
                            <label>{{ __('accumulated_fund.showing') }}</label>
                            <select name="per_page" class="form-control" onchange="window.location.href='{{ route('admin.accumulated-fund.transactions') }}?per_page=' + this.value + '&{{ http_build_query(request()->except('per_page')) }}'">
                                <option value="10" {{ request('per_page', 20) == 10 ? 'selected' : '' }}>10 {{ __('accumulated_fund.items') }}</option>
                                <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20 {{ __('accumulated_fund.items') }}</option>
                                <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50 {{ __('accumulated_fund.items') }}</option>
                                <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100 {{ __('accumulated_fund.items') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6"></div>
                        <div class="col-md-4 af-top-search">
                            <label>{{ __('accumulated_fund.search') }}</label>
                            <form method="GET" action="{{ route('admin.accumulated-fund.transactions') }}" class="af-search-form">
                                <input type="text" name="search" class="form-control" placeholder="{{ __('accumulated_fund.search_placeholder') }}" value="{{ request('search') }}">
                                <input type="hidden" name="per_page" value="{{ request('per_page', 20) }}">
                                @if(request('type'))
                                    <input type="hidden" name="type" value="{{ request('type') }}">
                                @endif
                                @if(request('status'))
                                    <input type="hidden" name="status" value="{{ request('status') }}">
                                @endif
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i>
                                </button>
                                @if(request('search'))
                                    <a href="{{ route('admin.accumulated-fund.transactions', request()->except('search')) }}" class="btn btn-secondary">
                                        <i class="fa fa-times"></i>
                                    </a>
                                @endif
                            </form>
                        </div>
                    </div>

                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('admin.accumulated-fund.transactions') }}" class="af-row-spacing">
                        <div class="af-filter-row">
                            <div class="af-filter-field">
                                <select name="type" class="form-control">
                                    <option value="">{{ __('accumulated_fund.select') }}</option>
                                    <option value="deposit" {{ request('type') == 'deposit' ? 'selected' : '' }}>{{ __('accumulated_fund.deposit') }}</option>
                                    <option value="payment" {{ request('type') == 'payment' ? 'selected' : '' }}>{{ __('accumulated_fund.payment') }}</option>
                                    <option value="bonus" {{ request('type') == 'bonus' ? 'selected' : '' }}>{{ __('accumulated_fund.bonus') }}</option>
                                    <option value="refund" {{ request('type') == 'refund' ? 'selected' : '' }}>{{ __('accumulated_fund.refund') }}</option>
                                </select>
                            </div>
                            <div class="af-filter-field">
                                <select name="status" class="form-control">
                                    <option value="">{{ __('accumulated_fund.all') }}</option>
                                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('accumulated_fund.pending') }}</option>
                                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>{{ __('accumulated_fund.completed') }}</option>
                                    <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>{{ __('accumulated_fund.failed') }}</option>
                                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>{{ __('accumulated_fund.cancelled') }}</option>
                                </select>
                            </div>
                            <div class="af-filter-field">
                                <select name="customer_id" class="form-control">
                                    <option value="">{{ __('accumulated_fund.all') }} {{ __('accumulated_fund.customer') }}</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="af-filter-field date">
                                <input type="date" name="date_from" class="form-control" placeholder="{{ __('accumulated_fund.date_from') }}" value="{{ request('date_from') }}">
                            </div>
                            <div class="af-filter-field date">
                                <input type="date" name="date_to" class="form-control" placeholder="{{ __('accumulated_fund.date_to') }}" value="{{ request('date_to') }}">
                            </div>
                            <div class="af-filter-actions">
                                <button type="submit" class="btn btn-primary">{{ __('accumulated_fund.filter') }}</button>
                                <a href="{{ route('admin.accumulated-fund.transactions') }}" class="btn btn-secondary">{{ __('accumulated_fund.reset') }}</a>
                            </div>
                        </div>
                        @if(request('per_page'))
                            <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                        @endif
                        @if(request('search'))
                            <input type="hidden" name="search" value="{{ request('search') }}">
                        @endif
                    </form>

                    <!-- Transactions Table -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover" style="text-align:center;">
                            <thead>
                                <tr>
                                    <th style="text-align:center;">TT</th>
                                    <th style="text-align:center;">{{ __('accumulated_fund.customer') }}</th>
                                    <th style="text-align:center;">{{ __('accumulated_fund.description') }}</th>
                                    <th style="text-align:center;">{{ __('accumulated_fund.fund_balance') }}</th>
                                    <th style="text-align:center;">{{ __('accumulated_fund.promotion') }}</th>
                                    <th style="text-align:center;">{{ __('accumulated_fund.status') }}</th>
                                    <th style="text-align:center;">{{ __('accumulated_fund.actions') }}</th>
                                    <th style="text-align:center;">{{ __('accumulated_fund.created_at') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($transactions as $index => $transaction)
                                <tr style="text-align:center; vertical-align:middle;">
                                    <td>
                                        {{ $transactions->firstItem() + $index }}
                                    </td>
                                    <td>
                                        @if($transaction->customer)
                                            <span class="account-badge">{{ $transaction->customer->name }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align:left;">
                                        @if($transaction->type == 'deposit')
                                            {{ $transaction->customer ? $transaction->customer->name : '' }} nộp tiền quỹ tích lũy
                                            @if($transaction->promotion)
                                                <br><small class="badge badge-info">KM: {{ $transaction->promotion->code }}</small>
                                            @endif
                                        @elseif($transaction->type == 'payment')
                                            {{ $transaction->order_id ? 'thanh toán đơn hàng ' . ($transaction->order ? $transaction->order->code : '') : 'thanh toán đặt lịch ' . ($transaction->booking_group ?? '') }}
                                        @elseif($transaction->type == 'bonus')
                                            {{ $transaction->description ?: 'Thưởng khuyến mãi' }}
                                        @elseif($transaction->type == 'refund')
                                            {{ $transaction->order_id ? 'hoàn tiền đơn hàng ' . ($transaction->order ? $transaction->order->code : '') : 'hoàn tiền đặt lịch ' . ($transaction->booking_group ?? '') }}
                                        @endif
                                        @if($transaction->transaction_code)
                                            <br><small class="text-muted">Mã: {{ $transaction->transaction_code }}</small>
                                        @endif
                                        @if($transaction->approver)
                                            <br><small class="text-info">
                                                <i class="fa fa-user"></i> Thực hiện bởi: <strong>{{ $transaction->approver->name }}</strong>
                                                @if($transaction->approver->email)
                                                    ({{ $transaction->approver->email }})
                                                @endif
                                                @if($transaction->approved_at)
                                                    - {{ $transaction->approved_at->format('d/m/Y H:i') }}
                                                @endif
                                            </small>
                                        @endif
                                        @if($transaction->admin_note)
                                            <br><small class="text-muted">
                                                <i class="fa fa-sticky-note"></i> Lý do: {{ $transaction->admin_note }}
                                            </small>
                                        @endif
                                    </td>
                                    <td>
                                        @if(in_array($transaction->type, ['deposit', 'bonus', 'refund']))
                                            <span class="amount-positive">+{{ number_format($transaction->amount) }}₫</span>
                                        @elseif($transaction->type == 'payment')
                                            <span class="amount-negative">-{{ number_format($transaction->amount) }}₫</span>
                                        @else
                                            <span>{{ number_format($transaction->amount) }}₫</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php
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
                                        @endphp
                                        
                                        @if($transaction->type == 'bonus')
                                            {{-- Giao dịch bonus đã được cộng vào Khuyến mãi --}}
                                            <span class="amount-positive">+{{ number_format($transaction->amount) }}₫</span>
                                        @elseif($transaction->type == 'deposit' && $totalPromotionalBonus > 0)
                                            {{-- Giao dịch nạp tiền: hiển thị Khuyến mãi dự kiến --}}
                                            <span class="amount-positive" title="Dự kiến cộng vào Khuyến mãi khi phê duyệt">
                                                +{{ number_format($totalPromotionalBonus) }}₫
                                                @if($transaction->status == 'pending')
                                                    <small class="text-muted" style="display:block; font-size:10px;">(dự kiến)</small>
                                                @endif
                                            </span>
                                            @if($promotionBonus > 0 || $autoBonus > 0)
                                                <small class="text-muted" style="display:block; font-size:10px;">
                                                    @if($promotionBonus > 0 && $autoBonus > 0)
                                                        {{ number_format($promotionBonus) }}₫ KM + {{ number_format($autoBonus) }}₫ (5%)
                                                    @elseif($promotionBonus > 0)
                                                        {{ number_format($promotionBonus) }}₫ từ KM
                                                    @else
                                                        {{ number_format($autoBonus) }}₫ (5% tự động)
                                                    @endif
                                                </small>
                                            @endif
                                        @else
                                            <span class="text-muted">0₫</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($transaction->status == 'pending')
                                            <span class="status-badge status-pending">{{ __('accumulated_fund.not_confirmed') }}</span>
                                        @elseif($transaction->status == 'completed')
                                            <span class="status-badge status-completed">{{ __('accumulated_fund.confirmed') }}</span>
                                        @elseif($transaction->status == 'failed')
                                            <span class="status-badge status-2">{{ __('accumulated_fund.failed') }}</span>
                                        @elseif($transaction->status == 'cancelled')
                                            <span class="status-badge status-2">{{ __('accumulated_fund.cancelled') }}</span>
                                        @else
                                            <span class="status-badge status-2">{{ $transaction->status }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($transaction->type == 'deposit' && $transaction->status == 'pending')
                                            <button type="button" class="btn btn-sm btn-success" onclick="approveTransaction({{ $transaction->id }})" title="{{ __('accumulated_fund.approve') }}">
                                                <i class="fa fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="rejectTransaction({{ $transaction->id }})" title="{{ __('accumulated_fund.reject') }}">
                                                <i class="fa fa-times"></i>
                                            </button>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $transaction->created_at->format('d-m-Y H:i') }}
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
                        {{ $transactions->appends(request()->query())->links('pagination::bootstrap-4') }}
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
                <h5 class="modal-title">{{ __('accumulated_fund.approve') }}</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="approveForm" method="POST">
                @csrf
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
                    <button type="submit" class="btn btn-success">{{ __('accumulated_fund.approve') }}</button>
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
                <h5 class="modal-title">{{ __('accumulated_fund.reject') }}</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="rejectForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Lý do từ chối (tùy chọn)</label>
                        <textarea name="admin_note" class="form-control" rows="3" placeholder="Nhập lý do từ chối"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger">{{ __('accumulated_fund.reject') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function approveTransaction(id) {
    $('#approveForm').attr('action', '{{ url("admin/accumulated-fund/transaction") }}/' + id + '/approve');
    $('#approveModal').modal('show');
}

function rejectTransaction(id) {
    $('#rejectForm').attr('action', '{{ url("admin/accumulated-fund/transaction") }}/' + id + '/reject');
    $('#rejectModal').modal('show');
}

// Thông báo success/error
@if(session('success'))
    toastr.success('{{ session('success') }}');
@endif

@if($errors->any())
    @foreach($errors->all() as $error)
        toastr.error('{{ $error }}');
    @endforeach
@endif
</script>
@endsection


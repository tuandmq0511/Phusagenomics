@extends('frontend.homepage.layout')
@section('title', __('messages.accumulated_fund_ui.history_title'))
@section('content')
<div class="container my-order-container">
    <div class="row">
        <div class="col-12 col-md-4 col-lg-3">
            @include('frontend.auth.customer.components.sidebar')
        </div>
        <div class="col-12 col-md-8 col-lg-9">
            <h2 class="text-center mb-4 page-title">
                <i class="fas fa-history"></i>
                {{ __('messages.accumulated_fund_ui.history_title') }}
            </h2>
            
            <!-- Overview -->
            <div class="stats-cards mb-4">
                <div class="stat-card">
                    <i class="fas fa-piggy-bank"></i>
                    <span class="stat-label">{{ __('messages.accumulated_fund_ui.history_balance') }}</span>
                    <span class="stat-value">{{ number_format($stats['balance']) }} VNĐ</span>
                </div>
                <div class="stat-card">
                    <i class="fas fa-arrow-down"></i>
                    <span class="stat-label">{{ __('messages.accumulated_fund_ui.history_total_deposit') }}</span>
                    <span class="stat-value">{{ number_format($stats['total_deposited']) }} VNĐ</span>
                </div>
                <div class="stat-card">
                    <i class="fas fa-arrow-up"></i>
                    <span class="stat-label">{{ __('messages.accumulated_fund_ui.history_total_spent') }}</span>
                    <span class="stat-value">{{ number_format($stats['total_spent']) }} VNĐ</span>
                </div>
                <div class="stat-card">
                    <i class="fas fa-redo"></i>
                    <span class="stat-label">{{ __('messages.accumulated_fund_ui.history_total_refund') }}</span>
                    <span class="stat-value">{{ number_format($stats['total_refunded']) }} VNĐ</span>
                </div>
                <div class="stat-card">
                    <i class="fas fa-gift"></i>
                    <span class="stat-label">{{ __('messages.accumulated_fund_ui.history_total_bonus') }}</span>
                    <span class="stat-value">{{ number_format($stats['total_bonus']) }} VNĐ</span>
                </div>
            </div>
            
            <!-- Filter buttons -->
            <div class="filter-buttons mb-3">
                <a href="{{ route('accumulated-fund.history.html') }}" class="filter-btn {{ !$type ? 'active' : '' }}">
                    {{ __('messages.my_order.all') }}
                </a>
                <a href="{{ route('accumulated-fund.history.html', ['type' => 'deposit']) }}" class="filter-btn {{ $type == 'deposit' ? 'active' : '' }}">
                    {{ __('messages.accumulated_fund_ui.history_filter_deposit') }}
                </a>
                <a href="{{ route('accumulated-fund.history.html', ['type' => 'payment']) }}" class="filter-btn {{ $type == 'payment' ? 'active' : '' }}">
                    {{ __('messages.accumulated_fund_ui.history_filter_payment') }}
                </a>
                <a href="{{ route('accumulated-fund.history.html', ['type' => 'bonus']) }}" class="filter-btn {{ $type == 'bonus' ? 'active' : '' }}">
                    {{ __('messages.accumulated_fund_ui.history_filter_bonus') }}
                </a>
                <a href="{{ route('accumulated-fund.history.html', ['type' => 'refund']) }}" class="filter-btn {{ $type == 'refund' ? 'active' : '' }}">
                    {{ __('messages.accumulated_fund_ui.history_filter_refund') }}
                </a>
            </div>
            
            <div class="card shadow-lg p-4 transactions-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">{{ __('messages.accumulated_fund_ui.history_list_title') }}</h5>
                    <a href="{{ route('accumulated-fund.index.html') }}" class="btn-back-wallet">
                        <i class="fas fa-arrow-left"></i> {{ __('messages.accumulated_fund_ui.history_back_main') }}
                    </a>
                </div>
                
                @if($transactions->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle transactions-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('messages.accumulated_fund_ui.history_col_type') }}</th>
                                <th>{{ __('messages.accumulated_fund_ui.history_col_code') }}</th>
                                <th>{{ __('messages.accumulated_fund_ui.history_col_amount') }}</th>
                                <th>{{ __('messages.accumulated_fund_ui.history_col_balance') }}</th>
                                <th>{{ __('messages.accumulated_fund_ui.history_col_status') }}</th>
                                <th>{{ __('messages.accumulated_fund_ui.history_col_time') }}</th>
                                <th>{{ __('messages.accumulated_fund_ui.history_col_description') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($transactions as $index => $transaction)
                            <tr>
                                <td>{{ ($transactions->currentPage() - 1) * $transactions->perPage() + $index + 1 }}</td>
                                <td>
                                    <span class="transaction-badge transaction-badge-{{ $transaction->type }}">
                                        <i class="fas {{ $transaction->type == 'deposit' ? 'fa-arrow-down' : ($transaction->type == 'payment' ? 'fa-arrow-up' : ($transaction->type == 'bonus' ? 'fa-gift' : 'fa-redo')) }}"></i>
                                        {{ $transaction->type_name }}
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted">{{ $transaction->transaction_code }}</small>
                                </td>
                                <td>
                                    <span class="transaction-amount {{ in_array($transaction->type, ['deposit', 'bonus', 'refund']) ? 'amount-positive' : 'amount-negative' }}">
                                        {{ in_array($transaction->type, ['deposit', 'bonus', 'refund']) ? '+' : '-' }}{{ number_format($transaction->amount) }} {{ __('messages.customer.form.currency_vnd') }}
                                    </span>
                                </td>
                                <td>
                                    <small>
                                        <div>{{ number_format($transaction->balance_before) }} {{ __('messages.customer.form.currency_vnd') }}</div>
                                        <div class="text-muted">→</div>
                                        <div class="fw-bold">{{ number_format($transaction->balance_after) }} {{ __('messages.customer.form.currency_vnd') }}</div>
                                    </small>
                                </td>
                                <td>
                                    @if($transaction->status == 'pending')
                                        <span class="status-badge status-pending">{{ __('messages.accumulated_fund_ui.status_pending') }}</span>
                                    @elseif($transaction->status == 'completed')
                                        <span class="status-badge status-completed">{{ __('messages.accumulated_fund_ui.status_completed') }}</span>
                                    @elseif($transaction->status == 'failed')
                                        <span class="status-badge status-failed">{{ __('messages.accumulated_fund_ui.status_failed') }}</span>
                                    @else
                                        <span class="status-badge status-pending">{{ $transaction->status_name }}</span>
                                    @endif
                                </td>
                                <td>
                                    <small>{{ $transaction->created_at->format('d/m/Y H:i') }}</small>
                                </td>
                                <td>
                                    <small class="text-muted">{{ app()->getLocale() !== 'en' ? Str::limit($transaction->description, 50) : '' }}</small>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="mt-4">
                    {{ $transactions->links() }}
                </div>
                @else
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>{{ __('messages.accumulated_fund_ui.empty_accumulated') }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@section('css')
<link rel="stylesheet" href="{{ asset('frontend/css/customer-pages.css') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
    .page-title i {
        color: #72ACD6;
        margin-right: 10px;
    }
    
    .stats-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
    }
    
    .stat-card {
        background: white;
        border-radius: 16px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    
    .stat-card i {
        font-size: 32px;
        color: #72ACD6;
    }
    
    .stat-label {
        font-size: 14px;
        color: #6b7280;
        font-weight: 500;
    }
    
    .stat-value {
        font-size: 18px;
        font-weight: 700;
        color: #111827;
    }
    
    .filter-buttons {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .filter-btn {
        padding: 8px 20px;
        border-radius: 20px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
        border: 2px solid #e5e7eb;
        color: #6b7280;
    }
    
    .filter-btn:hover, .filter-btn.active {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        border-color: transparent;
    }
    
    .transactions-card {
        border-radius: 16px;
        border: none;
    }
    
    .transactions-table {
        margin-bottom: 0;
    }
    
    .transactions-table thead th {
        background: #f9fafb;
        font-weight: 600;
        color: #111827;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .transactions-table tbody tr:hover {
        background: #f9fafb;
    }
    
    .transaction-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
    }
    
    .transaction-badge-deposit {
        background: #EEFFFF;
        color: #0D0C55;
    }
    
    .transaction-badge-payment {
        background: #fee2e2;
        color: #ef4444;
    }
    
    .transaction-badge-bonus {
        background: #d1fae5;
        color: #10b981;
    }
    
    .transaction-badge-refund {
        background: #dbeafe;
        color: #2563eb;
    }
    
    .transaction-amount {
        font-weight: 700;
    }
    
    .amount-positive {
        color: #10b981;
    }
    
    .amount-negative {
        color: #ef4444;
    }
    
    .status-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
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
    
    .btn-back-wallet {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        border-radius: 20px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-back-wallet:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(13, 12, 85, 0.3);
        color: white;
    }
    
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
    
</style>
@endsection


@extends('backend.dashboard.layout')

@section('title', __('accumulated_fund.dashboard_title'))

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => __('accumulated_fund.dashboard_title')])

<div class="row">
    <div class="col-lg-12">
        <div class="ibox">
            <div class="ibox-title">
                <h5>🐷 {{ __('accumulated_fund.dashboard_title') }}</h5>
            </div>
            <div class="ibox-content">
                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Thống kê tổng quan -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="widget style1 bg-primary">
                            <div class="row">
                                <div class="col-xs-4">
                                    <i class="fa fa-piggy-bank fa-2x"></i>
                                </div>
                                <div class="col-xs-8 text-right">
                                    <span> {{ __('accumulated_fund.total_funds') }} </span>
                                    <h2 class="font-bold">{{ number_format($stats['total_funds']) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="widget style1 bg-success">
                            <div class="row">
                                <div class="col-xs-4">
                                    <i class="fa fa-exchange fa-2x"></i>
                                </div>
                                <div class="col-xs-8 text-right">
                                    <span> {{ __('accumulated_fund.total_transactions') }} </span>
                                    <h2 class="font-bold">{{ number_format($stats['total_transactions']) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="widget style1 bg-info">
                            <div class="row">
                                <div class="col-xs-4">
                                    <i class="fa fa-money fa-2x"></i>
                                </div>
                                <div class="col-xs-8 text-right">
                                    <span> {{ __('accumulated_fund.total_deposits_vnd') }} </span>
                                    <h2 class="font-bold">{{ number_format($stats['total_deposits']) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="widget style1 bg-warning">
                            <div class="row">
                                <div class="col-xs-4">
                                    <i class="fa fa-clock-o fa-2x"></i>
                                </div>
                                <div class="col-xs-8 text-right">
                                    <span> {{ __('accumulated_fund.pending_approvals') }} </span>
                                    <h2 class="font-bold">{{ number_format($stats['pending_deposits']) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="widget style1 bg-danger">
                            <div class="row">
                                <div class="col-xs-4">
                                    <i class="fa fa-credit-card fa-2x"></i>
                                </div>
                                <div class="col-xs-8 text-right">
                                    <span> {{ __('accumulated_fund.total_payments_vnd') }} </span>
                                    <h2 class="font-bold">{{ number_format($stats['total_payments']) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3">
                        <div class="widget style1" style="background: #1ab394;">
                            <div class="row">
                                <div class="col-xs-4">
                                    <i class="fa fa-undo fa-2x"></i>
                                </div>
                                <div class="col-xs-8 text-right">
                                    <span> {{ __('accumulated_fund.total_refunded_vnd') }} </span>
                                    <h2 class="font-bold">{{ number_format($stats['total_refunded']) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="widget style1" style="background: #23c6c8;">
                            <div class="row">
                                <div class="col-xs-4">
                                    <i class="fa fa-wallet fa-2x"></i>
                                </div>
                                <div class="col-xs-8 text-right">
                                    <span> {{ __('accumulated_fund.total_balance_vnd') }} </span>
                                    <h2 class="font-bold">{{ number_format($stats['total_balance']) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="widget style1 bg-success">
                            <div class="row">
                                <div class="col-xs-4">
                                    <i class="fa fa-gift fa-2x"></i>
                                </div>
                                <div class="col-xs-8 text-right">
                                    <span> {{ __('accumulated_fund.promotions_vnd') }} </span>
                                    <h2 class="font-bold">{{ number_format($stats['total_promotional_balance']) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="widget style1 bg-info">
                            <div class="row">
                                <div class="col-xs-4">
                                    <i class="fa fa-tag fa-2x"></i>
                                </div>
                                <div class="col-xs-8 text-right">
                                    <span> {{ __('accumulated_fund.total_promotions') }} </span>
                                    <h2 class="font-bold">{{ number_format($stats['total_promotions']) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="widget style1 bg-warning">
                            <div class="row">
                                <div class="col-xs-4">
                                    <i class="fa fa-check-circle fa-2x"></i>
                                </div>
                                <div class="col-xs-8 text-right">
                                    <span> {{ __('accumulated_fund.active_promotions') }} </span>
                                    <h2 class="font-bold">{{ number_format($stats['active_promotions']) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Giao dịch chờ phê duyệt -->
                @if($pendingDeposits->count() > 0)
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5>⏳ {{ __('accumulated_fund.pending_transactions') }}</h5>
                            </div>
                            <div class="ibox-content">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>{{ __('accumulated_fund.transaction_code') }}</th>
                                                <th>{{ __('accumulated_fund.customer') }}</th>
                                                <th>{{ __('accumulated_fund.amount') }}</th>
                                                <th>{{ __('accumulated_fund.promotion') }}</th>
                                                <th>{{ __('accumulated_fund.created_at') }}</th>
                                                <th>{{ __('accumulated_fund.actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($pendingDeposits as $transaction)
                                            <tr>
                                                <td>{{ $transaction->transaction_code }}</td>
                                                <td>
                                                    <strong>{{ $transaction->customer->name }}</strong><br>
                                                    <small>{{ $transaction->customer->email }}</small>
                                                </td>
                                                <td>
                                                    <strong>{{ number_format($transaction->amount) }} VNĐ</strong>
                                                </td>
                                                <td>
                                                    @if($transaction->promotion)
                                                        <span class="label label-info">{{ $transaction->promotion->code }}</span>
                                                    @else
                                                        <span class="label label-default">{{ __('messages.error.no_data_available') }}</span>
                                                    @endif
                                                </td>
                                                <td>{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                                                <td>
                                                    <a href="{{ route('admin.accumulated-fund.transactions') }}?search={{ $transaction->transaction_code }}" class="btn btn-xs btn-info">
                                                        <i class="fa fa-eye"></i> {{ __('accumulated_fund.view') }}
                                                    </a>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Giao dịch gần đây -->
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5>📋 {{ __('accumulated_fund.recent_transactions') }}</h5>
                            </div>
                            <div class="ibox-content">
                                <div class="table-responsive">
                                    <table class="table table-striped" style="text-align:center;">
                                        <thead>
                                            <tr>
                                                <th style="text-align:center;">{{ __('accumulated_fund.transaction_code') }}</th>
                                                <th style="text-align:center;">{{ __('accumulated_fund.customer') }}</th>
                                                <th style="text-align:center;">{{ __('accumulated_fund.transaction_type') }}</th>
                                                <th style="text-align:center;">{{ __('accumulated_fund.amount') }}</th>
                                                <th style="text-align:center;">{{ __('accumulated_fund.status') }}</th>
                                                <th style="text-align:center;">{{ __('accumulated_fund.created_at') }}</th>
                                                <th style="text-align:center;">{{ __('accumulated_fund.actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($recentTransactions as $transaction)
                                            <tr style="text-align:center; vertical-align:middle;">
                                                <td>{{ $transaction->transaction_code }}</td>
                                                <td>
                                                    <strong>{{ $transaction->customer->name }}</strong><br>
                                                    <small>{{ $transaction->customer->email }}</small>
                                                </td>
                                                <td>
                                                    @php
                                                        $typeClass = $transaction->type === 'deposit' ? 'badge-info' : ($transaction->type === 'payment' ? 'badge-warning' : 'badge-primary');
                                                    @endphp
                                                    <span class="badge {{ $typeClass }}" style="font-size: 14px; border-radius: 15px; padding: 2px 16px; font-weight: 500;">
                                                        {{ $transaction->type_name }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @php
                                                        $isPositive = in_array($transaction->type, ['deposit', 'bonus', 'refund']);
                                                    @endphp
                                                    <strong class="{{ $isPositive ? 'text-success' : 'text-danger' }}">
                                                        {{ $isPositive ? '+' : '-' }}{{ number_format($transaction->amount) }} VNĐ
                                                    </strong>
                                                </td>
                                                <td>
                                                    <span class="label label-{{ $transaction->status === 'completed' ? 'success' : ($transaction->status === 'pending' ? 'warning' : 'danger') }}">
                                                        {{ $transaction->status_name }}
                                                    </span>
                                                </td>
                                                <td>{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                                                <td>
                                                    <a href="{{ route('admin.accumulated-fund.transactions') }}?search={{ $transaction->transaction_code }}" class="btn btn-xs btn-info">
                                                        <i class="fa fa-eye"></i> {{ __('accumulated_fund.view') }}
                                                    </a>
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="7" class="text-center">{{ __('accumulated_fund.empty') }}</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Menu quản lý -->
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5>🔧 {{ __('accumulated_fund.system_management') }}</h5>
                            </div>
                            <div class="ibox-content">
                                <div class="row">
                                    <div class="col-md-3">
                                        <a href="{{ route('admin.accumulated-fund.transactions') }}" class="btn btn-primary btn-block">
                                            <i class="fa fa-list"></i> {{ __('accumulated_fund.manage_transactions') }}
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="{{ route('admin.accumulated-fund.funds') }}" class="btn btn-success btn-block">
                                            <i class="fa fa-piggy-bank"></i> {{ __('accumulated_fund.funds_list') }}
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="{{ route('admin.accumulated-fund.promotions') }}" class="btn btn-warning btn-block">
                                            <i class="fa fa-gift"></i> {{ __('accumulated_fund.manage_promotions') }}
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="{{ route('admin.accumulated-fund.reports') }}" class="btn btn-secondary btn-block">
                                            <i class="fa fa-chart-bar"></i> {{ __('accumulated_fund.reports_statistics') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


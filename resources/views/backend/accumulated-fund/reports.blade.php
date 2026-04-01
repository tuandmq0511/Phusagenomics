@extends('backend.dashboard.layout')

@section('title', __('accumulated_fund.reports_title'))

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => __('accumulated_fund.reports_title')])

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>{{ __('accumulated_fund.reports_title') }}</h5>
                    <div class="ibox-tools">
                        <a href="{{ route('admin.accumulated-fund.index') }}" class="btn btn-secondary">
                            <i class="fa fa-arrow-left"></i> {{ __('accumulated_fund.back') }}
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    <!-- Date Range Filter -->
                    <form method="GET" action="{{ route('admin.accumulated-fund.reports') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <label for="date_from">{{ __('accumulated_fund.date_from') }}</label>
                                <input type="date" name="date_from" id="date_from" class="form-control" 
                                       value="{{ $dateFrom instanceof \Carbon\Carbon ? $dateFrom->format('Y-m-d') : $dateFrom }}">
                            </div>
                            <div class="col-md-3">
                                <label for="date_to">{{ __('accumulated_fund.date_to') }}</label>
                                <input type="date" name="date_to" id="date_to" class="form-control" 
                                       value="{{ $dateTo instanceof \Carbon\Carbon ? $dateTo->format('Y-m-d') : $dateTo }}">
                            </div>
                            <div class="col-md-3">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-filter"></i> {{ __('accumulated_fund.filter') }}
                                    </button>
                                    <a href="{{ route('admin.accumulated-fund.reports') }}" class="btn btn-secondary">
                                        <i class="fa fa-refresh"></i> {{ __('accumulated_fund.reset') }}
                                    </a>
                                    <a href="{{ route('admin.accumulated-fund.reports.export', request()->query()) }}" class="btn btn-success">
                                        <i class="fa fa-file-excel-o"></i> {{ __('accumulated_fund.export_excel') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-lg-3 col-6">
                            <div class="widget style1 bg-info">
                                <div class="row">
                                    <div class="col-xs-4">
                                        <i class="fa fa-money fa-3x"></i>
                                    </div>
                                    <div class="col-xs-8 text-right">
                                        <span>{{ __('accumulated_fund.total_deposits_vnd') }}</span>
                                        <h2 class="font-bold">{{ number_format($stats['total_deposits']) }}</h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="widget style1 bg-danger">
                                <div class="row">
                                    <div class="col-xs-4">
                                        <i class="fa fa-credit-card fa-3x"></i>
                                    </div>
                                    <div class="col-xs-8 text-right">
                                        <span>{{ __('accumulated_fund.total_payments_vnd') }}</span>
                                        <h2 class="font-bold">{{ number_format($stats['total_payments']) }}</h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="widget style1 bg-success">
                                <div class="row">
                                    <div class="col-xs-4">
                                        <i class="fa fa-undo fa-3x"></i>
                                    </div>
                                    <div class="col-xs-8 text-right">
                                        <span>{{ __('accumulated_fund.total_refunded_vnd') }}</span>
                                        <h2 class="font-bold">{{ number_format($stats['total_refunded']) }}</h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="widget style1 bg-warning">
                                <div class="row">
                                    <div class="col-xs-4">
                                        <i class="fa fa-gift fa-3x"></i>
                                    </div>
                                    <div class="col-xs-8 text-right">
                                        <span>{{ __('accumulated_fund.promotions_vnd') }}</span>
                                        <h2 class="font-bold">{{ number_format($stats['total_promotional_balance']) }}</h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-lg-3 col-6">
                            <div class="widget style1" style="background: #1c84c6;">
                                <div class="row">
                                    <div class="col-xs-4">
                                        <i class="fa fa-check-circle fa-3x"></i>
                                    </div>
                                    <div class="col-xs-8 text-right">
                                        <span>{{ __('accumulated_fund.completed') }}</span>
                                        <h2 class="font-bold">{{ $stats['completed_deposits'] }}</h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="widget style1" style="background: #f8ac59;">
                                <div class="row">
                                    <div class="col-xs-4">
                                        <i class="fa fa-clock-o fa-3x"></i>
                                    </div>
                                    <div class="col-xs-8 text-right">
                                        <span>{{ __('accumulated_fund.pending') }}</span>
                                        <h2 class="font-bold">{{ $stats['pending_deposits'] }}</h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Chart -->
                    <div class="row">
                        <div class="col-12">
                            <div class="ibox">
                                <div class="ibox-title">
                                    <h5>{{ __('accumulated_fund.daily_transaction_chart') }}</h5>
                                </div>
                                <div class="ibox-content">
                                    <canvas id="transactionChart" style="height: 300px;"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Detailed Statistics -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="ibox">
                                <div class="ibox-title">
                                    <h5>{{ __('accumulated_fund.transaction_type_stats') }}</h5>
                                </div>
                                <div class="ibox-content">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>{{ __('accumulated_fund.transaction_type') }}</th>
                                                <th>{{ __('accumulated_fund.quantity') }}</th>
                                                <th>{{ __('accumulated_fund.total_amount_vnd') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>{{ __('accumulated_fund.deposit') }}</td>
                                                <td>{{ $stats['completed_deposits'] }}</td>
                                                <td>{{ number_format($stats['total_deposits']) }}</td>
                                            </tr>
                                            <tr>
                                                <td>{{ __('accumulated_fund.payment') }}</td>
                                                <td>-</td>
                                                <td>{{ number_format($stats['total_payments']) }}</td>
                                            </tr>
                                            <tr>
                                                <td>{{ __('accumulated_fund.refund') }}</td>
                                                <td>-</td>
                                                <td>{{ number_format($stats['total_refunded']) }}</td>
                                            </tr>
                                            <tr>
                                                <td>{{ __('accumulated_fund.bonus') }}</td>
                                                <td>-</td>
                                                <td>{{ number_format($stats['total_promotional_balance']) }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="ibox">
                                <div class="ibox-title">
                                    <h5>{{ __('accumulated_fund.status_stats') }}</h5>
                                </div>
                                <div class="ibox-content">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>{{ __('accumulated_fund.status') }}</th>
                                                <th>{{ __('accumulated_fund.quantity') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>{{ __('accumulated_fund.completed') }}</td>
                                                <td>{{ $stats['completed_deposits'] }}</td>
                                            </tr>
                                            <tr>
                                                <td>{{ __('accumulated_fund.pending') }}</td>
                                                <td>{{ $stats['pending_deposits'] }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Prepare chart data
const chartData = @json($dailyStats);
const labels = [];
const depositData = [];
const paymentData = [];
const refundData = [];
const bonusData = [];

// Group data by date and type
const groupedData = {};
chartData.forEach(item => {
    if (!groupedData[item.date]) {
        groupedData[item.date] = { deposit: 0, payment: 0, refund: 0, bonus: 0 };
    }
    groupedData[item.date][item.type] = item.total;
});

// Prepare datasets
Object.keys(groupedData).forEach(date => {
    labels.push(new Date(date).toLocaleDateString('vi-VN'));
    depositData.push(groupedData[date].deposit);
    paymentData.push(groupedData[date].payment);
    refundData.push(groupedData[date].refund);
    bonusData.push(groupedData[date].bonus);
});

// Create chart
const ctx = document.getElementById('transactionChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [
            {
                label: @json(__('accumulated_fund.deposit')),
                data: depositData,
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.1
            },
            {
                label: @json(__('accumulated_fund.payment')),
                data: paymentData,
                borderColor: 'rgb(255, 99, 132)',
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                tension: 0.1
            },
            {
                label: @json(__('accumulated_fund.refund')),
                data: refundData,
                borderColor: 'rgb(54, 162, 235)',
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                tension: 0.1
            },
            {
                label: @json(__('accumulated_fund.bonus')),
                data: bonusData,
                borderColor: 'rgb(255, 205, 86)',
                backgroundColor: 'rgba(255, 205, 86, 0.2)',
                tension: 0.1
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return new Intl.NumberFormat('vi-VN').format(value) + ' VNĐ';
                    }
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ' + 
                               new Intl.NumberFormat('vi-VN').format(context.parsed.y) + ' VNĐ';
                    }
                }
            }
        }
    }
});
</script>
@endsection


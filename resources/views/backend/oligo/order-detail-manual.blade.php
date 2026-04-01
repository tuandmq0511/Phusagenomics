@extends('backend.dashboard.layout')

@section('content')
@php
    $totalAmount = collect($items)->sum(function ($item) {
        return (float)($item['thanh_tien'] ?? 0) ?: ((float)($item['don_gia'] ?? 0) * (int)($item['sl'] ?? 1));
    });
    $totalRows = count($items);
@endphp
<div class="ibox">
    <div class="ibox-title">
        <h5>{{ __('order.backend.product_detail.title', ['code' => $orderCode ?: ('#'.$order->id)]) }}</h5>
        @if(!empty($productName))
            <div class="mt-1 text-muted">{{ __('order.backend.product_detail.product_label') }} {{ $productName }}</div>
        @endif
    </div>
    <div class="ibox-content">
        {{-- Summary block — cùng cấu trúc như OLI (order-detail) --}}
        @if($totalRows > 0)
            <div class="oligo-summary" style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #007bff;">
                <div class="row">
                    <div class="col-md-4">
                        <p><strong>{{ __('order.backend.product_detail.total_rows') }}</strong> <span class="text-primary" style="font-size: 1.1em;">{{ $totalRows }}</span></p>
                        <p><strong>{{ __('order.backend.product_detail.product_type_label') }}</strong> {{ $productName }}</p>
                        <p><strong>Product Type:</strong> <span class="badge badge-primary">ser</span></p>
                    </div>
                    <div class="col-md-4">
                        <p><strong>{{ __('order.backend.product_detail.total_goods') }}</strong> {{ number_format($totalAmount) }}{{ __('order.backend.index.currency_suffix') }}</p>
                    </div>
                    <div class="col-md-4" style="text-align: right;">
                        <p style="margin-bottom: 10px; color: #666;">{{ __('order.backend.product_detail.total_amount_label') }}</p>
                        <p style="font-size: 2em; color: #28a745; font-weight: bold; margin: 0; line-height: 1.2;">
                            {{ number_format($totalAmount) }}<span style="font-size: 0.6em;">{{ __('order.backend.index.currency_suffix') }}</span>
                        </p>
                        <p style="margin-top: 5px; color: #999; font-size: 0.9em;">
                            {{ __('order.backend.product_detail.includes_surcharge') }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        {{-- Bảng chi tiết — cùng wrapper/style như OLI --}}
        <div class="oligo-table-wrapper" style="overflow-x: auto;">
            <table class="table table-bordered table-striped oligo-table">
                <thead>
                    <tr>
                        <th>{{ __('order.backend.product_detail.table_stt') }}</th>
                        <th>{{ __('order.backend.product_detail.table_name') }}</th>
                        <th>{{ __('order.backend.product_detail.table_description') }}</th>
                        <th>{{ __('order.backend.product_detail.table_length') }}</th>
                        <th>{{ __('order.backend.product_detail.table_weight') }}</th>
                        <th>{{ __('order.backend.product_detail.table_uom') }}</th>
                        <th class="text-right">Đơn giá</th>
                        <th class="text-center">{{ __('order.backend.product_detail.table_qty') }}</th>
                        <th class="text-right">{{ __('order.backend.product_detail.table_total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                    <tr>
                        <td>{{ $item['stt'] ?? '' }}</td>
                        <td>{{ $item['ten'] ?? '' }}</td>
                        <td>{{ $item['mo_ta'] ?? '' }}</td>
                        <td>{{ $item['chieu_dai'] ?? '' }}</td>
                        <td>{{ $item['khoi_luong'] ?? '' }}</td>
                        <td>{{ $item['dvt'] ?? '' }}</td>
                        <td class="text-right">{{ number_format($item['don_gia'] ?? 0, 0, ',', '.') }}{{ __('order.backend.index.currency_suffix') }}</td>
                        <td class="text-center">{{ $item['sl'] ?? 1 }}</td>
                        <td class="text-right">{{ number_format($item['thanh_tien'] ?? 0, 0, ',', '.') }}{{ __('order.backend.index.currency_suffix') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="font-weight-bold">
                        <td colspan="8" class="text-right">{{ __('order.backend.product_detail.total_all') }}</td>
                        <td class="text-right">{{ number_format($totalAmount, 0, ',', '.') }}{{ __('order.backend.index.currency_suffix') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if($totalRows > 0)
            <div class="mt-4 mb-4" style="padding: 15px; background: #ffffff; border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 15px; color: #495057; font-weight: 500; text-align: center;">
                    📊 {{ __('order.backend.product_detail.showing_rows', ['count' => $totalRows]) }}
                </div>
            </div>
        @endif

        <div class="mt-3">
            <a href="{{ route('admin.oligo.export') }}?order_id={{ $order->id }}&order_product_id={{ $orderProduct->id }}&po_code={{ urlencode($orderCode) }}&product_name={{ urlencode($productName) }}&product_type=ser" class="btn btn-success" target="_blank">
                <i class="fa fa-download"></i> {{ __('order.backend.product_detail.export_excel') }}
            </a>
        </div>
    </div>
</div>
@endsection

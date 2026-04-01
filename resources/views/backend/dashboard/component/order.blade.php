<div class="ibox">
    <div class="ibox-title">
        <h5>{{ __('dashboard.new_orders_list') }}</h5>
    </div>
    <div class="ibox-content">
        <div class="mb10"><div class="text-danger" style="font-size:12px;"><i>{{ __('dashboard.footnote_discount') }}</i></div></div>
        <table class="table table-striped table-bordered order-table">
            <thead>
            <tr>
                <th class="text-right">{{ __('dashboard.th_code') }}</th>
                <th class="text-right">{{ __('dashboard.th_created_at') }}</th>
                <th class="text-right">{{ __('dashboard.th_customer') }}</th>
                <th class="text-right">{{ __('dashboard.th_discount') }}</th>
                <th class="text-right">{{ __('dashboard.th_total') }}</th>
            </tr>
            </thead>
            <tbody>
                @if(isset($newOrders) && is_object($newOrders))
                    @foreach($newOrders as $order)
                    <tr>
                        <td class="text-right">
                            <a href="{{ route('order.detail', $order->id) }}">{{ $order->code }}</a>
                        </td>
                        <td class="text-right">
                            {{ convertDateTime($order->created_at, 'd-m-Y') }}
                        </td>
                        <td class="text-right">
                            {{ $order->customer->name ?? $order->fullname }}
                        </td>
                        <td class="text-right order-discount">
                            {{ convert_price($order->promotion['discount'] ?? 0, true) }}
                        </td>
                        <td class="text-right order-total">
                            {{ convert_price($order->cart['cartTotal'] ?? 0, true) }}
                        </td>
                    </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
    </div>
</div>

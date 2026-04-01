<table class="table table-striped table-bordered">
    <thead>
    <tr>
        <th>
            <input type="checkbox" value="" id="checkAll" class="input-checkbox">
        </th>
        <th>{{ __('messages.promotion.index.col_program_name') }}</th>
        <th>{{ __('messages.promotion.index.col_discount') }}</th>
        <th>{{ __('messages.promotion.index.col_information') }}</th>
        <th>{{ __('messages.promotion.index.col_start_date') }}</th>
        <th>{{ __('messages.promotion.index.col_end_date') }}</th>
        @include('backend.dashboard.component.languageTh')
        <th class="text-center">{{ __('account.status') }}</th>
        <th class="text-center">{{ __('account.actions') }}</th>
    </tr>
    </thead>
    <tbody>
        @if(isset($promotions) && is_object($promotions))
            @foreach($promotions as $key => $promotion)
            @php
                $startDate = convertDateTime($promotion->startDate);
                $endDate = convertDateTime($promotion->endDate);
                $status = '';
                if($promotion->endDate != NULL && strtotime($promotion->endDate) - strtotime(now()) <= 0){
                    $status = '<span class="text-danger text-small">' . __('messages.common.expired') . '</span>';
                }
            @endphp
            <tr >
                <td>
                    <input type="checkbox" value="{{ $promotion->id }}" class="input-checkbox checkBoxItem">
                </td>
                <td>
                    <div>{{ $promotion->name }} {!! $status !!} </div> 
                    <div class="text-small text-success">{{ __('messages.promotion.index.code') }}: {{ $promotion->code }}</div> 
                </td>
                <td>
                    <div class="discount-information text-center">
                        @if($promotion->method === 'voucher')
                            <div class="voucher-info">
                                <div class="discount-value">
                                    <strong>{{ number_format($promotion->discountValue) }}{{ $promotion->discountType === 'percent' ? '%' : 'đ' }}</strong>
                                </div>
                                @if($promotion->maxDiscountValue > 0)
                                    <div class="max-discount text-small text-muted">
                                        {{ __('messages.promotion.index.max') }}: {{ number_format($promotion->maxDiscountValue) }}đ
                                    </div>
                                @endif
                                @if($promotion->usage_limit > 0)
                                    <div class="usage-info text-small">
                                        <span class="text-success">{{ $promotion->used_count }}</span>/<span class="text-primary">{{ $promotion->usage_limit }}</span> {{ __('messages.promotion.index.times') }}
                                    </div>
                                @else
                                    <div class="usage-info text-small text-success">{{ __('messages.promotion.index.unlimited') }}</div>
                                @endif
                            </div>
                        @else
                            {!! renderDiscountInformation($promotion);  !!}
                        @endif
                    </div>
                </td>
                
                <td>
                    <div class="promotion-method">
                        <span class="method-badge method-{{ $promotion->method }}">
                            {{ __('module.promotion.' . $promotion->method, [], app()->getLocale()) !== 'module.promotion.' . $promotion->method ? __('module.promotion.' . $promotion->method) : ucfirst(str_replace('_', ' ', $promotion->method)) }}
                        </span>
                        @if($promotion->method === 'voucher')
                            <div class="voucher-status mt5">
                                @if($promotion->usage_limit > 0)
                                    @if($promotion->used_count >= $promotion->usage_limit)
                                        <span class="badge badge-danger">{{ __('messages.promotion.index.exhausted') }}</span>
                                    @else
                                        <span class="badge badge-success">{{ __('messages.promotion.index.remaining', ['count' => $promotion->usage_limit - $promotion->used_count]) }}</span>
                                    @endif
                                @else
                                    <span class="badge badge-info">{{ __('messages.promotion.index.unlimited') }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </td>
                <td>
                    {{ $startDate }}
                </td>
                <td>
                    {{ ($promotion->neverEndDate === 'accept') ? __('messages.promotion.index.never_end') : $endDate; }}
                </td>
                @foreach($languages as $language)
                    @if(session('app_locale') === $language->canonical)
                        @continue
                    @endif
                    @php
                        $translated = is_array($promotion->description ?? null) && isset($promotion->description[$language->id]) && !empty($promotion->description[$language->id]);
                    @endphp
                    <td class="text-center">
                        <a class="{{ $translated ? '' : 'text-danger' }}"
                           href="{{ route('promotion.translate', ['languageId' => $language->id, 'id' => $promotion->id]) }}">
                            {{ $translated ? __('messages.translated_status_done') : __('messages.translated_status_pending') }}
                        </a>
                    </td>
                @endforeach
                <td class="text-center js-switch-{{ $promotion->id }}"> 
                    <input type="checkbox" value="{{ $promotion->publish }}" class="js-switch status " data-field="publish" data-model="{{ $config['model'] }}" {{ ($promotion->publish == 2) ? 'checked' : '' }} data-modelId="{{ $promotion->id }}" />
                </td>
                <td class="text-center"> 
                    <a href="{{ route('promotion.edit', $promotion->id) }}" class="btn btn-success"><i class="fa fa-edit"></i></a>
                    <a href="{{ route('promotion.delete', $promotion->id) }}" class="btn btn-danger"><i class="fa fa-trash"></i></a>
                </td>
            </tr>
            @endforeach
        @endif
    </tbody>
</table>
{{  $promotions->links('pagination::bootstrap-4') }}

<style>
.method-badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    text-transform: uppercase;
}

.method-voucher {
    background-color: #e3f2fd;
    color: #1976d2;
    border: 1px solid #bbdefb;
}

.method-order_amount_range {
    background-color: #f3e5f5;
    color: #7b1fa2;
    border: 1px solid #e1bee7;
}

.method-product_and_quantity {
    background-color: #e8f5e8;
    color: #388e3c;
    border: 1px solid #c8e6c9;
}

.voucher-info {
    text-align: center;
}

.voucher-info .discount-value {
    font-size: 16px;
    font-weight: bold;
    color: #2e7d32;
}

.voucher-info .max-discount {
    font-size: 11px;
    margin-top: 2px;
}

.voucher-info .usage-info {
    margin-top: 4px;
}

.badge {
    display: inline-block;
    padding: 2px 6px;
    font-size: 10px;
    font-weight: 500;
    border-radius: 3px;
    text-transform: uppercase;
}

.badge-success {
    background-color: #d4edda;
    color: #155724;
}

.badge-danger {
    background-color: #f8d7da;
    color: #721c24;
}

.badge-info {
    background-color: #d1ecf1;
    color: #0c5460;
}

.mt5 {
    margin-top: 5px;
}
</style>

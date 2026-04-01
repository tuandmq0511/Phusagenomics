@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['create']['title']])
@include('backend.dashboard.component.formError')
@php
    $url = ($config['method'] == 'create') ? route('promotion.store') : route('promotion.update', $promotion->id);
@endphp
<form action="{{ $url }}" method="post" class="box">
    @csrf
    <div class="wrapper wrapper-content animated fadeInRight promotion-wrapper">
        <div class="row">
            <div class="col-lg-8">
                @include('backend.promotion.component.general', ['model' => ($promotion) ?? null])
                @include('backend.promotion.promotion.component.detail')
            </div>
            @include('backend.promotion.component.aside', ['model' => ($promotion) ?? null])
        </div>
        <div class="text-right mb15">
            <button class="btn btn-primary" type="submit" name="send" value="send">{{ __('messages.promotion.form.save') }}</button>
        </div>
    </div>
</form>
@include('backend.promotion.promotion.component.popup')



@php
    $promotionI18n = [
        'multi_select_placeholder' => __('messages.searchInput'),
        'currency_vnd_symbol' => 'đ',
        'amount_from' => __('messages.promotion.form.amount_from'),
        'amount_to' => __('messages.promotion.form.amount_to'),
        'discount' => __('messages.promotion.index.col_discount'),
        'add_condition' => __('messages.promotion.form.add_condition'),
        'apply_product' => __('messages.promotion.form.apply_product'),
        'buy_product' => __('messages.promotion.form.buy_product'),
        'minimum' => __('messages.promotion.form.minimum'),
        'promotion_limit' => __('messages.promotion.form.promotion_limit'),
        'search_by_name_or_code' => __('messages.promotion.form.search_by_name_or_code'),
        'discount_value' => __('messages.promotion.form.discount_value'),
        'discount_value_positive' => __('messages.promotion.form.discount_value_positive'),
        'discount_type' => __('messages.promotion.form.discount_type'),
        'discount_type_percent' => __('messages.promotion.form.discount_type_percent'),
        'discount_type_cash' => __('messages.promotion.form.discount_type_cash'),
        'max_discount_value' => __('messages.promotion.form.max_discount_value'),
        'max_discount_placeholder' => __('messages.promotion.form.max_discount_placeholder'),
        'max_discount_hint' => __('messages.promotion.form.max_discount_hint'),
        'usage_limit' => __('messages.promotion.form.usage_limit'),
        'usage_limit_placeholder' => __('messages.promotion.form.usage_limit_placeholder'),
        'usage_limit_hint' => __('messages.promotion.form.unlimited_hint'),
        'used_count' => __('messages.promotion.form.used_count'),
        'used_count_hint' => __('messages.promotion.form.used_count_hint'),
        'product_code' => __('messages.promotion.form.product_code'),
        'inventory' => __('messages.promotion.form.inventory'),
        'can_sell' => __('messages.promotion.form.can_sell'),
        'loading' => __('messages.common.loading'),
    ];
@endphp
<script>
window.promotionI18n = @json($promotionI18n);
</script>

<input 
    type="hidden" 
    class="preload_promotionMethod" 
    value="{{ old('method', ($promotion->method) ?? null) }}"
>
<input 
    type="hidden" 
    class="preload_select-product-and-quantity" 
    value="{{ old('module_type', ($promotion->discountInformation['info']['model']) ?? null) }}"
>
<input 
    type="hidden" 
    class="input_order_amount_range" 
    value="{{ json_encode(old('promotion_order_amount_range', ($promotion->discountInformation['info']) ?? null)) }}"
>
<input 
    type="hidden"
    class="input_product_and_quantity"
    value="{{ json_encode(old('product_and_quantity', ($promotion->discountInformation['info']) ?? null)) }}"
>
<input 
    type="hidden"
    class="input_object"
    value="{{ json_encode(old('object', ($promotion->discountInformation['info']['object']) ?? null )) }}"
>
<input 
    type="hidden"
    class="input_voucher"
    value="{{ json_encode(old('voucher', ($promotion->discountInformation['info']) ?? null )) }}"
>
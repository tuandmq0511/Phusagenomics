<div class="panel-foot mt30 pay">
    <div class="cart-summary mb20">
        <div class="cart-summary-item">
            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                <span class="summay-title">{{ __('messages.cart.subtotal') }}</span>
                <div class="summary-value" id="cart-subtotal">
                    {{ (count($carts) && !is_null($carts) && isset($cartCaculate['cartSubtotal'])) ? convert_price($cartCaculate['cartSubtotal'], true) : 0 }}đ
                </div>
            </div>
        </div>
        <div class="cart-summary-item">
            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                <span class="summay-title">
                    @if(session('applied_voucher'))
                        Voucher ({{ session('applied_voucher')['code'] ?? '' }})
                    @else
                        {{ __('messages.cart.discount') }}
                    @endif
                </span>
                <div class="summary-value discount-value">
                    @if($cartPromotion['discount'] > 0)
                        -{{ convert_price($cartPromotion['discount'], true) }}đ
                    @else
                        0đ
                    @endif
                </div>
            </div>
        </div>
        <div class="cart-summary-item">
            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                <span class="summay-title">{{ __('messages.cart.shipping_fee') }}</span>
                <div class="summary-value" id="shipping-cost">{{ __('messages.cart.calculate_by_shipping_address') }}</div>
            </div>
        </div>
        {{-- ✅ Giá sản phẩm đã bao gồm VAT, không hiển thị VAT riêng --}}
        <div class="cart-summary-item">
            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                <span class="summay-title bold">{{ __('messages.cart.total') }}</span>
                <div class="summary-value cart-total">{{ (count($carts) && !is_null($carts) ) ? convert_price($cartCaculate['total'], true) : 0   }}đ</div>
            </div>
        </div>
        <div class="buy-more">
            <a href="{{ write_url('san-pham') }}" class="btn-buymore">{{ __('messages.cart.select_more_products') }}</a>
        </div>
    </div>
</div>
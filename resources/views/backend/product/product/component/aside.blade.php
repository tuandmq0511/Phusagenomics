<div class="ibox w">
    <div class="ibox-title">
        <h5>{{ __('messages.parent') }}</h5>
    </div>
    <div class="ibox-content">
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="form-row">
                    <select name="product_catalogue_id" class="form-control setupSelect2" id="">
                        @foreach($dropdown as $key => $val)
                        <option {{ 
                            $key == old('product_catalogue_id', (isset($product->product_catalogue_id)) ? $product->product_catalogue_id : '') ? 'selected' : '' 
                            }} value="{{ $key }}">{{ $val }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        @php
            $catalogue = [];
            if(isset($product)){
                foreach($product->product_catalogues as $key => $val){
                    $catalogue[] = $val->id;
                }
            }
        @endphp
        <div class="row">
            <div class="col-lg-12">
                <div class="form-row">
                    <label class="control-label">{{ __('messages.subparent') }}</label>
                    <select multiple name="catalogue[]" class="form-control setupSelect2" id="">
                        @foreach($dropdown as $key => $val)
                        <option 
                            @if(is_array(old('catalogue', (
                                isset($catalogue) && count($catalogue)) ?   $catalogue : [])
                                ) && isset($product->product_catalogue_id) && $key !== $product->product_catalogue_id &&  in_array($key, old('catalogue', (isset($catalogue)) ? $catalogue : []))
                            )
                            selected
                            @endif value="{{ $key }}">{{ $val }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="ibox w">
    <div class="ibox-title">
        <h5>{{ __('messages.product.information') }}</h5>
    </div>
    <div class="ibox-content">
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="form-row">
                    <label for="">{{ __('messages.product.code') }}</label>
                    <input 
                        type="text"
                        name="code"
                        value="{{ old('code', ($product->code) ?? time()) }}"
                        class="form-control"
                    >
                </div>
            </div>
        </div>
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="form-row">
                    <label for="">{{ __('messages.product.made_in') }}</label>
                    <input 
                        type="text"
                        name="made_in"
                        value="{{ old('made_in', ($product->made_in) ?? null) }}"
                        class="form-control "
                    >
                </div>
            </div>
        </div>
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="form-row">
                    <label for="">{{ __('messages.product.price') }}</label>
                    <input 
                        type="text"
                        name="price"
                        value="{{ old('price', (isset($product)) ? number_format($product->price, 0 , ',', '.') : '') }}"
                        class="form-control int"
                    >
                </div>
            </div>
        </div>
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="form-row">
                    <label for="min_order_quantity">{{ __('product.backend.form.min_order_qty') }}</label>
                    <input 
                        type="number"
                        name="min_order_quantity"
                        id="min_order_quantity"
                        value="{{ old('min_order_quantity', ($product->min_order_quantity ?? null)) }}"
                        class="form-control int"
                        min="1"
                        placeholder="{{ __('product.backend.form.min_order_qty_placeholder') }}"
                    >
                    <small class="text-muted">
                        {{ __('product.backend.form.min_order_qty_note') }}
                    </small>
                </div>
            </div>
        </div>
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="form-row">
                    <label for="">VAT Rate (%)</label>
                    <input 
                        type="number"
                        name="vat_rate"
                        id="vat_rate"
                        value="{{ old('vat_rate', (isset($product) && $product->vat_rate !== null) ? rtrim(rtrim(number_format($product->vat_rate, 2, '.', ''), '0'), '.') : 10) }}"
                        class="form-control"
                        min="0"
                        max="100"
                        step="0.01"
                        placeholder="10"
                        required
                    >
                </div>
            </div>
        </div>
        <div class="form-row mb20">
            <label for="" class="control-label text-left">{{ __('product.backend.form.warranty_time') }}</label>
            <div class="guarantee">
                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                    <input 
                        type="text"
                        name="guarantee"
                        value="{{ old('guarantee', $product->guarantee  ?? null) }}"
                        class="text-right form-control int"
                        placeholder=""
                        autocomplete="off"
                        style="margin-right:10px;"
                    >
                    <select class="setupSelect2" name="" id="">
                        <option value="month">{{ __('product.backend.form.month') }}</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="form-row">
            <label for="">{{ __('product.backend.form.embed_code') }}</label>
            <textarea 
                type="text"
                name="iframe"
                class="form-control"
                style="height:168px;"
            >{{ old('iframe', ($product->iframe) ?? '') }}</textarea>
        </div>
        <div class="form-row mb20">
            <div class="uk-flex uk-flex-middle">
                <input 
                    type="checkbox" 
                    name="require_express_delivery" 
                    value="1"
                    id="require_express_delivery"
                    {{ old('require_express_delivery', ($product->require_express_delivery ?? false)) ? 'checked' : '' }}
                    style="margin-right: 8px; transform: scale(1.2);"
                >
                <label for="require_express_delivery" style="margin: 0; cursor: pointer;">
                    <strong>{{ __('product.backend.form.require_express_title') }}</strong>
                    <br><small style="color: #666;">{{ __('product.backend.form.require_express_note') }}</small>
                </label>
            </div>
        </div>
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="form-row">
                    <label for="processing_deadline_days">{{ __('product.backend.form.processing_deadline_days') }}</label>
                    <input 
                        type="number"
                        name="processing_deadline_days"
                        value="{{ old('processing_deadline_days', ($product->processing_deadline_days ?? null)) }}"
                        class="form-control int"
                        min="0"
                        placeholder="{{ __('product.backend.form.processing_deadline_placeholder') }}"
                    >
                    <small class="text-muted">{{ __('product.backend.form.processing_deadline_note') }}</small>
                </div>
            </div>
        </div>
    </div>
</div>
@include('backend.dashboard.component.publish', ['model' => ($product) ?? null])

@if(!empty($product->qrcode))
<div class="ibox w">
    <div class="ibox-title">
        <h5>{{ __('product.backend.form.qrcode') }}</h5>
    </div>
    <div class="ibox-content qrcode">
        <div class="row">
            <div class="col-lg-12">
                <div class="form-row">
                    {!! $product->qrcode !!}
                </div>
            </div>
        </div>
    </div>
</div>
@endif
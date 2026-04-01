<div class="ibox">
    <div class="ibox-title">
        <h5>{{ __('messages.promotion.form.detail_settings') }}</h5>
    </div>
    <div class="ibox-content">
        <div class="form-row">
            <div class="fix-label" for="">{{ __('messages.promotion.form.choose_method') }}</div>
            <select name="method" class="setupSelect2 promotionMethod" id="">
                <option value="none">{{ __('messages.promotion.form.choose_method_placeholder') }}</option>
                @foreach(__('module.promotion') as $key => $val)
                    <option value="{{ $key }}"> {{ $val }} </option>
                @endforeach
            </select>
        </div>
        <div class="promotion-container">
            
        </div>
    </div>
</div>
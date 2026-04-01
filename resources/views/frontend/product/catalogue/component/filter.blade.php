<div class="filter">
    <div class="uk-flex uk-flex-middle">
        <div class="filter-widget mr20">
            <div class="uk-flex uk-flex-middle">
                {{-- <a href="" class="view-grid active"><i class="fi-rs-grid"></i></a>
                <a href="" class="view-grid view-list"><i class="fi-rs-list"></i></a> --}}
                <div class="filter-button ml10 mr20">
                    <a href="" class="btn-filter uk-flex uk-flex-middle">
                        <i class="fi-rs-filter mr5"></i>
                        <span>{{ __('messages.product_filter.filter') }}</span>
                    </a>
                </div>
               
            </div>
        </div>
        <div class="perpage uk-flex uk-flex-middle">
            <div class="filter-text">{{ __('messages.product_filter.show') }}</div>
            <select name="perpage" id="perpage" class="nice-select">
                @for($i = 20; $i <= 100; $i+=20)
                <option value="{{ $i }}"> {{ $i }} {{ __('messages.product_filter.products') }} </option>
                @endfor
            </select>
        </div>
        {{-- <div class="sorting">
            <select name="sort" class="nice-select filtering" style="display: none;">
                <option value="">{{ __('messages.product_filter.filter_by') }}</option>
                <option value="price:desc">{{ __('messages.product_filter.price_high_to_low') }}</option>
                <option value="price:asc">{{ __('messages.product_filter.price_low_to_high') }}</option>
                <option value="title:asc">{{ __('messages.product_filter.name_a_to_z') }}</option>
                <option value="title:desc">{{ __('messages.product_filter.name_z_to_a') }}</option>
            </select>
        </div> --}}
    </div>
</div>
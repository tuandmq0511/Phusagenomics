<div class="ibox w">
    <div class="ibox-title">
        <h5>{{ __('messages.parent') }}</h5>
    </div>
    <div class="ibox-content">
        <div class="row">
            <div class="col-lg-12">
                <div class="form-row">
                    <span class="text-danger notice" >*{{ __('messages.parentNotice') }}</span>
                    <select name="parent_id" class="form-control setupSelect2" id="">
                        @foreach($dropdown as $key => $val)
                        <option {{ 
                            $key == old('parent_id', (isset($productCatalogue->parent_id)) ? $productCatalogue->parent_id : '') ? 'selected' : '' 
                            }} value="{{ $key }}">{{ $val }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="ibox w">
    <div class="ibox-title">
        <h5>{{ __('product.backend.catalogue.group_title') }} <span class="text-danger">(*)</span></h5>
    </div>
    <div class="ibox-content">
        <div class="row">
            <div class="col-lg-12">
                <div class="form-row">
                    <span class="text-info notice mb-2" style="display: block;">
                        <i class="fa fa-info-circle"></i> {{ __('product.backend.catalogue.group_hint') }}
                    </span>
                    <select name="product_type" id="product_type_select" class="form-control">
                        <option value="">{{ __('product.backend.catalogue.select_group') }}</option>
                        @php
                            $currentProductType = old('product_type', $productCatalogue->product_type ?? null);
                            // Nếu product_type là null, hiển thị "ALL" được chọn
                            $isAllSelected = ($currentProductType === null || $currentProductType === 'ALL' || $currentProductType === '');
                        @endphp
                        <option value="ALL" {{ $isAllSelected ? 'selected' : '' }}>
                            🌟 {{ __('product.backend.catalogue.all_group') }}
                        </option>
                        <option value="OLI" {{ $currentProductType == 'OLI' ? 'selected' : '' }}>
                            {{ __('product.backend.catalogue.type_oli') }}
                        </option>
                        <option value="BIO" {{ $currentProductType == 'BIO' ? 'selected' : '' }}>
                            {{ __('product.backend.catalogue.type_bio') }}
                        </option>
                        <option value="IST" {{ $currentProductType == 'IST' ? 'selected' : '' }}>
                            {{ __('product.backend.catalogue.type_ist') }}
                        </option>
                        <option value="SER" {{ $currentProductType == 'SER' ? 'selected' : '' }}>
                            {{ __('product.backend.catalogue.type_ser') }}
                        </option>
                    </select>
                    <small class="text-muted mt-1" style="display: block;">
                        <strong>ALL:</strong> {{ __('product.backend.catalogue.all_note') }}<br>
                        <strong>IST/SER/BIO/OLI:</strong> {{ __('product.backend.catalogue.single_group_note') }}
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="ibox w">
    <div class="ibox-title">
        <h5>{{ __('product.backend.catalogue.icon_title') }}</h5>
    </div>
    <div class="ibox-content">
        <div class="row">
            <div class="col-lg-12">
                <div class="form-row">
                    <input 
                        type="text" 
                        name="icon" 
                        value="{{ old('icon', ($productCatalogue->icon) ?? '' ) }}"
                        class="upload-image form-control"
                    >
                </div>
            </div>
        </div>
    </div>
</div>
@include('backend.dashboard.component.publish', ['model' => ($productCatalogue) ?? null])

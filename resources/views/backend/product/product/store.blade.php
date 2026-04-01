@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'][$config['method']]['title'] ?? __('product.backend.form.edit_fallback_title')])
@include('backend.dashboard.component.formError')
@php
    $url = ($config['method'] == 'create') ? route('product.store') : route('product.update', [$product->id, $queryUrl ?? '']);
    $hasVariants = old('has_variants', isset($product) ? ($product->has_variants ?? 0) : 0);
@endphp
<form action="{{ $url }}" method="post" class="box" enctype="multipart/form-data">
    @csrf
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-9">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>{{ __('messages.tableHeading') }}</h5>
                    </div>
                    <div class="ibox-content">
                        @include('backend.dashboard.component.content', ['model' => ($product) ?? null])
                    </div>
                </div>
               @include('backend.dashboard.component.album', ['model' => ($product) ?? null])

               @include('backend.product.product.component.documents', ['product' => ($product) ?? null])

               <div class="ibox">
                    <div class="ibox-title">
                        <h5>{{ __('product.backend.variants.title') }}</h5>
                    </div>
                    <div class="ibox-content">
                        <div class="form-row mb10">
                            <label class="control-label" style="margin-right:10px;">{{ __('product.backend.form.variants_checkbox_label') }}</label>
                            <div class="uk-flex uk-flex-middle">
                                <input 
                                    type="checkbox"
                                    name="has_variants"
                                    value="1"
                                    {{ $hasVariants ? 'checked' : '' }}
                                    style="margin-right:8px;"
                                >
                                <span class="text-muted" style="font-size:13px;">
                                    {{ __('product.backend.form.variants_checkbox_note') }}
                                </span>
                            </div>
                        </div>

                        <div id="product-variants-box" style="{{ $hasVariants ? '' : 'display:none;' }}">
                            @include('backend.product.product.component.variants')
                        </div>
                    </div>
               </div>

               @include('backend.dashboard.component.seo', ['model' => ($product) ?? null])
            </div>
            <div class="col-lg-3">
                @include('backend.product.product.component.aside')
            </div>
        </div>
        @include('backend.dashboard.component.button')
    </div>
</form>

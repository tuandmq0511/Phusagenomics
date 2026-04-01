@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']])
@include('backend.dashboard.component.formError')

@php
    $isProductWithVariants = $option['model'] === 'Product'
        && !empty($object)
        && !empty($object->has_variants)
        && $object->product_variants->count() > 0;

    $variantTransMap = [];
    if ($isProductWithVariants) {
        $targetLangId = (int) $option['languageId'];
        foreach ($object->product_variants as $sv) {
            $variantTransMap[$sv->id] = \Illuminate\Support\Facades\DB::table('product_variant_language')
                ->where('product_variant_id', $sv->id)
                ->where('language_id', $targetLangId)
                ->first();
        }
    }
@endphp

<form action="{{ route('language.storeTranslate') }}" method="post">
    @csrf
    <input type="hidden" name="option[id]" value="{{ $option['id'] }}">
    <input type="hidden" name="option[languageId]" value="{{ $option['languageId'] }}">
    <input type="hidden" name="option[model]" value="{{ $option['model'] }}">
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">

            {{-- ===== CỘT TRÁI: Nội dung gốc (read-only) ===== --}}
            <div class="col-lg-6">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>{{ __('messages.tableHeading') }}</h5>
                    </div>
                    <div class="ibox-content">
                        @include('backend.dashboard.component.content', ['model' => ($object) ?? null, 'disabled' => 1])
                        @if($option['model'] === 'Lab')
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label class="control-label text-left">{{ __('messages.address') }}</label>
                                    <input type="text" class="form-control" value="{{ $object->address ?? '' }}" disabled>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @include('backend.dashboard.component.seo', ['model' => ($object) ?? null, 'disabled' => 1])

                @if($isProductWithVariants)
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>{{ __('product.backend.variants.title') }}</h5>
                    </div>
                    <div class="ibox-content">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:5%;">#</th>
                                        <th>{{ __('product.backend.variants.code') }}</th>
                                        <th>{{ __('product.backend.variants.specification') }}</th>
                                        <th>{{ __('product.backend.variants.delivery_time') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($object->product_variants as $i => $variant)
                                    <tr>
                                        <td class="text-center text-muted">{{ $i + 1 }}</td>
                                        <td><input type="text" class="form-control form-control-sm" value="{{ $variant->code }}" disabled></td>
                                        <td><input type="text" class="form-control form-control-sm" value="{{ $variant->specification }}" disabled></td>
                                        <td><input type="text" class="form-control form-control-sm" value="{{ $variant->delivery_time }}" disabled></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            {{-- ===== CỘT PHẢI: Form dịch ===== --}}
            <div class="col-lg-6">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>{{ __('messages.tableHeading') }}</h5>
                    </div>
                    <div class="ibox-content">
                        @include('backend.dashboard.component.translate', ['model' => ($objectTransate) ?? null])
                        @if($option['model'] === 'Lab')
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label class="control-label text-left">{{ __('messages.address') }}</label>
                                    <input
                                        type="text"
                                        name="translate_address"
                                        value="{{ old('translate_address', $objectTransate->address ?? '') }}"
                                        class="form-control"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @include('backend.dashboard.component.seoTranslate', ['model' => ($objectTransate) ?? null])

                @if($isProductWithVariants)
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>{{ __('product.backend.variants.title') }}</h5>
                    </div>
                    <div class="ibox-content">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:5%;">#</th>
                                        <th>{{ __('product.backend.variants.code') }}</th>
                                        <th>{{ __('product.backend.variants.specification') }}</th>
                                        <th>{{ __('product.backend.variants.delivery_time') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($object->product_variants as $i => $variant)
                                    @php $trans = $variantTransMap[$variant->id] ?? null; @endphp
                                    <tr>
                                        <td class="text-center text-muted">{{ $i + 1 }}</td>
                                        <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $variant->id }}">
                                        <td>
                                            <input type="text"
                                                   name="variants[{{ $i }}][code]"
                                                   class="form-control form-control-sm"
                                                   value="{{ old("variants.$i.code", $trans->code ?? $variant->code) }}"
                                                   placeholder="{{ $variant->code }}">
                                        </td>
                                        <td>
                                            <input type="text"
                                                   name="variants[{{ $i }}][specification]"
                                                   class="form-control form-control-sm"
                                                   value="{{ old("variants.$i.specification", $trans->specification ?? $variant->specification) }}"
                                                   placeholder="{{ $variant->specification }}">
                                        </td>
                                        <td>
                                            <input type="text"
                                                   name="variants[{{ $i }}][delivery_time]"
                                                   class="form-control form-control-sm"
                                                   value="{{ old("variants.$i.delivery_time", $trans->delivery_time ?? $variant->delivery_time) }}"
                                                   placeholder="{{ $variant->delivery_time }}">
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="text-muted"><small>{{ __('product.backend.variants.skip_row_note') }}</small></p>
                    </div>
                </div>
                @endif
            </div>
        </div>
        @include('backend.dashboard.component.button')
    </div>
</form>

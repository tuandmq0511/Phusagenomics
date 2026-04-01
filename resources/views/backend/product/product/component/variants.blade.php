<div class="ibox">
    <div class="ibox-title">
        <h5>{{ __('product.backend.variants.title') }}</h5>
        <div class="ibox-tools">
            <button type="button" class="btn btn-xs btn-primary" id="add-variant-row">
                <i class="fa fa-plus"></i> {{ __('product.backend.variants.add_row') }}
            </button>
        </div>
    </div>
    <div class="ibox-content">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="product-variants-table">
                <thead>
                    <tr>
                        <th style="width: 25%;">{{ __('product.backend.variants.code') }}</th>
                        <th style="width: 25%;">{{ __('product.backend.variants.specification') }}</th>
                        <th style="width: 20%;">{{ __('product.backend.variants.delivery_time') }}</th>
                        <th style="width: 20%;">{{ __('product.backend.variants.price') }}</th>
                        <th style="width: 10%; text-align:center;">{{ __('product.backend.variants.delete') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $variants = isset($product) ? $product->product_variants()->orderBy('order', 'asc')->orderBy('id', 'asc')->get() : collect();
                    @endphp

                    @if($variants && $variants->count())
                        @foreach($variants as $index => $variant)
                            <tr>
                                <td>
                                    <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $variant->id }}">
                                    <input type="text"
                                           name="variants[{{ $index }}][code]"
                                           class="form-control"
                                           value="{{ old("variants.$index.code", $variant->code) }}"
                                           placeholder="{{ __('product.backend.variants.sample_code') }}">
                                </td>
                                <td>
                                    <input type="text"
                                           name="variants[{{ $index }}][specification]"
                                           class="form-control"
                                           value="{{ old("variants.$index.specification", $variant->specification ?? '') }}"
                                           placeholder="{{ __('product.backend.variants.sample_specification') }}">
                                </td>
                                <td>
                                    <input type="text"
                                           name="variants[{{ $index }}][delivery_time]"
                                           class="form-control"
                                           value="{{ old("variants.$index.delivery_time", $variant->delivery_time ?? '') }}"
                                           placeholder="{{ __('product.backend.variants.sample_delivery_time') }}">
                                </td>
                                <td>
                                    <input type="text"
                                           name="variants[{{ $index }}][price]"
                                           class="form-control int"
                                           value="{{ old("variants.$index.price", number_format($variant->price, 0, ',', '.')) }}"
                                           placeholder="{{ __('product.backend.variants.price') }}">
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-danger btn-xs remove-variant-row">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td>
                                <input type="text"
                                       name="variants[0][code]"
                                       class="form-control"
                                       placeholder="{{ __('product.backend.variants.sample_code') }}">
                            </td>
                            <td>
                                <input type="text"
                                       name="variants[0][specification]"
                                       class="form-control"
                                       placeholder="{{ __('product.backend.variants.sample_specification') }}">
                            </td>
                            <td>
                                <input type="text"
                                       name="variants[0][delivery_time]"
                                       class="form-control"
                                       placeholder="{{ __('product.backend.variants.sample_delivery_time') }}">
                            </td>
                            <td>
                                <input type="text"
                                       name="variants[0][price]"
                                       class="form-control int"
                                       placeholder="{{ __('product.backend.variants.price') }}">
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-danger btn-xs remove-variant-row">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        <p class="text-muted" style="margin-top:10px;">
            <small>
                - {{ __('product.backend.variants.skip_row_note') }}<br>
                - {{ __('product.backend.variants.price_note') }}
            </small>
        </p>
    </div>
</div>

<template id="product-variant-row-template">
    <tr>
        <td>
            <input type="hidden" name="__NAME__[id]" value="">
            <input type="text"
                   name="__NAME__[code]"
                   class="form-control"
                   placeholder="{{ __('product.backend.variants.sample_code') }}">
        </td>
        <td>
            <input type="text"
                   name="__NAME__[specification]"
                   class="form-control"
                   placeholder="{{ __('product.backend.variants.sample_specification') }}">
        </td>
        <td>
            <input type="text"
                   name="__NAME__[delivery_time]"
                   class="form-control"
                   placeholder="{{ __('product.backend.variants.sample_delivery_time') }}">
        </td>
        <td>
            <input type="text"
                   name="__NAME__[price]"
                   class="form-control int"
                   placeholder="{{ __('product.backend.variants.price') }}">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-xs remove-variant-row">
                <i class="fa fa-trash"></i>
            </button>
        </td>
    </tr>
</template>

<script>
    (function($){
        $(document).ready(function () {
            let variantIndex = $('#product-variants-table tbody tr').length;

            $('#add-variant-row').on('click', function () {
                const template = $('#product-variant-row-template').html();
                const namePrefix = 'variants[' + variantIndex + ']';
                const rowHtml = template.replace(/__NAME__/g, namePrefix);
                $('#product-variants-table tbody').append(rowHtml);
                variantIndex++;
            });

            $(document).on('click', '.remove-variant-row', function () {
                const rows = $('#product-variants-table tbody tr');
                if (rows.length <= 1) {
                    // Nếu chỉ còn 1 dòng thì chỉ clear dữ liệu, không xóa hẳn
                    $(this).closest('tr').find('input').val('');
                } else {
                    $(this).closest('tr').remove();
                }
            });

            // Ẩn/hiện box thuộc tính theo checkbox "has_variants"
            const hasVariantsCheckbox = $('input[name="has_variants"]');
            if (hasVariantsCheckbox.length) {
                hasVariantsCheckbox.on('change', function () {
                    const checked = $(this).is(':checked');
                    $('#product-variants-box').toggle(checked);
                });
            }
        });
    })(jQuery);
</script>



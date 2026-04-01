@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']])
<script>
    window.orderCreateI18n = @json(trans('order.backend.js'));
    window.orderBackendI18n = window.orderCreateI18n;
    @if(!empty($quotePrefill))
    window.orderCreatePrefill = @json($quotePrefill);
    @endif
</script>
@php
    // Lấy phí ship từ system config, nếu chưa có thì trả về 0 (không fallback về env)
    $fee = getSystemConfig('shipping_mien_bac_standard', null);
    $shippingMienBacStandard = $fee !== null ? (int) $fee : 0;
    $fee = getSystemConfig('shipping_mien_bac_express', null);
    $shippingMienBacExpress = $fee !== null ? (int) $fee : 0;
    $fee = getSystemConfig('shipping_mien_trung_nam_standard', null);
    $shippingMienTrungNamStandard = $fee !== null ? (int) $fee : 0;
    $fee = getSystemConfig('shipping_mien_trung_nam_express', null);
    $shippingMienTrungNamExpress = $fee !== null ? (int) $fee : 0;
    // Dùng giá trị mặc định cho JavaScript (sẽ được tính lại theo vùng trong JS)
    $shippingStandard = $shippingMienBacStandard;
    $shippingExpress = $shippingMienBacExpress;
    $shippingThreshold = (int) getSystemConfig('shipping_free_threshold', env('SHIPPING_FREE_THRESHOLD', 0));
    $vatRate = 10; // VAT rate mặc định (không dùng system config nữa)
@endphp

<style>
    .shipping-info-section.is-hidden,
    .vat-section.is-hidden{
        display:none !important;
    }
    .select2-container{
        width:100% !important;
    }
    .alert {
        padding: 15px;
        margin-bottom: 20px;
        border: 1px solid transparent;
        border-radius: 4px;
    }
    .alert-success {
        color: #155724;
        background-color: #d4edda;
        border-color: #c3e6cb;
    }
    .alert-danger {
        color: #721c24;
        background-color: #f8d7da;
        border-color: #f5c6cb;
    }
    .alert ul {
        margin-bottom: 0;
        padding-left: 20px;
    }
</style>

@if(session('success'))
    <div class="alert alert-success">
        <strong>{{ __('order.backend.create.alert_success_label') }}</strong> {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger">
        <strong>{{ __('order.backend.create.alert_error_label') }}</strong> {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <strong>{{ __('order.backend.create.validation_errors_intro') }}</strong>
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('order.store') }}" method="post" class="box" id="orderCreateForm" enctype="multipart/form-data">
    @csrf
    @if(old('price_quote_id'))
        <input type="hidden" name="price_quote_id" value="{{ old('price_quote_id') }}">
    @elseif(!empty($quoteFromId ?? null))
        <input type="hidden" name="price_quote_id" value="{{ (int) $quoteFromId }}">
    @endif
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-12">
                <div class="ibox mb20">
                    <div class="ibox-title">
                        <h5>{{ __('order.backend.create.section_customer') }}</h5>
                    </div>
                    <div class="ibox-content">
                        <div class="form-group">
                            <label>{{ __('order.backend.create.label_customer_optional') }}</label>
                            <select name="customer_id" id="customer_search" class="form-control select2-customer" style="width:100%;">
                                <option value="">{{ __('order.backend.create.customer_select_placeholder') }}</option>
                            </select>
                            <small class="text-muted d-block mt5">{{ __('order.backend.create.customer_optional_hint') }}</small>
                            {{-- Hidden field for customer_type --}}
                            <input type="hidden" name="customer_type" id="customer_type" value="personal">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.label_fullname') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="fullname" value="{{ old('fullname') }}" class="form-control" required>
                                    @error('fullname')<span class="error-message">* {{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.label_phone') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="phone" value="{{ old('phone') }}" class="form-control" required>
                                    @error('phone')<span class="error-message">* {{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.label_email') }} <span class="text-danger">*</span></label>
                                    <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                                    @error('email')<span class="error-message">* {{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.label_company') }}</label>
                                    <input type="text" name="company" value="{{ old('company') }}" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>{{ __('order.backend.create.label_address') }} <span class="text-danger">*</span></label>
                            <input type="text" name="address" value="{{ old('address') }}" class="form-control" required>
                            @error('address')<span class="error-message">* {{ $message }}</span>@enderror
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.label_province') }} <span class="text-danger">*</span></label>
                                    <select name="province_id" class="form-control setupSelect2 province location" data-target="wards" required style="width:100%;">
                                        <option value="">{{ __('order.backend.create.province_placeholder') }}</option>
                                        @foreach(($provinces ?? []) as $province)
                                            <option value="{{ $province->code }}" {{ old('province_id') == $province->code ? 'selected' : '' }}>{{ $province->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('province_id')<span class="error-message">* {{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb0">
                                    <label>{{ __('order.backend.create.label_ward') }}</label>
                                    <select name="ward_id" class="form-control wards setupSelect2" style="width:100%;">
                                        <option value="">{{ __('order.backend.create.ward_placeholder') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ibox mb20">
                    <div class="ibox-title">
                        <h5>
                            <label class="mb0" style="display:flex;align-items:center;cursor:pointer;">
                                <input type="checkbox"
                                       class="custom-switch-input"
                                       name="different_shipping_address"
                                       id="different_shipping_address"
                                       value="1"
                                       {{ old('different_shipping_address') ? 'checked' : '' }}
                                       style="margin-right:8px;">
                                <span>{{ __('order.backend.create.ship_to_different') }}</span>
                            </label>
                        </h5>
                    </div>
                    <div class="ibox-content shipping-info-section {{ old('different_shipping_address') ? '' : 'is-hidden' }}" id="shipping-info-section">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.label_shipping_fullname') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="shipping_fullname" value="{{ old('shipping_fullname') }}" class="form-control" data-shipping-required="true">
                                    @error('shipping_fullname')<span class="error-message">* {{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.label_phone') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="shipping_phone" value="{{ old('shipping_phone') }}" class="form-control" data-shipping-required="true">
                                    @error('shipping_phone')<span class="error-message">* {{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.label_email') }} <span class="text-danger">*</span></label>
                                    <input type="email" name="shipping_email" value="{{ old('shipping_email') }}" class="form-control" data-shipping-required="true">
                                    @error('shipping_email')<span class="error-message">* {{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.label_company') }}</label>
                                    <input type="text" name="shipping_company" value="{{ old('shipping_company') }}" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>{{ __('order.backend.create.label_address') }} <span class="text-danger">*</span></label>
                            <input type="text" name="shipping_address" value="{{ old('shipping_address') }}" class="form-control" data-shipping-required="true">
                            @error('shipping_address')<span class="error-message">* {{ $message }}</span>@enderror
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.label_province') }} <span class="text-danger">*</span></label>
                                    <select name="shipping_province_id" class="form-control shipping_province location setupSelect2" data-target="shipping_wards" data-shipping-required="true" style="width:100%;">
                                        <option value="">{{ __('order.backend.create.province_placeholder') }}</option>
                                        @foreach(($provinces ?? []) as $province)
                                            <option value="{{ $province->code }}" {{ old('shipping_province_id') == $province->code ? 'selected' : '' }}>{{ $province->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('shipping_province_id')<span class="error-message">* {{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb0">
                                    <label>{{ __('order.backend.create.label_ward') }} <span class="text-danger">*</span></label>
                                    <select name="shipping_ward_id" class="form-control shipping_wards setupSelect2" data-shipping-required="true" style="width:100%;">
                                        <option value="">{{ __('order.backend.create.ward_placeholder') }}</option>
                                    </select>
                                    @error('shipping_ward_id')<span class="error-message">* {{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ibox mb20">
                    <div class="ibox-title d-flex justify-content-between align-items-center">
                        <h5>{{ __('order.backend.create.section_products') }}</h5>
                        <div>
                            <input type="file" id="import-excel-input" accept=".xls,.xlsx,.csv" style="display: none;">
                            <a href="{{ route('order.download-import-template') }}" class="btn btn-sm btn-info" style="margin-right: 5px;" title="{{ __('order.backend.create.title_download_template') }}">
                                <i class="fa fa-download"></i> {{ __('order.backend.create.btn_download_template') }}
                            </a>
                            <button type="button" class="btn btn-sm btn-success" id="import-excel-btn" style="margin-right: 5px;">
                                <i class="fa fa-file-excel-o"></i> {{ __('order.backend.create.btn_import_excel') }}
                            </button>
                            <button type="button" class="btn btn-sm btn-primary" id="add-product-btn">
                                <i class="fa fa-plus"></i> {{ __('order.backend.create.btn_add_row') }}
                            </button>
                        </div>
                    </div>
                    <div class="ibox-content">
                        @error('products')
                            <div class="alert alert-danger mb20">{{ $message }}</div>
                        @enderror
                        <div class="table-responsive">
                            <table class="table table-bordered mb0">
                                <thead>
                                    <tr>
                                        <th style="width: 40px;"></th>
                                        <th style="width: 50px;">{{ __('order.backend.create.th_stt') }}</th>
                                        <th>{{ __('order.backend.create.th_product') }}</th>
                                        <th style="width: 110px;">{{ __('order.backend.create.th_qty') }}</th>
                                        <th style="width: 150px;">{{ __('order.backend.create.th_po') }}</th>
                                        <th style="width: 160px;">{{ __('order.backend.create.th_unit_price') }}</th>
                                        <th style="width: 120px;">{{ __('order.backend.create.th_vat') }}</th>
                                        <th style="width: 150px;" class="text-right">{{ __('order.backend.create.th_line_total') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="product-table-body"></tbody>
                            </table>
                        </div>
                        <small class="text-muted d-block mt10">
                            <strong>{{ __('order.backend.create.products_help_title') }}</strong><br>
                            - {{ __('order.backend.create.products_help_1') }}<br>
                            - {{ __('order.backend.create.products_help_2') }}<br>
                            - {{ __('order.backend.create.products_help_3') }}
                        </small>
                    </div>
                </div>

                <div class="ibox mb20">
                    <div class="ibox-title">
                        <h5>{{ __('order.backend.create.section_summary') }}</h5>
                    </div>
                    <div class="ibox-content order-summary"
                         data-shipping-mien-bac-standard="{{ $shippingMienBacStandard }}"
                         data-shipping-mien-bac-express="{{ $shippingMienBacExpress }}"
                         data-shipping-mien-trung-nam-standard="{{ $shippingMienTrungNamStandard }}"
                         data-shipping-mien-trung-nam-express="{{ $shippingMienTrungNamExpress }}"
                         data-shipping-standard="{{ $shippingStandard }}"
                         data-shipping-express="{{ $shippingExpress }}"
                         data-shipping-threshold="{{ $shippingThreshold }}"
                         data-vat-rate="{{ $vatRate }}">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="summary-line d-flex justify-content-between">
                                    <span>{{ __('order.backend.create.subtotal_label') }}</span>
                                    <strong id="summary-subtotal">0 {{ __('order.backend.create.currency_suffix') }}</strong>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb10">
                                    <label>{{ __('order.backend.create.manual_discount_label') }}</label>
                                    <input type="number" name="promotion[discount_percent]" id="manual-discount-percent" value="{{ old('promotion.discount_percent', '') }}" class="form-control" min="0" max="100" step="0.1" placeholder="0">
                                    <input type="hidden" name="promotion[discount]" id="manual-discount" value="0">
                                    <small class="text-muted d-block mt5">
                                        <span id="discount-amount-display">{{ __('order.backend.create.discount_amount', ['amount' => '0 ' . __('order.backend.create.currency_suffix')]) }}</span>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div id="summary-vat-row" class="summary-line" style="display: none;">
                            <span>{{ __('order.backend.create.vat_label') }} (<span id="vat-rate-display">{{ $vatRate }}</span>%)</span>
                            <strong id="summary-vat">0 {{ __('order.backend.create.currency_suffix') }}</strong>
                        </div>
                        <div class="summary-line">
                            <span class="d-block mb2">{{ __('order.backend.create.shipping_fee_label') }}</span>
                            <div class="d-flex align-items-center" style="gap: 10px; flex-wrap: nowrap;">
                                <input type="number" name="custom_shipping" id="custom-shipping" value="{{ old('custom_shipping', '') }}" class="form-control form-control-sm" style="width: 150px; display: inline-block; flex-shrink: 0;" min="0" step="1000" placeholder="{{ __('order.backend.create.shipping_placeholder') }}">
                                <strong style="margin: 0; white-space: nowrap;">{{ __('order.backend.create.currency_suffix') }}</strong>
                            </div>
                            <small class="text-muted d-block mt2">{{ __('order.backend.create.shipping_auto_hint') }}</small>
                        </div>
                        <div class="summary-line summary-total d-flex justify-content-between align-items-center mt15">
                            <span>{{ __('order.backend.create.total_payment') }}</span>
                            <strong id="summary-total" class="text-primary h4 mb0">0 {{ __('order.backend.create.currency_suffix') }}</strong>
                        </div>
                        <input type="hidden" name="cart[cartTotal]" id="cart-total-field" value="0">
                        <input type="hidden" name="cart[cartSubtotal]" id="cart-subtotal-field" value="0">
                        <input type="hidden" id="shipping-field" value="0">
                    </div>
                </div>

                <div class="ibox mb20">
                    <div class="ibox-title">
                        <h5>{{ __('order.backend.create.section_processing') }}</h5>
                    </div>
                    <div class="ibox-content">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('order.backend.create.payment_method') }}</label>
                                    <select name="method" class="form-control" required>
                                        <option value="debt" {{ old('method') == 'debt' ? 'selected' : '' }}>{{ __('order.backend.create.payment_debt') }}</option>
                                        <option value="online" {{ old('method', 'online') == 'online' ? 'selected' : '' }}>{{ __('order.backend.create.payment_online') }}</option>
                                        <option value="accumulated_fund" {{ old('method') == 'accumulated_fund' ? 'selected' : '' }}>{{ __('order.backend.create.payment_accumulated') }}</option>
                                        <option value="promotional_account" {{ old('method') == 'promotional_account' ? 'selected' : '' }}>{{ __('order.backend.create.payment_promotional') }}</option>
                                        <option value="internal" {{ old('method') == 'internal' ? 'selected' : '' }}>{{ __('order.backend.create.payment_internal') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb0">
                                    <label>{{ __('order.backend.create.delivery_method') }}</label>
                                    <select name="delivery_type" id="delivery_type" class="form-control">
                                        <option value="standard" {{ old('delivery_type', 'standard') == 'standard' ? 'selected' : '' }}>{{ __('order.backend.create.delivery_standard') }}</option>
                                        <option value="express" {{ old('delivery_type') == 'express' ? 'selected' : '' }}>{{ __('order.backend.create.delivery_express') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group" id="accumulated-fund-amount-group" style="display: none;">
                            <label>{{ __('order.backend.create.accumulated_amount_label') }}</label>
                            <input 
                                type="number"
                                name="accumulated_fund_amount"
                                value="{{ old('accumulated_fund_amount', '') }}"
                                class="form-control"
                                placeholder="{{ __('order.backend.create.accumulated_placeholder') }}"
                                autocomplete="off"
                                min="0"
                                step="1"
                            >
                            <small class="form-text text-muted">
                                {{ __('order.backend.create.accumulated_hint') }}
                            </small>
                        </div>
                    </div>
                </div>

                <div class="ibox mb20">
                    <div class="ibox-title">
                        <h5>
                            <label class="mb0" style="display:flex;align-items:center;cursor:pointer;">
                                <input type="checkbox" name="vat_invoice" id="vat_invoice" value="1" {{ old('vat_invoice') ? 'checked' : '' }} style="margin-right:8px;">
                                <span>{{ __('order.backend.create.vat_invoice') }}</span>
                            </label>
                        </h5>
                    </div>
                    <div class="ibox-content vat-section {{ old('vat_invoice') ? '' : 'is-hidden' }}" id="vat-section">
                        <div id="vat-info" class="vat-info">
                            <div class="form-group">
                                <label>{{ __('order.backend.create.tax_company') }}</label>
                                <input type="text" name="tax_company_name" value="{{ old('tax_company_name') }}" class="form-control">
                            </div>
                            <div class="form-group">
                                <label>{{ __('order.backend.create.tax_code') }}</label>
                                <input type="text" name="tax_code" value="{{ old('tax_code') }}" class="form-control">
                            </div>
                            <div class="form-group mb0">
                                <label>{{ __('order.backend.create.tax_address') }}</label>
                                <textarea name="tax_address" class="form-control" rows="2">{{ old('tax_address') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ibox mb20">
                    <div class="ibox-title">
                        <h5>{{ __('order.backend.create.section_note') }}</h5>
                    </div>
                    <div class="ibox-content">
                        <textarea name="description" class="form-control" rows="4" placeholder="{{ __('order.backend.create.note_placeholder') }}">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="text-right mt20">
                    <a href="{{ route('order.index') }}" class="btn btn-default">{{ __('order.backend.create.btn_cancel') }}</a>
                    <button type="button" class="btn btn-success" id="export-quote-btn">
                        <i class="fa fa-file-excel-o"></i> {{ __('order.backend.create.btn_export_quote') }}
                    </button>
                    <button class="btn btn-primary" type="submit">{{ __('order.backend.create.btn_create_order') }}</button>
                </div>
            </div>
        </div>
    </div>
    <div id="product-hidden-inputs"></div>
</form>

<div id="import-excel-loading-overlay" class="import-excel-loading-overlay" style="display: none; position: fixed; inset: 0; z-index: 10050; background: rgba(0, 0, 0, 0.45); align-items: center; justify-content: center; flex-direction: column;">
    <div style="background: #fff; border-radius: 6px; padding: 0; min-width: 320px; max-width: 90vw; box-shadow: 0 4px 24px rgba(0, 0, 0, 0.2);">
        <table class="table table-bordered mb0" style="margin: 0;">
            <tbody>
                <tr>
                    <td class="text-center" style="padding: 24px 28px; vertical-align: middle;">
                        <i class="fa fa-spinner fa-spin fa-2x text-primary" style="display: block; margin-bottom: 12px;" aria-hidden="true"></i>
                        <strong>{{ __('order.backend.js.import_excel_loading_title') }}</strong>
                        <div class="text-muted mt5" style="font-size: 13px;">{{ __('order.backend.js.import_excel_loading_hint') }}</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<template id="product-row-template">
    <tr class="product-row">
        <td class="text-center align-middle">
            <button type="button" class="btn btn-link text-danger remove-product-btn" title="{{ __('order.backend.create.remove_row_title') }}">
                <i class="fa fa-times"></i>
            </button>
        </td>
        <td class="text-center align-middle">
            <span class="product-stt">1</span>
        </td>
        <td>
            <select class="form-control select2-product product-select" style="width:100%;">
                <option value="">{{ __('order.backend.create.product_select_placeholder') }}</option>
            </select>
            <input type="text" class="form-control product-name mt5" placeholder="{{ __('order.backend.create.display_name_placeholder') }}" required>
            
            <!-- Variant Selection Container -->
            <div class="product-variants-container mt5" style="display: none;">
                <label class="mb5" style="font-weight: 500;">{{ __('order.backend.create.label_variants') }}</label>
                <div class="variant-checkboxes-container" style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px;">
                    <!-- Variants will be loaded here via JavaScript -->
                </div>
                <div class="selected-variants-info" style="font-size: 12px; color: #1e5ba8; font-weight: 500; margin-top: 5px; display: none;">
                    {{ __('order.backend.create.variants_selected_prefix') }} <strong class="selected-variants-count">0</strong> {{ __('order.backend.create.variants_selected_suffix') }}
                </div>
            </div>
            
            <label class="mt5 mb5" style="font-weight: 500;">{{ __('order.backend.create.label_catalogue') }} <span class="text-danger">*</span></label>
            <select class="form-control product-catalogue-select" style="width:100%;" required>
                <option value="">{{ __('order.backend.create.catalogue_placeholder') }}</option>
                @if(isset($productCatalogues))
                    @foreach($productCatalogues as $catalogue)
                        <option value="{{ $catalogue['id'] }}">{{ $catalogue['name'] }}</option>
                    @endforeach
                @endif
            </select>
            <label class="mt5 mb5" style="font-weight: 500;">{{ __('order.backend.create.label_desc') }}</label>
            <textarea class="form-control product-mo-ta" placeholder="{{ __('order.backend.create.desc_placeholder') }}" rows="2" style="width:100%; resize:vertical;"></textarea>
            <label class="mt5 mb5" style="font-weight: 500;">{{ __('order.backend.create.label_uom') }}</label>
            <input type="text" class="form-control product-dvt" placeholder="{{ __('order.backend.create.uom_placeholder') }}" style="width:100%;">
            <label class="mt5 mb5" style="font-weight: 500;">{{ __('order.backend.create.label_brand') }}</label>
            <input type="text" class="form-control product-brand" placeholder="{{ __('order.backend.create.brand_placeholder') }}" style="width:100%;">
            <div class="product-image-group mt5">
                <label class="mb5">{{ __('order.backend.create.label_product_image') }}</label>
                <div class="product-image-input-wrap" style="position:relative;">
                    <input type="file" class="product-image-file" accept="image/*" multiple="multiple" style="position:absolute;width:0;height:0;opacity:0;pointer-events:none;">
                    <button type="button" class="btn btn-default btn-sm product-image-trigger-btn"><i class="fa fa-image"></i> {{ __('order.backend.create.btn_pick_image') }}</button>
                </div>
                <small class="text-muted d-block mt-1">{{ __('order.backend.create.image_multi_hint') }}</small>
                <div class="product-image-preview mt-2" style="min-height: 40px;"></div>
            </div>
            <input type="hidden" class="product-type-field" value="">
            <input type="hidden" class="product-variants-data" value="">
        </td>
        <td>
            <input type="number" class="form-control product-qty" min="1" value="1" required>
        </td>
        <td>
            <input type="text" class="form-control product-po-code" placeholder="{{ __('order.backend.create.placeholder_po') }}">
        </td>
        <td>
            <input type="number" class="form-control product-price-input" min="0" step="1" value="0" required>
        </td>
        <td>
                            <input type="number" class="form-control product-vat-rate" min="0" max="100" step="0.1" value="" placeholder="{{ __('order.backend.create.placeholder_vat_pct') }}" style="width: 100%;">
        </td>
        <td class="text-right align-middle">
            <span class="product-subtotal">0 {{ __('order.backend.create.currency_suffix') }}</span>
            <div class="product-vat-amount text-muted" style="font-size: 11px; margin-top: 2px;">{{ __('order.backend.create.line_vat') }} 0 {{ __('order.backend.create.currency_suffix') }}</div>
        </td>
    </tr>
</template>

<!-- SheetJS library for Excel import/export (deferred — only needed on user action) -->
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var ocI18n = window.orderCreateI18n || {};
    function ocTr(key, repl) {
        var s = ocI18n[key] || '';
        if (repl && typeof repl === 'object') {
            for (var k in repl) {
                if (Object.prototype.hasOwnProperty.call(repl, k)) {
                    s = s.split(':' + k).join(String(repl[k]));
                }
            }
        }
        return s;
    }
    function idTh(parts) {
        return '<tr><th>' + parts.join('</th><th>') + '</th></tr>';
    }
    /** Chỉ Taqman: cột sau modifier là "Lượng giao hàng"; các bảng Oligo khác là "OD". */
    function ocIsTaqmanProbeProductName(name) {
        return (name || '').toLowerCase().indexOf('taqman') >= 0;
    }
    function ocOligoOdColumnHeader(hasModifier, productName) {
        if (!hasModifier) {
            return ocI18n.import_detail_th_od || 'OD';
        }
        return ocIsTaqmanProbeProductName(productName) ? (ocI18n.import_detail_th_luong_giao_hang || 'Lượng giao hàng') : (ocI18n.import_detail_th_od || 'OD');
    }
    // Xử lý hiển thị/ẩn input quỹ tích lũy khi chọn phương thức thanh toán
    const methodSelect = document.querySelector('select[name="method"]');
    const accumulatedFundGroup = document.getElementById('accumulated-fund-amount-group');
    
    function toggleAccumulatedFundInput() {
        if (methodSelect && accumulatedFundGroup) {
            if (methodSelect.value === 'accumulated_fund') {
                accumulatedFundGroup.style.display = 'block';
            } else {
                accumulatedFundGroup.style.display = 'none';
            }
        }
    }
    
    // Kiểm tra trạng thái ban đầu
    toggleAccumulatedFundInput();
    
    // Lắng nghe sự kiện thay đổi
    if (methodSelect) {
        methodSelect.addEventListener('change', toggleAccumulatedFundInput);
    }

    // Xử lý import từ Excel
    const importExcelBtn = document.getElementById('import-excel-btn');
    const importExcelInput = document.getElementById('import-excel-input');
    const importExcelLoadingOverlay = document.getElementById('import-excel-loading-overlay');
    function showImportExcelLoading() {
        if (importExcelLoadingOverlay) {
            importExcelLoadingOverlay.style.display = 'flex';
        }
        if (importExcelBtn) {
            importExcelBtn.disabled = true;
        }
    }
    function hideImportExcelLoading() {
        if (importExcelLoadingOverlay) {
            importExcelLoadingOverlay.style.display = 'none';
        }
        if (importExcelBtn) {
            importExcelBtn.disabled = false;
        }
    }

    if (importExcelBtn && importExcelInput) {
        (function() {
            function escapeHtml(str) {
                if (str == null || str === '') return '';
                return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }
            function syncDetailTableToHidden($seqRow) {
                var $container = $seqRow.find('.detail-editable-container');
                var type = $container.data('type');
                var hasModifier = $container.attr('data-has-modifier') === '1';
                var arr = [];
                $container.find('tbody tr.detail-data-row').each(function() {
                    var $r = $(this);
                    if (type === 'oligo') {
                        var dg = parseFloat($r.find('.inp-don_gia').val()) || 0, sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
                        var row = { stt: $r.find('.inp-stt').val(), ten: $r.find('.inp-ten').val(), sequence: $r.find('.inp-sequence').val(), od: $r.find('.inp-od').val(), wet_dry: $r.find('.inp-wet_dry').val(), dvt: $r.find('.inp-dvt').val(), don_gia: dg, sl: sl, thanh_tien: dg * sl };
                        if (hasModifier) { row.modifier = $r.find('.inp-modifier').val(); } else { row.normalization = $r.find('.inp-normalization').val(); }
                        arr.push(row);
                    } else {
                        var dg = parseFloat($r.find('.inp-don_gia').val()) || 0, sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
                        arr.push({ stt: $r.find('.inp-stt').val(), ten: $r.find('.inp-ten').val(), mo_ta: $r.find('.inp-mo_ta').val(), chieu_dai: $r.find('.inp-chieu_dai').val(), khoi_luong: $r.find('.inp-khoi_luong').val(), dvt: $r.find('.inp-dvt').val(), don_gia: dg, sl: sl, thanh_tien: dg * sl });
                    }
                });
                if (arr.length === 0 && !$container.find('.detail-edit-mode').is(':visible')) return;
                var opt = type === 'oligo' ? { product_type: 'oli', oligo_sequences: arr } : { product_type: 'ser', gblock_items: arr };
                $container.find('.detail-option-json').val(JSON.stringify(opt));
            }
            function updateProductPriceFromDetail($seqRow) {
                var $productRow = $seqRow.prev('tr.product-row');
                if (!$productRow.length) return;
                var $container = $seqRow.find('.detail-editable-container');
                var total = 0;
                var $rows = $container.find('tbody tr.detail-data-row');
                if ($rows.length) {
                    $rows.each(function() {
                        var dg = parseFloat($(this).find('.inp-don_gia').val()) || 0, sl = parseInt($(this).find('.inp-sl').val(), 10) || 1;
                        total += dg * sl;
                    });
                } else {
                    try {
                        var j = $container.find('.detail-option-json').val();
                        if (j) {
                            var o = JSON.parse(j);
                            var arr = $container.data('type') === 'oligo' ? (o.oligo_sequences || []) : (o.gblock_items || []);
                            arr.forEach(function(s) { total += s.thanh_tien || (s.don_gia || 0) * (s.sl || 1); });
                        }
                    } catch (e) {}
                }
                $productRow.find('.product-price-input').val(Math.round(total));
                if (typeof HT !== 'undefined' && typeof HT.calculateOrderSummary === 'function') HT.calculateOrderSummary();
            }
            function initDetailTableEvents($seqRow, oligoSeqs, gblockItems, formatNumber) {
                var $container = $seqRow.find('.detail-editable-container');
                var type = $container.data('type');
                var data = type === 'oligo' ? (oligoSeqs || []) : (gblockItems || []);
                var opt = type === 'oligo' ? { product_type: 'oli', oligo_sequences: data } : { product_type: 'ser', gblock_items: data };
                $container.find('.detail-option-json').val(JSON.stringify(opt));
                function buildEditTable() {
                    var arr = [];
                    try {
                        var j = $container.find('.detail-option-json').val();
                        if (j) { var o = JSON.parse(j); arr = (type === 'oligo' ? o.oligo_sequences : o.gblock_items) || []; }
                    } catch (e) {}
                    var hasModifier = type === 'oligo' && ($container.attr('data-has-modifier') === '1');
                    var tbodyHtml = '';
                    if (type === 'oligo') {
                        arr.forEach(function(s) {
                            var seqVal = (s.sequence || '').replace(/<br\s*\/?>/gi, '\n');
                            if (hasModifier) {
                                tbodyHtml += '<tr class="detail-data-row"><td><input type="text" class="form-control form-control-sm inp-stt" value="' + escapeHtml(s.stt || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-ten" value="' + escapeHtml(s.ten || '') + '"></td><td><textarea class="form-control form-control-sm inp-sequence font-monospace" rows="2">' + (seqVal || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</textarea></td><td><input type="text" class="form-control form-control-sm inp-modifier" value="' + escapeHtml(s.modifier || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-od" value="' + escapeHtml(s.od || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-wet_dry" value="' + escapeHtml(s.wet_dry || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-dvt" value="' + escapeHtml(s.dvt || '') + '"></td><td><input type="number" class="form-control form-control-sm inp-don_gia text-right" value="' + (s.don_gia || 0) + '" min="0"></td><td><input type="number" class="form-control form-control-sm inp-sl text-center" value="' + (s.sl || 1) + '" min="1"></td><td><span class="thanh_tien-display">' + (formatNumber ? formatNumber((s.don_gia || 0) * (s.sl || 1)) : '') + '</span></td><td><button type="button" class="btn btn-xs btn-danger delete-detail-row">&times;</button></td></tr>';
                            } else {
                                tbodyHtml += '<tr class="detail-data-row"><td><input type="text" class="form-control form-control-sm inp-stt" value="' + escapeHtml(s.stt || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-ten" value="' + escapeHtml(s.ten || '') + '"></td><td><textarea class="form-control form-control-sm inp-sequence font-monospace" rows="2">' + (seqVal || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</textarea></td><td><input type="text" class="form-control form-control-sm inp-od" value="' + escapeHtml(s.od || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-wet_dry" value="' + escapeHtml(s.wet_dry || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-normalization" value="' + escapeHtml(s.normalization || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-dvt" value="' + escapeHtml(s.dvt || '') + '"></td><td><input type="number" class="form-control form-control-sm inp-don_gia text-right" value="' + (s.don_gia || 0) + '" min="0"></td><td><input type="number" class="form-control form-control-sm inp-sl text-center" value="' + (s.sl || 1) + '" min="1"></td><td><span class="thanh_tien-display">' + (formatNumber ? formatNumber((s.don_gia || 0) * (s.sl || 1)) : '') + '</span></td><td><button type="button" class="btn btn-xs btn-danger delete-detail-row">&times;</button></td></tr>';
                            }
                        });
                    } else {
                        arr.forEach(function(s) {
                            tbodyHtml += '<tr class="detail-data-row"><td><input type="text" class="form-control form-control-sm inp-stt" value="' + escapeHtml(s.stt || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-ten" value="' + escapeHtml(s.ten || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-mo_ta" value="' + escapeHtml(s.mo_ta || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-chieu_dai" value="' + escapeHtml(s.chieu_dai || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-khoi_luong" value="' + escapeHtml(s.khoi_luong || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-dvt" value="' + escapeHtml(s.dvt || '') + '"></td><td><input type="number" class="form-control form-control-sm inp-don_gia text-right" value="' + (s.don_gia || 0) + '" min="0"></td><td><input type="number" class="form-control form-control-sm inp-sl text-center" value="' + (s.sl || 1) + '" min="1"></td><td><span class="thanh_tien-display">' + (formatNumber ? formatNumber((s.don_gia || 0) * (s.sl || 1)) : '') + '</span></td><td><button type="button" class="btn btn-xs btn-danger delete-detail-row">&times;</button></td></tr>';
                        });
                    }
                    var o = ocI18n;
                    var addBtn = '<button type="button" class="btn btn-sm btn-success add-detail-row" title="' + escapeHtml(ocTr('import_detail_add_row_title')) + '">' + escapeHtml(ocTr('import_detail_add_btn')) + '</button>';
                    var doneBtn = ' <button type="button" class="btn btn-sm btn-primary btn-done-edit" title="' + escapeHtml(ocTr('import_detail_done_title')) + '">' + escapeHtml(ocTr('import_detail_done')) + '</button>';
                    var useLuongGiaoHangCol = type === 'oligo' && hasModifier && ($container.attr('data-use-luong-giao-hang') === '1');
                    var modLabel = (type === 'oligo' && hasModifier) ? ($container.attr('data-modifier-label') || 'PROBE') : '';
                    var header = type === 'oligo'
                        ? (hasModifier ? idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_sequence, (modLabel ? escapeHtml(modLabel) : 'PROBE'), (useLuongGiaoHangCol ? o.import_detail_th_luong_giao_hang : o.import_detail_th_od), o.import_detail_th_wet_dry, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount_vnd, '']) : idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_sequence, o.import_detail_th_od, o.import_detail_th_wet_dry, o.import_detail_th_normalization_pmol, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount_vnd, '']))
                        : idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_desc, o.import_detail_th_length, o.import_detail_th_mass_ng, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount, '']);
                    return '<div class="table-responsive"><table class="table table-bordered table-sm mb0"><thead>' + header + '</thead><tbody>' + tbodyHtml + '</tbody></table></div>' + addBtn + doneBtn;
                }
                function switchToView() {
                    var hasModifier = type === 'oligo' && ($container.attr('data-has-modifier') === '1');
                    var arr = [];
                    $container.find('.detail-edit-mode .detail-data-row').each(function() {
                        var $r = $(this);
                        if (type === 'oligo') {
                            var dg = parseFloat($r.find('.inp-don_gia').val()) || 0, sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
                            var row = { stt: $r.find('.inp-stt').val(), ten: $r.find('.inp-ten').val(), sequence: $r.find('.inp-sequence').val(), od: $r.find('.inp-od').val(), wet_dry: $r.find('.inp-wet_dry').val(), dvt: $r.find('.inp-dvt').val(), don_gia: dg, sl: sl, thanh_tien: dg * sl };
                            if (hasModifier) row.modifier = $r.find('.inp-modifier').val(); else row.normalization = $r.find('.inp-normalization').val();
                            arr.push(row);
                        } else {
                            var dg = parseFloat($r.find('.inp-don_gia').val()) || 0, sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
                            arr.push({ stt: $r.find('.inp-stt').val(), ten: $r.find('.inp-ten').val(), mo_ta: $r.find('.inp-mo_ta').val(), chieu_dai: $r.find('.inp-chieu_dai').val(), khoi_luong: $r.find('.inp-khoi_luong').val(), dvt: $r.find('.inp-dvt').val(), don_gia: dg, sl: sl, thanh_tien: dg * sl });
                        }
                    });
                    var opt2 = type === 'oligo' ? { product_type: 'oli', oligo_sequences: arr } : { product_type: 'ser', gblock_items: arr };
                    $container.find('.detail-option-json').val(JSON.stringify(opt2));
                    var viewTbody = '';
                    if (type === 'oligo') {
                        arr.forEach(function(s) {
                            if (hasModifier) {
                                viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace" style="white-space:pre-line">' + escapeHtml(s.sequence || '') + '</td><td>' + escapeHtml(s.modifier || '') + '</td><td>' + escapeHtml(s.od) + '</td><td>' + escapeHtml(s.wet_dry) + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.thanh_tien) : s.thanh_tien) + '</td><td></td></tr>';
                            } else {
                                viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace" style="white-space:pre-line">' + escapeHtml(s.sequence || '') + '</td><td>' + escapeHtml(s.od) + '</td><td>' + escapeHtml(s.wet_dry) + '</td><td>' + escapeHtml(s.normalization || '') + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.thanh_tien) : s.thanh_tien) + '</td><td></td></tr>';
                            }
                        });
                    } else {
                        arr.forEach(function(s) {
                            viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace">' + escapeHtml(s.mo_ta) + '</td><td>' + escapeHtml(s.chieu_dai) + '</td><td>' + escapeHtml(s.khoi_luong) + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.thanh_tien) : s.thanh_tien) + '</td><td></td></tr>';
                        });
                    }
                    var o = ocI18n;
                    var useLuongGiaoHangCol2 = type === 'oligo' && hasModifier && ($container.attr('data-use-luong-giao-hang') === '1');
                    var modLabel = (type === 'oligo' && hasModifier) ? ($container.attr('data-modifier-label') || 'PROBE') : '';
                    var header = type === 'oligo'
                        ? (hasModifier ? idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_sequence, (modLabel ? escapeHtml(modLabel) : 'PROBE'), (useLuongGiaoHangCol2 ? o.import_detail_th_luong_giao_hang : o.import_detail_th_od), o.import_detail_th_wet_dry, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount_vnd]) : idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_sequence, o.import_detail_th_od, o.import_detail_th_wet_dry, o.import_detail_th_normalization_pmol, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount_vnd]))
                        : idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_desc, o.import_detail_th_length, o.import_detail_th_mass_ng, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount]);
                    $container.find('.detail-view-mode').html('<div class="table-responsive"><table class="table table-bordered table-sm mb0"><thead>' + header + '</thead><tbody>' + viewTbody + '</tbody></table></div>');
                    $container.find('.detail-view-mode').show();
                    $container.find('.detail-edit-mode').hide().empty();
                    $container.find('.btn-edit-detail').show().text(ocTr('edit'));
                    $container.find('.btn-done-edit, .add-detail-row').remove();
                    updateProductPriceFromDetail($seqRow);
                }
                function syncAndUpdate() { syncDetailTableToHidden($seqRow); updateProductPriceFromDetail($seqRow); }
                $container.on('click', '.btn-edit-detail', function() {
                    $container.find('.detail-edit-mode').html(buildEditTable()).show();
                    $container.find('.detail-view-mode').hide();
                    $(this).hide();
                    $container.find('.btn-done-edit').on('click', function() { switchToView(); });
                });
                $container.on('input change', '.detail-data-row input, .detail-data-row textarea', function() {
                    var $row = $(this).closest('tr');
                    var dg = parseFloat($row.find('.inp-don_gia').val()) || 0, sl = parseInt($row.find('.inp-sl').val(), 10) || 1;
                    $row.find('.thanh_tien-display').text((dg * sl).toLocaleString('vi-VN'));
                    syncAndUpdate();
                });
                $container.on('click', '.add-detail-row', function() {
                    var $tbody = $container.find('.detail-edit-mode tbody');
                    var hasModifier = type === 'oligo' && ($container.attr('data-has-modifier') === '1');
                    if (type === 'oligo') {
                        if (hasModifier) {
                            $tbody.append('<tr class="detail-data-row"><td><input type="text" class="form-control form-control-sm inp-stt"></td><td><input type="text" class="form-control form-control-sm inp-ten"></td><td><textarea class="form-control form-control-sm inp-sequence font-monospace" rows="2"></textarea></td><td><input type="text" class="form-control form-control-sm inp-modifier"></td><td><input type="text" class="form-control form-control-sm inp-od"></td><td><input type="text" class="form-control form-control-sm inp-wet_dry"></td><td><input type="text" class="form-control form-control-sm inp-dvt"></td><td><input type="number" class="form-control form-control-sm inp-don_gia text-right" value="0" min="0"></td><td><input type="number" class="form-control form-control-sm inp-sl text-center" value="1" min="1"></td><td><span class="thanh_tien-display">0</span></td><td><button type="button" class="btn btn-xs btn-danger delete-detail-row">&times;</button></td></tr>');
                        } else {
                            $tbody.append('<tr class="detail-data-row"><td><input type="text" class="form-control form-control-sm inp-stt"></td><td><input type="text" class="form-control form-control-sm inp-ten"></td><td><textarea class="form-control form-control-sm inp-sequence font-monospace" rows="2"></textarea></td><td><input type="text" class="form-control form-control-sm inp-od"></td><td><input type="text" class="form-control form-control-sm inp-wet_dry"></td><td><input type="text" class="form-control form-control-sm inp-normalization"></td><td><input type="text" class="form-control form-control-sm inp-dvt"></td><td><input type="number" class="form-control form-control-sm inp-don_gia text-right" value="0" min="0"></td><td><input type="number" class="form-control form-control-sm inp-sl text-center" value="1" min="1"></td><td><span class="thanh_tien-display">0</span></td><td><button type="button" class="btn btn-xs btn-danger delete-detail-row">&times;</button></td></tr>');
                        }
                    } else {
                        $tbody.append('<tr class="detail-data-row"><td><input type="text" class="form-control form-control-sm inp-stt"></td><td><input type="text" class="form-control form-control-sm inp-ten"></td><td><input type="text" class="form-control form-control-sm inp-mo_ta"></td><td><input type="text" class="form-control form-control-sm inp-chieu_dai"></td><td><input type="text" class="form-control form-control-sm inp-khoi_luong"></td><td><input type="text" class="form-control form-control-sm inp-dvt"></td><td><input type="number" class="form-control form-control-sm inp-don_gia text-right" value="0" min="0"></td><td><input type="number" class="form-control form-control-sm inp-sl text-center" value="1" min="1"></td><td><span class="thanh_tien-display">0</span></td><td><button type="button" class="btn btn-xs btn-danger delete-detail-row">&times;</button></td></tr>');
                    }
                    syncAndUpdate();
                });
                $container.on('click', '.delete-detail-row', function() {
                    $(this).closest('tr').remove();
                    syncAndUpdate();
                });
            }
            function getOligoModifierLabel(productName) {
                var n = (productName || '').toLowerCase();
                if (n.indexOf('taqman') >= 0 || (n.indexOf('probe') >= 0 && n.indexOf('taqman') >= 0)) return 'PROBE';
                if ((n.indexOf('endo-exo') >= 0 || n.indexOf('endo exo') >= 0) && (n.indexOf('modification') >= 0 || n.indexOf('mod') >= 0)) return "5'-3' MODIFICATION";
                if ((n.indexOf('single') >= 0) && (n.indexOf('fluor') >= 0 || n.indexOf('flourescene') >= 0)) return 'FLUORESCENCE';
                if (n.indexOf('taqman') >= 0) return 'PROBE';
                if (n.indexOf('probe') >= 0) return 'PROBE';
                if (n.indexOf('endo-exo') >= 0 || n.indexOf('modification') >= 0) return "5'-3' MODIFICATION";
                if (n.indexOf('fluorescence') >= 0 || n.indexOf('flourescene') >= 0) return 'FLUORESCENCE';
                return null;
            }
            function buildEditableOligoTable(sequences, formatNumber, productName) {
                var hasModifier = (sequences || []).some(function(s) { return (s.modifier != null && String(s.modifier).trim() !== ''); });
                var modifierLabel = hasModifier ? (getOligoModifierLabel(productName) || 'PROBE') : '';
                var $seqRow = $('<tr class="oligo-sequences-row" data-type="oligo"><td colspan="8" style="padding:0; background:#f9f9f9; vertical-align:top;"></td></tr>');
                var viewTbody = '';
                (sequences || []).forEach(function(s) {
                    var tt = formatNumber ? formatNumber(s.thanh_tien || (s.don_gia || 0) * (s.sl || 1)) : (s.thanh_tien || '');
                    if (hasModifier) {
                        viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace" style="white-space:pre-line">' + escapeHtml(s.sequence || '') + '</td><td>' + escapeHtml(s.modifier || '') + '</td><td>' + escapeHtml(s.od) + '</td><td>' + escapeHtml(s.wet_dry) + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + tt + '</td><td></td></tr>';
                    } else {
                        viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace" style="white-space:pre-line">' + escapeHtml(s.sequence || '') + '</td><td>' + escapeHtml(s.od) + '</td><td>' + escapeHtml(s.wet_dry) + '</td><td>' + escapeHtml(s.normalization || '') + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + tt + '</td><td></td></tr>';
                    }
                });
                var o = ocI18n;
                var useLuongHdr = hasModifier && ocIsTaqmanProbeProductName(productName);
                var odHdr = ocOligoOdColumnHeader(hasModifier, productName);
                var headerRow = hasModifier
                    ? idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_sequence, escapeHtml(modifierLabel), odHdr, o.import_detail_th_wet_dry, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount_vnd])
                    : idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_sequence, o.import_detail_th_od, o.import_detail_th_wet_dry, o.import_detail_th_normalization_pmol, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount_vnd]);
                var tableHtml = '<div class="p15 detail-editable-container" data-type="oligo" data-has-modifier="' + (hasModifier ? '1' : '0') + '" data-use-luong-giao-hang="' + (useLuongHdr ? '1' : '0') + '" data-modifier-label="' + escapeHtml(modifierLabel) + '">' +
                    '<h6 class="mb10">' + escapeHtml(ocTr('import_detail_title_oligo')) + ' <button type="button" class="btn btn-sm btn-default btn-edit-detail" title="' + escapeHtml(ocTr('edit')) + '">' + escapeHtml(ocTr('edit')) + '</button></h6>' +
                    '<div class="detail-view-mode"><div class="table-responsive"><table class="table table-bordered table-sm mb0"><thead>' + headerRow + '</thead><tbody>' + viewTbody + '</tbody></table></div></div>' +
                    '<div class="detail-edit-mode" style="display:none"></div>' +
                    '<input type="hidden" class="detail-option-json" value="">' +
                    '</div>';
                $seqRow.find('td').html(tableHtml);
                initDetailTableEvents($seqRow, sequences, null, formatNumber);
                syncDetailTableToHidden($seqRow);
                return $seqRow;
            }
            function buildEditableGblockTable(items, formatNumber) {
                var $seqRow = $('<tr class="oligo-sequences-row" data-type="gblock"><td colspan="8" style="padding:0; background:#f9f9f9; vertical-align:top;"></td></tr>');
                var viewTbody = '';
                (items || []).forEach(function(s) {
                    var tt = formatNumber ? formatNumber(s.thanh_tien || (s.don_gia || 0) * (s.sl || 1)) : (s.thanh_tien || '');
                    viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace">' + escapeHtml(s.mo_ta) + '</td><td>' + escapeHtml(s.chieu_dai) + '</td><td>' + escapeHtml(s.khoi_luong) + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + tt + '</td><td></td></tr>';
                });
                var og = ocI18n;
                var gblockHeader = idTh([og.import_detail_th_stt, og.import_detail_th_name, og.import_detail_th_desc, og.import_detail_th_length, og.import_detail_th_mass_ng, og.import_detail_th_uom, og.import_detail_th_unit_price, og.import_detail_th_qty, og.import_detail_th_amount]);
                var tableHtml = '<div class="p15 detail-editable-container" data-type="gblock">' +
                    '<h6 class="mb10">' + escapeHtml(ocTr('import_detail_title_gblock')) + ' <button type="button" class="btn btn-sm btn-default btn-edit-detail" title="' + escapeHtml(ocTr('edit')) + '">' + escapeHtml(ocTr('edit')) + '</button></h6>' +
                    '<div class="detail-view-mode"><div class="table-responsive"><table class="table table-bordered table-sm mb0"><thead>' + gblockHeader + '</thead><tbody>' + viewTbody + '</tbody></table></div></div>' +
                    '<div class="detail-edit-mode" style="display:none"></div>' +
                    '<input type="hidden" class="detail-option-json" value="">' +
                    '</div>';
                $seqRow.find('td').html(tableHtml);
                initDetailTableEvents($seqRow, null, items, formatNumber);
                syncDetailTableToHidden($seqRow);
                return $seqRow;
            }
            var formatNumber = function(n) { return n != null && !isNaN(n) ? Number(n).toLocaleString('vi-VN') : ''; };
            if (typeof window.HT !== 'undefined') {
                window.HT.buildEditableOligoTable = buildEditableOligoTable;
                window.HT.buildEditableGblockTable = buildEditableGblockTable;
                window.HT.detailTableFormatNumber = formatNumber;
            }
        })();
        importExcelBtn.addEventListener('click', function() {
            importExcelInput.click();
        });

        importExcelInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            // Validate file type
            const validExtensions = ['.xlsx', '.xls', '.csv'];
            const fileName = file.name.toLowerCase();
            const isValidExtension = validExtensions.some(ext => fileName.endsWith(ext));
            
            if (!isValidExtension) {
                alert(ocTr('alert_file_format'));
                importExcelInput.value = '';
                return;
            }

            // Validate file size (max 20MB)
            if (file.size > 20 * 1024 * 1024) {
                alert(ocTr('alert_file_size'));
                importExcelInput.value = '';
                return;
            }

            // Thử parse qua API (hỗ trợ template-baogia.xlsx) khi là file .xlsx hoặc .xls
            if (fileName.endsWith('.xlsx') || fileName.endsWith('.xls')) {
                showImportExcelLoading();
                const formData = new FormData();
                formData.append('file', file);
                formData.append('_token', '{{ csrf_token() }}');

                function getOligoModifierLabel(productName) {
                    var n = (productName || '').toLowerCase();
                    if (n.indexOf('taqman') >= 0 || (n.indexOf('probe') >= 0 && n.indexOf('taqman') >= 0)) return 'PROBE';
                    if ((n.indexOf('endo-exo') >= 0 || n.indexOf('endo exo') >= 0) && (n.indexOf('modification') >= 0 || n.indexOf('mod') >= 0)) return "5'-3' MODIFICATION";
                    if ((n.indexOf('single') >= 0) && (n.indexOf('fluor') >= 0 || n.indexOf('flourescene') >= 0)) return 'FLUORESCENCE';
                    if (n.indexOf('probe') >= 0) return 'PROBE';
                    if (n.indexOf('endo-exo') >= 0 || n.indexOf('modification') >= 0) return "5'-3' MODIFICATION";
                    if (n.indexOf('fluorescence') >= 0 || n.indexOf('flourescene') >= 0) return 'FLUORESCENCE';
                    return null;
                }
                function buildEditableOligoTable(sequences, formatNumber, productName) {
                    var hasModifier = (sequences || []).some(function(s) { return (s.modifier != null && String(s.modifier).trim() !== ''); });
                    var modifierLabel = hasModifier ? (getOligoModifierLabel(productName) || 'PROBE') : '';
                    var $seqRow = $('<tr class="oligo-sequences-row" data-type="oligo"><td colspan="8" style="padding:0; background:#f9f9f9; vertical-align:top;"></td></tr>');
                    var viewTbody = '';
                    (sequences || []).forEach(function(s) {
                        var tt = formatNumber ? formatNumber(s.thanh_tien || (s.don_gia || 0) * (s.sl || 1)) : (s.thanh_tien || '');
                        if (hasModifier) {
                            viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace" style="white-space:pre-line">' + escapeHtml(s.sequence || '') + '</td><td>' + escapeHtml(s.modifier || '') + '</td><td>' + escapeHtml(s.od) + '</td><td>' + escapeHtml(s.wet_dry) + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + tt + '</td><td></td></tr>';
                        } else {
                            viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace" style="white-space:pre-line">' + escapeHtml(s.sequence || '') + '</td><td>' + escapeHtml(s.od) + '</td><td>' + escapeHtml(s.wet_dry) + '</td><td>' + escapeHtml(s.normalization || '') + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + tt + '</td><td></td></tr>';
                        }
                    });
                    var o = ocI18n;
                    var useLuongHdrInner = hasModifier && ocIsTaqmanProbeProductName(productName);
                    var odHdrInner = ocOligoOdColumnHeader(hasModifier, productName);
                    var headerRow = hasModifier
                        ? idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_sequence, escapeHtml(modifierLabel), odHdrInner, o.import_detail_th_wet_dry, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount_vnd])
                        : idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_sequence, o.import_detail_th_od, o.import_detail_th_wet_dry, o.import_detail_th_normalization_pmol, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount_vnd]);
                    var tableHtml = '<div class="p15 detail-editable-container" data-type="oligo" data-has-modifier="' + (hasModifier ? '1' : '0') + '" data-use-luong-giao-hang="' + (useLuongHdrInner ? '1' : '0') + '" data-modifier-label="' + escapeHtml(modifierLabel) + '">' +
                        '<h6 class="mb10">' + escapeHtml(ocTr('import_detail_title_oligo')) + ' <button type="button" class="btn btn-sm btn-default btn-edit-detail" title="' + escapeHtml(ocTr('edit')) + '">' + escapeHtml(ocTr('edit')) + '</button></h6>' +
                        '<div class="detail-view-mode"><div class="table-responsive"><table class="table table-bordered table-sm mb0"><thead>' + headerRow + '</thead><tbody>' + viewTbody + '</tbody></table></div></div>' +
                        '<div class="detail-edit-mode" style="display:none"></div>' +
                        '<input type="hidden" class="detail-option-json" value="">' +
                        '</div>';
                    $seqRow.find('td').html(tableHtml);
                    initDetailTableEvents($seqRow, sequences, null, formatNumber);
                    syncDetailTableToHidden($seqRow);
                    return $seqRow;
                }
                function buildEditableGblockTable(items, formatNumber) {
                    var $seqRow = $('<tr class="oligo-sequences-row" data-type="gblock"><td colspan="8" style="padding:0; background:#f9f9f9; vertical-align:top;"></td></tr>');
                    var viewTbody = '';
                    (items || []).forEach(function(s) {
                        var tt = formatNumber ? formatNumber(s.thanh_tien || (s.don_gia || 0) * (s.sl || 1)) : (s.thanh_tien || '');
                        viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace">' + escapeHtml(s.mo_ta) + '</td><td>' + escapeHtml(s.chieu_dai) + '</td><td>' + escapeHtml(s.khoi_luong) + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + tt + '</td><td></td></tr>';
                    });
                    var og = ocI18n;
                    var gblockHeader2 = idTh([og.import_detail_th_stt, og.import_detail_th_name, og.import_detail_th_desc, og.import_detail_th_length, og.import_detail_th_mass_ng, og.import_detail_th_uom, og.import_detail_th_unit_price, og.import_detail_th_qty, og.import_detail_th_amount]);
                    var tableHtml = '<div class="p15 detail-editable-container" data-type="gblock">' +
                        '<h6 class="mb10">' + escapeHtml(ocTr('import_detail_title_gblock')) + ' <button type="button" class="btn btn-sm btn-default btn-edit-detail" title="' + escapeHtml(ocTr('edit')) + '">' + escapeHtml(ocTr('edit')) + '</button></h6>' +
                        '<div class="detail-view-mode"><div class="table-responsive"><table class="table table-bordered table-sm mb0"><thead>' + gblockHeader2 + '</thead><tbody>' + viewTbody + '</tbody></table></div></div>' +
                        '<div class="detail-edit-mode" style="display:none"></div>' +
                        '<input type="hidden" class="detail-option-json" value="">' +
                        '</div>';
                    $seqRow.find('td').html(tableHtml);
                    initDetailTableEvents($seqRow, null, items, formatNumber);
                    syncDetailTableToHidden($seqRow);
                    return $seqRow;
                }
                function escapeHtml(str) {
                    if (str == null || str === '') return '';
                    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                }
                function initDetailTableEvents($seqRow, oligoSeqs, gblockItems, formatNumber) {
                    var $container = $seqRow.find('.detail-editable-container');
                    var type = $container.data('type');
                    var data = type === 'oligo' ? (oligoSeqs || []) : (gblockItems || []);
                    var opt = type === 'oligo' ? { product_type: 'oli', oligo_sequences: data } : { product_type: 'ser', gblock_items: data };
                    $container.find('.detail-option-json').val(JSON.stringify(opt));
                    function buildEditTable() {
                        var arr = [];
                        try {
                            var j = $container.find('.detail-option-json').val();
                            if (j) { var o = JSON.parse(j); arr = (type === 'oligo' ? o.oligo_sequences : o.gblock_items) || []; }
                        } catch (e) {}
                        var tbodyHtml = '';
                        if (type === 'oligo') {
                            arr.forEach(function(s) {
                                var seqVal = (s.sequence || '').replace(/<br\s*\/?>/gi, '\n');
                                tbodyHtml += '<tr class="detail-data-row"><td><input type="text" class="form-control form-control-sm inp-stt" value="' + escapeHtml(s.stt || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-ten" value="' + escapeHtml(s.ten || '') + '"></td><td><textarea class="form-control form-control-sm inp-sequence font-monospace" rows="2">' + (seqVal || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</textarea></td><td><input type="text" class="form-control form-control-sm inp-od" value="' + escapeHtml(s.od || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-wet_dry" value="' + escapeHtml(s.wet_dry || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-normalization" value="' + escapeHtml(s.normalization || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-dvt" value="' + escapeHtml(s.dvt || '') + '"></td><td><input type="number" class="form-control form-control-sm inp-don_gia text-right" value="' + (s.don_gia || 0) + '" min="0"></td><td><input type="number" class="form-control form-control-sm inp-sl text-center" value="' + (s.sl || 1) + '" min="1"></td><td><span class="thanh_tien-display">' + (formatNumber ? formatNumber((s.don_gia || 0) * (s.sl || 1)) : '') + '</span></td><td><button type="button" class="btn btn-xs btn-danger delete-detail-row">&times;</button></td></tr>';
                            });
                        } else {
                            arr.forEach(function(s) {
                                tbodyHtml += '<tr class="detail-data-row"><td><input type="text" class="form-control form-control-sm inp-stt" value="' + escapeHtml(s.stt || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-ten" value="' + escapeHtml(s.ten || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-mo_ta" value="' + escapeHtml(s.mo_ta || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-chieu_dai" value="' + escapeHtml(s.chieu_dai || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-khoi_luong" value="' + escapeHtml(s.khoi_luong || '') + '"></td><td><input type="text" class="form-control form-control-sm inp-dvt" value="' + escapeHtml(s.dvt || '') + '"></td><td><input type="number" class="form-control form-control-sm inp-don_gia text-right" value="' + (s.don_gia || 0) + '" min="0"></td><td><input type="number" class="form-control form-control-sm inp-sl text-center" value="' + (s.sl || 1) + '" min="1"></td><td><span class="thanh_tien-display">' + (formatNumber ? formatNumber((s.don_gia || 0) * (s.sl || 1)) : '') + '</span></td><td><button type="button" class="btn btn-xs btn-danger delete-detail-row">&times;</button></td></tr>';
                            });
                        }
                        var o = ocI18n;
                        var addBtn = '<button type="button" class="btn btn-sm btn-success add-detail-row" title="' + escapeHtml(ocTr('import_detail_add_row_title')) + '">' + escapeHtml(ocTr('import_detail_add_btn')) + '</button>';
                        var doneBtn = ' <button type="button" class="btn btn-sm btn-primary btn-done-edit" title="' + escapeHtml(ocTr('import_detail_done_title')) + '">' + escapeHtml(ocTr('import_detail_done')) + '</button>';
                        var header = type === 'oligo' ? idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_seq_53, o.import_detail_th_od, o.import_detail_wet_dry_compact, o.import_detail_th_normalization_short, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount, '']) : idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_desc, o.import_detail_th_length, o.import_detail_th_mass_ng, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount, '']);
                        return '<div class="table-responsive"><table class="table table-bordered table-sm mb0"><thead>' + header + '</thead><tbody>' + tbodyHtml + '</tbody></table></div>' + addBtn + doneBtn;
                    }
                    function switchToView() {
                        var arr = [];
                        $container.find('.detail-edit-mode .detail-data-row').each(function() {
                            var $r = $(this);
                            if (type === 'oligo') {
                                var dg = parseFloat($r.find('.inp-don_gia').val()) || 0, sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
                                arr.push({ stt: $r.find('.inp-stt').val(), ten: $r.find('.inp-ten').val(), sequence: $r.find('.inp-sequence').val(), od: $r.find('.inp-od').val(), wet_dry: $r.find('.inp-wet_dry').val(), normalization: $r.find('.inp-normalization').val(), dvt: $r.find('.inp-dvt').val(), don_gia: dg, sl: sl, thanh_tien: dg * sl });
                            } else {
                                var dg = parseFloat($r.find('.inp-don_gia').val()) || 0, sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
                                arr.push({ stt: $r.find('.inp-stt').val(), ten: $r.find('.inp-ten').val(), mo_ta: $r.find('.inp-mo_ta').val(), chieu_dai: $r.find('.inp-chieu_dai').val(), khoi_luong: $r.find('.inp-khoi_luong').val(), dvt: $r.find('.inp-dvt').val(), don_gia: dg, sl: sl, thanh_tien: dg * sl });
                            }
                        });
                        var opt2 = type === 'oligo' ? { product_type: 'oli', oligo_sequences: arr } : { product_type: 'ser', gblock_items: arr };
                        $container.find('.detail-option-json').val(JSON.stringify(opt2));
                        var viewTbody = '';
                        if (type === 'oligo') {
                            arr.forEach(function(s) {
                                viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace" style="white-space:pre-line">' + escapeHtml(s.sequence || '') + '</td><td>' + escapeHtml(s.od) + '</td><td>' + escapeHtml(s.wet_dry) + '</td><td>' + escapeHtml(s.normalization) + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.thanh_tien) : s.thanh_tien) + '</td><td></td></tr>';
                            });
                        } else {
                            arr.forEach(function(s) {
                                viewTbody += '<tr class="detail-view-row"><td>' + escapeHtml(s.stt) + '</td><td>' + escapeHtml(s.ten) + '</td><td class="font-monospace">' + escapeHtml(s.mo_ta) + '</td><td>' + escapeHtml(s.chieu_dai) + '</td><td>' + escapeHtml(s.khoi_luong) + '</td><td>' + escapeHtml(s.dvt) + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.don_gia) : s.don_gia) + '</td><td class="text-center">' + (s.sl || '') + '</td><td class="text-right">' + (formatNumber ? formatNumber(s.thanh_tien) : s.thanh_tien) + '</td><td></td></tr>';
                            });
                        }
                        var o = ocI18n;
                        var header = type === 'oligo' ? idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_seq_53, o.import_detail_th_od, o.import_detail_wet_dry_compact, o.import_detail_th_normalization_short, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount]) : idTh([o.import_detail_th_stt, o.import_detail_th_name, o.import_detail_th_desc, o.import_detail_th_length, o.import_detail_th_mass_ng, o.import_detail_th_uom, o.import_detail_th_unit_price, o.import_detail_th_qty, o.import_detail_th_amount]);
                        $container.find('.detail-view-mode').html('<div class="table-responsive"><table class="table table-bordered table-sm mb0"><thead>' + header + '</thead><tbody>' + viewTbody + '</tbody></table></div>');
                        $container.find('.detail-view-mode').show();
                        $container.find('.detail-edit-mode').hide().empty();
                        $container.find('.btn-edit-detail').show().text(ocTr('edit'));
                        $container.find('.btn-done-edit, .add-detail-row').remove();
                        updateProductPriceFromDetail($seqRow);
                    }
                    function syncAndUpdate() { syncDetailTableToHidden($seqRow); updateProductPriceFromDetail($seqRow); }
                    $container.on('click', '.btn-edit-detail', function() {
                        $container.find('.detail-edit-mode').html(buildEditTable()).show();
                        $container.find('.detail-view-mode').hide();
                        $(this).hide();
                        $container.find('.btn-done-edit').on('click', function() { switchToView(); });
                    });
                    $container.on('input change', '.detail-data-row input, .detail-data-row textarea', function() {
                        var $row = $(this).closest('tr');
                        var dg = parseFloat($row.find('.inp-don_gia').val()) || 0, sl = parseInt($row.find('.inp-sl').val(), 10) || 1;
                        $row.find('.thanh_tien-display').text((dg * sl).toLocaleString('vi-VN'));
                        syncAndUpdate();
                    });
                    $container.on('click', '.add-detail-row', function() {
                        var $tbody = $container.find('.detail-edit-mode tbody');
                        if (type === 'oligo') {
                            $tbody.append('<tr class="detail-data-row"><td><input type="text" class="form-control form-control-sm inp-stt"></td><td><input type="text" class="form-control form-control-sm inp-ten"></td><td><textarea class="form-control form-control-sm inp-sequence font-monospace" rows="2"></textarea></td><td><input type="text" class="form-control form-control-sm inp-od"></td><td><input type="text" class="form-control form-control-sm inp-wet_dry"></td><td><input type="text" class="form-control form-control-sm inp-normalization"></td><td><input type="text" class="form-control form-control-sm inp-dvt"></td><td><input type="number" class="form-control form-control-sm inp-don_gia text-right" value="0" min="0"></td><td><input type="number" class="form-control form-control-sm inp-sl text-center" value="1" min="1"></td><td><span class="thanh_tien-display">0</span></td><td><button type="button" class="btn btn-xs btn-danger delete-detail-row">&times;</button></td></tr>');
                        } else {
                            $tbody.append('<tr class="detail-data-row"><td><input type="text" class="form-control form-control-sm inp-stt"></td><td><input type="text" class="form-control form-control-sm inp-ten"></td><td><input type="text" class="form-control form-control-sm inp-mo_ta"></td><td><input type="text" class="form-control form-control-sm inp-chieu_dai"></td><td><input type="text" class="form-control form-control-sm inp-khoi_luong"></td><td><input type="text" class="form-control form-control-sm inp-dvt"></td><td><input type="number" class="form-control form-control-sm inp-don_gia text-right" value="0" min="0"></td><td><input type="number" class="form-control form-control-sm inp-sl text-center" value="1" min="1"></td><td><span class="thanh_tien-display">0</span></td><td><button type="button" class="btn btn-xs btn-danger delete-detail-row">&times;</button></td></tr>');
                        }
                        syncAndUpdate();
                    });
                    $container.on('click', '.delete-detail-row', function() {
                        $(this).closest('tr').remove();
                        syncAndUpdate();
                    });
                }
                function syncDetailTableToHidden($seqRow) {
                    var $container = $seqRow.find('.detail-editable-container');
                    var type = $container.data('type');
                    var arr = [];
                    $container.find('tbody tr.detail-data-row').each(function() {
                        var $r = $(this);
                        if (type === 'oligo') {
                            var dg = parseFloat($r.find('.inp-don_gia').val()) || 0;
                            var sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
                            arr.push({ stt: $r.find('.inp-stt').val(), ten: $r.find('.inp-ten').val(), sequence: $r.find('.inp-sequence').val(), od: $r.find('.inp-od').val(), wet_dry: $r.find('.inp-wet_dry').val(), normalization: $r.find('.inp-normalization').val(), dvt: $r.find('.inp-dvt').val(), don_gia: dg, sl: sl, thanh_tien: dg * sl });
                        } else {
                            var dg = parseFloat($r.find('.inp-don_gia').val()) || 0;
                            var sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
                            arr.push({ stt: $r.find('.inp-stt').val(), ten: $r.find('.inp-ten').val(), mo_ta: $r.find('.inp-mo_ta').val(), chieu_dai: $r.find('.inp-chieu_dai').val(), khoi_luong: $r.find('.inp-khoi_luong').val(), dvt: $r.find('.inp-dvt').val(), don_gia: dg, sl: sl, thanh_tien: dg * sl });
                        }
                    });
                    if (arr.length === 0 && !$container.find('.detail-edit-mode').is(':visible')) return;
                    var opt = type === 'oligo' ? { product_type: 'oli', oligo_sequences: arr } : { product_type: 'ser', gblock_items: arr };
                    $container.find('.detail-option-json').val(JSON.stringify(opt));
                }
                function updateProductPriceFromDetail($seqRow) {
                    var $productRow = $seqRow.prev('tr.product-row');
                    if (!$productRow.length) return;
                    var $container = $seqRow.find('.detail-editable-container');
                    var total = 0;
                    var $rows = $container.find('tbody tr.detail-data-row');
                    if ($rows.length) {
                        $rows.each(function() {
                            var dg = parseFloat($(this).find('.inp-don_gia').val()) || 0;
                            var sl = parseInt($(this).find('.inp-sl').val(), 10) || 1;
                            total += dg * sl;
                        });
                    } else {
                        try {
                            var j = $container.find('.detail-option-json').val();
                            if (j) {
                                var o = JSON.parse(j);
                                var arr = $container.data('type') === 'oligo' ? (o.oligo_sequences || []) : (o.gblock_items || []);
                                arr.forEach(function(s) { total += s.thanh_tien || (s.don_gia || 0) * (s.sl || 1); });
                            }
                        } catch (e) {}
                    }
                    $productRow.find('.product-price-input').val(Math.round(total));
                    if (typeof HT !== 'undefined' && typeof HT.calculateOrderSummary === 'function') HT.calculateOrderSummary();
                }

                var formatNumber = function(n) { return n != null && !isNaN(n) ? Number(n).toLocaleString('vi-VN') : ''; };
                if (typeof window.HT !== 'undefined') {
                    window.HT.buildEditableOligoTable = buildEditableOligoTable;
                    window.HT.buildEditableGblockTable = buildEditableGblockTable;
                    window.HT.detailTableFormatNumber = formatNumber;
                }

                function applyImportedData(data) {
                    if (!data) return;
                    var filledCustomer = false;
                    if (data.customer) {
                        var c = data.customer;
                        if (c.fullname) { $('input[name="fullname"]').val(c.fullname); filledCustomer = true; }
                        if (c.company) { $('input[name="company"]').val(c.company); filledCustomer = true; }
                        if (c.phone) { $('input[name="phone"]').val(c.phone); filledCustomer = true; }
                        if (c.email) { $('input[name="email"]').val(c.email); filledCustomer = true; }
                        if (c.address) { $('input[name="address"]').val(c.address); filledCustomer = true; }
                        if (c.province_id && typeof HT !== 'undefined' && typeof HT.setLocation === 'function') {
                            HT.setLocation($('select[name="province_id"]'), $('select[name="ward_id"]'), c.province_id, c.ward_id || null);
                        }
                        if (c.shipping_fullname || c.shipping_phone || c.shipping_address) {
                            $('#different_shipping_address').prop('checked', true).trigger('change');
                            if (c.shipping_fullname) $('input[name="shipping_fullname"]').val(c.shipping_fullname);
                            if (c.shipping_phone) $('input[name="shipping_phone"]').val(c.shipping_phone);
                            if (c.shipping_email) $('input[name="shipping_email"]').val(c.shipping_email);
                            if (c.shipping_company) $('input[name="shipping_company"]').val(c.shipping_company);
                            if (c.shipping_address) $('input[name="shipping_address"]').val(c.shipping_address);
                            if (c.shipping_province_id && typeof HT !== 'undefined' && typeof HT.setLocation === 'function') {
                                HT.setLocation($('select[name="shipping_province_id"]'), $('select[name="shipping_ward_id"]'), c.shipping_province_id, c.shipping_ward_id || null);
                            }
                        }
                        if (c.vat_invoice) {
                            $('#vat_invoice').prop('checked', true).trigger('change');
                            if (c.tax_company_name) $('input[name="tax_company_name"]').val(c.tax_company_name);
                            if (c.tax_code) $('input[name="tax_code"]').val(c.tax_code);
                            if (c.tax_address) $('textarea[name="tax_address"]').val(c.tax_address);
                        }
                    }
                    if (data.discount_percent != null && data.discount_percent !== '') {
                        $('#manual-discount-percent').val(data.discount_percent);
                    }
                    if (data.vat_rate != null && data.vat_rate !== '') {
                        $('#vat-rate-display').text(data.vat_rate);
                        $('.order-summary').attr('data-vat-rate', data.vat_rate);
                    }
                    var productCount = (data.products && data.products.length) ? data.products.length : 0;
                    if (productCount > 0 && typeof HT !== 'undefined' && typeof HT.addProductRow === 'function') {
                        // Xóa tất cả dòng sản phẩm hiện có (kể cả dòng mặc định trống) để dữ liệu import bắt đầu từ dòng 1
                        $('#product-table-body .product-row').each(function() {
                            var $next = $(this).next('tr.oligo-sequences-row');
                            if ($next.length) $next.remove();
                            $(this).remove();
                        });
                        function formatNumber(n) {
                            if (n === undefined || n === null || isNaN(n)) return '';
                            return parseInt(n, 10).toLocaleString('vi-VN');
                        }
                        data.products.forEach(function(p) {
                            var catalogueId = p.product_catalogue_id || '';
                            if (!catalogueId && p.product_catalogue_name) {
                                var $sel = $('.product-catalogue-select').first();
                                if ($sel.length) {
                                    var name = (p.product_catalogue_name || '').toLowerCase();
                                    $sel.find('option').each(function() {
                                        var optText = $(this).text().trim().toLowerCase();
                                        if (optText && (optText.indexOf(name) >= 0 || name.indexOf(optText) >= 0)) {
                                            catalogueId = $(this).val();
                                            return false;
                                        }
                                    });
                                }
                            }
                            HT.addProductRow({
                                name: p.name || '',
                                mo_ta: (p.mo_ta !== undefined && p.mo_ta !== null) ? p.mo_ta : '',
                                qty: p.qty || 1,
                                price: p.price || 0,
                                vat_rate: (p.vat_rate !== undefined && p.vat_rate !== null && p.vat_rate !== '') ? p.vat_rate : (data.vat_rate != null ? data.vat_rate : 0),
                                po_code: p.po_code || '',
                                product_catalogue_id: catalogueId || '',
                                product_type: p.product_type || '',
                                dvt: (p.dvt !== undefined && p.dvt !== null) ? p.dvt : ((p.quy_cach !== undefined && p.quy_cach !== null) ? p.quy_cach : ''),
                                brand: (p.brand !== undefined && p.brand !== null) ? p.brand : ''
                            });
                            if (p.oligo_sequences && p.oligo_sequences.length > 0) {
                                var $lastRow = $('#product-table-body .product-row').last();
                                $lastRow.next('tr.oligo-sequences-row').remove();
                                var $seqRow = buildEditableOligoTable(p.oligo_sequences, formatNumber, p.name || p.product_catalogue_name || '');
                                $lastRow.after($seqRow);
                            } else if (p.gblock_items && p.gblock_items.length > 0) {
                                var $lastRow = $('#product-table-body .product-row').last();
                                $lastRow.next('tr.oligo-sequences-row').remove();
                                var $seqRow = buildEditableGblockTable(p.gblock_items, formatNumber);
                                $lastRow.after($seqRow);
                                $lastRow.find('.toggle-detail-list').prop('checked', true);
                            }
                            if (p.images && p.images.length > 0) {
                                var $productRow = $('#product-table-body .product-row').last();
                                $productRow.data('importedImages', p.images);
                                $productRow.trigger('product-image-refresh-preview');
                            }
                        });
                        if (typeof HT.calculateOrderSummary === 'function') HT.calculateOrderSummary();
                        alert(ocTr('alert_import_success', { count: productCount }));
                    } else if (productCount > 0) {
                        if (filledCustomer) {
                            alert(ocTr('alert_import_customer_fill', { count: productCount }));
                        } else {
                            alert(ocTr('alert_import_read_fail', { count: productCount }));
                        }
                    } else {
                        if (filledCustomer) {
                            alert(ocTr('alert_import_no_products_after_customer'));
                        } else {
                            alert(ocTr('alert_import_no_product_data'));
                        }
                    }
                }

                function parseExcelClientSide(fileObj) {
                    const reader = new FileReader();
                    reader.onload = function(ev) {
                        parseExcelWithXLSX(ev.target.result);
                    };
                    reader.readAsArrayBuffer(fileObj);
                }

                $.ajax({
                    url: '{{ url(route("order.parse-baogia-excel")) }}',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).done(function(resp) {
                    hideImportExcelLoading();
                    if (resp && resp.success && resp.data) {
                        applyImportedData(resp.data);
                        importExcelInput.value = '';
                    } else if (resp && !resp.success && resp.message) {
                        alert(resp.message);
                        importExcelInput.value = '';
                    }
                }).fail(function(xhr, textStatus, errorThrown) {
                    if (xhr.status === 422) {
                        parseExcelClientSide(file);
                    } else {
                        hideImportExcelLoading();
                        var msg = ocTr('alert_import_read_error');
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        else if (xhr.status === 419) msg = ocTr('alert_session_expired');
                        else if (xhr.status === 500) msg = ocTr('alert_server_error_import');
                        alert(msg);
                        importExcelInput.value = '';
                    }
                });
                return;
            }

            // Parse client-side (cho file .csv hoặc fallback khi API trả 422)
            showImportExcelLoading();
            const reader = new FileReader();
            reader.onload = function(e) {
                parseExcelWithXLSX(e.target.result);
            };

            function parseExcelWithXLSX(arrayBuffer) {
                try {
                    const data = new Uint8Array(arrayBuffer);
                    const workbook = XLSX.read(data, { type: 'array' });
                    
                    // Lấy sheet đầu tiên
                    const firstSheetName = workbook.SheetNames[0];
                    const worksheet = workbook.Sheets[firstSheetName];
                    
                    // Chuyển đổi sang JSON
                    const jsonData = XLSX.utils.sheet_to_json(worksheet, { 
                        header: 1, 
                        defval: '',
                        raw: false 
                    });

                    if (jsonData.length < 2) {
                        alert(ocTr('alert_excel_no_data_or_header'));
                        importExcelInput.value = '';
                        return;
                    }

                    // Parse dữ liệu
                    // Giả định cấu trúc: 
                    // Row 1: Header (Tên sản phẩm, Số lượng, Đơn giá, VAT (%), Mã PO, Nhóm sản phẩm)
                    // Row 2+: Dữ liệu
                    const headers = jsonData[0].map(h => String(h).toLowerCase().trim());
                    
                    // Tìm index của các cột
                    const nameIndex = headers.findIndex(h => 
                        h.includes('tên') || h.includes('name') || h.includes('sản phẩm')
                    );
                    const qtyIndex = headers.findIndex(h => 
                        h.includes('số lượng') || h.includes('quantity') || h.includes('qty') || h.includes('sl')
                    );
                    const priceIndex = headers.findIndex(h => 
                        h.includes('đơn giá') || h.includes('price') || h.includes('giá') || h.includes('gia')
                    );
                    const vatIndex = headers.findIndex(h => 
                        h.includes('vat') || h.includes('thuế') || h.includes('tax')
                    );
                    const poIndex = headers.findIndex(h => 
                        h.includes('mã po') || h.includes('po') || h.includes('mã') || h.includes('code')
                    );
                    const catalogueIndex = headers.findIndex(h => 
                        h.includes('nhóm') || h.includes('catalogue') || h.includes('group') || h.includes('danh mục')
                    );
                    const sequenceIndex = headers.findIndex(h => 
                        h.includes('sequence') || h.includes('trình tự') || h.includes('chuỗi')
                    );

                    if (nameIndex === -1) {
                        alert(ocTr('alert_excel_no_product_name_column'));
                        importExcelInput.value = '';
                        return;
                    }

                    // Import dữ liệu
                    let importedCount = 0;
                    let skippedCount = 0;

                    for (let i = 1; i < jsonData.length; i++) {
                        const row = jsonData[i];
                        const productName = String(row[nameIndex] || '').trim();
                        
                        // Bỏ qua dòng trống
                        if (!productName) {
                            skippedCount++;
                            continue;
                        }

                        // Lấy các giá trị và xử lý
                        let qty = qtyIndex !== -1 ? parseFloat(row[qtyIndex]) || 1 : 1;
                        if (isNaN(qty) || qty < 1) qty = 1;
                        
                        let price = 0;
                        if (priceIndex !== -1) {
                            const priceStr = String(row[priceIndex] || '').replace(/[^\d.]/g, '');
                            price = parseFloat(priceStr) || 0;
                        }
                        if (isNaN(price) || price < 0) price = 0;
                        
                        const hasVatColumnValue = vatIndex !== -1 && row[vatIndex] !== null && String(row[vatIndex]).trim() !== '';
                        let vatRate = vatIndex !== -1 ? parseFloat(row[vatIndex]) || 0 : 0;
                        if (isNaN(vatRate) || vatRate < 0) vatRate = 0;
                        if (vatRate > 100) vatRate = 100;
                        
                        const poCode = poIndex !== -1 ? String(row[poIndex] || '').trim() : '';
                        const catalogueName = catalogueIndex !== -1 ? String(row[catalogueIndex] || '').trim() : '';
                        const sequence = sequenceIndex !== -1 ? String(row[sequenceIndex] || '').trim() : '';

                        // Tìm product catalogue ID nếu có tên
                        let catalogueId = '';
                        if (catalogueName) {
                            // Tìm trong tất cả các select product catalogue có sẵn (từ template hoặc row đầu tiên)
                            const $firstCatalogueSelect = $('.product-catalogue-select').first();
                            if ($firstCatalogueSelect.length) {
                                const options = $firstCatalogueSelect.find('option');
                                for (let j = 0; j < options.length; j++) {
                                    const opt = options[j];
                                    const optText = $(opt).text().trim().toLowerCase();
                                    const catalogueNameLower = catalogueName.toLowerCase();
                                    if (optText === catalogueNameLower || optText.includes(catalogueNameLower) || catalogueNameLower.includes(optText)) {
                                        catalogueId = $(opt).val();
                                        break;
                                    }
                                }
                            }
                        }

                        // Phát hiện sản phẩm là oligo (dựa vào tên, nhóm sản phẩm, hoặc có sequence)
                        const isOligo = sequence || 
                                       productName.toLowerCase().includes('oligo') || 
                                       productName.toLowerCase().includes('oli') ||
                                       catalogueName.toLowerCase().includes('oligo') ||
                                       catalogueName.toLowerCase().includes('oli');

                        // Tạo dòng sản phẩm mới
                        if (typeof HT !== 'undefined' && typeof HT.addProductRow === 'function') {
                            const productData = {
                                name: productName,
                                qty: qty,
                                price: price,
                                vat_rate: vatRate,
                                po_code: poCode,
                                product_catalogue_id: catalogueId
                            };

                            // Nếu là oligo và có sequence, lưu sequence vào options để xử lý sau
                            if (isOligo && sequence) {
                                productData.oligo_sequence = sequence;
                                productData.product_type = 'oli';
                            }

                            HT.addProductRow(productData);
                            
                            // Tự động tìm và chọn sản phẩm từ dropdown để load variants
                            setTimeout(function() {
                                const $newRow = $('#product-table-body .product-row').last();
                                const $productSelect = $newRow.find('.product-select');
                                
                                // Tìm sản phẩm theo tên qua API
                                if ($productSelect.length && productName) {
                                    $.ajax({
                                        url: '/admin/ajax/product/search',
                                        dataType: 'json',
                                        data: {
                                            q: productName,
                                            page: 1
                                        },
                                        success: function(response) {
                                            const products = response.data || [];
                                            if (products.length > 0) {
                                                // Tìm sản phẩm khớp nhất
                                                let bestMatch = null;
                                                const productNameLower = productName.toLowerCase();
                                                
                                                for (let k = 0; k < products.length; k++) {
                                                    const prod = products[k];
                                                    const prodName = (prod.name || '').toLowerCase();
                                                    
                                                    // Ưu tiên khớp chính xác
                                                    if (prodName === productNameLower) {
                                                        bestMatch = prod;
                                                        break;
                                                    }
                                                    // Nếu chưa có match, lấy match đầu tiên
                                                    if (!bestMatch && (prodName.includes(productNameLower) || productNameLower.includes(prodName))) {
                                                        bestMatch = prod;
                                                    }
                                                }
                                                
                                                if (bestMatch) {
                                                    // Tạo option mới và chọn
                                                    const newOption = new Option(bestMatch.name, bestMatch.id, true, true);
                                                    $productSelect.append(newOption).trigger('change');
                                                    
                                                    // Load variants trực tiếp
                                                    if (typeof HT !== 'undefined' && typeof HT.loadProductVariants === 'function') {
                                                        const resolvedVatRate = hasVatColumnValue
                                                            ? vatRate
                                                            : ((bestMatch.vat_rate !== undefined && bestMatch.vat_rate !== null && bestMatch.vat_rate !== '')
                                                                ? bestMatch.vat_rate
                                                                : 10);
                                                        HT.loadProductVariants($newRow, bestMatch.id, resolvedVatRate);
                                                    }
                                                    
                                                    // Cập nhật giá nếu có từ sản phẩm
                                                    if (bestMatch.price && !price) {
                                                        $newRow.find('.product-price-input').val(bestMatch.price);
                                                    }
                                                    
                                                    // Cập nhật VAT rate nếu có từ sản phẩm
                                                    if (
                                                        !hasVatColumnValue &&
                                                        bestMatch.vat_rate !== undefined &&
                                                        bestMatch.vat_rate !== null &&
                                                        bestMatch.vat_rate !== ''
                                                    ) {
                                                        $newRow.find('.product-vat-rate').val(bestMatch.vat_rate);
                                                    }
                                                    
                                                    // Cập nhật nhóm sản phẩm nếu có
                                                    if (bestMatch.product_catalogue_id && !catalogueId) {
                                                        $newRow.find('.product-catalogue-select').val(bestMatch.product_catalogue_id).trigger('change');
                                                    }
                                                    
                                                    // Cập nhật tính toán
                                                    if (typeof HT !== 'undefined' && typeof HT.updateRowSubtotal === 'function') {
                                                        HT.updateRowSubtotal($newRow);
                                                        HT.calculateOrderSummary();
                                                    }
                                                }
                                            }
                                        },
                                        error: function() {
                                            console.log('Không tìm thấy sản phẩm:', productName);
                                        }
                                    });
                                }
                            }, 300);
                            
                            importedCount++;
                        } else {
                            skippedCount++;
                        }
                    }

                    // Hiển thị kết quả
                    if (importedCount > 0) {
                        var msgCsv = ocTr('alert_import_csv_done', { count: importedCount });
                        if (skippedCount > 0) msgCsv += ocTr('alert_import_csv_skipped', { skipped: skippedCount });
                        alert(msgCsv);
                    } else {
                        alert(ocTr('alert_import_none_from_csv'));
                    }

                    // Reset input
                    importExcelInput.value = '';
                } catch (error) {
                    console.error('Error reading Excel file:', error);
                    alert(ocTr('alert_excel_parse_failed', { message: error && error.message ? error.message : '' }));
                    importExcelInput.value = '';
                } finally {
                    hideImportExcelLoading();
                }
            };

            reader.onerror = function() {
                hideImportExcelLoading();
                alert(ocTr('alert_file_reader_error'));
                importExcelInput.value = '';
            };

            reader.readAsArrayBuffer(file);
        });
    }

    // Function để tạo file Excel cho oligo sequences
    function createOligoExcelFromSequence(sequenceData, productName) {
        try {
            // Parse sequence data (có thể là một sequence hoặc nhiều sequence phân cách bởi dấu xuống dòng hoặc dấu phẩy)
            let sequences = [];
            
            if (sequenceData.includes('\n')) {
                // Nhiều sequence phân cách bởi dấu xuống dòng
                sequences = sequenceData.split('\n').map(s => s.trim()).filter(s => s);
            } else if (sequenceData.includes(',')) {
                // Nhiều sequence phân cách bởi dấu phẩy
                sequences = sequenceData.split(',').map(s => s.trim()).filter(s => s);
            } else {
                // Một sequence duy nhất
                sequences = [sequenceData.trim()];
            }

            if (sequences.length === 0) {
                return null;
            }

            // Tạo workbook mới
            const wb = XLSX.utils.book_new();
            
            // Tạo dữ liệu cho worksheet
            const wsData = [
                ['Seq. name', "Sequence (5' - 3')"]
            ];

            // Thêm các sequences
            sequences.forEach((seq, index) => {
                const seqName = sequences.length > 1 ? `${productName}_${index + 1}` : productName;
                wsData.push([seqName, seq]);
            });

            // Tạo worksheet từ dữ liệu
            const ws = XLSX.utils.aoa_to_sheet(wsData);

            // Thêm worksheet vào workbook
            XLSX.utils.book_append_sheet(wb, ws, 'Oligo Import');

            // Chuyển đổi workbook sang binary string
            const excelBuffer = XLSX.write(wb, { 
                type: 'array', 
                bookType: 'xlsx' 
            });

            return excelBuffer;
        } catch (error) {
            console.error('Error creating oligo Excel:', error);
            return null;
        }
    }
});
</script>


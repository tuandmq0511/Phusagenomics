@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['create']['title']])
@include('backend.dashboard.component.formError')
@php
    $url = ($config['method'] == 'create') ? route('customer.catalogue.store') : route('customer.catalogue.update', $customerCatalogue->id);
@endphp
<form action="{{ $url }}" method="post" class="box">
    @csrf
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('messages.customerCatalogue.form.general_title') }}</div>
                    <div class="panel-description">
                        <p>{{ __('messages.customerCatalogue.form.general_description') }}</p>
                        <p>{{ __('messages.customerCatalogue.form.required_note') }} <span class="text-danger">(*)</span> {{ __('messages.customerCatalogue.form.required_suffix') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customerCatalogue.form.group_name') }} <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="name"
                                        value="{{ old('name', ($customerCatalogue->name) ?? '' ) }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customerCatalogue.form.debt_payment_days') }}</label>
                                    <input 
                                        type="number"
                                        name="debt_payment_days"
                                        value="{{ old('debt_payment_days', ($customerCatalogue->debt_payment_days) ?? 0 ) }}"
                                        class="form-control"
                                        placeholder="{{ __('messages.customerCatalogue.form.debt_payment_placeholder') }}"
                                        autocomplete="off"
                                        min="0"
                                        max="365"
                                    >
                                    <small class="form-text text-muted">{{ __('messages.customerCatalogue.form.debt_payment_help') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customerCatalogue.form.description') }}</label>
                                    <textarea 
                                        name="description"
                                        class="form-control"
                                        placeholder=""
                                        rows="3"
                                    >{{ old('description', ($customerCatalogue->description) ?? '' ) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Phần cấu hình cộng tiền đối tác --}}
        @if(($customerCatalogue->name ?? '') == 'TK Đối Tác' || old('name') == 'TK Đối Tác')
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('messages.customerCatalogue.form.partner_credit_title') }}</div>
                    <div class="panel-description">
                        <p>{{ __('messages.customerCatalogue.form.partner_credit_description') }}</p>
                        <p class="text-info"><i class="fa fa-info-circle"></i> {{ __('messages.customerCatalogue.form.partner_credit_only_for') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="monthly_credit_amount" class="control-label text-left">{{ __('messages.customerCatalogue.form.monthly_credit_amount') }}</label>
                                    <input 
                                        type="number"
                                        name="monthly_credit_amount"
                                        id="monthly_credit_amount"
                                        value="{{ old('monthly_credit_amount', \App\Models\PartnerCreditSetting::getMonthlyCreditAmount()) }}"
                                        class="form-control"
                                        placeholder="20000000"
                                        autocomplete="off"
                                        min="0"
                                        step="1000"
                                    >
                                    <small class="form-text text-muted">{{ __('messages.customerCatalogue.form.monthly_credit_amount_help') }}</small>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="monthly_credit_enabled" class="control-label text-left">{{ __('messages.customerCatalogue.form.monthly_credit_toggle') }}</label>
                                    <div class="form-check form-switch">
                                        <input 
                                            class="form-check-input" 
                                            type="checkbox" 
                                            name="monthly_credit_enabled"
                                            id="monthly_credit_enabled"
                                            value="1"
                                            {{ old('monthly_credit_enabled', \App\Models\PartnerCreditSetting::isCreditEnabled()) ? 'checked' : '' }}
                                        >
                                        <label class="form-check-label" for="monthly_credit_enabled">
                                            {{ __('messages.customerCatalogue.form.monthly_credit_enable_auto') }}
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">{{ __('messages.customerCatalogue.form.monthly_credit_toggle_help') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="monthly_credit_day" class="control-label text-left">{{ __('messages.customerCatalogue.form.monthly_credit_day') }}</label>
                                    <input 
                                        type="number"
                                        name="monthly_credit_day"
                                        id="monthly_credit_day"
                                        value="{{ old('monthly_credit_day', \App\Models\PartnerCreditSetting::getCreditDay()) }}"
                                        class="form-control"
                                        placeholder="1"
                                        autocomplete="off"
                                        min="1"
                                        max="31"
                                    >
                                    <small class="form-text text-muted">{{ __('messages.customerCatalogue.form.monthly_credit_day_help') }}</small>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="monthly_credit_time" class="control-label text-left">{{ __('messages.customerCatalogue.form.monthly_credit_time') }}</label>
                                    <input 
                                        type="time"
                                        name="monthly_credit_time"
                                        id="monthly_credit_time"
                                        value="{{ old('monthly_credit_time', \App\Models\PartnerCreditSetting::getCreditTime()) }}"
                                        class="form-control"
                                        autocomplete="off"
                                    >
                                    <small class="form-text text-muted">{{ __('messages.customerCatalogue.form.monthly_credit_time_help') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="alert alert-info">
                                    <i class="fa fa-info-circle"></i>
                                    <strong>{{ __('messages.customerCatalogue.form.note_label') }}</strong> {{ __('messages.customerCatalogue.form.partner_credit_alert_line_1') }}
                                    {{ __('messages.customerCatalogue.form.partner_credit_alert_line_2') }}
                                    <br><strong>{{ __('messages.customerCatalogue.form.important_label') }}</strong> {{ __('messages.customerCatalogue.form.partner_credit_alert_line_3') }} <strong>{{ __('messages.customerCatalogue.form.partner_credit_non_accumulated') }}</strong> {{ __('messages.customerCatalogue.form.partner_credit_alert_line_4') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
       
        <div class="text-right mb15">
            <button class="btn btn-primary" type="submit" name="send" value="send">{{ __('messages.customerCatalogue.form.save') }}</button>
        </div>
    </div>
</form>

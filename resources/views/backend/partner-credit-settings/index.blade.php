@extends('backend.dashboard.layout')

@section('title', $config['seo']['index']['title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['index']['title']])

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox">
                <div class="ibox-title">
                    <h5>Quản lý cấu hình cộng tiền đối tác</h5>
                    <div class="ibox-tools">
                        <a href="{{ route('partner-credit-settings.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Thêm cấu hình mới
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    @include('backend.partner-credit-settings.component.filter')
                    @include('backend.partner-credit-settings.component.table')
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Settings Panel -->
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox">
                <div class="ibox-title">
                    <h5><i class="fa fa-cog"></i> Cấu hình nhanh</h5>
                </div>
                <div class="ibox-content">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Số tiền cộng hàng tháng (VNĐ)</label>
                                <div class="input-group">
                                    <input type="number" 
                                           id="monthly-amount" 
                                           class="form-control" 
                                           value="{{ \App\Models\PartnerCreditSetting::getMonthlyCreditAmount() }}"
                                           min="0" 
                                           step="1000">
                                    <div class="input-group-append">
                                        <button class="btn btn-success" 
                                                onclick="updateSetting('partner_monthly_credit_amount', document.getElementById('monthly-amount').value)">
                                            <i class="fa fa-save"></i> Lưu
                                        </button>
                                    </div>
                                </div>
                                <small class="form-text text-muted">Số tiền cộng vào quỹ tích lũy của đối tác mỗi tháng (KHÔNG CỘNG DỒN)</small>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Bật/Tắt chức năng</label>
                                <div class="switch">
                                    <input type="checkbox" 
                                           id="credit-enabled" 
                                           {{ \App\Models\PartnerCreditSetting::isCreditEnabled() ? 'checked' : '' }}
                                           onchange="updateSetting('partner_credit_enabled', this.checked)">
                                    <label for="credit-enabled"></label>
                                </div>
                                <small class="form-text text-muted">Bật/tắt chức năng cộng tiền tự động</small>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Ngày cộng tiền</label>
                                <input type="number" 
                                       id="credit-day" 
                                       class="form-control" 
                                       value="{{ \App\Models\PartnerCreditSetting::getCreditDay() }}"
                                       min="1" 
                                       max="31"
                                       onchange="updateSetting('partner_credit_day', this.value)">
                                <small class="form-text text-muted">Ngày trong tháng (1-31)</small>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Giờ cộng tiền</label>
                                <input type="time" 
                                       id="credit-time" 
                                       class="form-control" 
                                       value="{{ \App\Models\PartnerCreditSetting::getCreditTime() }}"
                                       onchange="updateSetting('partner_credit_time', this.value)">
                                <small class="form-text text-muted">Giờ cộng tiền (HH:MM)</small>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button class="btn btn-info btn-sm" onclick="testCreditCommand()">
                                        <i class="fa fa-play"></i> Test chạy
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('backend.dashboard.component.formError')

<script>
function updateSetting(key, value) {
    $.ajax({
        url: '{{ route("partner-credit-settings.quick-update") }}',
        type: 'POST',
        data: {
            setting_key: key,
            setting_value: value,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success) {
                toastr.success(@json(__('messages.success.update')));
            } else {
            toastr.error(@json(__('messages.error.update')) + ': ' + response.message);
            }
        },
        error: function() {
            toastr.error(@json(__('messages.error.request_fail')));
        }
    });
}

function testCreditCommand() {
    if (confirm(@json(__('messages.partner_credit.confirm_test')))) {
        $.ajax({
            url: '{{ route("partner-credit-settings.test-command") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    toastr.success(@json(__('messages.partner_credit.test_success')));
                    if (response.output) {
                        console.log('Test output:', response.output);
                    }
                } else {
                    toastr.error(@json(__('messages.error.request_fail')) + ': ' + response.message);
                }
            },
            error: function() {
                toastr.error(@json(__('messages.error.request_fail')));
            }
        });
    }
}
</script>
@endsection

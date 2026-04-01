@extends('backend.dashboard.layout')

@section('title', $config['seo']['show']['title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['show']['title']])

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-8">
            <div class="ibox">
                <div class="ibox-title">
                    <h5>Chi tiết cấu hình</h5>
                    <div class="ibox-tools">
                        <a href="{{ route('partner-credit-settings.edit', $partnerCreditSetting->id) }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-edit"></i> Chỉnh sửa
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    <table class="table table-striped">
                        <tr>
                            <th width="200">Tên cấu hình:</th>
                            <td><strong>{{ $partnerCreditSetting->setting_key }}</strong></td>
                        </tr>
                        <tr>
                            <th>Giá trị:</th>
                            <td>
                                @if($partnerCreditSetting->setting_type === 'boolean')
                                    <span class="badge badge-{{ $partnerCreditSetting->setting_value ? 'success' : 'danger' }}">
                                        {{ $partnerCreditSetting->setting_value ? 'Bật' : 'Tắt' }}
                                    </span>
                                @elseif($partnerCreditSetting->setting_type === 'number' && $partnerCreditSetting->setting_key === 'partner_monthly_credit_amount')
                                    <span class="text-success font-weight-bold">
                                        {{ number_format($partnerCreditSetting->setting_value, 0, ',', '.') }} VNĐ
                                    </span>
                                @else
                                    {{ $partnerCreditSetting->setting_value }}
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Mô tả:</th>
                            <td>{{ $partnerCreditSetting->description ?: 'Không có mô tả' }}</td>
                        </tr>
                        <tr>
                            <th>Kiểu dữ liệu:</th>
                            <td><span class="badge badge-info">{{ $partnerCreditSetting->setting_type }}</span></td>
                        </tr>
                        <tr>
                            <th>Trạng thái:</th>
                            <td>
                                <span class="badge badge-{{ $partnerCreditSetting->is_active ? 'success' : 'danger' }}">
                                    {{ $partnerCreditSetting->is_active ? 'Đang hoạt động' : 'Không hoạt động' }}
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="ibox">
                <div class="ibox-title">
                    <h5>Thông tin hệ thống</h5>
                </div>
                <div class="ibox-content">
                    <table class="table table-striped">
                        <tr>
                            <th width="150">Ngày tạo:</th>
                            <td>{{ $partnerCreditSetting->created_at->format('d/m/Y H:i:s') }}</td>
                        </tr>
                        <tr>
                            <th>Ngày cập nhật:</th>
                            <td>{{ $partnerCreditSetting->updated_at->format('d/m/Y H:i:s') }}</td>
                        </tr>
                        @if($partnerCreditSetting->creator)
                        <tr>
                            <th>Người tạo:</th>
                            <td>{{ $partnerCreditSetting->creator->name }}</td>
                        </tr>
                        @endif
                        @if($partnerCreditSetting->updater)
                        <tr>
                            <th>Người cập nhật:</th>
                            <td>{{ $partnerCreditSetting->updater->name }}</td>
                        </tr>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="text-right mb15">
        <a href="{{ route('partner-credit-settings.index') }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Quay lại danh sách
        </a>
        <a href="{{ route('partner-credit-settings.edit', $partnerCreditSetting->id) }}" class="btn btn-primary">
            <i class="fa fa-edit"></i> Chỉnh sửa
        </a>
    </div>
</div>
@endsection





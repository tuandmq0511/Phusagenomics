<div class="table-responsive">
    <table class="table table-striped table-bordered table-hover">
        <thead>
            <tr>
                <th class="text-center">STT</th>
                <th>Tên cấu hình</th>
                <th>Giá trị</th>
                <th>Mô tả</th>
                <th>Kiểu dữ liệu</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-center">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            @if(isset($settings) && $settings->count() > 0)
                @foreach($settings as $index => $setting)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $setting->setting_key }}</strong>
                    </td>
                    <td>
                        @if($setting->setting_type === 'boolean')
                            <span class="badge badge-{{ $setting->setting_value ? 'success' : 'danger' }}">
                                {{ $setting->setting_value ? 'Bật' : 'Tắt' }}
                            </span>
                        @elseif($setting->setting_type === 'number' && $setting->setting_key === 'partner_monthly_credit_amount')
                            <span class="text-success font-weight-bold">
                                {{ number_format($setting->setting_value, 0, ',', '.') }} VNĐ
                            </span>
                        @else
                            {{ $setting->setting_value }}
                        @endif
                    </td>
                    <td>{{ $setting->description }}</td>
                    <td>
                        <span class="badge badge-info">{{ $setting->setting_type }}</span>
                    </td>
                    <td class="text-center">
                        <input type="checkbox" 
                               value="{{ $setting->is_active ? 2 : 1 }}" 
                               class="js-switch status" 
                               data-field="is_active" 
                               data-model="PartnerCreditSetting" 
                               {{ $setting->is_active ? 'checked' : '' }} 
                               data-modelId="{{ $setting->id }}" />
                    </td>
                    <td class="text-center">
                        <a href="{{ route('partner-credit-settings.edit', $setting->id) }}" 
                           class="btn btn-primary btn-sm" title="Sửa">
                            <i class="fa fa-edit"></i>
                        </a>
                        
                        @if(!in_array($setting->setting_key, ['partner_monthly_credit_amount', 'partner_credit_enabled', 'partner_credit_day', 'partner_credit_time']))
                        <a href="{{ route('partner-credit-settings.destroy', $setting->id) }}" 
                           class="btn btn-danger btn-sm" 
                           title="Xóa"
                           onclick="return confirm('{{ __('messages.common.confirm_delete') }}')">
                            <i class="fa fa-trash"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="7" class="text-center text-muted">
                        <i class="fa fa-info-circle"></i> Chưa có cấu hình nào
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
</div>


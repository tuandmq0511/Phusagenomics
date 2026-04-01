<table class="table table-striped table-bordered">
    <thead>
    <tr>
        <th>
            <input type="checkbox" value="" id="checkAll" class="input-checkbox">
        </th>
        <th>{{ __('account.customer_code') }}</th>
        <th>{{ __('account.full_name') }}</th>
        <th>Email</th>
        <th>{{ __('account.phone') }}</th>
        <th>{{ __('account.address') }}</th>
        <th class="text-center">{{ __('account.customer_group') }}</th>
        <th class="text-center">{{ __('account.customer_type') }}</th>
        <th class="text-center">{{ __('account.status') }}</th>
        <th class="text-center">{{ __('account.actions') }}</th>
    </tr>
    </thead>
    <tbody>
        @if(isset($customers) && is_object($customers))
            @foreach($customers as $customer)
            @php
                $isPending = isset($customer->is_pending) && $customer->is_pending;
                $isDeleted = isset($customer->deleted_at) && $customer->deleted_at;
            @endphp
            <tr class="{{ $isPending ? 'table-warning' : ($isDeleted ? 'table-secondary' : '') }}">
                <td>
                    <input type="checkbox" value="{{ $customer->id }}" class="input-checkbox checkBoxItem">
                </td>
                <td>
                    @if($isPending)
                        <span class="badge badge-warning"><i class="fa fa-clock-o"></i> {{ __('account.pending_confirmation') }}</span>
                    @else
                        <span class="badge badge-primary">{{ $customer->code }}</span>
                        @if($isDeleted)
                            <br><small class="badge badge-secondary"><i class="fa fa-trash"></i> {{ __('account.deleted') }}</small>
                        @endif
                    @endif
                </td>
                <td>
                    {{ $customer->name }}
                    @if($isDeleted && !$isPending)
                        <br><small class="text-muted"><i class="fa fa-info-circle"></i> {{ __('account.deleted_at') }}: {{ $customer->deleted_at->format('d/m/Y H:i') }}</small>
                    @endif
                </td>
                <td>
                    {{ $customer->email }}
                </td>
                <td>
                    {{ $customer->phone }}
                </td>
                <td>
                    @php
                        $ward = null;
                        $province = null;
                        $addressParts = [];
                        
                        // Lấy thông tin phường/xã
                        if($customer->ward_id) {
                            $ward = \App\Models\Ward::where('code', $customer->ward_id)->first();
                        }
                        
                        // Lấy thông tin tỉnh/thành phố
                        if($customer->province_id) {
                            $province = \App\Models\Province::where('code', $customer->province_id)->first();
                        }
                        
                        // Xây dựng chuỗi địa chỉ: Địa chỉ, Phường/Xã, Tỉnh/Thành phố
                        if($customer->address) {
                            $addressParts[] = $customer->address;
                        }
                        if($ward) {
                            $addressParts[] = $ward->name;
                        }
                        if($province) {
                            $addressParts[] = $province->name;
                        }
                    @endphp
                    {{ implode(', ', $addressParts) }}
                    @if(isset($customer->vat_company) && $customer->vat_company)
                        <br><small class="text-success"><i class="fa fa-building"></i> {{ $customer->vat_company }}</small>
                    @endif
                </td>
                <td class="text-center">
                    {{ $customer->customer_catalogues->name ?? 'N/A' }}
                </td>
                <td class="text-center">
                    @php
                        $customerTypeLabels = [
                            'personal' => '<span class="badge badge-info"><i class="fa fa-user"></i> ' . __('account.personal') . '</span>',
                            'company' => '<span class="badge badge-success"><i class="fa fa-building"></i> ' . __('account.company') . '</span>',
                            'research_institute' => '<span class="badge badge-warning"><i class="fa fa-flask"></i> ' . __('account.research_institute') . '</span>',
                            'university' => '<span class="badge badge-primary-custom"><i class="fa fa-graduation-cap"></i> ' . __('account.university') . '</span>',
                        ];
                        $customerType = $customer->customer_type ?? 'personal';
                    @endphp
                    {!! $customerTypeLabels[$customerType] ?? $customerTypeLabels['personal'] !!}
                </td>
                <td class="text-center">
                    @if($isPending)
                        <span class="badge badge-warning"><i class="fa fa-clock-o"></i> {{ __('account.pending_confirmation') }}</span>
                        @if(isset($customer->expires_at))
                            <br><small class="text-muted">{{ __('account.expires_at') }}: {{ $customer->expires_at->format('d/m/Y H:i') }}</small>
                        @endif
                    @elseif($isDeleted)
                        <span class="badge badge-secondary"><i class="fa fa-trash"></i> {{ __('account.deleted') }}</span>
                    @else
                        <div class="js-switch-{{ $customer->id }}"> 
                            <input type="checkbox" value="{{ $customer->publish }}" class="js-switch status " data-field="publish" data-model="{{ $config['model'] }}" {{ ($customer->publish == 2) ? 'checked' : '' }} data-modelId="{{ $customer->id }}" />
                        </div>
                    @endif
                </td>
                <td class="text-center"> 
                    @if($isPending)
                        <button type="button" class="btn btn-primary btn-verify-pending" data-pending-id="{{ $customer->pending_id }}" data-email="{{ $customer->email }}" title="{{ __('account.verify_email') }}">
                            <i class="fa fa-check-circle"></i> {{ __('account.verify_email') }}
                        </button>
                        <button type="button" class="btn btn-danger btn-delete-pending" data-pending-id="{{ $customer->pending_id }}" title="{{ __('account.delete') }}">
                            <i class="fa fa-trash"></i>
                        </button>
                    @elseif($isDeleted)
                        <span class="text-muted"><i class="fa fa-info-circle"></i> Đã xóa</span>
                    @else
                        <a href="{{ route('customer.edit', $customer->id) }}" class="btn btn-success"><i class="fa fa-edit"></i></a>
                        <a href="{{ route('customer.delete', $customer->id) }}" class="btn btn-danger"><i class="fa fa-trash"></i></a>
                    @endif
                </td>
            </tr>
            @endforeach
        @endif
    </tbody>
</table>
{{  $customers->links('pagination::bootstrap-4') }}

<style>
.badge.badge-primary {
    background-color: #007bff;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 12px;
}
.badge.badge-info {
    background-color: #17a2b8;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 12px;
}
.badge.badge-success {
    background-color: #28a745;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 12px;
}
.badge.badge-warning {
    background-color: #ffc107;
    color: #212529;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 12px;
}
.badge.badge-primary-custom {
    background-color: #6c5ce7;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 12px;
}
.table-warning {
    background-color: #fff3cd;
}
</style>

<script>
$(document).ready(function() {
    // Xác nhận email cho pending registration
    $(document).on('click', '.btn-verify-pending', function() {
        var pendingId = $(this).data('pending-id');
        var email = $(this).data('email');
        var btn = $(this);
        
        if (!confirm('{{ __('account.verify_email_confirm', ['email' => '']) }}' + email + '?')) {
            return;
        }
        
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> {{ __('account.processing') }}');
        
        $.ajax({
            url: '/admin/customer/pending/' + pendingId + '/verify-email',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                    location.reload();
                } else {
                    alert(response.message || '{{ __('account.error_occurred') }}');
                    btn.prop('disabled', false).html('<i class="fa fa-check-circle"></i> {{ __('account.verify_email') }}');
                }
            },
            error: function(xhr) {
                var message = '{{ __('account.error_occurred') }}';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                alert(message);
                btn.prop('disabled', false).html('<i class="fa fa-check-circle"></i> {{ __('account.verify_email') }}');
            }
        });
    });
    
    // Xóa pending registration
    $(document).on('click', '.btn-delete-pending', function() {
        var pendingId = $(this).data('pending-id');
        var btn = $(this);
        
        if (!confirm('{{ __('account.delete_pending_confirm') }}')) {
            return;
        }
        
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
        
        $.ajax({
            url: '/admin/customer/pending/' + pendingId + '/delete',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                _method: 'DELETE'
            },
            success: function(response) {
                if (response.success) {
                    alert(response.message || '{{ __('account.delete_success') }}');
                    location.reload();
                } else {
                    alert(response.message || '{{ __('account.error_occurred') }}');
                    btn.prop('disabled', false).html('<i class="fa fa-trash"></i>');
                }
            },
            error: function(xhr) {
                var message = '{{ __('account.error_occurred') }}';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                alert(message);
                btn.prop('disabled', false).html('<i class="fa fa-trash"></i>');
            }
        });
    });
});
</script>

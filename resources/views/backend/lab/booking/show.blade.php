{{-- @include('backend.dashboard.component.breadcrumb', ['title' => 'Chi tiết lịch đặt booking slot']) --}}

@if (session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
@endif

<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>{{ __('lab.backend.booking.detail.heading_group', ['group' => $model->booking_group]) }}</h2>
        <ol class="breadcrumb" style="margin-bottom:10px;">
            <li>
                <a href="{{ route('dashboard.index') }}">{{ __('lab.backend.common.dashboard') }}</a>
            </li>
            <li>
                <a href="{{ route('booking-slot.index') }}">Booking Slots</a>
            </li>
            <li class="active">
                <strong>{{ __('lab.backend.booking.detail.breadcrumb_group', ['group' => $model->booking_group]) }}</strong>
            </li>
        </ol>
    </div>
    <div class="col-lg-4">
        <div class="title-action">
            <a href="{{ route('booking-slot.edit', $model->booking_group) }}" class="btn btn-primary action-btn">
                <i class="fa fa-edit"></i> {{ __('lab.backend.booking.detail.edit') }}
            </a>
            <a href="{{ route('booking-slot.index') }}" class="btn btn-white action-btn">
                <i class="fa fa-arrow-left"></i> {{ __('lab.backend.booking.detail.back') }}
            </a>
        </div>
    </div>
</div>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ __('lab.backend.booking.detail.ibox_title') }}</h5>
                <div class="ibox-tools">
                    <a class="collapse-link">
                        <i class="fa fa-chevron-up"></i>
                    </a>
                    <a class="close-link">
                        <i class="fa fa-times"></i>
                    </a>
                </div>
            </div>
            <div class="ibox-content">

                <!-- Thông tin thiết bị và phòng lab -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-desktop panel-icon"></i> {{ __('lab.backend.booking.detail.device_lab_info') }}
                                </h4>
                            </div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <table class="table table-borderless info-table">
                                            <tr>
                                                <td width="30%"><strong>{{ __('lab.backend.booking.detail.device_name') }}</strong></td>
                                                <td>
                                                    <span class="label label-primary custom-label">
                                                        {{ $model->device->name ?? 'N/A' }}
                                                    </span>

                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>{{ __('lab.backend.booking.detail.lab_room') }}</strong></td>
                                                <td>
                                                    <span class="label label-info custom-label">
                                                        {{ $model->device->lab->name ?? 'N/A' }}
                                                    </span>

                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>{{ __('lab.backend.booking.detail.device_status') }}</strong></td>
                                                <td>
                                                    @if (($model->device->status ?? '') == 'active')
                                                    <span class="label label-success custom-label">
                                                        <i class="fa fa-check-circle label-icon"></i> {{ __('lab.backend.device.status_active') }}
                                                    </span>
                                                    @else
                                                    <span class="label label-danger custom-label">
                                                        <i class="fa fa-times-circle label-icon"></i> {{ __('lab.backend.device.status_inactive') }}
                                                    </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-12">
                                        @if ($model->device->description ?? '')
                                        <div class="alert alert-info device-description">
                                            <strong>{{ __('lab.backend.booking.detail.device_description') }}</strong><br>
                                            <div class="description-text">{{ $model->device->description }}
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Thông tin đặt lịch -->
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-calendar panel-icon"></i> {{ __('lab.backend.booking.detail.booking_info') }}
                                </h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-borderless info-table">
                                    <tr>
                                        <td width="30%"><strong>{{ __('lab.backend.booking.detail.booking_date') }}</strong></td>
                                        <td>
                                            <span class="label custom-label" style="background:#1c84c6;color:#fff;">
                                                {{ \Carbon\Carbon::parse($model->booking_date)->format('d/m/Y') }}
                                            </span>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td width="30%"><strong>{{ __('lab.backend.booking.detail.time_slots') }}</strong></td>
                                        <td>
                                            @php
                                                $requiredSlots = $model->device->required_slots ?? 1;
                                                $sortedSlots = $bookingSlots->sortBy(function($b) {
                                                    return $b->timeSlot->start_time;
                                                })->values();
                                                $groups = [];
                                                for ($i = 0; $i < $sortedSlots->count(); $i += $requiredSlots) {
                                                    $g = $sortedSlots->slice($i, $requiredSlots);
                                                    $groups[] = [
                                                        'start' => $g->first()->timeSlot->start_time,
                                                        'end' => $g->last()->timeSlot->end_time,
                                                    ];
                                                }
                                            @endphp
                                            @foreach($groups as $g)
                                                <span class="label label-warning custom-label mb-2" style="display: inline-block; margin-right: 5px;">
                                                    {{ optional($g['start'])->format('H:i') ?? 'N/A' }} - {{ optional($g['end'])->format('H:i') ?? 'N/A' }}
                                                </span>
                                            @endforeach
                                        </td>
                                    </tr>

                                    <tr>
                                        <td colspan="2">
                                            @if(isset($chemicalSuppliesBooked) && count($chemicalSuppliesBooked) > 0)
                                                <div style="margin: 10px 0 15px 0;">
                                                    <strong>🧪 {{ __('lab.backend.booking.detail.chemicals_ordered') }}</strong>
                                                    <ul style="padding-left: 18px; margin: 0;">
                                                        @foreach($chemicalSuppliesBooked as $chem)
                                                            <li>
                                                                <strong>{{ $chem->name }}</strong>
                                                                @if($chem->description)
                                                                    <div style="font-size:0.95em; color:#666; margin-bottom:2px;">{{ $chem->description }}</div>
                                                                @endif
                                                                <span style="color:#1976d2; font-weight:600;">{{ number_format($chem->price_at_booking) }} VNĐ</span>
                                                                @if(isset($chem->quantity) && $chem->quantity > 1)
                                                                    <span style="color:#888;"> x {{ $chem->quantity }}</span>
                                                                @endif
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>

                                    <tr>
                                        <td width="30%"><strong>{{ __('lab.backend.booking.detail.total_cost') }}</strong></td>
                                        <td>
                                            @php
                                                $totalGroups = ceil($bookingSlots->count() / $requiredSlots);
                                                $deviceCost = $totalGroups * ($model->device->price ?? 0);
                                                $chemicalTotal = \DB::table('booking_chemical_supply')
                                                    ->where('booking_group', $model->booking_group)
                                                    ->sum(\DB::raw('price_at_booking * quantity'));
                                                $totalCost = $deviceCost + $chemicalTotal;
                                            @endphp
                                            <span class="label custom-label" style="background:#23c6c8;color:#fff;">
                                                {{ number_format($totalCost) }} VNĐ
                                            </span>
                                        </td>
                                    </tr>




                                </table>
                            </div>
                        </div>
                    </div>
                </div>


                <div class="row">
                    <!-- Thông tin khách hàng -->
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-user panel-icon"></i> {{ __('lab.backend.booking.detail.customer_info') }}
                                </h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-borderless info-table">
                                    <tr>
                                        <td width="30%"><strong>{{ __('lab.backend.booking.detail.full_name') }}</strong></td>
                                        <td>{{ $model->name }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.booking.detail.email') }}</strong></td>
                                        <td>
                                            <a href="mailto:{{ $model->email }}"
                                                class="contact-link">{{ $model->email }}</a>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.booking.detail.phone') }}</strong></td>
                                        <td>
                                            <a href="tel:{{ $model->phone }}"
                                                class="contact-link">{{ $model->phone }}</a>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>



                    <!-- Thông tin thời gian tạo/cập nhật -->
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-info-circle panel-icon"></i> {{ __('lab.backend.booking.detail.system_info') }}
                                </h4>
                            </div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <table class="table table-borderless info-table">
                                            <tr>
                                                <td width="40%"><strong>{{ __('lab.backend.booking.detail.status') }}</strong></td>
                                                <td>
                                                    @if ($model->status == 'pending')
                                                    <span class="label label-warning custom-label">
                                                        <i class="fa fa-clock-o label-icon"></i> {{ __('lab.backend.booking.status_pending') }}
                                                    </span>
                                                    @elseif($model->status == 'confirmed')
                                                    <span class="label custom-label" style="background:#1ab394;color:#fff;">
                                                        <i class="fa fa-check label-icon"></i> {{ __('lab.backend.booking.status_confirmed') }}
                                                    </span>
                                                    @elseif($model->status == 'paid')
                                                    <span class="label label-primary custom-label">
                                                        <i class="fa fa-money label-icon"></i> {{ __('lab.backend.booking.status_paid') }}
                                                    </span>
                                                    @else
                                                    <span class="label label-danger custom-label">
                                                        <i class="fa fa-times label-icon"></i> {{ __('lab.backend.booking.status_cancelled') }}
                                                    </span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>{{ __('lab.backend.booking.detail.created_at') }}</strong></td>
                                                <td>
                                                    <span class="datetime-info">
                                                        <i class="fa fa-calendar datetime-icon"></i>
                                                        {{ $bookingSlots->first()->created_at->format('d/m/Y H:i:s') }}
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>{{ __('lab.backend.booking.detail.updated_at') }}</strong></td>
                                                <td>
                                                    <span class="datetime-info">
                                                        <i class="fa fa-edit datetime-icon"></i>
                                                        {{ $bookingSlots->last()->updated_at->format('d/m/Y H:i:s') }}
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>

                                        <div class="hr-line-dashed"></div>
                                        <h5>{{ __('lab.backend.booking.detail.actions') }}</h5>
                                        <div class="btn-group">
                                            @if($model->status == 'pending' || $model->status == 'confirmed')
                                            <form action="{{ route('booking-slot.update-status', $model->booking_group) }}" method="POST" style="display: inline;">
                                                @csrf
                                                @method('PUT') {{-- Cần thêm dòng này --}}
                                                <input type="hidden" name="status" value="paid">
                                                <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> {{ __('lab.backend.booking.detail.confirm_payment') }}</button>
                                            </form>
                                            @endif
                                            @if($model->status == 'paid')
                                            <form action="{{ route('booking-slot.update-status', $model->booking_group) }}" method="POST" style="display: inline;">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="status" value="confirmed">
                                                <button type="submit" class="btn btn-warning"><i class="fa fa-undo"></i> {{ __('lab.backend.booking.detail.revert_payment') }}</button>
                                            </form>
                                            @endif

                                            @if($model->status != 'cancelled')
                                            <form action="{{ route('booking-slot.cancel', $model->booking_group) }}" method="POST" style="display: inline;" onsubmit="return showCancelReasonPopup(event);">
                                                @csrf
                                                <input type="hidden" name="cancel_reason" id="cancelReasonInput">
                                                <button type="submit" class="btn btn-danger"><i class="fa fa-times"></i> {{ __('lab.backend.booking.detail.cancel_booking') }}</button>
                                            </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>


                <div class="ibox-content">
                    <h4><i class="fa fa-envelope"></i> {{ __('lab.backend.booking.detail.notify_customer') }}</h4>
                    <p>{{ __('lab.backend.booking.detail.notify_customer_desc') }}</p>

                    <div class="btn-group">
                        <!-- Chỉ hiển thị nút gửi thông tin thanh toán khi chưa thanh toán -->
                        @if ($model->status == 'pending' || $model->status == 'confirmed')
                        <form action="{{ route('booking-slot.send-mail-payment', $model->id) }}" method="POST" style="display: inline;">
                            @csrf
                            <button type="submit" class="btn btn-primary"><i class="fa fa-money"></i> {{ __('lab.backend.booking.detail.send_payment_info') }}</button>
                        </form>
                        @endif

                        <!-- Chỉ hiển thị nút check-in khi đã thanh toán -->
                        @if ($model->status == 'paid')
                        <form action="{{ route('booking-slot.send-mail-checkin', $model->id) }}" method="POST" style="display: inline;">
                            @csrf
                            <button type="submit" class="btn btn-info"><i class="fa fa-calendar-check-o"></i> {{ __('lab.backend.booking.detail.send_checkin_info') }}</button>
                        </form>
                        @endif
                    </div>

                    @if ($model->qrcode)
                    <div class="text-center qr-code-section">
                        <strong>{{ __('lab.backend.booking.detail.qrcode') }}</strong><br>
                        <div class="qr-code-container">
                            <img src="{{ $model->qrcode }}" alt="QR Code"
                                class="img-responsive qr-code-img">
                        </div>
                    </div>
                    @endif
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Form ẩn để cập nhật trạng thái -->
<form id="statusUpdateForm" method="POST" style="display: none;">
    @csrf
    @method('PUT')
    <input type="hidden" name="status" id="statusInput">
</form>

<!-- Popup nhập lý do hủy -->
<div id="cancelReasonModal" class="modal" tabindex="-1" role="dialog" style="display:none; background:rgba(0,0,0,0.4); position:fixed; top:0; left:0; width:100vw; height:100vh; z-index:9999; align-items:center; justify-content:center;">
  <div class="modal-dialog" role="document" style="max-width:400px; margin:auto;">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">{{ __('lab.backend.booking.detail.cancel_modal_title') }}</h5>
      </div>
      <div class="modal-body">
        <textarea id="cancelReasonTextarea" class="form-control" rows="3" placeholder="{{ __('lab.backend.booking.detail.cancel_modal_placeholder') }}" required style="resize:vertical;"></textarea>
        <div id="cancelReasonError" style="color:red; font-size:0.95em; margin-top:5px; display:none;">{{ __('lab.backend.booking.detail.cancel_modal_error') }}</div>
      </div>
      <div class="modal-footer" style="display:flex; justify-content:flex-end; gap:10px;">
        <button type="button" class="btn btn-secondary" onclick="closeCancelReasonModal()">{{ __('lab.backend.booking.detail.cancel_modal_close') }}</button>
        <button type="button" class="btn btn-danger" onclick="submitCancelReason()">{{ __('lab.backend.booking.detail.cancel_modal_confirm') }}</button>
      </div>
    </div>
  </div>
</div>

<script>
function showCancelReasonPopup(e) {
    e.preventDefault();
    document.getElementById('cancelReasonModal').style.display = 'flex';
    document.getElementById('cancelReasonTextarea').value = '';
    document.getElementById('cancelReasonError').style.display = 'none';
    return false;
}
function closeCancelReasonModal() {
    document.getElementById('cancelReasonModal').style.display = 'none';
}
function submitCancelReason() {
    var reason = document.getElementById('cancelReasonTextarea').value.trim();
    if (!reason) {
        document.getElementById('cancelReasonError').style.display = 'block';
        return;
    }
    document.getElementById('cancelReasonInput').value = reason;
    // Tìm form hủy booking và submit
    var forms = document.querySelectorAll('form[action*="booking-slot/cancel"]');
    if (forms.length > 0) {
        forms[0].submit();
    }
}
</script>

<style>
    /* Styling for buttons */
    .action-btn {
        margin-right: 8px;
        margin-bottom: 5px;
        padding: 8px 16px;
        border-radius: 4px;
        transition: all 0.3s ease;
    }

    .action-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .title-action {
        text-align: right;
        padding-top: 10px;
    }

    .btn-group-custom {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .btn-group-custom .action-btn {
        margin-right: 0;
        flex: 0 0 auto;
    }

    /* Icon spacing in buttons */
    .btn-icon {
        margin-right: 6px;
    }

    /* Panel title icons */
    .panel-icon {
        margin-right: 8px;
        color: #666;
    }

    /* Labels styling */
    .custom-label {
        padding: 6px 12px;
        font-size: 12px !important;
        font-weight: 500;
        border-radius: 4px;
        display: inline-block;
        line-height: 1.2;
    }

    .label-icon {
        margin-right: 4px;
    }

    /* Table styling */
    .info-table {
        margin-bottom: 0;
    }

    .info-table td {
        padding: 12px 8px;
        border: none;
        vertical-align: middle;
    }

    .info-table td:first-child {
        padding-left: 0;
    }

    /* Contact links */
    .contact-link {
        color: #337ab7;
        text-decoration: none;
    }

    .contact-link:hover {
        color: #23527c;
        text-decoration: underline;
    }

    /* Time slot info */
    .time-slot-info {
        line-height: 1.4;
    }

    .time-slot-info strong {
        display: block;
        margin-bottom: 4px;
    }

    /* Device description */
    .device-description {
        margin-bottom: 0;
        padding: 15px;
    }

    .description-text {
        margin-top: 8px;
        line-height: 1.5;
    }

    /* DateTime info */
    .datetime-info {
        display: flex;
        align-items: center;
    }

    .datetime-icon {
        margin-right: 8px;
        color: #666;
        width: 16px;
        text-align: center;
    }

    /* QR Code section */
    .qr-code-section {
        padding: 15px;
    }

    .qr-code-container {
        margin-top: 15px;
    }

    .qr-code-img {
        max-width: 150px;
        height: auto;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 5px;
        background: white;
    }

    /* Panel improvements */
    .panel {
        margin-bottom: 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        border-radius: 6px;
        overflow: hidden;
    }

    .panel-heading {
        background: #f8f9fa;
        border-bottom: 1px solid #dee2e6;
        padding: 15px 20px;
    }

    .panel-body {
        padding: 20px;
    }

    .panel-title {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
        color: #333;
    }

    /* Responsive design */
    @media (max-width: 768px) {
        .btn-group-custom {
            flex-direction: column;
            align-items: stretch;
        }

        .action-btn {
            width: 100%;
            margin-bottom: 8px;
            text-align: center;
        }

        .title-action {
            text-align: center;
            margin-top: 15px;
        }

        .qr-code-img {
            max-width: 120px;
        }
    }

    /* Print styles */
    @media print {

        .btn,
        .ibox-tools,
        .title-action,
        .btn-group-custom {
            display: none !important;
        }

        .panel {
            border: 1px solid #ddd !important;
            box-shadow: none !important;
            break-inside: avoid;
            margin-bottom: 15px;
        }

        .label,
        .custom-label {
            border: 1px solid #333 !important;
            color: #000 !important;
            background: #fff !important;
        }

        .panel-heading {
            background: #f5f5f5 !important;
            border-bottom: 1px solid #333 !important;
        }

        .info-table td {
            padding: 8px 4px;
        }

        .qr-code-img {
            max-width: 100px;
        }
    }
</style>

@push('scripts')
<script>
    // Any specific scripts for this view can go here
</script>
@endpush
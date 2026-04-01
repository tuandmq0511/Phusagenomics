@include('backend.dashboard.component.breadcrumb', ['title' => 'Chi tiết lịch đặt booking slot'])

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
        <h2>Chi tiết lịch đặt booking slot #{{ $bookingSlot->id }}</h2>
        <ol class="breadcrumb" style="margin-bottom:10px;">
            <li>
                <a href="{{ route('dashboard.index') }}">Dashboard</a>
            </li>
            <li>
                <a href="{{ route('booking-slot.index') }}">Booking Slots</a>
            </li>
            <li class="active">
                <strong>Chi tiết #{{ $bookingSlot->id }}</strong>
            </li>
        </ol>
    </div>
    <div class="col-lg-4">
        <div class="title-action">
            <a href="{{ route('booking-slot.edit', $bookingSlot->id) }}" class="btn btn-primary">
                <i class="fa fa-edit"></i> Chỉnh sửa
            </a>
            <a href="{{ route('booking-slot.index') }}" class="btn btn-white">
                <i class="fa fa-arrow-left"></i> Quay lại
            </a>
        </div>
    </div>
</div>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>Thông tin chi tiết lịch đặt</h5>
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
                <div class="row">
                    <!-- Thông tin khách hàng -->
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-user"></i> Thông tin khách hàng
                                </h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="30%"><strong>Họ tên:</strong></td>
                                        <td>{{ $bookingSlot->name }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td>
                                            <a href="mailto:{{ $bookingSlot->email }}">{{ $bookingSlot->email }}</a>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Số điện thoại:</strong></td>
                                        <td>
                                            <a href="tel:{{ $bookingSlot->phone }}">{{ $bookingSlot->phone }}</a>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Thông tin đặt chỗ -->
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-calendar"></i> Thông tin đặt chỗ
                                </h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="30%"><strong>Ngày đặt:</strong></td>
                                        <td>
                                            <span class="label label-info">
                                                {{ \Carbon\Carbon::parse($bookingSlot->booking_date)->format('d/m/Y') }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Khung giờ:</strong></td>
                                        <td>
                                            <strong>Slot {{ $bookingSlot->timeSlot->slot_index ?? 'N/A' }}</strong><br>
                                            <small class="text-muted">
                                                {{ $bookingSlot->timeSlot->start_time ?? 'N/A' }} - {{ $bookingSlot->timeSlot->end_time ?? 'N/A' }}
                                            </small>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Trạng thái:</strong></td>
                                        <td>
                                            @if($bookingSlot->status == 'pending')
                                                <span class="label label-warning">
                                                    <i class="fa fa-clock-o"></i> Chờ xác nhận
                                                </span>
                                            @elseif($bookingSlot->status == 'confirmed')
                                                <span class="label label-success">
                                                    <i class="fa fa-check"></i> Đã xác nhận
                                                </span>
                                            @else
                                                <span class="label label-danger">
                                                    <i class="fa fa-times"></i> Đã hủy
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Thông tin thiết bị và phòng lab -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-desktop"></i> Thông tin thiết bị & phòng lab
                                </h4>
                            </div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-borderless">
                                            <tr>
                                                <td width="30%"><strong>Tên thiết bị:</strong></td>
                                                <td>
                                                    <span class="label label-primary">
                                                        {{ $bookingSlot->device->name ?? 'N/A' }}
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Phòng Lab:</strong></td>
                                                <td>
                                                    <span class="label label-info">
                                                        {{ $bookingSlot->device->lab->name ?? 'N/A' }}
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Trạng thái thiết bị:</strong></td>
                                                <td>
                                                    @if(($bookingSlot->device->status ?? '') == 'active')
                                                        <span class="label label-success">
                                                            <i class="fa fa-check-circle"></i> Hoạt động
                                                        </span>
                                                    @else
                                                        <span class="label label-danger">
                                                            <i class="fa fa-times-circle"></i> Không hoạt động
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        @if($bookingSlot->device->description ?? '')
                                            <div class="alert alert-info">
                                                <strong>Mô tả thiết bị:</strong><br>
                                                {{ $bookingSlot->device->description }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Thông tin thời gian tạo/cập nhật -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-info-circle"></i> Thông tin hệ thống
                                </h4>
                            </div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-borderless">
                                            <tr>
                                                <td width="40%"><strong>Thời gian tạo:</strong></td>
                                                <td>
                                                    <i class="fa fa-calendar"></i>
                                                    {{ $bookingSlot->created_at->format('d/m/Y H:i:s') }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Cập nhật lần cuối:</strong></td>
                                                <td>
                                                    <i class="fa fa-edit"></i>
                                                    {{ $bookingSlot->updated_at->format('d/m/Y H:i:s') }}
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        @if($bookingSlot->qrcode)
                                            <div class="text-center">
                                                <strong>QR Code:</strong><br>
                                                <img src="{{ $bookingSlot->qrcode }}" alt="QR Code" class="img-responsive" style="max-width: 150px; margin: 10px auto;">
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-cogs"></i> Thao tác nhanh
                                </h4>
                            </div>
                            <div class="panel-body">
                                <div class="btn-group" role="group">
                                    <!-- Cập nhật trạng thái -->
                                    @if($bookingSlot->status != 'confirmed')
                                        <button type="button" class="btn btn-success" onclick="updateStatus({{ $bookingSlot->id }}, 'confirmed')">
                                            <i class="fa fa-check"></i> Xác nhận
                                        </button>
                                    @endif
                                    
                                    @if($bookingSlot->status != 'cancelled')
                                        <button type="button" class="btn btn-danger" onclick="updateStatus({{ $bookingSlot->id }}, 'cancelled')">
                                            <i class="fa fa-times"></i> Hủy bỏ
                                        </button>
                                    @endif
                                    
                                    @if($bookingSlot->status != 'pending')
                                        <button type="button" class="btn btn-warning" onclick="updateStatus({{ $bookingSlot->id }}, 'pending')">
                                            <i class="fa fa-clock-o"></i> Chờ xác nhận
                                        </button>
                                    @endif
                                    
                                    <!-- Edit -->
                                    <a href="{{ route('booking-slot.edit', $bookingSlot->id) }}" class="btn btn-primary">
                                        <i class="fa fa-edit"></i> Chỉnh sửa
                                    </a>
                                    
                                    <!-- Delete -->
                                    <a href="{{ route('booking-slot.delete', $bookingSlot->id) }}" 
                                       class="btn btn-danger" 
                                       onclick="return confirm('{{ __('messages.common.confirm_delete') }}')">
                                        <i class="fa fa-trash"></i> Xóa
                                    </a>
                                    
                                    <!-- Print -->
                                    <button type="button" class="btn btn-info" onclick="window.print()">
                                        <i class="fa fa-print"></i> In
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

<!-- Form ẩn để cập nhật trạng thái -->
<form id="statusUpdateForm" method="POST" style="display: none;">
    @csrf
    @method('PUT')
    <input type="hidden" name="status" id="statusInput">
</form>

<script>
function updateStatus(bookingId, status) {
    let statusText = '';
    switch(status) {
        case 'confirmed':
            statusText = 'xác nhận';
            break;
        case 'cancelled':
            statusText = 'hủy bỏ';
            break;
        case 'pending':
            statusText = 'chuyển về chờ xác nhận';
            break;
    }
    
    if(confirm(`Bạn có chắc chắn muốn ${statusText} lịch đặt này?`)) {
        const form = document.getElementById('statusUpdateForm');
        form.action = `/booking-slot/${bookingId}/update-status`;
        document.getElementById('statusInput').value = status;
        form.submit();
    }
}

// Print styles
window.addEventListener('beforeprint', function() {
    // Hide action buttons when printing
    document.querySelectorAll('.btn, .ibox-tools, .title-action').forEach(function(el) {
        el.style.display = 'none';
    });
});

window.addEventListener('afterprint', function() {
    // Show action buttons after printing
    document.querySelectorAll('.btn, .ibox-tools, .title-action').forEach(function(el) {
        el.style.display = '';
    });
});
</script>

<style>
@media print {
    .btn, .ibox-tools, .title-action {
        display: none !important;
    }
    
    .panel {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
    
    .label {
        border: 1px solid #333 !important;
        color: #000 !important;
    }
}</style>
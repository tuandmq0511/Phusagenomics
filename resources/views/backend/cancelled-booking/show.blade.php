{{-- @include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['title']]) --}}

<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>{{ __('lab.backend.cancelled_detail.heading_group', ['group' => $model->booking_group]) }}</h2>
        <ol class="breadcrumb" style="margin-bottom:10px;">
            <li>
                <a href="{{ route('dashboard.index') }}">{{ __('lab.backend.common.dashboard') }}</a>
            </li>
            <li><a href="{{ route('booking-slot.index', ['booking_scope' => 'cancelled']) }}">{{ __('lab.backend.cancelled_detail.breadcrumb_cancelled') }}</a></li>
            <li class="active"><strong>{{ __('lab.backend.cancelled_detail.breadcrumb_group', ['group' => $model->booking_group]) }}</strong></li>
        </ol>
    </div>
    <div class="col-lg-4">
        <div class="title-action">
            <a href="{{ route('booking-slot.index', ['booking_scope' => 'cancelled']) }}" class="btn btn-white action-btn">
                <i class="fa fa-arrow-left"></i> {{ __('lab.backend.cancelled_detail.back') }}
            </a>
        </div>
    </div>
</div>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ __('lab.backend.cancelled_detail.ibox_title') }}</h5>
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
                    <!-- Thiết bị & Lab -->
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-desktop panel-icon"></i> {{ __('lab.backend.cancelled_detail.device_lab_info') }}
                                </h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-borderless info-table">
                                    <tr>
                                        <td width="30%"><strong>{{ __('lab.backend.cancelled_detail.device_name') }}</strong></td>
                                        <td><span class="label label-primary custom-label">{{ $model->device->name ?? 'N/A' }}</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.lab_room') }}</strong></td>
                                        <td><span class="label label-info custom-label">{{ $model->device->lab->name ?? 'N/A' }}</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.device_status') }}</strong></td>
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
                                @if ($model->device->description ?? '')
                                <div class="alert alert-info device-description">
                                    <strong>{{ __('lab.backend.cancelled_detail.device_description') }}</strong><br>
                                    <div class="description-text">{{ $model->device->description }}</div>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <!-- Thông tin đặt chỗ -->
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-calendar panel-icon"></i> {{ __('lab.backend.cancelled_detail.booking_info') }}
                                </h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-borderless info-table">
                                    <tr>
                                        <td width="30%"><strong>{{ __('lab.backend.cancelled_detail.booking_date') }}</strong></td>
                                        <td><span class="label custom-label" style="background:#1c84c6;color:#fff;">{{ \Carbon\Carbon::parse($model->booking_date)->format('d/m/Y') }}</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.time_slots') }}</strong></td>
                                        <td>
                                            @php
                                                $requiredSlots = $model->device->required_slots ?? 1;
                                                $sortedSlots = $cancelledSlots->sortBy(function($b) {
                                                    return $b->timeSlot ? $b->timeSlot->start_time : '';
                                                })->values();
                                                $groups = [];
                                                for ($i = 0; $i < $sortedSlots->count(); $i += $requiredSlots) {
                                                    $g = $sortedSlots->slice($i, $requiredSlots);
                                                    $groups[] = [
                                                        'start' => $g->first()->timeSlot->start_time ?? null,
                                                        'end' => $g->last()->timeSlot->end_time ?? null,
                                                    ];
                                                }
                                            @endphp
                                            @foreach($groups as $g)
                                                <span class="label label-warning custom-label mb-2" style="display: inline-block; margin-right: 5px;">
                                                    {{ optional($g['start']) ? \Carbon\Carbon::parse($g['start'])->format('H:i') : 'N/A' }} -
                                                    {{ optional($g['end']) ? \Carbon\Carbon::parse($g['end'])->format('H:i') : 'N/A' }}
                                                </span>
                                            @endforeach
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="2">
                                            @if(isset($chemicalSuppliesBooked) && count($chemicalSuppliesBooked) > 0)
                                                <div style="margin: 10px 0 15px 0;">
                                                    <strong>🧪 {{ __('lab.backend.cancelled_detail.chemicals_ordered') }}</strong>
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
                                        <td><strong>{{ __('lab.backend.cancelled_detail.total_cost') }}</strong></td>
                                        <td>
                                            @php
                                                $requiredSlots = $model->device->required_slots ?? 1;
                                                $totalGroups = ceil($cancelledSlots->count() / $requiredSlots);
                                                $deviceCost = $totalGroups * ($model->device->price ?? 0);
                                                $totalChemical = 0;
                                                if(isset($chemicalSuppliesBooked) && count($chemicalSuppliesBooked) > 0) {
                                                    foreach($chemicalSuppliesBooked as $chem) {
                                                        $totalChemical += $chem->price_at_booking * ($chem->quantity ?? 1);
                                                    }
                                                }
                                                $totalCost = $deviceCost + $totalChemical;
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
                                    <i class="fa fa-user panel-icon"></i> {{ __('lab.backend.cancelled_detail.customer_info') }}
                                </h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-borderless info-table">
                                    <tr>
                                        <td width="30%"><strong>{{ __('lab.backend.cancelled_detail.full_name') }}</strong></td>
                                        <td>{{ $model->name }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.email') }}</strong></td>
                                        <td><a href="mailto:{{ $model->email }}" class="contact-link">{{ $model->email }}</a></td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.phone') }}</strong></td>
                                        <td><a href="tel:{{ $model->phone }}" class="contact-link">{{ $model->phone }}</a></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- Thông tin hệ thống & Hành động -->
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-cogs panel-icon"></i> {{ __('lab.backend.cancelled_detail.system_info') }}
                                </h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-borderless info-table">
                                    <tr>
                                        <td width="30%"><strong>{{ __('lab.backend.cancelled_detail.status') }}</strong></td>
                                        <td>
                                            <span class="label label-danger custom-label">{{ __('lab.backend.booking.status_cancelled') }}</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.created_at') }}</strong></td>
                                        <td>{{ $model->created_at ? \Carbon\Carbon::parse($model->created_at)->format('d/m/Y H:i:s') : '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.updated_at') }}</strong></td>
                                        <td>{{ $model->updated_at ? \Carbon\Carbon::parse($model->updated_at)->format('d/m/Y H:i:s') : '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.cancel_reason') }}</strong></td>
                                        <td>{{ $model->cancel_reason }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.cancelled_by') }}</strong></td>
                                        <td>{{ $cancelled_by_name ?? $model->cancelled_by }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.cancelled_at') }}</strong></td>
                                        <td>{{ $model->cancelled_at ? \Carbon\Carbon::parse($model->cancelled_at)->format('d/m/Y H:i') : '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('lab.backend.cancelled_detail.note') }}</strong></td>
                                        <td>{{ $model->note }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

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
    }
</style> 
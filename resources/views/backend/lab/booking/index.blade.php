{{-- @include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'][$config['method']]['title']]) --}}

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
        <h2>{{ __('lab.backend.booking.title') }}</h2>
        <ol class="breadcrumb" style="margin-bottom:10px;">
            <li>
                <a href="{{ route('dashboard.index') }}">{{ __('lab.backend.common.dashboard') }}</a>
            </li>
            <li class="active"><strong>{{ __('lab.backend.booking.breadcrumb') }}</strong></li>
        </ol>
    </div>
</div>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ __('lab.backend.booking.list_title') }}</h5>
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
                {{-- <form action="{{ route('booking-slot.index') }}" method="GET">
                    <div class="filter-wrapper">
                        <div class="uk-flex uk-flex-middle uk-flex-space-between">
                            <div class="perpage">
                                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                    <select name="perpage" class="form-control input-sm selectpicker show-tick"
                                        style="width: 80px;" onchange="this.form.submit()">
                                        @for ($i = 20; $i <= 200; $i += 20)
                                            <option {{ request('perpage') == $i ? 'selected' : '' }}
                                                value="{{ $i }}">{{ $i }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <div class="search uk-flex uk-flex-middle">
                                <div class="uk-search uk-flex uk-flex-middle mr10">
                                    <div class="input-group">
                                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                                            placeholder="Tìm theo tên, email, số điện thoại..." class="form-control">
                                        <span class="input-group-btn">
                                            <button type="submit" name="search" value="search"
                                                class="btn btn-primary mb0 btn-sm">Tìm kiếm</button>
                                        </span>
                                    </div>
                                </div>
                                <div class="uk-search uk-flex uk-flex-middle mr10">
                                    <select name="lab_id" class="form-control mr10" onchange="this.form.submit()">
                                        <option value="">Chọn phòng Lab</option>
                                        @foreach ($labs as $lab)
                                            <option {{ request('lab_id') == $lab->id ? 'selected' : '' }}
                                                value="{{ $lab->id }}">{{ $lab->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="uk-search uk-flex uk-flex-middle mr10">
                                    <select name="device_id" class="form-control mr10" onchange="this.form.submit()">
                                        <option value="">Chọn thiết bị</option>
                                        @foreach ($devices as $device)
                                            <option {{ request('device_id') == $device->id ? 'selected' : '' }}
                                                value="{{ $device->id }}">{{ $device->name }}
                                                ({{ $device->lab->name }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="uk-search uk-flex uk-flex-middle mr10">
                                    <select name="status" class="form-control mr10" onchange="this.form.submit()">
                                        <option value="">Chọn trạng thái</option>
                                        <option {{ request('status') == 'pending' ? 'selected' : '' }} value="pending">
                                            Chờ xác nhận</option>
                                        <option {{ request('status') == 'confirmed' ? 'selected' : '' }}
                                            value="confirmed">Đã xác nhận</option>
                                        <option {{ request('status') == 'cancelled' ? 'selected' : '' }}
                                            value="cancelled">Đã hủy</option>
                                    </select>
                                </div>
                                <div class="uk-search uk-flex uk-flex-middle mr10">
                                    <input type="date" name="booking_date" value="{{ request('booking_date') }}"
                                        class="form-control mr10" onchange="this.form.submit()">
                                </div>
                                <div class="uk-search uk-flex uk-flex-middle mr10">
                                    <select name="time_slot_id" class="form-control mr10" onchange="this.form.submit()">
                                        <option value="">Chọn khung giờ</option>
                                        @foreach ($timeSlots as $timeSlot)
                                            <option {{ request('time_slot_id') == $timeSlot->id ? 'selected' : '' }}
                                                value="{{ $timeSlot->id }}">
                                                Slot {{ $timeSlot->slot_index }}: 

                                                {{ optional($timeSlot?->start_time)->format('H:i') ?? 'N/A' }} - 
                                                {{ optional($timeSlot?->end_time)->format('H:i') ?? 'N/A' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <a href="{{ route('booking-slot.create') }}" class="btn btn-danger">
                                    <i class="fa fa-plus mr5"></i>{{ __('lab.backend.booking.add_new') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </form> --}}

                <form action="{{ route('booking-slot.index') }}" method="GET">
                    <div class="filter-wrapper">
                        <!-- Hàng 1: Perpage và tìm kiếm -->
                        <div class="uk-flex uk-flex-middle uk-flex-space-between mb15">
                            <div class="perpage">
                                <div class="uk-flex uk-flex-middle">
                                    <select name="perpage" class="form-control input-sm selectpicker show-tick"
                                        style="width: 80px;" onchange="this.form.submit()">
                                        @for ($i = 20; $i <= 200; $i += 20)
                                            <option {{ request('perpage') == $i ? 'selected' : '' }}
                                                value="{{ $i }}">{{ $i }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            
                        </div>
                        
                        <!-- Hàng 2: Các bộ lọc -->
                        <div class="uk-flex uk-flex-middle uk-flex-wrap" style="width: 100%;">
                            <div class="uk-search uk-flex uk-flex-middle mr10 mb10">
                                <select name="booking_scope" class="form-control" onchange="this.form.submit()">
                                    <option value="all" {{ request('booking_scope', 'all') === 'all' ? 'selected' : '' }}>{{ __('lab.backend.booking.scope_all') }}</option>
                                    <option value="active" {{ request('booking_scope') === 'active' ? 'selected' : '' }}>{{ __('lab.backend.booking.scope_active') }}</option>
                                    <option value="cancelled" {{ request('booking_scope') === 'cancelled' ? 'selected' : '' }}>{{ __('lab.backend.booking.scope_cancelled') }}</option>
                                </select>
                            </div>
                            <div class="uk-search uk-flex uk-flex-middle mr10 mb10">
                                <select name="lab_id" class="form-control" onchange="this.form.submit()">
                                    <option value="">{{ __('lab.backend.device.select_lab') }}</option>
                                    @foreach ($labs as $lab)
                                        <option {{ request('lab_id') == $lab->id ? 'selected' : '' }}
                                            value="{{ $lab->id }}">{{ $lab->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="uk-search uk-flex uk-flex-middle mr10 mb10">
                                <select name="device_id" class="form-control" onchange="this.form.submit()">
                                    <option value="">{{ __('lab.backend.booking.select_device') }}</option>
                                    @foreach ($devices as $device)
                                        <option {{ request('device_id') == $device->id ? 'selected' : '' }}
                                            value="{{ $device->id }}">{{ $device->name }}
                                            ({{ $device->lab->name }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="uk-search uk-flex uk-flex-middle mr10 mb10">
                                <select name="status" class="form-control" onchange="this.form.submit()">
                                    <option value="">{{ __('lab.backend.booking.select_status') }}</option>
                                    <option {{ request('status') == 'pending' ? 'selected' : '' }} value="pending">
                                        {{ __('lab.backend.booking.status_pending') }}</option>
                                    <option {{ request('status') == 'confirmed' ? 'selected' : '' }}
                                        value="confirmed">{{ __('lab.backend.booking.status_confirmed') }}</option>

                                    <option {{ request('status') == 'paid' ? 'selected' : '' }}
                                    value="paid">{{ __('lab.backend.booking.status_paid') }}</option>
                                        
                                    <option {{ request('status') == 'cancelled' ? 'selected' : '' }}
                                        value="cancelled">{{ __('lab.backend.booking.status_cancelled') }}</option>
                                </select>
                            </div>
                            <div class="uk-search uk-flex uk-flex-middle mr10 mb10">
                                <input type="text" name="booking_date" value="{{ request('booking_date') }}"
                                    class="form-control" placeholder="dd/mm/yyyy" onchange="this.form.submit()">
                            </div>
                            <div class="uk-search uk-flex uk-flex-middle mr10 mb10">
                                <select name="time_slot_id" class="form-control" onchange="this.form.submit()">
                                    <option value="">{{ __('lab.backend.booking.select_time_slot') }}</option>
                                    @foreach ($timeSlots as $timeSlot)
                                        <option {{ request('time_slot_id') == $timeSlot->id ? 'selected' : '' }}
                                            value="{{ $timeSlot->id }}">
                                            Slot {{ $timeSlot->slot_index }}: 
                                            {{ optional($timeSlot?->start_time)->format('H:i') ?? 'N/A' }} - 
                                            {{ optional($timeSlot?->end_time)->format('H:i') ?? 'N/A' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="search uk-flex uk-flex-middle mb10">
                                <div class="uk-search uk-flex uk-flex-middle mr10">
                                    <div class="input-group">
                                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                                            placeholder="{{ __('lab.backend.booking.search_customer') }}" class="form-control">
                                        <span class="input-group-btn">
                                            <button type="submit" name="search" value="search"
                                                class="btn btn-primary mb0 btn-sm">{{ __('lab.backend.common.search') }}</button>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div style="flex: 1; min-width: 1px;"></div>
                            <a href="{{ route('booking-slot.create') }}" class="btn btn-danger mb10">
                                <i class="fa fa-plus mr5"></i>{{ __('lab.backend.booking.add_new') }}
                            </a>

                        </div>
                    </div>
                </form>

                @if (isset($bookingSlots) && count($bookingSlots) > 0)
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('lab.backend.booking.customer_info') }}</th>
                                    <th>{{ __('lab.backend.booking.select_device') }}</th>
                                    <th>{{ __('lab.backend.device.lab_room') }}</th>
                                    <th>{{ __('lab.backend.booking.booking_date') }}</th>
                                    <th>{{ __('lab.backend.booking.time_slot') }}</th>
                                    <th>{{ __('lab.backend.common.status') }}</th>
                                    <th>{{ __('lab.backend.booking.total_cost') }}</th>
                                    <th class="text-center">{{ __('lab.backend.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bookingSlots as $group)
                                    <tr>
                                        <td>{{ ($bookingSlots->currentPage() - 1) * $bookingSlots->perPage() + $loop->iteration }}</td>
                                        <td>
                                            <strong>{{ $group->name }}</strong><br>
                                            <small>{{ $group->email }}</small><br>
                                            <small>{{ $group->phone }}</small>
                                            @if($group->booking_group)
                                                <br><small>Group: <span class="text-info">{{ $group->booking_group }}</span></small>
                                            @endif
                                        </td>
                                        <td>{{ $group->device->name ?? 'N/A' }}</td>
                                        <td>{{ $group->lab->name ?? 'N/A' }}</td>
                                        <td>{{ \Carbon\Carbon::parse($group->booking_date)->format('d/m/Y') }}</td>
                                        <td>
                                            @php
                                                $slotsPerGroup = $group->device->required_slots ?? 1;
                                                $sortedSlots = $group->slots->sortBy(function($b) {
                                                    return $b->timeSlot->start_time;
                                                })->values();
                                                $groups = [];
                                                for ($i = 0; $i < $sortedSlots->count(); $i += $slotsPerGroup) {
                                                    $g = $sortedSlots->slice($i, $slotsPerGroup);
                                                    $groups[] = [
                                                        'start' => $g->first()->timeSlot->start_time,
                                                        'end' => $g->last()->timeSlot->end_time,
                                                    ];
                                                }
                                            @endphp
                                            @foreach($groups as $g)
                                                <div class="slot-item">
                                                    {{ optional($g['start'])->format('H:i') ?? 'N/A' }} - {{ optional($g['end'])->format('H:i') ?? 'N/A' }}
                                                </div>
                                            @endforeach
                                        </td>
                                        <td class="text-center">
                                            @if ($group->status == 'pending')
                                                <span class="label label-warning">{{ __('lab.backend.booking.status_pending') }}</span>
                                            @elseif($group->status == 'confirmed')
                                                <span class="label label-primary">{{ __('lab.backend.booking.status_confirmed') }}</span>
                                            @elseif($group->status == 'paid')
                                                 <span class="label label-success">{{ __('lab.backend.booking.status_paid') }}</span>
                                            @elseif($group->status == 'cancelled')
                                                <span class="label label-danger">{{ __('lab.backend.booking.status_cancelled') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $slotsPerGroup = $group->device->required_slots ?? 1;
                                                $totalGroups = ceil(count($group->slots) / $slotsPerGroup);
                                                $deviceCost = $totalGroups * ($group->device->price ?? 0);
                                                $chemicalTotal = $group->booking_group
                                                    ? \DB::table('booking_chemical_supply')
                                                        ->where('booking_group', $group->booking_group)
                                                        ->sum(\DB::raw('price_at_booking * quantity'))
                                                    : 0;
                                                $totalCost = $deviceCost + $chemicalTotal;
                                            @endphp
                                            <span class="label label-info">{{ number_format($totalCost) }} {{ __('lab.backend.device.form.currency') }}</span>
                                        </td>
                                        <td class="text-center">
                                            @if(($group->source ?? 'active') === 'cancelled')
                                                <a href="{{ route('booking-slot.cancelled.show', $group->id) }}" class="btn btn-success btn-sm"><i class="fa fa-eye"></i></a>
                                                <span class="label label-default">{{ __('lab.backend.booking.cancelled_badge') }}</span>
                                            @else
                                                @if($group->booking_group)
                                                    <a href="{{ route('booking-slot.show', $group->booking_group) }}" class="btn btn-success btn-sm"><i class="fa fa-eye"></i></a>
                                                    <a href="{{ route('booking-slot.edit', $group->booking_group) }}" class="btn btn-primary btn-sm"><i class="fa fa-edit"></i></a>
                                                    <form action="{{ route('booking-slot.cancel', $group->booking_group) }}" method="POST" class="delete-form" style="display:inline;" onsubmit="return confirm('{{ __('lab.backend.booking.confirm_cancel_group') }}');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-warning btn-sm" title="{{ __('lab.backend.booking.action_cancel') }}"><i class="fa fa-ban"></i></button>
                                                    </form>
                                                    @if ($group->status == 'confirmed' || $group->status == 'paid')
                                                        <a href="{{ route('booking-slot.send-mail-checkin', $group->id) }}" class="btn btn-info btn-sm"><i class="fa fa-calendar-check-o"></i></a>
                                                    @endif
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="pagination-wrapper">
                            {{ $bookingSlots->links('pagination::bootstrap-4') }}
                        </div>
                    </div>
                @else
                    <div class="text-center">{{ __('lab.backend.booking.empty') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

<form id="delete-form" action="" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<!-- Thêm script khởi tạo datepicker cho input booking_date -->
<link rel="stylesheet" href="{{ asset('public/backend/css/plugins/datapicker/datepicker3.css') }}">
<script src="{{ asset('public/backend/js/plugins/datapicker/bootstrap-datepicker.js') }}"></script>
<script>
$(function() {
    var $input = $('input[name="booking_date"]');
    $input.datepicker({
        format: 'dd/mm/yyyy',
        autoclose: true,
        todayHighlight: true
    });

    $input.on('input', function() {
        var val = $(this).val().trim();
        // Nếu chỉ nhập số (1-31)
        if (/^\d{1,2}$/.test(val)) {
            var day = parseInt(val, 10);
            if (day >= 1 && day <= 31) {
                var now = new Date();
                var month = now.getMonth() + 1;
                var year = now.getFullYear();
                var formatted = (day < 10 ? '0' : '') + day + '/' +
                                (month < 10 ? '0' : '') + month + '/' + year;
                $(this).val(formatted);
                $input.datepicker('update', formatted);
            }
        }
    });
});

$('form').on('submit', function(e) {
    var $input = $('input[name="booking_date"]');
    var val = $input.val().trim();
    // Nếu chỉ nhập số, tự động chuyển đổi trước khi submit
    if (/^\d{1,2}$/.test(val)) {
        var day = parseInt(val, 10);
        if (day >= 1 && day <= 31) {
            var now = new Date();
            var month = now.getMonth() + 1;
            var year = now.getFullYear();
            var formatted = (day < 10 ? '0' : '') + day + '/' +
                            (month < 10 ? '0' : '') + month + '/' + year;
            $input.val(formatted);
            $input.datepicker('update', formatted);
        }
    }
});
</script>

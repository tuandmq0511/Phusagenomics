{{-- @include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'][$config['method']]['title']]) --}}

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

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
        <h2>{{ $config['method'] == 'create' ? __('lab.backend.booking.form.create_title') : __('lab.backend.booking.form.edit_title') }}</h2>
        <ol class="breadcrumb" style="margin-bottom:10px;">
            <li>
                <a href="{{ route('dashboard.index') }}">{{ __('lab.backend.common.dashboard') }}</a>
            </li>
            <li>
                <a href="{{ route('booking-slot.index') }}">Booking Slots</a>
            </li>
            <li class="active">
                <strong>{{ $config['method'] == 'create' ? __('lab.backend.common.add_new') : __('lab.backend.common.update') }}</strong>
            </li>
        </ol>
    </div>
</div>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ $config['method'] == 'create' ? __('lab.backend.booking.form.create_heading') : __('lab.backend.booking.form.edit_heading') }}</h5>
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
                <form
                    action="{{ $config['method'] == 'create' ? route('booking-slot.store') : route('booking-slot.update', $model->id ?? '') }}"
                    method="POST" class="form-horizontal">
                    @csrf
                    @if ($config['method'] == 'edit')
                        @method('PUT')
                    @endif

                    <div class="form-group">
                        <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.customer_name') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $model->name ?? '') }}" placeholder="{{ __('lab.backend.booking.form.customer_name_placeholder') }}"
                                required>
                            @error('name')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.email') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="email" name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email', $model->email ?? '') }}" placeholder="{{ __('lab.backend.booking.form.email_placeholder') }}"
                                required>
                            @error('email')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.phone') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="tel" name="phone"
                                class="form-control @error('phone') is-invalid @enderror"
                                value="{{ old('phone', $model->phone ?? '') }}" placeholder="{{ __('lab.backend.booking.form.phone_placeholder') }}"
                                required>
                            @error('phone')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.device') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select name="device_id" class="form-control @error('device_id') is-invalid @enderror"
                                required onchange="updateAvailableSlots()">
                                <option value="">{{ __('lab.backend.booking.select_device') }}</option>
                                @foreach ($devices as $device)
                                    <option value="{{ $device->id }}" data-lab="{{ $device->lab->name }}"
                                        {{ old('device_id', $model->device_id ?? '') == $device->id ? 'selected' : '' }}>
                                        {{ $device->name }} ({{ $device->lab->name }})
                                    </option>
                                @endforeach
                            </select>
                            @error('device_id')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    {{-- <div class="form-group">
                        <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.date') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="date" name="booking_date"
                                class="form-control @error('booking_date') is-invalid @enderror"
                                value="{{ old('booking_date', $model->booking_date ?? '') }}"
                                min="{{ date('Y-m-d') }}" required onchange="updateAvailableSlots()">
                            @error('booking_date')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div> --}}

                    <div class="form-group">
                        <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.date') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="date" name="booking_date"
                                class="form-control @error('booking_date') is-invalid @enderror"
                                value="{{ old('booking_date', $model->booking_date ? \Carbon\Carbon::parse($model->booking_date)->format('Y-m-d') : '') }}"
                                min="{{ date('Y-m-d') }}" required onchange="updateAvailableSlots()">
                            @error('booking_date')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>


                    <div class="form-group">
                        
                        <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.slot') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select name="time_slot_id" id="time_slot_select"
                                class="form-control @error('time_slot_id') is-invalid @enderror" required>
                                <option value="">{{ __('lab.backend.booking.select_time_slot') }}</option>
                                {{-- @foreach ($timeSlots as $timeSlot)
                                    <option value="{{ $timeSlot->id }}"
                                        {{ old('time_slot_id', $model->time_slot_id ?? '') == $timeSlot->id ? 'selected' : '' }}>
                                        Slot {{ $timeSlot->slot_index }}: {{ $timeSlot->start_time }} -
                                        {{ $timeSlot->end_time }}
                                    </option>
                                @endforeach --}}
                                
                                @foreach ($timeSlots as $timeSlot)
                                    <option value="{{ $timeSlot->id }}"
                                        {{ old('time_slot_id', $model->time_slot_id ?? '') == $timeSlot->id ? 'selected' : '' }}>
                                        Slot {{ $timeSlot->slot_index }}: 
                                        {{ \Carbon\Carbon::parse($timeSlot->start_time)->format('H:i') }} - 
                                        {{ \Carbon\Carbon::parse($timeSlot->end_time)->format('H:i') }}
                                    </option>
                                @endforeach
                            </select>
                            @error('time_slot_id')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                            
                            <div style="margin-top: 4px" class="text-info" id="slot_availability_message" style="display: none;"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-2 control-label">{{ __('lab.backend.common.status') }}</label>
                        <div class="col-sm-10">
                            <select name="status" class="form-control @error('status') is-invalid @enderror">
                                <option value="pending"
                                    {{ old('status', $model->status ?? 'pending') == 'pending' ? 'selected' : '' }}>
                                    {{ __('lab.backend.booking.status_pending') }}
                                </option>
                                <option value="confirmed"
                                    {{ old('status', $model->status ?? '') == 'confirmed' ? 'selected' : '' }}>
                                    {{ __('lab.backend.booking.status_confirmed') }}
                                </option>
                                <option value="cancelled"
                                    {{ old('status', $model->status ?? '') == 'cancelled' ? 'selected' : '' }}>
                                    {{ __('lab.backend.booking.status_cancelled') }}
                                </option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="hr-line-dashed"></div>

                    <div class="form-group">
                        <div class="col-sm-4 col-sm-offset-2">
                            <button class="btn btn-white" type="button" onclick="history.back()">{{ __('lab.backend.common.back') }}</button>
                            <button class="btn btn-primary" type="submit">
                                {{ $config['method'] == 'create' ? __('lab.backend.common.add_new') : __('lab.backend.common.update') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function updateAvailableSlots() {
        const deviceId = document.querySelector('select[name="device_id"]').value;
        const bookingDate = document.querySelector('input[name="booking_date"]').value;
        const messageElement = document.getElementById('slot_availability_message');

        if (deviceId && bookingDate) {
            // Hiển thị thông báo đang kiểm tra
            messageElement.style.display = 'block';
            messageElement.textContent = @json(__('lab.backend.booking.form.slot_checking'));
            messageElement.className = 'text-info';

            // Gọi API để kiểm tra slot đã được đặt
            fetch(`/booking-slot/check-availability?device_id=${deviceId}&booking_date=${bookingDate}`)
                .then(response => response.json())
                .then(data => {
                    const timeSlotSelect = document.getElementById('time_slot_select');
                    const options = timeSlotSelect.querySelectorAll('option');

                    // Reset all options
                    options.forEach(option => {
                        if (option.value !== '') {
                            option.disabled = false;
                            option.style.color = '';
                            option.textContent = option.textContent.replace(' ' + @json(__('lab.backend.booking.form.slot_booked_suffix')), '');
                        }
                    });

                    // Disable booked slots
                    if (data.bookedSlots && data.bookedSlots.length > 0) {
                        data.bookedSlots.forEach(slotId => {
                            const option = timeSlotSelect.querySelector(`option[value="${slotId}"]`);
                            if (option) {
                                option.disabled = true;
                                option.style.color = '#999';
                                option.textContent += ' ' + @json(__('lab.backend.booking.form.slot_booked_suffix'));
                            }
                        });

                        messageElement.textContent = @json(__('lab.backend.booking.form.slot_booked_count', ['count' => '___COUNT___'])).replace('___COUNT___', data.bookedSlots.length);
                        messageElement.className = 'text-warning';
                    } else {
                        messageElement.textContent = @json(__('lab.backend.booking.form.slot_all_available'));
                        messageElement.className = 'text-success';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    messageElement.textContent = @json(__('lab.backend.booking.form.slot_check_error'));
                    messageElement.className = 'text-danger';
                });
        } else {
            messageElement.style.display = 'none';
        }
    }

    // Kiểm tra khi trang load xong (cho trường hợp edit)
    document.addEventListener('DOMContentLoaded', function() {
        updateAvailableSlots();
    });
</script>

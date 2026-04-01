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
        <h2>{{ __('lab.backend.booking.form.create_title') }}</h2>
        <ol class="breadcrumb" style="margin-bottom:10px;">
            <li>
                <a href="{{ route('dashboard.index') }}">{{ __('lab.backend.common.dashboard') }}</a>
            </li>
            <li>
                <a href="{{ route('booking-slot.index') }}">Booking Slots</a>
            </li>
            <li class="active">
                <strong>{{ __('lab.backend.common.add_new') }}</strong>
            </li>
        </ol>
    </div>
</div>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ __('lab.backend.booking.form.create_heading') }}</h5>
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
                <form action="{{ route('booking-slot.store') }}" method="POST" class="form-horizontal">
                    @csrf

                    <div class="form-group">
                        <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.customer_name') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name') }}" placeholder="{{ __('lab.backend.booking.form.customer_name_placeholder') }}"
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
                                value="{{ old('email') }}" placeholder="{{ __('lab.backend.booking.form.email_placeholder') }}"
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
                                value="{{ old('phone') }}" placeholder="{{ __('lab.backend.booking.form.phone_placeholder') }}"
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
                                        {{ old('device_id') == $device->id ? 'selected' : '' }}>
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

                    <div class="form-group">
                        <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.date') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="date" name="booking_date"
                                class="form-control @error('booking_date') is-invalid @enderror"
                                value="{{ old('booking_date') }}"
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
                            <div id="time-slot-wrapper" class="row">
                                <!-- Time slots will be dynamically loaded here -->
                            </div>
                            <div id="time-slot-loader" style="display: none;">
                                <p class="text-info">{{ __('lab.backend.booking.form.slot_loader_idle') }}</p>
                            </div>
                             @error('time_slot_ids')
                                <div class="text-danger">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-2 control-label">{{ __('lab.backend.common.status') }}</label>
                        <div class="col-sm-10">
                            <select name="status" class="form-control @error('status') is-invalid @enderror">
                                <option value="pending" {{ old('status', 'pending') == 'pending' ? 'selected' : '' }}>
                                    {{ __('lab.backend.booking.status_pending') }}
                                </option>
                                <option value="confirmed" {{ old('status') == 'confirmed' ? 'selected' : '' }}>
                                    {{ __('lab.backend.booking.status_confirmed') }}
                                </option>
                                <option value="cancelled" {{ old('status') == 'cancelled' ? 'selected' : '' }}>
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
                            <button class="btn btn-primary" type="submit">{{ __('lab.backend.common.add_new') }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const deviceSelect = document.querySelector('select[name="device_id"]');
    const dateInput = document.querySelector('input[name="booking_date"]');
    const timeSlotWrapper = document.getElementById('time-slot-wrapper');
    const timeSlotLoader = document.getElementById('time-slot-loader');

    function updateAvailableSlots() {
        const deviceId = deviceSelect.value;
        const bookingDate = dateInput.value;

        // Clear previous slots and show loader
        timeSlotWrapper.innerHTML = '';
        timeSlotLoader.style.display = 'block';
        timeSlotLoader.querySelector('p').textContent = @json(__('lab.backend.booking.form.slot_loader_loading'));


        if (deviceId && bookingDate) {
            fetch(`{{ route('booking-slot.checkAvailability') }}?device_id=${deviceId}&booking_date=${bookingDate}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    timeSlotLoader.style.display = 'none';
                    if (data && data.length > 0) {
                        data.forEach(slot => {
                            const slotHtml = `
                                <div class="col-md-3 col-sm-4 col-xs-6">
                                    <div class="checkbox checkbox-primary">
                                        <input 
                                            id="slot-${slot.id}" 
                                            type="checkbox" 
                                            name="time_slot_ids[]" 
                                            value="${slot.id}"
                                            ${slot.is_booked ? 'disabled' : ''}>
                                        <label for="slot-${slot.id}" class="${slot.is_booked ? 'text-muted' : ''}">
                                            ${slot.time} ${slot.is_booked ? @json(__('lab.backend.booking.form.slot_booked_suffix')) : ''}
                                        </label>
                                    </div>
                                </div>
                            `;
                            timeSlotWrapper.insertAdjacentHTML('beforeend', slotHtml);
                        });
                    } else {
                        timeSlotWrapper.innerHTML = '<p class="text-warning col-xs-12">' + @json(__('lab.backend.booking.form.slot_empty')) + '</p>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching time slots:', error);
                    timeSlotLoader.style.display = 'none';
                    timeSlotWrapper.innerHTML = '<p class="text-danger col-xs-12">' + @json(__('lab.backend.booking.form.slot_load_error')) + '</p>';
                });
        } else {
            timeSlotLoader.querySelector('p').textContent = @json(__('lab.backend.booking.form.slot_loader_idle'));
        }
    }

    deviceSelect.addEventListener('change', updateAvailableSlots);
    dateInput.addEventListener('change', updateAvailableSlots);

    // Initial load if values are pre-filled (e.g., from old input)
    updateAvailableSlots();
});
</script>
@endpush
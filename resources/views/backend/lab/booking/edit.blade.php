@include('backend.dashboard.component.breadcrumb', ['title' => __('lab.backend.booking.edit_group')])
<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>{{ __('lab.backend.booking.update_group') }}</h5>
                </div>
                <div class="ibox-content">
                    {{-- Display Validation Errors --}}
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('booking-slot.update', $booking_group) }}" method="POST" class="form-horizontal">
                        @csrf
                        @method('PUT')

                        {{-- Customer Information --}}
                        <div class="form-group">
                            <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.customer_name') }}</label>
                            <div class="col-sm-10">
                                <input type="text" name="name" class="form-control" value="{{ old('name', $firstSlot->name) }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.email') }}</label>
                            <div class="col-sm-10">
                                <input type="email" name="email" class="form-control" value="{{ old('email', $firstSlot->email) }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.phone') }}</label>
                            <div class="col-sm-10">
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $firstSlot->phone) }}">
                            </div>
                        </div>

                        {{-- Device and Date Selection --}}
                        <div class="form-group">
                            <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.device') }}</label>
                            <div class="col-sm-10">
                                <select name="device_id" class="form-control">
                                    @foreach($devices as $device)
                                        <option value="{{ $device->id }}" {{ old('device_id', $firstSlot->device_id) == $device->id ? 'selected' : '' }}>
                                            {{ $device->name }} ({{ $device->lab->name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.date') }}</label>
                            <div class="col-sm-10">
                                <input type="date" name="booking_date" class="form-control" value="{{ old('booking_date', $booking_date) }}">
                            </div>
                        </div>

                        {{-- Time Slot Selection --}}
                        <div class="form-group">
                            <label class="col-sm-2 control-label">{{ __('lab.backend.booking.form.slot') }}</label>
                            <div class="col-sm-10">
                                <div class="row">
                                    @foreach($groupedTimeSlots as $group)
                                        <div class="col-md-4">
                                            <div class="checkbox">
                                                @php
                                                    $groupIds = $group->pluck('id')->toArray();
                                                    $isBookedByOther = $group->every(fn($slot) => $slot->is_booked && !in_array($slot->id, $selectedTimeSlotIds));
                                                    $isChecked = count(array_intersect($groupIds, old('time_slot_ids', $selectedTimeSlotIds))) == count($groupIds);
                                                @endphp
                                                <label class="{{ $isBookedByOther ? 'text-danger' : '' }}">
                                                    <input type="checkbox" name="time_slot_ids[]" value="{{ implode(',', $groupIds) }}"
                                                        {{ $isChecked ? 'checked' : '' }}
                                                        {{ $isBookedByOther ? 'disabled' : '' }}>
                                                    {{ $group->first()->start_time->format('H:i') }} - {{ $group->last()->end_time->format('H:i') }}
                                                    {{ $isBookedByOther ? __('lab.backend.booking.form.slot_booked_suffix') : '' }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                 @error('time_slot_ids')
                                    <span class="help-block m-b-none text-danger">{{ $message }}</span>
                                 @enderror
                            </div>
                        </div>

                        {{-- Submit Button --}}
                        <div class="hr-line-dashed"></div>
                        <div class="form-group">
                            <div class="col-sm-4 col-sm-offset-2">
                                <button class="btn btn-primary" type="submit">{{ __('lab.backend.booking.form.save_changes') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
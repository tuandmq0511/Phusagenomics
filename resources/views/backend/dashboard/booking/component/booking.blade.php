<div class="ibox">
    <div class="ibox-title">
        <h5>{{ __('dashboard.new_bookings_list') }}</h5>
    </div>
    <div class="ibox-content">
        <table class="table table-striped table-bordered booking-table">
            <thead>
            <tr>
                <th class="text-right">{{ __('dashboard.th_booking_group') }}</th>
                <th class="text-right">{{ __('dashboard.th_booking_date') }}</th>
                <th class="text-right">{{ __('dashboard.th_customer') }}</th>
                <th class="text-right">{{ __('dashboard.th_device') }}</th>
                <th class="text-right">{{ __('dashboard.th_lab') }}</th>
                <th class="text-right">{{ __('dashboard.th_status') }}</th>
            </tr>
            </thead>
            <tbody>
                @if(isset($newBookings) && $newBookings->count() > 0)
                    @foreach($newBookings as $booking)
                    <tr>
                        <td class="text-right">
                            <a href="{{ route('admin.booking-slot.show', $booking->booking_group) }}">{{ $booking->booking_group ?? 'N/A' }}</a>
                        </td>
                        <td class="text-right">
                            {{ convertDateTime($booking->booking_date, 'd-m-Y') }}
                        </td>
                        <td class="text-right">
                            {{ $booking->name }}<br>
                            <small>{{ $booking->email }}</small><br>
                            <small>{{ $booking->phone }}</small>
                        </td>
                        <td class="text-right">
                            {{ $booking->device->name ?? 'N/A' }}
                        </td>
                        <td class="text-right">
                            {{ $booking->lab->name ?? ($booking->device->lab->name ?? 'N/A') }}
                        </td>
                        <td class="text-right">
                            @if($booking->status == 'pending')
                                <span class="label label-warning">{{ __('dashboard.status_pending') }}</span>
                            @elseif($booking->status == 'confirmed')
                                <span class="label label-info">{{ __('dashboard.status_confirmed') }}</span>
                            @elseif($booking->status == 'paid')
                                <span class="label label-success">{{ __('dashboard.status_paid') }}</span>
                            @elseif($booking->status == 'cancelled')
                                <span class="label label-danger">{{ __('dashboard.status_cancelled') }}</span>
                            @else
                                <span class="label label-default">{{ $booking->status }}</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="text-center">{{ __('dashboard.no_new_bookings_today') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

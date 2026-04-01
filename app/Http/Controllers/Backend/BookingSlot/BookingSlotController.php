<?php

namespace App\Http\Controllers\Backend\BookingSlot;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingSlot\StoreBookingSlot;
use App\Http\Requests\BookingSlot\UpdateBookingSlot;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\CancelledBookingSlot;
use App\Models\Device;
use App\Models\TimeSlot;
use App\Models\Lab;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Mail;
use App\Mail\PaymentNotificationMail;
use App\Mail\CheckInNotificationMail;
use App\Mail\PaymentSuccessMail;
use Illuminate\Support\Facades\DB;
use App\Traits\QrCodeGenerator;
use Illuminate\Support\Facades\Log;

class BookingSlotController extends Controller
{
    use QrCodeGenerator;

    protected $config = [
        'model' => 'BookingSlot',
        'method' => 'index',
        'seo' => [
            'index' => [
                'title' => 'lab.backend.booking.title',
                'description' => 'lab.backend.booking.list_title',
            ],
            'create' => [
                'title' => 'lab.backend.booking.form.create_title',
                'description' => 'lab.backend.booking.form.create_heading',
            ],
            'edit' => [
                'title' => 'lab.backend.booking.form.edit_title',
                'description' => 'lab.backend.booking.form.edit_heading',
            ],
        ],
    ];

    public function index(Request $request)
    {
        $this->config['method'] = 'index';
        
        $perpage = $request->integer('perpage', 20);
        $bookingScope = $request->input('booking_scope', 'all'); // all|active|cancelled
        
        $formattedDate = null;
        if ($request->filled('booking_date')) {
            try {
                $formattedDate = Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d');
            } catch (\Exception $e) {
                $formattedDate = null;
            }
        }

        $allBookings = collect();

        // Active bookings
        if (in_array($bookingScope, ['all', 'active'])) {
            $activeQuery = BookingSlot::with(['device', 'device.lab', 'lab', 'timeSlot'])
                ->whereNull('deleted_at')
                ->when($request->keyword, function($query, $keyword) {
                    return $query->where(function($q) use ($keyword) {
                        $q->where('name', 'LIKE', '%'.$keyword.'%')
                          ->orWhere('email', 'LIKE', '%'.$keyword.'%')
                          ->orWhere('phone', 'LIKE', '%'.$keyword.'%')
                          ->orWhere('booking_group', 'LIKE', '%'.$keyword.'%');
                    });
                })
                ->when($request->device_id, function($query, $deviceId) {
                    return $query->where('device_id', $deviceId);
                })
                ->when($request->lab_id, function($query, $labId) {
                    return $query->whereHas('device', function($q) use ($labId) {
                        $q->whereHas('labs', function($q2) use ($labId) {
                            $q2->where('labs.id', $labId);
                        });
                    });
                })
                ->when($request->status, function($query, $status) {
                    return $query->where('status', $status);
                })
                ->when($formattedDate, function($query) use ($formattedDate) {
                    return $query->whereDate('booking_date', $formattedDate);
                })
                ->when($request->time_slot_id, function($query, $timeSlotId) {
                    return $query->where('time_slot_id', $timeSlotId);
                })
                ->orderBy('booking_date', 'desc')
                ->orderBy('time_slot_id', 'asc')
                ->get()
                ->each(function ($item) {
                    $item->__source = 'active';
                });

            $allBookings = $allBookings->merge($activeQuery);
        }

        // Cancelled bookings
        if (in_array($bookingScope, ['all', 'cancelled'])) {
            $cancelledQuery = CancelledBookingSlot::with(['device', 'device.lab', 'timeSlot'])
                ->when($request->keyword, function($query, $keyword) {
                    return $query->where(function($q) use ($keyword) {
                        $q->where('name', 'LIKE', '%'.$keyword.'%')
                          ->orWhere('email', 'LIKE', '%'.$keyword.'%')
                          ->orWhere('phone', 'LIKE', '%'.$keyword.'%')
                          ->orWhere('booking_group', 'LIKE', '%'.$keyword.'%')
                          ->orWhere('cancel_reason', 'LIKE', '%'.$keyword.'%');
                    });
                })
                ->when($request->device_id, function($query, $deviceId) {
                    return $query->where('device_id', $deviceId);
                })
                ->when($request->lab_id, function($query, $labId) {
                    return $query->whereHas('device', function($q) use ($labId) {
                        $q->whereHas('labs', function($q2) use ($labId) {
                            $q2->where('labs.id', $labId);
                        });
                    });
                })
                ->when($request->status, function($query, $status) {
                    return $query->where('status', $status);
                })
                ->when($formattedDate, function($query) use ($formattedDate) {
                    return $query->whereDate('booking_date', $formattedDate);
                })
                ->when($request->time_slot_id, function($query, $timeSlotId) {
                    return $query->where('time_slot_id', $timeSlotId);
                })
                ->orderBy('booking_date', 'desc')
                ->orderBy('time_slot_id', 'asc')
                ->get()
                ->each(function ($item) {
                    $item->__source = 'cancelled';
                });

            $allBookings = $allBookings->merge($cancelledQuery);
        }

        $groupedBookings = $allBookings->groupBy(function ($item) {
            // Nhóm theo source + booking_group để tránh trộn dữ liệu active/cancelled
            $groupKey = $item->booking_group ?? ('individual_' . $item->id);
            return ($item->__source ?? 'active') . '|' . $groupKey;
        });

        $processedBookings = new Collection($groupedBookings->map(function ($group) {
            $first = $group->first();
            return (object) [
                'source' => $first->__source ?? 'active',
                'booking_group' => $first->booking_group,
                'id' => $first->id,
                'name' => $first->name,
                'email' => $first->email,
                'phone' => $first->phone,
                'booking_date' => $first->booking_date,
                'device' => $first->device,
                'lab' => optional($first->device)->lab,
                'status' => $first->status,
                'slots' => $group->sortBy('timeSlot.slot_index'),
                'is_group' => $group->count() > 1,
                'cancel_reason' => $first->cancel_reason ?? null,
                'cancelled_at' => $first->cancelled_at ?? null,
            ];
        })->sortByDesc(function ($item) {
            return strtotime((string) $item->booking_date);
        })->values());

        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $currentPageItems = $processedBookings->slice(($currentPage - 1) * $perpage, $perpage);

        $bookingSlots = new LengthAwarePaginator(
            $currentPageItems,
            $processedBookings->count(),
            $perpage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $devices = Device::with('lab')->get();
        $labs = Lab::all();
        $timeSlots = TimeSlot::orderBy('slot_index')->get();

        $template = 'backend.lab.booking.index';

        return view('backend.dashboard.layout', compact(
            'template',
            'bookingSlots',
            'devices',
            'labs',
            'timeSlots',
            'bookingScope'
        ))->with('config', $this->config);
    }

    public function create()
    {
        $this->config['method'] = 'create';
        
        $devices = Device::with('lab')->where('status', 'active')->get();
        $timeSlots = TimeSlot::orderBy('slot_index')->get();
        $template = 'backend.lab.booking.create';

        return view('backend.dashboard.layout', compact(
            'template',
            'devices',
            'timeSlots'
        ))->with('config', $this->config);
    }

    public function store(StoreBookingSlot $request)
    {
        $slots = array_values(array_unique((array)$request->input('time_slot_ids', [])));
        $device = Device::with('lab')->find($request->device_id);
        $resolvedLabId = $request->input('lab_id') ?: optional($device?->lab)->id;

        // Xóa cứng các slot bị cancelled hoặc đã bị xóa mềm trùng khung giờ trước khi tạo mới
        if (!empty($slots)) {
            BookingSlot::withTrashed()
                ->where('device_id', $request->device_id)
                ->where('booking_date', $request->booking_date)
                ->whereIn('time_slot_id', $slots)
                ->where(function($q) {
                    $q->where('status', 'cancelled')
                      ->orWhereNotNull('deleted_at');
                })
                ->forceDelete();
        }

        DB::beginTransaction();
        try {
            $booking_group = generateBookingGroupId();
            TimeSlot::whereIn('id', $slots)->lockForUpdate()->get();
            // Sau khi xóa cứng các booking_group cũ, kiểm tra lại xung đột
            $conflict = BookingSlot::where('device_id', $request->device_id)
                ->where('booking_date', $request->booking_date)
                ->whereIn('time_slot_id', $slots)
                ->whereNull('deleted_at')
                ->whereIn('status', ['confirmed', 'pending', 'paid'])
                ->exists();

            if ($conflict) {
                DB::rollBack();
                return redirect()->back()->withInput()->withErrors(['time_slot_ids' => __('messages.error.time_slots_already_booked')]);
            }

            foreach ($slots as $slotId) {
                BookingSlot::create([
                    'booking_group' => $booking_group,
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'device_id' => $request->device_id,
                    'lab_id' => $resolvedLabId,
                    'booking_date' => $request->booking_date,
                    'time_slot_id' => $slotId,
                    'status' => $request->status ?? 'pending',
                ]);
            }

            DB::commit();
            return redirect()->route('booking-slot.index')->with('success', __('messages.success.create'));
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', __('messages.error.request_fail'));
        }
    }

    public function destroy($booking_group)
    {
        \App\Models\BookingSlot::where('booking_group', $booking_group)->forceDelete();
        return redirect()->route('booking-slot.index')->with('success', __('messages.success.delete'));
    }

    public function edit($booking_group)
    {
        $this->config['method'] = 'edit';
        $bookingGroup = BookingSlot::with(['device', 'lab', 'timeSlot'])
            ->where('booking_group', $booking_group)
            ->orderBy('time_slot_id', 'asc')
            ->get();

        if ($bookingGroup->isEmpty()) {
            return redirect()->route('booking-slot.index')->with('error', __('messages.error.not_found'));
        }

        $firstSlot = $bookingGroup->first();
        $selectedTimeSlotIds = $bookingGroup->pluck('time_slot_id')->toArray();
        $devices = Device::with('lab')->where('status', 'active')->get();

        // Lấy tất cả các slot cho ngày và thiết bị đó
        $allTimeSlotsForDay = TimeSlot::orderBy('slot_index')->get();

        // Lấy các slot đã được đặt bởi các nhóm khác
        $bookedSlotIdsByOthers = BookingSlot::where('device_id', $firstSlot->device_id)
            ->where('booking_date', $firstSlot->booking_date)
            ->where('booking_group', '!=', $booking_group)
            ->pluck('time_slot_id')
            ->toArray();

        // Đánh dấu các slot đã được đặt
        $timeSlots = $allTimeSlotsForDay->map(function ($slot) use ($bookedSlotIdsByOthers) {
            $slot->is_booked = in_array($slot->id, $bookedSlotIdsByOthers);
            return $slot;
        });

        $booking_date = Carbon::parse($firstSlot->booking_date)->format('Y-m-d');

        // --- Nhóm khung giờ liên tiếp theo required_slots của thiết bị ---
        $requiredSlots = $firstSlot->device->required_slots ?? 1;
        $groupedTimeSlots = [];
        $slots = $timeSlots->values();
        $i = 0;
        while ($i <= $slots->count() - $requiredSlots) {
            $group = collect([$slots[$i]]);
            $lastEnd = $slots[$i]->end_time->format('H:i');
            for ($j = 1; $j < $requiredSlots; $j++) {
                if ($slots[$i + $j]->start_time->format('H:i') === $lastEnd) {
                    $group->push($slots[$i + $j]);
                    $lastEnd = $slots[$i + $j]->end_time->format('H:i');
                } else {
                    break;
                }
            }
            if ($group->count() == $requiredSlots) {
                $groupedTimeSlots[] = $group;
                $i += $requiredSlots - 1;
            }
            $i++;
        }
        // ---

        $template = 'backend.lab.booking.edit';

        return view('backend.dashboard.layout', compact(
            'template',
            'booking_group',
            'firstSlot',
            'devices',
            'groupedTimeSlots',
            'selectedTimeSlotIds',
            'booking_date'
        ))->with('config', $this->config);
    }

    public function update(UpdateBookingSlot $request, $booking_group)
    {
        $device = Device::with('lab')->find($request->device_id);
        $resolvedLabId = $request->input('lab_id') ?: optional($device?->lab)->id;

        // Chuyển đổi mảng chuỗi "1,2" thành mảng id đơn lẻ
        $rawTimeSlotIds = $request->input('time_slot_ids', []);
        $timeSlotIds = [];
        foreach ($rawTimeSlotIds as $item) {
            foreach (explode(',', $item) as $id) {
                $id = (int)trim($id);
                if ($id) $timeSlotIds[] = $id;
            }
        }
        $timeSlotIds = array_unique($timeSlotIds); // loại bỏ trùng lặp

        // Xóa cứng các booking_group cũ trước khi bắt đầu transaction
        $oldGroups = BookingSlot::withTrashed()
            ->where('device_id', $request->device_id)
            ->where('booking_date', $request->booking_date)
            ->whereIn('time_slot_id', $timeSlotIds)
            ->where(function($q) {
                $q->whereNotNull('deleted_at')
                  ->orWhere('status', 'cancelled');
            })
            ->pluck('booking_group')
            ->unique()
            ->toArray();

        if (!empty($oldGroups)) {
            BookingSlot::withTrashed()
                ->whereIn('booking_group', $oldGroups)
                ->forceDelete();
        }

        DB::beginTransaction();
        try {
            $currentSlots = BookingSlot::where('booking_group', $booking_group)->get();
            $firstSlot = $currentSlots->first();

            if (!$firstSlot) {
                return redirect()->route('booking-slot.index')->with('error', __('messages.error.not_found'));
            }

            // Nếu không có slot mới nào được chọn, coi như là xóa nhóm.
            if (empty($timeSlotIds)) {
                DB::commit();
                return redirect()->route('booking-slot.index')->with('success', __('messages.success.delete'));
            }
            TimeSlot::whereIn('id', $timeSlotIds)->lockForUpdate()->get();
            
            // Sau khi xóa cứng các booking_group cũ, kiểm tra lại xung đột
            $conflict = BookingSlot::where('device_id', $request->device_id)
                ->where('booking_date', $request->booking_date)
                ->whereIn('time_slot_id', $timeSlotIds)
                ->whereNull('deleted_at')
                ->whereIn('status', ['confirmed', 'pending', 'paid'])
                ->where('booking_group', '!=', $booking_group)
                ->exists();

            if ($conflict) {
                DB::rollBack();
                return redirect()->back()->withInput()->withErrors(['time_slot_ids' => __('messages.error.time_slots_already_booked')]);
            }
            
            // 3. Xóa slot cũ và tạo lại các slot mới nếu đổi ngày hoặc thiết bị
            $needDelete = $request->booking_date != $firstSlot->booking_date || $request->device_id != $firstSlot->device_id;
            if ($needDelete) {
                BookingSlot::where('booking_group', $booking_group)->forceDelete();
            } else {
                BookingSlot::where('booking_group', $booking_group)->delete();
            }
            foreach ($timeSlotIds as $newSlotId) {
                BookingSlot::create([
                    'booking_group' => $booking_group,
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'device_id' => $request->device_id,
                    'lab_id' => $resolvedLabId,
                    'booking_date' => $request->booking_date,
                    'time_slot_id' => $newSlotId,
                    'status' => $firstSlot->status,
                ]);
            }

            // 4. Tạo lại QR code cho nhóm booking với dữ liệu mới
            $updatedBookings = BookingSlot::with(['device', 'lab.location', 'timeSlot'])
                ->where('booking_group', $booking_group)
                ->orderBy('time_slot_id')
                ->get();

            if ($updatedBookings->isNotEmpty()) {
                $this->qrCodeForGroup($booking_group, $updatedBookings, 'bookings', false);
                $this->qrCodeForGroup($booking_group, $updatedBookings, 'bookings', true);
            }

            DB::commit();
            return redirect()->route('booking-slot.index')->with('success', __('messages.success.update'));
        } catch (\Exception $e) {
            DB::rollBack();
            // Cung cấp thông báo lỗi chi tiết hơn
            return redirect()->back()->withInput()->with('error', __('messages.error.request_fail'));
        }
    }

    public function show($booking_group)
    {
        $this->config['seo']['index']['title'] = __('lab.backend.booking.detail.heading_group', ['group' => $booking_group]);
        $this->config['method'] = 'show';

        $bookingSlots = BookingSlot::with(['device', 'lab', 'timeSlot'])->where('booking_group', $booking_group)->orderBy('time_slot_id', 'asc')->get();
        if ($bookingSlots->isEmpty()) {
            abort(404);
        }
        
        $model = $bookingSlots->first();
        $template = 'backend.lab.booking.show';
        // Lấy các gói hóa chất đã đặt cho group này
        $chemicalSuppliesBooked = \DB::table('booking_chemical_supply')
            ->join('chemical_supplies', 'booking_chemical_supply.chemical_supply_id', '=', 'chemical_supplies.id')
            ->where('booking_group', $booking_group)
            ->select('chemical_supplies.name', 'chemical_supplies.description', 'booking_chemical_supply.price_at_booking', 'booking_chemical_supply.quantity')
            ->get();
        return view('backend.dashboard.layout', compact('template', 'model', 'bookingSlots', 'chemicalSuppliesBooked'))->with('config', $this->config);
    }

    public function showCancelled($id)
    {
        $model = CancelledBookingSlot::with(['device', 'device.lab', 'timeSlot'])->findOrFail($id);

        $cancelledByName = null;
        if ($model->cancelled_by) {
            $user = \App\Models\User::find($model->cancelled_by);
            $cancelledByName = $user ? $user->name : $model->cancelled_by;
        }

        $cancelledSlots = CancelledBookingSlot::with(['device', 'device.lab', 'timeSlot'])
            ->where('booking_group', $model->booking_group)
            ->orderBy('time_slot_id', 'asc')
            ->get();

        $template = 'backend.cancelled-booking.show';
        $chemicalSuppliesBooked = DB::table('booking_chemical_supply')
            ->join('chemical_supplies', 'booking_chemical_supply.chemical_supply_id', '=', 'chemical_supplies.id')
            ->where('booking_group', $model->booking_group)
            ->select('chemical_supplies.name', 'chemical_supplies.description', 'booking_chemical_supply.price_at_booking', 'booking_chemical_supply.quantity')
            ->get();

        $config = [
            'seo' => [
                'title' => __('messages.cancelled_booking.detail_title'),
                'description' => __('messages.cancelled_booking.detail_description')
            ],
            'model' => 'CancelledBookingSlot',
            'method' => 'show',
        ];

        return view('backend.dashboard.layout', compact('template', 'model', 'cancelledSlots', 'chemicalSuppliesBooked', 'config'))
            ->with('cancelled_by_name', $cancelledByName);
    }

    public function destroyCancelled($booking_group)
    {
        $deleted = CancelledBookingSlot::where('booking_group', $booking_group)->forceDelete();
        if (!$deleted && is_numeric($booking_group)) {
            CancelledBookingSlot::where('id', (int)$booking_group)->forceDelete();
        }

        return redirect()->route('booking-slot.index', ['booking_scope' => 'cancelled'])
            ->with('success', __('messages.success.delete'));
    }

    public function updateStatus(Request $request, $booking_group)
    {
        $request->validate([
            'status' => 'required|string|in:paid,pending,confirmed,cancelled',
        ]);

        try {
            $firstBooking = BookingSlot::where('booking_group', $booking_group)->first();
            if (!$firstBooking) {
                return redirect()->back()->with('error', __('messages.error.not_found'));
            }
            $oldStatus = $firstBooking->status;
            
            // Gửi email xác nhận thanh toán thành công nếu trạng thái chuyển thành 'paid'
            if ($request->status === 'paid' && $oldStatus !== 'paid') {
                $bookingSlots = BookingSlot::where('booking_group', $booking_group)
                    ->with(['device', 'lab', 'timeSlot'])
                    ->orderBy('time_slot_id', 'asc')
                    ->get();
                
                if ($bookingSlots->isNotEmpty()) {
                    try {
                        Mail::to($bookingSlots->first()->email)->send(new PaymentSuccessMail($bookingSlots));
                    } catch (\Exception $e) {
                        \Log::error('Gửi email xác nhận thanh toán thất bại: ' . $e->getMessage());
                    }
                }
            }
            // Gửi email hủy booking nếu trạng thái chuyển thành 'cancelled'
            if ($request->status === 'cancelled' && $oldStatus !== 'cancelled') {
                // Hoàn tiền trước khi đổi trạng thái để helper còn thấy booking là paid
                if ($oldStatus === 'paid') {
                    $refundResult = \App\Helpers\BookingHelper::refundBookingIfNeeded(
                        $booking_group,
                        __('messages.booking_admin.cancelled_by_admin')
                    );
                    
                    if ($refundResult['refunded']) {
                        Log::info('Booking refund successful (status update)', [
                            'booking_group' => $booking_group,
                            'amount' => $refundResult['amount'],
                            'admin_id' => auth()->id()
                        ]);
                    }
                }

                BookingSlot::where('booking_group', $booking_group)->update(['status' => $request->status]);

                $bookingSlots = BookingSlot::where('booking_group', $booking_group)
                    ->with(['device', 'lab', 'timeSlot'])
                    ->orderBy('time_slot_id', 'asc')
                    ->get();
                    
                if ($bookingSlots->isNotEmpty()) {
                    $firstSlot = $bookingSlots->first();

                    // Gửi email
                    try {
                        \Mail::to($firstSlot->email)->send(new \App\Mail\BookingCancelledMail($bookingSlots));
                    } catch (\Exception $e) {
                        \Log::error('Gửi email hủy booking thất bại: ' . $e->getMessage());
                    }
                }
            } else {
                BookingSlot::where('booking_group', $booking_group)->update(['status' => $request->status]);
            }
            
            return redirect()->back()->with('success', __('messages.success.update'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', __('messages.error.request_fail'));
        }
    }

    public function updateGroupStatus(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer',
            'status' => 'required|in:paid,pending,confirmed,cancelled'
        ]);

        BookingSlot::whereIn('id', $request->ids)->update(['status' => $request->status]);
        
        // Optionally, you could trigger emails here for the group if needed
        
        return response()->json(['success' => __('messages.success.update')]);
    }

    public function checkAvailability(Request $request)
    {
        $request->validate([
            'device_id' => 'required|integer|exists:devices,id',
            'booking_date' => 'required|date_format:Y-m-d',
        ]);

        $bookedSlots = BookingSlot::where('device_id', $request->device_id)
            ->where('booking_date', $request->booking_date)
            ->whereIn('status', ['confirmed', 'pending', 'paid'])
            ->whereNull('deleted_at')
            ->pluck('time_slot_id')
            ->toArray();

        $allTimeSlots = TimeSlot::orderBy('slot_index')->get();

        $availability = $allTimeSlots->map(function($slot) use ($bookedSlots) {
            return [
                'id' => $slot->id,
                'time' => Carbon::parse($slot->start_time)->format('H:i') . ' - ' . Carbon::parse($slot->end_time)->format('H:i'),
                'is_booked' => in_array($slot->id, $bookedSlots),
            ];
        });

        return response()->json($availability);
    }

    public function checkFrontendAvailability($deviceId, $date)
    {
        $validator = \Illuminate\Support\Facades\Validator::make(
            ['deviceId' => $deviceId, 'date' => $date],
            [
                'deviceId' => 'required|integer|exists:devices,id',
                'date'     => 'required|date_format:Y-m-d',
            ]
        );

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Fetch all bookings for the day, including soft-deleted ones
        $bookingsByTimeSlot = \App\Models\BookingSlot::where('device_id', $deviceId)
            ->where('booking_date', $date)
            ->withTrashed() // Include soft-deleted bookings to identify cancelled slots
            ->get()
            ->keyBy('time_slot_id'); // Create a map for O(1) lookup

        $allTimeSlots = \App\Models\TimeSlot::orderBy('slot_index')->get();

        $availability = $allTimeSlots->map(function ($slot) use ($bookingsByTimeSlot) {
            $booking = $bookingsByTimeSlot->get($slot->id);
            
            $is_available = 1; // Mặc định là available

            if ($booking) {
                if ($booking->deleted_at) {
                    $is_available = 1; // Đã xóa mềm, coi là available
                } elseif ($booking->status === 'cancelled') {
                    $is_available = 1; // Đã hủy, coi là available
                } elseif (in_array($booking->status, ['confirmed', 'pending', 'paid'])) {
                    $is_available = 0; // Đang được đặt
                } else {
                    $is_available = 1; // Các trạng thái khác vẫn available
                }
            }
            return [
                'id'           => $slot->id,
                'time'         => \Carbon\Carbon::parse($slot->start_time)->format('H:i') . ' - ' . \Carbon\Carbon::parse($slot->end_time)->format('H:i'),
                'is_available' => $is_available,
            ];
        });

        return response()->json($availability);
    }

    public function sendMailPayment($id)
    {
        $bookingSlot = BookingSlot::findOrFail($id);
        $bookingGroup = $bookingSlot->booking_group;

        $bookingSlots = BookingSlot::where('booking_group', $bookingGroup)
            ->with(['device', 'lab', 'timeSlot'])
            ->orderBy('time_slot_id', 'asc')
            ->get();
            
        if($bookingSlots->isEmpty()){
            return redirect()->back()->with('error', __('messages.error.not_found'));
        }

        try {
            Mail::to($bookingSlots->first()->email)->send(new PaymentNotificationMail($bookingSlots));
            return redirect()->back()->with('success', __('messages.success.request_sent'));
        } catch (\Exception $e) {
            \Log::error('Gửi mail thanh toán thất bại: ' . $e->getMessage());
            return redirect()->back()->with('error', __('messages.error.request_fail'));
        }
    }

    public function sendMailCheckIn($id)
    {
        $bookingSlot = BookingSlot::findOrFail($id);
        $bookingGroup = $bookingSlot->booking_group;

        $bookingSlots = BookingSlot::where('booking_group', $bookingGroup)
            ->with(['device', 'lab', 'timeSlot'])
            ->orderBy('time_slot_id', 'asc')
            ->get();

        if($bookingSlots->isEmpty()){
            return redirect()->back()->with('error', __('messages.error.not_found'));
        }

        try {
            Mail::to($bookingSlots->first()->email)->send(new CheckInNotificationMail($bookingSlots));
            return redirect()->back()->with('success', __('messages.success.request_sent'));
        } catch (\Exception $e) {
            \Log::error('Gửi mail check-in thất bại: ' . $e->getMessage());
            return redirect()->back()->with('error', __('messages.error.request_fail'));
        }
    }

    public function ShowCheckIn($id)
    {
        $this->config['seo']['index']['title'] = __('messages.lab_booking.title');
        $booking = BookingSlot::with('timeSlot')->findOrFail($id);
        
        // Kiểm tra trạng thái booking - chỉ cho phép check-in khi đã thanh toán
        if ($booking->status !== 'paid') {
            return redirect()->route('lab-booking.index')
                ->with('error', __('messages.error.not_found'));
        }
        
        // Kiểm tra xem có time slot không
        if (!$booking->timeSlot) {
            return redirect()->route('lab-booking.index')
                ->with('error', __('messages.error.not_found'));
        }
        
        // Lấy thời gian hiện tại
        $currentDateTime = now();
        
        // Lấy thông tin ngày và giờ của booking
        $bookingDate = Carbon::parse($booking->booking_date);
        $timeSlot = $booking->timeSlot;
        
        // FIX: Chỉ lấy phần time từ start_time và end_time
        // Trường hợp 1: Nếu start_time/end_time là time string (15:30:00)
        if (is_string($timeSlot->start_time)) {
            $startTime = $timeSlot->start_time;
            $endTime = $timeSlot->end_time;
        } 
        // Trường hợp 2: Nếu start_time/end_time là datetime object
        else {
            $startTime = Carbon::parse($timeSlot->start_time)->format('H:i:s');
            $endTime = Carbon::parse($timeSlot->end_time)->format('H:i:s');
        }
        
        // Tạo datetime đầy đủ cho thời gian bắt đầu và kết thúc với ĐÚNG NGÀY booking
        $startDateTime = $bookingDate->copy()->setTimeFromTimeString($startTime);
        $endDateTime = $bookingDate->copy()->setTimeFromTimeString($endTime);
        
        // Thêm buffer time: cho phép check-in trước 15 phút
        $checkinStartTime = $startDateTime->copy()->subMinutes(15);
        
        
        // Kiểm tra xem có trong khoảng thời gian check-in không
        if ($currentDateTime->gt($endDateTime)) {
            // Đã quá giờ check-in
            return view('frontend.lab.checkin-expired', compact('booking', 'endDateTime'));
        }
        elseif ($currentDateTime->lt($checkinStartTime)) {
            // Chưa đến giờ check-in (chưa đến 15 phút trước giờ bắt đầu)
            return view('frontend.lab.checkin-early', compact('booking', 'startDateTime', 'checkinStartTime'));
        } 
        else {
            // Trong thời gian check-in hợp lệ
            return view('frontend.lab.show-checkin', compact('booking', 'startDateTime', 'endDateTime'));
        }
    }

    public function updateStatusByGroup(Request $request)
    {
        $request->validate([
            'booking_group' => 'required|string',
            'status' => 'required|string|in:paid,cancelled',
        ]);

        $booking_group = $request->input('booking_group');
        $status = $request->input('status');

        BookingSlot::where('booking_group', $booking_group)->update(['status' => $status]);

        return redirect()->back()->with('success', __('messages.success.update'));
    }

    public function cancel($booking_group)
    {
        DB::beginTransaction();
        try {
            $slots = \App\Models\BookingSlot::where('booking_group', $booking_group)->get();
            if ($slots->isEmpty()) {
                return redirect()->back()->with('error', __('messages.error.not_found'));
            }
            
            $firstSlot = $slots->first();
            $cancelReason = request()->input('cancel_reason', __('messages.booking_admin.cancelled_by_admin'));
            
            // Lưu vào CancelledBookingSlot
            foreach ($slots as $slot) {
                $data = $slot->toArray();
                unset($data['id']);
                $data['cancelled_at'] = now();
                $data['cancelled_by'] = auth()->id();
                $data['status'] = 'cancelled';
                $data['booking_date'] = $slot->getRawOriginal('booking_date');
                if ($cancelReason) {
                    $data['cancel_reason'] = $cancelReason;
                }
                \App\Models\CancelledBookingSlot::create($data);
            }
            
            // Hoàn tiền nếu đã thanh toán bằng quỹ tích lũy
            $refundResult = \App\Helpers\BookingHelper::refundBookingIfNeeded(
                $booking_group,
                $cancelReason
            );
            
            if ($refundResult['refunded']) {
                Log::info('Booking refund successful (admin cancel)', [
                    'booking_group' => $booking_group,
                    'amount' => $refundResult['amount'],
                    'admin_id' => auth()->id()
                ]);
            }
            
            // Gửi email hủy booking
            try {
                \Mail::to($firstSlot->email)->send(new \App\Mail\BookingCancelledMail($slots));
            } catch (\Exception $e) {
                \Log::error('Gửi email hủy booking thất bại: ' . $e->getMessage());
            }
            
            // Hủy booking: chỉ xóa mềm để vẫn giữ lịch sử trên booking_slots
            \App\Models\BookingSlot::where('booking_group', $booking_group)->delete();
            
            DB::commit();
            
            $message = __('messages.success.delete');
            if ($refundResult['refunded']) {
                $message .= ' ' . __('messages.booking_admin.refund_to_fund', ['amount' => number_format($refundResult['amount'])]);
            }
            
            return redirect()->route('booking-slot.index')->with('success', $message);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Cancel booking failed: ' . $e->getMessage(), [
                'booking_group' => $booking_group,
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', __('messages.error.booking_cancel_failed') . ': ' . $e->getMessage());
        }
    }
}
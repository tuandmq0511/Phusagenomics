<?php

namespace App\Http\Controllers\Lab;

use Illuminate\Http\Request;
use App\Models\Location;
use App\Models\Lab;
use App\Models\Device;
use App\Models\TimeSlot;
use App\Models\BookingSlot;
use App\Models\BookingLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\FrontendController;
use Carbon\Carbon;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use App\Mail\BookingConfirmation; // Tạo mail class này
use App\Mail\BookingNotification;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Models\Booking;
use App\Services\OrderNotificationService;

use App\Repositories\Interfaces\SlideRepositoryInterface  as SlideRepository;
use App\Repositories\Interfaces\SystemRepositoryInterface  as SystemRepository;
use App\Services\Interfaces\WidgetServiceInterface  as WidgetService;
use App\Services\Interfaces\SlideServiceInterface  as SlideService;
use App\Traits\QrCodeGenerator;
use App\Models\ChemicalSupply;
use App\Helpers\BookingHelper;

class LabBookingController extends FrontendController
{
    use QrCodeGenerator;

    protected $system;
    protected $orderNotificationService;

    public function __construct(
        SystemRepository $systemRepository,
        OrderNotificationService $orderNotificationService,
    ){
       
        $this->systemRepository = $systemRepository;
        $this->orderNotificationService = $orderNotificationService;

        parent::__construct(
           $systemRepository,
        ); 
    }
    /**
     * Hiển thị form đặt phòng lab
     */
    public function index()
    {
        $system = $this->system;
        $langId = getCurrentLanguageId();

        // Lấy tất cả locations với số lượng labs và bản dịch ngôn ngữ hiện tại
        $locations = Location::withCount('labs')
            ->with(['languages' => fn($q) => $q->where('languages.id', $langId)])
            ->get()
            ->map(function ($loc) {
                $pivot = $loc->languages->first()?->pivot;
                $loc->display_name = ($pivot && !empty($pivot->name)) ? $pivot->name : $loc->name;
                return $loc;
            });
        
        // Lấy tất cả time slots
        $timeSlots = TimeSlot::orderBy('start_time')->get();
        // Lấy danh sách gói hóa chất & VTTH đang hiển thị
        $chemicalSupplies = ChemicalSupply::where('status', 1)->orderBy('id')
            ->with(['languages' => fn($q) => $q->where('languages.id', $langId)])
            ->get()
            ->map(function ($item) {
                $pivot = $item->languages->first()?->pivot;
                $item->display_name = ($pivot && !empty($pivot->name)) ? $pivot->name : $item->name;
                $item->display_description = ($pivot && !empty($pivot->description)) ? $pivot->description : $item->description;
                return $item;
            });
        $customer = Auth::guard('customer')->user();
        
        return view('lab-booking', compact('locations', 'timeSlots', 'system', 'chemicalSupplies', 'customer'));
    }

    /**
     * API: Lấy danh sách labs theo location
     */
    public function getLabsByLocation($locationId)
    {
        $langId = getCurrentLanguageId();
        $labs = Lab::where('location_id', $locationId)
            ->with(['languages' => fn($q) => $q->where('languages.id', $langId)])
            ->get();

        $labs = $labs->map(function($lab) {
            $pivot = $lab->languages->first()?->pivot;
            return [
                'id'             => $lab->id,
                'name'           => ($pivot && !empty($pivot->name)) ? $pivot->name : $lab->name,
                'address'        => ($pivot && !empty($pivot->address)) ? $pivot->address : $lab->address,
                'description'    => ($pivot && !empty($pivot->description)) ? $pivot->description : $lab->description,
                'location_id'    => $lab->location_id,
                'latitude'       => $lab->latitude,
                'longitude'      => $lab->longitude,
                'google_maps_url' => $lab->google_maps_url,
                'phone'          => $lab->phone ?? null,
                'email'          => $lab->email ?? null,
                'website'        => $lab->website ?? null,
                'staff_name'     => $lab->staff_name,
                'staff_phone'    => $lab->staff_phone,
                'staff_email'    => $lab->staff_email,
            ];
        });
        return response()->json($labs);
    }

    /**
     * API: Lấy danh sách devices theo lab
     * Tối ưu: Sử dụng join thay vì whereHas để tăng performance
     */
    public function getDevicesByLab($labId)
    {
        // Tối ưu: Sử dụng join thay vì whereHas (nhanh hơn 3-5 lần)
        $langId = getCurrentLanguageId();
        $devices = Device::join('device_lab', 'devices.id', '=', 'device_lab.device_id')
            ->where('device_lab.lab_id', $labId)
            ->select('devices.*')
            ->with(['languages' => fn($q) => $q->where('languages.id', $langId)])
            ->get();
        
        // Đảm bảo trả về cả required_slots
        $devices = $devices->map(function($device) use ($labId) {
            $pivot = $device->languages->first()?->pivot;
            return [
                'id'             => $device->id,
                'name'           => ($pivot && !empty($pivot->name)) ? $pivot->name : $device->name,
                'price'          => $device->price,
                'lab_id'         => $labId,
                'description'    => ($pivot && !empty($pivot->description)) ? $pivot->description : $device->description,
                'required_slots' => $device->required_slots,
            ];
        });
        return response()->json($devices);
    }

    /**
     * API: Kiểm tra slot có sẵn cho device trong ngày cụ thể tại một lab cụ thể
     * Tối ưu: Gộp query, cache time slots, chỉ load booking slots cần thiết
     */
    public function checkAvailableSlots($deviceId, $date, Request $request)
    {
        // Lấy lab_id từ query parameter hoặc route parameter
        $labId = $request->get('labId') ?? $request->get('lab_id');
        
        // Tối ưu: Cache time slots (thường không thay đổi nhiều)
        // Load tất cả time slots một lần (số lượng nhỏ, ~20-30 slots)
        $allSlots = TimeSlot::orderBy('start_time')->get();
        
        // Tối ưu: Chỉ query 1 lần thay vì 2 lần như trước
        // Lấy tất cả booking slots cho device/lab/date và group theo time_slot_id
        $bookingSlots = BookingSlot::where('device_id', $deviceId)
            ->where('lab_id', $labId)
            ->where('booking_date', $date)
            ->whereIn('status', ['pending', 'confirmed', 'paid', 'cancelled'])
            ->orderBy('created_at', 'desc') // Lấy bản ghi mới nhất trước
            ->get()
            ->groupBy('time_slot_id');

        // Map slots với status
        $slots = $allSlots->map(function ($slot) use ($bookingSlots) {
            $status = 'available';

            if ($bookingSlots->has($slot->id)) {
                // Lấy bản ghi mới nhất (đã orderBy desc ở trên)
                $slotBookings = $bookingSlots[$slot->id];
                $latestStatus = $slotBookings->first()->status;

                if (in_array($latestStatus, ['paid', 'confirmed'])) {
                    $status = 'paid';
                } elseif ($latestStatus === 'pending') {
                    $status = 'pending';
                } elseif ($latestStatus === 'cancelled') {
                    $status = 'available'; // cancelled = có sẵn lại
                }
            }

            $slot->status = $status;
            $slot->is_available = ($status === 'available');
            return $slot;
        });

        return response()->json($slots);
    }

    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'location_id' => 'required|exists:locations,id',
            'lab_id' => 'required|exists:labs,id',
            'device_id' => 'required|exists:devices,id',
            'booking_date' => 'required|date|after_or_equal:today',
            'time_slot_ids' => 'required|array|min:1',
            'time_slot_ids.*' => 'exists:time_slots,id',
            'note' => 'nullable|string|max:500',
            'payment_method' => 'required|in:bank_transfer,accumulated_fund'
        ], [
            'location_id.required' => 'Vui lòng chọn địa điểm.',
            'location_id.exists' => 'Địa điểm không hợp lệ.',
            'lab_id.required' => 'Vui lòng chọn phòng lab.',
            'lab_id.exists' => 'Phòng lab không hợp lệ.',
            'device_id.required' => 'Vui lòng chọn thiết bị.',
            'device_id.exists' => 'Thiết bị không hợp lệ.',
            'booking_date.required' => 'Vui lòng chọn ngày.',
            'booking_date.date' => 'Ngày không hợp lệ.',
            'booking_date.after_or_equal' => 'Ngày đặt phải từ hôm nay trở đi.',
            'time_slot_ids.required' => 'Vui lòng chọn khung giờ.',
            'time_slot_ids.array' => 'Khung giờ không hợp lệ.',
            'time_slot_ids.min' => 'Vui lòng chọn ít nhất một khung giờ.',
            'time_slot_ids.*.exists' => 'Khung giờ không hợp lệ.',
            'note.max' => 'Ghi chú quá dài.'
        ]);

        try {
            DB::beginTransaction();
            $uniqueSlotIds = array_values(array_unique($validated['time_slot_ids']));

            // Khóa các khung giờ được chọn để tránh race condition double-booking
            TimeSlot::whereIn('id', $uniqueSlotIds)
                ->lockForUpdate()
                ->get();

            $conflicts = BookingSlot::where('device_id', $validated['device_id'])
                ->where('lab_id', $validated['lab_id'])
                ->where('booking_date', $validated['booking_date'])
                ->whereIn('time_slot_id', $uniqueSlotIds)
                ->whereIn('status', ['pending', 'confirmed', 'paid'])
                ->pluck('time_slot_id')
                ->toArray();

            if (!empty($conflicts)) {
                return back()
                    ->withErrors(['time_slot' => 'Một hoặc nhiều khung giờ đã được đặt. Vui lòng chọn lại.'])
                    ->withInput();
            }

            // Xóa vĩnh viễn các slot đã hủy (soft-deleted) trùng với slot đang đặt
            // để tránh lỗi duplicate entry do unique constraint áp dụng cho cả bản ghi đã xóa
            BookingSlot::where('device_id', $validated['device_id'])
                ->where('lab_id', $validated['lab_id'])
                ->where('booking_date', $validated['booking_date'])
                ->whereIn('time_slot_id', $uniqueSlotIds)
                ->onlyTrashed()
                ->forceDelete();

            $bookings = new \Illuminate\Database\Eloquent\Collection();
            $bookingGroupValue = generateBookingGroupId();

            foreach ($uniqueSlotIds as $slotId) {
                $booking = BookingSlot::create([
                    'booking_group' => $bookingGroupValue,
                    'name' => Auth::guard('customer')->user()->name,
                    'email' => Auth::guard('customer')->user()->email,
                    'phone' => Auth::guard('customer')->user()->phone,
                    'device_id' => $validated['device_id'],
                    'lab_id' => $validated['lab_id'],
                    'booking_date' => $validated['booking_date'],
                    'time_slot_id' => $slotId,
                    'status' => 'pending',
                    'note' => $validated['note'] ?? null
                ]);

                $bookings->add($booking);
            }

            if ($bookings->isNotEmpty()) {
                $bookings->load(['device', 'lab.location', 'timeSlot']);
                // Tạo QR code cho nhóm booking
                $this->qrCodeForGroup($bookingGroupValue, $bookings, 'bookings', false);
                $this->qrCodeForGroup($bookingGroupValue, $bookings, 'bookings', true);
            }

            foreach ($bookings as $booking) {
                BookingLog::create([
                    'booking_slot_id' => $booking->id,
                    'action' => 'created',
                    'performed_by' => Auth::guard('customer')->user()->name
                ]);
            }

            // Sau khi tạo booking group và các booking slot:
            if (request()->has('package_ids')) {
                $packageIds = request('package_ids');
                $packageQuantities = request('package_quantities', []);
                $chemicalSupplies = \App\Models\ChemicalSupply::whereIn('id', $packageIds)->get();
                foreach ($chemicalSupplies as $pkg) {
                    $qty = isset($packageQuantities[$pkg->id]) ? (int)$packageQuantities[$pkg->id] : 1;
                    if ($qty < 1) continue;
                    \DB::table('booking_chemical_supply')->insert([
                        'booking_group' => $bookingGroupValue,
                        'chemical_supply_id' => $pkg->id,
                        'price_at_booking' => $pkg->price,
                        'quantity' => $qty,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::commit();

            // Tạo thông báo đặt lịch lab thành công cho khách hàng
            if ($bookings->isNotEmpty() && Auth::guard('customer')->check()) {
                $customer = Auth::guard('customer')->user();
                $booking = $bookings->first();
                $device = $booking->device;
                $lab = $booking->lab;
                
                $this->orderNotificationService->notifyCustom(
                    $customer->id,
                    'Đặt lịch lab thành công',
                    "Bạn đã đặt lịch lab thành công tại {$lab->name} - {$device->name} vào ngày " . Carbon::parse($validated['booking_date'])->format('d/m/Y'),
                    'booking',
                    null,
                    [
                        'booking_group' => $bookingGroupValue,
                        'device_name' => $device->name,
                        'lab_name' => $lab->name,
                        'booking_date' => $validated['booking_date']
                    ]
                );
            }

            if ($bookings->isNotEmpty()) {
                $bookingGroupForMail = BookingSlot::with(['device', 'lab.location', 'timeSlot'])
                    ->where('booking_group', $bookingGroupValue)
                    ->orderBy('time_slot_id')
                    ->get();
                
                try {
                    // Gửi 1 email xác nhận cho người dùng với cả nhóm booking
                    Mail::to(Auth::guard('customer')->user()->email)->send(new BookingConfirmation($bookingGroupForMail));

                    // Gửi 1 email duy nhất cho admin
                    $adminEmail = env('EMAIL_ADMIN');
                    if ($adminEmail) {
                        Mail::to($adminEmail)->send(new BookingNotification($bookingGroupForMail));
                    }
                } catch (\Exception $mailException) {
                    Log::error('Lỗi gửi email: ' . $mailException->getMessage());
                }
            }

            // Xử lý thanh toán theo phương thức được chọn
            if ($validated['payment_method'] === 'accumulated_fund') {
                $accumulatedFundService = new \App\Services\AccumulatedFundService();
                $device = Device::find($validated['device_id']);
                $slotCount = count(array_unique($validated['time_slot_ids']));
                $packageIds = request('package_ids', []);
                $packageQuantities = request('package_quantities', []);
                $totalAmount = BookingHelper::calculateBookingAmountFromInput(
                    $device,
                    $slotCount,
                    (array)$packageIds,
                    (array)$packageQuantities
                );
                
                $paymentResult = $accumulatedFundService->payForBooking(
                    auth('customer')->id(),
                    $bookingGroupValue,
                    $totalAmount
                );

                if ($paymentResult['success']) {
                    // Gửi email xác nhận thanh toán thành công
                    try {
                        Mail::to(Auth::guard('customer')->user()->email)->send(new \App\Mail\BookingPaymentSuccess($bookingGroupForMail));
                    } catch (\Exception $mailException) {
                        Log::error('Lỗi gửi email thanh toán: ' . $mailException->getMessage());
                    }

                    return redirect()->route('lab-booking.success', ['bookingId' => $bookingGroupValue])
                        ->with('success', __('messages.success.booking_payment'));
                } else {
                    // Nếu thanh toán thất bại, dọn dữ liệu booking vừa tạo
                    BookingSlot::where('booking_group', $bookingGroupValue)->forceDelete();
                    DB::table('booking_chemical_supply')
                        ->where('booking_group', $bookingGroupValue)
                        ->delete();
                    return back()->withErrors(['error' => 'Thanh toán thất bại: ' . $paymentResult['message']]);
                }
            }

            return redirect()->route('lab-booking.success', ['bookingId' => $bookingGroupValue])
                ->with('success', __('messages.success.booking'));

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Booking creation failed: ' . $e->getMessage(), [
                'request_data' => $validated
            ]);
            return back()
                ->withErrors(['error' => 'Có lỗi xảy ra khi đặt lịch: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Đặt lịch và thanh toán bằng token qua AJAX
     */
    public function tokenWalletBooking(Request $request)
    {
        $validated = $request->validate([
            'location_id' => 'required|exists:locations,id',
            'lab_id' => 'required|exists:labs,id',
            'device_id' => 'required|exists:devices,id',
            'booking_date' => 'required|date|after_or_equal:today',
            'time_slot_ids' => 'required|array|min:1',
            'time_slot_ids.*' => 'exists:time_slots,id',
            'note' => 'nullable|string|max:500',
        ]);

        $customer = Auth::guard('customer')->user();

        try {
            DB::beginTransaction();
            $uniqueSlotIds = array_values(array_unique($validated['time_slot_ids']));

            // Khóa các khung giờ được chọn để tránh race condition double-booking
            TimeSlot::whereIn('id', $uniqueSlotIds)
                ->lockForUpdate()
                ->get();

            $conflicts = BookingSlot::where('device_id', $validated['device_id'])
                ->where('lab_id', $validated['lab_id'])
                ->where('booking_date', $validated['booking_date'])
                ->whereIn('time_slot_id', $uniqueSlotIds)
                ->whereIn('status', ['pending', 'confirmed', 'paid'])
                ->pluck('time_slot_id')
                ->toArray();

            if (!empty($conflicts)) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.time_slots_already_booked')
                ]);
            }

            // Xóa vĩnh viễn các slot đã hủy (soft-deleted) trùng với slot đang đặt
            // để tránh lỗi duplicate entry do unique constraint áp dụng cho cả bản ghi đã xóa
            BookingSlot::where('device_id', $validated['device_id'])
                ->where('lab_id', $validated['lab_id'])
                ->where('booking_date', $validated['booking_date'])
                ->whereIn('time_slot_id', $uniqueSlotIds)
                ->onlyTrashed()
                ->forceDelete();

            $bookings = new \Illuminate\Database\Eloquent\Collection();
            $bookingGroupValue = generateBookingGroupId();

            foreach ($uniqueSlotIds as $slotId) {
                $booking = BookingSlot::create([
                    'booking_group' => $bookingGroupValue,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'device_id' => $validated['device_id'],
                    'lab_id' => $validated['lab_id'],
                    'booking_date' => $validated['booking_date'],
                    'time_slot_id' => $slotId,
                    'status' => 'pending',
                    'note' => $validated['note'] ?? null
                ]);
                $bookings->add($booking);
            }

            // Tạo QR code bất đồng bộ để không block payment
            if ($bookings->isNotEmpty()) {
                $bookings->load(['device', 'lab.location', 'timeSlot']);
                // Chỉ tạo QR code cần thiết cho thanh toán (bookings)
                $this->qrCodeForGroup($bookingGroupValue, $bookings, 'bookings', false);
                // QR code checkin sẽ được tạo sau khi thanh toán thành công
            }

            foreach ($bookings as $booking) {
                BookingLog::create([
                    'booking_slot_id' => $booking->id,
                    'action' => 'created',
                    'performed_by' => $customer->name
                ]);
            }

            // Lưu các gói hóa chất đã đặt vào bảng booking_chemical_supply (nếu có)
            if ($request->has('package_ids')) {
                $packageIds = $request->input('package_ids');
                $packageQuantities = $request->input('package_quantities', []);
                $chemicalSupplies = \App\Models\ChemicalSupply::whereIn('id', $packageIds)->get();
                foreach ($chemicalSupplies as $pkg) {
                    $qty = isset($packageQuantities[$pkg->id]) ? (int)$packageQuantities[$pkg->id] : 1;
                    if ($qty < 1) continue;
                    \DB::table('booking_chemical_supply')->insert([
                        'booking_group' => $bookingGroupValue,
                        'chemical_supply_id' => $pkg->id,
                        'price_at_booking' => $pkg->price,
                        'quantity' => $qty,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // Thanh toán bằng quỹ tích lũy
            $accumulatedFundService = new \App\Services\AccumulatedFundService();
            $device = Device::find($validated['device_id']);
            $slotCount = count($uniqueSlotIds);
            $packageIds = $request->input('package_ids', []);
            $packageQuantities = $request->input('package_quantities', []);
            $totalAmount = BookingHelper::calculateBookingAmountFromInput(
                $device,
                $slotCount,
                (array)$packageIds,
                (array)$packageQuantities
            );
            $user = auth('customer')->user();
            if (!$user) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Bạn cần đăng nhập để thanh toán bằng quỹ tích lũy.']);
            }
            $paymentResult = $accumulatedFundService->payForBooking(
                $user->id,
                $bookingGroupValue,
                $totalAmount
            );

            if ($paymentResult['success']) {
                DB::commit();
                // Tạo QR code checkin sau khi thanh toán thành công (bất đồng bộ)
                try {
                    $this->qrCodeForGroup($bookingGroupValue, $bookings, 'bookings', true);
                } catch (\Exception $qrException) {
                    Log::error('Lỗi tạo QR code checkin: ' . $qrException->getMessage());
                }
                
                // Gửi email xác nhận bất đồng bộ (không block response)
                try {
                    $bookingGroupForMail = BookingSlot::with(['device', 'lab.location', 'timeSlot'])
                        ->where('booking_group', $bookingGroupValue)
                        ->orderBy('time_slot_id')
                        ->get();
                    // Gửi email đồng bộ (tạm thời do queue chưa hoạt động)
                    Mail::to($customer->email)->send(new \App\Mail\BookingPaymentSuccess($bookingGroupForMail));
                } catch (\Exception $mailException) {
                    Log::error('Lỗi gửi email thanh toán: ' . $mailException->getMessage());
                }
                return response()->json([
                    'success' => true,
                    'redirect' => route('lab-booking.success-token', ['bookingId' => $bookingGroupValue])
                ]);
            } else {
                // Trong transaction này chỉ cần rollback là đủ dọn dữ liệu
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.payment_failed') . ': ' . $paymentResult['message']
                ]);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('VNĐ booking creation failed: ' . $e->getMessage(), [
                'request_data' => $validated
            ]);
            return response()->json([
                'success' => false,
                'message' => __('messages.error.booking_creation_failed') . ': ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Trang xác nhận đặt lịch thành công
     */
    public function success($booking_group)
    {
        $system = $this->system;

        // Lấy tất cả booking cùng nhóm
        $bookings = BookingSlot::with(['device', 'lab.location', 'timeSlot'])
            ->where('booking_group', $booking_group)
            ->orderBy('time_slot_id')
            ->get();
        
        if ($bookings->isEmpty()) {
            return redirect()->route('lab-booking.index')->with('error', __('messages.error.not_found'));
        }

        // Lấy các gói hóa chất đã đặt cho group này
        $chemicalSuppliesBooked = \DB::table('booking_chemical_supply')
            ->join('chemical_supplies', 'booking_chemical_supply.chemical_supply_id', '=', 'chemical_supplies.id')
            ->where('booking_group', $booking_group)
            ->select('chemical_supplies.name', 'chemical_supplies.description', 'booking_chemical_supply.price_at_booking', 'booking_chemical_supply.quantity')
            ->get();

        // Truyền biến $booking (lấy cái đầu tiên để hiển thị thông tin chung)
        return view('lab-booking-success', [
            'booking' => $bookings->first(),
            'bookings' => $bookings,
            'system' => $system,
            'chemicalSuppliesBooked' => $chemicalSuppliesBooked
        ]);
    }

    /**
     * Trang thành công riêng cho thanh toán bằng ví token
     */
    public function successToken($bookingId)
    {
        $system = $this->system;
        $langId = getCurrentLanguageId();
        $bookings = BookingSlot::with([
            'device.languages' => fn ($q) => $q->where('languages.id', $langId),
            'lab.languages' => fn ($q) => $q->where('languages.id', $langId),
            'lab.location.languages' => fn ($q) => $q->where('languages.id', $langId),
            'timeSlot',
        ])
            ->where('booking_group', $bookingId)
            ->orderBy('time_slot_id')
            ->get();
        if ($bookings->isEmpty()) {
            return redirect()->route('lab-booking.index')->with('error', __('messages.error.not_found'));
        }
        // Đồng bộ công thức với toàn hệ thống booking
        $totalCost = BookingHelper::calculateRefundAmount($bookingId);
        // Lấy các gói hóa chất đã đặt cho group này (tên/mô tả theo ngôn ngữ hiện tại, fallback cột gốc)
        $chemicalSuppliesBooked = DB::table('booking_chemical_supply')
            ->join('chemical_supplies', 'booking_chemical_supply.chemical_supply_id', '=', 'chemical_supplies.id')
            ->leftJoin('chemical_supply_language', function ($join) use ($langId) {
                $join->on('chemical_supplies.id', '=', 'chemical_supply_language.chemical_supply_id')
                    ->where('chemical_supply_language.language_id', '=', $langId);
            })
            ->where('booking_group', $bookingId)
            ->select(
                DB::raw('COALESCE(chemical_supply_language.name, chemical_supplies.name) as name'),
                DB::raw('COALESCE(chemical_supply_language.description, chemical_supplies.description) as description'),
                'booking_chemical_supply.price_at_booking',
                'booking_chemical_supply.quantity'
            )
            ->get();
        // Lấy số dư quỹ tích lũy còn lại của khách hàng
        $customer = \Auth::guard('customer')->user();
        $accumulatedFundService = new \App\Services\AccumulatedFundService();
        $tokenBalance = $customer ? $accumulatedFundService->getBalance($customer->id) : 0;
        
        // Debug: Log số dư để kiểm tra
        \Log::info('Accumulated fund balance debug in successToken', [
            'customer_id' => $customer ? $customer->id : null,
            'accumulated_fund_balance' => $tokenBalance,
            'total_cost' => $totalCost
        ]);
        return view('lab-booking-success-token', [
            'booking' => $bookings->first(),
            'bookings' => $bookings,
            'totalCost' => $totalCost,
            'system' => $system,
            'chemicalSuppliesBooked' => $chemicalSuppliesBooked,
            'tokenBalance' => $tokenBalance
        ]);
    }

    /**
     * API: Lấy thông tin summary cho booking
     * Tối ưu: Gộp các queries nếu có thể
     */
    public function getSummary(Request $request)
    {
        $data = [];
        $langId = getCurrentLanguageId();

        // Tối ưu: Chỉ query khi cần thiết
        if ($request->location_id) {
            $location = Location::with(['languages' => fn($q) => $q->where('languages.id', $langId)])
                ->find($request->location_id);
            if ($location) {
                $pivot = $location->languages->first()?->pivot;
                $data['location'] = ($pivot && !empty($pivot->name)) ? $pivot->name : $location->name;
            } else {
                $data['location'] = null;
            }
        }

        if ($request->lab_id) {
            $lab = Lab::with(['languages' => fn($q) => $q->where('languages.id', $langId)])
                ->find($request->lab_id);
            if ($lab) {
                $pivot = $lab->languages->first()?->pivot;
                $data['lab'] = ($pivot && !empty($pivot->name)) ? $pivot->name : $lab->name;
            } else {
                $data['lab'] = null;
            }
        }

        if ($request->device_id) {
            $device = Device::with(['languages' => fn($q) => $q->where('languages.id', $langId)])
                ->find($request->device_id);
            if ($device) {
                $pivot = $device->languages->first()?->pivot;
                $data['device'] = ($pivot && !empty($pivot->name)) ? $pivot->name : $device->name;
                $data['device_price'] = $device->price;

                // Tính tổng giá nếu có danh sách time_slot_ids[]
                if ($request->has('time_slot_ids')) {
                    $rawTimeSlotIds = $request->get('time_slot_ids');
                    if (is_array($rawTimeSlotIds)) {
                        $slotIds = $rawTimeSlotIds;
                    } else {
                        $slotIds = empty($rawTimeSlotIds) ? [] : explode(',', (string) $rawTimeSlotIds);
                    }
                    $numSlots = count(array_filter($slotIds)); // Loại bỏ empty values
                    $packageIds = (array) $request->get('package_ids', []);
                    $packageQuantities = (array) $request->get('package_quantities', []);
                    $data['total_price'] = BookingHelper::calculateBookingAmountFromInput(
                        $device,
                        $numSlots,
                        $packageIds,
                        $packageQuantities
                    );
                }
            }
        }

        return response()->json($data);
    }

    /**
     * API: Hủy đặt lịch (nếu cần)
     */
    public function cancel($bookingId)
    {
        try {
            DB::beginTransaction();

            $booking = BookingSlot::findOrFail($bookingId);
            $bookingGroup = $booking->booking_group;
            
            // Kiểm tra trạng thái
            if ($booking->status === 'cancelled') {
                return response()->json(['error' => __('messages.error.booking_already_cancelled')], 400);
            }

            // Lấy tất cả booking slots trong group
            $bookingSlots = BookingSlot::where('booking_group', $bookingGroup)->get();

            // Cập nhật trạng thái tất cả slots trong group
            BookingSlot::where('booking_group', $bookingGroup)
                ->update(['status' => 'cancelled']);

            // Ghi log cho từng slot
            foreach ($bookingSlots as $slot) {
                BookingLog::create([
                    'booking_slot_id' => $slot->id,
                    'action' => 'cancelled',
                    'performed_by' => $slot->name
                ]);
            }

            // Hoàn tiền nếu đã thanh toán bằng quỹ tích lũy
            $refundResult = \App\Helpers\BookingHelper::refundBookingIfNeeded(
                $bookingGroup,
                'Khách hàng hủy đặt lịch'
            );

            // Gửi email thông báo hủy
            try {
                Mail::to($booking->email)->send(new \App\Mail\BookingCancelledMail($bookingSlots));
            } catch (\Exception $e) {
                Log::error('Gửi email hủy booking thất bại: ' . $e->getMessage());
            }

            DB::commit();

            return response()->json([
                'success' => __('messages.success.booking_cancelled'),
                'refunded' => $refundResult['refunded'],
                'refund_amount' => $refundResult['amount']
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Cancel booking failed: ' . $e->getMessage(), [
                'booking_id' => $bookingId,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => __('messages.error.booking_cancel_failed')], 500);
        }
    }

    /**
     * Cập nhật QR code cho booking group
     */
    public function updateQrCode($booking_group)
    {
        try {
            $bookings = BookingSlot::with(['device', 'lab.location', 'timeSlot'])
                ->where('booking_group', $booking_group)
                ->orderBy('time_slot_id')
                ->get();

            if ($bookings->isEmpty()) {
                return response()->json(['error' => 'Không tìm thấy booking group'], 404);
            }

            // Tạo lại QR code cho nhóm booking
            $this->qrCodeForGroup($booking_group, $bookings, 'bookings', false);
            $this->qrCodeForGroup($booking_group, $bookings, 'bookings', true);

            return response()->json(['success' => 'QR code đã được cập nhật thành công']);

        } catch (\Exception $e) {
            \Log::error('QR Code update failed: ' . $e->getMessage());
            return response()->json(['error' => 'Có lỗi xảy ra khi cập nhật QR code'], 500);
        }
    }

    /**
     * Test method để tạo QR code thực tế
     */
    public function testQrCode()
    {
        try {
            // Lấy booking group đầu tiên để test
            $bookingGroup = BookingSlot::with(['device', 'lab.location', 'timeSlot'])
                ->whereNotNull('booking_group')
                ->first();

            if (!$bookingGroup) {
                return response()->json(['error' => 'Không tìm thấy booking nào để test'], 404);
            }

            $bookings = BookingSlot::with(['device', 'lab.location', 'timeSlot'])
                ->where('booking_group', $bookingGroup->booking_group)
                ->orderBy('time_slot_id')
                ->get();

            // Tạo QR code
            $qrContent = $this->generateQrContentForGroup($bookings);
            $qrCode = $this->qrCodeForGroup($bookingGroup->booking_group, $bookings, 'bookings', false);

            return response()->json([
                'success' => true,
                'qr_content' => $qrContent,
                'booking_group' => $bookingGroup->booking_group,
                'qr_file_path' => "qrcodes/bookings/bookings/group_{$bookingGroup->booking_group}.svg"
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Có lỗi xảy ra: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Trang thanh toán booking
     */
    public function payment($bookingId)
    {
        $booking = BookingSlot::with(['device', 'lab.location', 'timeSlot'])
            ->where('booking_group', $bookingId)
            ->firstOrFail();
        return view('lab-booking.payment', compact('booking'));
    }

    /**
     * Trang chi tiết booking
     */
    public function detail($bookingId)
    {
        $bookings = BookingSlot::with(['device', 'lab.location', 'timeSlot'])
            ->where('booking_group', $bookingId)
            ->orderBy('time_slot_id')
            ->get();
            
        if ($bookings->isEmpty()) {
            abort(404, 'Booking not found');
        }
        
        $booking = $bookings->first();
        return view('lab-booking.detail', compact('booking', 'bookings'));
    }
}
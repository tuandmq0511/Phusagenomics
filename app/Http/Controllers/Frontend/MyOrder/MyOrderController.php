<?php

namespace App\Http\Controllers\Frontend\MyOrder;

use App\Http\Controllers\FrontendController;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MyOrderController extends FrontendController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getOrderByCustomerId($customer_id){
        return Order::select([
                'orders.*',
                'provinces.name as province_name',
            ]
        )
        ->leftJoin('provinces', 'orders.province_id', '=','provinces.code')
        ->with('products')
        ->where('customer_id', $customer_id)
        ->orderBy('orders.id', 'desc')
        ->paginate(10);
    }

    public function index(Request $request)  {
        if(Auth::guard('customer')->check()) {
            $customer_id = Auth::guard('customer')->id();
        } else {
            return redirect('/');
        }

        $status = $request->query('status');
        $q = $request->query('q');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        // Base query
        $ordersQuery = Order::select([
                'orders.*',
                'provinces.name as province_name',
            ])
            ->leftJoin('provinces', 'orders.province_id', '=', 'provinces.code')
            ->with(['products', 'productions'])
            ->where('customer_id', $customer_id);

        // Apply filters
        if ($status === 'pending') {
            $ordersQuery->where('orders.confirm', 'pending');
        } elseif ($status === 'confirmed') {
            $ordersQuery->where('orders.confirm', 'confirm');
        } elseif ($status === 'paid') {
            $ordersQuery->where('orders.payment', 'paid');
        } elseif ($status === 'cancelled') {
            $ordersQuery->where('orders.confirm', 'cancle');
        }

        if ($q) {
            $ordersQuery->where(function ($sub) use ($q) {
                $sub->where('orders.id', 'like', "%$q%")
                    ->orWhere('orders.code', 'like', "%$q%");
            });
        }

        if ($dateFrom) {
            $ordersQuery->whereDate('orders.created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $ordersQuery->whereDate('orders.created_at', '<=', $dateTo);
        }

        $orders = $ordersQuery->orderBy('orders.id', 'desc')->paginate(10)->withQueryString();

        // Load product catalogue names for orders
        $productCatalogueIds = [];
        foreach ($orders as $order) {
            // Products đã được eager load trong query
            foreach ($order->products as $product) {
                // Lấy product_catalogue_id từ product
                if ($product->product_catalogue_id) {
                    $productCatalogueIds[] = $product->product_catalogue_id;
                }
            }
        }
        
        $productCatalogues = [];
        if (!empty($productCatalogueIds)) {
            $languageId = $this->language;
            $catalogues = \App\Models\ProductCatalogue::whereIn('id', array_unique($productCatalogueIds))
                ->with(['languages' => function ($query) use ($languageId) {
                    $query->whereIn('language_id', [$languageId, 1])
                        ->orderByRaw('CASE WHEN language_id = ? THEN 0 ELSE 1 END', [$languageId]);
                }])
                ->get();

            foreach ($catalogues as $catalogue) {
                $name = 'N/A';
                if ($catalogue->languages && $catalogue->languages->count() > 0) {
                    $name = $catalogue->languages->first()->pivot->name ?? 'N/A';
                }
                $productCatalogues[$catalogue->id] = $name;
            }
        }

        // ✅ Optimized: Counts for tabs - Single query instead of 4 queries
        $countsQuery = Order::where('customer_id', $customer_id)
            ->selectRaw('
                COUNT(*) as all_count,
                SUM(CASE WHEN confirm = "pending" THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN payment = "paid" THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN confirm = "cancle" THEN 1 ELSE 0 END) as cancelled_count
            ')
            ->first();
        
        $counts = [
            'all' => $countsQuery->all_count ?? 0,
            'pending' => $countsQuery->pending_count ?? 0,
            'paid' => $countsQuery->paid_count ?? 0,
            'cancelled' => $countsQuery->cancelled_count ?? 0,
        ];

        $system = config('apps.general');
        return view('frontend.order.my-order', [
            'orders' => $orders,
            'counts' => $counts,
            'activeStatus' => $status,
            'system' => $system,
            'productCatalogues' => $productCatalogues,
            'orderFilters' => [
                'q' => $q,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }


    public function getOrderByOrderCode($code, $customer_id){
        $select = [
            'orders.*',
            'provinces.name as province_name',
        ];

        $hasWardColumn = Schema::hasColumn('orders', 'ward_id');
        if ($hasWardColumn) {
            $select[] = 'wards.name as ward_name';
        }

        $query = Order::select($select)
            ->leftJoin('provinces', 'orders.province_id', '=', 'provinces.code');

        if ($hasWardColumn) {
            $query->leftJoin('wards', 'orders.ward_id', '=', 'wards.code');
        }

        $order = $query->with(['products', 'productions'])
            ->where('orders.code', $code)
            ->where('customer_id', $customer_id)
            ->first();
        
        if ($order) {
            // Load ward_name từ nhiều nguồn
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : $order->notes;
            $wardName = null;
            
            // Ưu tiên 1: ward_name từ join với wards table
            if (!empty($order->ward_name)) {
                $wardName = $order->ward_name;
            }
            // Ưu tiên 2: ward_id từ order -> load từ database (nếu join không có kết quả)
            elseif (!empty($order->ward_id)) {
                $ward = \App\Models\Ward::where('code', $order->ward_id)->first();
                $wardName = $ward ? $ward->name : null;
            }
            // Ưu tiên 3: ward_name từ notes root
            elseif (isset($notes['ward_name']) && !empty($notes['ward_name'])) {
                $wardName = $notes['ward_name'];
            }
            // Ưu tiên 4: ward_id từ notes root -> load từ database
            elseif (isset($notes['ward_id']) && !empty($notes['ward_id'])) {
                $ward = \App\Models\Ward::where('code', $notes['ward_id'])->first();
                $wardName = $ward ? $ward->name : null;
            }
            // Ưu tiên 5: ward_name từ shipping_info
            elseif (isset($notes['shipping_info']['ward_name']) && !empty($notes['shipping_info']['ward_name'])) {
                $wardName = $notes['shipping_info']['ward_name'];
            }
            // Ưu tiên 6: ward_id từ shipping_info -> load từ database
            elseif (isset($notes['shipping_info']['ward_id']) && !empty($notes['shipping_info']['ward_id'])) {
                $ward = \App\Models\Ward::where('code', $notes['shipping_info']['ward_id'])->first();
                $wardName = $ward ? $ward->name : null;
            }
            // Ưu tiên 7: ward_name từ payment_info
            elseif (isset($notes['payment_info']['ward_name']) && !empty($notes['payment_info']['ward_name'])) {
                $wardName = $notes['payment_info']['ward_name'];
            }
            // Ưu tiên 8: ward_id từ payment_info -> load từ database
            elseif (isset($notes['payment_info']['ward_id']) && !empty($notes['payment_info']['ward_id'])) {
                $ward = \App\Models\Ward::where('code', $notes['payment_info']['ward_id'])->first();
                $wardName = $ward ? $ward->name : null;
            }
            
            $order->ward_name = $wardName;
            
            // Load province_name từ nhiều nguồn
            $provinceName = null;
            
            // Ưu tiên 1: province_name từ join với provinces table
            if (!empty($order->province_name)) {
                $provinceName = $order->province_name;
            }
            // Ưu tiên 2: province_id từ order -> load từ database (nếu join không có kết quả)
            elseif (!empty($order->province_id)) {
                $province = \App\Models\Province::where('code', $order->province_id)->first();
                $provinceName = $province ? $province->name : null;
            }
            // Ưu tiên 3: province_name từ notes root
            elseif (isset($notes['province_name']) && !empty($notes['province_name'])) {
                $provinceName = $notes['province_name'];
            }
            // Ưu tiên 4: province_id từ notes root -> load từ database
            elseif (isset($notes['province_id']) && !empty($notes['province_id'])) {
                $province = \App\Models\Province::where('code', $notes['province_id'])->first();
                $provinceName = $province ? $province->name : null;
            }
            // Ưu tiên 5: province_name từ shipping_info
            elseif (isset($notes['shipping_info']['province_name']) && !empty($notes['shipping_info']['province_name'])) {
                $provinceName = $notes['shipping_info']['province_name'];
            }
            // Ưu tiên 6: province_id từ shipping_info -> load từ database
            elseif (isset($notes['shipping_info']['province_id']) && !empty($notes['shipping_info']['province_id'])) {
                $province = \App\Models\Province::where('code', $notes['shipping_info']['province_id'])->first();
                $provinceName = $province ? $province->name : null;
            }
            // Ưu tiên 7: province_name từ payment_info
            elseif (isset($notes['payment_info']['province_name']) && !empty($notes['payment_info']['province_name'])) {
                $provinceName = $notes['payment_info']['province_name'];
            }
            // Ưu tiên 8: province_id từ payment_info -> load từ database
            elseif (isset($notes['payment_info']['province_id']) && !empty($notes['payment_info']['province_id'])) {
                $province = \App\Models\Province::where('code', $notes['payment_info']['province_id'])->first();
                $provinceName = $province ? $province->name : null;
            }
            
            // Set resolved_province_name và resolved_ward_name để dùng trong view
            $order->resolved_province_name = $provinceName;
            $order->resolved_ward_name = $wardName;
        }
        
        return $order; 
    }

    public function detail($code)  {
         if (!Auth::guard('customer')->check()) {
            return redirect('/');
        }

        $customer_id = Auth::guard('customer')->id();

        // Lấy đơn hàng và kiểm tra quyền truy cập
        $order = Order::where('code', $code)
            ->where('customer_id', $customer_id) // Đảm bảo mã thuộc về khách hàng
            ->first();

         $order =   $this->getOrderByOrderCode($code, $customer_id);

        // dd($order);

        if (!$order) {
            abort(404); // Không tìm thấy đơn hàng
        }

        // Lấy lịch sử chat của đơn hàng này
        $chatMessages = \App\Models\AdminChatMessage::where('order_id', $order->id)
            ->orderBy('created_at', 'asc')
            ->get();

        // Truyền dữ liệu qua view
        $data = [
            'order' => $order,
            'chatMessages' => $chatMessages,
        ];

        return view('frontend.order.detail', $data);
    }

    public function oligoDetail($code, $productKey)
    {
        if (!Auth::guard('customer')->check()) {
            return redirect('/');
        }

        $customer_id = Auth::guard('customer')->id();

        // Lấy đơn hàng và kiểm tra quyền truy cập
        $order = $this->getOrderByOrderCode($code, $customer_id);

        if (!$order) {
            abort(404);
        }

        // Tìm product theo key
        $products = $order->products;
        $productKey = (int)$productKey;
        
        if (!isset($products[$productKey])) {
            abort(404, 'Sản phẩm không tồn tại');
        }

        $product = $products[$productKey];
        $productPivot = $product->pivot;

        // Lấy oligo sequences từ option
        $option = [];
        if (isset($productPivot->option) && is_string($productPivot->option)) {
            $option = json_decode($productPivot->option, true);
        } elseif (is_array($productPivot->option)) {
            $option = $productPivot->option;
        }

        if (!isset($option['oligo_sequences']) || !is_array($option['oligo_sequences']) || count($option['oligo_sequences']) === 0) {
            abort(404, 'Không có dữ liệu oligo cho sản phẩm này');
        }

        $oligoSequences = $option['oligo_sequences'];
        $productType = $option['product_type'] ?? 'premium';
        $productName = $productPivot->name;

        // Format sequences sử dụng OligoDisplayHelper (giống cart-details)
        $oligoDetails = [];
        foreach ($oligoSequences as $sequenceData) {
            // Support both camelCase and snake_case keys - giống cart-details
            $standardizedData = \App\Helpers\OligoDisplayHelper::formatOligoSequence([
                'id' => $sequenceData['id'] ?? $sequenceData['oligo_sequence_id'] ?? 'temp_' . uniqid(),
                'name' => $sequenceData['name'] ?? 'Oligo',
                'sequence' => $sequenceData['sequence'] ?? 'N/A',
                'sequence_with_s' => $sequenceData['sequence_with_s'] ?? $sequenceData['sequenceWithS'] ?? $sequenceData['sequence'] ?? 'N/A',
                'length' => $sequenceData['length'] ?? 0,
                'oligo_type' => $sequenceData['oligo_type'] ?? $sequenceData['oligoType'] ?? 'Premium',
                'oligo_form' => $sequenceData['oligo_form'] ?? $sequenceData['oligoForm'] ?? 'solution',
                'od' => $sequenceData['od'] ?? '3+',
                'purity' => $sequenceData['purity'] ?? '3+',
                'yield' => $sequenceData['yield'] ?? '100%',
                'tat' => $sequenceData['tat'] ?? '48h',
                'unit_price' => $sequenceData['unit_price'] ?? $sequenceData['unitPrice'] ?? 0,
                'surcharge' => $sequenceData['surcharge'] ?? 0,
                'dry_form_surcharge' => $sequenceData['dry_form_surcharge'] ?? $sequenceData['dryFormSurcharge'] ?? 0,
                'item_surcharge' => $sequenceData['item_surcharge'] ?? $sequenceData['itemSurcharge'] ?? 0,
                'total_price' => $sequenceData['total_price'] ?? $sequenceData['totalPrice'] ?? 0,
                'five_prime_mod' => $sequenceData['five_prime_mod'] ?? $sequenceData['modified5prime'] ?? null,
                'three_prime_mod' => $sequenceData['three_prime_mod'] ?? $sequenceData['modified3prime'] ?? null,
                'probe' => $sequenceData['probe'] ?? null,
                'fluorescent_range' => $sequenceData['fluorescent_range'] ?? $sequenceData['fluorescentRange'] ?? null,
                'quenching_range' => $sequenceData['quenching_range'] ?? $sequenceData['quenchingRange'] ?? null,
                'output_amount' => $sequenceData['output_amount'] ?? $sequenceData['outputAmount'] ?? 100,
                's_count' => $sequenceData['s_count'] ?? $sequenceData['sCount'] ?? 0,
                'base_price' => $sequenceData['base_price'] ?? $sequenceData['basePrice'] ?? $sequenceData['sequence_price'] ?? ($sequenceData['unit_price'] ?? 0) * ($sequenceData['length'] ?? 0),
                'sequence_price' => $sequenceData['sequence_price'] ?? $sequenceData['sequencePrice'] ?? ($sequenceData['unit_price'] ?? 0) * ($sequenceData['length'] ?? 0),
                'modified_price' => $sequenceData['modified_price'] ?? $sequenceData['modifiedPrice'] ?? 0,
                'customization' => $sequenceData['customization'] ?? null,
                'position' => $sequenceData['position'] ?? null,
            ]);
            
            // Add additional fields for display compatibility (giống cart-details)
            $standardizedData['created_at'] = now()->format('d/m/Y H:i');
            $standardizedData['product_name'] = $productName;
            $standardizedData['oligoTypeName'] = $standardizedData['oligoType'];
            $standardizedData['sequenceWithS'] = $standardizedData['sequence_with_s'] ?? $standardizedData['sequence'];
            $standardizedData['modified5prime'] = $standardizedData['five_prime_mod'];
            $standardizedData['modified3prime'] = $standardizedData['three_prime_mod'];
            $standardizedData['sequencePrice'] = (float)$standardizedData['sequence_price'];
            $standardizedData['modifiedPrice'] = (float)$standardizedData['modified_price'];
            $standardizedData['sCount'] = (int)$standardizedData['s_count'];
            $standardizedData['basePrice'] = (float)$standardizedData['base_price'];
            $standardizedData['dryFormSurcharge'] = (float)$standardizedData['dry_form_surcharge'];
            $standardizedData['itemSurcharge'] = (float)$standardizedData['item_surcharge'];
            $standardizedData['product_type'] = $productType;
            
            $oligoDetails[] = $standardizedData;
        }
        
        $formattedSequences = $oligoDetails;

        // Tính statistics từ formattedSequences (giống cart-details)
        // Note: sum() luôn trả về số (không phải null), dùng callback để hỗ trợ cả snake_case/camelCase
        $seqCol = collect($formattedSequences);
        $stats = [
            'total_sequences'  => count($formattedSequences),
            'total_base_price' => $seqCol->sum(fn($r) => (float)(($r['sequencePrice'] ?? 0) ?: ($r['sequence_price'] ?? 0))),
            'total_surcharge'  => $seqCol->sum(fn($r) => (float)($r['surcharge'] ?? 0)),
            'total_amount'     => $seqCol->sum(fn($r) => (float)(($r['totalPrice'] ?? 0) ?: ($r['total_price'] ?? 0))),
            'total_length'     => $seqCol->sum(fn($r) => (int)($r['length'] ?? 0)),
            'avg_length'       => count($formattedSequences) > 0 ? round($seqCol->avg(fn($r) => (int)($r['length'] ?? 0)), 1) : 0,
        ];

        // Xác định product type cho table
        $tableProductType = strtolower($productType);
        $tableProductType = str_replace('-', '_', $tableProductType);
        
        $productTypeMapping = [
            'premium' => 'premium',
            'hiod' => 'hiod',
            'long' => 'long',
            'genomic' => 'genomic',
            'gspga' => 'gspga',
            'osp' => 'osp',
            'endo-exo' => 'endo_exo',
            'endo_exo' => 'endo_exo',
            'single-fluorescence' => 'single_fluor',
            'single_fluor' => 'single_fluor',
            'taqman' => 'probe',
            'taqman-probe' => 'probe',
            'probe' => 'probe'
        ];
        
        if (isset($productTypeMapping[$tableProductType])) {
            $tableProductType = $productTypeMapping[$tableProductType];
        } else {
            $tableProductType = 'standard';
        }

        return view('frontend.order.oligo-detail', [
            'order' => $order,
            'orderCode' => $order->code,
            'product' => $product,
            'productName' => $productName,
            'productType' => $productType,
            'tableProductType' => $tableProductType,
            'oligoSequences' => $oligoSequences,
            'oligoDetails' => $oligoDetails, // Đổi tên để giống cart-details
            'formattedSequences' => $formattedSequences, // Giữ lại để tương thích
            'oligoType' => $oligoDetails[0]['oligoType'] ?? 'Premium', // Thêm oligoType
            'stats' => $stats,
            'productKey' => $productKey,
        ]);
    }

    public function cancel($code, Request $request)
    {
        if (!Auth::guard('customer')->check()) {
            return redirect('/');
        }
        $customer_id = Auth::guard('customer')->id();
        $order = Order::where('code', $code)->where('customer_id', $customer_id)->first();
        if (!$order) {
            abort(404);
        }

        // Kiểm tra nếu đã bị hủy rồi
        if ($order->confirm === 'cancle') {
            return redirect()->back()->with('error', __('messages.error.order_already_cancelled'));
        }

        // Sử dụng OrderHelper để kiểm tra điều kiện hủy
        $cancelCheck = \App\Helpers\OrderHelper::canCancelOrder($order);
        if (!$cancelCheck['can_cancel']) {
            return redirect()->back()->with('error', $cancelCheck['message']);
        }

        $order->confirm = 'cancle';
        $order->save();

        // Gửi email thông báo hủy đơn hàng
        try {
            $reason = 'Khách hàng hủy đơn hàng trong vòng 2 tiếng';
            
            // Lấy CC emails theo nhóm sản phẩm
            $ccEmails = $this->getOrderEmailCCByProductGroups($order);
            
            $mailable = new \App\Mail\OrderCancelledMail($order, $reason, $ccEmails);
            
            if (!empty($ccEmails)) {
                Mail::to($order->email)->cc($ccEmails)->send($mailable);
            } else {
                Mail::to($order->email)->send($mailable);
            }
            
            Log::info('Email hủy đơn hàng đã gửi (Frontend)', [
                'order_id' => $order->id,
                'to' => $order->email,
                'cc' => $ccEmails
            ]);
        } catch (\Exception $e) {
            Log::error('Send order cancellation email failed: '.$e->getMessage(), [
                'order_id' => $order->id,
                'order_code' => $order->code
            ]);
        }

        // Thông báo refund nếu là Accumulated Fund hoặc Promotional Account
        if (in_array($order->method, ['accumulated_fund', 'promotional_account']) && $order->payment === 'paid') {
            return redirect()->route('my-order.index.html')->with('success', __('messages.success.order_cancelled_with_refund'));
        }

        return redirect()->route('my-order.index.html')->with('success', __('messages.success.update'));
    }
    // Hiển thị lịch sử đặt lịch
    public function bookingsIndex(Request $request) {
        if (!Auth::guard('customer')->check()) {
            return redirect('/');
        }
        $customer = Auth::guard('customer')->user();

        $keyword = $request->query('q');
        $status = $request->query('status'); // paid | pending | cancelled
        $date = $request->query('date');
        $deviceId = $request->query('device_id');
        $slot = $request->query('slot'); // format HH:MM-HH:MM

        $bookingsQuery = \App\Models\BookingSlot::with(['device', 'lab.location', 'timeSlot'])
            ->where('email', $customer->email)
            ->when($status, function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->when($keyword, function ($q) use ($keyword) {
                $q->where(function ($query) use ($keyword) {
                    $query->whereHas('device', function ($q2) use ($keyword) {
                        $q2->where('devices.name', 'like', "%$keyword%");
                    })
                    ->orWhereHas('lab', function ($q2) use ($keyword) {
                        $q2->where('labs.name', 'like', "%$keyword%");
                    });
                });
            })
            ->when($deviceId, function ($q) use ($deviceId) {
                $q->whereHas('device', function ($q2) use ($deviceId) {
                    $q2->where('devices.id', $deviceId);
                });
            })
            ->when($date, function ($q) use ($date) {
                $q->whereDate('booking_date', '=', $date);
            })
            ->when($slot, function ($q) use ($slot) {
                [$start, $end] = array_pad(explode('-', $slot), 2, null);
                $q->whereHas('timeSlot', function ($q2) use ($start, $end) {
                    if ($start) { $q2->whereRaw("TIME_FORMAT(start_time, '%H:%i') = ?", [$start]); }
                    if ($end) { $q2->whereRaw("TIME_FORMAT(end_time, '%H:%i') = ?", [$end]); }
                });
            })
            ->orderByDesc('created_at');

        $bookings = $bookingsQuery->get();
        // Group bookings: nếu booking_group là null, mỗi booking là một group riêng
        $bookingGroups = $bookings->groupBy(function ($item) {
            return $item->booking_group ?? 'individual_' . $item->id;
        });

        // Options for filters
        $allUserBookings = \App\Models\BookingSlot::with(['device', 'lab', 'timeSlot'])
            ->where('email', $customer->email)
            ->get();
        $labs = $allUserBookings->map(function($b){ return optional(optional($b->device)->lab); })
            ->filter(function($lab){ return $lab && $lab->id; })
            ->unique('id')->values();
        $devices = $allUserBookings->map(function($b){ return optional($b->device); })
            ->filter(function($d){ return $d && $d->id; })
            ->unique('id')->values();
        $timeRanges = $allUserBookings->map(function($b){
                $start = optional($b->timeSlot)->start_time ? \Carbon\Carbon::parse($b->timeSlot->start_time)->format('H:i') : null;
                $end = optional($b->timeSlot)->end_time ? \Carbon\Carbon::parse($b->timeSlot->end_time)->format('H:i') : null;
                return $start && $end ? "$start-$end" : null;
            })->filter()->unique()->values();

        $system = config('apps.general');
        return view('frontend.order.my-order', [
            'bookingGroups' => $bookingGroups,
            'system' => $system,
            'filters' => [
                'q' => $keyword,
                'status' => $status,
                'device_id' => $deviceId,
                'date' => $date,
                'slot' => $slot,
            ],
            'devices' => $devices,
            'timeRanges' => $timeRanges,
        ]);
    }

    // Xem chi tiết lịch đặt
    public function bookingDetail($id) {
        if (!Auth::guard('customer')->check()) {
            return redirect('/');
        }
        $customer = Auth::guard('customer')->user();
        $booking = \App\Models\BookingSlot::with(['device', 'lab.location', 'timeSlot'])
            ->where('id', $id)
            ->where('email', $customer->email)
            ->firstOrFail();
        $system = config('apps.general');
        return view('frontend.order.booking-detail', [
            'booking' => $booking,
            'system' => $system,
        ]);
    }

    /**
     * Trang hỗ trợ đơn hàng - cho phép khách hàng chọn đơn hàng để chat với admin
     */
    public function orderSupport(Request $request)
    {
        if (!Auth::guard('customer')->check()) {
            return redirect()->route('fe.auth.login.template')->with('error', 'Vui lòng đăng nhập để sử dụng tính năng này');
        }

        $customer_id = Auth::guard('customer')->id();

        // Lấy danh sách đơn hàng của khách hàng
        $orders = Order::where('customer_id', $customer_id)
            ->whereNull('deleted_at')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get(['id', 'code', 'created_at', 'confirm', 'payment', 'delivery']);

        $system = config('apps.general');
        
        return view('frontend.order.order-support', [
            'orders' => $orders,
            'system' => $system,
        ]);
    }

    /**
     * Lấy danh sách email CC theo nhóm sản phẩm trong đơn hàng
     * Giống logic trong Backend\OrderController
     */
    private function getOrderEmailCCByProductGroups($order)
    {
        $system = config('apps.general');
        
        $groups = $this->getProductGroupsFromOrder($order);
        $ccConfig = $system['order_email_cc_by_group'] ?? [];
        
        $ccEmails = [];
        
        foreach ($groups as $group) {
            if (isset($ccConfig[$group]) && filter_var($ccConfig[$group], FILTER_VALIDATE_EMAIL)) {
                $email = $ccConfig[$group];
                if (!in_array($email, $ccEmails)) {
                    $ccEmails[] = $email;
                }
            }
        }
        
        Log::info('CC emails cho mail hủy/phục hồi (Frontend)', [
            'order_id' => $order->id,
            'groups' => $groups,
            'cc_emails' => $ccEmails
        ]);
        
        return $ccEmails;
    }

    /**
     * Xác định nhóm sản phẩm từ đơn hàng
     * Giống logic trong Backend\OrderController
     */
    private function getProductGroupsFromOrder($order)
    {
        $groups = [];
        
        // 1. Parse từ po_codes nếu có
        if (!empty($order->po_codes)) {
            $poCodes = $order->po_codes;
            
            // Nếu po_codes là string, parse nó thành array
            if (is_string($poCodes)) {
                $poCodes = json_decode($poCodes, true) ?: [];
            }
            
            if (is_array($poCodes)) {
                foreach ($poCodes as $poCode) {
                    if (is_string($poCode) && preg_match('/^([A-Z]+)-PO#/', $poCode, $matches)) {
                        $group = $matches[1];
                        if (!in_array($group, $groups)) {
                            $groups[] = $group;
                        }
                    }
                }
            }
        }
        
        // 2. Parse từ product types nếu chưa có group từ po_codes
        if (empty($groups) && $order->products) {
            foreach ($order->products as $product) {
                $productType = $product->product_type ?? null;
                
                if ($productType === 'premium') {
                    if (!in_array('OLI', $groups)) {
                        $groups[] = 'OLI';
                    }
                } elseif ($productType === 'equipment') {
                    if (!in_array('IST', $groups)) {
                        $groups[] = 'IST';
                    }
                } elseif ($productType) {
                    $group = strtoupper(substr($productType, 0, 3));
                    if (!in_array($group, $groups)) {
                        $groups[] = $group;
                    }
                }
            }
        }
        
        return $groups;
    }

    /**
     * Download file Excel chi tiết oligo cho một sản phẩm trong đơn hàng
     * @param string $code Mã đơn hàng
     * @param int $productKey Index của sản phẩm trong đơn hàng
     * @return \Illuminate\Http\Response
     */
    public function downloadOligoExcel($code, $productKey)
    {
        if (!Auth::guard('customer')->check()) {
            abort(403, 'Bạn cần đăng nhập để tải file');
        }

        $customer_id = Auth::guard('customer')->id();

        // Lấy đơn hàng và kiểm tra quyền truy cập
        $order = $this->getOrderByOrderCode($code, $customer_id);

        if (!$order) {
            abort(404, 'Không tìm thấy đơn hàng');
        }

        // Tìm product theo key
        $products = $order->products;
        $productKey = (int)$productKey;
        
        if (!isset($products[$productKey])) {
            abort(404, 'Sản phẩm không tồn tại');
        }

        $product = $products[$productKey];
        $productPivot = $product->pivot;

        // Lấy option để kiểm tra oligo sequences
        $option = [];
        if (isset($productPivot->option) && is_string($productPivot->option)) {
            $option = json_decode($productPivot->option, true);
        } elseif (is_array($productPivot->option)) {
            $option = $productPivot->option;
        }

        if (!isset($option['oligo_sequences']) || !is_array($option['oligo_sequences']) || count($option['oligo_sequences']) === 0) {
            abort(404, 'Không có dữ liệu oligo cho sản phẩm này');
        }

        // Tìm PO code tương ứng với product này
        $poCode = null;
        $poIndex = null;
        
        if ($order->po_codes && is_array($order->po_codes)) {
            // Ưu tiên: tìm PO code theo index (productKey)
            if (isset($order->po_codes[$productKey]) && isset($order->po_codes[$productKey]['po_code'])) {
                $poCode = $order->po_codes[$productKey]['po_code'];
                $poIndex = $productKey;
            } else {
                // Fallback 1: tìm PO code từ product_type và product_id
                $productId = $productPivot->product_id ?? $product->id ?? null;
                foreach ($order->po_codes as $index => $po) {
                    $poProductType = $po['product_type'] ?? null;
                    $optionProductType = $option['product_type'] ?? null;
                    
                    // So sánh product_type
                    if ($poProductType && $optionProductType && 
                        strtolower($poProductType) === strtolower($optionProductType)) {
                        $poCode = $po['po_code'] ?? null;
                        $poIndex = $index;
                        break;
                    }
                }
                
                // Fallback 2: nếu vẫn chưa tìm thấy, lấy PO code đầu tiên có product_type là oligo
                if (!$poCode) {
                    foreach ($order->po_codes as $index => $po) {
                        $poProductType = strtolower($po['product_type'] ?? '');
                        $oligoTypes = ['oligo', 'premium', 'probe', 'endo_exo', 'single_fluor', 'genomic', 'hiod', 'long', 'osp', 'gspga'];
                        if (in_array($poProductType, $oligoTypes)) {
                            $poCode = $po['po_code'] ?? null;
                            $poIndex = $index;
                            break;
                        }
                    }
                }
            }
        } elseif ($order->po_code) {
            $poCode = $order->po_code;
        }

        if (!$poCode) {
            Log::warning('No PO code found for oligo download', [
                'order_id' => $order->id,
                'order_code' => $code,
                'product_key' => $productKey,
                'product_id' => $productPivot->product_id ?? null
            ]);
            abort(404, 'Không tìm thấy mã PO cho sản phẩm này');
        }

        try {
            // Tạo file Excel oligo
            $excelFile = \App\Http\Controllers\Backend\OrderController::generateOligoExcelXlsxByPOCode($order, $poCode);
            
            if (!$excelFile || !file_exists($excelFile)) {
                Log::error('Failed to generate oligo Excel file for download', [
                    'order_id' => $order->id,
                    'order_code' => $code,
                    'product_key' => $productKey,
                    'po_code' => $poCode
                ]);
                abort(500, 'Không thể tạo file Excel');
            }

            // Tạo tên file download
            $safePOCode = preg_replace('/[^a-zA-Z0-9_-]/', '_', $poCode);
            $filename = 'Oligo_' . $safePOCode . '_' . date('Y-m-d') . '.xlsx';

            // Trả về file để download
            return response()->download($excelFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            Log::error('Error downloading oligo Excel file', [
                'order_id' => $order->id,
                'order_code' => $code,
                'product_key' => $productKey,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            abort(500, 'Lỗi khi tạo file Excel: ' . $e->getMessage());
        }
    }
}

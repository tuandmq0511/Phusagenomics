<?php

namespace App\Http\Controllers\Frontend;
use Gloudemans\Shoppingcart\Facades\Cart;
use App\Http\Controllers\FrontendController;
use Illuminate\Http\Request;
use App\Services\CartService;
use App\Repositories\Interfaces\ProvinceRepositoryInterface  as ProvinceRepository;
use App\Repositories\Interfaces\PromotionRepositoryInterface  as PromotionRepository;
use App\Repositories\Interfaces\OrderRepositoryInterface  as OrderRepository;
use App\Http\Requests\StoreCartRequest;
// use Cart;
use App\Services\AccumulatedFundService;
use App\Services\PromotionalAccountService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class CartController extends FrontendController
{
  
    protected $provinceRepository;
    protected $promotionRepository;
    protected $orderRepository;
    protected $cartService;
    protected $accumulatedFundService;
    protected $promotionalAccountService;

    public function __construct(
        ProvinceRepository $provinceRepository,
        PromotionRepository $promotionRepository,
        OrderRepository $orderRepository,
        CartService $cartService,
        AccumulatedFundService $accumulatedFundService,
        PromotionalAccountService $promotionalAccountService,
    ){
       
        $this->provinceRepository = $provinceRepository;
        $this->promotionRepository = $promotionRepository;
        $this->orderRepository = $orderRepository;
        $this->cartService = $cartService;
        $this->accumulatedFundService = $accumulatedFundService;
        $this->promotionalAccountService = $promotionalAccountService;
        parent::__construct();
    }

    public function index(){
        // OPTIMIZATION: Cache provinces vì data ít thay đổi
        $provinces = Cache::remember('provinces_all_list', 3600, function() {
            return $this->provinceRepository->all();
        });
        $carts = Cart::instance('shopping')->content();
        
        // Kiểm tra giỏ hàng trống
        if ($carts->isEmpty()) {
            return redirect()->route('home.index')->with('error', __('messages.error.cart_empty'));
        }
        
        $carts = $this->cartService->remakeCart($carts);
        $cartCaculate = $this->cartService->cartAndPromotion();
        $cartPromotion = ['discount' => $cartCaculate['cartDiscount']];
        
        // Kiểm tra xem có sản phẩm nào bắt buộc giao hàng Express không
        $requireExpressDelivery = $this->cartService->hasRequireExpressDelivery();
        
        // Lấy danh sách phường/xã và thông tin nhóm khách hàng
        $wards = [];
        $customerGroup = null;
        $debtPaymentDays = 0;
        
        if (auth()->guard('customer')->check()) {
            $customer = auth()->guard('customer')->user();
            
            // Lấy danh sách phường/xã nếu customer có province_id
            if ($customer->province_id) {
                $wards = \App\Models\Ward::where('province_code', $customer->province_id)->get();
            }
            
            // Lấy thông tin nhóm khách hàng để kiểm soát phương thức thanh toán
            $customerGroup = $customer->customer_catalogues;
            $debtPaymentDays = $customerGroup ? $customerGroup->debt_payment_days : 0;
            // Kiểm tra xem customer có thuộc nhóm "TK Nội Bộ" không
            $isInternalGroup = $customerGroup && (stripos($customerGroup->name, 'TK Nội Bộ') !== false || stripos($customerGroup->name, 'nội bộ') !== false);
        } else {
            $isInternalGroup = false;
        }
        
        $seo = [
            'meta_title' => __('messages.meta.cart_page'),
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => write_url('gio-hang', TRUE, TRUE),
        ];
        $system = $this->system;
        $config = $this->config();
        $shippingFreeThreshold = (int) getSystemConfig('shipping_free_threshold', env('SHIPPING_FREE_THRESHOLD', 0));
        // Lấy phí ship từ system config, nếu chưa có thì trả về 0 (không fallback về env)
        $fee = getSystemConfig('shipping_mien_bac_standard', null);
        $shippingMienBacStandard = $fee !== null ? (int) $fee : 0;
        $fee = getSystemConfig('shipping_mien_bac_express', null);
        $shippingMienBacExpress = $fee !== null ? (int) $fee : 0;
        $fee = getSystemConfig('shipping_mien_trung_nam_standard', null);
        $shippingMienTrungNamStandard = $fee !== null ? (int) $fee : 0;
        $fee = getSystemConfig('shipping_mien_trung_nam_express', null);
        $shippingMienTrungNamExpress = $fee !== null ? (int) $fee : 0;
        
        // Tính giá trị min-max để hiển thị trong option giao hàng
        // Standard: min = Miền Trung/Nam, max = Miền Bắc
        $standardMin = $shippingMienTrungNamStandard;
        $standardMax = $shippingMienBacStandard;
        // Express: min = Miền Trung/Nam, max = Miền Bắc
        $expressMin = $shippingMienTrungNamExpress;
        $expressMax = $shippingMienBacExpress;
        
        // Format giá trị để hiển thị
        $standardDeliveryDesc = '';
        if ($standardMin == 0 && $standardMax == 0) {
            $standardDeliveryDesc = 'Miễn phí';
        } elseif ($standardMin == $standardMax) {
            $standardDeliveryDesc = number_format($standardMin) . 'đ';
        } else {
            $standardDeliveryDesc = number_format($standardMin) . 'đ - ' . number_format($standardMax) . 'đ';
        }
        
        $expressDeliveryDesc = '';
        if ($expressMin == 0 && $expressMax == 0) {
            $expressDeliveryDesc = 'Miễn phí, bảo quản lạnh';
        } elseif ($expressMin == $expressMax) {
            $expressDeliveryDesc = number_format($expressMin) . 'đ, bảo quản lạnh';
        } else {
            $expressDeliveryDesc = number_format($expressMin) . 'đ - ' . number_format($expressMax) . 'đ, bảo quản lạnh';
        }
        
        return view('frontend.cart.index', compact(
            'config',
            'seo',
            'system',
            'provinces',
            'shippingMienBacStandard',
            'shippingMienBacExpress',
            'shippingMienTrungNamStandard',
            'shippingMienTrungNamExpress',
            'standardDeliveryDesc',
            'expressDeliveryDesc',
            'wards',
            'carts',
            'cartCaculate',
            'cartPromotion',
            'customerGroup',
            'debtPaymentDays',
            'isInternalGroup',
            'shippingFreeThreshold',
            'requireExpressDelivery'
        ));
    }

    public function checkout(){
        // OPTIMIZATION: Cache provinces vì data ít thay đổi
        $provinces = Cache::remember('provinces_all_list', 3600, function() {
            return $this->provinceRepository->all();
        });
        $carts = Cart::instance('shopping')->content();
        
        // Log cart state for debugging
        Log::info('CartController::checkout() called', [
            'cart_count' => $carts->count(),
            'cart_empty' => $carts->isEmpty(),
            'has_errors' => session()->has('errors'),
            'old_input_keys' => array_keys(old()),
            'session_id' => session()->getId()
        ]);
        
        // Kiểm tra giỏ hàng trống
        if ($carts->isEmpty()) {
            Log::warning('Cart is empty in checkout, redirecting to home', [
                'referer' => request()->header('referer'),
                'session_id' => session()->getId()
            ]);
            return redirect()->route('home.index')->with('error', __('messages.error.cart_empty'));
        }
        
        $carts = $this->cartService->remakeCart($carts);
        $cartCaculate = $this->cartService->cartAndPromotion();
        $cartPromotion = ['discount' => $cartCaculate['cartDiscount']];
        
        // Kiểm tra xem có sản phẩm nào bắt buộc giao hàng Express không
        $requireExpressDelivery = $this->cartService->hasRequireExpressDelivery();
        
        // Lấy danh sách voucher khả dụng
        $availableVouchers = $this->promotionRepository->getAvailableVouchers();

        // Lấy thông tin nhóm khách hàng để kiểm soát phương thức thanh toán
        $customerGroup = null;
        $debtPaymentDays = 0;
        $isInternalGroup = false;
        $wards = [];
        $accumulatedFundBalance = 0;
        $promotionalAccountBalance = 0;
        
        if (auth()->guard('customer')->check()) {
            $customer = auth()->guard('customer')->user();
            $customerGroup = $customer->customer_catalogues;
            $debtPaymentDays = $customerGroup ? $customerGroup->debt_payment_days : 0;
            // Kiểm tra xem customer có thuộc nhóm "TK Nội Bộ" không
            $isInternalGroup = $customerGroup && (stripos($customerGroup->name, 'TK Nội Bộ') !== false || stripos($customerGroup->name, 'nội bộ') !== false);
            
            // Lấy danh sách phường/xã nếu customer có province_id
            // OPTIMIZATION: Cache wards theo province
            if ($customer->province_id) {
                $cacheKey = 'wards_province_' . $customer->province_id;
                $wards = Cache::remember($cacheKey, 3600, function() use ($customer) {
                    return \App\Models\Ward::where('province_code', $customer->province_id)->get();
                });
            }
            
            // Lấy số dư quỹ tích lũy
            $accumulatedFundBalance = $this->accumulatedFundService->getBalance($customer->id);
            
            // Lấy số dư TK Khuyến mãi
            $promotionalAccountBalance = $this->promotionalAccountService->getBalance($customer->id);
            
            // Kiểm tra xem customer có thuộc nhóm "TK Nội Bộ" không
            $isInternalGroup = $customerGroup && (stripos($customerGroup->name, 'TK Nội Bộ') !== false || stripos($customerGroup->name, 'nội bộ') !== false);
        } else {
            $isInternalGroup = false;
        }

        $seo = [
            'meta_title' => __('messages.meta.payment_page'),
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => write_url('thanh-toan', TRUE, TRUE),
        ];
        $system = $this->system;
        $config = $this->config();
        $shippingFreeThreshold = (int) getSystemConfig('shipping_free_threshold', env('SHIPPING_FREE_THRESHOLD', 0));
        // Lấy phí ship từ system config, nếu chưa có thì trả về 0 (không fallback về env)
        $fee = getSystemConfig('shipping_mien_bac_standard', null);
        $shippingMienBacStandard = $fee !== null ? (int) $fee : 0;
        $fee = getSystemConfig('shipping_mien_bac_express', null);
        $shippingMienBacExpress = $fee !== null ? (int) $fee : 0;
        $fee = getSystemConfig('shipping_mien_trung_nam_standard', null);
        $shippingMienTrungNamStandard = $fee !== null ? (int) $fee : 0;
        $fee = getSystemConfig('shipping_mien_trung_nam_express', null);
        $shippingMienTrungNamExpress = $fee !== null ? (int) $fee : 0;
        return view('frontend.cart.index', compact(
            'config',
            'seo',
            'system',
            'provinces',
            'wards',
            'carts',
            'cartPromotion',
            'cartCaculate',
            'availableVouchers',
            'customerGroup',
            'debtPaymentDays',
            'isInternalGroup',
            'accumulatedFundBalance',
            'promotionalAccountBalance',
            'shippingFreeThreshold',
            'shippingMienBacStandard',
            'shippingMienBacExpress',
            'shippingMienTrungNamStandard',
            'shippingMienTrungNamExpress',
            'requireExpressDelivery'
        ));
        
    }

    public function store(StoreCartRequest $request){
        try {
            // Kiểm tra giỏ hàng trống
            $carts = Cart::instance('shopping')->content();
            if ($carts->isEmpty()) {
                return redirect()->route('home.index')->with('error', __('messages.error.cart_empty'));
            }

            $system = $this->system;
            
            // Kiểm tra phương thức thanh toán
            if ($request->input('method') === 'online') {
                // Thanh toán online: TẠO ORDER và TỰ ĐỘNG XÁC NHẬN THANH TOÁN
                // Order có status = 'pending', payment = 'unpaid' ban đầu, sau đó tự động xác nhận
                
                $order = $this->cartService->order($request, $system);
                
                if($order['flag']){
                    // ✅ Tự động xử lý thanh toán: xác nhận, gửi email, xóa giỏ hàng
                    $processed = $this->autoProcessPayment($order['order'], $system);
                    
                    // Lưu order ID vào session để hiển thị trên trang payment
                    session()->put('pending_payment_order_id', $order['order']->id);
                    
                    // Redirect đến trang payment (đã tự động xác nhận thanh toán)
                    return redirect()->route('cart.payment');
                }
                
                // Hiển thị lỗi chi tiết nếu có
                $errorMessage = isset($order['error']) ? $order['error'] : __('messages.error.order');
                return redirect()->route('cart.checkout')->with('error', $errorMessage)->withInput();
            }
            
            // Các phương thức thanh toán khác: Tạo order ngay
            $order = $this->cartService->order($request, $system);
            if($order['flag']){
                return redirect()->route('cart.success', ['code' => $order['order']->code])->with('success', __('messages.success.order'));
            }
            // Hiển thị lỗi chi tiết nếu có
            $errorMessage = isset($order['error']) ? $order['error'] : __('messages.error.order');
            return redirect()->route('cart.checkout')->with('error', $errorMessage)->withInput();
        } catch (\Illuminate\Session\TokenMismatchException $e) {
            return redirect()->route('cart.checkout')->with('csrf_error', true);
        } catch (\Exception $e) {
            Log::error('Cart store error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            // Hiển thị lỗi cụ thể thay vì redirect
            $errorMessage = 'Có lỗi xảy ra khi xử lý đơn hàng: ' . $e->getMessage();
            return redirect()->route('cart.checkout')->with('error', $errorMessage);
        }
    }

    public function success($code){
        $conditions = [['code', '=', $code]];

        // Nếu đã đăng nhập, chỉ xem đơn của chính mình (chống IDOR)
        if (\Illuminate\Support\Facades\Auth::guard('customer')->check()) {
            $conditions[] = ['customer_id', '=', \Illuminate\Support\Facades\Auth::guard('customer')->id()];
        }

        $order = $this->orderRepository->findByCondition($conditions, false, ['products']);

        if (!$order) {
            abort(404);
        }

        $seo = [
            'meta_title' => __('messages.meta.payment_success'),
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => write_url('cart/success', TRUE, TRUE),
        ];
        $system = $this->system;
        $config = $this->config();
        return view('frontend.cart.success', compact(
            'config',
            'seo',
            'system',
            'order'
        ));
    }

    public function payment(){
        // Lấy order ID từ session
        $orderId = session('pending_payment_order_id');
        
        if (!$orderId) {
            // Tránh redirect qua checkout (có thể phát sinh thêm thông báo "giỏ hàng trống")
            return redirect()->route('home.index')->with('error', 'Không tìm thấy đơn hàng. Vui lòng đặt hàng lại.');
        }
        
        // Load order từ database
        $order = $this->orderRepository->findById($orderId);
        
        if (!$order) {
            session()->forget('pending_payment_order_id');
            // Tránh redirect qua checkout để không hiển thị lỗi kép
            return redirect()->route('home.index')->with('error', 'Đơn hàng không tồn tại.');
        }
        
        // Nếu đơn hàng đã được xác nhận thanh toán (webhook hoặc admin thủ công), redirect đến success page
        if ($order->payment === 'paid') {
            Log::info('Payment page: Order already paid, redirecting to success', [
                'order_id' => $order->id,
                'order_code' => $order->code,
            ]);
            
            session()->forget('pending_payment_order_id');
            
            return redirect()->route('cart.success', ['code' => $order->code])->with('success', __('messages.success.order'));
        }
        
        // Load relationship products
        $order->load('products');
        
        // Lấy thông tin từ order đã tạo - Sử dụng ID thay vì code
        $orderCode = $order->id; // ID của order
        
        // Kiểm tra xem có giao hàng tới địa chỉ khác không
        $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
        $hasDifferentShipping = isset($notes['different_shipping_address']) && $notes['different_shipping_address'] === true;
        
        // Thông tin người đặt hàng (thanh toán) và người nhận hàng
        $paymentInfo = [];
        $shippingInfo = [];
        
        if ($hasDifferentShipping && isset($notes['payment_info']) && isset($notes['shipping_info'])) {
            // Layout 2 cột: có thông tin thanh toán và giao hàng riêng biệt
            $paymentInfo = [
                'fullname' => $notes['payment_info']['fullname'] ?? '',
                'email' => $notes['payment_info']['email'] ?? '',
                'phone' => $notes['payment_info']['phone'] ?? '',
                'address' => $notes['payment_info']['address'] ?? '',
                'company' => $notes['payment_info']['company'] ?? '',
                'province' => $notes['payment_info']['province_id'] ?? '',
                'ward' => $notes['payment_info']['ward_id'] ?? '',
                'province_name' => $notes['payment_info']['province_name'] ?? '',
                'ward_name' => $notes['payment_info']['ward_name'] ?? '',
            ];
            
            $shippingInfo = [
                'fullname' => $notes['shipping_info']['fullname'] ?? '',
                'email' => $notes['shipping_info']['email'] ?? '',
                'phone' => $notes['shipping_info']['phone'] ?? '',
                'address' => $notes['shipping_info']['address'] ?? '',
                'company' => $notes['shipping_info']['company'] ?? '',
                'province' => $notes['shipping_info']['province_id'] ?? '',
                'ward' => $notes['shipping_info']['ward_id'] ?? '',
                'province_name' => $notes['shipping_info']['province_name'] ?? '',
                'ward_name' => $notes['shipping_info']['ward_name'] ?? '',
            ];
        } else {
            // Layout 1 cột: chỉ có thông tin giao hàng (từ các field chính của order)
            $shippingInfo = [
                'fullname' => $order->fullname,
                'email' => $order->email,
                'phone' => $order->phone,
                'address' => $order->address,
                'company' => $order->company ?? '',
                'province' => $order->province_id,
                'district' => $order->district_id,
                'ward' => $order->ward_id,
                'description' => $order->description,
            ];
            
            // Load thông tin địa chỉ đầy đủ cho shipping
            if (!empty($shippingInfo['province'])) {
                $province = $this->provinceRepository->findById($shippingInfo['province']);
                $shippingInfo['province_name'] = $province->name ?? '';
            }
            if (!empty($shippingInfo['district'])) {
                $district = \App\Models\District::find($shippingInfo['district']);
                $shippingInfo['district_name'] = $district?->name ?? '';
            }
            if (!empty($shippingInfo['ward'])) {
                $ward = \App\Models\Ward::find($shippingInfo['ward']);
                $shippingInfo['ward_name'] = $ward?->name ?? '';
            }
        }
        
        // ✅ Lấy ghi chú thêm từ order (luôn có cho cả 2 layout)
        $orderDescription = $order->description ?? '';
        
        // Giữ lại biến $customerInfo để tương thích với code cũ (trỏ đến shippingInfo)
        $customerInfo = $shippingInfo;
        
        // Lấy cart items từ order products
        $cartItems = [];
        foreach ($order->products as $product) {
            $options = is_string($product->pivot->option) ? json_decode($product->pivot->option, true) : $product->pivot->option;
            $cartItems[] = (object)[
                'name' => $product->pivot->name,
                'qty' => $product->pivot->qty,
                'price' => $product->pivot->price,
                'priceOriginal' => $product->pivot->priceOriginal ?? $product->pivot->price,
                'subtotal' => $product->pivot->price * $product->pivot->qty,
                'options' => $options ?? [],
            ];
        }
        
        // Thông tin đơn hàng từ order đã tạo - Sử dụng ID thay vì code
        $orderInfo = [
            'code' => $order->id, // Sử dụng ID thay vì code (hiển thị ID thay vì code trong DB)
            'created_at' => $order->created_at->format('d/m/Y H:i'),
            'method' => $order->method,
            'method_name' => $this->getPaymentMethodName($order->method),
        ];
        
        // Debug: Log để kiểm tra giá trị
        Log::info('Payment page - Order info', [
            'order_id' => $order->id,
            'order_code_db' => $order->code, // Code trong DB
            'orderInfo_code' => $orderInfo['code'], // Code hiển thị (phải = ID)
        ]);
        
        // Thông tin khuyến mãi/voucher từ order
        $promotionData = is_string($order->promotion) ? json_decode($order->promotion, true) : $order->promotion;
        $promotionData = $promotionData ?? [];
        $promotionInfo = [
            'code' => $promotionData['code'] ?? null,
            'name' => $promotionData['name'] ?? null,
            'discount' => $promotionData['discount'] ?? 0,
        ];
        
        // Nội dung chuyển khoản: "[Tên] thanh toán đơn hàng #ĐH[ID]"
        $transferContent = $customerInfo['fullname'] . ' thanh toan don hang #ĐH' . $order->id;
        
        $seo = [
            'meta_title' => 'Thanh toán đơn hàng #' . $order->id,
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => write_url('cart/payment', TRUE, TRUE),
        ];
        $system = $this->system;
        $config = $this->config();
        
        // Tính toán từ order cart
        $cartData = is_string($order->cart) ? json_decode($order->cart, true) : $order->cart;
        $cartData = $cartData ?? [];
        $cartTotal = $cartData['cartTotal'] ?? 0;
        $discount = $promotionData['discount'] ?? 0;
        // ✅ Lấy shipping fee từ order (đã được tính khi tạo order)
        $shippingFee = (float) ($order->shipping ?? 0);
        
        // ✅ Giá sản phẩm đã bao gồm VAT, không cần tính VAT thêm
        $subtotalAfterDiscount = max($cartTotal - $discount, 0);
        $vatAmount = 0;
        $vatRate = 0;
        
        // ✅ Tính tổng tiền: cartTotal - discount + shipping (giá đã bao gồm VAT)
        $totalAmount = max($subtotalAfterDiscount + $shippingFee, 0);

        // Thông tin VAT nếu khách đã yêu cầu xuất hóa đơn
        $vatInfo = [
            'required' => (bool) ($order->vat_invoice ?? false),
            'company_name' => $order->tax_company_name,
            'tax_code' => $order->tax_code,
            'address' => $order->tax_address,
            'deadline' => $order->vat_invoice_deadline ? $order->vat_invoice_deadline->format('d/m/Y') : null,
        ];
        
        return view('frontend.cart.payment', compact(
            'config',
            'seo',
            'system',
            'order',
            'orderCode',
            'cartTotal',
            'discount',
            'shippingFee',
            'vatAmount',
            'vatRate',
            'totalAmount',
            'customerInfo',
            'paymentInfo',
            'shippingInfo',
            'hasDifferentShipping',
            'cartItems',
            'orderInfo',
            'promotionInfo',
            'transferContent',
            'vatInfo',
            'orderDescription'
        ));
    }
    
    /**
     * AJAX: Kiểm tra trạng thái thanh toán để polling từ trang payment.
     * Chỉ cho phép kiểm tra đơn hàng đang trong session của người dùng hiện tại.
     */
    public function checkPaymentStatus($orderId) {
        $sessionOrderId = session('pending_payment_order_id');

        if ((int) $sessionOrderId !== (int) $orderId) {
            return response()->json(['confirmed' => false]);
        }

        $order = $this->orderRepository->findById($orderId);

        if (!$order) {
            return response()->json(['confirmed' => false]);
        }

        // Kiểm tra payment = 'paid' (set bởi cả SePay webhook lẫn admin xác nhận thủ công)
        if ($order->payment === 'paid') {
            session()->forget('pending_payment_order_id');
            return response()->json([
                'confirmed' => true,
                'redirect_url' => route('cart.success', ['code' => $order->code]),
            ]);
        }

        return response()->json(['confirmed' => false]);
    }

    public function processPayment(Request $request){
        // ✅ Đảm bảo response luôn là JSON
        try {
            // ✅ Kiểm tra session hoạt động
            if (!session()->isStarted()) {
                session()->start();
            }
            
            // ✅ Log request để debug
            Log::info('Process payment request received', [
                'session_id' => session()->getId(),
                'has_session_order_id' => session()->has('pending_payment_order_id'),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'method' => $request->method(),
                'url' => $request->fullUrl()
            ]);
            
            // Lấy order ID từ session
            $orderId = session('pending_payment_order_id');
            
            if (!$orderId) {
                Log::warning('Process payment: No order ID in session', [
                    'session_id' => session()->getId(),
                    'all_session_keys' => array_keys(session()->all())
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng. Vui lòng đặt hàng lại.'
                ], 200);
            }
            
            // ✅ Log order ID để debug
            Log::info('Process payment: Order ID found', ['order_id' => $orderId]);
            
            // Load order
            try {
                $order = $this->orderRepository->findById($orderId);
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
                Log::warning('Process payment: Order not found (ModelNotFoundException)', [
                    'order_id' => $orderId,
                    'error' => $e->getMessage()
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không tồn tại.'
                ], 200);
            } catch (\Exception $dbError) {
                Log::error('Process payment: Database error when loading order', [
                    'order_id' => $orderId,
                    'error' => $dbError->getMessage(),
                    'file' => $dbError->getFile(),
                    'line' => $dbError->getLine(),
                    'trace' => $dbError->getTraceAsString()
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Lỗi kết nối database. Vui lòng thử lại sau.'
                ], 200);
            }
            
            if (!$order) {
                Log::warning('Process payment: Order not found', ['order_id' => $orderId]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không tồn tại.'
                ], 200);
            }
            
            // Kiểm tra xem đơn hàng đã được xác nhận thanh toán chưa (tránh duplicate request)
            if ($order->payment_confirmed_at) {
                Log::warning('Process payment: Order already confirmed', [
                    'order_id' => $order->id,
                    'order_code' => $order->code,
                    'confirmed_at' => $order->payment_confirmed_at
                ]);
                
                // Vẫn trả về success và redirect để user không bị stuck
                return response()->json([
                    'success' => true,
                    'message' => 'Đơn hàng đã được xác nhận thanh toán trước đó.',
                    'redirect' => route('cart.success', ['code' => $order->code])
                ], 200);
            }
            
            // Lưu thông tin user đã confirm vào notes (KHÔNG thay đổi payment)
            try {
                $logs = $order->notes ? (is_array($order->notes) ? $order->notes : json_decode($order->notes, true)) : [];
                if (!is_array($logs)) {
                    $logs = [];
                }
                $logs[] = [
                    'type' => 'user_payment_confirmation',
                    'message' => 'Khách hàng xác nhận đã chuyển khoản',
                    'confirmed_at' => now()->format('d/m/Y H:i:s'),
                    'ip' => $request->ip()
                ];
                
                $this->orderRepository->update($order->id, [
                    'payment_confirmed_at' => now(), // Timestamp khi user confirm (để tracking)
                    'payment_method_detail' => 'bank_transfer', // Chi tiết phương thức
                    'notes' => $logs // Lưu vào notes thay vì thay đổi payment
                ]);
            } catch (\Exception $updateError) {
                Log::error('Process payment: Error updating order', [
                    'order_id' => $order->id,
                    'error' => $updateError->getMessage(),
                    'trace' => $updateError->getTraceAsString()
                ]);
                // Tiếp tục xử lý, không throw exception
            }
            
            Log::info('User confirmed payment', [
                'order_id' => $order->id,
                'order_code' => $order->code,
                'confirmed_at' => now()
            ]);
            
            // ✅ OrderMail đã được gửi khi tạo đơn hàng (online payment)
            // Không cần gửi lại ở đây
            Log::info('OrderMail already sent when order was created (online payment)', [
                'order_id' => $order->id,
                'order_code' => $order->code
            ]);
            
            // Order đã được tạo và user đã confirm, giờ chỉ cần:
            // 1. Cập nhật used_count cho voucher nếu có (vì online payment chưa increment khi tạo order)
            try {
                $appliedVoucher = session('applied_voucher');
                if ($appliedVoucher && isset($appliedVoucher['id'])) {
                    $voucher = $this->promotionRepository->findById($appliedVoucher['id']);
                    if ($voucher && $voucher->method === 'voucher') {
                        $voucher->increment('used_count');
                        Log::info('Voucher used_count incremented after payment confirmation', [
                            'voucher_id' => $voucher->id,
                            'voucher_code' => $voucher->code,
                            'order_id' => $order->id
                        ]);
                    }
                }
            } catch (\Exception $voucherError) {
                Log::warning('Process payment: Error updating voucher usage', [
                    'error' => $voucherError->getMessage()
                ]);
                // Tiếp tục xử lý, không throw exception
            }
            
            // 2. Xóa các sản phẩm đã chọn khỏi giỏ hàng (giỏ hàng được giữ từ khi tạo order cho online payment)
            try {
                // ✅ Lấy danh sách rowIds được chọn từ order cart data
                $selectedRowIds = [];
                if ($order->cart && is_array($order->cart) && isset($order->cart['selectedRowIds'])) {
                    $selectedRowIds = $order->cart['selectedRowIds'];
                }
                
                // ✅ Chỉ xóa các sản phẩm đã được chọn, không xóa toàn bộ giỏ hàng
                if (!empty($selectedRowIds)) {
                    foreach ($selectedRowIds as $rowId) {
                        try {
                            // Xóa mã PO khỏi session trước khi xóa sản phẩm
                            $productKey = 'po_code_' . $rowId;
                            session()->forget($productKey);
                            
                            Cart::instance('shopping')->remove($rowId);
                        } catch (\Exception $e) {
                            Log::warning('Failed to remove cart item after payment confirmation', [
                                'rowId' => $rowId,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                    Log::info('Selected cart items removed after payment confirmation', [
                        'order_id' => $order->id,
                        'removed_count' => count($selectedRowIds),
                        'removed_rowIds' => $selectedRowIds
                    ]);
                } else {
                    // Nếu không có selectedRowIds, xóa toàn bộ giỏ hàng (fallback)
                    Cart::instance('shopping')->destroy();
                    Log::info('Cart destroyed (no selected items) after payment confirmation', [
                        'order_id' => $order->id
                    ]);
                }
                
                if ($order->customer_id) {
                    $this->cartService->persistCartForCustomerId($order->customer_id);
                }
            } catch (\Exception $cartError) {
                Log::warning('Process payment: Error clearing cart', [
                    'error' => $cartError->getMessage()
                ]);
                // Tiếp tục xử lý, không throw exception
            }
            
            // 3. Xóa voucher đã áp dụng khỏi session
            try {
                session()->forget('applied_voucher');
            } catch (\Exception $sessionError) {
                Log::warning('Process payment: Error clearing voucher session', [
                    'error' => $sessionError->getMessage()
                ]);
            }
            
            // 4. Xóa session order ID
            try {
                session()->forget('pending_payment_order_id');
            } catch (\Exception $sessionError) {
                Log::warning('Process payment: Error clearing order session', [
                    'error' => $sessionError->getMessage()
                ]);
            }
            
            // 5. Redirect đến success page
            try {
                $redirectUrl = route('cart.success', ['code' => $order->code]);
                
                Log::info('Process payment: Success', [
                    'order_id' => $order->id,
                    'order_code' => $order->code,
                    'redirect_url' => $redirectUrl
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Xác nhận thanh toán thành công',
                    'redirect' => $redirectUrl
                ], 200);
            } catch (\Exception $routeError) {
                Log::error('Process payment: Error generating route', [
                    'error' => $routeError->getMessage(),
                    'order_code' => $order->code ?? 'unknown'
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Xác nhận thanh toán thành công',
                    'redirect' => url('/cart/' . ($order->code ?? '') . '/success')
                ], 200);
            }
            
        } catch (\Illuminate\Database\QueryException $e) {
            // ✅ Xử lý riêng cho database query errors
            Log::error('Process payment: Database query error', [
                'message' => $e->getMessage(),
                'sql' => $e->getSql() ?? 'N/A',
                'bindings' => $e->getBindings() ?? [],
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'session_id' => session()->getId()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi kết nối database. Vui lòng thử lại sau.'
            ], 200);
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // ✅ Xử lý riêng cho model not found
            Log::warning('Process payment: Model not found', [
                'message' => $e->getMessage(),
                'model' => $e->getModel() ?? 'Unknown',
                'ids' => $e->getIds() ?? []
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không tồn tại. Vui lòng thử lại.'
            ], 200);
            
        } catch (\Exception $e) {
            // ✅ Log chi tiết hơn cho tất cả các exception khác
            Log::error('Process payment: Unexpected error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'session_id' => session()->getId(),
                'request_data' => $request->all(),
                'exception_class' => get_class($e)
            ]);
            
            // ✅ Đảm bảo luôn trả về JSON, không hiển thị chi tiết lỗi cho user
            $errorMessage = 'Có lỗi xảy ra. Vui lòng thử lại.';
            
            // Chỉ hiển thị chi tiết lỗi nếu APP_DEBUG = true (development)
            if (config('app.debug')) {
                $errorMessage .= ' (' . $e->getMessage() . ')';
            }
            
            return response()->json([
                'success' => false,
                'message' => $errorMessage
            ], 200);
        }
    }
    
    public function cancelPayment(Request $request){
        try {
            // Lấy order ID từ session
            $orderId = session('pending_payment_order_id');
            
            if (!$orderId) {
                return response()->json([
                    'success' => true,
                    'message' => 'Không tìm thấy thông tin đơn hàng.',
                    'redirect' => route('cart.checkout')
                ]);
            }
            
            // Load order từ database
            $order = $this->orderRepository->findById($orderId);
            
            if (!$order) {
                session()->forget('pending_payment_order_id');
                return response()->json([
                    'success' => true,
                    'message' => 'Đơn hàng không tồn tại.',
                    'redirect' => route('cart.checkout')
                ]);
            }
            
            // Nếu đơn hàng đã được xác nhận thanh toán, không cho phép hủy
            if ($order->payment_confirmed_at) {
                Log::info('Cancel payment: Order already confirmed, cannot cancel', [
                    'order_id' => $order->id,
                    'order_code' => $order->code,
                    'confirmed_at' => $order->payment_confirmed_at
                ]);
                
                session()->forget('pending_payment_order_id');
                
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng đã được xác nhận thanh toán, không thể hủy.',
                    'redirect' => route('cart.success', ['code' => $order->code])
                ]);
            }
            
            // Xử lý hủy đơn hàng
            // Đánh dấu đơn hàng là hủy (thay vì xóa) để admin có thể thấy
            $logs = $order->notes ?? [];
            if(!is_array($logs)){
                $logs = $logs ? json_decode($logs, true) : [];
            }
            if (!is_array($logs)) {
                $logs = [];
            }
            
            $logs[] = [
                'type' => 'cancel',
                'reason' => 'Khách hàng hủy thanh toán',
                'by' => 'customer',
                'date' => now()->format('d/m/Y H:i:s'),
                'is_payment_cancellation' => true
            ];
            
            // Đánh dấu đơn hàng là hủy
            $this->orderRepository->update($orderId, [
                'confirm' => 'cancle',
                'payment' => 'cancelled',
                'notes' => $logs
            ]);
            
            Log::info('Order cancelled by customer', [
                'order_id' => $order->id,
                'order_code' => $order->code
            ]);
            
            // Xóa session
            session()->forget('pending_payment_order_id');
            
            // GIỮ NGUYÊN giỏ hàng và voucher trong session để user có thể đặt lại
            return response()->json([
                'success' => true,
                'message' => 'Đã hủy thanh toán. Giỏ hàng của bạn được giữ nguyên.',
                'redirect' => route('cart.checkout')
            ]);
            
        } catch (\Exception $e) {
            Log::error('Cancel payment error: ' . $e->getMessage());
            
            return response()->json([
                'success' => true, // Vẫn redirect về checkout dù có lỗi
                'message' => 'Đã hủy thanh toán.',
                'redirect' => route('cart.checkout')
            ]);
        }
    }

    /**
     * Tự động xử lý thanh toán: xác nhận đơn hàng, gửi email, xóa giỏ hàng
     * @param \App\Models\Order $order
     * @param array $system
     * @return array ['success' => bool, 'error' => string|null]
     */
    private function autoProcessPayment($order, $system){
        try {
            // Kiểm tra xem đơn hàng đã được xác nhận thanh toán chưa
            if ($order->payment_confirmed_at) {
                Log::info('Auto process payment: Order already confirmed', [
                    'order_id' => $order->id,
                    'order_code' => $order->code,
                    'confirmed_at' => $order->payment_confirmed_at
                ]);
                return ['success' => true];
            }
            
            // Lưu thông tin xác nhận thanh toán vào notes
            $logs = $order->notes ? (is_array($order->notes) ? $order->notes : json_decode($order->notes, true)) : [];
            if (!is_array($logs)) {
                $logs = [];
            }
            $logs[] = [
                'type' => 'user_payment_confirmation',
                'message' => 'Tự động xác nhận thanh toán khi đặt hàng',
                'confirmed_at' => now()->format('d/m/Y H:i:s'),
                'ip' => request()->ip()
            ];
            
            $this->orderRepository->update($order->id, [
                'payment_confirmed_at' => now(),
                'payment_method_detail' => 'bank_transfer',
                'notes' => $logs
            ]);
            
            Log::info('Auto process payment: Order confirmed', [
                'order_id' => $order->id,
                'order_code' => $order->code,
                'confirmed_at' => now()
            ]);
            
            // ✅ OrderMail đã được gửi khi tạo đơn hàng (online payment)
            // Không cần gửi lại ở đây
            Log::info('OrderMail already sent when order was created (auto process payment)', [
                'order_id' => $order->id,
                'order_code' => $order->code
            ]);
            
            // Cập nhật used_count cho voucher nếu có
            try {
                $appliedVoucher = session('applied_voucher');
                if ($appliedVoucher && isset($appliedVoucher['id'])) {
                    $voucher = $this->promotionRepository->findById($appliedVoucher['id']);
                    if ($voucher && $voucher->method === 'voucher') {
                        $voucher->increment('used_count');
                        Log::info('Voucher used_count incremented after auto payment confirmation', [
                            'voucher_id' => $voucher->id,
                            'voucher_code' => $voucher->code,
                            'order_id' => $order->id
                        ]);
                    }
                }
            } catch (\Exception $voucherError) {
                Log::warning('Auto process payment: Error updating voucher usage', [
                    'error' => $voucherError->getMessage()
                ]);
            }
            
            // Xóa các sản phẩm đã chọn khỏi giỏ hàng
            try {
                // ✅ Lấy danh sách rowIds được chọn từ order cart data
                $selectedRowIds = [];
                if ($order->cart && is_array($order->cart) && isset($order->cart['selectedRowIds'])) {
                    $selectedRowIds = $order->cart['selectedRowIds'];
                }
                
                // ✅ Chỉ xóa các sản phẩm đã được chọn, không xóa toàn bộ giỏ hàng
                if (!empty($selectedRowIds)) {
                    foreach ($selectedRowIds as $rowId) {
                        try {
                            // Xóa mã PO khỏi session trước khi xóa sản phẩm
                            $productKey = 'po_code_' . $rowId;
                            session()->forget($productKey);
                            
                            Cart::instance('shopping')->remove($rowId);
                        } catch (\Exception $e) {
                            Log::warning('Failed to remove cart item after auto payment', [
                                'rowId' => $rowId,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                    Log::info('Selected cart items removed after auto payment', [
                        'order_id' => $order->id,
                        'removed_count' => count($selectedRowIds),
                        'removed_rowIds' => $selectedRowIds
                    ]);
                } else {
                    // Nếu không có selectedRowIds, xóa toàn bộ giỏ hàng (fallback)
                    Cart::instance('shopping')->destroy();
                    Log::info('Cart destroyed (no selected items) after auto payment', [
                        'order_id' => $order->id
                    ]);
                }
                
                if ($order->customer_id) {
                    $this->cartService->persistCartForCustomerId($order->customer_id);
                }
            } catch (\Exception $cartError) {
                Log::warning('Auto process payment: Error clearing cart', [
                    'error' => $cartError->getMessage()
                ]);
            }
            
            // Xóa voucher đã áp dụng khỏi session
            try {
                session()->forget('applied_voucher');
            } catch (\Exception $sessionError) {
                Log::warning('Auto process payment: Error clearing voucher session', [
                    'error' => $sessionError->getMessage()
                ]);
            }
            
            // Xóa session order ID
            try {
                session()->forget('pending_payment_order_id');
            } catch (\Exception $sessionError) {
                Log::warning('Auto process payment: Error clearing order session', [
                    'error' => $sessionError->getMessage()
                ]);
            }
            
            return ['success' => true];
            
        } catch (\Exception $e) {
            Log::error('Auto process payment error: ' . $e->getMessage(), [
                'order_id' => $order->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    private function getPaymentMethodName($method){
        $methods = [
            'online' => 'Thanh toán trực tuyến',
            'debt' => 'Thanh toán công nợ',
            'accumulated_fund' => 'Thanh toán bằng quỹ tích lũy',
            'promotional_account' => 'Thanh toán bằng tài khoản khuyến mại',
        ];
        return $methods[$method] ?? 'Chưa xác định';
    }
    
    /**
     * Lấy danh sách email CC cho mail xác nhận đặt hàng (OrderMail)
     * CC về Support@phusagenomics.com
     * @param array $system
     * @return array
     */
    private function getOrderConfirmationEmailCC($system){
        $ccString = $system['order_confirmation_email_cc'] ?? getSystemConfig('order_confirmation_email_cc', config('apps.general.order_confirmation_email_cc', 'Support@phusagenomics.com'));
        
        // Chuyển đổi chuỗi thành mảng (hỗ trợ nhiều email phân cách bởi dấu phẩy)
        $emails = array_map('trim', explode(',', $ccString));
        
        // Lọc bỏ các email rỗng và validate email
        $emails = array_filter($emails, function($email) {
            return !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL);
        });
        
        return array_values($emails);
    }
    
    /**
     * Lấy danh sách email CC cho email thanh toán thành công (OrderPaymentSuccessMail)
     * Chỉ lấy email CC theo nhóm sản phẩm trong đơn hàng
     * @param array $system
     * @param \App\Models\Order|null $order Đơn hàng để xác định nhóm sản phẩm
     * @return array
     */
    private function getOrderEmailCC($system, $order = null){
        $ccEmails = [];
        
        // Chỉ lấy email CC theo nhóm sản phẩm nếu có đơn hàng
        if ($order) {
            $groupEmails = $this->getOrderEmailCCByProductGroups($order, $system);
            $ccEmails = array_merge($ccEmails, $groupEmails);
        }
        
        // Lọc bỏ các email rỗng, validate email và loại bỏ trùng lặp
        $ccEmails = array_filter($ccEmails, function($email) {
            return !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL);
        });
        
        // Loại bỏ email trùng lặp
        $ccEmails = array_unique($ccEmails);
        
        // Nếu không có email hợp lệ, trả về mảng rỗng
        return array_values($ccEmails);
    }
    
    /**
     * Lấy danh sách email CC dựa trên nhóm sản phẩm trong đơn hàng
     * @param \App\Models\Order $order
     * @param array $system
     * @return array
     */
    private function getOrderEmailCCByProductGroups($order, $system){
        $ccEmails = [];
        
        // Lấy mapping email CC theo nhóm từ config
        $emailMapping = $system['order_email_cc_by_group'] ?? getSystemConfig('order_email_cc_by_group', config('apps.general.order_email_cc_by_group', []));
        
        // Nếu không có mapping, trả về mảng rỗng
        if (empty($emailMapping) || !is_array($emailMapping)) {
            return [];
        }
        
        // Lấy các nhóm sản phẩm từ đơn hàng
        $productGroups = $this->getProductGroupsFromOrder($order);
        
        // Lấy email CC cho từng nhóm
        foreach ($productGroups as $group) {
            $groupUpper = strtoupper($group);
            if (isset($emailMapping[$groupUpper]) && !empty($emailMapping[$groupUpper])) {
                $groupEmail = trim($emailMapping[$groupUpper]);
                // Hỗ trợ nhiều email phân cách bởi dấu phẩy
                $groupEmails = array_map('trim', explode(',', $groupEmail));
                $ccEmails = array_merge($ccEmails, $groupEmails);
            }
        }
        
        return $ccEmails;
    }
    
    /**
     * Lấy danh sách nhóm sản phẩm từ đơn hàng
     * @param \App\Models\Order $order
     * @return array Danh sách nhóm (OLI, BIO, SER, IST)
     */
    private function getProductGroupsFromOrder($order){
        $groups = [];
        
        // Map product_type sang nhóm (dùng chung cho tất cả các cách)
        $groupMap = [
            'OLIGO' => 'OLI',
            'OLI' => 'OLI',
            'PREMIUM' => 'OLI', // Premium là loại oligo
            'BIO' => 'BIO',
            'SERVICE' => 'SER',
            'SER' => 'SER',
            'EQUIPMENT' => 'IST',
            'IST' => 'IST',
        ];
        
        // ✅ Đảm bảo po_codes được decode đúng (nếu là string thì decode)
        $poCodes = $order->po_codes;
        if (is_string($poCodes)) {
            $poCodes = json_decode($poCodes, true);
        }
        
        // Cách 1: Lấy từ po_codes (ưu tiên)
        if ($poCodes && is_array($poCodes)) {
            foreach ($poCodes as $poData) {
                $group = null;
                
                // Thử lấy từ product_type
                if (isset($poData['product_type']) && !empty($poData['product_type'])) {
                    $productType = strtoupper(trim($poData['product_type']));
                    // Kiểm tra trực tiếp
                    if (in_array($productType, ['OLI', 'BIO', 'SER', 'IST'])) {
                        $group = $productType;
                    } elseif (isset($groupMap[$productType])) {
                        // Map qua groupMap
                        $group = $groupMap[$productType];
                    }
                }
                
                // Nếu chưa có group, thử parse từ po_code trong poData
                if (!$group && isset($poData['po_code']) && !empty($poData['po_code'])) {
                    if (preg_match('/^(OLI|BIO|SER|IST)-PO#/i', $poData['po_code'], $matches)) {
                        $group = strtoupper($matches[1]);
                    }
                }
                
                if ($group) {
                    $groups[] = $group;
                }
            }
        }
        
        // Cách 2: Parse từ po_code nếu không có po_codes
        if (empty($groups) && $order->po_code) {
            // Parse prefix từ PO code (ví dụ: IST-PO#02220-020226-009)
            if (preg_match('/^(OLI|BIO|SER|IST)-PO#/i', $order->po_code, $matches)) {
                $groups[] = strtoupper($matches[1]);
            }
        }
        
        // Cách 3: Parse từ products nếu vẫn chưa có
        if (empty($groups) && $order->products) {
            foreach ($order->products as $product) {
                $options = is_string($product->pivot->option) ? json_decode($product->pivot->option, true) : ($product->pivot->option ?? []);
                $productType = strtoupper($options['product_type'] ?? '');
                
                if (isset($groupMap[$productType])) {
                    $groups[] = $groupMap[$productType];
                }
                
                // Nếu vẫn chưa có, thử parse từ tên sản phẩm (có thể chứa PO code)
                if (!isset($groupMap[$productType])) {
                    $name = $product->pivot->name ?? '';
                    if (preg_match('/(OLI|BIO|SER|IST)-PO#/i', $name, $matches)) {
                        $groups[] = strtoupper($matches[1]);
                    }
                }
            }
        }
        
        // Loại bỏ trùng lặp
        return array_unique($groups);
    }
    
    public function applyVoucher(Request $request){
        try {
            $voucherCode = $request->input('voucher_code');
            
            if (!$voucherCode) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.voucher_code_required')
                ]);
            }

            // Kiểm tra voucher có tồn tại và còn hiệu lực không
            $voucher = $this->promotionRepository->findByCondition([
                ['code', '=', $voucherCode],
                ['publish', '=', 2],
                ['method', '=', 'voucher'],
                ['startDate', '<=', now()],
                ['endDate', '>=', now()]
            ], false);

            if (!$voucher) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.voucher_invalid_or_expired')
                ]);
            }

            // Kiểm tra số lần sử dụng
            if ($voucher->usage_limit && $voucher->used_count >= $voucher->usage_limit) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.voucher_usage_limit_reached')
                ]);
            }

            // Lưu voucher vào session
            session(['applied_voucher' => $voucher->toArray()]);

            return response()->json([
                'success' => true,
                'message' => __('messages.success.voucher_applied'),
                'voucher' => $voucher
            ]);

        } catch (\Exception $e) {
            Log::error('Apply voucher error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('messages.error.voucher_apply_error')
            ]);
        }
    }

    
    private function config(){
        return [
            'language' => $this->language,
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'js' => [
                'backend/library/location.js',
                'frontend/core/library/cart.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
            ]
        ];
    }
}

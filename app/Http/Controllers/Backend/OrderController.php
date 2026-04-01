<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;

use App\Services\Interfaces\OrderServiceInterface  as OrderService;
use App\Repositories\Interfaces\OrderRepositoryInterface as OrderRepository;
use App\Repositories\Interfaces\ProvinceRepositoryInterface as ProvinceRepository;
use App\Mail\OrderMail;
use App\Services\CartService;
use App\Helpers\OrderHelper;
use App\Http\Requests\StoreManualOrderRequest;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use App\Services\BaoGiaTemplateImportService;
use App\Services\BaoGiaTemplateExportService;
use App\Services\CustomerImportMatcher;
use App\Support\ExcelExportLocalizer;
use App\Models\PriceQuote;
use App\Models\Order;
use App\Models\OrderProductFile;
use App\Models\OligoSequence;
use App\Models\Product;
use Illuminate\Support\Str;


class OrderController extends Controller
{
    protected $orderService;
    protected $orderRepository;
    protected $provinceRepository;

    public function __construct(
        OrderService $orderService,
        OrderRepository $orderRepository,
        ProvinceRepository $provinceRepository,
    ){
        $this->orderService = $orderService;
        $this->orderRepository = $orderRepository;
        $this->provinceRepository = $provinceRepository;
    }

    public function index(Request $request){

        $this->authorize('modules', 'order.index');
        $orders = $this->orderService->paginate($request);

        $distributions = Cache::remember('distributions_active_list', 3600, function () {
            return \App\Models\Distribution::where('publish', 2)
                ->orderBy('name', 'ASC')
                ->get()
                ->map(fn ($d) => ['id' => $d->id, 'name' => $d->name]);
        });

        $config = [
            'js' => [
                'backend/library/order.js',
                'backend/js/plugins/switchery/switchery.js',
                'https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js',
                'backend/js/plugins/daterangepicker/daterangepicker.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/js/po-modal.js',
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'backend/css/plugins/daterangepicker/daterangepicker-bs3.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'Order'
        ];
        $config['seo'] = __('messages.order.index.title');
        $template = 'backend.order.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'orders',
            'distributions'
        ));
    }

    public function create(){
        $this->authorize('modules', 'order.index');
        
        // ✅ PERFORMANCE: Get provinces - cached for 1 hour (data ít thay đổi)
        $provinces = Cache::remember('provinces_all_list', 3600, function() {
            return $this->provinceRepository->all();
        });
        
        // ✅ PERFORMANCE: Get distributions - cached for 1 hour
        $distributions = Cache::remember('distributions_all_list', 3600, function() {
            return \App\Models\Distribution::all();
        });
        
        // ✅ PERFORMANCE: Chỉ lấy nhóm sản phẩm cấp 2 (level = 2) - cached for 1 hour
        $productCatalogues = Cache::remember('product_catalogues_level_2_vn', 3600, function() {
            return \App\Models\ProductCatalogue::where('level', 2)
            ->with(['languages' => function($query) {
                $query->where('language_id', 1); // Vietnamese
            }])->get()->map(function($catalogue) {
                $name = 'N/A';
                if ($catalogue->languages && $catalogue->languages->count() > 0) {
                    $name = $catalogue->languages->first()->pivot->name ?? 'N/A';
                }
                return [
                    'id' => $catalogue->id,
                    'name' => $name
                ];
                });
            });
        
        $config = [
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'js' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/library/location.js',
                'backend/library/order_create.js',
            ],
        ];
        
        $config['seo'] = __('messages.order.create.title');
        $template = 'backend.order.create';
        $quotePrefill = session()->pull('order_create_prefill_payload');
        $quoteFromId = session()->pull('order_create_from_quote_id');
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'provinces',
            'distributions',
            'productCatalogues',
            'quotePrefill',
            'quoteFromId'
        ));
    }

    public function store(StoreManualOrderRequest $request){
        $this->authorize('modules', 'order.index');

        try {
            // Log file đính kèm sản phẩm (ảnh) để debug
            $productFilesInfo = [];
            if ($request->has('products')) {
                foreach ($request->input('products') as $index => $product) {
                    if ($request->hasFile("products.{$index}.image")) {
                        $file = $request->file("products.{$index}.image");
                        $productFilesInfo[$index] = [
                            'name' => $file->getClientOriginalName(),
                            'size' => $file->getSize(),
                            'mime_type' => $file->getMimeType(),
                            'extension' => $file->getClientOriginalExtension(),
                            'is_valid' => $file->isValid(),
                        ];
                    }
                }
            }
            
            Log::info('Creating order from admin', [
                'request_data' => $request->except(['_token', 'products']),
                'products_count' => count($request->input('products', [])),
                'product_files' => $productFilesInfo
            ]);
            
            $order = $this->orderService->createOrder($request);

            $this->markPriceQuoteConvertedFromRequest($request, $order);

            // Gửi email xác nhận sau khi gửi response (terminating)
            // set_time_limit(0) để tránh max_execution_time=60 của Apache/XAMPP kill SMTP giữa chừng
            $confirmationOrderId = (int) $order->id;
            app()->terminating(function () use ($confirmationOrderId) {
                if (function_exists('set_time_limit')) {
                    set_time_limit(0);
                }
                try {
                    $orderFresh = Order::with('products')->find($confirmationOrderId);
                    if (! $orderFresh) {
                        Log::warning('Order confirmation email skipped: order not found', ['order_id' => $confirmationOrderId]);

                        return;
                    }
                    $carts = collect($orderFresh->products)->map(function ($p, $index) {
                        $options = is_string($p->pivot->option) ? json_decode($p->pivot->option, true) : ($p->pivot->option ?? []);
                        return (object) [
                            'name' => $p->pivot->name,
                            'qty' => (int) $p->pivot->qty,
                            'price' => (int) $p->pivot->price,
                            'priceOriginal' => (int) ($p->pivot->priceOriginal ?? $p->pivot->price),
                            'options' => $options ?? [],
                            'productKey' => $index,
                        ];
                    });
                    $cartCaculate = $orderFresh->cart ?? [];
                    if (! isset($cartCaculate['cartTotal'])) {
                        $cartCaculate['cartTotal'] = $orderFresh->cart['cartTotal'] ?? 0;
                    }
                    if (! isset($cartCaculate['cartDiscount'])) {
                        $cartCaculate['cartDiscount'] = $orderFresh->promotion['discount'] ?? 0;
                    }
                    $data = [
                        'order' => $orderFresh,
                        'carts' => $carts,
                        'cartCaculate' => $cartCaculate,
                        'cartPromotion' => $orderFresh->promotion ?? [],
                    ];
                    $payerEmail = $orderFresh->getPayerEmail();
                    if ($payerEmail === '' || $payerEmail === null) {
                        Log::warning('Order confirmation email skipped: empty payer email', ['order_id' => $confirmationOrderId]);

                        return;
                    }
                    $ccString = getSystemConfig('order_confirmation_email_cc', config('apps.general.order_confirmation_email_cc', 'Support@phusagenomics.com'));
                    $ccEmails = array_map('trim', explode(',', $ccString));
                    $ccEmails = array_filter($ccEmails, function ($email) {
                        return ! empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL);
                    });
                    $mail = Mail::to($payerEmail);
                    foreach ($ccEmails as $ccEmail) {
                        $mail->cc($ccEmail);
                    }
                    $mail->send(new OrderMail($data));
                    Log::info('Order confirmation email sent from backend', [
                        'order_id' => $orderFresh->id,
                        'email' => $payerEmail,
                    ]);
                } catch (\Throwable $mailEx) {
                    Log::error('Failed to send order confirmation email from backend: ' . $mailEx->getMessage(), [
                        'order_id' => $confirmationOrderId,
                        'file' => $mailEx->getFile(),
                        'line' => $mailEx->getLine(),
                    ]);
                }
            });

            return redirect()
                ->route('order.detail', ['id' => $order->id])
                ->with('success', __('messages.success.create'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            // ValidationException từ FormRequest sẽ được Laravel tự động xử lý
            // Nhưng để đảm bảo, chúng ta vẫn log và redirect
            Log::warning('Order creation validation failed', [
                'errors' => $e->errors(),
                'request' => $request->except(['_token', 'products'])
            ]);
            
            // Laravel sẽ tự động redirect back với errors
            throw $e;
        } catch (\Exception $e) {
            Log::error('Order creation failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['_token', 'products']),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            // Hiển thị message lỗi cụ thể cho các exception khác
            $errorMessage = $e->getMessage();
            return back()
                ->withInput()
                ->with('error', $errorMessage ?: __('messages.error.create'));
        }
    }

    public function detail(Request $request, $id){
        $order = $this->orderRepository->getOrderById($id);
        
        // Kiểm tra nếu order không tồn tại hoặc không có quyền xem
        if (!$order) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.not_found')
                ], 404);
            }
            abort(404, 'Đơn hàng không tồn tại hoặc bạn không có quyền xem đơn hàng này');
        }

        // Load products relationship (chỉ load được products có product_id hợp lệ)
        $order->load('products');
        
        // Load trực tiếp từ order_product table để lấy cả products có product_id = null
        $orderProductsFromDB = DB::table('order_product')
            ->where('order_id', $id)
            ->orderBy('id', 'asc')
            ->get();
        
        $allProducts = collect();
        foreach ($orderProductsFromDB as $item) {
            // Convert to object với pivot-like structure để tương thích với code hiện tại
            $product = new \stdClass();
            $product->id = $item->product_id;
            
            // Tạo pivot object
            $pivot = new \stdClass();
            $pivot->id = $item->id;
            $pivot->name = $item->name;
            $pivot->qty = $item->qty;
            $pivot->price = $item->price;
            $pivot->priceOriginal = $item->priceOriginal;
            $pivot->unit = $item->unit ?? 'cái';
            // Option cần là JSON string để tương thích với view (view sẽ decode lại)
            $pivot->option = is_string($item->option) ? $item->option : json_encode($item->option ?? []);
            $pivot->uuid = $item->uuid;
            $product->pivot = $pivot;
            
            // Load Product model nếu product_id không null và có trong relationship
            if ($item->product_id && $order->products->contains('id', $item->product_id)) {
                // Nếu có trong relationship, dùng Product model từ relationship
                $productFromRelation = $order->products->firstWhere('id', $item->product_id);
                // Copy các thuộc tính từ Product model
                foreach (get_object_vars($productFromRelation) as $key => $value) {
                    if ($key !== 'pivot' && $key !== 'relations') {
                        $product->$key = $value;
                    }
                }
                // Giữ pivot từ DB để có đầy đủ thông tin
                $product->pivot = $pivot;
            } else {
                // For null product_id hoặc không có trong relationship, set default values
                $product->name = $item->name;
                $product->image = null;
            }
            
            $allProducts->push($product);
        }
        
        // Gán lại vào order để view có thể sử dụng
        $order->setRelation('products', $allProducts);

        // Lấy oligo sequences của đơn hàng
        $oligoSequences = \App\Models\OligoSequence::where('order_id', $id)->get();

        // ✅ PERFORMANCE: Get provinces - cached for 1 hour (data ít thay đổi)
        $provinces = Cache::remember('provinces_all_list', 3600, function() {
            return $this->provinceRepository->all();
        });
        $config = [
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'js' => [
                'backend/library/order.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/js/po-modal.js', // Thêm po-modal.js để có thể mở PO Modal từ notification
            ],
        ];
        
        $config['seo'] = __('messages.order.detail.title');
        $template = 'backend.order.detail';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'order',
            'provinces',
            'oligoSequences',
        ));
    }

    /**
     * Get customer chat session ID for an order
     */
    public function getCustomerChatSession(Request $request, $id)
    {
        $this->authorize('modules', 'order.index');
        
        $order = $this->orderRepository->getOrderById($id);
        
        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn hàng không tồn tại'
            ], 404);
        }

        // Tìm session_id từ messages của order này (cả admin và customer)
        $message = \App\Models\AdminChatMessage::where('order_id', $id)
            ->orderBy('created_at', 'asc')
            ->first();

        if ($message) {
            return response()->json([
                'success' => true,
                'session_id' => $message->session_id
            ]);
        }

        // Nếu chưa có message, tìm session_id từ customer email
        if ($order->customer && $order->customer->email) {
            $customerMessage = \App\Models\AdminChatMessage::where('customer_email', $order->customer->email)
                ->orderBy('created_at', 'desc')
                ->first();
            
            if ($customerMessage) {
                return response()->json([
                    'success' => true,
                    'session_id' => $customerMessage->session_id
                ]);
            }
        }

        // Nếu chưa có session nào, tạo session_id mới dựa trên customer email và order_id
        // Format: order_{order_id}_{customer_email_hash}_{timestamp}
        if ($order->customer && $order->customer->email) {
            $sessionId = 'order_' . $id . '_' . substr(md5($order->customer->email), 0, 8) . '_' . time();
            return response()->json([
                'success' => true,
                'session_id' => $sessionId,
                'is_new' => true // Flag để frontend biết đây là session mới
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => __('messages.error.not_found')
        ]);
    }

    public function update(Request $request)
    {
        $this->authorize('modules', 'order.index');
        $ok = $this->orderService->update($request);
        return back()->with($ok ? 'success' : 'error', $ok ? __('messages.success.update') : __('messages.error.update'));
    }

    public function cancel(Request $request, $orderId)
    {
        $this->authorize('modules', 'order.index');
        $order = $this->orderRepository->findById((int)$orderId);
        if(!$order){ 
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.error.not_found')], 404);
            }
            abort(404); 
        }
        
        // Kiểm tra điều kiện hủy đơn theo hình thức thanh toán
        // Admin có quyền hủy ngay cả khi đã chuyển vào QL sản xuất
        $cancelCheck = OrderHelper::canCancelOrder($order, true); // true = isAdmin
        if (!$cancelCheck['can_cancel']) {
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $cancelCheck['message']], 400);
            }
            return back()->with('error', $cancelCheck['message'] ?: __('messages.error.request_fail')); 
        }

        $reason = trim((string)$request->input('reason'));
        if($reason === ''){ 
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.order_admin.cancel_reason_required')], 400);
            }
            return back()->with('error', __('messages.order_admin.cancel_reason_required'));
        }

        try {
            // append logs to notes JSON
            $logs = $order->notes ?? [];
            if(!is_array($logs)){
                $logs = $logs ? json_decode($logs, true) : [];
            }
            $logs[] = [
                'type' => 'cancel',
                'reason' => $reason,
                'by' => currentAdminUser()->name ?? 'admin',
                'date' => now()->format('d/m/Y H:i')
            ];

            $this->orderRepository->update($order->id, ['confirm' => 'cancle', 'notes' => $logs]);
            
            // Gửi email thông báo hủy đơn hàng cho khách hàng
            try {
                // ✅ Sử dụng email người đặt hàng, không phải email người nhận
                $payerEmail = $order->getPayerEmail();
                
                // Lấy CC emails theo nhóm sản phẩm
                $ccEmails = $this->getOrderEmailCCByProductGroups($order);
                
                $mailable = new \App\Mail\OrderCancelledMail($order, $reason, $ccEmails);
                
                if (!empty($ccEmails)) {
                    Mail::to($payerEmail)->cc($ccEmails)->send($mailable);
                } else {
                    Mail::to($payerEmail)->send($mailable);
                }
                
                Log::info('Email hủy đơn hàng đã gửi', [
                    'order_id' => $order->id,
                    'to' => $payerEmail,
                    'cc' => $ccEmails
                ]);
            } catch (\Exception $e) {
                Log::error('Gửi email hủy đơn hàng thất bại: ' . $e->getMessage());
                // Không throw exception để không ảnh hưởng đến việc hủy đơn
            }
            
            if($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => __('messages.success.update')]);
            }
            return back()->with('success', __('messages.success.update'));
            
        } catch (\Exception $e) {
            Log::error('Lỗi khi hủy đơn hàng: ' . $e->getMessage());
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.order_admin.cancel_failed')], 500);
            }
            return back()->with('error', __('messages.order_admin.cancel_failed'));
        }
    }

    public function restore(Request $request, $orderId)
    {
        $this->authorize('modules', 'order.index');
        
        // ✅ Tìm đơn hàng, bao gồm cả đơn đã bị soft-delete
        $order = \App\Models\Order::withTrashed()->find((int)$orderId);
        if(!$order){ 
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.error.not_found')], 404);
            }
            abort(404); 
        }
        
        // ✅ Nếu đơn hàng bị soft-delete, khôi phục nó trước
        $wasSoftDeleted = $order->trashed();
        if($wasSoftDeleted) {
            $order->restore();
            // Reload order để có dữ liệu mới nhất
            $order->refresh();
            
            // ✅ XÓA GIỎ HÀNG LIÊN QUAN ĐẾN ĐƠN HÀNG ĐÃ BỊ SOFT-DELETE
            try {
                $cartTable = config('cart.database.table', 'shopping_cart');
                $instanceName = 'shopping';
                
                // Xóa giỏ hàng từ database nếu có customer_id
                if ($order->customer_id) {
                    DB::table($cartTable)
                        ->where('identifier', $order->customer_id)
                        ->where('instance', $instanceName)
                        ->delete();
                    Log::info('Cart cleared for restored order (customer_id)', [
                        'order_id' => $order->id,
                        'customer_id' => $order->customer_id
                    ]);
                }
                
                // Xóa giỏ hàng từ database nếu có guest_cookie
                if ($order->guest_cookie) {
                    DB::table($cartTable)
                        ->where('identifier', $order->guest_cookie)
                        ->where('instance', $instanceName)
                        ->delete();
                    Log::info('Cart cleared for restored order (guest_cookie)', [
                        'order_id' => $order->id,
                        'guest_cookie' => $order->guest_cookie
                    ]);
                }
            } catch (\Exception $cartError) {
                Log::warning('Failed to clear cart when restoring soft-deleted order', [
                    'order_id' => $order->id,
                    'error' => $cartError->getMessage()
                ]);
                // Không throw exception để không ảnh hưởng đến việc khôi phục đơn hàng
            }
        }
        
        if($order->confirm !== 'cancle'){ 
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.order_admin.restore_only_cancelled')], 400);
            }
            return back()->with('error', __('messages.error.request_fail')); 
        }
        
        $reason = trim((string)$request->input('reason'));
        if($reason === ''){ 
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.order_admin.restore_reason_required')], 400);
            }
            return back()->with('error', __('messages.order_admin.restore_reason_required'));
        }

        try {
            $logs = $order->notes ?? [];
            if(!is_array($logs)){
                $logs = $logs ? json_decode($logs, true) : [];
            }
            $logs[] = [
                'type' => 'restore',
                'reason' => $reason,
                'by' => currentAdminUser()->name ?? 'admin',
                'date' => now()->format('d/m/Y H:i'),
                'was_soft_deleted' => $wasSoftDeleted // Ghi lại nếu đơn hàng đã bị soft-delete
            ];

            $this->orderRepository->update($order->id, ['confirm' => 'pending', 'notes' => $logs]);
            
            // Gửi email thông báo khôi phục đơn hàng cho khách hàng
            try {
                // ✅ Sử dụng email người đặt hàng, không phải email người nhận
                $payerEmail = $order->getPayerEmail();
                
                // Lấy CC emails theo nhóm sản phẩm
                $ccEmails = $this->getOrderEmailCCByProductGroups($order);
                
                $mailable = new \App\Mail\OrderRestoredMail($order, $reason, now(), $ccEmails);
                
                if (!empty($ccEmails)) {
                    Mail::to($payerEmail)->cc($ccEmails)->send($mailable);
                } else {
                    Mail::to($payerEmail)->send($mailable);
                }
                
                Log::info('Email khôi phục đơn hàng đã gửi', [
                    'order_id' => $order->id,
                    'to' => $payerEmail,
                    'cc' => $ccEmails
                ]);
            } catch (\Exception $mailEx) {
                Log::error('Gửi email khôi phục đơn hàng thất bại: ' . $mailEx->getMessage(), [
                    'order_id' => $order->id
                ]);
                // Không throw exception để không ảnh hưởng đến việc khôi phục đơn hàng
            }
            
            if($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => __('messages.success.update')]);
            }
            return back()->with('success', __('messages.success.update'));
            
        } catch (\Exception $e) {
            Log::error('Lỗi khi khôi phục đơn hàng: ' . $e->getMessage());
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.order_admin.restore_failed')], 500);
            }
            return back()->with('error', __('messages.order_admin.restore_failed'));
        }
    }

    /**
     * Chuyển đơn hàng vào QL sản xuất
     * Cho phép các đơn hàng thanh toán chưa đủ vẫn có thể tạo đơn trong QL sản xuất
     */
    public function transferToProduction(Request $request, $orderId)
    {
        $this->authorize('modules', 'production.index');
        
        $order = $this->orderRepository->findById((int)$orderId);
        if(!$order){ 
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.error.not_found')], 404);
            }
            abort(404); 
        }
        
        try {
            $result = $this->orderService->transferToProduction($order->id);
            
            if($request->expectsJson()) {
                return response()->json($result);
            }
            
            if($result['success']) {
                return back()->with('success', $result['message']);
            } else {
                return back()->with('error', $result['message']);
            }
            
        } catch (\Exception $e) {
            Log::error('Lỗi khi chuyển đơn hàng vào QL sản xuất: ' . $e->getMessage());
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.order_admin.move_to_production_failed')], 500);
            }
            return back()->with('error', __('messages.order_admin.move_to_production_failed'));
        }
    }

    /**
     * Xác nhận thanh toán cho đơn hàng online
     */
    public function confirmPayment(Request $request, $orderId)
    {
        $this->authorize('modules', 'order.index');
        // ✅ Load order với products để có đầy đủ dữ liệu po_codes
        $order = $this->orderRepository->findById((int)$orderId, ['*'], ['products', 'customer']);
        if(!$order){ 
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.error.not_found')], 404);
            }
            abort(404); 
        }
        
        // Kiểm tra phương thức thanh toán phải là online
        if($order->method !== 'online'){ 
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.order_admin.confirm_online_only')], 400);
            }
            return back()->with('error', __('messages.order_admin.confirm_online_only'));
        }
        
        // Kiểm tra trạng thái thanh toán
        if($order->payment === 'paid'){ 
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.order_admin.already_payment_confirmed')], 400);
            }
            return back()->with('error', __('messages.order_admin.already_payment_confirmed'));
        }
        
        $note = trim((string)$request->input('note'));

        try {
            $logs = $order->notes ?? [];
            if(!is_array($logs)){
                $logs = $logs ? json_decode($logs, true) : [];
            }

            $payments = collect($logs)->where('type', 'payment')->values();
            $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });

            $cartTotal = (int)($order->cart['cartTotal'] ?? 0);
            $discount = (int)($order->promotion['discount'] ?? 0);
            $shippingRaw = $order->shipping ?? 0;
            $shippingFee = is_array($shippingRaw) ? (int)($shippingRaw['fee'] ?? 0) : (int)$shippingRaw;
            $vatAmount = (float)($order->vat_amount ?? 0);
            // ✅ Tổng thanh toán = cartTotal (đã trừ discount) + VAT + Phí giao hàng
            $totalPayable = max($cartTotal + $vatAmount + $shippingFee, 0);

            $remainingAmount = max($totalPayable - $paidAmount, 0);

            if ($remainingAmount > 0) {
                $logs[] = [
                    'type' => 'payment',
                    'date' => now()->format('m/d/Y'),
                    'action_date' => now()->format('d/m/Y H:i'),
                    'amount' => (float)$remainingAmount,
                    'method' => $order->method ?? 'online',
                    'content' => 'Thanh toán trực tuyến đã xác nhận',
                    'collector' => currentAdminUser()->name ?? 'Admin',
                    'by' => currentAdminUser()->name ?? 'Admin',
                ];
            }

            $logs[] = [
                'type' => 'payment_confirmed',
                'note' => $note ?: 'Admin xác nhận thanh toán trực tuyến',
                'by' => currentAdminUser()->name ?? 'admin',
                'date' => now()->format('d/m/Y H:i')
            ];

            // Cập nhật trạng thái thanh toán (GIỮ confirm = 'pending' để đơn vẫn ở "Mới đặt")
            $this->orderRepository->update($order->id, [
                'payment' => 'paid',
                // KHÔNG set confirm = 'confirm' - Admin sẽ xác nhận đơn hàng riêng
                'notes' => $logs
            ]);
            
            // Tạo production records ngay sau khi xác nhận thanh toán
            // Để production sẵn sàng khi admin xác nhận đơn hàng
            $this->createProductionRecordsForOrder($order);
            
            // ✅ Reload order sau khi update để có dữ liệu mới nhất (bao gồm po_codes)
            $order->refresh();
            $order->load(['products', 'customer']);
            
            // Gửi email thông báo thanh toán thành công cho khách hàng
            try {
                // ✅ Sử dụng email người đặt hàng, không phải email người nhận
                $payerEmail = $order->getPayerEmail();
                
                // ✅ Lấy email CC: email CC theo nhóm sản phẩm
                $ccEmails = [];
                
                // Thêm email CC theo nhóm sản phẩm
                $groupEmails = $this->getOrderEmailCCByProductGroups($order);
                $ccEmails = array_merge($ccEmails, $groupEmails);
                
                // Lọc và validate email, loại bỏ trùng lặp
                $ccEmails = array_filter($ccEmails, function($email) {
                    return !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL);
                });
                $ccEmails = array_unique($ccEmails);
                $ccEmails = array_values($ccEmails);
                
                Log::info('Sending payment success mail with CC', [
                    'order_id' => $order->id,
                    'cc_emails' => $ccEmails,
                    'cc_count' => count($ccEmails),
                    'po_codes' => $order->po_codes,
                    'product_groups' => $this->getProductGroupsFromOrder($order)
                ]);
                
                // ✅ Lấy mã PO từ order->po_codes để hiển thị trong email
                $poCodeDisplay = '';
                if ($order->po_codes && is_array($order->po_codes)) {
                    $poCodes = [];
                    foreach ($order->po_codes as $po) {
                        if (isset($po['po_code']) && !empty($po['po_code'])) {
                            $poCodes[] = $po['po_code'];
                        }
                    }
                    if (!empty($poCodes)) {
                        $poCodeDisplay = implode(', ', $poCodes);
                    }
                }
                
                // Nếu không có mã PO, sử dụng order code
                if (empty($poCodeDisplay)) {
                    $poCodeDisplay = $order->code ?? $order->id;
                }
                
                // Thời gian thanh toán
                $paidAt = now();
                
                // ✅ Gửi email với CC - truyền array thay vì loop
                $mailable = new \App\Mail\OrderPaymentSuccessMail($order, $poCodeDisplay, $paidAt);
                if (!empty($ccEmails)) {
                    Mail::to($payerEmail)->cc($ccEmails)->send($mailable);
                } else {
                    Mail::to($payerEmail)->send($mailable);
                }
                
                Log::info('Payment success mail sent successfully', [
                    'order_id' => $order->id,
                    'to' => $payerEmail,
                    'cc_count' => count($ccEmails),
                    'cc_emails' => $ccEmails
                ]);
            } catch (\Exception $mailEx) {
                Log::error('Gửi email xác nhận thanh toán thất bại: ' . $mailEx->getMessage(), [
                    'order_id' => $order->id
                ]);
                // Không throw exception để không ảnh hưởng đến việc xác nhận thanh toán
            }
            
            if($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => __('messages.success.update')]);
            }
            return back()->with('success', __('messages.success.update'));
            
        } catch (\Exception $e) {
            Log::error('Lỗi khi xác nhận thanh toán: ' . $e->getMessage());
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.order_admin.confirm_payment_failed')], 500);
            }
            return back()->with('error', __('messages.order_admin.confirm_payment_failed'));
        }
    }

    /**
     * Gửi lại email từ trang chi tiết đơn:
     * - Online chưa thanh toán: OrderMail (xác nhận đặt hàng).
     * - Còn lại (đã thanh toán hoặc công nợ/quỹ/TK KM/nội bộ…): OrderPaymentSuccessMail (đặt hàng thành công).
     */
    public function resendMail(Request $request, $orderId)
    {
        $this->authorize('modules', 'order.index');
        // Load order với productions để OrderHelper::getOrderStatus có thể hoạt động đúng trong email
        // Sử dụng getOrderById thay vì findById để tránh lỗi tham số (getOrderById đã load products, customer, productions)
        $order = $this->orderRepository->getOrderById((int)$orderId);
        if(!$order){ 
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.error.not_found')], 404);
            }
            abort(404); 
        }

        try {
            // ✅ Online chưa thanh toán → OrderMail (xác nhận đặt hàng + QR), giống lúc đặt hàng.
            // ✅ Các trường hợp khác (đã thanh toán, công nợ, quỹ, TK KM, nội bộ…) → OrderPaymentSuccessMail, giống mail tự động sau thanh toán.
            $payerEmail = $order->getPayerEmail();

            if ($order->method === 'online' && $order->payment !== 'paid') {
                /** @var CartService $cartService */
                $cartService = app(CartService::class);
                $cartService->sendOrderConfirmationMail($order, []);

                Log::info('Email gửi lại thành công (OrderMail — xác nhận đặt hàng)', [
                    'order_id' => $order->id,
                    'to' => $payerEmail,
                ]);
            } else {
                $order->load(['products', 'customer']);

                $ccEmails = [];
                $groupEmails = $this->getOrderEmailCCByProductGroups($order);
                $ccEmails = array_merge($ccEmails, $groupEmails);
                $ccEmails = array_filter($ccEmails, function ($email) {
                    return !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL);
                });
                $ccEmails = array_unique($ccEmails);
                $ccEmails = array_values($ccEmails);

                $poCodeDisplay = '';
                if ($order->po_codes && is_array($order->po_codes)) {
                    $poCodes = [];
                    foreach ($order->po_codes as $po) {
                        if (isset($po['po_code']) && !empty($po['po_code'])) {
                            $poCodes[] = $po['po_code'];
                        }
                    }
                    if (!empty($poCodes)) {
                        $poCodeDisplay = implode(', ', $poCodes);
                    }
                }
                if (empty($poCodeDisplay)) {
                    $poCodeDisplay = $order->code ?? (string) $order->id;
                }

                $paidAt = now();
                $mailable = new \App\Mail\OrderPaymentSuccessMail($order, $poCodeDisplay, $paidAt);
                if (!empty($ccEmails)) {
                    Mail::to($payerEmail)->cc($ccEmails)->send($mailable);
                } else {
                    Mail::to($payerEmail)->send($mailable);
                }

                Log::info('Email gửi lại thành công (OrderPaymentSuccessMail — đặt hàng thành công)', [
                    'order_id' => $order->id,
                    'to' => $payerEmail,
                    'cc' => $ccEmails,
                ]);
            }
            
            if($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => __('messages.success.request_sent')]);
            }
            return back()->with('success', __('messages.success.request_sent'));
        } catch (\Throwable $e) {
            Log::error('Lỗi khi gửi lại email đơn hàng: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            if($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.error.occurred_with_detail', ['error' => $e->getMessage()])], 500);
            }
            return back()->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Giá dòng order_product — khớp trang chi tiết đơn (gblock/oligo sum, price_original, VAT).
     */
    protected function buildPoModalLinePricing(array $row): array
    {
        $qty = max(1, (int) ($row['qty'] ?? 1));
        $uIn = (float) ($row['price'] ?? 0);
        $opt = [];
        if (! empty($row['option'])) {
            $opt = is_string($row['option']) ? (json_decode($row['option'], true) ?: []) : (is_array($row['option']) ? $row['option'] : []);
        }
        $uEx = (float) ($row['price_original'] ?? $row['priceOriginal'] ?? 0);
        if ($uEx <= 0 && ! empty($opt['gblock_items']) && is_array($opt['gblock_items'])) {
            $sum = 0.0;
            foreach ($opt['gblock_items'] as $it) {
                if (! is_array($it)) {
                    continue;
                }
                if (isset($it['thanh_tien']) && is_numeric($it['thanh_tien'])) {
                    $sum += (float) $it['thanh_tien'];
                } else {
                    $sum += (float) ($it['don_gia'] ?? 0) * max(1, (int) ($it['sl'] ?? 1));
                }
            }
            if ($sum > 0) {
                $uEx = $sum / $qty;
            }
        }
        if ($uEx <= 0 && ! empty($opt['oligo_sequences']) && is_array($opt['oligo_sequences'])) {
            $sum = 0.0;
            foreach ($opt['oligo_sequences'] as $it) {
                if (! is_array($it)) {
                    continue;
                }
                if (isset($it['thanh_tien']) && is_numeric($it['thanh_tien'])) {
                    $sum += (float) $it['thanh_tien'];
                } else {
                    $sum += (float) ($it['don_gia'] ?? 0) * max(1, (int) ($it['sl'] ?? 1));
                }
            }
            if ($sum > 0) {
                $uEx = $sum / $qty;
            }
        }
        $vatR = isset($opt['vat_rate']) && is_numeric($opt['vat_rate']) ? (float) $opt['vat_rate'] : null;
        if ($uEx > 0 && $uIn > 0) {
            if ($vatR === null || $vatR < 0) {
                $vatR = round(($uIn / $uEx - 1) * 100, 4);
            }
        } elseif ($uEx <= 0 && $uIn > 0) {
            $pid = (int) ($row['product_id'] ?? 0);
            $pv = $pid > 0 ? (float) (DB::table('products')->where('id', $pid)->value('vat_rate') ?? 10) : 10.0;
            $vatR = $vatR ?? $pv;
            $uEx = $uIn / (1 + $vatR / 100);
        }
        if ($vatR === null) {
            $vatR = 10.0;
        }
        $lineNet = (int) round($uEx * $qty);
        $lineGross = (int) round($uIn * $qty);
        $lineVat = max(0, $lineGross - $lineNet);

        return [
            'qty' => $qty,
            'unit_excl_vat' => round($uEx, 2),
            'unit_incl_vat' => round($uIn, 2),
            'vat_rate' => round($vatR, 2),
            'vat_amount' => $lineVat,
            'line_total_incl_vat' => $lineGross,
        ];
    }

    protected function sumOrderPreVatSubtotal(int $orderId): int
    {
        $rows = DB::table('order_product')->where('order_id', $orderId)->get();
        $sum = 0;
        foreach ($rows as $p) {
            $pr = $this->buildPoModalLinePricing([
                'qty' => $p->qty,
                'price' => $p->price,
                'price_original' => $p->priceOriginal ?? 0,
                'option' => $p->option,
                'product_id' => $p->product_id,
            ]);
            $sum += (int) round($pr['unit_excl_vat'] * $pr['qty']);
        }

        return $sum;
    }

    public function getPODetails(Request $request)
    {
        $this->authorize('modules', 'order.index');
        
        $orderId = $request->input('order_id');
        $poCode = $request->input('po_code');
        $poIndex = $request->input('po_index', 0);
        
        if (!$orderId || !$poCode) {
            return response()->json([
                'success' => false,
                'message' => 'Thiếu thông tin order_id hoặc po_code'
            ], 400);
        }
        
        try {
            $order = $this->orderRepository->getOrderById($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng'
                ], 404);
            }
            
            // Find PO data first using po_index to identify the specific PO
            $poData = null;
            if ($order->po_codes && is_array($order->po_codes)) {
                // Use po_index to find the specific PO data
                if (isset($order->po_codes[$poIndex]) && $order->po_codes[$poIndex]['po_code'] === $poCode) {
                    $poData = $order->po_codes[$poIndex];
                } else {
                    // Fallback: search by po_code (for backward compatibility)
                    foreach ($order->po_codes as $po) {
                        if ($po['po_code'] === $poCode) {
                            $poData = $po;
                            break;
                        }
                    }
                }
            } elseif ($order->po_code === $poCode) {
                $poData = [
                    'po_code' => $poCode,
                    'product_type' => 'unknown',
                    'product_count' => 1,
                    'products' => []
                ];
            }
            
            if (!$poData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy thông tin PO'
                ], 404);
            }
            
            // ALWAYS calculate order_product_id based on product_type and po_index
            // Get all products from order_product table
            $allProducts = DB::table('order_product')
                ->where('order_id', $orderId)
                ->select('id', 'order_id', 'product_id', 'name', 'qty', 'price', 'priceOriginal', 'option', 'uuid')
                ->get();
            
            // Find the correct order_product id based on PO product mapping first, then fallback by type
            $correctOrderProductId = null;
            
            // ✅ Priority 1: Match by products listed inside this PO (most accurate for multi-product same type)
            if (isset($poData['products']) && is_array($poData['products']) && !empty($poData['products'])) {
                $targetPoProduct = $poData['products'][0];
                $targetRawId = $targetPoProduct['id'] ?? null;
                $targetName = trim((string)($targetPoProduct['name'] ?? ''));
                $targetProductId = null;
                
                // id can be numeric or formatted like "197_multi_1_xxx"
                if (is_numeric($targetRawId)) {
                    $targetProductId = (int) $targetRawId;
                } elseif (is_string($targetRawId) && preg_match('/^(\d+)_/', $targetRawId, $m)) {
                    $targetProductId = (int) $m[1];
                }
                
                foreach ($allProducts as $candidateProduct) {
                    $nameMatched = $targetName !== '' && trim((string)($candidateProduct->name ?? '')) === $targetName;
                    $productIdMatched = $targetProductId !== null && (int)($candidateProduct->product_id ?? 0) === $targetProductId;
                    
                    if ($nameMatched || $productIdMatched) {
                        $correctOrderProductId = $candidateProduct->id;
                        break;
                    }
                }
                
                if ($correctOrderProductId) {
                    Log::info('PO Modal - Matched order_product_id by poData.products', [
                        'po_code' => $poCode,
                        'po_index' => $poIndex,
                        'target_raw_id' => $targetRawId,
                        'target_product_id' => $targetProductId,
                        'target_name' => $targetName,
                        'order_product_id' => $correctOrderProductId
                    ]);
                }
            }
            
            // ✅ Priority 2: Fallback by product_type + position
            if (isset($poData['product_type'])) {
                if (!$correctOrderProductId) {
                    // Count how many PO codes of the same type come before this one
                    $sameTypeCount = 0;
                    for ($i = 0; $i < $poIndex; $i++) {
                        if (isset($order->po_codes[$i]) && $order->po_codes[$i]['product_type'] === $poData['product_type']) {
                            $sameTypeCount++;
                        }
                    }
                    
                    // Find all products that match this product_type
                    $matchingProducts = [];
                    foreach ($allProducts as $product) {
                        $option = json_decode($product->option ?? '{}', true);
                        if (isset($option['product_type']) && $option['product_type'] === $poData['product_type']) {
                            $matchingProducts[] = $product;
                        }
                    }
                    
                    // Select the product at the correct position (sameTypeCount)
                    if (isset($matchingProducts[$sameTypeCount])) {
                        $correctOrderProductId = $matchingProducts[$sameTypeCount]->id;
                        
                        Log::info('PO Modal - Found order_product_id by product_type fallback', [
                            'po_code' => $poCode,
                            'po_index' => $poIndex,
                            'product_type' => $poData['product_type'],
                            'same_type_count' => $sameTypeCount,
                            'order_product_id' => $correctOrderProductId,
                            'total_matching' => count($matchingProducts)
                        ]);
                    }
                }
            }
            
            // ALWAYS add order_product_id to poData (CRITICAL!)
            if ($correctOrderProductId) {
                $poData['order_product_id'] = $correctOrderProductId;
                $poData['product_id'] = $allProducts->where('id', $correctOrderProductId)->first()->product_id;
            }
            
            // Get products data filtered by PO code - USING ORDER DETAIL LOGIC
            $products = [];
            if (isset($poData['products']) && is_array($poData['products']) && !empty($poData['products'])) {
                // If PO data already contains products, check if they have option field
                // If not, we need to get from DB
                $hasOption = false;
                foreach ($poData['products'] as $poProd) {
                    if (isset($poProd['option']) || isset($poProd->option)) {
                        $hasOption = true;
                        break;
                    }
                }
                
                if ($hasOption) {
                    // Convert to objects for consistency
                    $products = array_map(function($p) {
                        return (object) $p;
                    }, $poData['products']);
                } else {
                    // Products from poData don't have option, need to get from DB
                    // Fall through to else block to query from DB
                    $products = [];
                }
            }
            
            if (empty($products)) {
                
                // IMPLEMENT ORDER DETAIL LOGIC: Find products that match this specific PO code
                $filteredProducts = [];
                
                // ✅ Priority 0: If we already resolved exact order_product_id, use it directly
                if ($correctOrderProductId) {
                    foreach ($allProducts as $product) {
                        if ((int)($product->id ?? 0) === (int)$correctOrderProductId) {
                            $filteredProducts = [$product];
                            break;
                        }
                    }
                }
                
                if (empty($filteredProducts) && isset($poData['product_type'])) {
                    // Count how many PO codes of the same type come before this one (same as order detail logic)
                    $sameTypeCount = 0;
                    for ($i = 0; $i < $poIndex; $i++) {
                        if (isset($order->po_codes[$i]) && $order->po_codes[$i]['product_type'] === $poData['product_type']) {
                            $sameTypeCount++;
                        }
                    }
                    
                    // Find products that match the PO's product type
                    $typeFilteredProducts = [];
                    foreach ($allProducts as $idx => $product) {
                        if ($this->productMatchesPOType($product, $poData['product_type'])) {
                            $typeFilteredProducts[$idx] = $product; // Keep original index
                        }
                    }
                    
                    if (!empty($typeFilteredProducts)) {
                        // Select the product at the same position within the filtered products (same as order detail logic)
                        $typeFilteredProductsIndexed = array_values($typeFilteredProducts); // Re-index for position counting
                        if (isset($typeFilteredProductsIndexed[$sameTypeCount])) {
                            $filteredProducts = [$typeFilteredProductsIndexed[$sameTypeCount]];
                        } else {
                            // Fallback to first product if index is out of bounds
                            $filteredProducts = [$typeFilteredProductsIndexed[0]];
                        }
                        
                        Log::info('PO Modal - Filtered products using order detail logic', [
                            'po_code' => $poCode,
                            'po_index' => $poIndex,
                            'po_product_type' => $poData['product_type'],
                            'same_type_count' => $sameTypeCount,
                            'total_type_products' => count($typeFilteredProducts),
                            'matched_indices' => array_keys($typeFilteredProducts),
                            'selected_product' => $filteredProducts[0] ? [
                                'id' => $filteredProducts[0]->id, 
                                'name' => $filteredProducts[0]->name, 
                                'qty' => $filteredProducts[0]->qty,
                                'price' => $filteredProducts[0]->price
                            ] : null
                        ]);
                    } else {
                        // NO PRODUCTS MATCHED BY TYPE - Use sequential matching as fallback
                        Log::warning('PO Modal - No products matched by type, using sequential matching', [
                            'po_code' => $poCode,
                            'po_index' => $poIndex,
                            'po_product_type' => $poData['product_type'],
                            'total_products' => count($allProducts)
                        ]);
                        
                        // Use po_index as direct index into allProducts array
                        if ($poIndex >= 0 && $poIndex < count($allProducts)) {
                            $filteredProducts = [$allProducts[$poIndex]];
                            Log::info('PO Modal - Selected product by sequential index', [
                                'po_index' => $poIndex,
                                'selected_product' => [
                                    'id' => $filteredProducts[0]->id,
                                    'name' => $filteredProducts[0]->name,
                                    'qty' => $filteredProducts[0]->qty,
                                    'price' => $filteredProducts[0]->price
                                ]
                            ]);
                        }
                    }
                }
                
                // If no products found by type matching, try alternative methods
                if (empty($filteredProducts)) {
                    // Method 1: Check if products have PO code information in their option data
                    foreach ($allProducts as $product) {
                        if ($product->option && $product->option !== '[]') {
                            try {
                                $options = json_decode($product->option, true);
                                if (isset($options['po_code']) && $options['po_code'] === $poCode) {
                                    $filteredProducts[] = $product;
                                    break; // Take only the first match
                                }
                            } catch (\Exception $e) {
                                // Ignore JSON parsing errors
                            }
                        }
                    }
                    
                    // Method 2: If still no products, try to match by product name pattern
                    if (empty($filteredProducts) && isset($poData['product_type'])) {
                        $namePattern = $this->getProductNamePattern($poData['product_type']);
                        if ($namePattern) {
                            foreach ($allProducts as $product) {
                                if (stripos($product->name, $namePattern) !== false) {
                                    $filteredProducts[] = $product;
                                    break; // Take only the first match
                                }
                            }
                        }
                    }
                    
                    // Method 3: Last resort - if we have a specific product count, try to match by quantity
                    if (empty($filteredProducts) && isset($poData['product_count'])) {
                        foreach ($allProducts as $product) {
                            if ($product->qty == $poData['product_count']) {
                                $filteredProducts[] = $product;
                                break; // Take only the first match
                            }
                        }
                    }
                }
                
            // Final check: if still no products found after all methods
            if (empty($filteredProducts)) {
                Log::error('PO Modal - No products found after all matching methods', [
                    'po_code' => $poCode,
                    'po_index' => $poIndex,
                    'po_product_type' => $poData['product_type'] ?? 'unknown',
                    'total_products' => count($allProducts)
                ]);
                
                // Last resort: use sequential index matching
                if ($poIndex >= 0 && $poIndex < count($allProducts)) {
                    $products = [$allProducts[$poIndex]];
                    Log::info('PO Modal - Last resort: using po_index as sequential product index');
                } else {
                    // Absolute last resort: use first product
                    $products = [$allProducts[0]];
                    Log::warning('PO Modal - Absolute last resort: using first product');
                }
            } else {
                $products = $filteredProducts;
                
                Log::info('PO Modal - Successfully filtered products', [
                    'po_code' => $poCode,
                    'po_index' => $poIndex,
                    'po_product_type' => $poData['product_type'] ?? 'unknown',
                    'filtered_count' => count($filteredProducts),
                    'selected_products' => array_map(function($p) {
                        return ['id' => $p->id, 'name' => $p->name, 'qty' => $p->qty, 'price' => $p->price];
                    }, $filteredProducts)
                ]);
            }
            } // Close the else block from line 343
            
            // Convert products to array and ensure option field is included
            $productsArray = [];
            foreach ($products as $product) {
                $productArray = [
                    'id' => $product->id ?? null,
                    'order_id' => $product->order_id ?? null,
                    'product_id' => $product->product_id ?? null,
                    'name' => $product->name ?? null,
                    'qty' => $product->qty ?? null,
                    'price' => $product->price ?? null,
                    'price_original' => $product->priceOriginal ?? null,
                    'option' => $product->option ?? null, // CRITICAL: Ensure option is included
                    'uuid' => $product->uuid ?? null,
                ];
                $productsArray[] = $productArray;
            }
            
            // Add products to order object for frontend
            $order->products = $productsArray;
            
            // Also add products to poData for easier access in frontend
            if (empty($poData['products']) || !is_array($poData['products'])) {
                $poData['products'] = $productsArray;
            } else {
                // Ensure poData products also have option field
                foreach ($poData['products'] as &$poProduct) {
                    if (!isset($poProduct['option'])) {
                        // Try to find matching product from productsArray
                        foreach ($productsArray as $prod) {
                            if (isset($poProduct['id']) && $prod['id'] == $poProduct['id']) {
                                $poProduct['option'] = $prod['option'];
                                break;
                            }
                        }
                    }
                }
                unset($poProduct); // Unset reference
            }
            
            // Lấy production records của PO cụ thể (bao gồm distribution_id để chat)
            $poProductions = DB::table('productions')
                ->where('order_id', $orderId)
                ->where('po_code', $poCode)
                ->select('id', 'order_id', 'po_code', 'product_id', 'quantity', 'group', 'status', 'branch', 'distribution_id', 'assigned_user_id', 'assigned_user_type', 'created_at', 'updated_at')
                ->get();
            
            // Thêm productions vào poData
            $poData['productions'] = $poProductions->toArray();
            
            // Debug logging
            Log::info('PO Details Response', [
                'order_id' => $orderId,
                'po_code' => $poCode,
                'po_index' => $poIndex,
                'po_data' => $poData,
                'products_count' => count($products),
                'productions_count' => $poProductions->count(),
                'products' => $products,
                'order_po_codes' => $order->po_codes
            ]);
            
            // Debug: Log products with option field
            Log::info('PO Details - Products with option field', [
                'products_count' => count($productsArray),
                'products' => array_map(function($p) {
                    return [
                        'id' => $p['id'],
                        'name' => $p['name'],
                        'has_option' => !empty($p['option']),
                        'option_value' => $p['option'],
                        'option_type' => gettype($p['option'])
                    ];
                }, $productsArray)
            ]);
            
            // Check if order is manual order (created from backend)
            $isManualOrder = false;
            if ($order->notes) {
                $notes = is_string($order->notes) ? json_decode($order->notes, true) : $order->notes;
                if (is_array($notes) && isset($notes['manual_order']) && $notes['manual_order']) {
                    $isManualOrder = true;
                }
            }
            
            // ✅ Lấy thông tin file Excel từ bảng order_product_files
            $excelFileData = null;
            if ($correctOrderProductId) {
                $excelFile = \App\Models\OrderProductFile::where('order_product_id', $correctOrderProductId)
                    ->where('file_type', 'excel')
                    ->first();
                
                if ($excelFile) {
                    $excelFileData = [
                        'id' => $excelFile->id,
                        'file_name' => $excelFile->file_name,
                        'file_path' => $excelFile->file_path,
                        'file_size' => $excelFile->file_size,
                        'file_exists' => $excelFile->fileExists(),
                        'uploaded_at' => $excelFile->created_at ? $excelFile->created_at->format('Y-m-d H:i:s') : null,
                    ];
                }
            }
            
            // ✅ Kiểm tra sản phẩm có danh sách chi tiết (oligo_sequences hoặc gblock_items)
            $hasDetailList = false;
            foreach ($productsArray as $prod) {
                $opt = is_string($prod['option'] ?? null) ? json_decode($prod['option'], true) : ($prod['option'] ?? []);
                if (is_array($opt) && (
                    (!empty($opt['oligo_sequences']) && is_array($opt['oligo_sequences'])) ||
                    (!empty($opt['gblock_items']) && is_array($opt['gblock_items']))
                )) {
                    $hasDetailList = true;
                    break;
                }
            }

            $poLinePricing = null;
            if (! empty($productsArray[0])) {
                $poLinePricing = $this->buildPoModalLinePricing($productsArray[0]);
            }

            $cartTotal = (int) ($order->cart['cartTotal'] ?? 0);
            $discountAmt = (int) ($order->promotion['discount'] ?? 0);
            $discPctStored = isset($order->promotion['discount_percent']) ? (float) $order->promotion['discount_percent'] : null;
            $preVatOrder = $this->sumOrderPreVatSubtotal((int) $orderId);
            $discPct = ($discPctStored !== null && $discPctStored > 0)
                ? $discPctStored
                : ($preVatOrder > 0 && $discountAmt > 0 ? round($discountAmt / $preVatOrder * 100, 2) : null);
            $shipRaw = $order->shipping ?? 0;
            $shipFee = is_array($shipRaw) ? (int) ($shipRaw['fee'] ?? 0) : (int) $shipRaw;
            $vatAmtOrd = (float) ($order->vat_amount ?? 0);
            $totalPayable = $vatAmtOrd > 0
                ? (int) max(($cartTotal - $vatAmtOrd) + $vatAmtOrd + $shipFee, 0)
                : (int) max($cartTotal + $shipFee, 0);

            $orderCheckout = [
                'discount_amount' => $discountAmt,
                'discount_percent' => $discPct,
                'shipping_fee' => $shipFee,
                'total_payable' => $totalPayable,
                'pre_vat_subtotal_order' => $preVatOrder,
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'order' => $order,
                    'po_data' => $poData,
                    'po_index' => $poIndex, // Add po_index to response
                    'products' => $productsArray, // Use productsArray with option field included
                    'productions' => $poProductions, // Add productions for this specific PO
                    'is_manual_order' => $isManualOrder, // Add is_manual_order flag
                    'has_detail_list' => $hasDetailList, // ✅ Có danh sách oligo_sequences hoặc gblock_items
                    'excel_file' => $excelFileData, // ✅ Add Excel file info from database
                    'po_line_pricing' => $poLinePricing,
                    'order_checkout' => $orderCheckout,
                    'shipping_info' => [
                        'shipping_company' => $order->shipping_company,
                        'tracking_code' => $order->tracking_code,
                        'shipping_note' => $order->shipping_note,
                        'shipping_updated_at' => $order->shipping_updated_at
                    ]
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateShipping(Request $request)
    {
        $this->authorize('modules', 'order.index');
        
        $request->validate([
            'order_id' => 'required|integer',
            'po_code' => 'required|string',
            'po_index' => 'nullable|integer',
            'shipping_company' => 'required|string',
            'tracking_code' => 'required|string',
            'shipping_note' => 'nullable|string'
        ]);
        
        try {
            $orderId = $request->input('order_id');
            $poCode = $request->input('po_code');
            $poIndex = $request->input('po_index');
            $shippingCompany = $request->input('shipping_company');
            $trackingCode = $request->input('tracking_code');
            $shippingNote = $request->input('shipping_note') ?? '';
            
            $order = $this->orderRepository->getOrderById($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng'
                ], 404);
            }
            
            // Cập nhật mã vận đơn cho PO cụ thể trong po_codes
            $poCodes = $order->po_codes ? (is_array($order->po_codes) ? $order->po_codes : json_decode($order->po_codes, true)) : [];
            
            $poUpdated = false;
            
            // Nếu có po_index, cập nhật PO theo index
            if ($poIndex !== null) {
                if (isset($poCodes[$poIndex]) && $poCodes[$poIndex]['po_code'] === $poCode) {
                    $poCodes[$poIndex]['shipping_company'] = $shippingCompany;
                    $poCodes[$poIndex]['tracking_code'] = $trackingCode;
                    $poCodes[$poIndex]['shipping_note'] = $shippingNote;
                    $poCodes[$poIndex]['shipping_updated_at'] = now()->format('Y-m-d H:i:s');
                    $poUpdated = true;
                }
            } else {
                // Fallback: tìm PO đầu tiên có po_code trùng khớp
                foreach ($poCodes as &$po) {
                    if ($po['po_code'] === $poCode) {
                        $po['shipping_company'] = $shippingCompany;
                        $po['tracking_code'] = $trackingCode;
                        $po['shipping_note'] = $shippingNote;
                        $po['shipping_updated_at'] = now()->format('Y-m-d H:i:s');
                        $poUpdated = true;
                        break;
                    }
                }
            }
            
            if (!$poUpdated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy PO code trong đơn hàng'
                ], 404);
            }
            
            // Refresh order từ database để loại bỏ các virtual attributes
            // Điều này đảm bảo không có thuộc tính ảo nào được lưu vào database
            $order->refresh();
            
            // Cập nhật po_codes với thông tin vận chuyển mới
            $order->po_codes = $poCodes;
            
            // Cập nhật thông tin vận chuyển chung cho đơn hàng (fallback)
            $order->shipping_company = $shippingCompany;
            $order->tracking_code = $trackingCode;
            $order->shipping_note = $shippingNote;
            $order->shipping_updated_at = now();
            
            // Tự động chuyển trạng thái sang "Đang giao hàng" khi có mã vận đơn
            $order->delivery = 'shipping';
            
            // Loại bỏ các thuộc tính ảo (virtual attributes) trước khi save
            // Để tránh lỗi SQL khi cố gắng lưu các cột không tồn tại trong database
            $virtualAttributes = ['ward_name', 'district_name', 'province_name'];
            foreach ($virtualAttributes as $attr) {
                if (isset($order->attributes[$attr])) {
                    unset($order->attributes[$attr]);
                }
                if (property_exists($order, $attr)) {
                    unset($order->$attr);
                }
            }
            
            // Sử dụng update() thay vì save() để chỉ update các cột cụ thể
            // Điều này tránh việc Laravel cố gắng lưu các virtual attributes
            $order->update([
                'po_codes' => $poCodes,
                'shipping_company' => $shippingCompany,
                'tracking_code' => $trackingCode,
                'shipping_note' => $shippingNote,
                'shipping_updated_at' => now(),
                'delivery' => 'shipping'
            ]);
            
            // Tự động cập nhật trạng thái production sang "Chờ giao hàng" cho PO cụ thể
            $this->updateProductionStatusToDelivering($order, $poCode);
            
            Log::info('PO shipping updated and productions status changed to delivering', [
                'order_id' => $order->id,
                'po_code' => $poCode,
                'tracking_code' => $trackingCode,
                'delivery_status' => 'shipping'
            ]);
            
            // Gửi email thông báo mã vận đơn cho khách hàng
            try {
                // ✅ Sử dụng email người đặt hàng, không phải email người nhận
                $payerEmail = $order->getPayerEmail();
                Mail::to($payerEmail)->send(new \App\Mail\OrderShippingMail(
                    $order, 
                    $shippingCompany, 
                    $trackingCode, 
                    $shippingNote,
                    now(),
                    $poCode
                ));
            } catch (\Exception $mailEx) {
                Log::error('Gửi email mã vận đơn thất bại: ' . $mailEx->getMessage(), [
                    'order_id' => $order->id,
                    'po_code' => $poCode,
                    'tracking_code' => $trackingCode
                ]);
                // Không throw exception để không ảnh hưởng đến việc cập nhật shipping
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Cập nhật thông tin vận đơn cho PO ' . $poCode . ' thành công'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cập nhật trạng thái production sang "Chờ giao hàng" khi có mã vận đơn cho PO cụ thể
     */
    private function updateProductionStatusToDelivering($order, $poCode = null)
    {
        try {
            $productions = $order->productions;
            
            if ($productions->isEmpty()) {
                return;
            }
            
            // Chỉ cập nhật những production đã hoàn thành
            foreach ($productions as $production) {
                if ($production->status === 'completed') {
                    // Nếu có poCode, chỉ cập nhật production có PO code tương ứng
                    if ($poCode && $production->po_code !== $poCode) {
                        continue;
                    }
                    
                    $production->update(['status' => 'waiting_delivery']);
                    
                    Log::info('Production status changed to waiting_delivery', [
                        'production_id' => $production->id,
                        'order_id' => $order->id,
                        'po_code' => $poCode,
                        'tracking_code' => $order->tracking_code
                    ]);
                }
            }
            
        } catch (\Exception $e) {
            Log::error('Failed to update production status to delivering', [
                'order_id' => $order->id,
                'po_code' => $poCode,
                'error' => $e->getMessage()
            ]);
            // Không throw exception để không ảnh hưởng đến việc cập nhật shipping
        }
    }

    public function getProductDetail(Request $request)
    {
        $this->authorize('modules', 'order.index');
        
        $orderId = $request->input('order_id');
        $poCode = $request->input('po_code');
        $poIndex = $request->input('po_index', 0);
        
        if (!$orderId || !$poCode) {
            return response()->json([
                'success' => false,
                'message' => 'Thiếu thông tin order_id hoặc po_code'
            ], 400);
        }
        
        try {
            $order = $this->orderRepository->getOrderById($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng'
                ], 404);
            }
            
            // Find PO data first using po_index to identify the specific PO
            $poData = null;
            if ($order->po_codes && is_array($order->po_codes)) {
                // Use po_index to find the specific PO data
                if (isset($order->po_codes[$poIndex]) && $order->po_codes[$poIndex]['po_code'] === $poCode) {
                    $poData = $order->po_codes[$poIndex];
                } else {
                    // Fallback: search by po_code (for backward compatibility)
                    foreach ($order->po_codes as $po) {
                        if ($po['po_code'] === $poCode) {
                            $poData = $po;
                            break;
                        }
                    }
                }
            } elseif ($order->po_code === $poCode) {
                $poData = [
                    'po_code' => $poCode,
                    'product_type' => 'unknown',
                    'product_count' => 1,
                    'products' => []
                ];
            }
            
            if (!$poData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy thông tin PO'
                ], 404);
            }
            
            // Get products data filtered by PO code
            $products = [];
            if (isset($poData['products']) && is_array($poData['products']) && !empty($poData['products'])) {
                // If PO data already contains products, use them
                $products = $poData['products'];
            } else {
                // Fallback: get products from order_product table that match this PO code
                // This is more accurate than getting all products
                $allProducts = DB::table('order_product')
                    ->where('order_id', $orderId)
                    ->select('id', 'order_id', 'product_id', 'name', 'qty', 'price', 'option')
                    ->get();
                
                // If we have product_type in poData, try to filter by it
                if (isset($poData['product_type'])) {
                    $filteredProducts = [];
                    foreach ($allProducts as $product) {
                        // Check if this product matches the PO's product type
                        if ($this->productMatchesPOType($product, $poData['product_type'])) {
                            $filteredProducts[] = $product;
                        }
                    }
                    
                    // If no products matched the filter, use all products as fallback
                    if (empty($filteredProducts)) {
                        Log::warning('No products matched PO type filter in getProductDetail, using all products as fallback', [
                            'po_product_type' => $poData['product_type'],
                            'total_products' => count($allProducts)
                        ]);
                        $products = $allProducts->toArray();
                    } else {
                        // For multiple products of same type, we need to select the right one based on PO index
                        // Count how many PO codes of the same type come before this one
                        $sameTypeCount = 0;
                        for ($i = 0; $i < $poIndex; $i++) {
                            if (isset($order->po_codes[$i]) && $order->po_codes[$i]['product_type'] === $poData['product_type']) {
                                $sameTypeCount++;
                            }
                        }
                        
                        // Select the product at the same position within the filtered products
                        if (isset($filteredProducts[$sameTypeCount])) {
                            $products = [$filteredProducts[$sameTypeCount]];
                        } else {
                            // Fallback to first product if index is out of bounds
                            $products = [$filteredProducts[0]];
                        }
                    }
                } else {
                    $products = $allProducts->toArray();
                }
            }
            
            // Add products to order object for frontend
            $order->products = $products;
            
            return response()->json([
                'success' => true,
                'data' => [
                    'order' => $order,
                    'po_data' => $poData
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('modules', 'order.index');
        
        $orderId = $request->input('order_id');
        $poCode = $request->input('po_code');
        
        if (!$orderId || !$poCode) {
            return back()->with('error', $this->tExcel('order.error_missing_order_or_po', 'Thieu thong tin order_id hoac po_code'));
        }
        
        try {
            $order = $this->orderRepository->getOrderById($orderId);
            if (!$order) {
                return back()->with('error', $this->tExcel('order.error_order_not_found', 'Khong tim thay don hang'));
            }
            
            // Find PO data
            $poData = null;
            if ($order->po_codes && is_array($order->po_codes)) {
                foreach ($order->po_codes as $po) {
                    if ($po['po_code'] === $poCode) {
                        $poData = $po;
                        break;
                    }
                }
            } elseif ($order->po_code === $poCode) {
                $poData = [
                    'po_code' => $poCode,
                    'product_type' => 'unknown',
                    'product_count' => 1,
                    'products' => []
                ];
            }
            
            if (!$poData) {
                return back()->with('error', $this->tExcel('order.error_po_not_found', 'Khong tim thay thong tin PO'));
            }
            
            // Tạo file Excel
            $filename = 'PO_' . $poCode . '_' . date('Y-m-d_H-i-s') . '.xlsx';
            
            // Set headers for download
            return response()->streamDownload(function() use ($order, $poData) {
                $this->generateExcelContent($order, $poData);
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
            ]);
            
        } catch (\Exception $e) {
            return back()->with('error', $this->tExcel('order.error_export_failed', 'Co loi xay ra') . ': ' . $e->getMessage());
        }
    }
    
    private function generateExcelContent($order, $poData)
    {
        // Tạo nội dung Excel đúng định dạng XML
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<?mso-application progid="Excel.Sheet"?>';
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"';
        echo ' xmlns:o="urn:schemas-microsoft-com:office:office"';
        echo ' xmlns:x="urn:schemas-microsoft-com:office:excel"';
        echo ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"';
        echo ' xmlns:html="http://www.w3.org/TR/REC-html40">';
        
        // Styles
        echo '<Styles>';
        echo '<Style ss:ID="Header">';
        echo '<Font ss:Bold="1"/>';
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>';
        echo '<Interior ss:Color="#CCCCCC" ss:Pattern="Solid"/>';
        echo '</Style>';
        echo '<Style ss:ID="Title">';
        echo '<Font ss:Bold="1" ss:Size="14"/>';
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>';
        echo '</Style>';
        echo '<Style ss:ID="Currency">';
        echo '<NumberFormat ss:Format="#,##0"/>';
        echo '<Alignment ss:Horizontal="Right"/>';
        echo '</Style>';
        echo '</Styles>';
        
        echo '<Worksheet ss:Name="' . htmlspecialchars($this->tExcel('order.sheet_po_details', 'PO Details'), ENT_XML1, 'UTF-8') . '">';
        echo '<Table>';
        
        // Column widths
        echo '<Column ss:Width="120"/>'; // Mã đơn hàng
        echo '<Column ss:Width="100"/>'; // Mã PO
        echo '<Column ss:Width="150"/>'; // Khách hàng
        echo '<Column ss:Width="120"/>'; // SĐT
        echo '<Column ss:Width="200"/>'; // Email
        echo '<Column ss:Width="300"/>'; // Địa chỉ
        echo '<Column ss:Width="120"/>'; // Loại sản phẩm
        echo '<Column ss:Width="100"/>'; // Số lượng
        echo '<Column ss:Width="120"/>'; // Trạng thái
        echo '<Column ss:Width="120"/>'; // Phương thức
        
        // Header row
        echo '<Row>';
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_order_code', 'Ma don hang'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_po_code', 'Ma PO'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_customer', 'Khach hang'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_phone', 'SDT'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Email</Data></Cell>';
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_address', 'Dia chi'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_product_type', 'Loai san pham'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_qty', 'So luong'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('common.status', 'Trang thai'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_payment_method', 'Phuong thuc'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '</Row>';
        
        // Data row
        echo '<Row>';
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($order->code ?? '') . '</Data></Cell>';
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($poData['po_code'] ?? '') . '</Data></Cell>';
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($order->fullname ?? '') . '</Data></Cell>';
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($order->phone ?? '') . '</Data></Cell>';
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($order->email ?? '') . '</Data></Cell>';
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($order->address ?? '') . '</Data></Cell>';
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($poData['product_type'] ?? 'N/A') . '</Data></Cell>';
        echo '<Cell><Data ss:Type="Number">' . ($poData['product_count'] ?? 0) . '</Data></Cell>';
        echo '<Cell><Data ss:Type="String">' . ($order->confirm === 'confirm'
            ? htmlspecialchars($this->tExcel('order.status_confirmed', 'Da xac nhan'), ENT_XML1, 'UTF-8')
            : htmlspecialchars($this->tExcel('order.status_unprocessed', 'Chua xu ly'), ENT_XML1, 'UTF-8')) . '</Data></Cell>';
        echo '<Cell><Data ss:Type="String">' . ($order->method === 'debt'
            ? htmlspecialchars($this->tExcel('order.payment_debt', 'Cong no'), ENT_XML1, 'UTF-8')
            : htmlspecialchars($order->method ?? '')) . '</Data></Cell>';
        echo '</Row>';
        
        // Thêm chi tiết sản phẩm nếu có
        if (isset($poData['products']) && is_array($poData['products']) && count($poData['products']) > 0) {
            echo '<Row></Row>'; // Empty row
            echo '<Row>';
            echo '<Cell ss:StyleID="Title" ss:MergeAcross="4"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.title_product_details', 'Chi tiet san pham'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
            echo '</Row>';
            
            // Product header
            echo '<Row>';
            echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('common.no', 'STT'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
            echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_product_name', 'Ten san pham'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
            echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_qty', 'So luong'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
            echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_price', 'Gia'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
            echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('order.header_amount', 'Thanh tien'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
            echo '</Row>';
            
            foreach ($poData['products'] as $index => $product) {
                $subtotal = (($product['qty'] ?? 0) * ($product['price'] ?? 0));
                echo '<Row>';
                echo '<Cell><Data ss:Type="Number">' . ($index + 1) . '</Data></Cell>';
                echo '<Cell><Data ss:Type="String">' . htmlspecialchars($product['name'] ?? 'N/A') . '</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">' . ($product['qty'] ?? 0) . '</Data></Cell>';
                echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . ($product['price'] ?? 0) . '</Data></Cell>';
                echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . $subtotal . '</Data></Cell>';
                echo '</Row>';
            }
        }
        
        echo '</Table>';
        echo '</Worksheet>';
        echo '</Workbook>';
    }

    /**
     * Chuẩn hóa request để lưu báo giá (bỏ file upload).
     */
    private function sanitizeQuotePayloadForStorage(Request $request): array
    {
        $data = $request->except(['_token']);
        if (!empty($data['products']) && is_array($data['products'])) {
            foreach ($data['products'] as $i => $p) {
                if ($request->hasFile("products.$i.image")) {
                    unset($data['products'][$i]['image']);
                }
                if (!empty($data['products'][$i]['image']) && is_array($data['products'][$i]['image'])) {
                    unset($data['products'][$i]['image']);
                }
            }
        }

        return $data;
    }

    /**
     * Mã báo giá: STT.yymmdd.Bao Gia - Ten KH ASCII (vd: 4.260330.Bao Gia - Dang Mai Quoc Tuan).
     */
    private function buildPriceQuoteCode(int $id, string $fullname): string
    {
        $date = now()->format('ymd');
        $name = trim($fullname);
        $name = Str::ascii($name);
        $name = preg_replace('/[^A-Za-z0-9\s\-]/', '', (string) $name);
        $name = preg_replace('/\s+/', ' ', $name);
        $name = trim($name);
        if ($name === '') {
            $name = 'Khach hang';
        }
        $prefix = $id . '.' . $date . '.Bao Gia - ';
        $maxLen = 255 - strlen($prefix);
        if ($maxLen < 1) {
            return substr($prefix, 0, 255);
        }
        if (strlen($name) > $maxLen) {
            $name = substr($name, 0, $maxLen);
        }

        return $prefix . $name;
    }

    /**
     * Gắn báo giá với đơn hàng vừa tạo (từ luồng "Mở tạo đơn" trong Quản lý báo giá).
     */
    private function markPriceQuoteConvertedFromRequest(Request $request, $order): void
    {
        $raw = $request->input('price_quote_id');
        if ($raw === null || $raw === '') {
            return;
        }
        $quote = PriceQuote::query()->find((int) $raw);
        if ($quote === null || $quote->order_id !== null) {
            return;
        }
        $quote->order_id = $order->id;
        $quote->converted_at = now();
        $quote->save();
    }

    private function persistPriceQuoteFromExportFile(Request $request, string $tempFileAbsolute): ?PriceQuote
    {
        if (!is_readable($tempFileAbsolute)) {
            return null;
        }
        try {
            $payload = $this->sanitizeQuotePayloadForStorage($request);
            $relative = 'price-quotes/' . now()->format('Y/m') . '/' . Str::random(32) . '.xlsx';
            Storage::disk('public')->put($relative, file_get_contents($tempFileAbsolute));

            $quote = new PriceQuote();
            $quote->customer_label = $request->input('fullname');
            $quote->phone = $request->input('phone');
            $admin = function_exists('currentAdminUser') ? currentAdminUser() : null;
            $quote->creator_name = $admin ? (string) ($admin->name ?? '') : null;
            $quote->form_payload = $payload;
            $quote->excel_file_path = $relative;
            $quote->save();
            $quote->code = $this->buildPriceQuoteCode(
                (int) $quote->id,
                (string) $request->input('fullname', '')
            );
            $quote->save();

            return $quote;
        } catch (\Throwable $e) {
            Log::error('persistPriceQuoteFromExportFile: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return null;
        }
    }

    /**
     * @param  \Symfony\Component\HttpFoundation\BinaryFileResponse  $response
     */
    private function applyPriceQuoteHeaders($response, ?PriceQuote $quote): void
    {
        if ($quote) {
            // Response headers must be ASCII; raw UTF-8 (e.g. Vietnamese name) is mangled by browsers.
            $response->headers->set(
                'X-Price-Quote-Code',
                base64_encode((string) ($quote->code ?? ''))
            );
            $response->headers->set('X-Price-Quote-Id', (string) $quote->id);
        }
    }

    /**
     * Xuất Excel báo giá từ form tạo đơn hàng (chưa lưu vào DB)
     */
    public function exportQuoteFromForm(Request $request)
    {
        $this->authorize('modules', 'order.index');
        
        try {
            // Validate các trường cơ bản (relaxed để cho phép export ngay cả khi thiếu một số trường)
            $request->validate([
                'fullname' => 'required|string|max:255',
                'phone' => 'required|string',
                'email' => 'required|email',
                'address' => 'required|string',
                'province_id' => 'required|string',
                'products' => 'required|array|min:1',
                'products.*.name' => 'required|string',
                'products.*.qty' => 'required|integer|min:1',
                'products.*.price' => 'required|numeric|min:0',
            ], [
                'fullname.required' => 'Vui lòng nhập họ và tên.',
                'phone.required' => 'Vui lòng nhập số điện thoại.',
                'email.required' => 'Vui lòng nhập email.',
                'email.email' => 'Email không đúng định dạng.',
                'address.required' => 'Vui lòng nhập địa chỉ.',
                'province_id.required' => 'Vui lòng chọn Tỉnh/Thành phố.',
                'products.required' => 'Vui lòng thêm ít nhất một sản phẩm.',
                'products.min' => 'Vui lòng thêm ít nhất một sản phẩm.',
                'products.*.name.required' => 'Vui lòng nhập tên sản phẩm.',
                'products.*.qty.required' => 'Vui lòng nhập số lượng.',
                'products.*.price.required' => 'Vui lòng nhập giá sản phẩm.',
            ]);
            
            $templatePath = public_path('templates/template-baogia.xlsx');

            if (file_exists($templatePath) && is_readable($templatePath)) {
                try {
                    $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
                    if ($tempFile === false) {
                        return back()->with('error', __('messages.error.temp_transaction_create_failed'))->withInput();
                    }
                    $customer = $this->buildCustomerArrayForQuoteExport($request);
                    $products = $this->buildProductsArrayForQuoteExport($request);
                    $totals   = $this->buildTotalsForQuoteExport($request);
                    (new BaoGiaTemplateExportService())
                        ->loadTemplate($templatePath)
                        ->fillCustomer($customer)
                        ->fillProducts($products)
                        ->fillDiscountAndSummary(
                            $totals['discount_percent'],
                            $totals['discount_amount'],
                            $totals['cart_subtotal'],
                            $totals['shipping_fee'],
                            $totals['total_payable']
                        )
                        ->save($tempFile);
                    ExcelExportLocalizer::localizeXlsxFile($tempFile);

                    // Dọn dẹp temp image files sau khi đã lưu Excel
                    foreach ($products as $p) {
                        foreach ($p['images'] ?? [] as $imgTmp) {
                            if (file_exists($imgTmp)) @unlink($imgTmp);
                        }
                    }

                    $quote = $this->persistPriceQuoteFromExportFile($request, $tempFile);
                    $downloadFilename = ($quote && ! empty($quote->code))
                        ? $quote->code . '.xlsx'
                        : ('BaoGia_' . date('Y-m-d_H-i-s') . '.xlsx');
                    $response = response()->download($tempFile, $downloadFilename, [
                        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ])->deleteFileAfterSend(true);
                    $this->applyPriceQuoteHeaders($response, $quote);

                    return $response;
                } catch (\Exception $e) {
                    if (isset($tempFile) && file_exists($tempFile)) {
                        @unlink($tempFile);
                    }
                    Log::error('Export quote from template failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
                    return back()->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]))->withInput();
                }
            }

            $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
            if ($tempFile === false) {
                return back()->with('error', 'Cannot create temporary file')->withInput();
            }
            if (!class_exists('ZipArchive')) {
                return back()->with('error', 'ZipArchive extension is not installed')->withInput();
            }
            $zip = new \ZipArchive();
            if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                @unlink($tempFile);
                return back()->with('error', 'Cannot create Excel file')->withInput();
            }
            try {
                $this->generateQuoteXlsxFromFormData($zip, $request);
                $zip->close();
                $quote = $this->persistPriceQuoteFromExportFile($request, $tempFile);
                $downloadFilename = ($quote && ! empty($quote->code))
                    ? $quote->code . '.xlsx'
                    : ('BaoGia_' . date('Y-m-d_H-i-s') . '.xlsx');
                $response = response()->download($tempFile, $downloadFilename, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ])->deleteFileAfterSend(true);
                $this->applyPriceQuoteHeaders($response, $quote);

                return $response;
            } catch (\Exception $e) {
                if ($zip->numFiles > 0) {
                    @$zip->close();
                }
                if (file_exists($tempFile)) {
                    @unlink($tempFile);
                }
                Log::error('Export quote from form failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
                return back()->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]))->withInput();
            }
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Trả về JSON response khi validation fail (cho AJAX request)
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'message' => 'Vui lòng kiểm tra lại thông tin đã nhập.',
                    'errors' => $e->errors()
                ], 422);
            }
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Export quote from form failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]))->withInput();
        }
    }

    /**
     * Xuất Excel báo giá từ dữ liệu đơn hàng đã lưu (màn chi tiết đơn).
     */
    public function exportQuoteFromOrderDetail($id)
    {
        $this->authorize('modules', 'order.index');

        $order = $this->orderRepository->getOrderById($id);
        if (! $order) {
            abort(404);
        }

        $formProductRows = [];
        $productsExport = [];
        foreach (DB::table('order_product')->where('order_id', $order->id)->orderBy('id')->get() as $opRow) {
            $p = $this->orderProductRowToFormProductArray($opRow, $order);
            if ($p === null) {
                continue;
            }
            foreach ($this->expandFormProductRowsForQuoteExport($p) as $pRow) {
                $formProductRows[] = $pRow;
                $row = $this->buildQuoteProductRowFromFormProductArray($pRow, count($productsExport), null);
                if ($row !== null) {
                    $productsExport[] = $row;
                }
            }
        }
        if (empty($productsExport)) {
            return redirect()
                ->route('order.detail', ['id' => $id])
                ->with('error', __('order.backend.detail.export_quote_no_products'));
        }

        try {
            if (function_exists('set_time_limit')) {
                set_time_limit(0);
            }

            $syntheticRequest = Request::create('/', 'POST', $this->buildSyntheticQuotePayloadForOrderExport($order, $formProductRows));
            $customer = $this->buildCustomerArrayForQuoteExport($syntheticRequest);
            $totals = $this->buildTotalsForQuoteExport($syntheticRequest);

            $templatePath = public_path('templates/template-baogia.xlsx');
            $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
            if ($tempFile === false) {
                $this->cleanupQuoteExportTempImages($productsExport);

                return redirect()
                    ->route('order.detail', ['id' => $id])
                    ->with('error', __('messages.error.temp_transaction_create_failed'));
            }

            if (file_exists($templatePath) && is_readable($templatePath)) {
                try {
                    (new BaoGiaTemplateExportService())
                        ->loadTemplate($templatePath)
                        ->fillCustomer($customer)
                        ->fillProducts($productsExport)
                        ->fillDiscountAndSummary(
                            $totals['discount_percent'],
                            $totals['discount_amount'],
                            $totals['cart_subtotal'],
                            $totals['shipping_fee'],
                            $totals['total_payable']
                        )
                        ->save($tempFile);
                    ExcelExportLocalizer::localizeXlsxFile($tempFile);

                    $this->cleanupQuoteExportTempImages($productsExport);

                    $quote = $this->persistPriceQuoteFromExportFile($syntheticRequest, $tempFile);
                    if ($quote) {
                        $quote->order_id = $order->id;
                        $quote->save();
                    }

                    $downloadFilename = ($quote && ! empty($quote->code))
                        ? $quote->code . '.xlsx'
                        : ('BaoGia_Don' . $order->id . '_' . date('Y-m-d_H-i-s') . '.xlsx');
                    $response = response()->download($tempFile, $downloadFilename, [
                        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ])->deleteFileAfterSend(true);
                    $this->applyPriceQuoteHeaders($response, $quote);

                    return $response;
                } catch (\Exception $e) {
                    $this->cleanupQuoteExportTempImages($productsExport);
                    if (isset($tempFile) && file_exists($tempFile)) {
                        @unlink($tempFile);
                    }
                    Log::error('Export quote from order detail (template) failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString(), 'order_id' => $order->id]);

                    return redirect()
                        ->route('order.detail', ['id' => $id])
                        ->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]));
                }
            }

            if (! class_exists('ZipArchive')) {
                $this->cleanupQuoteExportTempImages($productsExport);

                return redirect()
                    ->route('order.detail', ['id' => $id])
                    ->with('error', 'ZipArchive extension is not installed');
            }
            $zip = new \ZipArchive();
            if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                $this->cleanupQuoteExportTempImages($productsExport);
                @unlink($tempFile);

                return redirect()
                    ->route('order.detail', ['id' => $id])
                    ->with('error', 'Cannot create Excel file');
            }
            try {
                $this->generateQuoteXlsxFromFormData($zip, $syntheticRequest);
                $zip->close();

                $this->cleanupQuoteExportTempImages($productsExport);

                $quote = $this->persistPriceQuoteFromExportFile($syntheticRequest, $tempFile);
                if ($quote) {
                    $quote->order_id = $order->id;
                    $quote->save();
                }
                $downloadFilename = ($quote && ! empty($quote->code))
                    ? $quote->code . '.xlsx'
                    : ('BaoGia_Don' . $order->id . '_' . date('Y-m-d_H-i-s') . '.xlsx');
                $response = response()->download($tempFile, $downloadFilename, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ])->deleteFileAfterSend(true);
                $this->applyPriceQuoteHeaders($response, $quote);

                return $response;
            } catch (\Exception $e) {
                if (isset($zip) && $zip->numFiles > 0) {
                    @$zip->close();
                }
                if (file_exists($tempFile)) {
                    @unlink($tempFile);
                }
                $this->cleanupQuoteExportTempImages($productsExport);
                Log::error('Export quote from order detail (fallback) failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString(), 'order_id' => $order->id]);

                return redirect()
                    ->route('order.detail', ['id' => $id])
                    ->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]));
            }
        } catch (\Exception $e) {
            $this->cleanupQuoteExportTempImages($productsExport);
            Log::error('Export quote from order detail failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'order_id' => $id,
            ]);

            return redirect()
                ->route('order.detail', ['id' => $id])
                ->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]));
        }
    }

    private function cleanupQuoteExportTempImages(array $productsExport): void
    {
        foreach ($productsExport as $p) {
            foreach ($p['images'] ?? [] as $imgTmp) {
                if (is_string($imgTmp) && file_exists($imgTmp)) {
                    @unlink($imgTmp);
                }
            }
        }
    }

    /**
     * Request giả lập để tái sử dụng buildCustomerArrayForQuoteExport / buildTotalsForQuoteExport / persistPriceQuoteFromExportFile.
     *
     * @param  array<int, array<string, mixed>>  $formProductRows  Cùng cấu trúc input products[] như form đơn tay (orderProductRowToFormProductArray).
     */
    private function buildSyntheticQuotePayloadForOrderExport(Order $order, array $formProductRows): array
    {
        $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
        if (! is_array($notes)) {
            $notes = [];
        }

        $differentShipping = ! empty($notes['different_shipping_address']) && $notes['different_shipping_address'];

        $promo = is_array($order->promotion) ? $order->promotion : (json_decode($order->promotion ?? '[]', true) ?: []);

        $shippingRaw = $order->shipping ?? 0;
        $shippingFee = is_array($shippingRaw) ? (float) ($shippingRaw['fee'] ?? 0) : (float) $shippingRaw;

        $payload = [
            'fullname' => $order->fullname,
            'phone' => $order->phone,
            'email' => $order->email,
            'company' => $order->company ?? '',
            'address' => $order->address ?? '',
            'province_id' => $order->province_id,
            'ward_id' => $order->ward_id,
            'different_shipping_address' => $differentShipping ? '1' : '0',
            'vat_invoice' => $order->vat_invoice ? '1' : '0',
            'tax_company_name' => $order->tax_company_name ?? '',
            'tax_code' => $order->tax_code ?? '',
            'tax_address' => $order->tax_address ?? '',
            'delivery_type' => $order->delivery_type ?? 'standard',
            'promotion' => [
                'discount' => (float) ($promo['discount'] ?? 0),
                'discount_percent' => (float) ($promo['discount_percent'] ?? 0),
            ],
            'custom_shipping' => (string) $shippingFee,
            'products' => [],
        ];

        $cartSnapshot = is_array($order->cart) ? $order->cart : (json_decode($order->cart ?? '[]', true) ?: []);
        if (is_array($cartSnapshot)) {
            if (isset($cartSnapshot['cartSubtotal']) && is_numeric($cartSnapshot['cartSubtotal'])) {
                $payload['force_cart_subtotal'] = (float) $cartSnapshot['cartSubtotal'];
            }
            if (isset($cartSnapshot['cartTotal']) && is_numeric($cartSnapshot['cartTotal'])) {
                // Ưu tiên tổng đã chốt trên đơn để tránh sai số khi tái tính từ dữ liệu biến thể/giá đã gồm VAT.
                $payload['force_total_payable'] = (float) $cartSnapshot['cartTotal'];
            }
        }

        if ($differentShipping) {
            $pi = $notes['payment_info'] ?? [];
            $si = $notes['shipping_info'] ?? [];
            if (! empty($pi['fullname'])) {
                $payload['fullname'] = $pi['fullname'];
            }
            if (! empty($pi['phone'])) {
                $payload['phone'] = $pi['phone'];
            }
            if (! empty($pi['email'])) {
                $payload['email'] = $pi['email'];
            }
            if (isset($pi['company'])) {
                $payload['company'] = $pi['company'];
            }
            if (isset($pi['address'])) {
                $payload['address'] = $pi['address'];
            }
            if (isset($pi['province_id'])) {
                $payload['province_id'] = $pi['province_id'];
            }
            if (isset($pi['ward_id'])) {
                $payload['ward_id'] = $pi['ward_id'];
            }
            $payload['shipping_fullname'] = $si['fullname'] ?? '';
            $payload['shipping_phone'] = $si['phone'] ?? '';
            $payload['shipping_email'] = $si['email'] ?? '';
            $payload['shipping_company'] = $si['company'] ?? '';
            $payload['shipping_address'] = $si['address'] ?? '';
            $payload['shipping_province_id'] = $si['province_id'] ?? null;
            $payload['shipping_ward_id'] = $si['ward_id'] ?? null;
        }

        foreach ($formProductRows as $p) {
            $opt = is_array($p['option'] ?? null) ? $p['option'] : [];
            $payload['products'][] = [
                'name' => $p['name'],
                'qty' => $p['qty'],
                'price' => $p['price'],
                'vat_rate' => $p['vat_rate'],
                'price_includes_vat' => !empty($p['price_includes_vat']),
                'product_type' => $p['product_type'] ?? 'equipment',
                'product_catalogue_id' => $p['product_catalogue_id'] ?? null,
                'mo_ta' => $p['mo_ta'] ?? '',
                'dvt' => $p['dvt'] ?? '',
                'brand' => $p['brand'] ?? '',
                'option' => is_array($opt) ? json_encode($opt) : (string) ($p['option'] ?? ''),
            ];
        }

        return $payload;
    }

    /**
     * VAT % cho báo giá: option → biến thể (vatRate) → mặc định 10.
     */
    private function resolveQuoteVatRateFromOrderProductOption(array $opt, float $default = 10.0): float
    {
        if (isset($opt['vat_rate']) && is_numeric($opt['vat_rate'])) {
            return (float) $opt['vat_rate'];
        }
        $sv = $opt['selected_variants'][0] ?? null;
        if (is_array($sv) && isset($sv['vatRate']) && is_numeric($sv['vatRate'])) {
            return (float) $sv['vatRate'];
        }

        return $default;
    }

    /**
     * Suy ra VAT từ dữ liệu order_product khi option không có vat_rate.
     * Ưu tiên công thức theo tổng dòng: (price / qty) / priceOriginal - 1.
     */
    private function inferVatRateFromOrderProductPrice(float $priceWithVat, float $priceOriginal, int $qty, float $default = 10.0): float
    {
        if ($priceWithVat <= 0 || $priceOriginal <= 0) {
            return $default;
        }
        $baseUnit = $priceOriginal;
        $grossUnit = $priceWithVat / max($qty, 1);

        // Trường hợp price lưu theo đơn giá đã VAT thay vì tổng dòng.
        if ($grossUnit <= 0 || $grossUnit < ($baseUnit * 0.5)) {
            $grossUnit = $priceWithVat;
        }

        if ($grossUnit <= 0 || $baseUnit <= 0) {
            return $default;
        }

        $rate = (($grossUnit / $baseUnit) - 1.0) * 100.0;
        if (! is_finite($rate) || $rate < 0 || $rate > 50) {
            return $default;
        }

        // Snap về các mức VAT phổ biến để tránh sai số lẻ từ DB.
        foreach ([0.0, 5.0, 8.0, 10.0] as $known) {
            if (abs($rate - $known) <= 0.5) {
                return $known;
            }
        }

        return round($rate, 2);
    }

    /**
     * Đơn có nhiều biến thể → tách thành nhiều dòng (giống dữ liệu đầy đủ trên form + JSON biến thể).
     * Hỗ trợ selected_variants_json khi export từ form (POST).
     *
     * @param  array<string, mixed>  $p
     * @return array<int, array<string, mixed>>
     */
    private function expandFormProductRowsForQuoteExport(array $p): array
    {
        if (! empty($p['selected_variants_json']) && is_string($p['selected_variants_json'])) {
            $decoded = json_decode($p['selected_variants_json'], true);
            if (is_array($decoded) && $decoded !== []) {
                if (! isset($p['option']) || ! is_array($p['option'])) {
                    $p['option'] = [];
                }
                $p['option']['multiple_variants'] = true;
                $p['option']['selected_variants'] = $decoded;
            }
        }

        $opt = isset($p['option']) && is_array($p['option']) ? $p['option'] : [];
        if (empty($opt['multiple_variants']) || empty($opt['selected_variants']) || ! is_array($opt['selected_variants'])) {
            return [$p];
        }

        $baseName = trim((string) ($p['name'] ?? ''));
        $rows = [];
        foreach ($opt['selected_variants'] as $v) {
            if (! is_array($v)) {
                continue;
            }
            $vr = isset($v['vatRate']) && $v['vatRate'] !== '' && is_numeric($v['vatRate'])
                ? (float) $v['vatRate']
                : (float) ($p['vat_rate'] ?? 10);
            $vq = max(1, (int) ($v['quantity'] ?? $p['qty'] ?? 1));
            $grossUnit = isset($v['price']) ? (float) $v['price'] : 0.0;
            // Giữ đúng đơn giá đang lưu trên đơn (không tự quy đổi theo VAT ở bước tách variant),
            // để export báo giá khớp giá thực tế hiển thị trong chi tiết đơn.
            $unitEx = $grossUnit > 0 ? $grossUnit : 0.0;
            $code = (string) ($v['code'] ?? '');
            $spec = (string) ($v['spec'] ?? '');
            $delivery = (string) ($v['delivery'] ?? '');
            $mo = trim(($code !== '' ? $code . "\n" : '') . ($spec !== '' ? $spec . "\n" : '') . $delivery);

            $copy = $p;
            $copy['name'] = trim($baseName . ($code !== '' ? ' — ' . $code : ''));
            $copy['qty'] = $vq;
            $copy['price'] = $unitEx;
            $copy['vat_rate'] = $vr;
            $baseMo = trim((string) ($p['mo_ta'] ?? ''));
            $copy['mo_ta'] = trim($baseMo . ($mo !== '' ? "\n" . $mo : ''));

            $optCopy = $opt;
            unset($optCopy['multiple_variants'], $optCopy['selected_variants'], $optCopy['variant_count'], $optCopy['variant_codes'], $optCopy['variant_uuids']);
            $copy['option'] = $optCopy;
            unset($copy['selected_variants_json']);
            $rows[] = $copy;
        }

        return $rows !== [] ? $rows : [$p];
    }

    /**
     * Map một dòng order_product → mảng input giống form đơn tay (products[]), để buildQuoteProductRowFromFormProductArray xử lý giống export từ form.
     */
    private function orderProductRowToFormProductArray(object $row, Order $order): ?array
    {
        $opt = $row->option ?? null;
        if (is_string($opt)) {
            $opt = json_decode($opt, true) ?: [];
        }
        if (! is_array($opt)) {
            $opt = [];
        }
        foreach (['_pending_image_files', '_pending_image_file', '_pending_excel_file'] as $internalKey) {
            unset($opt[$internalKey]);
        }

        $name = trim((string) ($row->name ?? ''));
        if ($name === '') {
            return null;
        }

        $productId = $row->product_id ? (int) $row->product_id : null;
        $productCatalogueId = $opt['product_catalogue_id'] ?? null;
        if (($productCatalogueId === null || $productCatalogueId === '') && $productId) {
            $prod = Product::query()->select('id', 'product_catalogue_id')->find($productId);
            if ($prod && $prod->product_catalogue_id) {
                $productCatalogueId = $prod->product_catalogue_id;
            }
        }

        $qty = max((int) ($row->qty ?? 1), 1);
        $vatRate = $this->resolveQuoteVatRateFromOrderProductOption($opt);

        $priceOriginal = isset($row->priceOriginal) ? (float) $row->priceOriginal : 0.0;
        $priceWithVat = (float) ($row->price ?? 0);
        $catalogueTypeForVat = $this->resolveProductTypeForExport(
            $productCatalogueId !== null && $productCatalogueId !== '' ? (string) $productCatalogueId : null
        );
        $formTypeForVat = $this->normalizeProductTypeForExport($opt['product_type'] ?? null);
        $nameTypeForVat = $this->inferProductTypeByNameForQuoteExport($name);
        $estimatedTypeForVat = $catalogueTypeForVat ?? $formTypeForVat ?? $nameTypeForVat ?? 'equipment';
        if (
            ! isset($opt['vat_rate'])
            && (empty($opt['selected_variants']) || ! is_array($opt['selected_variants']))
            && $estimatedTypeForVat === 'equipment'
        ) {
            $vatRate = $this->inferVatRateFromOrderProductPrice($priceWithVat, $priceOriginal, $qty, $vatRate);
        }

        $lineGross = max($priceWithVat, $priceOriginal);
        $hasOligoDetail = ! empty($opt['oligo_sequences']) && is_array($opt['oligo_sequences']);
        $isManualOrderLine = !empty($opt['manual_order']);

        if (! empty($opt['multiple_variants']) && ! empty($opt['selected_variants'])) {
            // Dữ liệu đơn tay/đơn đã lưu có thể lưu sẵn đơn giá thực tế theo variant.
            // Không tự quy đổi theo VAT để tránh làm lệch giá khi xuất báo giá.
            if ($priceOriginal <= 0 && $lineGross > 0) {
                $priceOriginal = $lineGross / max($qty, 1);
            }
        } elseif ($hasOligoDetail && $lineGross > 0 && abs($priceOriginal - $priceWithVat) < 1.0) {
            // Giỏ / đơn online: price và priceOriginal cùng là tổng dòng đã gồm VAT → quy về đơn giá chưa VAT.
            $lineExVat = $lineGross / (1 + $vatRate / 100.0);
            $priceOriginal = $lineExVat / max($qty, 1);
        } elseif ($priceOriginal <= 0 && $priceWithVat > 0) {
            $priceOriginal = $priceWithVat / (1 + $vatRate / 100.0);
        }
        if ($priceOriginal < 0) {
            $priceOriginal = 0.0;
        }

        if (empty($opt['oligo_sequences']) && $productId && $order->id) {
            $seqModels = OligoSequence::query()
                ->where('order_id', $order->id)
                ->where('product_id', $productId)
                ->orderBy('id')
                ->get();
            if ($seqModels->isNotEmpty()) {
                $opt['oligo_sequences'] = $seqModels->map(fn (OligoSequence $s) => $this->mapOligoSequenceModelToQuoteRow($s))->values()->all();
                $opt['product_type'] = $opt['product_type'] ?? 'oli';
            }
        }

        if (! empty($opt['oligo_sequences']) && is_array($opt['oligo_sequences'])) {
            $opt['oligo_sequences'] = array_map([$this, 'normalizeOligoSequenceItemForQuoteExport'], $opt['oligo_sequences']);
        }
        if (! empty($opt['gblock_items']) && is_array($opt['gblock_items'])) {
            $opt['gblock_items'] = array_map([$this, 'normalizeGblockItemForQuoteExport'], $opt['gblock_items']);
        }

        $catalogueIdStr = $productCatalogueId !== null && $productCatalogueId !== '' ? (string) $productCatalogueId : null;
        $catalogueType = $this->resolveProductTypeForExport($catalogueIdStr);
        $formType = $this->normalizeProductTypeForExport($opt['product_type'] ?? null);
        $nameType = $this->inferProductTypeByNameForQuoteExport($name);
        $productType = $catalogueType ?? $formType ?? $nameType ?? 'equipment';
        if (! empty($opt['oligo_sequences']) && is_array($opt['oligo_sequences'])) {
            $productType = 'oli';
        }
        if (! empty($opt['gblock_items']) && is_array($opt['gblock_items'])) {
            $productType = 'ser';
        }
        if ($productType === 'oli') {
            $vatRate = 0.0;
        }

        $imagePaths = [];
        $fileRows = OrderProductFile::where('order_product_id', $row->id)
            ->where('file_type', 'image')
            ->orderBy('id')
            ->get();
        foreach ($fileRows as $f) {
            $full = storage_path('app/public/' . $f->file_path);
            if (! is_readable($full)) {
                continue;
            }
            $ext = strtolower(pathinfo($f->file_name, PATHINFO_EXTENSION)) ?: 'jpg';
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $ext = 'jpg';
            }
            $tmpPath = sys_get_temp_dir() . '/export_img_' . uniqid('', true) . '.' . $ext;
            if (@copy($full, $tmpPath)) {
                $imagePaths[] = $tmpPath;
            }
        }

        return [
            'name' => $name,
            'qty' => $qty,
            'price' => $priceOriginal,
            'vat_rate' => $vatRate,
            'price_includes_vat' => !$isManualOrderLine,
            'product_type' => $productType,
            'product_catalogue_id' => $productCatalogueId,
            'mo_ta' => trim((string) ($opt['mo_ta'] ?? '')),
            'dvt' => trim((string) ($opt['dvt'] ?? $opt['quy_cach'] ?? $opt['spec'] ?? '')),
            'brand' => trim((string) ($opt['brand'] ?? $opt['hang'] ?? '')),
            'option' => $opt,
            '__export_image_paths' => $imagePaths,
        ];
    }

    private function mapOligoSequenceModelToQuoteRow(OligoSequence $s): array
    {
        $unit = (float) ($s->unit_price ?? 0);
        $sl = 1;
        $thanh = (float) ($s->total_price ?? 0);
        if ($thanh <= 0 && $unit > 0) {
            $thanh = $unit * $sl;
        }

        return [
            'stt' => (string) ($s->position ?? ''),
            'ten' => (string) ($s->name ?? ''),
            'sequence' => (string) ($s->sequence ?? ''),
            'od' => (string) ($s->od ?? ''),
            'wet_dry' => (string) ($s->oligo_form ?? ''),
            'normalization' => $this->normalizeOligoCustomizationToYesNoForQuoteExport($s->customization ?? ''),
            'modifier' => $this->buildOligoModifierFromModelForQuoteExport($s),
            'dvt' => 'Tube',
            'don_gia' => $unit,
            'sl' => $sl,
            'thanh_tien' => $thanh,
        ];
    }

    /**
     * @param  mixed  $item
     */
    private function normalizeOligoSequenceItemForQuoteExport($item): array
    {
        if (! is_array($item)) {
            return [];
        }
        $out = $item;
        if (! isset($out['ten']) && isset($item['name'])) {
            $out['ten'] = $item['name'];
        }
        if (! isset($out['don_gia'])) {
            if (isset($item['don_gia'])) {
                $out['don_gia'] = (float) $item['don_gia'];
            } elseif (isset($item['unit_price'])) {
                $out['don_gia'] = (float) $item['unit_price'];
            } elseif (isset($item['unitPrice'])) {
                $out['don_gia'] = (float) $item['unitPrice'];
            }
        }
        if (! isset($out['sl']) && isset($item['qty'])) {
            $out['sl'] = (int) $item['qty'];
        }
        if (! isset($out['thanh_tien']) && isset($item['total_price'])) {
            $out['thanh_tien'] = (float) $item['total_price'];
        }
        if (! isset($out['thanh_tien']) && isset($item['totalPrice'])) {
            $out['thanh_tien'] = (float) $item['totalPrice'];
        }
        if (! isset($out['thanh_tien']) && isset($out['don_gia'], $out['sl'])) {
            $out['thanh_tien'] = (float) $out['don_gia'] * max(1, (int) $out['sl']);
        }
        $wetDryValue = null;
        foreach (['wet_dry', 'oligo_form', 'oligoForm', 'wetDry'] as $k) {
            if (isset($out[$k]) && (string) $out[$k] !== '') {
                $wetDryValue = (string) $out[$k];
                break;
            }
            if (isset($item[$k]) && (string) $item[$k] !== '') {
                $wetDryValue = (string) $item[$k];
                break;
            }
        }
        $out['wet_dry'] = $this->normalizeWetDryValueForQuoteExport((string) ($wetDryValue ?? ''));
        if (! isset($out['normalization']) || (string) $out['normalization'] === '') {
            $customizationValue = null;
            foreach (['customization', 'purity', 'output_amount', 'outputAmount'] as $k) {
                if (isset($item[$k]) && (string) $item[$k] !== '') {
                    $customizationValue = (string) $item[$k];
                    break;
                }
            }
            if ($customizationValue !== null) {
                $out['normalization'] = $this->normalizeOligoCustomizationToYesNoForQuoteExport($customizationValue);
            }
        } else {
            $out['normalization'] = $this->normalizeOligoCustomizationToYesNoForQuoteExport((string) $out['normalization']);
        }
        if (! isset($out['dvt']) || trim((string) $out['dvt']) === '') {
            $out['dvt'] = 'Tube';
        }
        if (! isset($out['modifier']) || trim((string) $out['modifier']) === '') {
            $out['modifier'] = $this->buildOligoModifierFromArrayForQuoteExport($item);
        }

        return $out;
    }

    /**
     * Lấy dữ liệu cột PROBE/MODIFICATION cho oligo export.
     *
     * @param  array<string, mixed>  $item
     */
    private function buildOligoModifierFromArrayForQuoteExport(array $item): string
    {
        foreach (['modifier', 'probe', 'modification', 'fluorescence', 'fluorescent_range', 'quenching_range'] as $k) {
            if (isset($item[$k]) && trim((string) $item[$k]) !== '') {
                return trim((string) $item[$k]);
            }
        }

        $five = trim((string) ($item['five_prime_mod'] ?? $item['fivePrimeMod'] ?? ''));
        $three = trim((string) ($item['three_prime_mod'] ?? $item['threePrimeMod'] ?? ''));
        if ($five !== '' || $three !== '') {
            return trim($five . ' ' . $three);
        }

        return '';
    }

    private function buildOligoModifierFromModelForQuoteExport(OligoSequence $s): string
    {
        $five = trim((string) ($s->five_prime_mod ?? ''));
        $three = trim((string) ($s->three_prime_mod ?? ''));
        if ($five !== '' || $three !== '') {
            return trim($five . ' ' . $three);
        }
        if (! empty($s->probe)) {
            return trim((string) $s->probe);
        }
        $fluor = trim((string) ($s->fluorescent_range ?? ''));
        $quench = trim((string) ($s->quenching_range ?? ''));
        if ($fluor !== '' || $quench !== '') {
            return trim($fluor . ($fluor !== '' && $quench !== '' ? ' - ' : '') . $quench);
        }

        return '';
    }

    private function normalizeWetDryValueForQuoteExport(string $value): string
    {
        $v = trim($value);
        if ($v === '') {
            return 'Dry';
        }
        if (preg_match('/\b(wet|dung\s*d[iị]ch|solution)\b/iu', $v) === 1) {
            return 'Wet';
        }
        if (preg_match('/\b(dry|kh[oô])\b/iu', $v) === 1) {
            return 'Dry';
        }

        return 'Dry';
    }

    private function normalizeOligoCustomizationToYesNoForQuoteExport(string $value): string
    {
        $v = trim($value);
        if ($v === '') {
            return 'No';
        }
        $lower = mb_strtolower($v);
        if (preg_match('/^(0|no|none|false|n|khong|không)$/u', $lower) === 1) {
            return 'No';
        }
        if (preg_match('/^(1|yes|true|y|co|có)$/u', $lower) === 1) {
            return 'Yes';
        }

        return 'Yes';
    }

    /**
     * @param  mixed  $item
     */
    private function normalizeGblockItemForQuoteExport($item): array
    {
        if (! is_array($item)) {
            return [];
        }
        $out = $item;
        if (! isset($out['ten']) && isset($item['name'])) {
            $out['ten'] = $item['name'];
        }
        if (! isset($out['don_gia'])) {
            if (isset($item['don_gia'])) {
                $out['don_gia'] = (float) $item['don_gia'];
            } elseif (isset($item['unit_price'])) {
                $out['don_gia'] = (float) $item['unit_price'];
            }
        }
        if (! isset($out['sl']) && isset($item['qty'])) {
            $out['sl'] = (int) $item['qty'];
        }
        if (! isset($out['thanh_tien']) && isset($out['don_gia'], $out['sl'])) {
            $out['thanh_tien'] = (float) $out['don_gia'] * max(1, (int) $out['sl']);
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $p
     * @param  array<int|string, mixed>|null  $allUploadedFiles
     */
    private function buildQuoteProductRowFromFormProductArray(array $p, int|string $key, ?Request $request, ?array $allUploadedFiles = null): ?array
    {
        $name = trim((string) ($p['name'] ?? ''));
        if ($name === '') {
            return null;
        }

        $catalogueId = $p['product_catalogue_id'] ?? null;
        $catalogueType = $this->resolveProductTypeForExport($catalogueId !== null && $catalogueId !== '' ? (string) $catalogueId : null);
        $formType = $this->normalizeProductTypeForExport($p['product_type'] ?? null);
        $nameType = $this->inferProductTypeByNameForQuoteExport($name);
        $productType = $catalogueType ?? $formType ?? $nameType ?? 'equipment';

        $imagePaths = [];
        if ($request !== null) {
            if ($allUploadedFiles === null) {
                $allUploadedFiles = $request->file('products') ?? [];
            }

            $uploadedImgFiles = $request->file("products.{$key}.image");
            if ($uploadedImgFiles !== null) {
                if (! is_array($uploadedImgFiles)) {
                    $uploadedImgFiles = [$uploadedImgFiles];
                }
                foreach ($uploadedImgFiles as $file) {
                    if (! $file || ! $file->isValid()) {
                        continue;
                    }
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                    if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                        $ext = 'jpg';
                    }
                    $tmpPath = sys_get_temp_dir() . '/export_img_' . uniqid() . '.' . $ext;
                    if (@copy($file->getRealPath(), $tmpPath)) {
                        $imagePaths[] = $tmpPath;
                    }
                }
            }
            if (empty($imagePaths) && isset($allUploadedFiles[$key]['image'])) {
                $uploadedImgFiles = $allUploadedFiles[$key]['image'];
                if (! is_array($uploadedImgFiles)) {
                    $uploadedImgFiles = [$uploadedImgFiles];
                }
                foreach ($uploadedImgFiles as $file) {
                    if (! $file || ! $file->isValid()) {
                        continue;
                    }
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                    if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                        $ext = 'jpg';
                    }
                    $tmpPath = sys_get_temp_dir() . '/export_img_' . uniqid() . '.' . $ext;
                    if (@copy($file->getRealPath(), $tmpPath)) {
                        $imagePaths[] = $tmpPath;
                    }
                }
            }

            $importedUrls = $p['imported_image_urls'] ?? [];
            if (! is_array($importedUrls)) {
                $importedUrls = [];
            }
            foreach ($importedUrls as $dataUrl) {
                if (! is_string($dataUrl) || ! str_starts_with($dataUrl, 'data:image')) {
                    continue;
                }
                $commaPos = strpos($dataUrl, ',');
                if ($commaPos === false) {
                    continue;
                }
                $meta = substr($dataUrl, 0, $commaPos);
                $b64 = substr($dataUrl, $commaPos + 1);
                $binary = base64_decode($b64, true);
                if (! $binary) {
                    continue;
                }
                $ext = 'png';
                if (str_contains($meta, 'image/jpeg') || str_contains($meta, 'image/jpg')) {
                    $ext = 'jpg';
                } elseif (str_contains($meta, 'image/gif')) {
                    $ext = 'gif';
                }
                $tmpPath = sys_get_temp_dir() . '/export_img_' . uniqid() . '.' . $ext;
                if (@file_put_contents($tmpPath, $binary) !== false) {
                    $imagePaths[] = $tmpPath;
                }
            }
        }

        foreach ($p['__export_image_paths'] ?? [] as $tmp) {
            if (is_string($tmp) && is_readable($tmp)) {
                $imagePaths[] = $tmp;
            }
        }

        $row = [
            'name' => $name,
            'qty' => (int) ($p['qty'] ?? 1),
            'price' => (float) ($p['price'] ?? 0),
            'vat_rate' => (float) ($p['vat_rate'] ?? 10),
            'price_includes_vat' => !empty($p['price_includes_vat']),
            'product_type' => $productType,
            'images' => $imagePaths,
            'mo_ta' => trim((string) ($p['mo_ta'] ?? '')),
            'dvt' => trim((string) ($p['dvt'] ?? $p['quy_cach'] ?? $p['spec'] ?? '')),
            'brand' => trim((string) ($p['brand'] ?? $p['hang'] ?? '')),
        ];

        $option = null;
        if (isset($p['option'])) {
            if (is_array($p['option'])) {
                $opts = $p['option'];
                // Multipart: option[] = nhiều chuỗi JSON — giống parseQuoteProductOption (form đơn tay).
                $option = (array_is_list($opts) && $opts !== [])
                    ? $this->parseQuoteProductOption($opts)
                    : $opts;
            } else {
                $option = $this->parseQuoteProductOption($p['option'] ?? null);
            }
        }
        if (is_array($option)) {
            if (! empty($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                $row['oligo_sequences'] = $option['oligo_sequences'];
                $row['product_type'] = 'oli';
                if (! empty($option['product_type']) && is_string($option['product_type'])) {
                    $row['oligo_subtype'] = trim((string) $option['product_type']);
                }
            }
            if (! empty($option['gblock_items']) && is_array($option['gblock_items'])) {
                $row['gblock_items'] = $option['gblock_items'];
                $row['product_type'] = 'ser';
            }
        }

        if (! isset($row['oligo_sequences']) && ! empty($p['oligo_sequences']) && is_array($p['oligo_sequences'])) {
            $row['oligo_sequences'] = $p['oligo_sequences'];
            $row['product_type'] = 'oli';
        }
        if (! isset($row['gblock_items']) && ! empty($p['gblock_items']) && is_array($p['gblock_items'])) {
            $row['gblock_items'] = $p['gblock_items'];
            $row['product_type'] = 'ser';
        }
        if (($row['product_type'] ?? '') === 'oli' && trim((string) ($row['dvt'] ?? '')) === '') {
            $row['dvt'] = 'Tube';
        }
        if (($row['product_type'] ?? '') === 'oli' && ! isset($row['oligo_subtype'])) {
            $rawSubtype = trim((string) ($p['oligo_subtype'] ?? $p['product_type'] ?? ''));
            if ($rawSubtype !== '' && ! in_array(strtolower($rawSubtype), ['oli', 'oligo'], true)) {
                $row['oligo_subtype'] = $rawSubtype;
            }
        }

        return $row;
    }

    /**
     * Fallback suy luận loại sản phẩm từ tên khi thiếu catalogue/product_type.
     */
    private function inferProductTypeByNameForQuoteExport(string $name): ?string
    {
        $n = mb_strtolower(trim($name), 'UTF-8');
        if ($n === '') {
            return null;
        }
        if (
            str_contains($n, 'tổng hợp')
            || str_contains($n, 'tong hop')
            || str_contains($n, 'gblock')
            || str_contains($n, 'g-block')
            || str_contains($n, 'gene fragment')
            || str_contains($n, 'gene cloned')
            || str_contains($n, 'dịch vụ')
            || str_contains($n, 'dich vu')
            || str_contains($n, 'service')
        ) {
            return 'ser';
        }
        if (str_contains($n, 'oligo') || str_contains($n, 'primer') || str_contains($n, 'probe')) {
            return 'oli';
        }
        if (str_contains($n, 'hóa chất') || str_contains($n, 'hoa chat') || str_contains($n, 'kit')) {
            return 'bio';
        }

        return null;
    }

    /**
     * Build mảng khách hàng để điền vào template báo giá
     */
    private function buildCustomerArrayForQuoteExport(Request $request): array
    {
        $provinceId = $request->input('province_id');
        $wardId = $request->input('ward_id');
        $provinceName = '';
        if ($provinceId) {
            $p = \App\Models\Province::where('code', $provinceId)->first();
            $provinceName = $p ? $p->name : '';
        }
        $wardName = '';
        if ($wardId) {
            $w = \App\Models\Ward::where('code', $wardId)->first();
            $wardName = $w ? $w->name : '';
        }
        $address = $request->input('address', '');

        $differentShipping = in_array($request->input('different_shipping_address'), [1, '1', true, 'on', 'true'], true);
        $shippingFullname = $request->input('shipping_fullname', '');
        $shippingPhone = $request->input('shipping_phone', '');
        $shippingEmail = $request->input('shipping_email', '');
        $shippingCompany = $request->input('shipping_company', '');
        // Giữ địa chỉ thuần cho ô "Địa chỉ"; phường/xã và tỉnh/tp điền ở 2 ô riêng.
        $shippingAddress = $address;
        $shippingWardName = '';
        $shippingProvinceName = '';
        if ($differentShipping) {
            $spId = $request->input('shipping_province_id');
            $swId = $request->input('shipping_ward_id');
            $spProvince = $spId ? \App\Models\Province::where('code', $spId)->first() : null;
            $spWard = $swId ? \App\Models\Ward::where('code', $swId)->first() : null;
            $spName = $spProvince ? $spProvince->name : '';
            $swName = $spWard ? $spWard->name : '';
            $shippingWardName = $swName;
            $shippingProvinceName = $spName;
            $shippingAddress = trim($request->input('shipping_address', ''));
            if ($shippingAddress === '') {
                $shippingAddress = $address;
            }
            if ($shippingFullname === '') {
                $shippingFullname = $request->input('fullname', '');
            }
            if ($shippingPhone === '') {
                $shippingPhone = $request->input('phone', '');
            }
            if ($shippingEmail === '') {
                $shippingEmail = $request->input('email', '');
            }
            if ($shippingCompany === '') {
                $shippingCompany = $request->input('company', '');
            }
        } else {
            if ($shippingFullname === '') {
                $shippingFullname = $request->input('fullname', '');
            }
            if ($shippingPhone === '') {
                $shippingPhone = $request->input('phone', '');
            }
            if ($shippingEmail === '') {
                $shippingEmail = $request->input('email', '');
            }
            if ($shippingCompany === '') {
                $shippingCompany = $request->input('company', '');
            }
            if ($shippingAddress === '') {
                $shippingAddress = $address;
            }
            $shippingWardName = $wardName;
            $shippingProvinceName = $provinceName;
        }

        return [
            'fullname' => $request->input('fullname', ''),
            'phone' => $request->input('phone', ''),
            'email' => $request->input('email', ''),
            'company' => $request->input('company', ''),
            'address' => $address,
            'province_name' => $provinceName,
            'ward_name' => $wardName,
            'shipping_fullname' => $shippingFullname,
            'shipping_phone' => $shippingPhone,
            'shipping_email' => $shippingEmail,
            'shipping_company' => $shippingCompany,
            'shipping_address' => $shippingAddress,
            'shipping_ward_name' => $shippingWardName,
            'shipping_province_name' => $shippingProvinceName,
            'tax_company_name' => $request->boolean('vat_invoice') ? $request->input('tax_company_name', '') : '',
            'tax_code' => $request->boolean('vat_invoice') ? $request->input('tax_code', '') : '',
            'tax_address' => $request->boolean('vat_invoice') ? $request->input('tax_address', '') : '',
        ];
    }

    /**
     * Build mảng sản phẩm để điền vào template báo giá (form tạo đơn tay).
     */
    private function buildProductsArrayForQuoteExport(Request $request): array
    {
        $products = [];
        $input = $request->input('products', []);
        if (! is_array($input)) {
            return $products;
        }
        $allUploadedFiles = $request->file('products') ?? [];

        foreach ($input as $key => $p) {
            if (! is_array($p)) {
                continue;
            }
            $sub = 0;
            foreach ($this->expandFormProductRowsForQuoteExport($p) as $pRow) {
                $row = $this->buildQuoteProductRowFromFormProductArray($pRow, $key . '_' . $sub, $request, $allUploadedFiles);
                $sub++;
                if ($row !== null) {
                    $products[] = $row;
                }
            }
        }

        return $products;
    }

    /**
     * Chuẩn hóa product_type cho export quote.
     * Trả về: 'oli' | 'ser' | 'bio' | 'equipment' | null
     */
    private function normalizeProductTypeForExport($type): ?string
    {
        if (!is_string($type)) {
            return null;
        }
        $t = mb_strtolower(trim($type), 'UTF-8');
        if ($t === '') {
            return null;
        }
        if (in_array($t, ['oli', 'oligo', 'primer'], true)) {
            return 'oli';
        }
        if (in_array($t, ['ser', 'service', 'dịch vụ', 'dich vu', 'gblock', 'g-block'], true)) {
            return 'ser';
        }
        if (in_array($t, ['bio', 'sinh phẩm', 'sinh pham'], true)) {
            return 'bio';
        }
        if (in_array($t, ['equipment', 'thiet bi', 'thiết bị', 'ist'], true)) {
            return 'equipment';
        }
        return null;
    }

    /**
     * Parse option của 1 product ở form export quote.
     * Option có thể là JSON string hoặc array (khi request chứa nhiều key cùng tên).
     */
    private function parseQuoteProductOption($optionRaw): ?array
    {
        if (is_string($optionRaw) && $optionRaw !== '') {
            $decoded = @json_decode($optionRaw, true);
            return is_array($decoded) ? $decoded : null;
        }

        if (is_array($optionRaw)) {
            foreach ($optionRaw as $candidate) {
                if (!is_string($candidate) || $candidate === '') {
                    continue;
                }
                $decoded = @json_decode($candidate, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return null;
    }

    /**
     * Xác định product_type từ product_catalogue_id để route vào đúng section khi xuất báo giá.
     * Trả về: 'oli' | 'ser' | 'bio' | 'equipment' | null (khi không xác định được từ tên catalogue)
     */
    private function resolveProductTypeForExport(?string $catalogueId): ?string
    {
        if (!$catalogueId) return null;
        try {
            $row = \DB::table('product_catalogues')
                ->join('product_catalogue_language', 'product_catalogues.id', '=', 'product_catalogue_language.product_catalogue_id')
                ->where('product_catalogues.id', $catalogueId)
                ->select('product_catalogue_language.name')
                ->first();
            $name = $row ? mb_strtolower(trim($row->name ?? ''), 'UTF-8') : '';
            if (str_contains($name, 'oligo') || str_contains($name, 'primer'))                          return 'oli';
            if (str_contains($name, 'dịch vụ') || str_contains($name, 'g-block') || str_contains($name, 'gblock')) return 'ser';
            if (str_contains($name, 'sinh phẩm') || str_contains($name, 'hóa chất') || str_contains($name, 'kit')) return 'bio';
            if (str_contains($name, 'thiết bị'))                                                         return 'equipment';
        } catch (\Exception $e) {}
        return null;
    }

    /**
     * Build tổng tiền (giảm giá, phí ship, tổng thanh toán) để điền vào template
     */
    private function buildTotalsForQuoteExport(Request $request): array
    {
        $forcedSubtotal = $request->input('force_cart_subtotal');
        $forcedTotalPayable = $request->input('force_total_payable');
        if (is_numeric($forcedTotalPayable)) {
            $shippingFeeForced = 0.0;
            $customShippingForced = $request->input('custom_shipping');
            if ($customShippingForced !== null && $customShippingForced !== '' && is_numeric($customShippingForced)) {
                $shippingFeeForced = max((float)$customShippingForced, 0);
            }
            $forcedTotal = max((float)$forcedTotalPayable, 0);
            $forcedSubtotalVal = is_numeric($forcedSubtotal) ? max((float)$forcedSubtotal, 0) : max($forcedTotal - $shippingFeeForced, 0);
            $discountPercentForced = (float)$request->input('promotion.discount_percent', 0);
            $discountAmountForced = (float)$request->input('promotion.discount', 0);
            return [
                'discount_percent' => $discountPercentForced,
                'discount_amount' => $discountAmountForced,
                'cart_subtotal' => $forcedSubtotalVal,
                'cart_subtotal_with_vat' => max($forcedTotal - $shippingFeeForced, 0),
                'shipping_fee' => $shippingFeeForced,
                'total_payable' => $forcedTotal,
            ];
        }

        $products = $request->input('products', []);
        // Tổng trước VAT và tổng đã VAT (theo VAT từng dòng) để summary khớp trang chi tiết đơn.
        $cartSubtotal = 0.0;
        $cartSubtotalWithVat = 0.0;
        foreach ($products as $p) {
            $name = trim($p['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $qty   = (int)($p['qty'] ?? 0);
            $price = (float)($p['price'] ?? 0);
            $type = mb_strtolower(trim((string) ($p['product_type'] ?? '')), 'UTF-8');
            // Oligo: giá đã bao gồm VAT → không cộng VAT thêm ở tổng.
            $vatRate = ($type === 'oli')
                ? 0.0
                : (is_numeric($p['vat_rate'] ?? null) ? (float) $p['vat_rate'] : 10.0);
            $priceIncludesVat = !empty($p['price_includes_vat']);
            $lineValue = $qty * $price;
            if ($priceIncludesVat && $vatRate > 0) {
                $lineExVat = $lineValue / (1 + $vatRate / 100.0);
                $lineWithVat = $lineValue;
            } else {
                $lineExVat = $lineValue;
                $lineWithVat = $vatRate > 0 ? $lineExVat * (1 + $vatRate / 100.0) : $lineExVat;
            }
            $cartSubtotal += $lineExVat;
            $cartSubtotalWithVat += $lineWithVat;
        }
        $discountAmount = (float)$request->input('promotion.discount', 0);
        $discountPercent = (float)$request->input('promotion.discount_percent', 0);
        $subtotalAfterDiscount = max($cartSubtotal - $discountAmount, 0);
        $vatAfterDiscount = 0.0;
        if ($cartSubtotal > 0) {
            foreach ($products as $p) {
                $name = trim($p['name'] ?? '');
                if ($name === '') {
                    continue;
                }
                $qty   = (int)($p['qty'] ?? 0);
                $price = (float)($p['price'] ?? 0);
                $type = mb_strtolower(trim((string) ($p['product_type'] ?? '')), 'UTF-8');
                $vatRate = ($type === 'oli')
                    ? 0.0
                    : (is_numeric($p['vat_rate'] ?? null) ? (float) $p['vat_rate'] : 10.0);
                $priceIncludesVat = !empty($p['price_includes_vat']);
                $lineValue = $qty * $price;
                $lineExVat = ($priceIncludesVat && $vatRate > 0)
                    ? ($lineValue / (1 + $vatRate / 100.0))
                    : $lineValue;
                if ($lineExVat <= 0) {
                    continue;
                }
                $lineAfterDiscount = $lineExVat - ($discountAmount * ($lineExVat / $cartSubtotal));
                $vatAfterDiscount += $lineAfterDiscount * ($vatRate / 100.0);
            }
        }
        $cartTotal = max($subtotalAfterDiscount + $vatAfterDiscount, 0);

        $shippingFee = 0;
        $customShipping = $request->input('custom_shipping');
        if ($customShipping !== null && $customShipping !== '') {
            $shippingFee = max((float)$customShipping, 0);
        } else {
            $deliveryType = $request->input('delivery_type', 'standard');
            $provinceId = $request->input('shipping_province_id') ?? $request->input('province_id');
            $freeThreshold = (int) getSystemConfig('shipping_free_threshold', env('SHIPPING_FREE_THRESHOLD', 0));
            $qualifiesFree = ($freeThreshold > 0 && $cartTotal >= $freeThreshold);
            if ($qualifiesFree) {
                $shippingFee = 0;
            } else {
                $mienBac = ['01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18'];
                $code = $provinceId ? str_pad((string)$provinceId, 2, '0', STR_PAD_LEFT) : null;
                $isMienBac = $code && in_array($code, $mienBac, true);
                if ($isMienBac) {
                    $shippingFee = (int)(getSystemConfig($deliveryType === 'express' ? 'shipping_mien_bac_express' : 'shipping_mien_bac_standard', 0) ?? 0);
                } else {
                    $shippingFee = (int)(getSystemConfig($deliveryType === 'express' ? 'shipping_mien_trung_nam_express' : 'shipping_mien_trung_nam_standard', 0) ?? 0);
                }
            }
        }

        $totalPayable = max($cartTotal + $shippingFee, 0);
        return [
            'discount_percent' => $discountPercent,
            'discount_amount' => $discountAmount,
            'cart_subtotal' => $cartSubtotal,
            'cart_subtotal_with_vat' => $cartTotal,
            'shipping_fee' => $shippingFee,
            'total_payable' => $totalPayable,
        ];
    }

    /**
     * Tạo nội dung Excel báo giá từ form data
     */
    private function generateQuoteExcelFromFormData($request)
    {
        $tx = fn (string $k, string $f = '') => $this->tExcel($k, $f);
        // Lấy dữ liệu sản phẩm từ form
        $products = $request->input('products', []);
        
        // Tính toán tổng giá trị sản phẩm (giá có VAT)
        $cartSubtotal = 0;
        foreach ($products as $product) {
            $qty = (int)($product['qty'] ?? 0);
            $price = (float)($product['price'] ?? 0); // Giá chưa VAT
            $vatRate = (float)($product['vat_rate'] ?? 10); // VAT rate từ form
            // Tính giá có VAT
            $priceWithVat = $price * (1 + $vatRate / 100);
            // Thành tiền = giá có VAT * số lượng
            $cartSubtotal += $qty * $priceWithVat;
        }
        
        // Tính giảm giá
        $discount = (float)($request->input('promotion.discount', 0));
        $cartTotal = max($cartSubtotal - $discount, 0);
        
        // ✅ Giá sản phẩm đã bao gồm VAT, không cần tính VAT thêm
        $vatAmount = 0;
        
        // Tính phí vận chuyển
        $customShipping = $request->input('custom_shipping');
        if ($customShipping !== null && $customShipping !== '') {
            $shippingFee = (float)$customShipping;
            $shippingFee = max($shippingFee, 0);
        } else {
            // Tính phí ship tự động
            $deliveryType = $request->input('delivery_type', 'standard');
            $provinceId = $request->input('shipping_province_id') ?? $request->input('province_id');
            
            $freeThreshold = (int) getSystemConfig('shipping_free_threshold', env('SHIPPING_FREE_THRESHOLD', 0));
            $netSubtotal = max($cartTotal, 0);
            $qualifiesFree = ($freeThreshold > 0 && $netSubtotal >= $freeThreshold);
            
            if ($qualifiesFree) {
                $shippingFee = 0;
            } else {
                $mienBac = ['01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18'];
                $provinceCode = $provinceId ? str_pad((string)$provinceId, 2, '0', STR_PAD_LEFT) : null;
                $isMienBac = $provinceCode && in_array($provinceCode, $mienBac, true);
                
                if ($isMienBac) {
                    // Miền Bắc
                    if ($deliveryType === 'express') {
                        $fee = getSystemConfig('shipping_mien_bac_express', null);
                        // Nếu chưa có cấu hình trong database, trả về 0 (không fallback về env)
                        $shippingFee = $fee !== null ? (int) $fee : 0;
                } else {
                        $fee = getSystemConfig('shipping_mien_bac_standard', null);
                        $shippingFee = $fee !== null ? (int) $fee : 0;
                    }
                } else {
                    // Miền Trung/Nam
                    if ($deliveryType === 'express') {
                        $fee = getSystemConfig('shipping_mien_trung_nam_express', null);
                        $shippingFee = $fee !== null ? (int) $fee : 0;
                    } else {
                        $fee = getSystemConfig('shipping_mien_trung_nam_standard', null);
                        $shippingFee = $fee !== null ? (int) $fee : 0;
                    }
                }
            }
        }
        
        $totalPayable = max($cartTotal + $vatAmount + $shippingFee, 0);
        
        // Lấy thông tin khách hàng
        $fullname = $request->input('fullname');
        $phone = $request->input('phone');
        $email = $request->input('email');
        $company = $request->input('company');
        $address = $request->input('address');
        $provinceId = $request->input('province_id');
        $wardId = $request->input('ward_id');
        
        // Lấy tên tỉnh/thành phố và phường/xã
        $provinceName = '';
        if ($provinceId) {
            $province = \App\Models\Province::where('code', $provinceId)->first();
            $provinceName = $province ? $province->name : '';
        }
        
        $wardName = '';
        if ($wardId) {
            $ward = \App\Models\Ward::where('code', $wardId)->first();
            $wardName = $ward ? $ward->name : '';
        }
        
        $billingAddress = trim(implode(', ', array_filter([$address, $wardName, $provinceName])));
        
        // Lấy thông tin địa chỉ giao hàng (nếu có)
        // ✅ FIX: Xử lý checkbox different_shipping_address đúng cách
        $differentShippingAddressInput = $request->input('different_shipping_address');
        $differentShippingAddress = false;
        if ($differentShippingAddressInput === '1' || $differentShippingAddressInput === 'on' || $differentShippingAddressInput === true || $differentShippingAddressInput === 'true') {
            $differentShippingAddress = true;
        }
        
        // Lấy thông tin người nhận hàng (nếu có)
        $shippingFullname = $request->input('shipping_fullname', '');
        $shippingPhone = $request->input('shipping_phone', '');
        $shippingEmail = $request->input('shipping_email', '');
        $shippingCompany = $request->input('shipping_company', '');
        
        $shippingAddress = $billingAddress;
        if ($differentShippingAddress) {
            $shippingAddressBase = $request->input('shipping_address', '');
            $shippingProvinceId = $request->input('shipping_province_id');
            $shippingWardId = $request->input('shipping_ward_id');
            
            $shippingProvinceName = '';
            if ($shippingProvinceId) {
                $shippingProvince = \App\Models\Province::where('code', $shippingProvinceId)->first();
                $shippingProvinceName = $shippingProvince ? $shippingProvince->name : '';
            }
            
            $shippingWardName = '';
            if ($shippingWardId) {
                $shippingWard = \App\Models\Ward::where('code', $shippingWardId)->first();
                $shippingWardName = $shippingWard ? $shippingWard->name : '';
            }
            
            $shippingAddress = trim(implode(', ', array_filter([$shippingAddressBase, $shippingWardName, $shippingProvinceName])));
            
            // Nếu không có địa chỉ giao hàng, dùng địa chỉ thanh toán
            if (empty($shippingAddress)) {
                $shippingAddress = $billingAddress;
            }
            
            // Nếu không có thông tin người nhận, dùng thông tin khách hàng
            if (empty($shippingFullname)) {
                $shippingFullname = $fullname;
            }
            if (empty($shippingPhone)) {
                $shippingPhone = $phone;
            }
            if (empty($shippingEmail)) {
                $shippingEmail = $email;
            }
            if (empty($shippingCompany)) {
                $shippingCompany = $company;
            }
        }
        
        // Tạo XML Excel
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        echo ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n";
        echo ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n";
        echo ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        echo ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        
        // Styles - Cải thiện với màu sắc và format đẹp hơn
        echo '<Styles>' . "\n";
        
        // Title Style - Màu xanh đậm, chữ trắng, font lớn
        echo '<Style ss:ID="Title">' . "\n";
        echo '<Font ss:Bold="1" ss:Size="18" ss:Color="#FFFFFF"/>' . "\n";
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>' . "\n";
        echo '<Interior ss:Color="#1F4788" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#000000"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#000000"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#000000"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#000000"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        // Section Header - Màu xanh nhạt
        echo '<Style ss:ID="SectionHeader">' . "\n";
        echo '<Font ss:Bold="1" ss:Size="12" ss:Color="#FFFFFF"/>' . "\n";
        echo '<Alignment ss:Horizontal="Left" ss:Vertical="Center"/>' . "\n";
        echo '<Interior ss:Color="#4472C4" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        // Table Header - Màu xám đậm
        echo '<Style ss:ID="Header">' . "\n";
        echo '<Font ss:Bold="1" ss:Size="11" ss:Color="#FFFFFF"/>' . "\n";
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>' . "\n";
        echo '<Interior ss:Color="#5B9BD5" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        // Label Style - Chữ đậm, màu xanh đậm
        echo '<Style ss:ID="Label">' . "\n";
        echo '<Font ss:Bold="1" ss:Size="11" ss:Color="#1F4788"/>' . "\n";
        echo '<Alignment ss:Horizontal="Left" ss:Vertical="Center"/>' . "\n";
        echo '<Interior ss:Color="#E7F3FF" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        // Value Style - Nền trắng
        echo '<Style ss:ID="Value">' . "\n";
        echo '<Font ss:Size="11"/>' . "\n";
        echo '<Alignment ss:Horizontal="Left" ss:Vertical="Center"/>' . "\n";
        echo '<Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        // Data Row Style - Nền trắng, có border
        echo '<Style ss:ID="DataRow">' . "\n";
        echo '<Font ss:Size="11"/>' . "\n";
        echo '<Alignment ss:Vertical="Center"/>' . "\n";
        echo '<Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        // Currency Style - Format số tiền
        echo '<Style ss:ID="Currency">' . "\n";
        echo '<NumberFormat ss:Format="#,##0"/>' . "\n";
        echo '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>' . "\n";
        echo '<Font ss:Size="11"/>' . "\n";
        echo '<Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        // Total Label Style - Nền vàng nhạt
        echo '<Style ss:ID="TotalLabel">' . "\n";
        echo '<Font ss:Bold="1" ss:Size="12" ss:Color="#1F4788"/>' . "\n";
        echo '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>' . "\n";
        echo '<Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#1F4788"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#1F4788"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#1F4788"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#1F4788"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        // Total Value Style - Nền vàng, chữ đậm
        echo '<Style ss:ID="Total">' . "\n";
        echo '<Font ss:Bold="1" ss:Size="12" ss:Color="#1F4788"/>' . "\n";
        echo '<NumberFormat ss:Format="#,##0"/>' . "\n";
        echo '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>' . "\n";
        echo '<Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#1F4788"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#1F4788"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#1F4788"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#1F4788"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        // Summary Row Style - Nền xám nhạt
        echo '<Style ss:ID="SummaryRow">' . "\n";
        echo '<Font ss:Bold="1" ss:Size="11"/>' . "\n";
        echo '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>' . "\n";
        echo '<Interior ss:Color="#F2F2F2" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        // Center Cell Style - Căn giữa cho QTL
        echo '<Style ss:ID="CenterCell">' . "\n";
        echo '<Font ss:Size="11"/>' . "\n";
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>' . "\n";
        echo '<Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '</Style>' . "\n";
        
        echo '</Styles>' . "\n";
        
        echo '<Worksheet ss:Name="' . htmlspecialchars($tx('order.sheet_quote', 'Bao gia'), ENT_XML1, 'UTF-8') . '">' . "\n";
        echo '<Table>' . "\n";
        
        // Column widths - Tăng độ rộng cho đẹp hơn
        echo '<Column ss:Width="60"/>' . "\n";  // STT
        echo '<Column ss:Width="450"/>' . "\n"; // Tên sản phẩm
        echo '<Column ss:Width="100"/>' . "\n"; // Số lượng
        echo '<Column ss:Width="150"/>' . "\n"; // Đơn giá
        echo '<Column ss:Width="180"/>' . "\n"; // Thành tiền
        
        // Title Row - Header đẹp
        echo '<Row ss:Height="35">' . "\n";
        echo '<Cell ss:MergeAcross="4" ss:StyleID="Title"><Data ss:Type="String">' . htmlspecialchars($tx('order.title_quote_order', 'BAO GIA DON HANG'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Empty row for spacing
        echo '<Row ss:Height="10"></Row>' . "\n";
        
        // Thông tin đơn hàng với style đẹp
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.created_at', 'Ngay tao') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars(now()->format('d/m/Y H:i')) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Empty row for spacing
        echo '<Row ss:Height="5"></Row>' . "\n";
        
        // Thông tin khách hàng - Section Header
        echo '<Row ss:Height="30">' . "\n";
        echo '<Cell ss:StyleID="SectionHeader" ss:MergeAcross="4"><Data ss:Type="String">' . htmlspecialchars($tx('order.section_customer_info', 'THONG TIN KHACH HANG'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_fullname', 'Ho va ten') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($fullname) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_phone', 'So dien thoai') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($phone) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">Email:</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($email) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_billing_address', 'Dia chi thanh toan') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($billingAddress) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        if ($company) {
            echo '<Row ss:Height="25">' . "\n";
            echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_company_org', 'Co quan/To chuc') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($company) . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        // ✅ THÔNG TIN NGƯỜI NHẬN HÀNG (nếu có địa chỉ giao hàng khác)
        if ($differentShippingAddress) {
            echo '<Row ss:Height="5"></Row>' . "\n";
            echo '<Row ss:Height="30">' . "\n";
            echo '<Cell ss:StyleID="SectionHeader" ss:MergeAcross="4"><Data ss:Type="String">' . htmlspecialchars($tx('order.section_recipient_info', 'THONG TIN NGUOI NHAN HANG'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
            
            if ($shippingFullname) {
                echo '<Row ss:Height="25">' . "\n";
                echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_recipient_name', 'Ho va ten nguoi nhan') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
                echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($shippingFullname) . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
            }
            
            if ($shippingPhone) {
                echo '<Row ss:Height="25">' . "\n";
                echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_recipient_phone', 'So dien thoai nguoi nhan') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
                echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($shippingPhone) . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
            }
            
            if ($shippingEmail) {
                echo '<Row ss:Height="25">' . "\n";
                echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_recipient_email', 'Email nguoi nhan') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
                echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($shippingEmail) . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
            }
            
            echo '<Row ss:Height="25">' . "\n";
            echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_shipping_address', 'Dia chi giao hang') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($shippingAddress) . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
            
            if ($shippingCompany) {
                echo '<Row ss:Height="25">' . "\n";
                echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_recipient_company', 'Co quan/To chuc nguoi nhan') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
                echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($shippingCompany) . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
            }
        } else {
            // Nếu không có địa chỉ giao hàng khác, vẫn hiển thị địa chỉ giao hàng (dùng địa chỉ thanh toán)
            echo '<Row ss:Height="25">' . "\n";
            echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_shipping_address', 'Dia chi giao hang') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($billingAddress) . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        echo '<Row ss:Height="10"></Row>' . "\n";
        
        // Thông tin phương thức thanh toán và hình thức giao hàng
        $method = $request->input('method', 'online');
        $deliveryType = $request->input('delivery_type', 'standard');
        
        // Map method sang text
        $methodTexts = [
            'debt' => $tx('order.payment_debt', 'Cong no'),
            'online' => $tx('order.payment_online', 'Thanh toan truc tuyen'),
            'accumulated_fund' => $tx('order.payment_accumulated_fund', 'Quy tich luy'),
            'promotional_account' => $tx('order.payment_promotional_account', 'TK khuyen mai'),
            'cash' => $tx('order.payment_cash', 'Tien mat'),
            'transfer' => $tx('order.payment_transfer', 'Chuyen khoan'),
            'wallet' => $tx('order.payment_accumulated_fund', 'quy tich luy'),
        ];
        $methodDisplay = $methodTexts[$method] ?? $tx('order.unknown', 'Chua xac dinh');
        
        // Map delivery_type sang text
        $deliveryTypeTexts = [
            'standard' => $tx('order.delivery_standard', 'Giao thuong'),
            'express' => $tx('order.delivery_express', 'Giao hoa toc'),
        ];
        $deliveryTypeDisplay = $deliveryTypeTexts[$deliveryType] ?? $tx('order.delivery_standard', 'Giao thuong');
        
        // Section: Phương thức thanh toán và giao hàng
        echo '<Row ss:Height="30">' . "\n";
        echo '<Cell ss:StyleID="SectionHeader" ss:MergeAcross="4"><Data ss:Type="String">' . htmlspecialchars($tx('order.section_payment_delivery', 'PHUONG THUC THANH TOAN & GIAO HANG'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_payment_method', 'Phuong thuc thanh toan') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($methodDisplay) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_delivery_method', 'Hinh thuc giao hang') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($deliveryTypeDisplay) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Thông tin hóa đơn VAT
        $vatInvoice = $request->boolean('vat_invoice', false);
        if ($vatInvoice) {
            $taxCompanyName = $request->input('tax_company_name', '');
            $taxCode = $request->input('tax_code', '');
            $taxAddress = $request->input('tax_address', '');
            
            echo '<Row ss:Height="30">' . "\n";
            echo '<Cell ss:StyleID="SectionHeader" ss:MergeAcross="4"><Data ss:Type="String">' . htmlspecialchars($tx('order.section_vat_invoice', 'THONG TIN HOA DON VAT'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
            
            echo '<Row ss:Height="25">' . "\n";
            echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_vat_invoice', 'Xuat hoa don VAT') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($tx('common.yes', 'Co'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
            
            if ($taxCompanyName) {
                echo '<Row ss:Height="25">' . "\n";
                echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_tax_company_name', 'Ten cong ty') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
                echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($taxCompanyName) . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
            }
            
            if ($taxCode) {
                echo '<Row ss:Height="25">' . "\n";
                echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('common.tax_id', 'Ma so thue') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
                echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($taxCode) . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
            }
            
            if ($taxAddress) {
                echo '<Row ss:Height="25">' . "\n";
                echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($tx('order.label_invoice_address', 'Dia chi xuat hoa don') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
                echo '<Cell ss:StyleID="Value" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($taxAddress) . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
            }
        }
        
        echo '<Row ss:Height="10"></Row>' . "\n";
        
        // Bảng sản phẩm - Section Header
        echo '<Row ss:Height="30">' . "\n";
        echo '<Cell ss:StyleID="SectionHeader" ss:MergeAcross="4"><Data ss:Type="String">' . htmlspecialchars($tx('order.section_product_list', 'DANH SACH SAN PHAM'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Table Header
        echo '<Row ss:Height="30">' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($tx('common.no', 'STT'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($tx('order.header_product_name', 'Ten san pham'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($tx('order.header_qty', 'So luong'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($tx('order.header_price_vnd', 'Don gia (VND)'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($tx('order.header_amount_vnd', 'Thanh tien (VND)'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Dòng sản phẩm - Alternating row colors
        foreach ($products as $index => $product) {
            $name = $product['name'] ?? '';
            $qty = (int)($product['qty'] ?? 0);
            $price = (float)($product['price'] ?? 0); // Giá chưa VAT
            $vatRate = (float)($product['vat_rate'] ?? 10); // VAT rate từ form
            // Tính giá có VAT
            $priceWithVat = $price * (1 + $vatRate / 100);
            // Thành tiền = giá có VAT * số lượng
            $subtotal = $qty * $priceWithVat;
            
            echo '<Row ss:Height="22">' . "\n";
            echo '<Cell ss:StyleID="DataRow"><Data ss:Type="Number">' . ($index + 1) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="DataRow"><Data ss:Type="String">' . htmlspecialchars($name) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="DataRow"><Data ss:Type="Number">' . $qty . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . round($priceWithVat) . '</Data></Cell>' . "\n"; // Hiển thị giá có VAT
            echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . round($subtotal) . '</Data></Cell>' . "\n"; // Thành tiền có VAT
            echo '</Row>' . "\n";
        }
        
        echo '<Row ss:Height="10"></Row>' . "\n";
        
        // Tổng giá trị sản phẩm
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:MergeAcross="3" ss:StyleID="SummaryRow"><Data ss:Type="String">' . htmlspecialchars($tx('order.total_product_value', 'Tong gia tri san pham') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="SummaryRow"><Data ss:Type="Number">' . $cartSubtotal . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Giảm giá
        if ($discount > 0) {
            echo '<Row ss:Height="25">' . "\n";
            echo '<Cell ss:MergeAcross="3" ss:StyleID="SummaryRow"><Data ss:Type="String">' . htmlspecialchars($tx('order.discount', 'Giam gia') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="SummaryRow"><Data ss:Type="Number">-' . $discount . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
            
            echo '<Row ss:Height="25">' . "\n";
            echo '<Cell ss:MergeAcross="3" ss:StyleID="SummaryRow"><Data ss:Type="String">' . htmlspecialchars($tx('order.total_after_discount', 'Tong sau giam gia') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="SummaryRow"><Data ss:Type="Number">' . $cartTotal . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        // VAT
        if ($vatAmount > 0) {
            // Tính vat_rate từ vat_amount và cartTotal (cho đơn hàng cũ)
            $vatRate = $cartTotal > 0 ? round(($vatAmount / ($cartTotal - $vatAmount)) * 100, 2) : 0;
            echo '<Row ss:Height="25">' . "\n";
            echo '<Cell ss:MergeAcross="3" ss:StyleID="SummaryRow"><Data ss:Type="String">VAT (' . $vatRate . '%):</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="SummaryRow"><Data ss:Type="Number">' . round($vatAmount) . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        // Phí vận chuyển
        if ($shippingFee > 0) {
            echo '<Row ss:Height="25">' . "\n";
            echo '<Cell ss:MergeAcross="3" ss:StyleID="SummaryRow"><Data ss:Type="String">' . htmlspecialchars($tx('order.shipping_fee', 'Phi van chuyen') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="SummaryRow"><Data ss:Type="Number">' . $shippingFee . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        echo '<Row ss:Height="5"></Row>' . "\n";
        
        // Tổng thanh toán - Highlighted
        echo '<Row ss:Height="35">' . "\n";
        echo '<Cell ss:MergeAcross="3" ss:StyleID="TotalLabel"><Data ss:Type="String">' . htmlspecialchars($tx('order.total_payable', 'TONG THANH TOAN') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Total"><Data ss:Type="Number">' . round($totalPayable) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '</Table>' . "\n";
        echo '</Worksheet>' . "\n";
        echo '</Workbook>' . "\n";
    }

    /**
     * Tạo file XLSX thực sự cho báo giá từ form data
     */
    private function generateQuoteXlsxFromFormData($zip, $request)
    {
        $tx = fn (string $k, string $f = '') => $this->tExcel($k, $f);
        // Lấy dữ liệu sản phẩm từ form
        $products = $request->input('products', []);
        
        // Tính toán tổng giá trị sản phẩm (giá có VAT)
        // Đảm bảo tính tổng cho TẤT CẢ sản phẩm hợp lệ, không lọc bỏ theo product_catalogue_id
        $cartSubtotal = 0;
        foreach ($products as $product) {
            $name = trim($product['name'] ?? '');
            // Skip only completely empty products (should not happen due to validation)
            if (empty($name)) {
                continue;
            }
            
            $qty = (int)($product['qty'] ?? 0);
            $price = (float)($product['price'] ?? 0); // Giá chưa VAT
            $vatRate = (float)($product['vat_rate'] ?? 10); // VAT rate từ form
            // Tính giá có VAT
            $priceWithVat = $price * (1 + $vatRate / 100);
            // Thành tiền = giá có VAT * số lượng
            $cartSubtotal += $qty * $priceWithVat;
        }
        
        // Tính giảm giá
        $discount = (float)($request->input('promotion.discount', 0));
        $cartTotal = max($cartSubtotal - $discount, 0);
        
        // ✅ Giá sản phẩm đã bao gồm VAT, không cần tính VAT thêm
        $vatAmount = 0;
        
        // Tính phí vận chuyển
        $customShipping = $request->input('custom_shipping');
        if ($customShipping !== null && $customShipping !== '') {
            $shippingFee = (float)$customShipping;
            $shippingFee = max($shippingFee, 0);
        } else {
            // Tính phí ship tự động
            $deliveryType = $request->input('delivery_type', 'standard');
            $provinceId = $request->input('shipping_province_id') ?? $request->input('province_id');
            
            $freeThreshold = (int) getSystemConfig('shipping_free_threshold', env('SHIPPING_FREE_THRESHOLD', 0));
            $netSubtotal = max($cartTotal, 0);
            $qualifiesFree = ($freeThreshold > 0 && $netSubtotal >= $freeThreshold);
            
            if ($qualifiesFree) {
                $shippingFee = 0;
            } else {
                $mienBac = ['01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18'];
                $provinceCode = $provinceId ? str_pad((string)$provinceId, 2, '0', STR_PAD_LEFT) : null;
                $isMienBac = $provinceCode && in_array($provinceCode, $mienBac, true);
                
                if ($isMienBac) {
                    // Miền Bắc
                    if ($deliveryType === 'express') {
                        $fee = getSystemConfig('shipping_mien_bac_express', null);
                        $shippingFee = $fee !== null ? (int) $fee : 0;
                    } else {
                        $fee = getSystemConfig('shipping_mien_bac_standard', null);
                        $shippingFee = $fee !== null ? (int) $fee : 0;
                    }
                } else {
                    // Miền Trung/Nam
                    if ($deliveryType === 'express') {
                        $fee = getSystemConfig('shipping_mien_trung_nam_express', null);
                        $shippingFee = $fee !== null ? (int) $fee : 0;
                    } else {
                        $fee = getSystemConfig('shipping_mien_trung_nam_standard', null);
                        $shippingFee = $fee !== null ? (int) $fee : 0;
                    }
                }
            }
        }
        
        $totalPayable = max($cartTotal + $vatAmount + $shippingFee, 0);
        
        // Lấy thông tin khách hàng
        $fullname = $request->input('fullname');
        $phone = $request->input('phone');
        $email = $request->input('email');
        $company = $request->input('company');
        $address = $request->input('address');
        $provinceId = $request->input('province_id');
        $wardId = $request->input('ward_id');
        
        // Lấy tên tỉnh/thành phố và phường/xã
        $provinceName = '';
        if ($provinceId) {
            $province = \App\Models\Province::where('code', $provinceId)->first();
            $provinceName = $province ? $province->name : '';
        }
        
        $wardName = '';
        if ($wardId) {
            $ward = \App\Models\Ward::where('code', $wardId)->first();
            $wardName = $ward ? $ward->name : '';
        }
        
        $billingAddress = trim(implode(', ', array_filter([$address, $wardName, $provinceName])));
        
        // Lấy thông tin địa chỉ giao hàng (nếu có)
        $differentShippingAddressInput = $request->input('different_shipping_address');
        $differentShippingAddress = false;
        if ($differentShippingAddressInput === '1' || $differentShippingAddressInput === 'on' || $differentShippingAddressInput === true || $differentShippingAddressInput === 'true') {
            $differentShippingAddress = true;
        }
        
        // Lấy thông tin người nhận hàng (nếu có)
        $shippingFullname = $request->input('shipping_fullname', '');
        $shippingPhone = $request->input('shipping_phone', '');
        $shippingEmail = $request->input('shipping_email', '');
        $shippingCompany = $request->input('shipping_company', '');
        
        $shippingAddress = $billingAddress;
        if ($differentShippingAddress) {
            $shippingAddressBase = $request->input('shipping_address', '');
            $shippingProvinceId = $request->input('shipping_province_id');
            $shippingWardId = $request->input('shipping_ward_id');
            
            $shippingProvinceName = '';
            if ($shippingProvinceId) {
                $shippingProvince = \App\Models\Province::where('code', $shippingProvinceId)->first();
                $shippingProvinceName = $shippingProvince ? $shippingProvince->name : '';
            }
            
            $shippingWardName = '';
            if ($shippingWardId) {
                $shippingWard = \App\Models\Ward::where('code', $shippingWardId)->first();
                $shippingWardName = $shippingWard ? $shippingWard->name : '';
            }
            
            $shippingAddress = trim(implode(', ', array_filter([$shippingAddressBase, $shippingWardName, $shippingProvinceName])));
            
            if (empty($shippingAddress)) {
                $shippingAddress = $billingAddress;
            }
            
            if (empty($shippingFullname)) {
                $shippingFullname = $fullname;
            }
            if (empty($shippingPhone)) {
                $shippingPhone = $phone;
            }
            if (empty($shippingEmail)) {
                $shippingEmail = $email;
            }
            if (empty($shippingCompany)) {
                $shippingCompany = $company;
            }
        }
        
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // Tạo _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // Tạo xl/_rels/workbook.xml.rels
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="' . htmlspecialchars($tx('order.sheet_quote', 'Bao gia'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml với đầy đủ styles
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $styles .= '<fonts count="5">';
        $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 0: Normal
        $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 1: Bold
        $styles .= '<font><b/><sz val="18"/><color rgb="FFFFFF"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 2: Title
        $styles .= '<font><b/><sz val="12"/><color rgb="FFFFFF"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 3: SectionHeader
        $styles .= '<font><b/><sz val="11"/><color rgb="1F4788"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 4: Label/TotalLabel
        $styles .= '</fonts>';
        $styles .= '<fills count="6">';
        $styles .= '<fill><patternFill patternType="none"/></fill>';
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="5B9BD5"/></fill>'; // Blue - Header
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="FFF2CC"/></fill>'; // Yellow - Total
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="1F4788"/></fill>'; // Dark Blue - Title
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="4472C4"/></fill>'; // Blue - SectionHeader
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="E7F3FF"/></fill>'; // Light Blue - Label
        $styles .= '</fills>';
        $styles .= '<borders count="1">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>';
        $styles .= '</borders>';
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        $styles .= '<cellXfs count="10">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0: Normal
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 1: Bold
        $styles .= '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment horizontal="center"/></xf>'; // 2: Title
        $styles .= '<xf numFmtId="0" fontId="3" fillId="4" borderId="0" xfId="0" applyFont="1" applyFill="1"/></xf>'; // 3: SectionHeader
        $styles .= '<xf numFmtId="0" fontId="4" fillId="5" borderId="0" xfId="0" applyFont="1" applyFill="1"/></xf>'; // 4: Label
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></xf>'; // 5: Value
        $styles .= '<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></xf>'; // 6: Currency
        $styles .= '<xf numFmtId="0" fontId="1" fillId="1" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'; // 7: Header
        $styles .= '<xf numFmtId="0" fontId="4" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></xf>'; // 8: TotalLabel
        $styles .= '<xf numFmtId="3" fontId="4" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"/></xf>'; // 9: Total
        $styles .= '</cellXfs>';
        $styles .= '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        // Sheet 1: Quote
        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $worksheet .= '<cols>';
        $worksheet .= '<col min="1" max="1" width="8" customWidth="1"/>';  // STT
        $worksheet .= '<col min="2" max="2" width="50" customWidth="1"/>'; // Tên sản phẩm
        $worksheet .= '<col min="3" max="3" width="12" customWidth="1"/>'; // Số lượng
        $worksheet .= '<col min="4" max="4" width="18" customWidth="1"/>'; // Đơn giá
        $worksheet .= '<col min="5" max="5" width="20" customWidth="1"/>'; // Thành tiền
        $worksheet .= '</cols>';
        $worksheet .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Title Row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.title_quote_order', 'BAO GIA DON HANG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/></row>';
        
        // Created at
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.created_at', 'Ngay tao') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars(now()->format('d/m/Y H:i')) . '</t></is></c>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/></row>';
        
        // Section: customer info
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.section_customer_info', 'THONG TIN KHACH HANG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_fullname', 'Ho va ten') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($fullname) . '</t></is></c>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_phone', 'So dien thoai') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($phone) . '</t></is></c>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>Email:</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($email) . '</t></is></c>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_billing_address', 'Dia chi thanh toan') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($billingAddress) . '</t></is></c>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        if ($company) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_company_org', 'Co quan/To chuc') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($company) . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '"/>';
            $worksheet .= '<c r="E' . $rowIndex . '"/>';
            $worksheet .= '</row>';
        }
        
        // THÔNG TIN NGƯỜI NHẬN HÀNG (nếu có)
        if ($differentShippingAddress) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/></row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.section_recipient_info', 'THONG TIN NGUOI NHAN HANG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '"/>';
            $worksheet .= '<c r="E' . $rowIndex . '"/>';
            $worksheet .= '</row>';
            
            if ($shippingFullname) {
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_recipient_name', 'Ho va ten nguoi nhan') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($shippingFullname) . '</t></is></c>';
                $worksheet .= '<c r="C' . $rowIndex . '"/>';
                $worksheet .= '<c r="D' . $rowIndex . '"/>';
                $worksheet .= '<c r="E' . $rowIndex . '"/>';
                $worksheet .= '</row>';
            }
            
            if ($shippingPhone) {
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_recipient_phone', 'So dien thoai nguoi nhan') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($shippingPhone) . '</t></is></c>';
                $worksheet .= '<c r="C' . $rowIndex . '"/>';
                $worksheet .= '<c r="D' . $rowIndex . '"/>';
                $worksheet .= '<c r="E' . $rowIndex . '"/>';
                $worksheet .= '</row>';
            }
            
            if ($shippingEmail) {
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_recipient_email', 'Email nguoi nhan') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($shippingEmail) . '</t></is></c>';
                $worksheet .= '<c r="C' . $rowIndex . '"/>';
                $worksheet .= '<c r="D' . $rowIndex . '"/>';
                $worksheet .= '<c r="E' . $rowIndex . '"/>';
                $worksheet .= '</row>';
            }
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_shipping_address', 'Dia chi giao hang') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($shippingAddress) . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '"/>';
            $worksheet .= '<c r="E' . $rowIndex . '"/>';
            $worksheet .= '</row>';
            
            if ($shippingCompany) {
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_recipient_company', 'Co quan/To chuc nguoi nhan') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($shippingCompany) . '</t></is></c>';
                $worksheet .= '<c r="C' . $rowIndex . '"/>';
                $worksheet .= '<c r="D' . $rowIndex . '"/>';
                $worksheet .= '<c r="E' . $rowIndex . '"/>';
                $worksheet .= '</row>';
            }
        } else {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_shipping_address', 'Dia chi giao hang') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($billingAddress) . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '"/>';
            $worksheet .= '<c r="E' . $rowIndex . '"/>';
            $worksheet .= '</row>';
        }
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/></row>';
        
        // PHƯƠNG THỨC THANH TOÁN & GIAO HÀNG
        $method = $request->input('method', 'online');
        $deliveryType = $request->input('delivery_type', 'standard');
        
        $methodTexts = [
            'debt' => $tx('order.payment_debt', 'Cong no'),
            'online' => $tx('order.payment_online', 'Thanh toan truc tuyen'),
            'accumulated_fund' => $tx('order.payment_accumulated_fund', 'Quy tich luy'),
            'promotional_account' => $tx('order.payment_promotional_account', 'TK khuyen mai'),
            'cash' => $tx('order.payment_cash', 'Tien mat'),
            'transfer' => $tx('order.payment_transfer', 'Chuyen khoan'),
            'wallet' => $tx('order.payment_accumulated_fund', 'quy tich luy'),
        ];
        $methodDisplay = $methodTexts[$method] ?? $tx('order.unknown', 'Chua xac dinh');
        
        $deliveryTypeTexts = [
            'standard' => $tx('order.delivery_standard', 'Giao thuong'),
            'express' => $tx('order.delivery_express', 'Giao hoa toc'),
        ];
        $deliveryTypeDisplay = $deliveryTypeTexts[$deliveryType] ?? $tx('order.delivery_standard', 'Giao thuong');
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.section_payment_delivery', 'PHUONG THUC THANH TOAN & GIAO HANG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_payment_method', 'Phuong thuc thanh toan') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($methodDisplay) . '</t></is></c>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_delivery_method', 'Hinh thuc giao hang') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($deliveryTypeDisplay) . '</t></is></c>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        // THÔNG TIN HÓA ĐƠN VAT (nếu có)
        $vatInvoice = $request->boolean('vat_invoice', false);
        if ($vatInvoice) {
            $taxCompanyName = $request->input('tax_company_name', '');
            $taxCode = $request->input('tax_code', '');
            $taxAddress = $request->input('tax_address', '');
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/></row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.section_vat_invoice', 'THONG TIN HOA DON VAT'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '"/>';
            $worksheet .= '<c r="E' . $rowIndex . '"/>';
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_vat_invoice', 'Xuat hoa don VAT') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($tx('common.yes', 'Co'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '"/>';
            $worksheet .= '<c r="E' . $rowIndex . '"/>';
            $worksheet .= '</row>';
            
            if ($taxCompanyName) {
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_tax_company_name', 'Ten cong ty') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($taxCompanyName) . '</t></is></c>';
                $worksheet .= '<c r="C' . $rowIndex . '"/>';
                $worksheet .= '<c r="D' . $rowIndex . '"/>';
                $worksheet .= '<c r="E' . $rowIndex . '"/>';
                $worksheet .= '</row>';
            }
            
            if ($taxCode) {
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('common.tax_id', 'Ma so thue') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($taxCode) . '</t></is></c>';
                $worksheet .= '<c r="C' . $rowIndex . '"/>';
                $worksheet .= '<c r="D' . $rowIndex . '"/>';
                $worksheet .= '<c r="E' . $rowIndex . '"/>';
                $worksheet .= '</row>';
            }
            
            if ($taxAddress) {
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.label_invoice_address', 'Dia chi xuat hoa don') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($taxAddress) . '</t></is></c>';
                $worksheet .= '<c r="C' . $rowIndex . '"/>';
                $worksheet .= '<c r="D' . $rowIndex . '"/>';
                $worksheet .= '<c r="E' . $rowIndex . '"/>';
                $worksheet .= '</row>';
            }
        }
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/></row>';
        
        // DANH SÁCH SẢN PHẨM
        $rowIndex++;
        $productSectionRow = $rowIndex; // Lưu lại row index của section này để merge cell
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.section_product_list', 'DANH SACH SAN PHAM'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        // Table Header
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars($tx('common.no', 'STT'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.header_product_name', 'Ten san pham'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="C' . $rowIndex . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.header_qty', 'So luong'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="D' . $rowIndex . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.header_price_vnd', 'Don gia (VND)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="E' . $rowIndex . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.header_amount_vnd', 'Thanh tien (VND)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '</row>';
        
        // Data rows - Hiển thị TẤT CẢ sản phẩm đặt hộ, không lọc bỏ theo product_catalogue_id
        // Đảm bảo tất cả sản phẩm hợp lệ (có tên) đều được hiển thị trong báo giá
        $productRowNumber = 0; // Đếm số thứ tự thực tế của sản phẩm được hiển thị
        foreach ($products as $index => $product) {
            $name = trim($product['name'] ?? '');
            
            // Skip only completely empty products (should not happen due to validation, but safety check)
            if (empty($name)) {
                continue;
            }
            
            $productRowNumber++; // Tăng số thứ tự chỉ khi sản phẩm được hiển thị
            
            $qty = (int)($product['qty'] ?? 0);
            $price = (float)($product['price'] ?? 0); // Giá chưa VAT
            $vatRate = (float)($product['vat_rate'] ?? 10); // VAT rate từ form
            // Tính giá có VAT
            $priceWithVat = $price * (1 + $vatRate / 100);
            // Thành tiền = giá có VAT * số lượng
            $subtotal = $qty * $priceWithVat;
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '"><v>' . $productRowNumber . '</v></c>'; // Sử dụng productRowNumber thay vì ($index + 1)
            $worksheet .= '<c r="B' . $rowIndex . '" t="inlineStr"><is><t>' . htmlspecialchars($name) . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '"><v>' . $qty . '</v></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="6"><v>' . round($priceWithVat) . '</v></c>'; // Hiển thị giá có VAT
            $worksheet .= '<c r="E' . $rowIndex . '" s="6"><v>' . round($subtotal) . '</v></c>'; // Thành tiền có VAT
            $worksheet .= '</row>';
        }
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/></row>';
        
        // Summary rows
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '"/>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.total_product_value', 'Tong gia tri san pham') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="E' . $rowIndex . '" s="6"><v>' . round($cartSubtotal) . '</v></c>';
        $worksheet .= '</row>';
        
        if ($discount > 0) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '"/>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.discount', 'Giam gia') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="6"><v>' . round(-$discount) . '</v></c>';
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '"/>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.total_after_discount', 'Tong sau giam gia') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="6"><v>' . round($cartTotal) . '</v></c>';
            $worksheet .= '</row>';
        }
        
        if ($vatAmount > 0) {
            // Tính vat_rate từ vat_amount và cartTotal (cho đơn hàng cũ)
            $vatRate = $cartTotal > 0 ? round(($vatAmount / ($cartTotal - $vatAmount)) * 100, 2) : 0;
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '"/>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="1" t="inlineStr"><is><t>VAT (' . $vatRate . '%):</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="6"><v>' . round($vatAmount) . '</v></c>';
            $worksheet .= '</row>';
        }
        
        if ($shippingFee > 0) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '"/>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.shipping_fee', 'Phi van chuyen') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="6"><v>' . round($shippingFee) . '</v></c>';
            $worksheet .= '</row>';
        }
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/></row>';
        
        // Tổng thanh toán
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '"/>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars($tx('order.total_payable', 'TONG THANH TOAN') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="E' . $rowIndex . '" s="9"><v>' . round($totalPayable) . '</v></c>';
        $worksheet .= '</row>';
        
        $worksheet .= '</sheetData>';
        $worksheet .= '<mergeCells>';
        $worksheet .= '<mergeCell ref="A1:E1"/>'; // Title
        $worksheet .= '<mergeCell ref="B3:E3"/>'; // Ngày tạo
        $worksheet .= '<mergeCell ref="A5:E5"/>'; // Section: THÔNG TIN KHÁCH HÀNG
        $worksheet .= '<mergeCell ref="B6:E6"/>'; // Họ và tên
        $worksheet .= '<mergeCell ref="B7:E7"/>'; // Số điện thoại
        $worksheet .= '<mergeCell ref="B8:E8"/>'; // Email
        $worksheet .= '<mergeCell ref="B9:E9"/>'; // Địa chỉ thanh toán
        if ($company) {
            $worksheet .= '<mergeCell ref="B10:E10"/>'; // Cơ quan/Tổ chức
        }
        // Merge cells cho section người nhận hàng (nếu có)
        if ($differentShippingAddress) {
            $shippingStartRow = $company ? 12 : 11;
            $worksheet .= '<mergeCell ref="A' . $shippingStartRow . ':E' . $shippingStartRow . '"/>'; // Section: THÔNG TIN NGƯỜI NHẬN HÀNG
            // Các merge cells khác sẽ được tính toán động
        }
        // Merge cells cho phương thức thanh toán
        $paymentStartRow = $differentShippingAddress ? ($shippingStartRow + ($shippingFullname ? 1 : 0) + ($shippingPhone ? 1 : 0) + ($shippingEmail ? 1 : 0) + 2 + ($shippingCompany ? 1 : 0)) : ($company ? 12 : 11);
        $worksheet .= '<mergeCell ref="A' . $paymentStartRow . ':E' . $paymentStartRow . '"/>'; // Section: PHƯƠNG THỨC THANH TOÁN
        $worksheet .= '<mergeCell ref="B' . ($paymentStartRow + 1) . ':E' . ($paymentStartRow + 1) . '"/>'; // Phương thức thanh toán
        $worksheet .= '<mergeCell ref="B' . ($paymentStartRow + 2) . ':E' . ($paymentStartRow + 2) . '"/>'; // Hình thức giao hàng
        // Merge cells cho VAT (nếu có)
        if ($vatInvoice) {
            $vatStartRow = $paymentStartRow + 4;
            $worksheet .= '<mergeCell ref="A' . $vatStartRow . ':E' . $vatStartRow . '"/>'; // Section: THÔNG TIN HÓA ĐƠN VAT
            $worksheet .= '<mergeCell ref="B' . ($vatStartRow + 1) . ':E' . ($vatStartRow + 1) . '"/>'; // Xuất hóa đơn VAT
            if ($taxCompanyName) {
                $worksheet .= '<mergeCell ref="B' . ($vatStartRow + 2) . ':E' . ($vatStartRow + 2) . '"/>'; // Tên công ty
            }
            if ($taxCode) {
                $worksheet .= '<mergeCell ref="B' . ($vatStartRow + ($taxCompanyName ? 3 : 2)) . ':E' . ($vatStartRow + ($taxCompanyName ? 3 : 2)) . '"/>'; // Mã số thuế
            }
            if ($taxAddress) {
                $worksheet .= '<mergeCell ref="B' . ($vatStartRow + ($taxCompanyName ? 4 : 3) + ($taxCode ? 1 : 0)) . ':E' . ($vatStartRow + ($taxCompanyName ? 4 : 3) + ($taxCode ? 1 : 0)) . '"/>'; // Địa chỉ xuất hóa đơn
            }
        }
        $worksheet .= '<mergeCell ref="A' . $productSectionRow . ':E' . $productSectionRow . '"/>'; // Section: DANH SÁCH SẢN PHẨM
        $worksheet .= '</mergeCells>';
        $worksheet .= '</worksheet>';
        
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
    }

    /**
     * Thêm giao dịch thanh toán cho đơn hàng
     */
    public function addPayment(Request $request, $orderId)
    {
        try {
            $this->authorize('modules', 'order.index');
            
            $request->validate([
                'amount' => 'required|numeric|min:0',
                'method' => 'required|string|max:255',
                'content' => 'required|string|max:500',
                'collector' => 'required|string|max:255',
                'date' => 'required|date'
            ]);
            
            DB::beginTransaction();
            
            $order = $this->orderRepository->findById($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.order_not_found')
                ], 404);
            }
            
            // Kiểm tra đơn hàng đã bị hủy chưa
            if ($order->confirm === 'cancle') {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.cannot_add_payment_cancelled_order')
                ], 400);
            }
            
            // Lấy thông tin giao dịch hiện tại
            $logs = $order->notes ? (is_array($order->notes) ? $order->notes : json_decode($order->notes, true)) : [];
            $payments = collect($logs)->where('type', 'payment')->values();
            $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
            
            // Tính toán tổng tiền phải trả
            $cartTotal = (int)($order->cart['cartTotal'] ?? 0);
            $discount = (int)($order->promotion['discount'] ?? 0);
            $shippingRaw = $order->shipping ?? 0;
            $shippingFee = is_array($shippingRaw) ? (int)($shippingRaw['fee'] ?? 0) : (int)$shippingRaw;
            $vatAmount = (float)($order->vat_amount ?? 0);
            // ✅ Tổng thanh toán = cartTotal (đã trừ discount) + VAT + Phí giao hàng
            $totalPayable = max($cartTotal + $vatAmount + $shippingFee, 0);
            
            // Kiểm tra số tiền không vượt quá số tiền còn lại
            $remainingAmount = $totalPayable - $paidAmount;
            if ($remainingAmount <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng đã được thanh toán đủ. Không thể thêm giao dịch thanh toán mới.'
                ], 400);
            }
            if ($request->amount > $remainingAmount) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.payment_amount_exceeds_remaining', ['amount' => number_format($remainingAmount)])
                ], 400);
            }
            
            // Thêm giao dịch mới vào logs
            $transactionDate = $request->date ? \Carbon\Carbon::parse($request->date)->format('m/d/Y') : now()->format('m/d/Y');
            $newPayment = [
                'type' => 'payment',
                'date' => $transactionDate,
                'action_date' => now()->format('d/m/Y H:i'),
                'amount' => (float)$request->amount,
                'method' => $request->method,
                'content' => $request->content,
                'collector' => $request->collector,
                'by' => currentAdminUser()->name ?? 'Admin'
            ];
            
            $logs[] = $newPayment;
            $order->notes = $logs;
            
            // Cập nhật trạng thái thanh toán nếu đã thanh toán đủ
            $newPaidAmount = $paidAmount + $request->amount;
            if ($newPaidAmount >= $totalPayable) {
                $order->payment = 'paid';
            }
            
            $order->save();
            
            $orderFullyPaid = ($newPaidAmount >= $totalPayable);
            
            DB::commit();
            
            // Gửi email thông báo thanh toán thành công khi đơn hàng đã thanh toán đủ
            if ($orderFullyPaid) {
                try {
                    $order->refresh();
                    $order->load(['products', 'customer']);
                    
                    $payerEmail = $order->getPayerEmail();
                    if ($payerEmail) {
                        $poCodeDisplay = '';
                        if ($order->po_codes && is_array($order->po_codes)) {
                            $poCodes = [];
                            foreach ($order->po_codes as $po) {
                                if (!empty($po['po_code'])) {
                                    $poCodes[] = $po['po_code'];
                                }
                            }
                            $poCodeDisplay = !empty($poCodes) ? implode(', ', $poCodes) : ($order->code ?? $order->id);
                        } else {
                            $poCodeDisplay = $order->code ?? $order->id;
                        }
                        
                        $paidAt = $request->date ? \Illuminate\Support\Carbon::parse($request->date) : now();
                        $mailable = new \App\Mail\OrderPaymentSuccessMail($order, $poCodeDisplay, $paidAt);
                        Mail::to($payerEmail)->send($mailable);
                        
                        Log::info('Payment success email sent (add transaction)', [
                            'order_id' => $order->id,
                            'to' => $payerEmail,
                            'cc_count' => 0,
                        ]);
                    }
                } catch (\Exception $mailEx) {
                    Log::error('Gửi email thanh toán thành công (thêm giao dịch) thất bại: ' . $mailEx->getMessage(), [
                        'order_id' => $orderId,
                    ]);
                    // Không throw để không ảnh hưởng response
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => __('messages.success.payment_added')
            ]);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => __('messages.error.validation_failed'),
                'errors' => $e->errors()
            ], 422);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Add payment transaction failed: ' . $e->getMessage(), [
                'order_id' => $orderId,
                'request' => $request->all(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => __('messages.error.request_fail')
            ], 500);
        }
    }

    /**
     * Update document link for specific PO
     */
    public function updateDocumentLink(Request $request, $orderId)
    {
        $request->validate([
            'document_link' => 'required|string|max:500',
            'po_code' => 'required|string',
            'po_index' => 'nullable|integer'
        ]);

        try {
            $order = $this->orderRepository->getOrderById($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng'
                ], 404);
            }

            $poCode = $request->input('po_code');
            $poIndex = $request->input('po_index');
            $documentLink = $request->input('document_link');

            // Cập nhật document link cho PO cụ thể trong po_codes
            $poCodes = $order->po_codes ? (is_array($order->po_codes) ? $order->po_codes : json_decode($order->po_codes, true)) : [];
            
            $poUpdated = false;
            
            // Debug logging
            Log::info('Updating document link', [
                'order_id' => $orderId,
                'po_code' => $poCode,
                'po_index' => $poIndex,
                'po_codes_count' => count($poCodes),
                'po_codes' => $poCodes
            ]);
            
            // Nếu có po_index, cập nhật PO theo index
            if ($poIndex !== null) {
                if (isset($poCodes[$poIndex])) {
                    // Initialize document_links array if not exists
                    if (!isset($poCodes[$poIndex]['document_links'])) {
                        $poCodes[$poIndex]['document_links'] = [];
                    }
                    
                    // Add new document link to array
                    $poCodes[$poIndex]['document_links'][] = [
                        'url' => $documentLink,
                        'added_at' => now()->format('Y-m-d H:i:s'),
                        'added_by' => currentAdminUser()->name ?? 'Admin'
                    ];
                    
                    // Keep backward compatibility with single document_link
                    $poCodes[$poIndex]['document_link'] = $documentLink;
                    $poCodes[$poIndex]['document_updated_at'] = now()->format('Y-m-d H:i:s');
                    $poUpdated = true;
                    
                    Log::info('Updated PO by index', [
                        'po_index' => $poIndex,
                        'po_code' => $poCodes[$poIndex]['po_code'],
                        'document_link' => $documentLink,
                        'total_document_links' => count($poCodes[$poIndex]['document_links'])
                    ]);
                }
            } else {
                // Fallback: tìm PO đầu tiên có po_code trùng khớp
                foreach ($poCodes as $index => &$po) {
                    if ($po['po_code'] === $poCode) {
                        // Initialize document_links array if not exists
                        if (!isset($po['document_links'])) {
                            $po['document_links'] = [];
                        }
                        
                        // Add new document link to array
                        $po['document_links'][] = [
                            'url' => $documentLink,
                            'added_at' => now()->format('Y-m-d H:i:s'),
                            'added_by' => currentAdminUser()->name ?? 'Admin'
                        ];
                        
                        // Keep backward compatibility with single document_link
                        $po['document_link'] = $documentLink;
                        $po['document_updated_at'] = now()->format('Y-m-d H:i:s');
                        $poUpdated = true;
                        
                        Log::info('Updated PO by code fallback', [
                            'po_index' => $index,
                            'po_code' => $poCode,
                            'document_link' => $documentLink,
                            'total_document_links' => count($po['document_links'])
                        ]);
                        break;
                    }
                }
            }
            
            if (!$poUpdated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy PO code trong đơn hàng'
                ], 404);
            }
            
            // Cập nhật po_codes với document link mới
            $order->po_codes = $poCodes;
            
            // Cập nhật document link chung cho đơn hàng (fallback)
            $order->document_link = $documentLink;
            
            $order->save();

            Log::info('PO document link updated', [
                'order_id' => $order->id,
                'po_code' => $poCode,
                'po_index' => $poIndex,
                'document_link' => $documentLink
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật link tài liệu cho PO ' . $poCode . ' thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Cập nhật link tài liệu thất bại: ' . $e->getMessage(), [
                'order_id' => $orderId,
                'po_code' => $request->input('po_code'),
                'po_index' => $request->input('po_index'),
                'document_link' => $request->input('document_link')
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi cập nhật link tài liệu: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateInvoiceNumber(Request $request, $orderId)
    {
        $this->authorize('modules', 'order.index');
        
        $request->validate([
            'invoice_number' => 'nullable|string|max:100'
        ]);

        try {
            $order = $this->orderRepository->getOrderById($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng'
                ], 404);
            }

            $invoiceNumber = $request->input('invoice_number');
            
            $this->orderRepository->update($orderId, [
                'invoice_number' => $invoiceNumber
            ]);

            Log::info('Invoice number updated', [
                'order_id' => $orderId,
                'invoice_number' => $invoiceNumber
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật số hóa đơn thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Cập nhật số hóa đơn thất bại: ' . $e->getMessage(), [
                'order_id' => $orderId,
                'invoice_number' => $request->input('invoice_number')
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi cập nhật số hóa đơn: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if a product matches the PO's product type
     */
    private function productMatchesPOType($product, $poProductType)
    {
        // Debug logging
        Log::info('Checking product match', [
            'product_name' => $product->name ?? 'N/A',
            'product_option' => $product->option ?? 'N/A',
            'po_product_type' => $poProductType
        ]);
        
        // If product has option data, check if it matches the PO type
        if (isset($product->option) && $product->option) {
            $option = is_string($product->option) ? json_decode($product->option, true) : $product->option;
            
            // Check product_type field in option data (most reliable method)
            if (isset($option['product_type'])) {
                // Direct match
                if ($option['product_type'] === $poProductType) {
                    Log::info('Product matches PO type via option.product_type (exact match)', [
                        'option_product_type' => $option['product_type'],
                        'po_product_type' => $poProductType
                    ]);
                    return true;
                }
                
                // Oligo subtypes should match 'oligo' PO type
                $oligoSubtypes = ['premium', 'long', 'hiod', 'genomic', 'osp', 'gspga', 'endo_exo', 'single_fluor', 'probe'];
                if ($poProductType === 'oligo' && in_array($option['product_type'], $oligoSubtypes)) {
                    Log::info('Product matches oligo type via option.product_type (subtype match)');
                    return true;
                }
            }
            
            // Check if this is an oligo product via oligo_sequences
            if (isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                $oligoTypes = ['oligo', 'premium', 'long', 'hiod', 'genomic', 'osp', 'gspga', 'endo_exo', 'single_fluor', 'probe'];
                if (in_array($poProductType, $oligoTypes)) {
                    Log::info('Product matches oligo type via option.oligo_sequences');
                    return true;
                }
            }
            
            // Check type field in option data
            if (isset($option['type'])) {
                if ($option['type'] === $poProductType) {
                    Log::info('Product matches PO type via option.type', [
                        'option_type' => $option['type'],
                        'po_product_type' => $poProductType
                    ]);
                    return true;
                }
            }
        }
        
        // Check product name for type indicators
        $productName = strtolower($product->name ?? '');
        
        // Map PO product types to name patterns (more comprehensive)
        $typePatterns = [
            'hiod' => ['hiod oligo', 'hiod'],
            'long' => ['long oligo', 'long'],
            'premium' => ['premium oligo', 'premium'],
            'genomic' => ['genomic', 'plate'],
            'osp' => ['osp'],
            'gspga' => ['gspga'],
            'probe' => ['taqman probe', 'probe', 'taqman'],
            'endo_exo' => ['endo-exo modification', 'endo', 'exo'],
            'single_fluor' => ['single flourescene modification', 'single fluor', 'fluorescence'],
            'oligo' => ['oligo', 'primer', 'probe', 'single', 'fluor', 'modification'],
            'bio' => ['bio', 'biological', 'enzyme', 'reagent', 'kit'],
            'service' => ['service', 'dịch vụ', 'sequencing', 'analysis'],
            'equipment' => ['equipment', 'thiết bị', 'instrument', 'machine', 'device']
        ];
        
        if (isset($typePatterns[$poProductType])) {
            foreach ($typePatterns[$poProductType] as $pattern) {
                if (strpos($productName, $pattern) !== false) {
                    Log::info('Product matches type via name pattern', [
                        'pattern' => $pattern,
                        'product_name' => $productName
                    ]);
                    return true;
                }
            }
        }
        
        // Lenient matching for all product types (not just oligo)
        $lenientTerms = [
            'oligo' => ['oligo', 'primer', 'probe', 'sequence', 'dna', 'rna', 'single', 'fluor', 'modification'],
            'bio' => ['bio', 'enzyme', 'reagent', 'kit', 'buffer', 'solution'],
            'service' => ['service', 'dịch vụ', 'sequencing', 'analysis', 'consultation'],
            'equipment' => ['equipment', 'thiết bị', 'instrument', 'machine', 'device', 'apparatus']
        ];
        
        if (isset($lenientTerms[$poProductType])) {
            foreach ($lenientTerms[$poProductType] as $term) {
                if (strpos($productName, $term) !== false) {
                    Log::info('Product matches type via lenient matching', [
                        'term' => $term,
                        'product_name' => $productName,
                        'po_product_type' => $poProductType
                    ]);
                    return true;
                }
            }
        }
        
        Log::info('Product does not match PO type', [
            'product_name' => $productName,
            'po_product_type' => $poProductType
        ]);
        return false;
    }

    /**
     * Get product name pattern for a given PO product type
     */
    private function getProductNamePattern($poProductType)
    {
        switch ($poProductType) {
            case 'endo_exo':
                return 'endo';
            case 'single_fluor':
                return 'single';
            case 'probe':
                return 'probe';
            case 'premium':
                return 'premium';
            case 'genomic':
                return 'genomic';
            case 'hiod':
                return 'hiod';
            case 'long':
                return 'long';
            case 'osp':
                return 'osp';
            case 'gspga':
                return 'gspga';
            case 'oligo':
                return 'oligo';
            case 'bio':
                return 'bio';
            case 'service':
                return 'service';
            case 'equipment':
                return 'equipment';
            default:
                return null;
        }
    }

    /**
     * Tạo production records cho đơn hàng
     */
    private function createProductionRecordsForOrder($order): void
    {
        try {
            Log::info('Creating production records for order after payment confirmation', [
                'order_id' => $order->id,
                'order_code' => $order->code
            ]);

            // ✅ FIX: Load trực tiếp từ order_product table để lấy TẤT CẢ products (kể cả cùng product_id)
            $orderProductsFromDB = DB::table('order_product')
                ->where('order_id', $order->id)
                ->orderBy('id', 'asc')
                ->get();
            
            if ($orderProductsFromDB->isEmpty()) {
                Log::warning('No products found in order for production creation', [
                    'order_id' => $order->id,
                    'order_code' => $order->code
                ]);
                return;
            }

            // Reload order để có po_codes
            $order = $this->orderRepository->findById($order->id);
            
            $createdCount = 0;

            // Tạo production record cho từng order_product
            foreach ($orderProductsFromDB as $index => $orderProductItem) {
                // Lấy thông tin từ order_product
                $productId = $orderProductItem->product_id;
                $quantity = $orderProductItem->qty ?? 1;
                $orderProductId = $orderProductItem->id;
                
                // Parse option để lấy product_type
                $option = json_decode($orderProductItem->option ?? '{}', true);
                $productType = $option['product_type'] ?? null;
                
                // ✅ FIX: Tìm mã PO đúng cho order_product này theo index
                // PO code thứ i trong po_codes array tương ứng với order_product thứ i
                $poCode = null;
                if ($order->po_codes && is_array($order->po_codes) && isset($order->po_codes[$index])) {
                    $poCode = $order->po_codes[$index]['po_code'] ?? null;
                }
                
                // Fallback: dùng findPOCodeForProduct nếu không tìm thấy theo index
                if (!$poCode) {
                    $poCode = $this->findPOCodeForProduct($order, $productId);
                }
                
                // ✅ FIX: Kiểm tra existing production bằng order_product_id (chính xác nhất)
                // Hoặc bằng cả product_id VÀ po_code
                $existingProduction = \App\Models\Production::where('order_id', $order->id)
                    ->where(function($query) use ($orderProductId, $productId, $poCode) {
                        // Nếu có order_product_id trong production, match theo đó
                        if (Schema::hasColumn('productions', 'order_product_id')) {
                            $query->where('order_product_id', $orderProductId);
                        } else {
                            // Fallback: match theo product_id + po_code
                            $query->where('product_id', $productId)
                                  ->where('po_code', $poCode);
                        }
                    })
                    ->first();
                    
                if ($existingProduction) {
                    Log::info('Production record already exists for order_product', [
                        'order_id' => $order->id,
                        'order_product_id' => $orderProductId,
                        'product_id' => $productId,
                        'po_code' => $poCode,
                        'production_id' => $existingProduction->id
                    ]);
                    continue;
                }
                
                // Xác định group dựa trên product_type hoặc tên sản phẩm
                $group = $this->determineProductionGroupFromOrderProduct($orderProductItem);
                
                // Tạo production record
                // Xác định distribution_id (Vùng KV xử lý) dựa trên province_id của order
                $distributionId = $this->determineDistribution($order);
                
                $productionData = [
                    'order_id' => $order->id,
                    'customer_id' => $order->customer_id,
                    'product_id' => $productId,
                    'po_code' => $poCode,
                    'quantity' => $quantity,
                    'group' => $group,
                    'status' => 'pending',
                    'branch' => 'main',
                    'distribution_id' => $distributionId,
                ];
                
                // Thêm order_product_id nếu column tồn tại
                if (Schema::hasColumn('productions', 'order_product_id')) {
                    $productionData['order_product_id'] = $orderProductId;
                }
                
                // Thêm product_type nếu có
                if ($productType) {
                    $productionData['product_type'] = $productType;
                }
                
                $production = \App\Models\Production::create($productionData);
                
                $createdCount++;
                
                Log::info('Production record created after payment confirmation', [
                    'production_id' => $production->id,
                    'order_id' => $order->id,
                    'order_product_id' => $orderProductId,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'po_code' => $poCode,
                    'product_type' => $productType
                ]);
            }
            
            Log::info('Production records creation completed after payment confirmation', [
                'order_id' => $order->id,
                'created_count' => $createdCount
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to create production records after payment confirmation', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Tìm mã PO đúng cho sản phẩm từ po_codes array
     * Match dựa trên product_type và thứ tự xuất hiện
     */
    private function findPOCodeForProduct($order, $productId): string
    {
        // Nếu có po_codes (JSON array), tìm mã PO phù hợp
        if ($order->po_codes && is_array($order->po_codes)) {
            // Lấy product từ order để biết product_type
            $targetProduct = null;
            $targetProductIndex = -1;
            
            foreach ($order->products as $index => $product) {
                if ($product->id == $productId) {
                    $targetProduct = $product;
                    $targetProductIndex = $index;
                    break;
                }
            }
            
            if ($targetProduct && isset($targetProduct->pivot->option)) {
                $option = json_decode($targetProduct->pivot->option, true);
                $productType = $option['product_type'] ?? null;
                
                if ($productType) {
                    // Đếm số sản phẩm cùng type trước sản phẩm này
                    $sameTypeCount = 0;
                    for ($i = 0; $i < $targetProductIndex; $i++) {
                        $prod = $order->products[$i];
                        if (isset($prod->pivot->option)) {
                            $opt = json_decode($prod->pivot->option, true);
                            if (isset($opt['product_type']) && $opt['product_type'] === $productType) {
                                $sameTypeCount++;
                            }
                        }
                    }
                    
                    // Tìm PO code cùng product_type theo thứ tự
                    $matchedPoIndex = 0;
                    foreach ($order->po_codes as $poData) {
                        if (isset($poData['product_type']) && $poData['product_type'] === $productType) {
                            if ($matchedPoIndex === $sameTypeCount) {
                                return $poData['po_code'];
                            }
                            $matchedPoIndex++;
                        }
                    }
                }
            }
        }
        
        // Nếu chỉ có po_code đơn (string), dùng nó
        if ($order->po_code) {
            return $order->po_code;
        }
        
        // Fallback: dùng order code
        return '#' . $order->code;
    }

    /**
     * Xác định group cho production dựa trên tên sản phẩm
     */
    private function determineProductionGroup($product): string
    {
        $productName = strtolower($product->pivot->name ?? $product->name ?? '');
        
        // Mapping group dựa trên tên sản phẩm
        if (strpos($productName, 'oligo') !== false) {
            return 'oligo';
        } elseif (strpos($productName, 'bio') !== false || strpos($productName, 'enzyme') !== false) {
            return 'bio';
        } elseif (strpos($productName, 'service') !== false || strpos($productName, 'dịch vụ') !== false) {
            return 'service';
        } elseif (strpos($productName, 'equipment') !== false || strpos($productName, 'thiết bị') !== false) {
            return 'equipment';
        }
        
        // Default
        return 'other';
    }
    
    /**
     * Xác định group từ order_product item (DB record)
     */
    private function determineProductionGroupFromOrderProduct($orderProductItem): string
    {
        $productName = strtolower($orderProductItem->name ?? '');
        
        // Parse option để lấy product_type
        $option = json_decode($orderProductItem->option ?? '{}', true);
        $productType = strtolower($option['product_type'] ?? '');
        
        // Mapping group dựa trên product_type hoặc tên sản phẩm
        if (in_array($productType, ['oli', 'oligo']) || strpos($productName, 'oligo') !== false) {
            return 'oligo';
        } elseif (strpos($productType, 'bio') !== false || strpos($productName, 'bio') !== false || strpos($productName, 'enzyme') !== false) {
            return 'bio';
        } elseif (strpos($productName, 'service') !== false || strpos($productName, 'dịch vụ') !== false) {
            return 'service';
        } elseif (strpos($productName, 'equipment') !== false || strpos($productName, 'thiết bị') !== false) {
            return 'equipment';
        }
        
        // Default - sử dụng 'general' để nhất quán với determineProductionGroup
        return 'general';
    }

    /**
     * Download Excel file that was uploaded when creating order
     * 
     * @param int $id Order ID
     * @param int $productIndex PO index (0-based)
     * @return \Illuminate\Http\Response
     */
    public function downloadExcel($id, $productIndex)
    {
        // ✅ Cho phép cả user có quyền order.index hoặc production.index
        // Vì user có thể truy cập từ production management
        $hasOrderPermission = Gate::allows('modules', 'order.index');
        $hasProductionPermission = Gate::allows('modules', 'production.index');
        
        if (!$hasOrderPermission && !$hasProductionPermission) {
            abort(403, 'Không có quyền truy cập');
        }
        
        try {
            // Get order
            $order = $this->orderRepository->getOrderById($id);
            if (!$order) {
                return back()->with('error', __('messages.error.not_found'));
            }
            
            // Get PO code from po_codes array using productIndex
            $poCode = null;
            $poData = null;
            if ($order->po_codes && is_array($order->po_codes)) {
                if (isset($order->po_codes[$productIndex])) {
                    $poData = $order->po_codes[$productIndex];
                    $poCode = $poData['po_code'] ?? null;
                }
            }
            
            // Get all products from order_product table
            $allProducts = DB::table('order_product')
                ->where('order_id', $id)
                ->select('id', 'order_id', 'product_id', 'name', 'qty', 'price', 'option', 'uuid')
                ->get();
            
            // Find the correct product using same logic as getPODetails
            $targetProduct = null;
            
            if ($poData && isset($poData['product_type'])) {
                // Count how many PO codes of the same type come before this one
                $sameTypeCount = 0;
                for ($i = 0; $i < $productIndex; $i++) {
                    if (isset($order->po_codes[$i]) && $order->po_codes[$i]['product_type'] === $poData['product_type']) {
                        $sameTypeCount++;
                    }
                }
                
                // Find all products that match this product_type
                $matchingProducts = [];
                foreach ($allProducts as $product) {
                    $option = json_decode($product->option ?? '{}', true);
                    if (isset($option['product_type']) && $option['product_type'] === $poData['product_type']) {
                        $matchingProducts[] = $product;
                    }
                }
                
                // Select the product at the correct position (sameTypeCount)
                if (isset($matchingProducts[$sameTypeCount])) {
                    $targetProduct = $matchingProducts[$sameTypeCount];
                } elseif (!empty($matchingProducts)) {
                    // Fallback to first matching product
                    $targetProduct = $matchingProducts[0];
                }
            }
            
            // Fallback: use sequential index if no product found by type
            if (!$targetProduct && $productIndex >= 0 && $productIndex < count($allProducts)) {
                $targetProduct = $allProducts[$productIndex];
            } elseif (!$targetProduct && !empty($allProducts)) {
                // Last resort: use first product
                $targetProduct = $allProducts[0];
            }
            
            if (!$targetProduct) {
                return back()->with('error', __('messages.error.not_found'));
            }
            
            // ✅ Tìm file Excel từ bảng order_product_files
            $fileRecord = \App\Models\OrderProductFile::where('order_product_id', $targetProduct->id)
                ->where('file_type', 'excel')
                ->first();
            
            if (!$fileRecord) {
                Log::warning('Excel file record not found in database', [
                    'order_id' => $id,
                    'product_index' => $productIndex,
                    'po_code' => $poCode,
                    'order_product_id' => $targetProduct->id
                ]);
                return back()->with('error', __('messages.error.file_not_found'));
            }
            
            // Check if file exists in storage
            if (!$fileRecord->fileExists()) {
                Log::error('Excel file not found in storage', [
                    'order_id' => $id,
                    'product_index' => $productIndex,
                    'po_code' => $poCode,
                    'order_product_id' => $targetProduct->id,
                    'file_path' => $fileRecord->file_path,
                    'file_name' => $fileRecord->file_name
                ]);
                return back()->with('error', __('messages.error.file_not_found'));
            }
            
            // Return file download
            return response()->download($fileRecord->full_path, $fileRecord->file_name);
            
        } catch (\Exception $e) {
            Log::error('Error downloading Excel file', [
                'order_id' => $id,
                'product_index' => $productIndex,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Xuất báo cáo tổng hợp Excel của orders
     */
    public function exportComprehensiveReport(Request $request)
    {
        $this->authorize('modules', 'order.index');
        
        try {
            // Lấy tham số filter
            $startDate = null;
            $endDate = null;
            
            if ($request->input('startDate')) {
                try {
                    $startDate = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('startDate'))->startOfDay()->format('Y-m-d H:i:s');
                } catch (\Exception $e) {
                    // Fallback: thử parse với format khác
                    try {
                        $startDate = \Carbon\Carbon::parse($request->input('startDate'))->startOfDay()->format('Y-m-d H:i:s');
                    } catch (\Exception $e2) {
                        // Bỏ qua nếu không parse được
                    }
                }
            }
            
            if ($request->input('endDate')) {
                try {
                    $endDate = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('endDate'))->endOfDay()->format('Y-m-d H:i:s');
                } catch (\Exception $e) {
                    // Fallback: thử parse với format khác
                    try {
                        $endDate = \Carbon\Carbon::parse($request->input('endDate'))->endOfDay()->format('Y-m-d H:i:s');
                    } catch (\Exception $e2) {
                        // Bỏ qua nếu không parse được
                    }
                }
            }
            
            // Query orders với đầy đủ thông tin
            $query = DB::table('orders')
                ->select([
                    'orders.*',
                    'provinces.name as province_name',
                    'customers.code as customer_code',
                    'customers.name as customer_name',
                    'orders.customer_type as order_customer_type',
                    'customers.customer_type as customer_customer_type',
                    'customers.vat_company as customer_company',
                    'customers.email as customer_email',
                    'customers.phone as customer_phone',
                    'accumulated_funds.balance as accumulated_fund_balance'
                ])
                ->leftJoin('provinces', 'orders.province_id', '=', 'provinces.code')
                ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
                ->leftJoin('accumulated_funds', function($join) {
                    $join->on('accumulated_funds.customer_id', '=', 'orders.customer_id')
                         ->whereNull('accumulated_funds.deleted_at');
                })
                ->whereNull('orders.deleted_at');
            
            if ($startDate) {
                $query->where('orders.created_at', '>=', $startDate);
            }
            if ($endDate) {
                $query->where('orders.created_at', '<=', $endDate);
            }
            
            $orders = $query->orderBy('orders.id', 'asc')->get();
            
            // Lấy distribution_name từ bảng productions (Quản lý sản xuất) cho mỗi order
            foreach ($orders as $order) {
                // Lấy distribution_id từ production đầu tiên của order
                $production = DB::table('productions')
                    ->where('order_id', $order->id)
                    ->whereNotNull('distribution_id')
                    ->orderBy('id', 'asc')
                    ->first();
                
                if ($production && $production->distribution_id) {
                    $distribution = DB::table('distributions')
                        ->where('id', $production->distribution_id)
                        ->whereNull('deleted_at')
                        ->first();
                    $order->distribution_name = $distribution->name ?? null;
                } else {
                    $order->distribution_name = null;
                }
            }
            
            // Kiểm tra có dữ liệu không
            if ($orders->isEmpty()) {
                return back()->with('warning', 'Không có dữ liệu đơn hàng trong khoảng thời gian đã chọn.');
            }
            
            Log::info('Exporting comprehensive report', [
                'orders_count' => $orders->count(),
                'start_date' => $startDate,
                'end_date' => $endDate
            ]);
            
            // Tạo file Excel XLSX thực sự (ZIP archive)
            if (!class_exists('ZipArchive')) {
                return back()->with('error', 'ZipArchive extension is not installed');
            }
            
            $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
            if ($tempFile === false) {
                return back()->with('error', 'Cannot create temporary file');
            }
            
            $zip = new \ZipArchive();
            if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
                @unlink($tempFile);
                return back()->with('error', 'Cannot create Excel file');
            }
            
            try {
                $this->generateComprehensiveReportXlsx($zip, $orders);
                $zip->close();
                
                $filename = 'bao_cao_tong_hop_orders_' . date('Y-m-d_H-i-s') . '.xlsx';
                return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
                ])->deleteFileAfterSend(true);
            } catch (\Exception $e) {
                if ($zip->numFiles > 0) {
                    @$zip->close();
                }
                if (file_exists($tempFile)) {
                    @unlink($tempFile);
                }
                Log::error('Export comprehensive report failed: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString()
                ]);
                return back()->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]));
            }
            
        } catch (\Exception $e) {
            Log::error('Export comprehensive report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['_token'])
            ]);
            return back()->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]));
        }
    }
    
    /**
     * Tạo file XLSX thực sự cho báo cáo tổng hợp
     */
    private function generateComprehensiveReportXlsx($zip, $orders)
    {
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // Tạo _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // Tạo xl/_rels/workbook.xml.rels
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="Báo cáo tổng hợp" sheetId="1" r:id="rId1"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml với các style cần thiết
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        
        // Fonts: 0=Normal, 1=Bold 11, 2=Title Bold 16 White, 3=Summary Bold 11 Blue, 4=Header Bold 11 White
        $styles .= '<fonts count="5">';
        $styles .= '<font><sz val="10"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 0: Normal 10
        $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 1: Bold 11
        $styles .= '<font><b/><sz val="16"/><color rgb="FFFFFF"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 2: Title Bold 16 White
        $styles .= '<font><b/><sz val="11"/><color rgb="1F4788"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 3: Summary Bold 11 Blue
        $styles .= '<font><b/><sz val="11"/><color rgb="FFFFFF"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 4: Header Bold 11 White
        $styles .= '</fonts>';
        
        // Fills: 0=None, 1=Blue Title, 2=Yellow Summary, 3=Blue Header, 4=Light Gray
        $styles .= '<fills count="5">';
        $styles .= '<fill><patternFill patternType="none"/></fill>'; // 0: None
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="1F4788"/></fill>'; // 1: Blue Title
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="FFF2CC"/></fill>'; // 2: Yellow Summary
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="5B9BD5"/></fill>'; // 3: Blue Header
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="D0D0D0"/></fill>'; // 4: Light Gray
        $styles .= '</fills>';
        
        // Borders: 0=None, 1=Thin, 2=Thick
        $styles .= '<borders count="3">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>'; // 0: No border
        $styles .= '<border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/></border>'; // 1: Thin border
        $styles .= '<border><left style="medium"/><right style="medium"/><top style="medium"/><bottom style="medium"/><diagonal/></border>'; // 2: Thick border
        $styles .= '</borders>';
        
        // Cell style XFs
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        
        // Cell XFs: 0=Normal, 1=Bold, 2=Title, 3=Summary, 4=SummaryCurrency, 5=Header, 6=Cell, 7=Currency
        $styles .= '<cellXfs count="8">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0: Normal
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 1: Bold
        $styles .= '<xf numFmtId="0" fontId="2" fillId="1" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>'; // 2: Title
        $styles .= '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="left" vertical="center"/></xf>'; // 3: Summary
        $styles .= '<xf numFmtId="3" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1"><alignment horizontal="right" vertical="center"/></xf>'; // 4: SummaryCurrency
        $styles .= '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'; // 5: Header
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment vertical="center"/></xf>'; // 6: Cell
        $styles .= '<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'; // 7: Currency
        $styles .= '</cellXfs>';
        
        $styles .= '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);
        
        // Helper function để chuyển số cột thành chữ cái
        $numberToColumnLetter = function($number) {
            $letter = '';
            while ($number >= 0) {
                $letter = chr(65 + ($number % 26)) . $letter;
                $number = intval($number / 26) - 1;
                if ($number < 0) break;
            }
            return $letter;
        };
        
        // Tạo xl/worksheets/sheet1.xml
        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        
        // Column widths (27 columns) - convert from points to Excel width units (divide by 7)
        $columnWidths = [50, 60, 120, 200, 150, 80, 100, 180, 120, 100, 120, 80, 100, 80, 120, 120, 100, 100, 100, 100, 100, 100, 100, 120, 80, 120, 100];
        $worksheet .= '<cols>';
        foreach ($columnWidths as $index => $width) {
            $colNum = $index + 1;
            $excelWidth = round($width / 7, 2); // Convert points to Excel width units
            $worksheet .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $excelWidth . '" customWidth="1"/>';
        }
        $worksheet .= '</cols>';
        
        $worksheet .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Tính tổng doanh thu từ tất cả orders (bao gồm VAT và shipping)
        $totalRevenue = 0;
        $totalPaid = 0;
        $totalRemaining = 0;
        
        foreach ($orders as $order) {
            $cart = is_string($order->cart) ? json_decode($order->cart, true) : ($order->cart ?? []);
            $cartTotal = (float)($cart['cartTotal'] ?? 0);
            $vatAmount = (float)($order->vat_amount ?? 0);
            $shippingFee = (float)($order->shipping ?? 0);
            
            // ✅ Tổng doanh thu = cartTotal (đã trừ discount) + VAT + Shipping
            $orderTotal = max($cartTotal + $vatAmount + $shippingFee, 0);
            $totalRevenue += $orderTotal;
            
            // Tính đã thanh toán
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            if (is_array($notes)) {
                $payments = collect($notes)->where('type', 'payment')->values();
                $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
                $totalPaid += $paidAmount;
            }
        }
        $totalRemaining = max($totalRevenue - $totalPaid, 0);
        
        // Title Row (merged across 27 columns: A to AA)
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '" ht="35">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>BÁO CÁO TỔNG HỢP ĐƠN HÀNG</t></is></c>';
        $worksheet .= '</row>';
        
        // Empty row for spacing
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '" ht="5">';
        $worksheet .= '<c r="A' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        // Summary rows: TỔNG DOANH THU
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '" ht="30">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>TỔNG DOANH THU</t></is></c>';
        $worksheet .= '<c r="D' . $rowIndex . '" s="4"><v>' . round($totalRevenue) . '</v></c>';
        $worksheet .= '<c r="J' . $rowIndex . '" s="3" t="inlineStr"><is><t>Tổng doanh thu:</t></is></c>';
        $worksheet .= '<c r="K' . $rowIndex . '" s="4"><v>' . round($totalRevenue) . '</v></c>';
        $worksheet .= '<c r="M' . $rowIndex . '" s="3" t="inlineStr"><is><t>Còn lại:</t></is></c>';
        $worksheet .= '<c r="O' . $rowIndex . '" s="4"><v>' . round($totalRemaining) . '</v></c>';
        // Fill remaining cells (P to AA)
        for ($j = 16; $j <= 27; $j++) {
            $colLetter = $numberToColumnLetter($j - 1);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="6"/>';
        }
        $worksheet .= '</row>';
        
        // Row: Đã thanh toán
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '" ht="25">';
        // Fill cells A to I
        for ($j = 1; $j <= 9; $j++) {
            $colLetter = $numberToColumnLetter($j - 1);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="6"/>';
        }
        $worksheet .= '<c r="J' . $rowIndex . '" s="3" t="inlineStr"><is><t>Đã thanh toán:</t></is></c>';
        $worksheet .= '<c r="K' . $rowIndex . '" s="4"><v>' . round($totalPaid) . '</v></c>';
        // Fill remaining cells (L to AA)
        for ($j = 12; $j <= 27; $j++) {
            $colLetter = $numberToColumnLetter($j - 1);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="6"/>';
        }
        $worksheet .= '</row>';
        
        // Empty row for spacing
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '" ht="5">';
        $worksheet .= '<c r="A' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        // Header row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '" ht="30">';
        $headers = [
            'STT', 'ID', 'Thời gian', 'Đơn vị', 'Khách hàng', 'Miền', 'Tỉnh', 'PO#', 
            'Sản phẩm', 'Nhóm', 'Quy cách', 'Số lượng', 'Tổng chiều dài (mer)', 
            'Phí Ship', 'Thành tiền', 'Tổng thành tiền', 'SL Premimum.02', 
            'Chiều dài Premimum.02', 'Dạng Oligo', 'SL Premimum.00', 
            'Chiều dài Premimum.00', 'Thanh toán', 'Còn lại', 'Ngày thanh toán', 
            'QTL', 'Ngày giao hàng', 'Phân loại'
        ];
        foreach ($headers as $colIndex => $header) {
            $colLetter = $numberToColumnLetter($colIndex);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($header) . '</t></is></c>';
        }
        $worksheet .= '</row>';
        
        // Data rows
        $stt = 0;
        foreach ($orders as $order) {
            $cart = is_string($order->cart) ? json_decode($order->cart, true) : ($order->cart ?? []);
            $poCodes = is_string($order->po_codes) ? json_decode($order->po_codes, true) : ($order->po_codes ?? []);
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            
            // Lấy products của order
            $orderProducts = DB::table('order_product')
                ->where('order_id', $order->id)
                ->get();
            
            // Nếu không có PO codes, tạo một row với thông tin cơ bản
            if (empty($poCodes) || !is_array($poCodes)) {
                $stt++;
                $rowIndex++;
                $worksheet .= $this->generateOrderRowXlsx($rowIndex, $stt, $order, $orderProducts, $cart, $notes, null, $numberToColumnLetter);
            } else {
                // Tạo row cho mỗi PO
                foreach ($poCodes as $poIndex => $poData) {
                    $stt++;
                    // Filter products theo PO nếu có product_type
                    $poProducts = $orderProducts;
                    if (isset($poData['product_type'])) {
                        // Đếm số PO cùng type trước PO này
                        $sameTypeCount = 0;
                        for ($i = 0; $i < $poIndex; $i++) {
                            if (isset($poCodes[$i]['product_type']) && $poCodes[$i]['product_type'] === $poData['product_type']) {
                                $sameTypeCount++;
                            }
                        }
                        
                        // Lọc products theo product_type
                        $matchingProducts = [];
                        foreach ($orderProducts as $op) {
                            $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                            if (isset($option['product_type']) && $option['product_type'] === $poData['product_type']) {
                                $matchingProducts[] = $op;
                            }
                        }
                        
                        // Lấy product tại vị trí sameTypeCount
                        if (isset($matchingProducts[$sameTypeCount])) {
                            $poProducts = collect([$matchingProducts[$sameTypeCount]]);
                        } elseif (!empty($matchingProducts)) {
                            // Fallback: lấy tất cả products cùng type
                            $poProducts = collect($matchingProducts);
                        }
                    }
                    
                    $rowIndex++;
                    $worksheet .= $this->generateOrderRowXlsx($rowIndex, $stt, $order, $poProducts, $cart, $notes, $poData, $numberToColumnLetter);
                }
            }
        }
        
        $worksheet .= '</sheetData>';
        
        // Merge cells for title (A1:AA1)
        $worksheet .= '<mergeCells>';
        $worksheet .= '<mergeCell ref="A1:AA1"/>';
        $worksheet .= '</mergeCells>';
        
        $worksheet .= '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
    }
    
    /**
     * Tạo một row dữ liệu cho order
     */
    private function generateOrderRow($stt, $order, $orderProducts, $cart, $notes, $poData = null)
    {
        echo '<Row ss:Height="22">';
        
        // STT
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . $stt . '</Data></Cell>';
        
        // ID
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($order->id ?? '') . '</Data></Cell>';
        
        // Thời gian
        $createdAt = $order->created_at ? date('d/m/Y H:i', strtotime($order->created_at)) : '';
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($createdAt) . '</Data></Cell>';
        
        // Đơn vị - Ưu tiên từ customers table (người đặt hàng), fallback về orders.company (có thể là shipping)
        $company = $order->customer_company ?? $order->company ?? '';
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($company) . '</Data></Cell>';
        
        // Khách hàng - Ưu tiên từ customers table (người đặt hàng), fallback về orders.fullname (có thể là shipping)
        $customerName = $order->customer_name ?? $order->fullname ?? '';
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($customerName) . '</Data></Cell>';
        
        // Miền - Lấy từ tên Vùng KV (distribution_name)
        $region = $order->distribution_name ?? '';
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($region) . '</Data></Cell>';
        
        // Tỉnh
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($order->province_name ?? '') . '</Data></Cell>';
        
        // PO#
        $poCode = $poData ? ($poData['po_code'] ?? '') : ($order->po_code ?? '');
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($poCode) . '</Data></Cell>';
        
        // Sản phẩm - Luôn lấy tên sản phẩm từ database
        $productName = '';
        if ($orderProducts->count() > 0) {
            // Lấy tên sản phẩm từ order_product->name (dữ liệu thật)
            $productNames = [];
            foreach ($orderProducts as $op) {
                if (!empty($op->name)) {
                    $productNames[] = $op->name;
                } elseif (!empty($op->product_id)) {
                    // Fallback: Nếu order_product->name trống, lấy từ products table
                    $product = DB::table('products')
                        ->join('product_language', 'products.id', '=', 'product_language.product_id')
                        ->where('products.id', $op->product_id)
                        ->where('product_language.language_id', 1)
                        ->whereNull('products.deleted_at')
                        ->select('product_language.name')
                        ->first();
                    if ($product && !empty($product->name)) {
                        $productNames[] = $product->name;
                    }
                }
            }
            // Nếu có nhiều sản phẩm, nối bằng dấu phẩy
            $productName = !empty($productNames) ? implode(', ', array_unique($productNames)) : '';
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($productName) . '</Data></Cell>';
        
        // Nhóm - Lấy từ nhiều nguồn
        $group = '';
        
        // Ưu tiên 1: Từ poData product_type
        if ($poData && isset($poData['product_type'])) {
            $productType = strtolower(trim($poData['product_type']));
            $group = $this->determineGroupFromProductType($productType);
        }
        
        // Ưu tiên 2: Từ order_product option product_type
        if (empty($group) && $orderProducts->count() > 0) {
            $firstProduct = $orderProducts->first();
            $option = is_string($firstProduct->option) ? json_decode($firstProduct->option, true) : ($firstProduct->option ?? []);
            
            if (isset($option['product_type']) && !empty($option['product_type'])) {
                $productType = strtolower(trim($option['product_type']));
                $group = $this->determineGroupFromProductType($productType);
            }
            
            // Ưu tiên 3: Từ product_catalogue_id trong option
            if (empty($group) && isset($option['product_catalogue_id'])) {
                $productCatalogue = DB::table('product_catalogues')
                    ->where('id', $option['product_catalogue_id'])
                    ->first();
                
                if ($productCatalogue && $productCatalogue->product_type) {
                    $productType = strtolower(trim($productCatalogue->product_type));
                    $group = $this->determineGroupFromProductType($productType);
                }
            }
            
            // Ưu tiên 4: Từ product.product_catalogue_id
            if (empty($group) && isset($firstProduct->product_id)) {
                $product = DB::table('products')
                    ->where('id', $firstProduct->product_id)
                    ->first();
                
                if ($product && $product->product_catalogue_id) {
                    $productCatalogue = DB::table('product_catalogues')
                        ->where('id', $product->product_catalogue_id)
                        ->first();
                    
                    if ($productCatalogue && $productCatalogue->product_type) {
                        $productType = strtolower(trim($productCatalogue->product_type));
                        $group = $this->determineGroupFromProductType($productType);
                    }
                }
            }
            
            // Ưu tiên 5: Từ tên sản phẩm
            if (empty($group) && isset($firstProduct->name)) {
                $productName = strtolower($firstProduct->name);
                $group = $this->determineGroupFromProductName($productName);
            }
        }
        
        // Ưu tiên 6: Từ productions.group
        if (empty($group) && isset($order->id)) {
            $production = DB::table('productions')
                ->where('order_id', $order->id)
                ->whereNotNull('group')
                ->orderBy('id', 'asc')
                ->first();
            
            if ($production && $production->group) {
                $groupValue = strtolower(trim($production->group));
                $group = $this->determineGroupFromProductType($groupValue);
            }
        }
        
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($group) . '</Data></Cell>';
        
        // Quy cách - Thu thập từ TẤT CẢ sản phẩm trong đơn hàng
        $specifications = [];
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $product) {
                $option = is_string($product->option) ? json_decode($product->option, true) : ($product->option ?? []);
                $productSpec = '';
                
                // Ưu tiên 0: Xử lý multiple_variants với selected_variants
                if (isset($option['selected_variants']) && is_array($option['selected_variants']) && !empty($option['selected_variants'])) {
                    $variantSpecs = [];
                    foreach ($option['selected_variants'] as $selectedVariant) {
                        $variantCode = isset($selectedVariant['code']) ? trim((string)$selectedVariant['code']) : '';
                        if ($variantCode === '') {
                            continue;
                        }
                        $variantQuantity = isset($selectedVariant['quantity']) ? (int)$selectedVariant['quantity'] : 1;
                        if ($variantQuantity < 1) {
                            $variantQuantity = 1;
                        }
                        $line = $variantCode;
                        if ($variantQuantity > 1) {
                            $line .= ' (SL: ' . $variantQuantity . ')';
                        }
                        $variantSpecs[] = $line;
                    }
                    if (!empty($variantSpecs)) {
                        $productSpec = implode(', ', $variantSpecs);
                    }
                }
                
                // Nếu đã có productSpec từ multiple_variants, bỏ qua logic cũ
                if (!empty($productSpec)) {
                    if (!in_array($productSpec, $specifications)) {
                        $specifications[] = $productSpec;
                    }
                    continue;
                }
                
                // Ưu tiên 1: specification (quy cách chi tiết)
                if (isset($option['specification']) && !empty($option['specification'])) {
                    $productSpec = $option['specification'];
                }
                // Ưu tiên 2: plate_type (cho Genomic Plate)
                elseif (isset($option['plate_type']) && !empty($option['plate_type'])) {
                    $productSpec = $option['plate_type'];
                }
                // Ưu tiên 3: probe_type hoặc label (cho Probe)
                elseif (isset($option['probe_type']) && !empty($option['probe_type'])) {
                    $productSpec = $option['probe_type'];
                    // Nếu có label, thêm vào
                    if (isset($option['label']) && !empty($option['label'])) {
                        $labels = is_array($option['label']) ? $option['label'] : [$option['label']];
                        $productSpec .= ' (' . implode('; ', $labels) . ')';
                    }
                }
                // Ưu tiên 4: variant_name hoặc variant_sku (cho sản phẩm có variant)
                elseif (isset($option['variant_name']) && !empty($option['variant_name'])) {
                    $productSpec = $option['variant_name'];
                }
                elseif (isset($option['variant_sku']) && !empty($option['variant_sku'])) {
                    $productSpec = $option['variant_sku'];
                }
                // Ưu tiên 5: format (Khô/Dung dịch)
                elseif (isset($option['format'])) {
                    $productSpec = $option['format'] == 'dry' ? 'Khô' : ($option['format'] == 'solution' ? 'Dung dịch' : $option['format']);
                }
                // Fallback: Lấy từ product name nếu là thiết bị hoặc hóa chất
                if (empty($productSpec) && isset($product->name)) {
                    $productName = $product->name;
                    // Nếu tên sản phẩm chứa thông tin quy cách (như COMBO, P-MGM, etc.)
                    if (strpos($productName, 'COMBO') !== false || 
                        strpos($productName, 'P-') !== false || 
                        strpos($productName, 'MGM') !== false) {
                        $productSpec = $productName;
                    }
                }
                
                // Thêm quy cách vào danh sách nếu có và chưa tồn tại
                if (!empty($productSpec) && !in_array($productSpec, $specifications)) {
                    $specifications[] = $productSpec;
                }
            }
        }
        
        // Kết hợp tất cả quy cách với dấu phẩy và khoảng trắng
        $specification = !empty($specifications) ? implode(', ', $specifications) : '';
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($specification) . '</Data></Cell>';
        
        // Số lượng
        $qty = 0;
        if ($poData && isset($poData['product_count'])) {
            $qty = (int)$poData['product_count'];
        } elseif ($orderProducts->count() > 0) {
            $qty = (int)$orderProducts->sum('qty');
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . $qty . '</Data></Cell>';
        
        // Tổng chiều dài (mer)
        $totalLength = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                $totalLength += $length * (int)($op->qty ?? 1);
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . $totalLength . '</Data></Cell>';
        
        // Phí Ship - Lấy từ order.shipping hoặc cart
        $shippingFee = (float)($order->shipping ?? $cart['shippingFee'] ?? 0);
        echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . ($shippingFee > 0 ? round($shippingFee) : '') . '</Data></Cell>';
        
        // Thành tiền (chỉ sản phẩm, chưa có VAT và shipping)
        $subtotal = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $subtotal += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
        }
        echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . round($subtotal) . '</Data></Cell>';
        
        // Tổng thành tiền (bao gồm VAT và phí ship)
        $vatAmount = (float)($order->vat_amount ?? 0);
        $totalAmount = max($subtotal + $vatAmount + $shippingFee, 0);
        echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . round($totalAmount) . '</Data></Cell>';
        
        // SL Premimum.02
        $premium02Qty = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                if (isset($option['premium']) && $option['premium'] == '0.2') {
                    $premium02Qty += $op->qty ?? 0;
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($premium02Qty > 0 ? $premium02Qty : '') . '</Data></Cell>';
        
        // Chiều dài Premimum.02
        $premium02Length = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                if (isset($option['premium']) && $option['premium'] == '0.2') {
                    $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                    $premium02Length += $length * ($op->qty ?? 0);
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($premium02Length > 0 ? $premium02Length : '') . '</Data></Cell>';
        
        // Dạng Oligo - Lấy từ tất cả products, ưu tiên format đầu tiên tìm thấy
        $oligoType = '';
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
            if (isset($option['format'])) {
                    $format = strtolower(trim($option['format']));
                    if ($format == 'dry') {
                        $oligoType = 'Khô';
                    } elseif ($format == 'solution') {
                        $oligoType = 'Dung dịch';
                    } else {
                        // Fallback: nếu format có giá trị khác, thử xác định
                        $oligoType = $format;
                    }
                    break; // Lấy format đầu tiên tìm thấy
                }
                // Nếu không có format, thử kiểm tra oligo_form
                if (empty($oligoType) && isset($option['oligo_form'])) {
                    $oligoForm = strtolower(trim($option['oligo_form']));
                    if ($oligoForm == 'dry') {
                        $oligoType = 'Khô';
                    } elseif ($oligoForm == 'solution') {
                        $oligoType = 'Dung dịch';
                    }
                    if (!empty($oligoType)) {
                        break;
                    }
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($oligoType) . '</Data></Cell>';
        
        // SL Premimum.00
        $premium00Qty = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                if (isset($option['premium']) && $option['premium'] == '0.0') {
                    $premium00Qty += $op->qty ?? 0;
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($premium00Qty > 0 ? $premium00Qty : '') . '</Data></Cell>';
        
        // Chiều dài Premimum.00
        $premium00Length = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                if (isset($option['premium']) && $option['premium'] == '0.0') {
                    $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                    $premium00Length += $length * ($op->qty ?? 0);
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($premium00Length > 0 ? $premium00Length : '') . '</Data></Cell>';
        
        // Thanh toán
        $paidAmount = 0;
        if (is_array($notes)) {
            $payments = collect($notes)->where('type', 'payment')->values();
            $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
        }
        echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . ($paidAmount > 0 ? round($paidAmount) : '') . '</Data></Cell>';
        
        // Còn lại
        $remaining = max($totalAmount - $paidAmount, 0);
        echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . ($remaining > 0 ? round($remaining) : '') . '</Data></Cell>';
        
        // Ngày thanh toán
        $paymentDate = '';
        if (is_array($notes)) {
            $payments = collect($notes)->where('type', 'payment')->values();
            if ($payments->count() > 0) {
                $lastPayment = $payments->last();
                if (isset($lastPayment['date'])) {
                    // Xử lý format date (có thể là m/d/Y hoặc d/m/Y)
                    $dateStr = $lastPayment['date'];
                    try {
                        // Thử parse với format m/d/Y (format từ code)
                        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $dateStr, $matches)) {
                            $paymentDate = $matches[1] . '/' . $matches[2] . '/' . $matches[3];
                        } else {
                            // Thử parse với Carbon
                            $paymentDate = \Carbon\Carbon::parse($dateStr)->format('d/m/Y');
                        }
                    } catch (\Exception $e) {
                        $paymentDate = $dateStr; // Giữ nguyên nếu không parse được
                    }
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($paymentDate) . '</Data></Cell>';
        
        // QTL - Quỹ tích lũy - Chỉ hiển thị dấu check nếu thanh toán bằng QTL (căn giữa)
        $isQTLPayment = ($order->method === 'accumulated_fund' || $order->payment === 'fund');
        if ($isQTLPayment) {
            echo '<Cell ss:StyleID="CenterCell"><Data ss:Type="String">✓</Data></Cell>';
        } else {
            echo '<Cell ss:StyleID="CenterCell"><Data ss:Type="String"></Data></Cell>';
        }
        
        // Ngày giao hàng
        $deliveryDate = '';
        if ($order->shipping_updated_at) {
            $deliveryDate = date('d/m/Y', strtotime($order->shipping_updated_at));
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($deliveryDate) . '</Data></Cell>';
        
        // Phân loại - Hiển thị Loại khách hàng
        $classification = '';
        // Ưu tiên lấy từ orders.customer_type, fallback về customers.customer_type
        $customerType = $order->order_customer_type ?? $order->customer_customer_type ?? null;
        
        // Map customer_type sang tiếng Việt
        switch ($customerType) {
            case 'personal':
                $classification = 'Cá nhân';
                break;
            case 'company':
                $classification = 'Công ty';
                break;
            case 'research_institute':
                $classification = 'Viện nghiên cứu';
                break;
            case 'university':
                $classification = 'Trường đại học';
                break;
            default:
                $classification = '';
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($classification) . '</Data></Cell>';
        
        echo '</Row>';
    }

    /**
     * Tạo một row dữ liệu cho order (XLSX format)
     */
    private function generateOrderRowXlsx($rowIndex, $stt, $order, $orderProducts, $cart, $notes, $poData, $numberToColumnLetter)
    {
        $row = '<row r="' . $rowIndex . '" ht="22">';
        $colIndex = 0;
        
        // Helper để thêm cell
        $addCell = function($value, $styleId, $isNumber = false) use (&$row, &$colIndex, $rowIndex, $numberToColumnLetter) {
            $colLetter = $numberToColumnLetter($colIndex);
            $cellRef = $colLetter . $rowIndex;
            if ($isNumber && is_numeric($value) && $value !== '') {
                $row .= '<c r="' . $cellRef . '" s="' . $styleId . '"><v>' . $value . '</v></c>';
            } else {
                $row .= '<c r="' . $cellRef . '" s="' . $styleId . '" t="inlineStr"><is><t>' . htmlspecialchars($value) . '</t></is></c>';
            }
            $colIndex++;
        };
        
        // STT
        $addCell($stt, 6, true);
        
        // ID
        $addCell($order->id ?? '', 6, true);
        
        // Thời gian
        $createdAt = $order->created_at ? date('d/m/Y H:i', strtotime($order->created_at)) : '';
        $addCell($createdAt, 6);
        
        // Đơn vị - Ưu tiên từ customers table (người đặt hàng), fallback về orders.company (có thể là shipping)
        $company = $order->customer_company ?? $order->company ?? '';
        $addCell($company, 6);
        
        // Khách hàng - Ưu tiên từ customers table (người đặt hàng), fallback về orders.fullname (có thể là shipping)
        $customerName = $order->customer_name ?? $order->fullname ?? '';
        $addCell($customerName, 6);
        
        // Miền
        $region = $order->distribution_name ?? '';
        $addCell($region, 6);
        
        // Tỉnh
        $addCell($order->province_name ?? '', 6);
        
        // PO#
        $poCode = $poData ? ($poData['po_code'] ?? '') : ($order->po_code ?? '');
        $addCell($poCode, 6);
        
        // Sản phẩm
        $productName = '';
        if ($orderProducts->count() > 0) {
            $productNames = [];
            foreach ($orderProducts as $op) {
                if (!empty($op->name)) {
                    $productNames[] = $op->name;
                } elseif (!empty($op->product_id)) {
                    $product = DB::table('products')
                        ->join('product_language', 'products.id', '=', 'product_language.product_id')
                        ->where('products.id', $op->product_id)
                        ->where('product_language.language_id', 1)
                        ->whereNull('products.deleted_at')
                        ->select('product_language.name')
                        ->first();
                    if ($product && !empty($product->name)) {
                        $productNames[] = $product->name;
                    }
                }
            }
            $productName = !empty($productNames) ? implode(', ', array_unique($productNames)) : '';
        }
        $addCell($productName, 6);
        
        // Nhóm - Reuse logic from generateOrderRow
        $group = '';
        if ($poData && isset($poData['product_type'])) {
            $productType = strtolower(trim($poData['product_type']));
            $group = $this->determineGroupFromProductType($productType);
        }
        if (empty($group) && $orderProducts->count() > 0) {
            $firstProduct = $orderProducts->first();
            $option = is_string($firstProduct->option) ? json_decode($firstProduct->option, true) : ($firstProduct->option ?? []);
            if (isset($option['product_type']) && !empty($option['product_type'])) {
                $productType = strtolower(trim($option['product_type']));
                $group = $this->determineGroupFromProductType($productType);
            }
            if (empty($group) && isset($option['product_catalogue_id'])) {
                $productCatalogue = DB::table('product_catalogues')->where('id', $option['product_catalogue_id'])->first();
                if ($productCatalogue && $productCatalogue->product_type) {
                    $productType = strtolower(trim($productCatalogue->product_type));
                    $group = $this->determineGroupFromProductType($productType);
                }
            }
            if (empty($group) && isset($firstProduct->product_id)) {
                $product = DB::table('products')->where('id', $firstProduct->product_id)->first();
                if ($product && $product->product_catalogue_id) {
                    $productCatalogue = DB::table('product_catalogues')->where('id', $product->product_catalogue_id)->first();
                    if ($productCatalogue && $productCatalogue->product_type) {
                        $productType = strtolower(trim($productCatalogue->product_type));
                        $group = $this->determineGroupFromProductType($productType);
                    }
                }
            }
            if (empty($group) && isset($firstProduct->name)) {
                $productName = strtolower($firstProduct->name);
                $group = $this->determineGroupFromProductName($productName);
            }
        }
        if (empty($group) && isset($order->id)) {
            $production = DB::table('productions')->where('order_id', $order->id)->whereNotNull('group')->orderBy('id', 'asc')->first();
            if ($production && $production->group) {
                $groupValue = strtolower(trim($production->group));
                $group = $this->determineGroupFromProductType($groupValue);
            }
        }
        $addCell($group, 6);
        
        // Quy cách - Thu thập từ TẤT CẢ sản phẩm trong đơn hàng
        $specifications = [];
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $product) {
                $option = is_string($product->option) ? json_decode($product->option, true) : ($product->option ?? []);
                $productSpec = '';
                
                // Ưu tiên 0: Xử lý multiple_variants với selected_variants
                if (isset($option['selected_variants']) && is_array($option['selected_variants']) && !empty($option['selected_variants'])) {
                    $variantSpecs = [];
                    foreach ($option['selected_variants'] as $selectedVariant) {
                        $variantCode = isset($selectedVariant['code']) ? trim((string)$selectedVariant['code']) : '';
                        if ($variantCode === '') {
                            continue;
                        }
                        $variantQuantity = isset($selectedVariant['quantity']) ? (int)$selectedVariant['quantity'] : 1;
                        if ($variantQuantity < 1) {
                            $variantQuantity = 1;
                        }
                        $line = $variantCode;
                        if ($variantQuantity > 1) {
                            $line .= ' (SL: ' . $variantQuantity . ')';
                        }
                        $variantSpecs[] = $line;
                    }
                    if (!empty($variantSpecs)) {
                        $productSpec = implode(', ', $variantSpecs);
                    }
                }
                
                // Nếu đã có productSpec từ multiple_variants, bỏ qua logic cũ
                if (!empty($productSpec)) {
                    if (!in_array($productSpec, $specifications)) {
                        $specifications[] = $productSpec;
                    }
                    continue;
                }
                
                // Ưu tiên 1: specification (quy cách chi tiết)
                if (isset($option['specification']) && !empty($option['specification'])) {
                    $productSpec = $option['specification'];
                }
                // Ưu tiên 2: plate_type (cho Genomic Plate)
                elseif (isset($option['plate_type']) && !empty($option['plate_type'])) {
                    $productSpec = $option['plate_type'];
                }
                // Ưu tiên 3: probe_type hoặc label (cho Probe)
                elseif (isset($option['probe_type']) && !empty($option['probe_type'])) {
                    $productSpec = $option['probe_type'];
                    // Nếu có label, thêm vào
                    if (isset($option['label']) && !empty($option['label'])) {
                        $labels = is_array($option['label']) ? $option['label'] : [$option['label']];
                        $productSpec .= ' (' . implode('; ', $labels) . ')';
                    }
                }
                // Ưu tiên 4: variant_name hoặc variant_sku (cho sản phẩm có variant)
                elseif (isset($option['variant_name']) && !empty($option['variant_name'])) {
                    $productSpec = $option['variant_name'];
                }
                elseif (isset($option['variant_sku']) && !empty($option['variant_sku'])) {
                    $productSpec = $option['variant_sku'];
                }
                // Ưu tiên 5: format (Khô/Dung dịch)
                elseif (isset($option['format'])) {
                    $productSpec = $option['format'] == 'dry' ? 'Khô' : ($option['format'] == 'solution' ? 'Dung dịch' : $option['format']);
                }
                // Fallback: Lấy từ product name nếu là thiết bị hoặc hóa chất
                if (empty($productSpec) && isset($product->name)) {
                    $productName = $product->name;
                    // Nếu tên sản phẩm chứa thông tin quy cách (như COMBO, P-MGM, etc.)
                    if (strpos($productName, 'COMBO') !== false || 
                        strpos($productName, 'P-') !== false || 
                        strpos($productName, 'MGM') !== false) {
                        $productSpec = $productName;
                    }
                }
                
                // Thêm quy cách vào danh sách nếu có và chưa tồn tại
                if (!empty($productSpec) && !in_array($productSpec, $specifications)) {
                    $specifications[] = $productSpec;
                }
            }
        }
        
        // Kết hợp tất cả quy cách với dấu phẩy và khoảng trắng
        $specification = !empty($specifications) ? implode(', ', $specifications) : '';
        $addCell($specification, 6);
        
        // Số lượng
        $qty = 0;
        if ($poData && isset($poData['product_count'])) {
            $qty = (int)$poData['product_count'];
        } elseif ($orderProducts->count() > 0) {
            $qty = (int)$orderProducts->sum('qty');
        }
        $addCell($qty, 6, true);
        
        // Tổng chiều dài (mer)
        $totalLength = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                $totalLength += $length * (int)($op->qty ?? 1);
            }
        }
        $addCell($totalLength, 6, true);
        
        // Phí Ship
        $shippingFee = (float)($order->shipping ?? $cart['shippingFee'] ?? 0);
        $addCell($shippingFee > 0 ? round($shippingFee) : '', 7, true);
        
        // Thành tiền
        $subtotal = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $subtotal += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
        }
        $addCell(round($subtotal), 7, true);
        
        // Tổng thành tiền
        $vatAmount = (float)($order->vat_amount ?? 0);
        $totalAmount = max($subtotal + $vatAmount + $shippingFee, 0);
        $addCell(round($totalAmount), 7, true);
        
        // SL Premimum.02
        $premium02Qty = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                if (isset($option['premium']) && $option['premium'] == '0.2') {
                    $premium02Qty += $op->qty ?? 0;
                }
            }
        }
        $addCell($premium02Qty > 0 ? $premium02Qty : '', 6, true);
        
        // Chiều dài Premimum.02
        $premium02Length = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                if (isset($option['premium']) && $option['premium'] == '0.2') {
                    $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                    $premium02Length += $length * ($op->qty ?? 0);
                }
            }
        }
        $addCell($premium02Length > 0 ? $premium02Length : '', 6, true);
        
        // Dạng Oligo
        $oligoType = '';
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                if (isset($option['format'])) {
                    $format = strtolower(trim($option['format']));
                    $oligoType = $format == 'dry' ? 'Khô' : ($format == 'solution' ? 'Dung dịch' : $format);
                    break;
                }
                if (empty($oligoType) && isset($option['oligo_form'])) {
                    $oligoForm = strtolower(trim($option['oligo_form']));
                    $oligoType = $oligoForm == 'dry' ? 'Khô' : ($oligoForm == 'solution' ? 'Dung dịch' : '');
                    if (!empty($oligoType)) break;
                }
            }
        }
        $addCell($oligoType, 6);
        
        // SL Premimum.00
        $premium00Qty = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                if (isset($option['premium']) && $option['premium'] == '0.0') {
                    $premium00Qty += $op->qty ?? 0;
                }
            }
        }
        $addCell($premium00Qty > 0 ? $premium00Qty : '', 6, true);
        
        // Chiều dài Premimum.00
        $premium00Length = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = is_string($op->option) ? json_decode($op->option, true) : ($op->option ?? []);
                if (isset($option['premium']) && $option['premium'] == '0.0') {
                    $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                    $premium00Length += $length * ($op->qty ?? 0);
                }
            }
        }
        $addCell($premium00Length > 0 ? $premium00Length : '', 6, true);
        
        // Thanh toán
        $paidAmount = 0;
        if (is_array($notes)) {
            $payments = collect($notes)->where('type', 'payment')->values();
            $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
        }
        $addCell($paidAmount > 0 ? round($paidAmount) : '', 7, true);
        
        // Còn lại
        $remaining = max($totalAmount - $paidAmount, 0);
        $addCell($remaining > 0 ? round($remaining) : '', 7, true);
        
        // Ngày thanh toán
        $paymentDate = '';
        if (is_array($notes)) {
            $payments = collect($notes)->where('type', 'payment')->values();
            if ($payments->count() > 0) {
                $lastPayment = $payments->last();
                if (isset($lastPayment['date'])) {
                    $dateStr = $lastPayment['date'];
                    try {
                        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $dateStr, $matches)) {
                            $paymentDate = $matches[1] . '/' . $matches[2] . '/' . $matches[3];
                        } else {
                            $paymentDate = \Carbon\Carbon::parse($dateStr)->format('d/m/Y');
                        }
                    } catch (\Exception $e) {
                        $paymentDate = $dateStr;
                    }
                }
            }
        }
        $addCell($paymentDate, 6);
        
        // QTL
        $qtl = (float)($order->accumulated_fund_balance ?? 0);
        $addCell($qtl > 0 ? round($qtl) : '', 7, true);
        
        // Ngày giao hàng
        $deliveryDate = '';
        if ($order->shipping_updated_at) {
            $deliveryDate = date('d/m/Y', strtotime($order->shipping_updated_at));
        }
        $addCell($deliveryDate, 6);
        
        // Phân loại
        $classification = '';
        $customerType = $order->order_customer_type ?? $order->customer_customer_type ?? null;
        switch ($customerType) {
            case 'personal': $classification = 'Cá nhân'; break;
            case 'company': $classification = 'Công ty'; break;
            case 'research_institute': $classification = 'Viện nghiên cứu'; break;
            case 'university': $classification = 'Trường đại học'; break;
        }
        $addCell($classification, 6);
        
        // Đảm bảo tất cả 27 cột (A-AA) được khai báo
        while ($colIndex < 27) {
            $colLetter = $numberToColumnLetter($colIndex);
            $cellRef = $colLetter . $rowIndex;
            $row .= '<c r="' . $cellRef . '" s="6"/>';
            $colIndex++;
        }
        
        $row .= '</row>';
        return $row;
    }
    
    /**
     * Xác định nhóm sản phẩm từ product_type
     */
    private function determineGroupFromProductType($productType)
    {
        $productTypeLower = strtolower(trim($productType));
        
        // Mapping từ product_type (OLI, IST, BIO, SER) hoặc tên
        if ($productTypeLower === 'oli' || strpos($productTypeLower, 'oligo') !== false || strpos($productTypeLower, 'oli') !== false) {
            return 'Oligo';
        } elseif ($productTypeLower === 'ist' || strpos($productTypeLower, 'thiết bị') !== false || strpos($productTypeLower, 'equipment') !== false || strpos($productTypeLower, 'ist') !== false) {
            return 'Thiết bị';
        } elseif ($productTypeLower === 'bio' || strpos($productTypeLower, 'hóa chất') !== false || strpos($productTypeLower, 'bio') !== false || strpos($productTypeLower, 'pcr') !== false) {
            return 'Hóa chất PCR';
        } elseif ($productTypeLower === 'ser' || strpos($productTypeLower, 'service') !== false || strpos($productTypeLower, 'dịch vụ') !== false || strpos($productTypeLower, 'ser') !== false) {
            return 'Dịch vụ';
        }
        
        return '';
    }
    
    /**
     * Xác định nhóm sản phẩm từ tên sản phẩm
     */
    private function determineGroupFromProductName($productName)
    {
        $nameLower = strtolower($productName);
        
        if (strpos($nameLower, 'oligo') !== false || strpos($nameLower, 'primer') !== false || strpos($nameLower, 'probe') !== false) {
            return 'Oligo';
        } elseif (strpos($nameLower, 'thiết bị') !== false || strpos($nameLower, 'equipment') !== false || strpos($nameLower, 'máy') !== false || strpos($nameLower, 'pcr') !== false) {
            return 'Thiết bị';
        } elseif (strpos($nameLower, 'hóa chất') !== false || strpos($nameLower, 'bio') !== false || strpos($nameLower, 'enzyme') !== false || strpos($nameLower, 'master mix') !== false) {
            return 'Hóa chất PCR';
        } elseif (strpos($nameLower, 'service') !== false || strpos($nameLower, 'dịch vụ') !== false) {
            return 'Dịch vụ';
        }
        
        return '';
    }

    /**
     * Xác định Vùng KV dựa trên địa chỉ giao hàng của order
     * Sử dụng province_ids từ distribution để xác định
     */
    private function determineDistribution($order): ?int
    {
        try {
            // ✅ Ưu tiên lấy province_id từ địa chỉ giao hàng (shipping address) nếu có
            $provinceId = null;
            
            // Kiểm tra xem có địa chỉ giao hàng khác với địa chỉ thanh toán không
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            $notes = is_array($notes) ? $notes : [];
            $differentShippingAddress = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
            
            if ($differentShippingAddress && isset($notes['shipping_info']['province_id']) && !empty($notes['shipping_info']['province_id'])) {
                // ✅ Sử dụng province_id từ địa chỉ giao hàng
                $provinceId = $notes['shipping_info']['province_id'];
            } elseif ($order->province_id) {
                // Fallback: Sử dụng province_id từ địa chỉ thanh toán
                $provinceId = $order->province_id;
            }
            
            if (!$provinceId) {
                return $this->getDefaultDistribution();
            }
            
            // Chuẩn hóa province_id về format 2 chữ số
            $provinceId = str_pad($provinceId, 2, '0', STR_PAD_LEFT);
            
            // Tìm Vùng KV có province_ids chứa province_id của order
            $distributions = \App\Models\Distribution::where('publish', 2)->get();
            
            foreach ($distributions as $distribution) {
                // Kiểm tra nếu distribution có province_ids và province_id nằm trong danh sách
                if ($distribution->province_ids && is_array($distribution->province_ids)) {
                    // Chuẩn hóa các province_id trong array về format 2 chữ số để so sánh
                    $normalizedProvinceIds = array_map(function($id) {
                        return str_pad($id, 2, '0', STR_PAD_LEFT);
                    }, $distribution->province_ids);
                    
                    if (in_array($provinceId, $normalizedProvinceIds)) {
                        return $distribution->id;
                    }
                }
            }
            
            // Nếu không tìm thấy, trả về Vùng KV mặc định
            return $this->getDefaultDistribution();
            
        } catch (\Exception $e) {
            Log::error('Error determining distribution in OrderController: ' . $e->getMessage());
            return $this->getDefaultDistribution();
        }
    }
    
    /**
     * Lấy Vùng KV mặc định
     */
    private function getDefaultDistribution(): ?int
    {
        $default = \App\Models\Distribution::where('publish', 2)
            ->orderBy('id', 'ASC')
            ->first();
        
        return $default ? $default->id : 1; // Fallback về 1 nếu không có distribution nào
    }

    /**
     * Tạo file Excel XLSX cho đơn hàng đơn lẻ (dùng để đính kèm email)
     * @param \App\Models\Order $order
     * @return string|null Đường dẫn file tạm hoặc null nếu lỗi
     */
    public static function generateOrderExcelXlsx($order)
    {
        try {
            // Tạo file tạm
            $tempFile = tempnam(sys_get_temp_dir(), 'order_excel_');
            $tempFile .= '.xlsx';
            
            $zip = new \ZipArchive();
            if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
                Log::error('Cannot create Excel file', ['temp_file' => $tempFile]);
                return null;
            }
            
            // Tạo [Content_Types].xml
            $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
            $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
            $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
            $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
            $contentTypes .= '</Types>';
            $zip->addFromString('[Content_Types].xml', $contentTypes);
            
            // Tạo _rels/.rels
            $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
            $rels .= '</Relationships>';
            $zip->addFromString('_rels/.rels', $rels);
            
            // Tạo xl/_rels/workbook.xml.rels
            $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
            $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
            $workbookRels .= '</Relationships>';
            $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
            
            // Tạo xl/workbook.xml
            $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
            $workbook .= '<sheets>';
            $workbook .= '<sheet name="' . htmlspecialchars(self::tExcelStatic('order.sheet_order', 'Don hang'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
            $workbook .= '</sheets>';
            $workbook .= '</workbook>';
            $zip->addFromString('xl/workbook.xml', $workbook);
            
            // Tạo xl/styles.xml - styles chuyên nghiệp
            $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
            
            // Number formats
            $styles .= '<numFmts count="3">';
            $styles .= '<numFmt numFmtId="164" formatCode="General"/>';
            $styles .= '<numFmt numFmtId="165" formatCode="#,##0"/>'; // Số nguyên với dấu phẩy
            $styles .= '<numFmt numFmtId="166" formatCode="#,##0_ "/>'; // Tiền tệ với khoảng trắng
            $styles .= '</numFmts>';
            
            // Fonts
            $styles .= '<fonts count="5">';
            $styles .= '<font><sz val="11"/><color rgb="000000"/><name val="Calibri"/><family val="2"/></font>'; // 0: Normal
            $styles .= '<font><b/><sz val="11"/><color rgb="000000"/><name val="Calibri"/><family val="2"/></font>'; // 1: Bold
            $styles .= '<font><b/><sz val="18"/><color rgb="000000"/><name val="Calibri"/><family val="2"/></font>'; // 2: Title Bold 18pt
            $styles .= '<font><b/><sz val="14"/><color rgb="000000"/><name val="Calibri"/><family val="2"/></font>'; // 3: Subtitle Bold 14pt
            $styles .= '<font><b/><sz val="11"/><color rgb="FFFFFF"/><name val="Calibri"/><family val="2"/></font>'; // 4: Header White Bold
            $styles .= '</fonts>';
            
            // Fills (background colors)
            $styles .= '<fills count="4">';
            $styles .= '<fill><patternFill patternType="none"/></fill>'; // 0: No fill
            $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="D0D0D0"/></patternFill></fill>'; // 1: Header Gray
            $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="E8E8E8"/></patternFill></fill>'; // 2: Light Gray
            $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="4472C4"/></patternFill></fill>'; // 3: Blue Header
            $styles .= '</fills>';
            
            // Borders
            $styles .= '<borders count="2">';
            $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>'; // 0: No border
            $styles .= '<border><left style="thin"><color rgb="000000"/></left><right style="thin"><color rgb="000000"/></right><top style="thin"><color rgb="000000"/></top><bottom style="thin"><color rgb="000000"/></bottom><diagonal/></border>'; // 1: All borders
            $styles .= '</borders>';
            
            $styles .= '<cellStyleXfs count="1">';
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
            $styles .= '</cellStyleXfs>';
            
            // Cell formats
            $styles .= '<cellXfs count="12">';
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0: Normal text (style0)
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="left"/></xf>'; // 1: Left align text (style1)
            $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="bottom"/></xf>'; // 2: Title - Bold 18pt, center (style2)
            $styles .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="bottom"/></xf>'; // 3: Subtitle - Bold 14pt, center (style3)
            $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 4: Bold 11pt (style4 - labels)
            $styles .= '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"><alignment horizontal="right" vertical="bottom"/></xf>'; // 5: Number right align
            $styles .= '<xf numFmtId="166" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"><alignment horizontal="right" vertical="bottom"/></xf>'; // 6: Currency right align
            $styles .= '<xf numFmtId="166" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"><alignment horizontal="right" vertical="bottom"/></xf>'; // 7: Summary currency
            $styles .= '<xf numFmtId="166" fontId="3" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"><alignment horizontal="right" vertical="bottom"/></xf>'; // 8: Total currency
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="bottom"/></xf>'; // 9: Data cell
            $styles .= '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"><alignment horizontal="center" vertical="bottom"/></xf>'; // 10: Integer center
            $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 11: Bold no border
            $styles .= '</cellXfs>';
            $styles .= '</styleSheet>';
            $zip->addFromString('xl/styles.xml', $styles);
            
            // Helper function để lấy tên cột Excel
            $getExcelColumn = function($index) {
                $col = '';
                $index++;
                while ($index > 0) {
                    $index--;
                    $col = chr(65 + ($index % 26)) . $col;
                    $index = intval($index / 26);
                }
                return $col;
            };
            
            // Load order data
            $order->load(['products', 'customer']);
            
            // Get PO codes
            $poCodes = [];
            if ($order->po_codes && is_array($order->po_codes)) {
                foreach ($order->po_codes as $po) {
                    if (isset($po['po_code'])) {
                        $poCodes[] = $po['po_code'];
                    }
                }
            } elseif ($order->po_code) {
                $poCodes[] = $order->po_code;
            }
            $poCodesStr = !empty($poCodes) ? implode(', ', $poCodes) : '';
            
            // Get payment method text
            $paymentMethodText = '';
            switch($order->method) {
                case 'online':
                    $paymentMethodText = self::tExcelStatic('order.payment_online', 'Thanh toan truc tuyen');
                    break;
                case 'debt':
                    $paymentMethodText = self::tExcelStatic('order.payment_debt', 'Cong no');
                    break;
                case 'accumulated_fund':
                    $paymentMethodText = self::tExcelStatic('order.payment_accumulated_fund', 'Quy tich luy');
                    break;
                case 'promotional_account':
                    $paymentMethodText = self::tExcelStatic('order.payment_promotional_account', 'TK khuyen mai');
                    break;
                default:
                    $paymentMethodText = self::tExcelStatic('order.unknown', 'Chua xac dinh');
            }
            
            // Get notes
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            $differentShippingAddress = isset($notes['different_shipping_address']) ? $notes['different_shipping_address'] : false;
            $paymentInfo = $differentShippingAddress ? ($notes['payment_info'] ?? []) : [];
            $shippingInfo = $differentShippingAddress ? ($notes['shipping_info'] ?? []) : [];
            
            // ✅ Lấy thông tin người đặt hàng (billing/payment) - địa chỉ đầy đủ giống trang Quản lý chi tiết đơn hàng
            // Nếu có different_shipping_address, lấy từ payment_info, nếu không thì lấy từ order
            $requesterName = $differentShippingAddress && !empty($paymentInfo['fullname']) ? $paymentInfo['fullname'] : ($order->fullname ?? '');
            $requesterCompany = $differentShippingAddress && !empty($paymentInfo['company']) ? $paymentInfo['company'] : ($order->company ?? ($order->customer->vat_company ?? ''));
            $requesterAddressBase = $differentShippingAddress && !empty($paymentInfo['address']) ? $paymentInfo['address'] : ($order->address ?? '');
            $requesterWard = $differentShippingAddress && !empty($paymentInfo['ward_name']) ? $paymentInfo['ward_name'] : ($notes['ward_name'] ?? $order->ward_name ?? '');
            $requesterProvince = $differentShippingAddress && !empty($paymentInfo['province_name']) ? $paymentInfo['province_name'] : ($notes['province_name'] ?? $order->province_name ?? '');
            $requesterAddress = trim(implode(', ', array_filter([$requesterAddressBase, $requesterWard, $requesterProvince])));
            $requesterPhone = $differentShippingAddress && !empty($paymentInfo['phone']) ? $paymentInfo['phone'] : ($order->phone ?? '');
            $requesterEmail = $differentShippingAddress && !empty($paymentInfo['email']) ? $paymentInfo['email'] : ($order->email ?? ($order->customer->email ?? ''));
            
            // ✅ Lấy thông tin người nhận hàng (shipping) - địa chỉ đầy đủ
            $recipientName = $differentShippingAddress && !empty($shippingInfo['fullname']) ? $shippingInfo['fullname'] : $requesterName;
            $recipientCompany = $differentShippingAddress && !empty($shippingInfo['company']) ? $shippingInfo['company'] : $requesterCompany;
            $recipientAddressBase = $differentShippingAddress && !empty($shippingInfo['address']) ? $shippingInfo['address'] : $requesterAddressBase;
            $recipientWard = $differentShippingAddress && !empty($shippingInfo['ward_name']) ? $shippingInfo['ward_name'] : ($notes['ward_name'] ?? $order->ward_name ?? $requesterWard);
            $recipientProvince = $differentShippingAddress && !empty($shippingInfo['province_name']) ? $shippingInfo['province_name'] : ($notes['province_name'] ?? $order->province_name ?? $requesterProvince);
            $recipientAddress = trim(implode(', ', array_filter([$recipientAddressBase, $recipientWard, $recipientProvince])));
            $recipientPhone = $differentShippingAddress && !empty($shippingInfo['phone']) ? $shippingInfo['phone'] : $requesterPhone;
            $recipientEmail = $differentShippingAddress && !empty($shippingInfo['email']) ? $shippingInfo['email'] : $requesterEmail;
            $recipientNote = $order->description ?? '';
            
            // Get shipping fee - hỗ trợ cả số hoặc mảng ['fee' => ...] (từ cart/legacy)
            $shippingRaw = $order->shipping ?? 0;
            $shippingFee = is_array($shippingRaw) ? (float)($shippingRaw['fee'] ?? 0) : (float)$shippingRaw;

            // Tạo worksheet
            $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
            $worksheet .= '<cols>';
            $worksheet .= '<col min="1" max="1" width="20" customWidth="1"/>'; // A: Bằng cột E
            $worksheet .= '<col min="2" max="2" width="83.5" customWidth="1"/>'; // B: Người đặt hàng (626.26665948pt / 7.5 = 83.5)
            $worksheet .= '<col min="3" max="3" width="20" customWidth="1"/>'; // C: Bằng cột E
            $worksheet .= '<col min="4" max="4" width="83.5" customWidth="1"/>'; // D: Bằng cột B
            $worksheet .= '<col min="5" max="5" width="20" customWidth="1"/>'; // E: Đơn giá
            $worksheet .= '<col min="6" max="6" width="83.5" customWidth="1"/>'; // F: Bằng cột B
            $worksheet .= '</cols>';
            $worksheet .= '<sheetData>';
            
            $rowIndex = 0;
            
            // Header: Mã đơn hàng, Gồm các PO, Thời gian đặt hàng
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_order_code', 'Ma don hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($order->code ?? $order->id, ENT_XML1, 'UTF-8') . '</t></is></c>';
            for ($col = 3; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_po_list', 'Gom cac PO') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($poCodesStr, ENT_XML1, 'UTF-8') . '</t></is></c>';
            for ($col = 3; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_order_time', 'Thoi gian dat hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($order->created_at ? date('Y-m-d H:i:s', strtotime($order->created_at)) : '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            for ($col = 3; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            // Empty row
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            for ($col = 1; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            // THÔNG TIN ĐƠN HÀNG header (canh giữa, merge A-F)
            $rowIndex++;
            $infoHeaderRow = $rowIndex;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.section_order_info', 'THONG TIN DON HANG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            for ($col = 2; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            // Sub headers: Người đặt hàng, Người nhận hàng, Thông tin khác
            $rowIndex++;
            $subHeaderRow = $rowIndex;
            $worksheet .= '<row r="' . $rowIndex . '">';
            // ✅ FIX: Cells phải theo thứ tự A, B, C, D, E, F
            $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.section_orderer', 'Nguoi dat hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.section_recipient', 'Nguoi nhan hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '"/>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.section_other_info', 'Thong tin khac'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '"/>';
            $worksheet .= '</row>';
            
            // Người đặt hàng - Tên
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.name', 'Ten'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($requesterName, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.name', 'Ten'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientName, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_payment_method', 'Hinh thuc thanh toan'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($paymentMethodText, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '</row>';
            
            // Người đặt hàng - Cơ quan
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.company', 'Co quan'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($requesterCompany, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.company', 'Co quan'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientCompany, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4" t="inlineStr"><is><t>Tên đăng ký thuế</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($order->tax_company_name ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '</row>';
            
            // Người đặt hàng - Địa chỉ
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.address', 'Dia chi'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($requesterAddress, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.address', 'Dia chi'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientAddress, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4" t="inlineStr"><is><t>Địa chỉ đăng ký thuế</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($order->tax_address ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '</row>';
            
            // Người đặt hàng - Điện thoại
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.phone', 'Dien thoai'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($requesterPhone, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.phone', 'Dien thoai'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientPhone, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4" t="inlineStr"><is><t>Mã số thuế</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($order->tax_code ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '</row>';
            
            // Người đặt hàng - Email
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>Email</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($requesterEmail, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>Email</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientEmail, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.total_shipping_fee', 'Tong phi giao hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0"><v>' . round($shippingFee) . '</v></c>';
            $worksheet .= '</row>';
            
            // Người nhận hàng - GHI CHÚ
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '"/>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.note', 'GHI CHU') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientNote, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '"/>';
            $worksheet .= '<c r="F' . $rowIndex . '"/>';
            $worksheet .= '</row>';
            
            // Empty row
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            for ($col = 1; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            // CHI TIẾT ĐƠN HÀNG header
            $rowIndex++;
            $detailHeaderRow = $rowIndex;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.section_order_detail_no', 'CHI TIET DON HANG SO') . ' ' . ($order->code ?? $order->id), ENT_XML1, 'UTF-8') . '</t></is></c>';
            for ($col = 2; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            // Table header
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_order_code', 'Ma dat hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_product_name', 'Ten san pham'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_qty', 'So luong'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_price', 'Don gia'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_amount', 'Thanh tien'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '</row>';
            
            // Products
            $total = 0;
            $productRows = [];
            foreach ($order->products as $product) {
                $rowIndex++;
                $productRows[] = $rowIndex;
                $qty = (int)($product->pivot->qty ?? 0);
                $price = (float)($product->pivot->price ?? 0);
                $subtotal = $qty * $price;
                $total += $subtotal;
                
                $productId = $product->pivot->product_id ?? $product->id ?? '';
                
                $worksheet .= '<row r="' . $rowIndex . '">';
                // Mã đặt hàng: số (nếu là số) hoặc text
                if (is_numeric($productId)) {
                    $worksheet .= '<c r="A' . $rowIndex . '" s="0"><v>' . (int)$productId . '</v></c>';
                } else {
                    $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($productId, ENT_XML1, 'UTF-8') . '</t></is></c>';
                }
                $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($product->pivot->name ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="C' . $rowIndex . '"/>';
                $worksheet .= '<c r="D' . $rowIndex . '" s="0"><v>' . $qty . '</v></c>';
                $worksheet .= '<c r="E' . $rowIndex . '" s="0"><v>' . round($price) . '</v></c>';
                $worksheet .= '<c r="F' . $rowIndex . '" s="0"><v>' . round($subtotal) . '</v></c>';
                $worksheet .= '</row>';
            }
            
            // Tổng
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.total', 'Tong') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '"/>';
            $worksheet .= '<c r="E' . $rowIndex . '"/>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0"><v>' . round($total) . '</v></c>';
            $worksheet .= '</row>';
            
            $worksheet .= '</sheetData>';
            $worksheet .= '<mergeCells>';
            // Merge THÔNG TIN ĐƠN HÀNG header (A-F)
            $worksheet .= '<mergeCell ref="A' . $infoHeaderRow . ':F' . $infoHeaderRow . '"/>';
            // Merge sub headers: Người đặt hàng (A-B), Người nhận hàng (C-D), Thông tin khác (E-F)
            $worksheet .= '<mergeCell ref="A' . $subHeaderRow . ':B' . $subHeaderRow . '"/>';
            $worksheet .= '<mergeCell ref="C' . $subHeaderRow . ':D' . $subHeaderRow . '"/>';
            $worksheet .= '<mergeCell ref="E' . $subHeaderRow . ':F' . $subHeaderRow . '"/>';
            // Merge CHI TIẾT ĐƠN HÀNG header (A-F)
            $worksheet .= '<mergeCell ref="A' . $detailHeaderRow . ':F' . $detailHeaderRow . '"/>';
            // Merge Tên sản phẩm cho mỗi sản phẩm (B-C)
            foreach ($productRows as $productRow) {
                $worksheet .= '<mergeCell ref="B' . $productRow . ':C' . $productRow . '"/>';
            }
            $worksheet .= '</mergeCells>';
            $worksheet .= '</worksheet>';
            $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
            
            $zip->close();
            
            return $tempFile;
        } catch (\Exception $e) {
            Log::error('Failed to generate order Excel file', [
                'order_id' => $order->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Tạo file Excel XLSX cho đơn hàng theo PO code cụ thể (dùng để đính kèm email)
     * @param \App\Models\Order $order
     * @param string $poCode PO code cần xuất
     * @return string|null Đường dẫn file tạm hoặc null nếu lỗi
     */
    public static function generateOrderExcelXlsxByPOCode($order, $poCode)
    {
        try {
            // Load customer data
            if (!$order->relationLoaded('customer')) {
                $order->load(['customer']);
            }
            
            // Tìm index của PO code trong po_codes array
            $poIndex = null;
            $productType = null;
            $poCodes = [];
            if ($order->po_codes && is_array($order->po_codes)) {
                foreach ($order->po_codes as $index => $po) {
                    if (isset($po['po_code'])) {
                        $poCodes[] = $po['po_code'];
                        if ($po['po_code'] === $poCode) {
                            $poIndex = $index;
                            $productType = $po['product_type'] ?? null;
                        }
                    }
                }
            }
            
            // Nếu không tìm thấy PO code, return null
            if ($poIndex === null) {
                Log::warning('PO code not found in order', [
                    'order_id' => $order->id,
                    'po_code' => $poCode
                ]);
                return null;
            }
            
            // ✅ Dùng DB::table trực tiếp để lấy đúng sản phẩm theo index
            $orderProductRecords = \Illuminate\Support\Facades\DB::table('order_product')
                ->where('order_id', $order->id)
                ->orderBy('id', 'asc')
                ->get();
            
            $filteredProducts = [];
            if (isset($orderProductRecords[$poIndex])) {
                $rec = $orderProductRecords[$poIndex];
                $pivot = (object) [
                    'id'         => $rec->id,
                    'product_id' => $rec->product_id,
                    'name'       => $rec->name,
                    'qty'        => $rec->qty,
                    'price'      => $rec->price,
                    'option'     => $rec->option,
                    'uuid'       => $rec->uuid ?? null,
                ];
                $productObj = (object) [
                    'id'    => $rec->product_id,
                    'name'  => $rec->name,
                    'pivot' => $pivot,
                ];
                $filteredProducts[] = $productObj;
            }
            
            // Nếu không có sản phẩm, return null
            if (empty($filteredProducts)) {
                Log::warning('No product found for PO code', [
                    'order_id' => $order->id,
                    'po_code' => $poCode,
                    'po_index' => $poIndex
                ]);
                return null;
            }
            
            // Tạo file tạm với tên theo PO code
            $safePOCode = preg_replace('/[^a-zA-Z0-9_-]/', '_', $poCode);
            $tempDir = sys_get_temp_dir();
            $tempFile = $tempDir . DIRECTORY_SEPARATOR . 'order_excel_' . $safePOCode . '_' . uniqid() . '.xlsx';
            
            $zip = new \ZipArchive();
            if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
                Log::error('Cannot create Excel file', ['temp_file' => $tempFile]);
                return null;
            }
            
            // ✅ FIX: Thêm docProps/core.xml và docProps/app.xml để tránh cảnh báo khi mở Excel (giống như BIO)
            // Tạo [Content_Types].xml
            $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
            $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
            $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
            $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
            $contentTypes .= '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>';
            $contentTypes .= '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>';
            $contentTypes .= '</Types>';
            $zip->addFromString('[Content_Types].xml', $contentTypes);
            
            // Tạo _rels/.rels - thêm relationships cho docProps
            $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
            $rels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>';
            $rels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>';
            $rels .= '</Relationships>';
            $zip->addFromString('_rels/.rels', $rels);
            
            // Tạo xl/_rels/workbook.xml.rels
            $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
            $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
            $workbookRels .= '</Relationships>';
            $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
            
            // Tạo xl/workbook.xml
            $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
            $workbook .= '<sheets>';
            $workbook .= '<sheet name="' . htmlspecialchars(self::tExcelStatic('order.sheet_order', 'Don hang'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
            $workbook .= '</sheets>';
            $workbook .= '</workbook>';
            $zip->addFromString('xl/workbook.xml', $workbook);
            
            // Tạo xl/styles.xml - giống như hàm generateOrderExcelXlsx
            $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
            
            // Number formats
            $styles .= '<numFmts count="3">';
            $styles .= '<numFmt numFmtId="164" formatCode="General"/>';
            $styles .= '<numFmt numFmtId="165" formatCode="#,##0"/>';
            $styles .= '<numFmt numFmtId="166" formatCode="#,##0_ "/>';
            $styles .= '</numFmts>';
            
            // Fonts
            $styles .= '<fonts count="5">';
            $styles .= '<font><sz val="11"/><color rgb="000000"/><name val="Calibri"/><family val="2"/></font>';
            $styles .= '<font><b/><sz val="11"/><color rgb="000000"/><name val="Calibri"/><family val="2"/></font>';
            $styles .= '<font><b/><sz val="18"/><color rgb="000000"/><name val="Calibri"/><family val="2"/></font>';
            $styles .= '<font><b/><sz val="14"/><color rgb="000000"/><name val="Calibri"/><family val="2"/></font>';
            $styles .= '<font><b/><sz val="11"/><color rgb="FFFFFF"/><name val="Calibri"/><family val="2"/></font>';
            $styles .= '</fonts>';
            
            // Fills
            $styles .= '<fills count="4">';
            $styles .= '<fill><patternFill patternType="none"/></fill>';
            $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="D0D0D0"/></patternFill></fill>';
            $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="E8E8E8"/></patternFill></fill>';
            $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="4472C4"/></patternFill></fill>';
            $styles .= '</fills>';
            
            // Borders
            $styles .= '<borders count="2">';
            $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>';
            $styles .= '<border><left style="thin"><color rgb="000000"/></left><right style="thin"><color rgb="000000"/></right><top style="thin"><color rgb="000000"/></top><bottom style="thin"><color rgb="000000"/></bottom><diagonal/></border>';
            $styles .= '</borders>';
            
            $styles .= '<cellStyleXfs count="1">';
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
            $styles .= '</cellStyleXfs>';
            
            // Cell formats
            $styles .= '<cellXfs count="13">';
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>';
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="left"/></xf>';
            $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="bottom"/></xf>';
            $styles .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="bottom"/></xf>';
            $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>';
            $styles .= '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"><alignment horizontal="right" vertical="bottom"/></xf>';
            $styles .= '<xf numFmtId="166" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"><alignment horizontal="right" vertical="bottom"/></xf>';
            $styles .= '<xf numFmtId="166" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"><alignment horizontal="right" vertical="bottom"/></xf>';
            $styles .= '<xf numFmtId="166" fontId="3" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"><alignment horizontal="right" vertical="bottom"/></xf>';
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="bottom"/></xf>';
            $styles .= '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"><alignment horizontal="center" vertical="bottom"/></xf>';
            $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>';
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'; // Style 12: Wrap text for BIO attributes
            $styles .= '</cellXfs>';
            $styles .= '</styleSheet>';
            $zip->addFromString('xl/styles.xml', $styles);
            
            // Helper function để lấy tên cột Excel
            $getExcelColumn = function($index) {
                $col = '';
                $index++;
                while ($index > 0) {
                    $index--;
                    $col = chr(65 + ($index % 26)) . $col;
                    $index = intval($index / 26);
                }
                return $col;
            };
            
            // Get payment method text
            $paymentMethodText = '';
            switch($order->method) {
                case 'online':
                    $paymentMethodText = self::tExcelStatic('order.payment_online', 'Thanh toan truc tuyen');
                    break;
                case 'debt':
                    $paymentMethodText = self::tExcelStatic('order.payment_debt', 'Cong no');
                    break;
                case 'accumulated_fund':
                    $paymentMethodText = self::tExcelStatic('order.payment_accumulated_fund', 'Quy tich luy');
                    break;
                case 'promotional_account':
                    $paymentMethodText = self::tExcelStatic('order.payment_promotional_account', 'TK khuyen mai');
                    break;
                default:
                    $paymentMethodText = self::tExcelStatic('order.unknown', 'Chua xac dinh');
            }
            
            // Get notes
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            $differentShippingAddress = isset($notes['different_shipping_address']) ? $notes['different_shipping_address'] : false;
            $paymentInfo = $differentShippingAddress ? ($notes['payment_info'] ?? []) : [];
            $shippingInfo = $differentShippingAddress ? ($notes['shipping_info'] ?? []) : [];
            
            // ✅ Lấy thông tin người đặt hàng (billing/payment) - địa chỉ đầy đủ giống trang Quản lý chi tiết đơn hàng
            // Nếu có different_shipping_address, lấy từ payment_info, nếu không thì lấy từ order
            $requesterName = $differentShippingAddress && !empty($paymentInfo['fullname']) ? $paymentInfo['fullname'] : ($order->fullname ?? '');
            $requesterCompany = $differentShippingAddress && !empty($paymentInfo['company']) ? $paymentInfo['company'] : ($order->company ?? ($order->customer->vat_company ?? ''));
            $requesterAddressBase = $differentShippingAddress && !empty($paymentInfo['address']) ? $paymentInfo['address'] : ($order->address ?? '');
            $requesterWard = $differentShippingAddress && !empty($paymentInfo['ward_name']) ? $paymentInfo['ward_name'] : ($notes['ward_name'] ?? $order->ward_name ?? '');
            $requesterProvince = $differentShippingAddress && !empty($paymentInfo['province_name']) ? $paymentInfo['province_name'] : ($notes['province_name'] ?? $order->province_name ?? '');
            $requesterAddress = trim(implode(', ', array_filter([$requesterAddressBase, $requesterWard, $requesterProvince])));
            $requesterPhone = $differentShippingAddress && !empty($paymentInfo['phone']) ? $paymentInfo['phone'] : ($order->phone ?? '');
            $requesterEmail = $differentShippingAddress && !empty($paymentInfo['email']) ? $paymentInfo['email'] : ($order->email ?? ($order->customer->email ?? ''));
            
            // ✅ Lấy thông tin người nhận hàng (shipping) - địa chỉ đầy đủ
            $recipientName = $differentShippingAddress && !empty($shippingInfo['fullname']) ? $shippingInfo['fullname'] : $requesterName;
            $recipientCompany = $differentShippingAddress && !empty($shippingInfo['company']) ? $shippingInfo['company'] : $requesterCompany;
            $recipientAddressBase = $differentShippingAddress && !empty($shippingInfo['address']) ? $shippingInfo['address'] : $requesterAddressBase;
            $recipientWard = $differentShippingAddress && !empty($shippingInfo['ward_name']) ? $shippingInfo['ward_name'] : ($notes['ward_name'] ?? $order->ward_name ?? $requesterWard);
            $recipientProvince = $differentShippingAddress && !empty($shippingInfo['province_name']) ? $shippingInfo['province_name'] : ($notes['province_name'] ?? $order->province_name ?? $requesterProvince);
            $recipientAddress = trim(implode(', ', array_filter([$recipientAddressBase, $recipientWard, $recipientProvince])));
            $recipientPhone = $differentShippingAddress && !empty($shippingInfo['phone']) ? $shippingInfo['phone'] : $requesterPhone;
            $recipientEmail = $differentShippingAddress && !empty($shippingInfo['email']) ? $shippingInfo['email'] : $requesterEmail;
            $recipientNote = $order->description ?? '';
            
            // Get shipping fee - lấy từ đơn hàng (hỗ trợ cả số hoặc mảng ['fee' => ...])
            $shippingRaw = $order->shipping ?? 0;
            $shippingFee = is_array($shippingRaw) ? (float)($shippingRaw['fee'] ?? 0) : (float)$shippingRaw;

            // Tạo worksheet
            $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
            $worksheet .= '<cols>';
            $worksheet .= '<col min="1" max="1" width="20" customWidth="1"/>'; // A: Bằng cột E
            $worksheet .= '<col min="2" max="2" width="83.5" customWidth="1"/>';
            $worksheet .= '<col min="3" max="3" width="20" customWidth="1"/>'; // C: Bằng cột E
            $worksheet .= '<col min="4" max="4" width="83.5" customWidth="1"/>';
            $worksheet .= '<col min="5" max="5" width="20" customWidth="1"/>'; // E
            $worksheet .= '<col min="6" max="6" width="83.5" customWidth="1"/>';
            $worksheet .= '</cols>';
            $worksheet .= '<sheetData>';
            
            $rowIndex = 0;
            
            // Header: Mã đơn hàng, PO code, Thời gian đặt hàng
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_order_code', 'Ma don hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($order->code ?? $order->id, ENT_XML1, 'UTF-8') . '</t></is></c>';
            for ($col = 3; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_po_list', 'Gom cac PO') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            // Loại bỏ _idx1 hoặc _idx2 khỏi PO code
            $displayPOCode = preg_replace('/_idx\d+$/', '', $poCode);
            $worksheet .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($displayPOCode, ENT_XML1, 'UTF-8') . '</t></is></c>';
            for ($col = 3; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_order_time', 'Thoi gian dat hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($order->created_at ? date('Y-m-d H:i:s', strtotime($order->created_at)) : '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            for ($col = 3; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            // Empty row
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            for ($col = 1; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            // THÔNG TIN ĐƠN HÀNG header
            $rowIndex++;
            $infoHeaderRow = $rowIndex;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.section_order_info', 'THONG TIN DON HANG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            for ($col = 2; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            // Sub headers
            $rowIndex++;
            $subHeaderRow = $rowIndex;
            $worksheet .= '<row r="' . $rowIndex . '">';
            // ✅ FIX: Cells phải theo thứ tự A, B, C, D, E, F
            $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.section_orderer', 'Nguoi dat hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.section_recipient', 'Nguoi nhan hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '"/>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.section_other_info', 'Thong tin khac'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '"/>';
            $worksheet .= '</row>';
            
            // Chi tiết thông tin (giống như hàm generateOrderExcelXlsx)
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.name', 'Ten'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($requesterName, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.name', 'Ten'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientName, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.label_payment_method', 'Hinh thuc thanh toan'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($paymentMethodText, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.company', 'Co quan'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($requesterCompany, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.company', 'Co quan'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientCompany, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.label_tax_registration_name', 'Ten dang ky thue'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($order->tax_company_name ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.address', 'Dia chi'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($requesterAddress, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.address', 'Dia chi'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientAddress, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.label_tax_registration_address', 'Dia chi dang ky thue'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($order->tax_address ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.phone', 'Dien thoai'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($requesterPhone, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.phone', 'Dien thoai'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientPhone, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('common.tax_id', 'Ma so thue'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($order->tax_code ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>Email</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($requesterEmail, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>Email</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientEmail, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.total_shipping_fee', 'Tong phi giao hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0"><v>' . round($shippingFee) . '</v></c>';
            $worksheet .= '</row>';
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '"/>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.note', 'GHI CHU') . ':', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientNote, ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '"/>';
            $worksheet .= '<c r="F' . $rowIndex . '"/>';
            $worksheet .= '</row>';
            
            // Empty row
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            for ($col = 1; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            // CHI TIẾT ĐƠN HÀNG header
            $rowIndex++;
            $detailHeaderRow = $rowIndex;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.section_order_detail_no', 'CHI TIET DON HANG SO') . ' ' . ($order->code ?? $order->id), ENT_XML1, 'UTF-8') . '</t></is></c>';
            for ($col = 2; $col <= 6; $col++) {
                $colLetter = $getExcelColumn($col - 1);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
            
            // Table header
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_order_code', 'Ma dat hang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_product_name', 'Ten san pham'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_attribute', 'Thuoc tinh'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_qty', 'So luong'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_price', 'Don gia'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(self::tExcelStatic('order.header_amount', 'Thanh tien'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '</row>';
            
            // Products (chỉ sản phẩm của PO code này)
            $total = 0;
            $productRows = [];
            $mergeCells = []; // Lưu các merge cells để thêm vào sau
            foreach ($filteredProducts as $product) {
                $qty = (int)($product->pivot->qty ?? 0);
                $price = (float)($product->pivot->price ?? 0);
                $subtotal = $qty * $price;
                
                $productId = $product->pivot->product_id ?? $product->id ?? '';
                
                // ✅ Lấy thuộc tính từ option của sản phẩm (logic tương tự ReportController)
                $option = is_string($product->pivot->option) ? json_decode($product->pivot->option, true) : ($product->pivot->option ?? []);
                
                // Kiểm tra xem có phải sản phẩm BIO không
                $isBioProduct = false;
                if (!empty($option) && isset($option['product_type'])) {
                    $isBioProduct = strtolower($option['product_type']) === 'bio';
                } elseif ($productType && strtolower($productType) === 'bio') {
                    $isBioProduct = true;
                } elseif (isset($poCode) && preg_match('/^BIO-PO#/i', $poCode)) {
                    $isBioProduct = true;
                }
                
                // Debug: Log để kiểm tra
                Log::info('Excel: Processing product for attributes', [
                    'order_id' => $order->id ?? null,
                    'product_id' => $productId,
                    'product_name' => $product->pivot->name ?? '',
                    'option_type' => gettype($product->pivot->option ?? null),
                    'option_has_multiple_variants' => isset($option['multiple_variants']) && $option['multiple_variants'],
                    'option_selected_variants_count' => isset($option['selected_variants']) && is_array($option['selected_variants']) ? count($option['selected_variants']) : 0,
                    'is_bio' => $isBioProduct
                ]);
                
                // Thu thập tất cả các thuộc tính vào mảng (kèm theo số lượng, đơn giá, thành tiền)
                $attributesList = [];
                
                // Ưu tiên 0: Xử lý multiple_variants với selected_variants
                if (!empty($option) && isset($option['multiple_variants']) && $option['multiple_variants'] && 
                    isset($option['selected_variants']) && is_array($option['selected_variants'])) {
                    foreach ($option['selected_variants'] as $selectedVariant) {
                        $variantCode = $selectedVariant['code'] ?? '';
                        $variantQuantity = isset($selectedVariant['quantity']) ? (int)$selectedVariant['quantity'] : 1;
                        $variantPrice = isset($selectedVariant['price']) ? (float)$selectedVariant['price'] : $price;
                        
                        // Chỉ lấy mã sản phẩm (variant code), không lấy quy cách và thời gian giao hàng
                        $variantSpecStr = $variantCode;
                        
                        // Tính thành tiền cho variant này
                        $variantSubtotal = $variantQuantity * $variantPrice;
                        
                        if (!empty($variantSpecStr) || $isBioProduct) {
                            $attributesList[] = [
                                'attribute' => $variantSpecStr,
                                'qty' => $variantQuantity,
                                'price' => $variantPrice,
                                'subtotal' => $variantSubtotal
                            ];
                        }
                    }
                    Log::info('Excel: Attributes extracted from multiple_variants', [
                        'order_id' => $order->id ?? null,
                        'product_id' => $productId,
                        'attributes_count' => count($attributesList),
                        'is_bio' => $isBioProduct
                    ]);
                }
                
                $productSpec = '';
                
                // Ưu tiên 1: Lấy thuộc tính sản phẩm từ product_variants (nếu có uuid hoặc attribute_id)
                // Sử dụng $product->id (product_id) thay vì $product->pivot->product_id
                $productIdForVariant = $product->id ?? null;
                if (empty($attributesList) && !empty($productIdForVariant)) {
                    $variantUuid = null;
                    
                    // Thử lấy variant_uuid từ trường uuid của order_product (ưu tiên cao nhất)
                    if (!empty($product->pivot->uuid)) {
                        $variantUuid = $product->pivot->uuid;
                    } 
                    // Thử lấy variant_uuid từ option
                    elseif (!empty($option) && isset($option['variant_uuid']) && !empty($option['variant_uuid'])) {
                        $variantUuid = $option['variant_uuid'];
                    }
                    // Thử lấy từ attribute_id trong option (nếu có)
                    elseif (!empty($option) && isset($option['attribute']) && is_array($option['attribute']) && !empty($option['attribute'])) {
                        // Tìm variant từ attribute_id
                        $attributeId = $option['attribute'];
                        $variant = DB::table('product_variants')
                            ->join('product_variant_attribute', 'product_variants.id', '=', 'product_variant_attribute.product_variant_id')
                            ->whereIn('product_variant_attribute.attribute_id', $attributeId)
                            ->where('product_variants.product_id', $productIdForVariant)
                            ->where('product_variants.publish', 1)
                            ->select('product_variants.*')
                            ->first();
                        
                        if ($variant && !empty($variant->uuid)) {
                            $variantUuid = $variant->uuid;
                        }
                    }
                    
                    // Nếu có variant_uuid, lấy variant từ product_variants
                    if ($variantUuid) {
                        // Thử tìm bằng UUID trước
                        $variant = DB::table('product_variants')
                            ->where('uuid', $variantUuid)
                            ->where('product_id', $productIdForVariant)
                            ->first();
                        
                        // Nếu không tìm thấy bằng UUID, thử tìm bằng CODE
                        if (!$variant) {
                            $variant = DB::table('product_variants')
                                ->where('code', $variantUuid)
                                ->where('product_id', $productIdForVariant)
                                ->first();
                        }
                        
                        // Nếu vẫn không tìm thấy, thử tìm bằng SKU
                        if (!$variant) {
                            $variant = DB::table('product_variants')
                                ->where('sku', $variantUuid)
                                ->where('product_id', $productIdForVariant)
                                ->first();
                        }
                        
                        if ($variant) {
                            // Lấy code từ variant (mã variant như SV04-002)
                            if (!empty($variant->code)) {
                                $productSpec = $variant->code;
                            } 
                            // Nếu không có code, thử lấy sku
                            elseif (!empty($variant->sku)) {
                                $productSpec = $variant->sku;
                            }
                            // Fallback: lấy specification
                            elseif (!empty($variant->specification)) {
                                $productSpec = $variant->specification;
                            } else {
                                // Nếu không có, lấy name từ variant_language
                                $variantLanguage = DB::table('product_variant_language')
                                    ->where('product_variant_id', $variant->id)
                                    ->where('language_id', 1) // Giả sử language_id = 1 là tiếng Việt
                                    ->first();
                                
                                if ($variantLanguage && !empty($variantLanguage->name)) {
                                    $productSpec = $variantLanguage->name;
                                }
                            }
                            
                            if (!empty($productSpec)) {
                                $attributesList[] = [
                                    'attribute' => $productSpec,
                                    'qty' => $qty,
                                    'price' => $price,
                                    'subtotal' => $subtotal
                                ];
                                $productSpec = ''; // Reset để tránh thêm lại
                            }
                        }
                    }
                    
                    // Nếu chưa có, thử lấy variant đầu tiên của sản phẩm
                    if (empty($attributesList)) {
                        $variant = DB::table('product_variants')
                            ->where('product_id', $productIdForVariant)
                            ->where('publish', 1)
                            ->orderBy('id', 'asc')
                            ->first();
                        
                        if ($variant) {
                            // Lấy code từ variant (mã variant như SV04-002)
                            if (!empty($variant->code)) {
                                $productSpec = $variant->code;
                            } 
                            // Nếu không có code, thử lấy sku
                            elseif (!empty($variant->sku)) {
                                $productSpec = $variant->sku;
                            }
                            // Fallback: lấy specification
                            elseif (!empty($variant->specification)) {
                                $productSpec = $variant->specification;
                            } else {
                                $variantLanguage = DB::table('product_variant_language')
                                    ->where('product_variant_id', $variant->id)
                                    ->where('language_id', 1)
                                    ->first();
                                
                                if ($variantLanguage && !empty($variantLanguage->name)) {
                                    $productSpec = $variantLanguage->name;
                                }
                            }
                            
                            if (!empty($productSpec)) {
                                $attributesList[] = [
                                    'attribute' => $productSpec,
                                    'qty' => $qty,
                                    'price' => $price,
                                    'subtotal' => $subtotal
                                ];
                                $productSpec = ''; // Reset để tránh thêm lại
                            }
                        }
                    }
                }
                
                // Ưu tiên 2: Lấy từ option (giữ nguyên logic cũ)
                if (empty($attributesList) && !empty($option)) {
                    // mo_ta (mô tả thủ công từ đơn tay - ưu tiên cao nhất)
                    if (isset($option['mo_ta']) && !empty($option['mo_ta'])) {
                        $productSpec = $option['mo_ta'];
                    }
                    // specification (quy cách chi tiết)
                    elseif (isset($option['specification']) && !empty($option['specification'])) {
                        $productSpec = $option['specification'];
                    }
                    // plate_type (cho Genomic Plate)
                    elseif (isset($option['plate_type']) && !empty($option['plate_type'])) {
                        $productSpec = $option['plate_type'];
                    }
                    // probe_type hoặc label (cho Probe)
                    elseif (isset($option['probe_type']) && !empty($option['probe_type'])) {
                        $productSpec = $option['probe_type'];
                        // Nếu có label, thêm vào
                        if (isset($option['label']) && !empty($option['label'])) {
                            $labels = is_array($option['label']) ? $option['label'] : [$option['label']];
                            $productSpec .= ' (' . implode('; ', $labels) . ')';
                        }
                    }
                    // variant_name hoặc variant_sku (cho sản phẩm có variant)
                    elseif (isset($option['variant_name']) && !empty($option['variant_name'])) {
                        $productSpec = $option['variant_name'];
                    }
                    elseif (isset($option['variant_sku']) && !empty($option['variant_sku'])) {
                        $productSpec = $option['variant_sku'];
                    }
                    // variant_code và variant_spec
                    elseif (isset($option['variant_code']) && !empty($option['variant_code'])) {
                        $productSpec = $option['variant_code'];
                        if (isset($option['variant_spec']) && !empty($option['variant_spec'])) {
                            $productSpec .= ' - ' . $option['variant_spec'];
                        }
                    }
                    // format (Khô/Dung dịch)
                    elseif (isset($option['format'])) {
                        $productSpec = $option['format'] == 'dry' ? 'Khô' : ($option['format'] == 'solution' ? 'Dung dịch' : $option['format']);
                    }
                    
                    if (!empty($productSpec)) {
                        $attributesList[] = [
                            'attribute' => $productSpec,
                            'qty' => $qty,
                            'price' => $price,
                            'subtotal' => $subtotal
                        ];
                    }
                }
                
                // Fallback: Lấy từ product name nếu là thiết bị hoặc hóa chất
                if (empty($attributesList) && isset($product->pivot->name)) {
                    $productName = $product->pivot->name;
                    // Nếu tên sản phẩm chứa thông tin quy cách (như COMBO, P-MGM, etc.)
                    if (strpos($productName, 'COMBO') !== false || 
                        strpos($productName, 'P-') !== false || 
                        strpos($productName, 'MGM') !== false) {
                        $attributesList[] = [
                            'attribute' => $productName,
                            'qty' => $qty,
                            'price' => $price,
                            'subtotal' => $subtotal
                        ];
                    }
                }
                
                // Nếu không có thuộc tính nào, thêm một thuộc tính rỗng với thông tin sản phẩm gốc
                if (empty($attributesList)) {
                    $attributesList[] = [
                        'attribute' => '',
                        'qty' => $qty,
                        'price' => $price,
                        'subtotal' => $subtotal
                    ];
                }
                
                // Debug: Log kết quả cuối cùng
                Log::info('Excel: Final attributes for product', [
                    'order_id' => $order->id ?? null,
                    'product_id' => $productId,
                    'product_name' => $product->pivot->name ?? '',
                    'attributes_count' => count($attributesList),
                    'is_bio' => $isBioProduct
                ]);
                
                // Xác định style cho cột thuộc tính: style 12 (wrapText) nếu là BIO, style 0 nếu không
                $attributeStyle = $isBioProduct ? '12' : '0';
                
                // Tạo một dòng cho mỗi thuộc tính (nếu là BIO) hoặc một dòng với tất cả thuộc tính (nếu không phải BIO)
                $firstRowIndex = $rowIndex + 1;
                foreach ($attributesList as $attrIndex => $attrData) {
                    $rowIndex++;
                    if ($attrIndex === 0) {
                        $productRows[] = $rowIndex;
                    }
                    
                    // Lấy thông tin từ mảng hoặc chuỗi (để tương thích với code cũ)
                    if (is_array($attrData)) {
                        $attribute = $attrData['attribute'] ?? '';
                        $attrQty = $attrData['qty'] ?? $qty;
                        $attrPrice = $attrData['price'] ?? $price;
                        $attrSubtotal = $attrData['subtotal'] ?? ($attrQty * $attrPrice);
                    } else {
                        // Fallback cho trường hợp cũ (không phải BIO hoặc không có multiple_variants)
                        $attribute = $attrData;
                        $attrQty = $qty;
                        $attrPrice = $price;
                        $attrSubtotal = $subtotal;
                    }
                    
                    $worksheet .= '<row r="' . $rowIndex . '">';
                    // Chỉ hiển thị Mã, Tên ở dòng đầu tiên (merge sau), các dòng sau để trống
                    if ($attrIndex === 0) {
                        if (is_numeric($productId)) {
                            $worksheet .= '<c r="A' . $rowIndex . '" s="0"><v>' . (int)$productId . '</v></c>';
                        } else {
                            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($productId, ENT_XML1, 'UTF-8') . '</t></is></c>';
                        }
                        $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($product->pivot->name ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
                    } else {
                        // Các dòng tiếp theo: để trống Mã và Tên (sẽ merge sau)
                        $worksheet .= '<c r="A' . $rowIndex . '"/>';
                        $worksheet .= '<c r="B' . $rowIndex . '"/>';
                    }
                    
                    // Thuộc tính, Số lượng, Đơn giá, Thành tiền: hiển thị ở mọi dòng
                    $worksheet .= '<c r="C' . $rowIndex . '" s="' . $attributeStyle . '" t="inlineStr"><is><t>' . htmlspecialchars($attribute, ENT_XML1, 'UTF-8') . '</t></is></c>';
                    $worksheet .= '<c r="D' . $rowIndex . '" s="0"><v>' . $attrQty . '</v></c>';
                    $worksheet .= '<c r="E' . $rowIndex . '" s="0"><v>' . round($attrPrice) . '</v></c>';
                    $worksheet .= '<c r="F' . $rowIndex . '" s="0"><v>' . round($attrSubtotal) . '</v></c>';
                    $worksheet .= '</row>';
                    
                    // Cộng vào tổng
                    $total += $attrSubtotal;
                }
                
                // ✅ FIX: Merge A (Mã) và B (Tên) nếu có nhiều thuộc tính (áp dụng cho tất cả product types, không chỉ BIO)
                if (count($attributesList) > 1) {
                    $lastRowIndex = $rowIndex;
                    // Merge A (Mã đặt hàng)
                    $mergeCells[] = 'A' . $firstRowIndex . ':A' . $lastRowIndex;
                    // Merge B (Tên sản phẩm)
                    $mergeCells[] = 'B' . $firstRowIndex . ':B' . $lastRowIndex;
                }
            }
            
            // Tổng
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>Tổng:</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '"/>';
            $worksheet .= '<c r="D' . $rowIndex . '"/>';
            $worksheet .= '<c r="E' . $rowIndex . '"/>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="0"><v>' . round($total) . '</v></c>';
            $worksheet .= '</row>';
            
            $worksheet .= '</sheetData>';
            $worksheet .= '<mergeCells>';
            $worksheet .= '<mergeCell ref="A' . $infoHeaderRow . ':F' . $infoHeaderRow . '"/>';
            $worksheet .= '<mergeCell ref="A' . $subHeaderRow . ':B' . $subHeaderRow . '"/>';
            $worksheet .= '<mergeCell ref="C' . $subHeaderRow . ':D' . $subHeaderRow . '"/>';
            $worksheet .= '<mergeCell ref="E' . $subHeaderRow . ':F' . $subHeaderRow . '"/>';
            $worksheet .= '<mergeCell ref="A' . $detailHeaderRow . ':F' . $detailHeaderRow . '"/>';
            // ✅ Merge cells cho các sản phẩm BIO có nhiều thuộc tính
            foreach ($mergeCells as $mergeRef) {
                $worksheet .= '<mergeCell ref="' . $mergeRef . '"/>';
            }
            $worksheet .= '</mergeCells>';
            $worksheet .= '</worksheet>';
            $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
            
            // ✅ FIX: Thêm docProps/core.xml và docProps/app.xml để tránh cảnh báo khi mở Excel (giống như BIO)
            // Tạo docProps/core.xml
            $now = \Carbon\Carbon::now()->toIso8601String();
            $coreProps = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $coreProps .= '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">';
            $coreProps .= '<dc:creator>PhuSa Order System</dc:creator>';
            $coreProps .= '<cp:lastModifiedBy>PhuSa Order System</cp:lastModifiedBy>';
            $coreProps .= '<dcterms:created xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:created>';
            $coreProps .= '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:modified>';
            $coreProps .= '<dc:title>Order Excel Export</dc:title>';
            $coreProps .= '</cp:coreProperties>';
            $zip->addFromString('docProps/core.xml', $coreProps);
            
            // Tạo docProps/app.xml
            $appProps = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $appProps .= '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">';
            $appProps .= '<Application>Microsoft Excel</Application>';
            $appProps .= '<DocSecurity>0</DocSecurity>';
            $appProps .= '<ScaleCrop>false</ScaleCrop>';
            $appProps .= '<HeadingPairs>';
            $appProps .= '<vt:vector size="2" baseType="variant">';
            $appProps .= '<vt:variant>';
            $appProps .= '<vt:lpstr>Worksheets</vt:lpstr>';
            $appProps .= '</vt:variant>';
            $appProps .= '<vt:variant>';
            $appProps .= '<vt:i4>1</vt:i4>';
            $appProps .= '</vt:variant>';
            $appProps .= '</vt:vector>';
            $appProps .= '</HeadingPairs>';
            $appProps .= '<TitlesOfParts>';
            $appProps .= '<vt:vector size="1" baseType="lpstr">';
            $appProps .= '<vt:lpstr>' . htmlspecialchars(self::tExcelStatic('order.sheet_order', 'Don hang'), ENT_XML1, 'UTF-8') . '</vt:lpstr>';
            $appProps .= '</vt:vector>';
            $appProps .= '</TitlesOfParts>';
            $appProps .= '<Company>PhuSa</Company>';
            $appProps .= '<LinksUpToDate>false</LinksUpToDate>';
            $appProps .= '<SharedDoc>false</SharedDoc>';
            $appProps .= '<HyperlinksChanged>false</HyperlinksChanged>';
            $appProps .= '<AppVersion>16.0000</AppVersion>';
            $appProps .= '</Properties>';
            $zip->addFromString('docProps/app.xml', $appProps);
            
            $zip->close();
            
            return $tempFile;
        } catch (\Exception $e) {
            if (isset($zip) && $zip->numFiles > 0) {
                @$zip->close();
            }
            if (isset($tempFile) && file_exists($tempFile)) {
                @unlink($tempFile);
            }
            Log::error('Failed to generate order Excel file by PO code', [
                'order_id' => $order->id ?? null,
                'po_code' => $poCode,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Kiểm tra xem product_type có phải là oligo không
     * @param string $productType
     * @return bool
     */
    private static function isOligoProductType($productType)
    {
        $oligoTypes = [
            'oligo', 'premium', 'probe', 'endo_exo', 'single_fluor', 
            'genomic', 'hiod', 'long', 'osp', 'gspga'
        ];
        return in_array(strtolower($productType), $oligoTypes);
    }

    /**
     * Tạo file Excel chi tiết oligo cho một PO code cụ thể (dùng để đính kèm email)
     * @param \App\Models\Order $order
     * @param string $poCode PO code cần xuất
     * @return string|null Đường dẫn file tạm hoặc null nếu lỗi
     */
    public static function generateOligoExcelXlsxByPOCode($order, $poCode)
    {
        try {
            // Load order data
            $order->load(['products', 'customer']);
            
            // Tìm index của PO code trong po_codes array và lấy product_type
            $poIndex = null;
            $productType = null;
            $poCodes = [];
            if ($order->po_codes && is_array($order->po_codes)) {
                foreach ($order->po_codes as $index => $po) {
                    if (isset($po['po_code'])) {
                        $poCodes[] = $po['po_code'];
                        if ($po['po_code'] === $poCode) {
                            $poIndex = $index;
                            $productType = $po['product_type'] ?? null;
                        }
                    }
                }
            }
            
            // Nếu không tìm thấy PO code, return null
            if ($poIndex === null) {
                Log::warning('PO code not found in order for oligo export', [
                    'order_id' => $order->id,
                    'po_code' => $poCode
                ]);
                return null;
            }
            
            // Lọc sản phẩm theo index
            $filteredProduct = null;
            if (isset($order->products[$poIndex])) {
                $filteredProduct = $order->products[$poIndex];
            }
            
            // Nếu không có sản phẩm, return null
            if (!$filteredProduct) {
                Log::warning('No product found for PO code in oligo export', [
                    'order_id' => $order->id,
                    'po_code' => $poCode,
                    'po_index' => $poIndex
                ]);
                return null;
            }
            
            // Lấy oligo sequences cho sản phẩm này
            $query = \App\Models\OligoSequence::with(['user', 'product.productCatalogue'])
                ->where('order_id', $order->id);
            
            // Lọc theo product_id hoặc option data
            $pivotOption = json_decode($filteredProduct->pivot->option ?? '{}', true);
            $filteredSequenceIds = [];
            
            // Nếu có oligo_ids trong option, sử dụng chúng
            if (isset($pivotOption['oligo_ids']) && is_array($pivotOption['oligo_ids'])) {
                $filteredSequenceIds = $pivotOption['oligo_ids'];
            }
            // Nếu có oligo_sequence_id trong option, sử dụng nó
            elseif (isset($pivotOption['oligo_sequence_id'])) {
                $filteredSequenceIds = [$pivotOption['oligo_sequence_id']];
            }
            // Nếu có oligo_sequences trong option, lấy IDs từ đó
            elseif (isset($pivotOption['oligo_sequences']) && is_array($pivotOption['oligo_sequences'])) {
                $filteredSequenceIds = array_column($pivotOption['oligo_sequences'], 'id');
            }
            
            // Nếu tìm thấy sequence IDs từ option data, sử dụng chúng
            if (!empty($filteredSequenceIds)) {
                $query->whereIn('id', $filteredSequenceIds);
            } else {
                // Fallback: sử dụng product_id
                $productId = $filteredProduct->pivot->product_id ?? $filteredProduct->id ?? null;
                if ($productId) {
                    $query->where('product_id', $productId);
                } else {
                    Log::warning('No product_id or oligo_ids found for oligo export', [
                        'order_id' => $order->id,
                        'po_code' => $poCode
                    ]);
                    return null;
                }
            }
            
            $oligoSequences = $query->orderBy('id')->get();
            
            // Kiểm tra nếu không có dữ liệu để export
            if ($oligoSequences->isEmpty()) {
                Log::warning('No oligo sequences found for PO code', [
                    'order_id' => $order->id,
                    'po_code' => $poCode
                ]);
                return null;
            }
            
            // Gọi hàm từ OligoController
            return \App\Http\Controllers\Backend\OligoController::generateOligoExcelXlsxByPOCode($order, $poCode, $poIndex);
            
        } catch (\Exception $e) {
            Log::error('Failed to generate oligo Excel file by PO code', [
                'order_id' => $order->id ?? null,
                'po_code' => $poCode,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }
    
    /**
     * Lấy danh sách email CC dựa trên nhóm sản phẩm trong đơn hàng
     * @param \App\Models\Order $order
     * @return array
     */
    private function getOrderEmailCCByProductGroups($order){
        $ccEmails = [];
        
        // Lấy mapping email CC theo nhóm từ config
        $emailMapping = getSystemConfig('order_email_cc_by_group', config('apps.general.order_email_cc_by_group', []));
        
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
        
        // Lọc và validate email
        $ccEmails = array_filter($ccEmails, function($email) {
            return !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL);
        });
        
        return array_unique(array_values($ccEmails));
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
        
        // Debug: Log po_codes để kiểm tra
        Log::debug('getProductGroupsFromOrder - Order po_codes', [
            'order_id' => $order->id,
            'po_codes' => $poCodes,
            'po_codes_type' => gettype($poCodes),
            'po_codes_is_array' => is_array($poCodes),
            'po_codes_count' => is_array($poCodes) ? count($poCodes) : 0
        ]);
        
        // Cách 1: Lấy từ po_codes (ưu tiên)
        if ($poCodes && is_array($poCodes)) {
            Log::debug('getProductGroupsFromOrder - Processing po_codes array', [
                'order_id' => $order->id,
                'count' => count($poCodes)
            ]);
            
            foreach ($poCodes as $index => $poData) {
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
                    Log::debug('getProductGroupsFromOrder - Found group', [
                        'order_id' => $order->id,
                        'index' => $index,
                        'group' => $group,
                        'po_code' => $poData['po_code'] ?? 'N/A',
                        'product_type' => $poData['product_type'] ?? 'N/A'
                    ]);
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

    /**
     * Parse file Excel theo định dạng template-baogia.xlsx và trả về dữ liệu khách hàng + sản phẩm
     */
    public function parseBaoGiaExcel(Request $request)
    {
        $this->authorize('modules', 'order.index');

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:20480', // 20MB
        ]);

        try {
            $file = $request->file('file');
            $path = $file->getRealPath();

            if (!BaoGiaTemplateImportService::isBaoGiaFormat($path)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File không đúng định dạng template báo giá. Vui lòng sử dụng file template-baogia.xlsx.',
                ], 422);
            }

            $service = new BaoGiaTemplateImportService();
            $data = $service->parse($path);

            if (!empty($data['customer']) && is_array($data['customer'])) {
                $matched = CustomerImportMatcher::match($data['customer']);
                if ($matched) {
                    $data['customer']['customer_id'] = $matched->id;
                    $data['customer']['customer_code'] = $matched->code ?? '';
                    $data['customer']['matched_customer'] = CustomerImportMatcher::toSelectPayload($matched);
                }
            }

            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'Đọc dữ liệu thành công.',
            ]);
        } catch (\Exception $e) {
            Log::error('Parse bao gia excel failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi khi đọc file: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download file template-baogia.xlsx để nhập đơn hàng
     */
    public function downloadImportTemplate()
    {
        $templatePath = public_path('templates/template-baogia.xlsx');

        if (!file_exists($templatePath)) {
            Log::error('Template file not found: ' . $templatePath);
            return back()->with('error', __('messages.error.file_not_found'));
        }

        return response()->download($templatePath, 'template-baogia.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function tExcel(string $key, string $fallback = ''): string
    {
        $value = __('excel.' . $key);
        return $value === 'excel.' . $key ? $fallback : $value;
    }

    private static function tExcelStatic(string $key, string $fallback = ''): string
    {
        $value = __('excel.' . $key);
        return $value === 'excel.' . $key ? $fallback : $value;
    }

}

<?php

namespace App\Services;

use App\Services\Interfaces\OrderServiceInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface as OrderRepository;
use App\Repositories\Interfaces\ProductVariantRepositoryInterface  as ProductVariantRepository;
use App\Repositories\Interfaces\ProductRepositoryInterface  as ProductRepository;
use App\Services\OrderNotificationService;
use App\Services\AccumulatedFundService;
use App\Services\PromotionalAccountService;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Province;
use App\Models\Ward;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use App\Models\OrderProductFile;
use App\Support\BookingRevenueCalculator;

/**
 * Class CustomerService
 * @package App\Services
 */
class OrderService extends BaseService implements OrderServiceInterface 
{
    protected $orderRepository;
    protected $productVariantRepository;
    protected $productRepository;
    protected $orderNotificationService;
    protected $accumulatedFundService;
    protected $promotionalAccountService;
    

    public function __construct(
        OrderRepository $orderRepository,
        ProductVariantRepository $productVariantRepository,
        ProductRepository $productRepository,
        OrderNotificationService $orderNotificationService,
        AccumulatedFundService $accumulatedFundService,
        PromotionalAccountService $promotionalAccountService,
    ){
        $this->orderRepository = $orderRepository;
        $this->productVariantRepository = $productVariantRepository;
        $this->productRepository = $productRepository;
        $this->orderNotificationService = $orderNotificationService;
        $this->accumulatedFundService = $accumulatedFundService;
        $this->promotionalAccountService = $promotionalAccountService;
    }

    

    public function paginate($request){
        $condition['keyword'] = !empty($request->input('keyword')) ? trim($request->input('keyword')) : '';
        $condition['publish'] = $request->integer('publish');
        foreach(__('cart') as $key => $val){
            $condition['dropdown'][$key] = $request->string($key);
        }
        $condition['created_at'] = $request->input('created_at');
        $condition['branch'] = $request->input('branch');

        // Thêm các trường tìm kiếm theo cột
        $condition['column_search'] = [
            'code' => !empty($request->input('search_code')) ? trim($request->input('search_code')) : '',
            'fullname' => !empty($request->input('search_fullname')) ? trim($request->input('search_fullname')) : '',
            'phone' => !empty($request->input('search_phone')) ? trim($request->input('search_phone')) : '',
            'email' => !empty($request->input('search_email')) ? trim($request->input('search_email')) : '',
            'po_code' => !empty($request->input('search_po_code')) ? trim($request->input('search_po_code')) : '',
            'tracking_code' => !empty($request->input('search_tracking_code')) ? trim($request->input('search_tracking_code')) : '',
            'company' => !empty($request->input('search_company')) ? trim($request->input('search_company')) : '',
            'tax_code' => !empty($request->input('search_tax_code')) ? trim($request->input('search_tax_code')) : '',
        ];


        $perPage = $request->integer('perpage');
        $orders = $this->orderRepository->pagination(
            $this->paginateSelect(),
            $condition,
            $perPage,
            ['path' => '/admin/order/index'],
            ['id', 'desc'],
            [],
            ['customer', 'distribution'], // Load customer và Vùng KV
        );

        return $orders;
    }

    public function createOrder($request){
        DB::beginTransaction();
        try{
            $manualProducts = $this->normalizeManualProducts($request);
            if ($manualProducts->isEmpty()) {
                throw new \Exception('Danh sách sản phẩm không hợp lệ.');
            }

            $customerId = $request->input('customer_id');
            // Nếu không chọn khách từ dropdown nhưng có SĐT/email trùng khách trong hệ thống → gán customer_id để PO code dùng đúng mã KH
            if (empty($customerId)) {
                $resolvedId = $this->resolveCustomerIdFromManualOrderRequest($request);
                if ($resolvedId !== null) {
                    $customerId = $resolvedId;
                    Log::info('Manual order: resolved customer_id from phone/email', ['customer_id' => $customerId]);
                }
            }
            $cartSnapshot = $this->buildCartSnapshot($manualProducts);
            $discount = (float) data_get($request->input('promotion', []), 'discount', 0);
            if ($discount < 0) {
                $discount = 0;
            }

            $deliveryType = $request->input('delivery_type', 'standard');
            $provinceId = $request->input('shipping_province_id') ?? $request->input('province_id');
            
            $computedGross = (float) $cartSnapshot['cartTotal'];
            // ✅ Giống JS đơn tay: giảm giá tính trên tổng chưa VAT, rồi cộng lại VAT theo tỷ lệ từng dòng
            $cartTotalAfterDiscount = $this->computeManualOrderTotalAfterDiscount($manualProducts, $discount);
            $cartSnapshot['cartSubtotal'] = (int) round($computedGross);
            $cartSnapshot['cartTotal'] = (int) round(max($cartTotalAfterDiscount, 0));
            
            // Kiểm tra nếu có nhập phí vận chuyển thủ công
            $customShipping = $request->input('custom_shipping');
            if ($customShipping !== null && $customShipping !== '') {
                $shippingFee = (float) $customShipping;
                $shippingFee = max($shippingFee, 0);
            } else {
                // ✅ Tính phí ship dựa vào subtotal sau giảm giá
                $shippingFee = $this->calculateShippingFee($deliveryType, $cartSnapshot['cartTotal'], 0, $provinceId);
            }
            
            // ✅ Giá sản phẩm đã bao gồm VAT, không cần tính VAT thêm
            $vatAmount = 0;
            $avgVatRate = 0;
            
            $totalAmount = $this->calculateTotalAmount($cartSnapshot['cartTotal'], 0, $shippingFee, 0);

        $payload = [
            'code' => 0, // Giá trị tạm thời, sẽ được update = ID ngay sau khi tạo order
            'fullname' => $request->input('fullname'),
            'phone' => $request->input('phone'),
            'email' => $request->input('email'),
            'company' => $request->input('company'),
            'customer_type' => $request->input('customer_type', 'personal'),
            'province_id' => $request->input('province_id'),
            // district_id đã được drop khỏi bảng orders, không còn lưu nữa
            'ward_id' => $request->input('ward_id'),
            'address' => $request->input('address'),
            'description' => $request->input('description'),
            'customer_id' => $customerId,
            'method' => $request->input('method', 'debt'),
            'delivery_type' => $deliveryType,
            'shipping' => $shippingFee,
            'cart' => $cartSnapshot,
            'promotion' => [
                'discount' => $discount,
                'discount_percent' => (float) data_get($request->input('promotion', []), 'discount_percent', 0),
            ],
            'vat_amount' => $vatAmount,
            'vat_rate' => $avgVatRate,
            'confirm' => 'pending',
            'delivery' => 'pending',
            'payment' => 'unpaid',
        ];

        $this->applyVatData($payload, $request);
        $payload['notes'] = $this->buildManualOrderNotes($request, $payload);

            $paymentMeta = $this->resolvePaymentMeta(
                $request,
                $payload,
                $totalAmount,
                $customerId
            );

            $payload = $paymentMeta['payload'];

        $order = $this->orderRepository->create($payload);
        
        if($order->id > 0){
            // ✅ Sử dụng ID làm code thay vì generateNextOrderCode()
            try {
                $orderCode = $order->id; // Sử dụng ID thay vì generateNextOrderCode()
                $this->orderRepository->update($order->id, ['code' => $orderCode]);
                $order->code = $orderCode;
            } catch (\Exception $e) {
                // Nếu có lỗi khi update code, log và sử dụng ID làm code
                Log::error('Failed to update order code: ' . $e->getMessage(), [
                    'order_id' => $order->id,
                    'trace' => $e->getTraceAsString()
                ]);
                // Sử dụng ID làm code
                $order->code = $order->id;
            }

            // Khách mới không có trong hệ thống → tự động tạo tài khoản và gắn vào đơn
            if (empty($customerId)) {
                $newCustomer = $this->createCustomerFromManualOrderRequest($request);
                if ($newCustomer) {
                    $customerId = $newCustomer->id;
                    $this->orderRepository->update($order->id, ['customer_id' => $customerId]);
                    $order->customer_id = $customerId;
                }
            }
            
                $this->attachManualProducts($order, $manualProducts);

                // Tạo PO codes
                try {
                    $poPayload = $this->buildPoCodesPayload($manualProducts, $customerId);
                    if (!empty($poPayload)) {
                        $this->orderRepository->update($order->id, $poPayload);
                        $order->po_codes = $poPayload['po_codes'] ?? null;
                        $order->po_code = $poPayload['po_code'] ?? null;
                    }
                } catch (\Exception $poEx) {
                    Log::error('Failed to generate PO codes for order', [
                        'order_id' => $order->id,
                        'error' => $poEx->getMessage()
                    ]);
                    // Không throw exception để không ảnh hưởng đến việc tạo đơn hàng
                    // PO codes có thể được tạo sau
                }

                $order->refresh();
                $order->load('products');

                // Xử lý cộng tiền vào quỹ tích lũy nếu có
                $accumulatedFundAmount = $request->input('accumulated_fund_amount');
                if (!empty($accumulatedFundAmount) && $accumulatedFundAmount > 0 && $order->customer_id) {
                    try {
                        $currentUser = currentAdminUser();
                        $adminId = $currentUser ? $currentUser->id : 1;
                        $note = 'Cộng tiền từ form tạo đơn hàng #' . $order->code;
                        
                        $result = app(\App\Services\AccumulatedFundService::class)->adjustBalance(
                            $order->customer_id,
                            $accumulatedFundAmount,
                            'add',
                            $adminId,
                            $note
                        );
                        
                        if (!$result['success']) {
                            Log::error('Failed to add accumulated fund balance from order creation', [
                                'order_id' => $order->id,
                                'customer_id' => $order->customer_id,
                                'amount' => $accumulatedFundAmount,
                                'error' => $result['message'] ?? 'Unknown error'
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::error('Exception while adding accumulated fund balance from order creation', [
                            'order_id' => $order->id,
                            'customer_id' => $order->customer_id,
                            'amount' => $accumulatedFundAmount,
                            'error' => $e->getMessage()
                        ]);
                        // Không throw exception để không ảnh hưởng đến việc tạo đơn hàng
                    }
                }

                if ($order->customer_id) {
                    $this->orderNotificationService->notifyOrderCreated($order);
                }

                $this->handlePostCreationPayments(
                    $order,
                    $paymentMeta['accumulated_fund_amount'] ?? null,
                    $paymentMeta['promotional_account_amount'] ?? null
                );

                // Tạo production records (nếu cần)
                if ($paymentMeta['should_create_production'] ?? true) {
                    try {
                        Log::info('Attempting to create production records for new order', [
                            'order_id' => $order->id,
                            'order_code' => $order->code,
                            'should_create_production' => $paymentMeta['should_create_production'] ?? true
                        ]);
                        $this->createProductionRecordsForOrder($order);
                        Log::info('Production records creation completed successfully', [
                            'order_id' => $order->id
                        ]);
                    } catch (\Exception $prodEx) {
                        Log::error('Failed to create production records for order', [
                            'order_id' => $order->id,
                            'error' => $prodEx->getMessage(),
                            'trace' => $prodEx->getTraceAsString()
                        ]);
                        // Không throw exception để không ảnh hưởng đến việc tạo đơn hàng
                        // Production records có thể được tạo sau khi admin xác nhận đơn hàng
                    }
                } else {
                    Log::info('Skipping production records creation (should_create_production = false)', [
                        'order_id' => $order->id,
                        'payment_method' => $order->method ?? $request->input('method', 'unknown')
                    ]);
                }
            }

            DB::commit();
            return $order;
        }catch(\Exception $e ){
            DB::rollBack();
            Log::error('Create order failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    protected function normalizeManualProducts($request): Collection
    {
        $products = $request->input('products', []);

        return collect($products)->map(function($productData, $index) use ($request){
            $productId = (int) ($productData['id'] ?? 0);
            $isFreeProduct = ($productId === 0) || !empty($productData['is_free']);
            
            // Xử lý sản phẩm tự do
            if ($isFreeProduct) {
                $name = trim($productData['name'] ?? '');
                if (empty($name)) {
                    throw new \Exception('Vui lòng nhập tên cho sản phẩm tự do');
                }
                
                $qty = max((int) ($productData['qty'] ?? 1), 1);
                $price = max((float) ($productData['price'] ?? 0), 0); // Giá chưa VAT
                $vatRate = (float) ($productData['vat_rate'] ?? 10); // VAT rate từ form
                $manualPoCode = trim((string)($productData['po_code'] ?? ''));
                $manualPoCode = $manualPoCode !== '' ? $manualPoCode : null;
                
                // Lấy hoặc tạo Product "Sản phẩm tự do"
                $freeProduct = $this->getOrCreateFreeProduct();
                
                // ✅ FIX: Chỉ lấy product_catalogue_id từ request, không fallback sang freeProduct
                // Nếu không chọn nhóm sản phẩm trong form, product_catalogue_id sẽ là null
                // → Mã PO sẽ không có prefix (chỉ là PO#...)
                $productCatalogueId = !empty($productData['product_catalogue_id']) ? (int)$productData['product_catalogue_id'] : null;
                
                // ✅ Tự động xác định product_type từ product_catalogue_id hoặc manual PO code
                $productType = null;
                if ($productCatalogueId) {
                    // Xác định từ catalogue_id
                    if (function_exists('getPOPrefixFromCatalogueId')) {
                        $prefix = getPOPrefixFromCatalogueId($productCatalogueId);
                        if ($prefix) {
                            $productType = strtolower($prefix);
                        }
                    }
                }
                
                // Fallback: Xác định từ manual PO code (IST-PO#, OLI-PO#, etc)
                if (!$productType && $manualPoCode) {
                    if (preg_match('/^(IST|OLI|BIO|GEN|SER)-PO#/i', $manualPoCode, $matches)) {
                        $productType = strtolower($matches[1]);
                    }
                }
                
                $options = [
                    'product_type' => $productType,
                    'manual_order' => true,
                    'manual_price' => true,
                    'is_free_product' => true,
                ];

                if ($manualPoCode) {
                    $options['manual_po_code'] = $manualPoCode;
                }

                // ✅ Option từ form (oligo_sequences, gblock_items) - import sản phẩm tự do
                $optionInput = $productData['option'] ?? null;
                if ($optionInput) {
                    $decoded = is_string($optionInput) ? json_decode($optionInput, true) : $optionInput;
                    if (is_array($decoded)) {
                        if (!empty($decoded['oligo_sequences'])) {
                            $options['oligo_sequences'] = $decoded['oligo_sequences'];
                            $options['product_type'] = $decoded['product_type'] ?? $options['product_type'] ?? 'oli';
                        }
                        if (!empty($decoded['gblock_items'])) {
                            $options['gblock_items'] = $decoded['gblock_items'];
                            $options['product_type'] = $decoded['product_type'] ?? $options['product_type'] ?? 'ser';
                        }
                    }
                }
                if (!empty(trim((string)($productData['mo_ta'] ?? '')))) {
                    $options['mo_ta'] = trim((string)$productData['mo_ta']);
                }
                
            // Lưu nhiều ảnh sản phẩm (nếu có) để xử lý sau khi tạo order_product
            $imageFiles = $request->file("products.$index.image");
            if ($imageFiles) {
                $imageFiles = is_array($imageFiles) ? $imageFiles : [$imageFiles];
                $options['_pending_image_files'] = [];
                foreach ($imageFiles as $file) {
                    if ($file && $file->isValid()) {
                        $options['_pending_image_files'][] = ['file' => $file, 'index' => $index];
                    }
                }
                if (empty($options['_pending_image_files'])) {
                    unset($options['_pending_image_files']);
                }
            }

                $detailPreVat = $this->sumManualOrderDetailPreVat($options);
                if ($detailPreVat > 0) {
                    $price = $detailPreVat / max($qty, 1);
                }

                // Tính giá có VAT để lưu vào order_product
                $priceWithVat = $price * (1 + $vatRate / 100);
                
                return [
                    'id' => $freeProduct->id,
                    'name' => $name,
                    'qty' => $qty,
                    'price' => $priceWithVat, // Lưu giá có VAT
                    'price_original' => $price, // Giá chưa VAT
                    'vat_rate' => $vatRate, // Lưu VAT rate để snapshot
                    'product_catalogue_id' => $productCatalogueId,
                    'product_type' => $productType,
                    'existing_po_code' => $manualPoCode,
                    'options' => $options,
                ];
            }
            
            // Xử lý sản phẩm thường
            $product = Product::find($productId);
            if (!$product) {
                throw new \Exception('Không tìm thấy sản phẩm với ID: ' . $productId);
            }

            $name = $productData['name'] ?? $product->name;
            $qty = max((int) ($productData['qty'] ?? 1), 1);
            $price = max((float) ($productData['price'] ?? 0), 0); // Giá chưa VAT
            // Lấy VAT rate từ form, nếu không có thì lấy từ product, fallback về 10
            $vatRate = (float) ($productData['vat_rate'] ?? $product->vat_rate ?? 10);
            $productType = $this->determineProductType($product, $name);
            $manualPoCode = trim((string)($productData['po_code'] ?? ''));
            $manualPoCode = $manualPoCode !== '' ? $manualPoCode : null;
            // ✅ FIX: Chỉ lấy product_catalogue_id từ request, không fallback sang product
            // Nếu không chọn nhóm sản phẩm trong form, product_catalogue_id sẽ là null
            // → Mã PO sẽ không có prefix (chỉ là PO#...)
            $productCatalogueId = !empty($productData['product_catalogue_id']) ? (int)$productData['product_catalogue_id'] : null;
            $options = [
                'product_type' => $productType,
                'manual_order' => true,
                'manual_price' => true,
            ];

            if ($manualPoCode) {
                $options['manual_po_code'] = $manualPoCode;
            }
            
            // ✅ Xử lý selected_variants cho đơn tay
            $selectedVariants = $productData['selected_variants'] ?? null;
            if ($selectedVariants && is_array($selectedVariants) && count($selectedVariants) > 0) {
                // Tính tổng giá từ các variants được chọn
                $totalVariantPrice = 0;
                $variantUuids = [];
                
                foreach ($selectedVariants as $variant) {
                    $variantPrice = (float)($variant['price'] ?? 0);
                    $totalVariantPrice += $variantPrice;
                    
                    // Lưu UUID để có thể filter sau này
                    if (!empty($variant['uuid'])) {
                        $variantUuids[] = $variant['uuid'];
                    }
                }
                
                // Nếu có variants, sử dụng tổng giá từ variants
                if ($totalVariantPrice > 0) {
                    $price = $totalVariantPrice; // Giá đã bao gồm VAT từ variants
                }
                
                // Lưu selected_variants vào options
                $options['multiple_variants'] = true;
                $options['selected_variants'] = $selectedVariants;
                $options['variant_uuids'] = $variantUuids;
            }

            // ✅ Option từ form (oligo_sequences, gblock_items) - import + thêm/sửa/xóa trong bảng chi tiết
            $optionInput = $productData['option'] ?? null;
            if ($optionInput) {
                $decoded = is_string($optionInput) ? json_decode($optionInput, true) : $optionInput;
                if (is_array($decoded)) {
                    if (!empty($decoded['oligo_sequences'])) {
                        $options['oligo_sequences'] = $decoded['oligo_sequences'];
                        $options['product_type'] = $decoded['product_type'] ?? 'oli';
                    }
                    if (!empty($decoded['gblock_items'])) {
                        $options['gblock_items'] = $decoded['gblock_items'];
                        $options['product_type'] = $decoded['product_type'] ?? 'ser';
                    }
                }
            }
            if (!empty(trim((string)($productData['mo_ta'] ?? '')))) {
                $options['mo_ta'] = trim((string)$productData['mo_ta']);
            }

            // Lưu nhiều ảnh sản phẩm (nếu có) để xử lý sau khi tạo order_product
            $imageFiles = $request->file("products.$index.image");
            if ($imageFiles) {
                $imageFiles = is_array($imageFiles) ? $imageFiles : [$imageFiles];
                $options['_pending_image_files'] = [];
                foreach ($imageFiles as $file) {
                    if ($file && $file->isValid()) {
                        $options['_pending_image_files'][] = ['file' => $file, 'index' => $index];
                    }
                }
                if (empty($options['_pending_image_files'])) {
                    unset($options['_pending_image_files']);
                }
            }

            if (empty($options['multiple_variants'] ?? false)) {
                $detailPreVat = $this->sumManualOrderDetailPreVat($options);
                if ($detailPreVat > 0) {
                    $price = $detailPreVat / max($qty, 1);
                }
            }

            // Tính giá có VAT để lưu vào order_product
            // Nếu đã có giá từ variants (đã bao gồm VAT), không tính lại
            $priceWithVat = $price;
            if (!isset($options['multiple_variants']) || !$options['multiple_variants']) {
                $priceWithVat = $price * (1 + $vatRate / 100);
            }
            
            return [
                'id' => $productId,
                'name' => $name,
                'qty' => $qty,
                'price' => $priceWithVat, // Lưu giá có VAT
                'price_original' => $price, // Giá chưa VAT (hoặc giá từ variants nếu có)
                'vat_rate' => $vatRate, // Lưu VAT rate để snapshot
                'product_catalogue_id' => $productCatalogueId,
                'product_type' => $productType,
                'existing_po_code' => $manualPoCode,
                'options' => $options,
            ];
        });
    }

    /**
     * Lấy hoặc tạo Product "Sản phẩm tự do" để dùng cho các sản phẩm tự do
     */
    protected function getOrCreateFreeProduct(): Product
    {
        // Tìm Product có code = 'FREE_PRODUCT' hoặc tên chứa "Sản phẩm tự do"
        // ✅ FIX: Sử dụng DB::table để tránh ambiguous column name
        $freeProduct = Product::where('code', 'FREE_PRODUCT')->first();
        
        if (!$freeProduct) {
            // Tìm bằng tên trong product_language table
            $productId = DB::table('product_language')
                ->where('name', 'like', '%Sản phẩm tự do%')
                ->where('language_id', 1) // Tiếng Việt
                ->value('product_id');
            
            if ($productId) {
                $freeProduct = Product::find($productId);
            }
        }

        if (!$freeProduct) {
            // Tạo Product mới nếu chưa có
            $freeProduct = Product::create([
                'product_catalogue_id' => 0,
                'publish' => 0, // Không publish để không hiển thị ở frontend
                'follow' => 0,
                'order' => 0,
                'user_id' => 1,
                'price' => 0,
            ]);

            // Tạo language record cho Product
            $languageId = 1; // Tiếng Việt
            DB::table('product_language')->insert([
                'product_id' => $freeProduct->id,
                'language_id' => $languageId,
                'name' => 'Sản phẩm tự do',
                'canonical' => 'san-pham-tu-do',
                'url' => 'san-pham-tu-do',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $freeProduct;
    }

    /**
     * Lưu file Oligo Sequence một cách an toàn
     * 
     * @param UploadedFile $file
     * @return string File path trong storage
     * @throws \Exception Nếu không thể lưu file
     */
    protected function storeOligoSequenceFile(UploadedFile $file): string
    {
        try {
            // 1. Kiểm tra file hợp lệ
            if (!$file->isValid()) {
                throw new \Exception("File upload không hợp lệ: " . $file->getErrorMessage());
            }
            
            // 2. Tạo thư mục theo năm/tháng
            $directory = 'manual-orders/oligo-sequences/' . now()->format('Y/m');
            
            // 3. Đảm bảo thư mục tồn tại
            if (!Storage::disk('public')->exists($directory)) {
                Storage::disk('public')->makeDirectory($directory, 0755, true);
            }
            
            // 4. Tạo tên file unique
            $extension = $file->getClientOriginalExtension();
            $uniqueFileName = Str::random(40) . '.' . $extension;
            
            // 5. Lưu file
            $storedPath = $file->storeAs($directory, $uniqueFileName, 'public');
            
            if (!$storedPath) {
                throw new \Exception("Không thể lưu file {$file->getClientOriginalName()}");
            }
            
            // 6. Verify file đã được lưu
            if (!Storage::disk('public')->exists($storedPath)) {
                throw new \Exception("File đã lưu nhưng không tìm thấy: {$storedPath}");
            }
            
            return $storedPath;
            
        } catch (\Exception $e) {
            Log::error('Failed to store Oligo Sequence file', [
                'error' => $e->getMessage(),
                'file_name' => $file->getClientOriginalName()
            ]);
            throw $e;
        }
    }
    
    /**
     * Lưu file Excel một cách an toàn với đầy đủ validation và error handling
     * 
     * @param UploadedFile $file
     * @return string File path trong storage
     * @throws \Exception Nếu không thể lưu file
     */
    protected function storeExcelFile(UploadedFile $file): string
    {
        try {
            // 1. Kiểm tra file hợp lệ
            if (!$file->isValid()) {
                throw new \Exception("File upload không hợp lệ: " . $file->getErrorMessage());
            }
            
            // 2. Tạo thư mục theo năm/tháng
            $directory = 'manual-orders/excel-files/' . now()->format('Y/m');
            $fullPath = storage_path('app/public/' . $directory);
            
            // 3. Đảm bảo thư mục tồn tại
            if (!Storage::disk('public')->exists($directory)) {
                Storage::disk('public')->makeDirectory($directory, 0755, true);
                Log::info("Created directory for Excel files: {$directory}");
            }
            
            // 4. Tạo tên file unique để tránh ghi đè
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $fileName = pathinfo($originalName, PATHINFO_FILENAME);
            $uniqueFileName = Str::random(40) . '.' . $extension;
            
            // 5. Lưu file
            $storedPath = $file->storeAs($directory, $uniqueFileName, 'public');
            
            if (!$storedPath) {
                throw new \Exception("Không thể lưu file {$originalName}");
            }
            
            // 6. Verify file đã được lưu thành công
            if (!Storage::disk('public')->exists($storedPath)) {
                throw new \Exception("File đã lưu nhưng không tìm thấy trong storage: {$storedPath}");
            }
            
            // 7. Verify file size
            $savedSize = Storage::disk('public')->size($storedPath);
            if ($savedSize !== $file->getSize()) {
                // Xóa file không hoàn chỉnh
                Storage::disk('public')->delete($storedPath);
                throw new \Exception("File size không khớp. Expected: {$file->getSize()}, Got: {$savedSize}");
            }
            
            Log::info('Excel file stored successfully', [
                'original_name' => $originalName,
                'stored_path' => $storedPath,
                'size' => $savedSize,
                'mime_type' => $file->getMimeType()
            ]);
            
            return $storedPath;
            
        } catch (\Exception $e) {
            Log::error('Failed to store Excel file', [
                'error' => $e->getMessage(),
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Lưu file ảnh sản phẩm (JPEG, PNG, GIF, WebP).
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @return string
     */
    protected function storeImageFile(UploadedFile $file): string
    {
        if (!$file->isValid()) {
            throw new \Exception('File ảnh không hợp lệ: ' . $file->getErrorMessage());
        }
        $directory = 'manual-orders/images/' . now()->format('Y/m');
        if (!Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory, 0755, true);
        }
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $uniqueFileName = Str::random(40) . '.' . $extension;
        $storedPath = $file->storeAs($directory, $uniqueFileName, 'public');
        if (!$storedPath || !Storage::disk('public')->exists($storedPath)) {
            throw new \Exception('Không thể lưu file ảnh.');
        }
        return $storedPath;
    }

    protected function determineProductType(?Product $product, ?string $productName = null): string
    {
        if ($product && $product->product_catalogue_id) {
            if (function_exists('getPOPrefixFromCatalogueId')) {
                $prefix = getPOPrefixFromCatalogueId($product->product_catalogue_id);
                if ($prefix !== null && $prefix !== false && $prefix !== '') {
                    return strtolower($prefix);
                }
            }
        }

        if (!empty($productName) && function_exists('determineProductTypeFromName')) {
            return determineProductTypeFromName($productName);
        }

        return 'oligo';
    }

    protected function buildCartSnapshot(Collection $products): array
    {
        $cartTotal = $products->sum(function($product){
            return $product['qty'] * $product['price'];
        });

        return [
            'cartTotal' => $cartTotal,
            'cartSubtotal' => $cartTotal, // Tổng trước giảm giá
            'cartTotalItems' => $products->count(),
        ];
    }

    /**
     * Tổng tiền (chưa VAT) từ bảng chi tiết G-Block / Oligo — khớp với import Excel trên đơn tay.
     */
    protected function sumManualOrderDetailPreVat(array $options): float
    {
        $sum = 0.0;
        if (!empty($options['gblock_items']) && is_array($options['gblock_items'])) {
            foreach ($options['gblock_items'] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (isset($row['thanh_tien']) && $row['thanh_tien'] !== '' && is_numeric($row['thanh_tien'])) {
                    $sum += (float) $row['thanh_tien'];
                } else {
                    $sum += (float) ($row['don_gia'] ?? 0) * max(1, (int) ($row['sl'] ?? 1));
                }
            }
        }
        if (!empty($options['oligo_sequences']) && is_array($options['oligo_sequences'])) {
            foreach ($options['oligo_sequences'] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (isset($row['thanh_tien']) && $row['thanh_tien'] !== '' && is_numeric($row['thanh_tien'])) {
                    $sum += (float) $row['thanh_tien'];
                } else {
                    $sum += (float) ($row['don_gia'] ?? 0) * max(1, (int) ($row['sl'] ?? 1));
                }
            }
        }

        return $sum;
    }

    /**
     * Tổng tiền hàng sau giảm giá (đã VAT), khớp logic calculateOrderSummary trong order_create.js.
     */
    protected function computeManualOrderTotalAfterDiscount(Collection $products, float $discountPreVat): float
    {
        $discountPreVat = max(0, $discountPreVat);
        $stdLines = [];
        $totalStdPre = 0.0;
        $variantGross = 0.0;

        foreach ($products as $p) {
            if (!empty($p['options']['multiple_variants'] ?? false)) {
                $variantGross += (float) $p['qty'] * (float) $p['price'];

                continue;
            }
            $qty = max(1, (int) ($p['qty'] ?? 1));
            $pre = (float) ($p['price_original'] ?? 0);
            if ($pre <= 0 && !empty($p['price'])) {
                $vr = (float) ($p['vat_rate'] ?? 10);
                $pre = (float) $p['price'] / (1 + $vr / 100);
            }
            $linePre = $pre * $qty;
            $totalStdPre += $linePre;
            $stdLines[] = [
                'linePre' => $linePre,
                'vatRate' => (float) ($p['vat_rate'] ?? 10),
            ];
        }

        if ($totalStdPre < 0.00001 && $variantGross > 0) {
            return max(0, $variantGross - $discountPreVat);
        }

        $discountPreVat = min($discountPreVat, $totalStdPre);
        $afterStdPre = $totalStdPre - $discountPreVat;
        $vatSum = 0.0;
        if ($totalStdPre > 0.00001) {
            foreach ($stdLines as $L) {
                $ratio = $L['linePre'] / $totalStdPre;
                $afterLine = $L['linePre'] - $discountPreVat * $ratio;
                $vatSum += $afterLine * ($L['vatRate'] / 100);
            }
        }

        return $afterStdPre + $vatSum + $variantGross;
    }

    protected function calculateShippingFee(string $deliveryType, float $cartTotal, float $discount, ?string $provinceId = null): float
    {
        $freeThreshold = (int) getSystemConfig('shipping_free_threshold', env('SHIPPING_FREE_THRESHOLD', 0));
        $netSubtotal = max($cartTotal - $discount, 0);
        $qualifiesFree = ($freeThreshold > 0 && $netSubtotal >= $freeThreshold);

        return $this->calculateRegionalShippingFee($deliveryType, $provinceId, $qualifiesFree);
    }

    protected function calculateTotalAmount(float $cartTotal, float $discount, float $shippingFee, float $vatAmount = 0): float
    {
        // ✅ cartTotal đã là sau giảm giá, chỉ cần cộng VAT và shipping
        return max($cartTotal + $vatAmount + $shippingFee, 0);
    }

    /**
     * Tính phí ship theo vùng và loại giao hàng.
     * Quy tắc:
     * - Miền Bắc (01-18): thường 50k, hỏa tốc/lạnh 100k
     * - Miền Trung/Nam: thường 30k, hỏa tốc/lạnh 50k
     * - Áp dụng ngưỡng miễn phí nếu đủ điều kiện
     */
    private function calculateRegionalShippingFee(string $deliveryType, ?string $provinceId, bool $qualifiesFree): int
    {
        if ($qualifiesFree) {
            return 0;
        }

        $mienBac = ['01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18'];
        $provinceCode = $provinceId ? str_pad((string) $provinceId, 2, '0', STR_PAD_LEFT) : null;
        $isMienBac = $provinceCode && in_array($provinceCode, $mienBac, true);

        if ($isMienBac) {
            // Miền Bắc
            if ($deliveryType === 'express') {
                $fee = getSystemConfig('shipping_mien_bac_express', null);
                // Nếu chưa có cấu hình trong database, trả về 0 (không fallback về env)
                return $fee !== null ? (int) $fee : 0;
            }
            $fee = getSystemConfig('shipping_mien_bac_standard', null);
            return $fee !== null ? (int) $fee : 0;
        }

        // Miền Trung/Nam
        if ($deliveryType === 'express') {
            $fee = getSystemConfig('shipping_mien_trung_nam_express', null);
            return $fee !== null ? (int) $fee : 0;
        }
        $fee = getSystemConfig('shipping_mien_trung_nam_standard', null);
        return $fee !== null ? (int) $fee : 0;
    }

    protected function buildManualOrderNotes($request, array $payload): array
    {
        $notes = [
            'manual_order' => true,
        ];

        $billingProvinceName = $this->getProvinceName($payload['province_id']);
        $billingWardName = $this->getWardName($payload['ward_id']);

        if ($request->boolean('different_shipping_address')) {
            $notes['different_shipping_address'] = true;
            $notes['payment_info'] = [
                'fullname' => $payload['fullname'],
                'phone' => $payload['phone'],
                'email' => $payload['email'],
                'address' => $payload['address'],
                'company' => $payload['company'],
                'province_id' => $payload['province_id'],
                'province_name' => $billingProvinceName,
                'ward_id' => $payload['ward_id'],
                'ward_name' => $billingWardName,
            ];

            $notes['shipping_info'] = [
                'fullname' => $request->input('shipping_fullname'),
                'phone' => $request->input('shipping_phone'),
                'email' => $request->input('shipping_email'),
                'address' => $request->input('shipping_address'),
                'company' => $request->input('shipping_company'),
                'province_id' => $request->input('shipping_province_id'),
                'province_name' => $this->getProvinceName($request->input('shipping_province_id')),
                'ward_id' => $request->input('shipping_ward_id'),
                'ward_name' => $this->getWardName($request->input('shipping_ward_id')),
            ];
                } else {
            $notes['different_shipping_address'] = false;
            $notes['province_name'] = $billingProvinceName;
            $notes['ward_id'] = $payload['ward_id'];
            $notes['ward_name'] = $billingWardName;
        }

        if ($request->input('distribution_id')) {
            $notes['distribution_id'] = (int) $request->input('distribution_id');
        } elseif (!empty($payload['province_id'])) {
            // Fallback theo tỉnh để generated column distribution_id_virtual luôn có dữ liệu.
            $distributionId = $this->determineBranch((object) ['province_id' => $payload['province_id']], null);
            if ($distributionId) {
                $notes['distribution_id'] = (int) $distributionId;
            }
        }

        if (function_exists('currentAdminUser') && currentAdminUser()) {
            $admin = currentAdminUser();
            $notes['manual_created_by'] = [
                'id' => $admin->id,
                'name' => $admin->name,
            ];
        }

        return $notes;
    }

    protected function applyVatData(array &$payload, $request): void
    {
        // ✅ FIX: Đọc giá trị thực tế từ input (0 hoặc 1), đảm bảo xử lý đúng cả '0', '1', 0, 1
        $vatInvoiceValue = $request->input('vat_invoice');
        $vatInvoice = ($vatInvoiceValue === '1' || $vatInvoiceValue === 1) ? 1 : 0;
        $payload['vat_invoice'] = $vatInvoice;

        if ($vatInvoice) {
            $payload['tax_company_name'] = $request->input('tax_company_name');
            $payload['tax_code'] = $request->input('tax_code');
            $payload['tax_address'] = $request->input('tax_address');
            $payload['vat_invoice_deadline'] = now()->addDays(25);
                } else {
            $payload['tax_company_name'] = null;
            $payload['tax_code'] = null;
            $payload['tax_address'] = null;
            $payload['vat_invoice_deadline'] = null;
        }
    }

    protected function resolvePaymentMeta($request, array $payload, float $totalAmount, ?int $customerId): array
    {
        $method = $request->input('method', 'debt');
        $shouldCreateProduction = true;
        $accumulatedFundAmount = null;
        $promotionalAccountAmount = null;

        switch ($method) {
            case 'online':
                $payload['payment'] = 'unpaid';
                $shouldCreateProduction = false;
                break;
            case 'debt':
                if (!$customerId) {
                    // Nếu không có customer_id, tự động chuyển sang phương thức "online"
                    // vì đơn công nợ cần có khách hàng đã được phân nhóm
                    $payload['method'] = 'online';
                    $payload['payment'] = 'unpaid';
                    $shouldCreateProduction = false;
                    Log::info('Order method changed from debt to online due to missing customer_id', [
                        'customer_id' => $customerId,
                        'original_method' => $method
                    ]);
                    break;
                }
                $customer = Customer::with('customer_catalogues')->find($customerId);
                if (!$customer || !$customer->customer_catalogues) {
                    throw new \Exception('Khách hàng chưa được phân nhóm nên không thể sử dụng công nợ.');
                }
                $debtDays = (int) ($customer->customer_catalogues->debt_payment_days ?? 0);
                if ($debtDays <= 0) {
                    throw new \Exception('Nhóm khách hàng không được sử dụng hình thức công nợ.');
                }
                $payload['payment'] = 'debt';
                $payload['debt_payment_deadline'] = now()->addDays($debtDays);
                break;
            case 'accumulated_fund':
                if (!$customerId) {
                    throw new \Exception(__('messages.error.accumulated_fund_must_login'));
                }
                $payload['payment'] = 'fund';
                $accumulatedFundAmount = $totalAmount;
                break;
            case 'promotional_account':
                if (!$customerId) {
                    throw new \Exception(__('messages.error.promotional_account_must_login'));
                }
                $payload['payment'] = 'promotional';
                // Không xuất VAT với TK khuyến mãi
                $payload['vat_invoice'] = 0;
                $payload['vat_invoice_deadline'] = null;
                $payload['tax_company_name'] = null;
                $payload['tax_code'] = null;
                $payload['tax_address'] = null;
                $promotionalAccountAmount = $totalAmount;
                break;
            case 'internal':
                if (!$customerId) {
                    throw new \Exception('Khách hàng chưa được phân nhóm nên không thể sử dụng thanh toán nội bộ.');
                }
                $customer = Customer::with('customer_catalogues')->find($customerId);
                if (!$customer || !$customer->customer_catalogues) {
                    throw new \Exception('Khách hàng chưa được phân nhóm nên không thể sử dụng thanh toán nội bộ.');
                }
                $isInternalGroup = stripos($customer->customer_catalogues->name, 'TK Nội Bộ') !== false || stripos($customer->customer_catalogues->name, 'nội bộ') !== false;
                if (!$isInternalGroup) {
                    throw new \Exception('Nhóm khách hàng không được sử dụng hình thức thanh toán nội bộ.');
                }
                $debtDays = (int) ($customer->customer_catalogues->debt_payment_days ?? 0);
                $payload['payment'] = 'internal';
                $payload['debt_payment_deadline'] = $debtDays > 0 ? now()->addDays($debtDays) : null;
                break;
            default:
                $payload['payment'] = 'unpaid';
                break;
        }

        return [
            'payload' => $payload,
            'should_create_production' => $shouldCreateProduction,
            'accumulated_fund_amount' => $accumulatedFundAmount,
            'promotional_account_amount' => $promotionalAccountAmount,
        ];
    }

    protected function attachManualProducts($order, Collection $products): void
    {
        $pendingFiles = []; // Lưu các file cần upload sau khi insert
        
        // ✅ FIX: Sử dụng insert trực tiếp thay vì sync() để tránh mất products khi có cùng product_id
        // sync() sẽ chỉ giữ lại 1 record nếu có nhiều products cùng product_id
        DB::table('order_product')->where('order_id', $order->id)->delete();
        
        foreach ($products as $index => $product) {
            // Thêm product_catalogue_id vào options nếu có
            $options = $product['options'] ?? [];
            if (!empty($product['product_catalogue_id'])) {
                $options['product_catalogue_id'] = $product['product_catalogue_id'];
            }
            // Lưu VAT rate vào options để snapshot
            if (isset($product['vat_rate'])) {
                $options['vat_rate'] = $product['vat_rate'];
            }
            
            // Lưu pending file (nhiều ảnh hoặc excel) để xử lý sau
            $pendingItems = [];
            if (!empty($options['_pending_image_files']) && is_array($options['_pending_image_files'])) {
                foreach ($options['_pending_image_files'] as $item) {
                    $pendingItems[] = array_merge($item, ['_file_type' => 'image']);
                }
                unset($options['_pending_image_files']);
            } elseif (isset($options['_pending_image_file'])) {
                $pendingItems[] = array_merge($options['_pending_image_file'], ['_file_type' => 'image']);
                unset($options['_pending_image_file']);
            } elseif (isset($options['_pending_excel_file'])) {
                $pendingItems[] = array_merge($options['_pending_excel_file'], ['_file_type' => 'excel']);
                unset($options['_pending_excel_file']);
            }
            
            // Lấy variant UUID từ options
            $variantUuid = null;
            
            // Trường hợp 1: Multiple variants - lưu danh sách UUIDs dạng JSON
            if (isset($options['multiple_variants']) && $options['multiple_variants'] && isset($options['variant_uuids'])) {
                // Lưu danh sách UUIDs dạng JSON vào cột uuid (tạm thời)
                // Hoặc có thể lưu vào options và để uuid = null
                $variantUuid = null; // UUID để null vì có nhiều variants
                
                // Đảm bảo selected_variants được lưu đầy đủ trong options
                if (isset($options['selected_variants'])) {
                    // Giữ nguyên selected_variants trong options
                }
            } 
            // Trường hợp 2: Single variant
            elseif (isset($options['variant_uuid']) && !empty($options['variant_uuid'])) {
                $variantUuid = $options['variant_uuid'];
            }
            
            // Insert trực tiếp vào order_product table
            $orderProductId = DB::table('order_product')->insertGetId([
                'order_id' => $order->id,
                'product_id' => $product['id'],
                'name' => $product['name'],
                'qty' => $product['qty'],
                'price' => $product['price'],
                'priceOriginal' => $product['price_original'],
                'uuid' => $variantUuid, // null cho multiple variants, có giá trị cho single variant
                'option' => json_encode($options), // Lưu toàn bộ thông tin variants trong options
            ]);
            
            // Lưu danh sách pending file với order_product_id để xử lý sau
            if (!empty($pendingItems)) {
                $pendingFiles[$orderProductId] = $pendingItems;
            }
        }
        
        // Refresh relationship để có dữ liệu mới
        $order->load('products');
        
        // Upload files và lưu vào bảng order_product_files với transaction
        if (!empty($pendingFiles)) {
            foreach ($pendingFiles as $orderProductId => $items) {
                foreach ($items as $fileData) {
                // Sử dụng nested transaction cho từng file
                DB::beginTransaction();
                $storedPath = null;
                
                try {
                    // Tìm order_product record bằng order_product_id (đã có sẵn)
                    $orderProduct = DB::table('order_product')
                        ->where('id', $orderProductId)
                        ->where('order_id', $order->id)
                        ->first();
                    
                    if (!$orderProduct) {
                        throw new \Exception("Order product not found for order_product_id: {$orderProductId}");
                    }
                    
                    // Upload file trước (sẽ throw exception nếu thất bại)
                    $file = $fileData['file'];
                    $fileType = $fileData['_file_type'] ?? 'excel';
                    $storedPath = $fileType === 'image'
                        ? $this->storeImageFile($file)
                        : $this->storeExcelFile($file);
                    
                    // CHỈ tạo DB record KHI file đã lưu thành công
                    $fileRecord = OrderProductFile::create([
                        'order_id' => $order->id,
                        'order_product_id' => $orderProduct->id,
                        'file_type' => $fileType,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $storedPath,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                        'uploaded_by' => currentAdminUser()->id ?? null,
                    ]);
                    
                    // Verify DB record đã tạo thành công
                    if (!$fileRecord || !$fileRecord->id) {
                        throw new \Exception("Failed to create database record for file");
                    }
                    
                    DB::commit();
                    
                    Log::info('✅ Product file saved successfully (file + database)', [
                        'order_id' => $order->id,
                        'order_product_id' => $orderProduct->id,
                        'file_record_id' => $fileRecord->id,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $storedPath,
                        'file_size' => $file->getSize()
                    ]);
                    
                } catch (\Exception $fileEx) {
                    // Rollback transaction
                    DB::rollBack();
                    
                    // Xóa file đã upload nếu có (cleanup)
                    if ($storedPath && Storage::disk('public')->exists($storedPath)) {
                        Storage::disk('public')->delete($storedPath);
                        Log::info('Deleted uploaded file due to error', ['file_path' => $storedPath]);
                    }
                    
                    Log::error('❌ Failed to save Excel file (rolled back)', [
                        'order_id' => $order->id,
                        'order_product_id' => $orderProductId,
                        'product_id' => isset($orderProduct) ? ($orderProduct->product_id ?? null) : null,
                        'file_name' => $fileData['file']->getClientOriginalName(),
                        'stored_path' => $storedPath,
                        'error' => $fileEx->getMessage(),
                        'trace' => $fileEx->getTraceAsString()
                    ]);
                    
                    // Re-throw để admin biết có lỗi
                    throw new \Exception("Không thể lưu file đính kèm: " . $fileEx->getMessage());
                }
                } // end foreach ($items as $fileData)
            }
        }
    }

    /**
     * Khi tạo đơn tay không chọn khách từ dropdown nhưng nhập SĐT/email trùng với khách có trong hệ thống,
     * trả về customer_id để gán vào đơn và dùng mã KH khi tạo PO code.
     * Ưu tiên: phone (chuẩn hóa bỏ khoảng trắng), rồi email.
     */
    protected function resolveCustomerIdFromManualOrderRequest($request): ?int
    {
        $phoneRaw = $request->input('phone');
        $phone = is_string($phoneRaw) ? preg_replace('/[\s\-]+/', '', trim($phoneRaw)) : '';
        $email = is_string($request->input('email')) ? trim($request->input('email')) : '';

        if ($phone !== '') {
            $customer = Customer::where('publish', 2)
                ->whereRaw("REPLACE(REPLACE(REPLACE(COALESCE(phone,''), ' ', ''), '\t', ''), '-', '') = ?", [$phone])
                ->first();
            if ($customer) {
                return (int) $customer->id;
            }
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $customer = Customer::where('publish', 2)->where('email', $email)->first();
            if ($customer) {
                return (int) $customer->id;
            }
        }
        return null;
    }

    /**
     * Tạo tài khoản khách hàng mới từ thông tin form đơn tay (khi không chọn khách có sẵn).
     * Dùng để sau khi tạo đơn, tự động thêm khách vào hệ thống và gắn vào đơn.
     *
     * @param \Illuminate\Http\Request $request
     * @return \App\Models\Customer|null
     */
    protected function createCustomerFromManualOrderRequest($request): ?Customer
    {
        $fullname = trim((string) $request->input('fullname', ''));
        $phone = trim((string) $request->input('phone', ''));
        $email = trim((string) $request->input('email', ''));

        if ($fullname === '' && $phone === '' && $email === '') {
            return null;
        }

        try {
            $customerCode = DB::transaction(function () {
                $maxId = DB::table('customers')->lockForUpdate()->max('id');
                $nextId = ($maxId ?? 0) + 1;
                $code = str_pad((string) $nextId, 5, '0', STR_PAD_LEFT);
                while (Customer::where('code', $code)->exists()) {
                    $nextId++;
                    $code = str_pad((string) $nextId, 5, '0', STR_PAD_LEFT);
                }
                return $code;
            });

            // Email bắt buộc (NOT NULL, unique): dùng email form nếu hợp lệ, không thì placeholder duy nhất
            $emailValue = $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)
                ? $email
                : ('nologin-' . uniqid('', true) . '@placeholder.local');

            // Mật khẩu mặc định cho khách tạo từ đơn tay (model cast 'hashed' sẽ tự hash)
            $password = 'Genomics@123456';

            // Nhóm khách hàng mặc định (bảng customers yêu cầu customer_catalogue_id)
            $catalogueId = \App\Models\CustomerCatalogue::orderBy('id')->value('id') ?? 1;

            $customer = Customer::create([
                'name' => $fullname !== '' ? $fullname : ($phone ?: $email ?: 'Khách lẻ'),
                'phone' => $phone ?: null,
                'email' => $emailValue,
                'password' => $password,
                'address' => trim((string) $request->input('address', '')) ?: null,
                'province_id' => $request->input('province_id') ?: null,
                'ward_id' => $request->input('ward_id') ?: null,
                'vat_company' => trim((string) ($request->input('company') ?: $request->input('tax_company_name', ''))) ?: null,
                'tax_id' => trim((string) $request->input('tax_code', '')) ?: null,
                'tax_address' => trim((string) $request->input('tax_address', '')) ?: null,
                'customer_type' => $request->input('customer_type', 'personal'),
                'code' => $customerCode,
                'customer_catalogue_id' => $catalogueId,
                'publish' => 2,
            ]);

            Log::info('Manual order: auto-created new customer', [
                'customer_id' => $customer->id,
                'customer_code' => $customer->code,
                'name' => $customer->name,
            ]);

            return $customer;
        } catch (\Exception $e) {
            Log::error('Failed to auto-create customer from manual order', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return null;
        }
    }

    protected function buildPoCodesPayload(Collection $products, ?int $customerId): array
    {
        if (!function_exists('generateMultiplePOCodes')) {
            return [];
        }

        $poCodes = generateMultiplePOCodes($products->map(function($product){
            return [
                'id' => $product['id'],
                'name' => $product['name'],
                'qty' => $product['qty'],
                'price' => $product['price'],
                'product_catalogue_id' => $product['product_catalogue_id'],
                'product_type' => $product['product_type'],
                'existing_po_code' => $product['existing_po_code'] ?? null,
            ];
        })->toArray(), $customerId);

        if (empty($poCodes)) {
            return [];
        }

        $firstPo = collect($poCodes)->first(function($po){
            return !empty($po['po_code']);
        });

        return [
                        'po_codes' => $poCodes,
            'po_code' => $firstPo['po_code'] ?? null,
        ];
    }

    protected function handlePostCreationPayments($order, ?float $accumulatedFundAmount, ?float $promotionalAccountAmount): void
    {
        if ($accumulatedFundAmount && $order->customer_id) {
            $result = $this->accumulatedFundService->payForOrder(
                $order->customer_id,
                $order->id,
                $accumulatedFundAmount,
                false
            );

            if (!$result['success']) {
                throw new \Exception(__('messages.error.accumulated_fund_payment_failed') . ': ' . $result['message']);
            }

                    $this->orderRepository->update($order->id, [
                'payment' => 'paid',
            ]);
        }

        if ($promotionalAccountAmount && $order->customer_id) {
            $result = $this->promotionalAccountService->payForOrder(
                $order->customer_id,
                $order->id,
                $promotionalAccountAmount,
                false
            );

            if (!$result['success']) {
                throw new \Exception(__('messages.error.promotional_account_payment_failed') . ': ' . $result['message']);
            }

            $this->orderRepository->update($order->id, [
                'payment' => 'paid',
            ]);
        }
    }

    public function update($request){
        DB::beginTransaction();
        try{
            $id = $request->input('id');
            $payload = $request->input('payload');
            
            // Lấy order trước khi update để kiểm tra thay đổi
            $order = $this->orderRepository->findById((int)$id, ['products', 'productions']);
            $oldConfirm = $order->confirm;
            
            // Nếu có chọn delivery_type mà không truyền shipping, tự tính dựa vào config .env và tổng sau giảm
            // Hỗ trợ cả shipping_type (cũ) và delivery_type (mới) để tương thích ngược
            $deliveryType = $payload['delivery_type'] ?? $payload['shipping_type'] ?? null;
            if($deliveryType && !isset($payload['shipping'])){
                $cartTotal = (int)($order->cart['cartTotal'] ?? 0);
                $discount = (int)($order->promotion['discount'] ?? 0);
                $baseSubtotal = max($cartTotal - $discount, 0);
            $provinceId = $payload['province_id'] ?? $order->province_id ?? null;
            $payload['shipping'] = $this->calculateShippingFee(
                $deliveryType,
                $cartTotal,
                $discount,
                $provinceId
            );
            }

            $this->orderRepository->update($id, $payload);
            
            // ✅ Nếu admin xác nhận đơn hàng (confirm: pending → confirm)
            // → Tự động tạo production records nếu chưa có
            if (isset($payload['confirm']) && $payload['confirm'] === 'confirm' && $oldConfirm === 'pending') {
                // Reload order với products để tạo production
                $order->refresh();
                $order->load('products');
                
                // Kiểm tra xem đã có production records chưa
                if ($order->productions->isEmpty()) {
                    $this->createProductionRecordsForOrder($order);
                    
                    Log::info('Production records created after order confirmation via AJAX', [
                        'order_id' => $order->id,
                        'old_confirm' => $oldConfirm,
                        'new_confirm' => 'confirm'
                    ]);
                }
            }
           
            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            Log::error('Order update failed: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Chuyển đơn hàng vào QL sản xuất (tạo production records)
     * Method public để có thể gọi từ controller
     */
    public function transferToProduction($orderId): array
    {
        try {
            $order = $this->orderRepository->findById($orderId);
            
            if (!$order) {
                return [
                    'success' => false,
                    'message' => 'Đơn hàng không tồn tại'
                ];
            }
            
            // Kiểm tra xem đơn hàng đã có sản phẩm chưa
            if ($order->products->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'Đơn hàng không có sản phẩm'
                ];
            }
            
            // Gọi method private để tạo production records
            $this->createProductionRecordsForOrder($order);
            
            // Đếm số production records đã tạo
            $productionCount = $order->productions()->count();
            
            return [
                'success' => true,
                'message' => 'Đã chuyển đơn hàng vào QL sản xuất thành công',
                'production_count' => $productionCount
            ];
            
        } catch (\Exception $e) {
            Log::error('Failed to transfer order to production', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra khi chuyển đơn hàng vào QL sản xuất: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Tạo production records cho đơn hàng
     */
    private function createProductionRecordsForOrder($order): void
    {
        try {
            Log::info('Creating production records for order', [
                'order_id' => $order->id,
                'order_code' => $order->code
            ]);

            // ✅ FIX: Load trực tiếp từ order_product table để lấy TẤT CẢ products (kể cả cùng product_id)
            $orderProductsFromDB = \Illuminate\Support\Facades\DB::table('order_product')
                ->where('order_id', $order->id)
                ->orderBy('id', 'asc')
                ->get();
            
            if ($orderProductsFromDB->isEmpty()) {
                Log::warning('No products found in order for production creation', [
                    'order_id' => $order->id
                ]);
                return;
            }

            $createdCount = 0;

            // ✅ FIX: Tạo production record cho TỪNG order_product
            foreach ($orderProductsFromDB as $index => $orderProductItem) {
                // Lấy thông tin từ order_product
                $productId = $orderProductItem->product_id;
                $quantity = $orderProductItem->qty ?? 1;
                $orderProductId = $orderProductItem->id;
                
                // Parse option để lấy product_type
                $option = json_decode($orderProductItem->option ?? '{}', true);
                $productType = $option['product_type'] ?? null;
                
                // ✅ Tìm mã PO đúng cho order_product này theo index
                // PO code thứ i trong po_codes array tương ứng với order_product thứ i
                $poCode = null;
                if ($order->po_codes && is_array($order->po_codes) && isset($order->po_codes[$index])) {
                    $poCode = $order->po_codes[$index]['po_code'] ?? null;
                }
                
                // Fallback: dùng findPOCodeForProduct nếu không tìm thấy theo index
                if (!$poCode) {
                    $poCode = $this->findPOCodeForProduct($order, $productId, $orderProductId, $index);
                }
                
                // ✅ FIX: Check duplicate cho TỪNG order_product với po_code cụ thể
                // Vì có thể có nhiều order_products cùng product_id nhưng khác po_code
                $existingProduction = \App\Models\Production::where('order_id', $order->id)
                    ->where(function($query) use ($orderProductId, $productId, $poCode) {
                        if (\Illuminate\Support\Facades\Schema::hasColumn('productions', 'order_product_id')) {
                            $query->where('order_product_id', $orderProductId);
                        } else {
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
                        'existing_production_id' => $existingProduction->id
                    ]);
                    continue; // Bỏ qua order_product này, tiếp tục với order_product tiếp theo
                }
                
                // Xác định group dựa trên product_type hoặc tên sản phẩm
                $group = $this->determineProductionGroupFromOrderProduct($orderProductItem);
                
                // ✅ XÁC ĐỊNH DISTRIBUTION_ID TỪ ĐỊA CHỈ KHÁCH HÀNG
                // Load product model nếu cần cho determineBranch
                $productModel = null;
                if ($productId) {
                    try {
                        $productModel = \App\Models\Product::find($productId);
                    } catch (\Exception $e) {
                        Log::warning('Could not load product model for determineBranch', [
                            'product_id' => $productId,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
                $distributionId = $productModel ? $this->determineBranch($order, $productModel) : null;
                
                // ✅ ĐẢM BẢO distribution_id KHÔNG NULL - nếu null thì dùng default
                // Điều này quan trọng để production records hiển thị trong quản lý sản xuất
                if ($distributionId === null) {
                    $distributionId = $this->getDefaultDistribution();
                    if ($distributionId === null) {
                        // Nếu vẫn null, lấy distribution đầu tiên bất kỳ (kể cả publish != 2)
                        $fallbackDistribution = \App\Models\Distribution::orderBy('id', 'ASC')->first();
                        if ($fallbackDistribution) {
                            $distributionId = $fallbackDistribution->id;
                            Log::warning('Using fallback distribution (may not be published)', [
                                'order_id' => $order->id,
                                'distribution_id' => $distributionId
                            ]);
                        } else {
                            Log::error('No distribution found in database, production record may not be visible', [
                                'order_id' => $order->id
                            ]);
                        }
                    } else {
                        Log::info('Distribution ID was null, using default', [
                            'order_id' => $order->id,
                            'default_distribution_id' => $distributionId
                        ]);
                    }
                }
                
                $productionData = [
                    'order_id' => $order->id,
                    'customer_id' => $order->customer_id,
                    'product_id' => $productId,
                    'po_code' => $poCode,
                    'quantity' => $quantity,
                    'group' => $group,
                    'product_type' => $productType,
                    'status' => 'pending',
                    'branch' => 'main',
                    'distribution_id' => $distributionId,
                ];
                
                // Thêm order_product_id nếu column tồn tại
                if (\Illuminate\Support\Facades\Schema::hasColumn('productions', 'order_product_id')) {
                    $productionData['order_product_id'] = $orderProductId;
                }
                
                $production = \App\Models\Production::create($productionData);
                
                $createdCount++;
                
                Log::info('Production record created from backend', [
                    'production_id' => $production->id ?? 'N/A',
                    'order_id' => $order->id,
                    'order_product_id' => $orderProductId,
                    'product_id' => $productId,
                    'po_code' => $poCode,
                    'product_type' => $productType,
                    'distribution_id' => $distributionId
                ]);
            }
            
            Log::info('Production records creation completed', [
                'order_id' => $order->id,
                'created_count' => $createdCount
            ]);
            
            // Gửi email NV sau khi response (terminating — không chặn request; tránh dispatch closure)
            if ($createdCount > 0) {
                $notifyOrderId = (int) $order->id;
                app()->terminating(function () use ($notifyOrderId) {
                    try {
                        $o = \App\Models\Order::find($notifyOrderId);
                        if ($o) {
                            app(OrderService::class)->notifyBranchStaff($o);
                        }
                    } catch (\Throwable $e) {
                        Log::error('Deferred notifyBranchStaff failed', [
                            'order_id' => $notifyOrderId,
                            'error' => $e->getMessage(),
                        ]);
                    }
                });
            }
            
        } catch (\Exception $e) {
            Log::error('Failed to create production records', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Xác định Vùng KV dựa trên địa chỉ khách hàng
     * Sử dụng province_ids từ distribution để xác định
     */
    private function determineBranch($order, $product): ?int
    {
        try {
            if (!$order->province_id) {
                return $this->getDefaultDistribution();
            }
            
            // Chuẩn hóa province_id về format 2 chữ số
            $provinceId = str_pad($order->province_id, 2, '0', STR_PAD_LEFT);
            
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
            Log::error('Error determining branch: ' . $e->getMessage());
            return $this->getDefaultDistribution();
        }
    }
    
    /**
     * Lấy Vùng KV mặc định
     * Đảm bảo luôn trả về một giá trị (không null) để production records luôn hiển thị
     */
    private function getDefaultDistribution(): ?int
    {
        $default = \App\Models\Distribution::where('publish', 2)
            ->orderBy('id', 'ASC')
            ->first();
        
        if ($default) {
            return $default->id;
        }
        
        // Nếu không tìm thấy distribution nào, log warning
        Log::warning('No default distribution found, production records may not be visible', [
            'message' => 'No distribution with publish=2 found in database'
        ]);
        
        // Trả về null - sẽ được xử lý ở nơi gọi
        return null;
    }

    
    /**
     * Gửi email thông báo cho nhân viên Vùng KV
     * Copy từ OrderObserver để nhất quán
     * public để gọi sau response (dispatch afterResponse)
     */
    public function notifyBranchStaff($order): void
    {
        try {
            $productions = $order->productions()
                ->with(['product.languages', 'distribution'])
                ->get();
            
            if ($productions->isEmpty()) {
                return;
            }
            
            $productionsByBranch = $productions->groupBy('distribution_id');
            
            foreach ($productionsByBranch as $distributionId => $branchProductions) {
                if (!$distributionId) {
                    continue;
                }
                
                $distribution = \App\Models\Distribution::find($distributionId);
                if (!$distribution) {
                    continue;
                }
                
                $productionsByType = $branchProductions->groupBy('product_type');
                
                foreach ($productionsByType as $productType => $typeProductions) {
                    if (empty($productType)) {
                        continue;
                    }
                    
                    // Lấy nhân viên theo Vùng KV + product type
                    $userStaff = \App\Models\User::where('distribution_id', $distributionId)
                        ->where('publish', 2)
                        ->whereNotNull('email')
                        ->get();
                    
                    $customerStaff = \App\Models\Customer::whereHas('distributions', function($q) use ($distributionId) {
                            $q->where('distributions.id', $distributionId);
                        })
                        ->where('publish', 2) // ✅ FIX: Customer publish = 2 là ACTIVE
                        ->whereNotNull('email')
                        ->get();
                    
                    $allStaff = collect([]);
                    
                    $getProductTypeFromCatalogueId = function($catalogueId) {
                        if (!function_exists('getPOPrefixFromCatalogueId')) {
                            return null;
                        }
                        return getPOPrefixFromCatalogueId($catalogueId);
                    };
                    
                    foreach ($userStaff as $user) {
                        $userProductCatalogues = $user->productCatalogues()->pluck('product_catalogues.id')->toArray();
                        
                        if (empty($userProductCatalogues)) {
                            $allStaff->push($user);
                            continue;
                        }
                        
                        $userProductTypes = array_map($getProductTypeFromCatalogueId, $userProductCatalogues);
                        
                        if (in_array(null, $userProductTypes, true)) {
                            $allStaff->push($user);
                            continue;
                        }
                        
                        $userProductTypes = array_filter($userProductTypes);
                        
                        if (in_array($productType, $userProductTypes)) {
                            $allStaff->push($user);
                        }
                    }
                    
                    foreach ($customerStaff as $customer) {
                        $customerProductCatalogues = $customer->product_catalogues()->pluck('product_catalogues.id')->toArray();
                        
                        if (empty($customerProductCatalogues)) {
                            $allStaff->push($customer);
                            continue;
                        }
                        
                        $customerProductTypes = array_map($getProductTypeFromCatalogueId, $customerProductCatalogues);
                        
                        if (in_array(null, $customerProductTypes, true)) {
                            $allStaff->push($customer);
                            continue;
                        }
                        
                        $customerProductTypes = array_filter($customerProductTypes);
                        
                        if (in_array($productType, $customerProductTypes)) {
                            $allStaff->push($customer);
                        }
                    }
                    
                    if ($allStaff->isEmpty()) {
                        continue;
                    }
                    
                    foreach ($allStaff as $staff) {
                        try {
                            Mail::to($staff->email)->send(new \App\Mail\ProductionNotificationMail(
                                $typeProductions,
                                $order,
                                $order->customer,
                                $distribution,
                                $productType
                            ));
                            
                            Log::info('Production notification email sent from backend', [
                                'order_id' => $order->id,
                                'distribution_id' => $distributionId,
                                'product_type' => $productType,
                                'staff_email' => $staff->email
                            ]);
                        } catch (\Exception $e) {
                            Log::error('Failed to send production notification email from backend', [
                                'order_id' => $order->id,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
            }
            
        } catch (\Exception $e) {
            Log::error('Failed to notify branch staff from backend', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Tìm mã PO đúng cho sản phẩm
     * Ưu tiên match theo thứ tự xuất hiện (index) - chính xác nhất
     */
    private function findPOCodeForProduct($order, $productId, $orderProductId = null, $productIndex = null): string
    {
        // ✅ ƯU TIÊN 1: Match theo THỨ TỰ XUẤT HIỆN (index) - chính xác nhất
        // PO code thứ i trong array tương ứng với product thứ i trong order
        if ($productIndex !== null && $order->po_codes && is_array($order->po_codes)) {
            if (isset($order->po_codes[$productIndex]) && !empty($order->po_codes[$productIndex]['po_code'])) {
                \Illuminate\Support\Facades\Log::info('Found PO code by index', [
                    'product_index' => $productIndex,
                    'po_code' => $order->po_codes[$productIndex]['po_code'],
                    'product_id' => $productId
                ]);
                return $order->po_codes[$productIndex]['po_code'];
            }
        }
        
        // ✅ ƯU TIÊN 2: Match theo order_product_id trong po_codes->products
        if ($orderProductId && $order->po_codes && is_array($order->po_codes)) {
            foreach ($order->po_codes as $poData) {
                $products = $poData['products'] ?? [];
                if (is_array($products)) {
                    foreach ($products as $productInfo) {
                        // Check order_product_id (pivot id)
                        if (isset($productInfo['order_product_id']) && 
                            (string)$productInfo['order_product_id'] === (string)$orderProductId) {
                            return $poData['po_code'];
                        }
                    }
                }
            }
        }
        
        // ✅ ƯU TIÊN 3: Match theo product_id trong po_codes->products (helper function)
        $poCodeFromProducts = resolvePOCodeForOrderProduct($order, $productId);
        if (!empty($poCodeFromProducts)) {
            return $poCodeFromProducts;
        }

        if ($order->po_codes && is_array($order->po_codes)) {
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
        
        if ($order->po_code) {
            return $order->po_code;
        }
        
        return '#' . $order->code;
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
        
        // Mapping group dựa trên product_type
        if (in_array($productType, ['oli', 'oligo', 'premium', 'long', 'hiod', 'genomic', 'osp', 'gspga', 'endo_exo', 'single_fluor', 'probe']) || strpos($productName, 'oligo') !== false) {
            return 'oligo';
        } elseif ($productType === 'bio' || strpos($productName, 'bio') !== false) {
            return 'bio';
        } elseif ($productType === 'service' || strpos($productName, 'service') !== false || strpos($productName, 'dịch vụ') !== false) {
            return 'service';
        } elseif ($productType === 'equipment' || strpos($productName, 'equipment') !== false || strpos($productName, 'thiết bị') !== false) {
            return 'equipment';
        } elseif (strpos($productName, 'primer') !== false) {
            return 'primer';
        }
        
        // Default - sử dụng 'general' để nhất quán với determineProductionGroup
        return 'general';
    }
    
    private function determineProductionGroup($product): string
    {
        // Ưu tiên lấy product_type từ pivot option
        if (isset($product->pivot) && isset($product->pivot->option)) {
            $option = is_string($product->pivot->option) 
                ? json_decode($product->pivot->option, true) 
                : $product->pivot->option;
            
            if (isset($option['product_type'])) {
                $productType = $option['product_type'];
                
                $oligoTypes = ['premium', 'long', 'hiod', 'genomic', 'osp', 'gspga', 'endo_exo', 'single_fluor', 'probe'];
                if (in_array($productType, $oligoTypes)) {
                    return 'oligo';
                }
                
                if ($productType === 'bio') return 'bio';
                if ($productType === 'service') return 'service';
                if ($productType === 'equipment') return 'equipment';
            }
        }
        
        // Fallback: Kiểm tra tên sản phẩm
        $name = isset($product->pivot->name) ? $product->pivot->name : $product->name;
        $nameLower = strtolower($name ?? '');
        
        if (strpos($nameLower, 'oligo') !== false || 
            strpos($nameLower, 'primer') !== false ||
            strpos($nameLower, 'probe') !== false) {
            return 'oligo';
        }
        
        if (strpos($nameLower, 'bio') !== false || strpos($nameLower, 'enzyme') !== false) {
            return 'bio';
        }
        
        if (strpos($nameLower, 'service') !== false || strpos($nameLower, 'dịch vụ') !== false) {
            return 'service';
        }
        
        if (strpos($nameLower, 'equipment') !== false || strpos($nameLower, 'thiết bị') !== false) {
            return 'equipment';
        }
        
        if (strpos($nameLower, 'gene') !== false) {
            return 'gene';
        }
        
        return 'general';
    }

    protected function getProvinceName($code): ?string
    {
        if (!$code) {
            return null;
        }
        return Province::where('code', $code)->value('name');
    }

    protected function getWardName($code): ?string
    {
        if (!$code) {
            return null;
        }
        return Ward::where('code', $code)->value('name');
    }

    public function updatePaymentOnline($payload, $order){
        DB::beginTransaction();
        try{
            $this->orderRepository->update($order->id, $payload);
            // Sau khi thanh toán online thành công: gửi mail và dọn giỏ hàng nếu còn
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
                
                // ✅ CHỈ gửi mail thanh toán thành công khi admin xác nhận
                $transactionId = $payload['transaction_id'] ?? '';
                
                $mailable = new \App\Mail\OrderPaymentSuccessMail($order, $transactionId);
                if (!empty($ccEmails)) {
                    Mail::to($payerEmail)->cc($ccEmails)->send($mailable);
                } else {
                    Mail::to($payerEmail)->send($mailable);
                }
                
                // ❌ KHÔNG GỬI OrderMail ở đây vì đã gửi trong CartController::processPayment()
                // Email OrderMail đã được gửi khi user nhấn "Tôi đã thanh toán"
                // Ở đây CHỈ gửi OrderPaymentSuccessMail để thông báo admin đã duyệt
                
                Log::info('OrderPaymentSuccessMail sent after admin confirmation', [
                    'order_id' => $order->id,
                    'transaction_id' => $transactionId
                ]);
            } catch (\Exception $mailEx) {
                Log::error('Send payment success mail failed: '.$mailEx->getMessage(), [
                    'order_id' => $order->id
                ]);
            }
            // ✅ Giỏ hàng đã được xóa ngay khi tạo order trong CartService
            // Không cần xóa lại ở đây vì cart đã trống từ trước
           
            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    /**
     * Convert order products to cart format for email template
     */
    private function convertOrderProductsToCartFormat($order)
    {
        $carts = collect();
        
        if ($order->products) {
            foreach ($order->products as $product) {
                $cartItem = (object)[
                    'id' => $product->id,
                    'name' => $product->pivot->name,
                    'qty' => $product->pivot->qty,
                    'price' => $product->pivot->price,
                    'priceOriginal' => $product->pivot->priceOriginal ?? $product->pivot->price,
                    'subtotal' => $product->pivot->price * $product->pivot->qty,
                    'options' => []
                ];
                
                // Kiểm tra nếu có oligo sequences trong pivot->option (JSON)
                $option = $product->pivot->option;
                if ($option && isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                    $cartItem->options = [
                        'oligo_sequences' => $option['oligo_sequences'],
                        'type' => 'oligo'
                    ];
                }
                
                $carts->push($cartItem);
            }
        }
        
        return $carts;
    }


    public function getOrderItemImage($order){
        foreach($order->products as $key => $val){
            $uuid = $val->pivot->uuid;
            if(!is_null($uuid)){
                $variant = $this->productVariantRepository->findByCondition([
                    ['uuid', '=', $uuid]
                ]);
                $variantImage = explode(',' , $variant->album)[0] ?? null;
                $val->image = $variantImage;
            }
        }

        return $order;

    }

    public function statistic(){
        $month = now()->month;
        $year  = now()->year;
        $previousMonth = ($month == 1) ? 12 : $month - 1;
        $previousYear = ($month == 1) ? $year - 1 : $year;

        
        $orderCurrentMonth = $this->orderRepository->getOrderByTime($month, $year);
        $orderPreviousMonth = $this->orderRepository->getOrderByTime( $previousMonth, $previousYear);

        $activeOrders = $this->orderRepository->getTotalOrders();
        $cancleOrders = $this->orderRepository->getCancleOrders();
        $totalOrders = $activeOrders + $cancleOrders;
        $cancelledPercent = $totalOrders > 0 ? round($cancleOrders / $totalOrders * 100, 1) : 0;

        return [
            'orderCurrentMonth' => $orderCurrentMonth,
            'orderPreviousMonth' => $orderPreviousMonth,
            'grow' => growth($orderCurrentMonth, $orderPreviousMonth),
            'totalOrders' => $totalOrders,
            'activeOrders' => $activeOrders,
            'cancleOrders' => $cancleOrders,
            'cancelledPercent' => $cancelledPercent,
            'totalOrderCustomers' => $this->orderRepository->getTotalOrderCustomers(),
            'revenue' => $this->orderRepository->revenueOrders(),
            'revenueChart' => convertRevenueChartData($this->orderRepository->revenueByYear($year)),
        ];


    }

    public function ajaxOrderChart($request){
        $type = $request->input('chartType');
        switch ($type) {
            case 1:
                $year  = now()->year;
                
                // Lấy doanh thu orders theo tháng (chỉ orders, không gộp booking)
                $orderRevenue = DB::table('orders')
                    ->select(
                        DB::raw('MONTH(orders.created_at) as month'),
                        DB::raw('SUM(order_product.price * order_product.qty) as monthly_revenue')
                    )
                    ->join('order_product', 'order_product.order_id', '=', 'orders.id')
                    ->where(function($query) {
                        $query->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                            ->orWhere(function($q) {
                                $q->where('orders.payment', '=', 'unpaid')
                                  ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                            });
                    })
                    ->where('orders.confirm', '!=', 'cancle')
                    ->whereNull('orders.deleted_at')
                    ->whereYear('orders.created_at', '=', $year)
                    ->groupBy('month')
                    ->get()->keyBy('month');
                
                // ✅ Tính VAT amount theo tháng và cộng vào monthly_revenue
                $vatAmountsByMonth = DB::table('orders')
                    ->select(
                        DB::raw('MONTH(created_at) as month'),
                        DB::raw('SUM(vat_amount) as total_vat')
                    )
                    ->where(function($query) {
                        $query->whereIn('payment', ['paid', 'debt', 'fund', 'promotional'])
                            ->orWhere(function($q) {
                                $q->where('payment', '=', 'unpaid')
                                  ->whereRaw('JSON_EXTRACT(notes, "$.manual_created_by") IS NOT NULL');
                            });
                    })
                    ->where('confirm', '!=', 'cancle')
                    ->whereNull('deleted_at')
                    ->whereYear('created_at', '=', $year)
                    ->groupBy('month')
                    ->pluck('total_vat', 'month')
                    ->toArray();
                
                // Cộng VAT vào monthly_revenue
                $orderRevenue = $orderRevenue->map(function($item) use ($vatAmountsByMonth) {
                    $month = $item->month;
                    $vatAmount = (float)($vatAmountsByMonth[$month] ?? 0);
                    $item->monthly_revenue = (float)$item->monthly_revenue + $vatAmount;
                    return $item;
                });
                
                // Lấy doanh thu bookings theo tháng (đồng bộ booking_slots)
                $bookingRevenues = $this->getPaidBookingGroupRevenues(
                    \Carbon\Carbon::create($year, 1, 1)->format('Y-m-d'),
                    \Carbon\Carbon::create($year, 12, 31)->format('Y-m-d')
                );

                // Tạo dữ liệu cho 12 tháng
                $labels = [];
                $orderData = [];
                $bookingData = [];
                
                for($month = 1; $month <= 12; $month++){
                    $labels[] = 'Tháng ' . $month;
                    // Lấy order revenue
                    $orderRev = $orderRevenue->get($month);
                    $orderData[] = (float)($orderRev->monthly_revenue ?? 0);
                    
                    // Lấy booking revenue
                    $bookingRev = (float) $bookingRevenues
                        ->filter(function ($item) use ($month) {
                            return (int)$item['created_at']->format('n') === (int)$month;
                        })
                        ->sum('revenue');
                    $bookingData[] = $bookingRev;
                }
                
                $response = [
                    'label' => $labels,
                    'orders' => $orderData,
                    'bookings' => $bookingData
                ];
                break;
            case 7:
                // Tạo danh sách 7 ngày gần nhất
                $dates = collect(range(0, 6))->map(function($day) {
                    return date('Y-m-d', strtotime("-$day days"));
                })->reverse()->values();
                
                // Lấy doanh thu orders theo ngày
                $orderRevenue = DB::table('orders')
                    ->select(
                        DB::raw('DATE(orders.created_at) as date'),
                        DB::raw('SUM(order_product.price * order_product.qty) as daily_revenue')
                    )
                    ->join('order_product', 'order_product.order_id', '=', 'orders.id')
                    ->where(function($query) {
                        $query->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                            ->orWhere(function($q) {
                                $q->where('orders.payment', '=', 'unpaid')
                                  ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                            });
                    })
                    ->where('orders.confirm', '!=', 'cancle')
                    ->whereNull('orders.deleted_at')
                    ->whereDate('orders.created_at', '>=', $dates->first())
                    ->whereDate('orders.created_at', '<=', $dates->last())
                    ->groupBy(DB::raw('DATE(orders.created_at)'))
                    ->get()->keyBy('date');
                
                // ✅ Tính VAT amount theo ngày và cộng vào daily_revenue
                $vatAmountsByDate = DB::table('orders')
                    ->select(
                        DB::raw('DATE(created_at) as date'),
                        DB::raw('SUM(vat_amount) as total_vat')
                    )
                    ->where(function($query) {
                        $query->whereIn('payment', ['paid', 'debt', 'fund', 'promotional'])
                            ->orWhere(function($q) {
                                $q->where('payment', '=', 'unpaid')
                                  ->whereRaw('JSON_EXTRACT(notes, "$.manual_created_by") IS NOT NULL');
                            });
                    })
                    ->where('confirm', '!=', 'cancle')
                    ->whereNull('deleted_at')
                    ->whereDate('created_at', '>=', $dates->first())
                    ->whereDate('created_at', '<=', $dates->last())
                    ->groupBy(DB::raw('DATE(created_at)'))
                    ->pluck('total_vat', 'date')
                    ->toArray();
                
                // Cộng VAT vào daily_revenue
                $orderRevenue = $orderRevenue->map(function($item) use ($vatAmountsByDate) {
                    $date = $item->date;
                    $vatAmount = (float)($vatAmountsByDate[$date] ?? 0);
                    $item->daily_revenue = (float)$item->daily_revenue + $vatAmount;
                    return $item;
                });
                
                // Lấy doanh thu bookings theo ngày (đồng bộ booking_slots)
                $bookingRevenues = $this->getPaidBookingGroupRevenues($dates->first(), $dates->last());
                
                // Tạo dữ liệu cho 7 ngày
                $labels = [];
                $orderData = [];
                $bookingData = [];
                
                foreach($dates as $date){
                    $labels[] = 'Ngày ' . date('d/m', strtotime($date));
                    $orderRev = $orderRevenue->get($date);
                    $bookingRev = (float) $bookingRevenues
                        ->filter(function ($item) use ($date) {
                            return $item['created_at']->format('Y-m-d') === $date;
                        })
                        ->sum('revenue');
                    $orderData[] = (float)($orderRev->daily_revenue ?? 0);
                    $bookingData[] = $bookingRev;
                }
                
                $response = [
                    'label' => $labels,
                    'orders' => $orderData,
                    'bookings' => $bookingData
                ];
                break;
            case 30:
                $currentMonth = now()->month;
                $currentYear  = now()->year;
                $daysInMonth = \Carbon\Carbon::createFromDate($currentYear, $currentMonth, 1)->daysInMonth;
                $allDays = range(1, $daysInMonth);
                
                // Lấy doanh thu orders theo ngày trong tháng
                $orderRevenue = DB::table('orders')
                    ->select(
                        DB::raw('DAY(orders.created_at) as day'),
                        DB::raw('SUM(order_product.price * order_product.qty) as daily_revenue')
                    )
                    ->join('order_product', 'order_product.order_id', '=', 'orders.id')
                    ->where(function($query) {
                        $query->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                            ->orWhere(function($q) {
                                $q->where('orders.payment', '=', 'unpaid')
                                  ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                            });
                    })
                    ->where('orders.confirm', '!=', 'cancle')
                    ->whereNull('orders.deleted_at')
                    ->whereMonth('orders.created_at', $currentMonth)
                    ->whereYear('orders.created_at', $currentYear)
                    ->groupBy('day')
                    ->get()->keyBy('day');
                
                // ✅ Tính VAT amount theo ngày trong tháng và cộng vào daily_revenue
                $vatAmountsByDay = DB::table('orders')
                    ->select(
                        DB::raw('DAY(created_at) as day'),
                        DB::raw('SUM(vat_amount) as total_vat')
                    )
                    ->where(function($query) {
                        $query->whereIn('payment', ['paid', 'debt', 'fund', 'promotional'])
                            ->orWhere(function($q) {
                                $q->where('payment', '=', 'unpaid')
                                  ->whereRaw('JSON_EXTRACT(notes, "$.manual_created_by") IS NOT NULL');
                            });
                    })
                    ->where('confirm', '!=', 'cancle')
                    ->whereNull('deleted_at')
                    ->whereMonth('created_at', $currentMonth)
                    ->whereYear('created_at', $currentYear)
                    ->groupBy('day')
                    ->pluck('total_vat', 'day')
                    ->toArray();
                
                // Cộng VAT vào daily_revenue
                $orderRevenue = $orderRevenue->map(function($item) use ($vatAmountsByDay) {
                    $day = $item->day;
                    $vatAmount = (float)($vatAmountsByDay[$day] ?? 0);
                    $item->daily_revenue = (float)$item->daily_revenue + $vatAmount;
                    return $item;
                });
                
                // Lấy doanh thu bookings theo ngày trong tháng (đồng bộ booking_slots)
                $bookingRevenues = $this->getPaidBookingGroupRevenues(
                    \Carbon\Carbon::create($currentYear, $currentMonth, 1)->format('Y-m-d'),
                    \Carbon\Carbon::create($currentYear, $currentMonth, 1)->endOfMonth()->format('Y-m-d')
                );
                
                // Tạo dữ liệu cho tất cả các ngày trong tháng
                $labels = [];
                $orderData = [];
                $bookingData = [];
                
                foreach($allDays as $day){
                    $labels[] = 'Ngày ' . $day;
                    $orderRev = $orderRevenue->get($day);
                    $bookingRev = (float) $bookingRevenues
                        ->filter(function ($item) use ($day, $currentMonth, $currentYear) {
                            $createdAt = $item['created_at'];
                            return (int)$createdAt->format('j') === (int)$day
                                && (int)$createdAt->format('n') === (int)$currentMonth
                                && (int)$createdAt->format('Y') === (int)$currentYear;
                        })
                        ->sum('revenue');
                    $orderData[] = (float)($orderRev->daily_revenue ?? 0);
                    $bookingData[] = $bookingRev;
                }
                
                $response = [
                    'label' => $labels,
                    'orders' => $orderData,
                    'bookings' => $bookingData
                ];
              break;
            case 'range':
                $startDate = $request->input('startDate');
                $endDate = $request->input('endDate');

                if (empty($startDate) || empty($endDate)) {
                    return [
                        'label' => [],
                        'orders' => [],
                        'bookings' => []
                    ];
                }

                try {
                    $start = \Carbon\Carbon::parse($startDate)->startOfDay();
                    $end = \Carbon\Carbon::parse($endDate)->endOfDay();
                } catch (\Exception $e) {
                    return [
                        'label' => [],
                        'orders' => [],
                        'bookings' => []
                    ];
                }

                if ($start->gt($end)) {
                    return [
                        'label' => [],
                        'orders' => [],
                        'bookings' => []
                    ];
                }

                $startDateOnly = $start->format('Y-m-d');
                $endDateOnly = $end->format('Y-m-d');

                $dates = [];
                $cursor = $start->copy();
                while ($cursor->lte($end)) {
                    $dates[] = $cursor->format('Y-m-d');
                    $cursor->addDay();
                }

                // Doanh thu orders theo ngày trong khoảng đã chọn
                $orderRevenue = DB::table('orders')
                    ->select(
                        DB::raw('DATE(orders.created_at) as date'),
                        DB::raw('SUM(order_product.price * order_product.qty) as daily_revenue')
                    )
                    ->join('order_product', 'order_product.order_id', '=', 'orders.id')
                    ->where(function($query) {
                        $query->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                            ->orWhere(function($q) {
                                $q->where('orders.payment', '=', 'unpaid')
                                  ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                            });
                    })
                    ->where('orders.confirm', '!=', 'cancle')
                    ->whereNull('orders.deleted_at')
                    ->whereDate('orders.created_at', '>=', $startDateOnly)
                    ->whereDate('orders.created_at', '<=', $endDateOnly)
                    ->groupBy(DB::raw('DATE(orders.created_at)'))
                    ->get()->keyBy('date');

                // Cộng VAT amount theo ngày vào doanh thu orders
                $vatAmountsByDate = DB::table('orders')
                    ->select(
                        DB::raw('DATE(created_at) as date'),
                        DB::raw('SUM(vat_amount) as total_vat')
                    )
                    ->where(function($query) {
                        $query->whereIn('payment', ['paid', 'debt', 'fund', 'promotional'])
                            ->orWhere(function($q) {
                                $q->where('payment', '=', 'unpaid')
                                  ->whereRaw('JSON_EXTRACT(notes, "$.manual_created_by") IS NOT NULL');
                            });
                    })
                    ->where('confirm', '!=', 'cancle')
                    ->whereNull('deleted_at')
                    ->whereDate('created_at', '>=', $startDateOnly)
                    ->whereDate('created_at', '<=', $endDateOnly)
                    ->groupBy(DB::raw('DATE(created_at)'))
                    ->pluck('total_vat', 'date')
                    ->toArray();

                $orderRevenue = $orderRevenue->map(function($item) use ($vatAmountsByDate) {
                    $date = $item->date;
                    $vatAmount = (float)($vatAmountsByDate[$date] ?? 0);
                    $item->daily_revenue = (float)$item->daily_revenue + $vatAmount;
                    return $item;
                });

                // Doanh thu bookings theo ngày trong khoảng đã chọn (đồng bộ booking_slots)
                $bookingRevenues = $this->getPaidBookingGroupRevenues($startDateOnly, $endDateOnly);

                $labels = [];
                $orderData = [];
                $bookingData = [];

                foreach($dates as $date){
                    $labels[] = 'Ngày ' . date('d/m', strtotime($date));
                    $orderRev = $orderRevenue->get($date);
                    $bookingRev = (float) $bookingRevenues
                        ->filter(function ($item) use ($date) {
                            return $item['created_at']->format('Y-m-d') === $date;
                        })
                        ->sum('revenue');
                    $orderData[] = (float)($orderRev->daily_revenue ?? 0);
                    $bookingData[] = $bookingRev;
                }

                $response = [
                    'label' => $labels,
                    'orders' => $orderData,
                    'bookings' => $bookingData
                ];
                break;
            default:
                $response = [
                    'label' => [],
                    'orders' => [],
                    'bookings' => []
                ];
                break;
        }
        return $response;

    }

    /**
     * Lấy doanh thu booking theo từng group đã thanh toán.
     * Công thức: ceil(slot_count / required_slots) * device_price + chemical_total
     */
    private function getPaidBookingGroupRevenues($startDate = null, $endDate = null)
    {
        return BookingRevenueCalculator::getPaidBookingGroupRevenues($startDate, $endDate);
    }



    private function paginateSelect(){
        return [
            'id',
            'code',
            'po_code',
            'po_codes',
            'fullname',
            'phone',
            'email',
            'province_id',
            'address',
            'description',
            'promotion',
            'cart',
            'customer_id',
            'guest_cookie',
            'method',
            'confirm',
            'payment',
            'delivery',
            'shipping',
            'shipping_company',
            'tracking_code',
            'shipping_note',
            'shipping_updated_at',
            'debt_payment_deadline',
            'notes',
            'distribution_id_virtual',
            'created_at',
        ];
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

}

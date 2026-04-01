<?php

namespace App\Services;

    use App\Services\Interfaces\CartServiceInterface;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Log;
    use App\Models\Distribution;
    use App\Services\Interfaces\ProductServiceInterface as ProductService;
    use Illuminate\Support\Facades\Mail;
    use Illuminate\Support\Facades\Auth;
    use App\Repositories\Interfaces\ProductRepositoryInterface as ProductRepository;
    use App\Repositories\Interfaces\PromotionRepositoryInterface as PromotionRepository;
    use App\Repositories\Interfaces\OrderRepositoryInterface as OrderRepository;
    use App\Repositories\Interfaces\ProductVariantRepositoryInterface  as ProductVariantRepository;
    use Gloudemans\Shoppingcart\Facades\Cart;
    use Gloudemans\Shoppingcart\Exceptions\CartAlreadyStoredException;
    use App\Mail\OrderMail;
    use App\Services\OrderNotificationService;
    use App\Services\AccumulatedFundService;
    use App\Services\PromotionalAccountService;

    /**
     * Class CartService
     * @package App\Services
     */
    class CartService  implements CartServiceInterface
    {

        protected $productRepository;
        protected $productVariantRepository;
        protected $promotionRepository;
        protected $orderRepository;
        protected $productService;
        protected $orderNotificationService;
        protected $accumulatedFundService;
        protected $promotionalAccountService;

        public function __construct(
            ProductRepository $productRepository,
            ProductVariantRepository $productVariantRepository,
            PromotionRepository $promotionRepository,
            OrderRepository $orderRepository,
            ProductService $productService,
            OrderNotificationService $orderNotificationService,
            AccumulatedFundService $accumulatedFundService,
            PromotionalAccountService $promotionalAccountService,
        ){
            $this->productRepository = $productRepository;
            $this->productVariantRepository = $productVariantRepository;
            $this->promotionRepository = $promotionRepository;
            $this->orderRepository = $orderRepository;
            $this->productService = $productService;
            $this->orderNotificationService = $orderNotificationService;
            $this->accumulatedFundService = $accumulatedFundService;
            $this->promotionalAccountService = $promotionalAccountService;
        }

        

        public function create($request, $language = 1){
            try{
                $payload = $request->input();
                
                // Log để debug
                Log::info('CartService create called with payload:', $payload);
                
                // Check if this is an oligo product
                if (isset($payload['oligo_sequences']) && is_array($payload['oligo_sequences'])) {
                    // Group ALL oligo sequences by product type only (ignore form differences)
                    $groupedSequences = [];
                    $totalAmount = 0;
                    $productId = null;
                    $productImage = '/frontend/resources/img/placeholder.jpg';
                    
                    foreach ($payload['oligo_sequences'] as $sequence) {
                        $productType = $this->getProductTypeFromOligoType($sequence['oligo_type']);
                        $groupKey = $productType; // Only group by product type, not form
                        
                        if (!isset($groupedSequences[$groupKey])) {
                            $groupedSequences[$groupKey] = [
                                'product_type' => $productType,
                                'sequences' => [],
                                'total_amount' => 0,
                                'forms' => [] // Track all forms in this group
                            ];
                        }
                        
                        $groupedSequences[$groupKey]['sequences'][] = $sequence;
                        $groupedSequences[$groupKey]['total_amount'] += $sequence['total_price'];
                        $totalAmount += $sequence['total_price'];
                        
                        // Track unique forms
                        $oligoForm = $sequence['oligo_form'] ?? 'solution';
                        if (!in_array($oligoForm, $groupedSequences[$groupKey]['forms'])) {
                            $groupedSequences[$groupKey]['forms'][] = $oligoForm;
                        }
                        
                        // Lấy product_id và image từ sequence đầu tiên
                        // Cải thiện: Nếu product_id không tồn tại, tìm sản phẩm oligo qua product_type
                        if (!$productId && isset($sequence['product_id']) && $sequence['product_id'] > 0) {
                            $productId = $sequence['product_id'];
                            $product = $this->productRepository->findById((int) $productId);
                            if ($product && $product->image) {
                                $productImage = $product->image;
                            }
                        }
                        
                        // Fallback: Nếu không có product_id hợp lệ, tìm sản phẩm oligo qua product_type
                        if (!$productId || $productId == 0) {
                            $productType = $this->getProductTypeFromOligoType($sequence['oligo_type'] ?? 'premium');
                            $canonicalMap = [
                                'premium' => 'oligo-tubes',
                                'long' => 'oligo-tubes',
                                'hiod' => 'oligo-tubes',
                                'genomic' => 'oligo-plate',
                                'gspga' => 'oligo-plate',
                                'osp' => 'oligo-plate',
                                'probe' => 'oligo-modification',
                                'endo_exo' => 'oligo-modification',
                                'single_fluor' => 'oligo-modification',
                            ];
                            $canonical = $canonicalMap[$productType] ?? 'oligo-tubes';
                            
                            $product = \App\Models\Product::whereHas('product_catalogues', function($query) use ($canonical) {
                                $query->where('canonical', $canonical);
                            })->first();
                            
                            if ($product) {
                                $productId = $product->id;
                                if ($product->image) {
                                    $productImage = $product->image;
                                }
                            }
                        }
                    }
                    
                    // Tạo một item duy nhất cho mỗi loại sản phẩm
                    foreach ($groupedSequences as $groupKey => $group) {
                        // Lấy tên thật của sản phẩm từ database - truyền product_type để tìm linh hoạt hơn
                        $displayName = $this->getRealProductName($productId, $language, $group['product_type']);
                        if (!$displayName) {
                            // Fallback to hardcoded name if database lookup fails
                            $displayName = $this->getProductDisplayName($group['product_type']);
                        }
                        
                        // ✅ Tính phí đóng gói cho group này
                        $packagingFee = $this->calculatePackagingFeeForGroup($group['product_type'], $group['total_amount']);
                        $totalPriceWithPackaging = $group['total_amount'] + $packagingFee;
                        
                        // ✅ Tính số lượng plate từ position của các sequences (cho Genomic Plate)
                        $plateCount = $this->calculatePlateCount($group['sequences']);
                        
                        $uniqueId = 'oligo_group_' . $groupKey . '_' . time() . '_' . uniqid();
                        
                        $data = [
                            'id' => $uniqueId,
                            'name' => $displayName,
                            'qty' => 1,
                            'price' => $totalPriceWithPackaging,
                            'weight' => 0,
                            'image' => $productImage,
                            'options' => [
                                'type' => 'oligo',
                                'product_id' => $productId,
                                'product_type' => $group['product_type'],
                                'oligo_forms' => $group['forms'],
                                'oligo_count' => count($group['sequences']),
                                'oligo_sequences' => $group['sequences'],
                                'oligo_ids' => array_column($group['sequences'], 'oligo_sequence_id'),
                                'unique_order_id' => $uniqueId,
                                'plate_count' => $plateCount  // ✅ Thêm số lượng plate
                            ]
                        ];
                        
                        Cart::instance('shopping')->add($data);
                    }
                    $this->persistCartForAuthenticatedCustomer();
                    return true;
                }
                
                // Handle regular products
                // Load product với ALL languages (không filter), sau đó chọn language phù hợp
                $product = $this->productRepository->findById((int) $payload['id'], ['*'], ['languages']);
                
                if (!$product) {
                    throw new \Exception('Sản phẩm không tồn tại');
                }
                
                // Kiểm tra xem product có languages không
                if (!$product->languages || $product->languages->isEmpty()) {
                    throw new \Exception('Sản phẩm không có thông tin ngôn ngữ');
                }
                
                $productDisplayName = $this->resolveProductLanguageName($product, (int) $language)
                    ?? ($product->languages->first()->pivot->name ?? 'Product');

                // Xử lý quantity đúng cách
                $quantity = isset($payload['quantity']) ? intval($payload['quantity']) : 1;
                if ($quantity < 1) $quantity = 1;
                if ($quantity > 999) $quantity = 999; // Giới hạn tối đa

                // Kiểm tra số lượng tối thiểu nếu sản phẩm có cấu hình
                if (!is_null($product->min_order_quantity) && (int) $product->min_order_quantity > 0) {
                    $minQty = (int) $product->min_order_quantity;
                    if ($quantity < $minQty) {
                        $productName = $productDisplayName ?? 'Product';
                        throw new \Exception(
                            sprintf(
                                'Sản phẩm "%s" yêu cầu đặt tối thiểu %d %s.',
                                $productName,
                                $minQty,
                                $minQty > 1 ? 'đơn vị' : 'đơn vị'
                            )
                        );
                    }
                }
                
                Log::info('Processing product with quantity:', [
                    'product_id' => $payload['id'], 
                    'quantity' => $quantity,
                    'quantity_raw' => $payload['quantity'] ?? 'not_set',
                    'quantity_type' => gettype($payload['quantity'] ?? null)
                ]);
                
                $data = [
                    'id' => $product->id,
                    'name' => $productDisplayName,
                    'qty' => $quantity,
                    'image' => $product->image, // fallback
                    'options' => [
                        'image' => $product->image,
                    ],
                ];

                // Ưu tiên: nếu payload gửi multiple_variants (luồng chọn nhiều thuộc tính)
                if (isset($payload['multiple_variants']) && $payload['multiple_variants'] && isset($payload['selected_variants'])) {
                    $selectedVariants = $payload['selected_variants'];
                    
                    // ✅ VALIDATION: Kiểm tra cơ bản
                    if (!is_array($selectedVariants) || count($selectedVariants) === 0) {
                        throw new \Exception('Vui lòng chọn ít nhất 1 thuộc tính');
                    }

                    // ✅ VALIDATION: Giới hạn số lượng variants tối đa
                    if (count($selectedVariants) > 50) {
                        throw new \Exception('Chỉ có thể chọn tối đa 50 thuộc tính cho mỗi đơn hàng');
                    }

                    // ✅ VALIDATION: Kiểm tra từng variant
                    $totalPrice = 0;
                    $variantCodes = [];
                    $variantUuids = [];
                    $validatedVariants = [];
                    
                    foreach ($selectedVariants as $index => $variant) {
                        // Kiểm tra cấu trúc dữ liệu
                        if (!is_array($variant)) {
                            throw new \Exception('Dữ liệu thuộc tính không hợp lệ (vị trí ' . ($index + 1) . ')');
                        }
                        
                        // Kiểm tra UUID
                        if (empty($variant['uuid'])) {
                            throw new \Exception('Thuộc tính thiếu UUID (vị trí ' . ($index + 1) . ')');
                        }
                        
                        // Kiểm tra code
                        if (empty($variant['code'])) {
                            throw new \Exception('Thuộc tính thiếu mã định danh (vị trí ' . ($index + 1) . ')');
                        }
                        
                        // ✅ Verify variant tồn tại trong database
                        $dbVariant = $this->productVariantRepository->findByCondition(
                            [['uuid', '=', $variant['uuid']], ['product_id', '=', $product->id]],
                            false, // false = get first only
                            [], // relations
                            ['id', 'desc'], // orderBy
                            [] // params
                        );
                        
                        if (!$dbVariant) {
                            throw new \Exception('Thuộc tính "' . $variant['code'] . '" không tồn tại hoặc không thuộc sản phẩm này');
                        }
                        
                        // ✅ Verify giá khớp (cho phép sai lệch nhỏ do làm tròn VAT)
                        $dbPrice = (float) $dbVariant->price;
                        $vatRate = (float) ($product->vat_rate ?? 10);
                        $expectedPrice = round($dbPrice * (1 + $vatRate / 100));
                        $receivedPrice = (float) ($variant['price'] ?? 0);
                        
                        // Cho phép sai lệch tối đa 1đ do làm tròn
                        if (abs($expectedPrice - $receivedPrice) > 1 && $receivedPrice > 0) {
                            Log::warning('Price mismatch for variant', [
                                'code' => $variant['code'],
                                'expected' => $expectedPrice,
                                'received' => $receivedPrice
                            ]);
                            // Sử dụng giá từ database để đảm bảo chính xác
                            $variant['price'] = $expectedPrice;
                        }
                        
                        $totalPrice += $receivedPrice;
                        $variantCodes[] = $variant['code'];
                        $variantUuids[] = $variant['uuid'];
                        $validatedVariants[] = $variant;
                    }

                    // Cập nhật lại selectedVariants với dữ liệu đã validate
                    $selectedVariants = $validatedVariants;

                    // ✅ VALIDATION: Kiểm tra tổng giá (cho phép = 0 nếu tất cả đều "Liên hệ")
                    if ($totalPrice < 0) {
                        throw new \Exception('Giá sản phẩm không hợp lệ');
                    }

                    // ✅ XỬ LÝ: Gộp tất cả variants vào 1 item trong giỏ hàng
                    // Tính tổng giá của tất cả variants (đã nhân với số lượng riêng của từng variant)
                    $defaultQuantity = isset($payload['quantity']) ? intval($payload['quantity']) : 1;
                    $totalPrice = 0;
                    $variantCodes = [];
                    $variantUuids = [];
                    
                    // Xử lý từng variant và tính tổng giá
                    foreach ($selectedVariants as $index => $variant) {
                        // Lấy số lượng riêng của variant này (nếu có), nếu không dùng quantity chung
                        $variantQuantity = isset($variant['quantity']) && $variant['quantity'] > 0 
                            ? intval($variant['quantity']) 
                            : $defaultQuantity;
                        
                        if ($variantQuantity < 1) $variantQuantity = 1;
                        if ($variantQuantity > 999) $variantQuantity = 999;
                        
                        // Lưu số lượng vào variant data
                        $selectedVariants[$index]['quantity'] = $variantQuantity;
                        
                        // Tính giá cho variant này (đã nhân với số lượng)
                        $variantPrice = (float) ($variant['price'] ?? 0);
                        $variantTotalPrice = $variantPrice * $variantQuantity;
                        $totalPrice += $variantTotalPrice;
                        
                        // Lưu thông tin để hiển thị
                        $variantCodes[] = $variant['code'] ?? '';
                        $variantUuids[] = $variant['uuid'];
                    }
                    
                    // Tạo unique ID cho item (1 item chứa nhiều variants)
                    $uniqueId = $product->id . '_multi_' . count($selectedVariants) . '_' . time();
                    $variantCodesText = implode(', ', $variantCodes);
                    
                    // Tạo tên hiển thị (chỉ tên SP, không gắn "(N thuộc tính)")
                    $productName = $productDisplayName;
                    $displayName = $productName;
                    
                    $data['id'] = $uniqueId;
                    $data['name'] = $displayName;
                    $data['price'] = $totalPrice; // Tổng giá tất cả variants
                    $data['qty'] = 1; // Luôn là 1 vì đã tính quantity vào price
                    $data['image'] = $product->image;
                    $data['options'] = array_merge($data['options'] ?? [], [
                        'multiple_variants' => true,
                        'selected_variants' => $selectedVariants, // Lưu toàn bộ danh sách variants với quantity riêng
                        'variant_count' => count($selectedVariants),
                        'variant_codes' => $variantCodesText,
                        'variant_uuids' => $variantUuids,
                        'product_id' => $product->id,
                        'image' => $product->image,
                    ]);
                    
                    Cart::instance('shopping')->add($data);
                    $this->persistCartForAuthenticatedCustomer();
                    return true;
                }
                
                // Nếu không có multiple_variants, tiếp tục xử lý các luồng khác
                if (isset($payload['variant_price']) && $payload['variant_price'] !== '') {
                    // Luồng cũ: Single variant
                    $variantPrice = (float) $payload['variant_price'];
                    if ($variantPrice <= 0) {
                        throw new \Exception('Giá biến thể không hợp lệ');
                    }

                    $variantUuid     = $payload['variant_uuid']     ?? null;
                    $variantCode     = $payload['variant_code']     ?? null;
                    $variantSpec     = $payload['variant_spec']     ?? null;
                    $variantDelivery = $payload['variant_delivery'] ?? null;

                    // Sử dụng UUID nếu có, fallback sang code
                    $uniqueId = $variantUuid ?: $variantCode;
                    $data['id'] = $product->id . '_' . ($uniqueId ?: 'variant');
                    $data['name'] = $productDisplayName . ($variantCode ? ' - ' . $variantCode : '');
                    $data['price'] = $variantPrice;
                    $data['image'] = $product->image;
                    $data['options'] = array_merge($data['options'] ?? [], [
                        'variant_uuid'     => $variantUuid,
                        'variant_code'     => $variantCode,
                        'variant_spec'     => $variantSpec,
                        'variant_delivery' => $variantDelivery,
                        'image'            => $product->image,
                    ]);

                } elseif(isset($payload['attribute_id']) && count($payload['attribute_id'])){
                    $attributeId = sortAttributeId($payload['attribute_id']);
                    $variant = $this->productVariantRepository->findVariant($attributeId, $product->id, $language);
                    
                    if (!$variant) {
                        throw new \Exception('Biến thể sản phẩm không tồn tại');
                    }
                    
                    $variantPromotion = $this->promotionRepository->findPromotionByVariantUuid($variant->uuid);
                    $variantPrice = getVariantPrice($variant, $variantPromotion);

                    $data['id'] =  $product->id.'_'.$variant->uuid;
                    $data['name'] = $product->languages->first()->pivot->name.' '.$variant->languages()->first()->pivot->name;
                    $data['price'] = ($variantPrice['priceSale'] > 0) ? $variantPrice['priceSale'] : $variantPrice['price'];
                    $data['options'] = [
                        'attribute' => $payload['attribute_id'],
                    ];
                }else{
                    $product = $this->productService->combineProductAndPromotion([$product->id], $product, true); 
                    $price = getPrice($product);
                    $data['price'] = ($price['priceSale'] > 0) ? $price['priceSale'] : $price['price'];
                    $data['image'] = $product->image;
                    $data['options'] = array_merge($data['options'] ?? [], [
                        'image' => $product->image,
                    ]);
                }

                Log::info('Adding product to cart:', $data);
                Cart::instance('shopping')->add($data);
                $this->persistCartForAuthenticatedCustomer();

                return true;
            }catch(\Exception $e ){
                Log::error('CartService create error: ' . $e->getMessage(), [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ]);
                return false;
            }
        }

        public function update($request){
            try{
                $payload = $request->input();
                
                // Log để debug
                Log::info('CartService update called with payload:', $payload);
                
                // Validate quantity
                $qty = isset($payload['qty']) ? intval($payload['qty']) : 1;
                if ($qty < 1) $qty = 1;
                if ($qty > 999) $qty = 999;
                
                // Lấy cart item hiện tại để kiểm tra xem có phải variant không
                $cartItem = Cart::instance('shopping')->get($payload['rowId']);
                
                // ✅ LƯU Ý: PO code được lưu trong session với key 'po_code_{rowId}'
                // Khi update quantity, rowId không thay đổi nên PO code sẽ được bảo toàn tự động
                // Không cần xử lý thêm logic bảo toàn PO code ở đây
                
                // ✅ XỬ LÝ: Nếu là multiple_variants, không cho phép update quantity (phải update từng variant riêng)
                if ($cartItem && isset($cartItem->options['multiple_variants']) && $cartItem->options['multiple_variants']) {
                    // Với multiple_variants, không cho phép thay đổi quantity ở đây
                    // Quantity được quản lý trong selected_variants array
                    Log::info('Multiple variants cart item - quantity update not allowed', [
                        'rowId' => $payload['rowId']
                    ]);
                    // Giữ nguyên qty = 1 và không thay đổi gì
                    Cart::instance('shopping')->update($payload['rowId'], 1);
                } else {
                    // Không phải multiple_variants, cập nhật như bình thường
                    Cart::instance('shopping')->update($payload['rowId'], $qty);
                }
                
                $cartCaculate = $this->cartAndPromotion();
                $cartItem = Cart::instance('shopping')->get($payload['rowId']);
                
                // Tính subtotal: với multiple_variants, price đã bao gồm tổng giá của tất cả variants
                if ($cartItem && isset($cartItem->options['multiple_variants']) && $cartItem->options['multiple_variants']) {
                    $cartCaculate['cartItemSubTotal'] = $cartItem->price; // Price đã bao gồm tổng giá
                } else {
                    $cartCaculate['cartItemSubTotal'] = $cartItem->qty * $cartItem->price;
                }

                Log::info('Cart updated successfully:', [
                    'cartItem_qty' => $cartItem->qty,
                    'cartItem_price' => $cartItem->price,
                    'cartItemSubTotal' => $cartCaculate['cartItemSubTotal'],
                    'is_variant' => isset($cartItem->options['variant_uuid']) ? 'yes' : 'no',
                    'rowId' => $payload['rowId'],
                    'po_code_preserved' => session()->has('po_code_' . $payload['rowId']) ? 'yes' : 'no'
                ]);

                $this->persistCartForAuthenticatedCustomer();

                return $cartCaculate;
            }catch(\Exception $e ){
                Log::error('CartService update error: ' . $e->getMessage());
                return false;
            }
        }

        public function delete($request){
            try{
                $payload = $request->input();
                $rowId = $payload['rowId'];
                
                // Xóa mã PO khỏi session trước khi xóa sản phẩm
                $productKey = 'po_code_' . $rowId;
                session()->forget($productKey);
                
                Cart::instance('shopping')->remove($rowId);
                $cartCaculate = $this->cartAndPromotion();
                $this->persistCartForAuthenticatedCustomer();
                return $cartCaculate;
            }catch(\Exception $e ){
                Log::error('CartService delete error: ' . $e->getMessage());
                return false;
            }
        }


        public function order($request, $system){
            DB::beginTransaction();
            try{
                $payload = $this->request($request);
                $order = $this->orderRepository->create($payload, ['products']);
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
                    
                    $this->createOrderProduct($payload, $order, $request);
                    
                    // Xác định và lưu Vùng KV (distribution_id) ngay khi tạo đơn, kể cả online
                    // (production records online được tạo sau khi admin xác nhận, nhưng Vùng KV phải có ngay)
                    $this->saveDistributionIdToOrder($order);

                    // Tạo production records sau khi sản phẩm đã được thêm vào đơn hàng
                    // Chỉ tạo production records nếu KHÔNG phải thanh toán online
                    // Đơn hàng online sẽ tạo production records sau khi admin xác nhận thanh toán
                    if($payload['method'] !== 'online') {
                        $this->createProductionRecordsForOrder($order);
                    }

                    // Thông báo in-app: chạy sau DB::commit() để transaction đặt hàng kết thúc nhanh (tránh timeout).
                    
                    // Xử lý thanh toán bằng quỹ tích lũy ngay sau khi tạo order
                    if($payload['method'] === 'accumulated_fund' && $order->customer_id && isset($payload['accumulated_fund_amount'])) {
                        // Không sử dụng transaction riêng vì đã có transaction bên ngoài
                        $paymentResult = $this->accumulatedFundService->payForOrder(
                            $order->customer_id,
                            $order->id,
                            $payload['accumulated_fund_amount'],
                            false // Đã có transaction bên ngoài
                        );
                        
                        if(!$paymentResult['success']) {
                            throw new \Exception(__('messages.error.accumulated_fund_payment_failed') . ': ' . $paymentResult['message']);
                        }
                        
                        // Cập nhật trạng thái đơn hàng là đã thanh toán
                        // Giữ confirm = 'pending' để đơn hàng ở trạng thái "Mới đặt"
                        $this->orderRepository->update($order->id, [
                            'payment' => 'paid'
                        ]);
                        
                        Log::info('Accumulated fund payment completed', [
                            'order_id' => $order->id,
                            'amount' => $payload['accumulated_fund_amount'],
                            'transaction_code' => $paymentResult['transaction']->transaction_code ?? null
                        ]);
                    }
                    
                    // Xử lý thanh toán bằng TK Khuyến mãi ngay sau khi tạo order
                    if($payload['method'] === 'promotional_account' && $order->customer_id && isset($payload['promotional_account_amount'])) {
                        // Không sử dụng transaction riêng vì đã có transaction bên ngoài
                        $paymentResult = $this->promotionalAccountService->payForOrder(
                            $order->customer_id,
                            $order->id,
                            $payload['promotional_account_amount'],
                            false // Đã có transaction bên ngoài
                        );
                        
                        if(!$paymentResult['success']) {
                            throw new \Exception(__('messages.error.promotional_account_payment_failed') . ': ' . $paymentResult['message']);
                        }
                        
                        // Cập nhật trạng thái đơn hàng là đã thanh toán
                        // Giữ confirm = 'pending' để đơn hàng ở trạng thái "Mới đặt"
                        $this->orderRepository->update($order->id, [
                            'payment' => 'paid'
                        ]);
                        
                        Log::info('Promotional account payment completed', [
                            'order_id' => $order->id,
                            'amount' => $payload['promotional_account_amount'],
                            'transaction_code' => $paymentResult['transaction']->transaction_code ?? null
                        ]);
                    }
                    
                    // Gửi mail xác nhận đặt hàng và thanh toán thành công
                    // Logic gửi email:
                    // - online: Gửi OrderMail (xác nhận đặt hàng) khi tạo đơn, OrderPaymentSuccessMail khi admin xác nhận
                    // - debt: Gửi OrderPaymentSuccessMail (thanh toán thành công) khi tạo đơn
                    // - accumulated_fund: Gửi OrderPaymentSuccessMail (thanh toán thành công) khi tạo đơn
                    // - promotional_account: Gửi OrderPaymentSuccessMail (thanh toán thành công) khi tạo đơn
                    // - internal: Gửi OrderPaymentSuccessMail (thanh toán thành công) khi tạo đơn
                    
                    // Gửi email sau DB::commit() để không giữ transaction + lock trong lúc SMTP/QR (tránh timeout).
                    
                    // ✅ XÓA CÁC SẢN PHẨM ĐÃ CHỌN KHỎI GIỎ HÀNG SAU KHI TẠO ORDER THÀNH CÔNG
                    // NGOẠI TRỪ: Online payment - giữ giỏ hàng để user có thể cancel nếu không muốn thanh toán
                    if($payload['method'] !== 'online') {
                        try {
                            // ✅ Lấy danh sách rowIds được chọn từ request
                            $selectedRowIds = [];
                            $selectedCartItemsRaw = $request->input('selected_cart_items', '');
                            if (!empty($selectedCartItemsRaw)) {
                                if (is_string($selectedCartItemsRaw)) {
                                    $decoded = json_decode($selectedCartItemsRaw, true);
                                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                        $selectedRowIds = $decoded;
                                    }
                                } elseif (is_array($selectedCartItemsRaw)) {
                                    $selectedRowIds = $selectedCartItemsRaw;
                                }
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
                                        Log::warning('Failed to remove cart item after order creation', [
                                            'rowId' => $rowId,
                                            'error' => $e->getMessage()
                                        ]);
                                    }
                                }
                                Log::info('Selected cart items removed after order creation', [
                                    'order_id' => $order->id,
                                    'order_code' => $order->code,
                                    'method' => $payload['method'],
                                    'removed_count' => count($selectedRowIds),
                                    'removed_rowIds' => $selectedRowIds
                                ]);
                            } else {
                                // Nếu không có selectedRowIds, xóa toàn bộ giỏ hàng (fallback)
                                Cart::instance('shopping')->destroy();
                                Log::info('Cart destroyed (no selected items) after order creation', [
                                    'order_id' => $order->id,
                                    'order_code' => $order->code,
                                    'method' => $payload['method']
                                ]);
                            }
                            
                            if ($order->customer_id) {
                                $this->persistCartForCustomerId($order->customer_id);
                            }
                        } catch (\Exception $e) {
                            Log::error('Failed to remove cart items after order creation: ' . $e->getMessage(), [
                                'order_id' => $order->id
                            ]);
                        }
                        
                        // Cập nhật used_count cho voucher nếu có
                        $appliedVoucher = session('applied_voucher');
                        if ($appliedVoucher && isset($appliedVoucher['id'])) {
                            $this->updateVoucherUsage($appliedVoucher['id']);
                        }
                        
                        // Xóa voucher khỏi session sau khi tạo đơn hàng thành công
                        session()->forget('applied_voucher');
                    } else {
                        // Online payment: GIỮ NGUYÊN giỏ hàng và voucher
                        // Sẽ xóa khi user xác nhận thanh toán hoặc giữ lại khi user cancel
                        Log::info('Cart and voucher preserved for online payment', [
                            'order_id' => $order->id,
                            'order_code' => $order->code,
                            'method' => 'online'
                        ]);
                        // persistCart (online): sau DB::commit() — tránh kéo dài transaction + lock
                    }
                }
                DB::commit();

                if ($order->id > 0 && $order->customer_id) {
                    try {
                        $this->orderNotificationService->notifyOrderCreated($order->fresh());
                    } catch (\Throwable $e) {
                        Log::error('notifyOrderCreated after commit: ' . $e->getMessage(), [
                            'order_id' => $order->id,
                        ]);
                    }
                }
                if ($order->id > 0 && $order->customer_id && ($payload['method'] ?? '') === 'online') {
                    try {
                        $this->persistCartForCustomerId($order->customer_id);
                    } catch (\Throwable $e) {
                        Log::error('persistCartForCustomerId (online) after commit: ' . $e->getMessage(), [
                            'order_id' => $order->id,
                        ]);
                    }
                }

                $orderFresh = $order->fresh();
                // Thanh toán online: dispatch job gửi mail (queue) để HTTP response trả ngay,
                // không giữ kết nối browser trong lúc SMTP + Excel attachment chậm (tránh timeout 60s).
                if ($orderFresh && $payload['method'] === 'online') {
                    try {
                        \App\Jobs\SendOrderConfirmationMailJob::dispatch((int) $orderFresh->id)->afterResponse();
                        Log::info('SendOrderConfirmationMailJob dispatched', ['order_id' => $orderFresh->id]);
                    } catch (\Throwable $e) {
                        Log::error('Failed to dispatch SendOrderConfirmationMailJob, falling back to terminating()', [
                            'order_id' => $orderFresh->id,
                            'error' => $e->getMessage(),
                        ]);
                        $orderIdForMail = (int) $orderFresh->id;
                        $systemForMail = $system;
                        $cartService = $this;
                        app()->terminating(function () use ($cartService, $orderIdForMail, $systemForMail) {
                            if (function_exists('set_time_limit')) {
                                set_time_limit(0);
                            }
                            try {
                                $o = \App\Models\Order::query()->find($orderIdForMail);
                                if ($o && $o->method === 'online') {
                                    $cartService->sendOrderConfirmationMail($o, $systemForMail);
                                }
                            } catch (\Throwable $ex) {
                                Log::error('Deferred OrderMail (online payment): ' . $ex->getMessage(), [
                                    'order_id' => $orderIdForMail,
                                    'trace' => $ex->getTraceAsString(),
                                ]);
                            }
                        });
                    }
                }
                if ($orderFresh && in_array($payload['method'], ['debt', 'accumulated_fund', 'promotional_account', 'internal'], true)) {
                    // Dispatch async: sinh Excel + SMTP có thể > 60s, không giữ kết nối HTTP
                    \App\Jobs\SendOrderPaymentSuccessMailJob::dispatch(
                        (int) $orderFresh->id,
                        $payload['method']
                    )->afterResponse();
                }

                return [
                    'order' => $order,
                    'flag' => TRUE,
                ];
            }catch(\Exception $e ){
                DB::rollBack();
                Log::error('CartService order error: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);
                return [
                    'order' => null,
                    'flag' => false,
                    'error' => 'Có lỗi xảy ra khi tạo đơn hàng: ' . $e->getMessage() . '. Vui lòng thử lại hoặc liên hệ bộ phận hỗ trợ.',
                ];
            }
        }

        /**
         * Gửi email xác nhận đơn (OrderMail). Public để gọi sau response (online) hoặc từ job.
         */
        public function sendOrderConfirmationMail(\App\Models\Order $order, array $system): void
        {
            $this->mail($order, $system);
        }

        private function mail($order, $sytem){
            if (function_exists('set_time_limit')) {
                set_time_limit(0);
            }

            // ✅ Sử dụng email người đặt hàng, không phải email người nhận
            $to = $order->getPayerEmail();
            
            // Lấy danh sách email CC cho mail xác nhận đặt hàng (cố định Support@phusagenomics.com)
            $ccEmails = $this->getOrderConfirmationEmailCC($sytem);
            
            // ✅ Sử dụng dữ liệu từ order->products thay vì session cart (vì cart có thể đã bị xóa)
            $order->load(['products', 'productions']);
            
            // Tạo carts từ order products
            $carts = collect();
            foreach ($order->products as $index => $product) {
                $options = is_string($product->pivot->option) ? json_decode($product->pivot->option, true) : ($product->pivot->option ?? []);
                $carts->push((object)[
                    'name' => $product->pivot->name,
                    'qty' => (int)$product->pivot->qty,
                    'price' => (int)$product->pivot->price,
                    'priceOriginal' => (int)($product->pivot->priceOriginal ?? $product->pivot->price),
                    'subtotal' => (int)$product->pivot->price * (int)$product->pivot->qty,
                    'options' => $options ?? [],
                    'productKey' => $index, // Thêm productKey để tạo link đến trang chi tiết oligo
                ]);
            }
            
            // Lấy thông tin tính toán từ order (không dùng session cart)
            $cartData = is_string($order->cart) ? json_decode($order->cart, true) : ($order->cart ?? []);
            $promotionData = is_string($order->promotion) ? json_decode($order->promotion, true) : ($order->promotion ?? []);
            
            $cartCaculate = [
                'cartTotal' => $cartData['cartTotal'] ?? 0,
                'cartDiscount' => $promotionData['discount'] ?? 0,
                'cartTotalItems' => $carts->count()
            ];
            
            $cartPromotion = [
                'discount' => $promotionData['discount'] ?? 0,
                'selectedPromotion' => (object)[
                    'code' => $promotionData['code'] ?? '',
                    'name' => $promotionData['name'] ?? '',
                ]
            ];
            
            $data = [
                'order' => $order, 
                'carts' => $carts, 
                'cartCaculate' => $cartCaculate, 
                'cartPromotion' => $cartPromotion
            ];
            
            // Thêm QR code cho đơn hàng thanh toán online
            if($order->method === 'online' && $order->payment !== 'paid') {
                try {
                    // Đồng bộ với payment.blade.php
                    $transferContent = $order->fullname . ' thanh toan don hang #' . $order->code;
                    $cartTotal = (float) ($order->cart['cartTotal'] ?? 0);
                    $shippingFee = (float) ($order->shipping ?? 0);
                    $totalAmount = $cartTotal + $shippingFee;
                    $qrCodeSrc = null;

                    if (config('bank_transfer.qr_code.enabled', true)) {
                        if (config('bank_transfer.qr_code.use_vietqr', false)) {
                            $qrCodeSrc = \App\Helpers\PaymentQrCodeHelper::getDynamicVietQrUrlFromOrderInfo(
                                [
                                    'code' => $order->code,
                                    'created_at' => optional($order->created_at)->format('d/m/Y H:i'),
                                    'method' => $order->method,
                                ],
                                $totalAmount,
                                $transferContent,
                                300
                            );

                            if (!$qrCodeSrc) {
                                $vietQrString = config('bank_transfer.qr_code.vietqr_string');
                                if (!empty($vietQrString)) {
                                    $qrCodeSrc = \App\Helpers\PaymentQrCodeHelper::getQrCodeUrlFromVietQrString($vietQrString, 300, 'svg');
                                }
                            }
                        }

                        if (!$qrCodeSrc && config('bank_transfer.qr_code.use_api', false)) {
                            $bankInfo = config('bank_transfer.bank_name', '') . "\n"
                                . config('bank_transfer.account_number', '') . "\n"
                                . config('bank_transfer.account_holder', '') . "\n"
                                . "Số tiền: " . number_format($totalAmount) . "đ\n"
                                . "Nội dung: " . $transferContent;
                            $qrApiUrl = config('bank_transfer.qr_code.api_url', 'https://api.qrserver.com/v1/create-qr-code/');
                            $qrCodeSrc = $qrApiUrl . '?size=300x300&data=' . urlencode($bankInfo);
                        }

                        if (!$qrCodeSrc) {
                            $qrImagePath = config('bank_transfer.qr_code.image_path', '/images/qr-payment.png');
                            if ($qrImagePath && file_exists(public_path($qrImagePath))) {
                                $qrCodeSrc = asset($qrImagePath);
                            }
                        }
                    }

                    $data['hasQrCode'] = !empty($qrCodeSrc);
                    $data['qrCodeSrc'] = $qrCodeSrc;
                    $data['qrCodeDownloadUrl'] = $qrCodeSrc;
                    
                    Log::info('QR code generated for email', [
                        'order_id' => $order->id,
                        'qr_url' => $qrCodeSrc
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to generate QR code for email: ' . $e->getMessage(), [
                        'order_id' => $order->id
                    ]);
                    $data['hasQrCode'] = false;
                }
            }
            
            // Gửi email với nhiều CC (chỉ thêm CC emails hợp lệ)
            $mail = Mail::to($to);
            $validCCEmails = [];
            $invalidCCEmails = [];
            
            // Validate và thêm từng CC email
            foreach ($ccEmails as $ccEmail) {
                if (filter_var($ccEmail, FILTER_VALIDATE_EMAIL)) {
                    $validCCEmails[] = $ccEmail;
                    $mail->cc($ccEmail);
                } else {
                    $invalidCCEmails[] = $ccEmail;
                    Log::warning('Invalid CC email format, skipping', [
                        'order_id' => $order->id,
                        'cc_email' => $ccEmail
                    ]);
                }
            }
            
            try {
                $mail->send(new OrderMail($data));
                
                Log::info('OrderMail sent successfully', [
                    'order_id' => $order->id,
                    'order_code' => $order->code,
                    'to' => $to,
                    'valid_cc' => $validCCEmails,
                    'invalid_cc' => $invalidCCEmails
                ]);
                
                // Cảnh báo nếu có CC emails không hợp lệ
                if (!empty($invalidCCEmails)) {
                    Log::warning('Some CC emails were invalid and skipped', [
                        'order_id' => $order->id,
                        'invalid_cc_emails' => $invalidCCEmails
                    ]);
                }
            } catch (\Exception $mailEx) {
                // Nếu lỗi do CC email không hợp lệ trên server, thử gửi lại không có CC
                if (strpos($mailEx->getMessage(), '550') !== false || 
                    strpos($mailEx->getMessage(), 'No Such User') !== false) {
                    Log::warning('OrderMail failed with CC (server rejected), retrying without CC', [
                        'order_id' => $order->id,
                        'error' => $mailEx->getMessage(),
                        'cc_emails' => $validCCEmails
                    ]);
                    
                    // Gửi lại không có CC
                    Mail::to($to)->send(new OrderMail($data));
                    
                    Log::info('OrderMail sent successfully without CC', [
                        'order_id' => $order->id,
                        'to' => $to
                    ]);
                } else {
                    // Lỗi khác, throw lại để caller xử lý
                    throw $mailEx;
                }
            }
        }

        /**
         * Gửi mail thanh toán thành công
         * Dành cho các phương thức: debt, accumulated_fund, promotional_account
         * Visibility public để SendOrderPaymentSuccessMailJob có thể gọi được.
         */
        public function sendPaymentSuccessMail($order, $system, $paymentMethod){
            try {
                // ✅ Sử dụng email người đặt hàng, không phải email người nhận
                $to = $order->getPayerEmail();
                
                // Lấy danh sách email CC từ config (hỗ trợ nhiều email phân cách bởi dấu phẩy và CC theo nhóm sản phẩm)
                $ccEmails = $this->getOrderEmailCC($system, $order);
                
                // Load relationship cần thiết
                $order->load(['products', 'customer']);
                
                // Lấy mã PO từ order->po_codes thay vì transaction code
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
                
                // Nếu không có mã PO, fallback về transaction code hoặc order code
                if (empty($poCodeDisplay)) {
                    if($paymentMethod === 'accumulated_fund') {
                        // Tìm transaction gần nhất của đơn hàng này từ accumulated_fund
                        $transaction = \App\Models\AccumulatedFundTransaction::where('order_id', $order->id)
                            ->where('type', 'payment')
                            ->orderBy('created_at', 'desc')
                            ->first();
                        $poCodeDisplay = $transaction ? $transaction->transaction_code : '';
                    } elseif($paymentMethod === 'promotional_account') {
                        // Tìm transaction gần nhất của đơn hàng này từ promotional_account
                        $transaction = \App\Models\PromotionalAccountTransaction::where('order_id', $order->id)
                            ->where('type', 'payment')
                            ->orderBy('created_at', 'desc')
                            ->first();
                        $poCodeDisplay = $transaction ? $transaction->transaction_code : '';
                    } elseif($paymentMethod === 'debt') {
                        // Với công nợ, sử dụng order code làm mã tham chiếu
                        $poCodeDisplay = $order->code ?? $order->id;
                    }
                }
                
                // Thời gian thanh toán (lấy từ transaction hoặc created_at của order)
                $paidAt = now();
                
                // Gửi email thanh toán thành công với nhiều CC
                $mailable = new \App\Mail\OrderPaymentSuccessMail($order, $poCodeDisplay, $paidAt);
                if (!empty($ccEmails)) {
                    Mail::to($to)->cc($ccEmails)->send($mailable);
                } else {
                    Mail::to($to)->send($mailable);
                }
                
                Log::info('Payment success email sent', [
                    'order_id' => $order->id,
                    'order_code' => $order->code,
                    'payment_method' => $paymentMethod,
                    'po_code_display' => $poCodeDisplay,
                    'email_to' => $to,
                    'email_cc' => $ccEmails
                ]);
                
            } catch (\Exception $e) {
                Log::error('Failed to send payment success email: ' . $e->getMessage(), [
                    'order_id' => $order->id,
                    'payment_method' => $paymentMethod,
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }


        

        private function createOrderProduct($payload, $order, $request){
            $carts = Cart::instance('shopping')->content();
            $carts = $this->remakeCart($carts);
            $temp = [];
            
            // Lấy danh sách rowIds được chọn từ request
            $selectedRowIds = [];
            $selectedCartItemsRaw = $request->input('selected_cart_items', '');
            if (!empty($selectedCartItemsRaw)) {
                if (is_string($selectedCartItemsRaw)) {
                    $decoded = json_decode($selectedCartItemsRaw, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $selectedRowIds = $decoded;
                    }
                } elseif (is_array($selectedCartItemsRaw)) {
                    $selectedRowIds = $selectedCartItemsRaw;
                }
            }
            
            if(!is_null($carts)){
                foreach($carts as $key => $val){
                    // Nếu có danh sách items được chọn, chỉ xử lý các items đó
                    if (!empty($selectedRowIds) && !in_array($val->rowId, $selectedRowIds)) {
                        continue; // Bỏ qua items không được chọn
                    }
                    // Check if this is an oligo item
                    if (isset($val->options['type']) && $val->options['type'] === 'oligo') {
                        // Log oligo item data
                        Log::info('Processing oligo item:', [
                            'row_id' => $key,
                            'item_name' => $val->name,
                            'options' => $val->options
                        ]);
                        // Handle oligo sequences: pivot product_id must reference products.id
                        $temp[] = [
                            'product_id' => $val->options['product_id'] ?? 0,
                            'uuid' => null,
                            'name' => $val->name,
                            'qty' => $val->qty,
                            'price' => $val->price,
                            'priceOriginal' => $val->price,
                            'option' => json_encode($val->options), 
                        ];

                        // Update oligo sequence status for all sequences included in this cart line
                        if (!empty($val->options['oligo_ids']) && is_array($val->options['oligo_ids'])) {
                            \App\Models\OligoSequence::whereIn('id', $val->options['oligo_ids'])
                                ->update(['order_id' => $order->id, 'status' => 'processing']);
                        } elseif (isset($val->options['oligo_sequence_id'])) {
                            \App\Models\OligoSequence::where('id', $val->options['oligo_sequence_id'])
                                ->update(['order_id' => $order->id, 'status' => 'processing']);
                        }
                        
                        // ✅ OPTIMIZATION: Update oligo sequences with BULK operations
                        // Fix N+1 query - thay vì update từng sequence, collect và batch update
                        if (!empty($val->options['oligo_sequences']) && is_array($val->options['oligo_sequences'])) {
                            // Collect sequence IDs và data để batch update
                            $sequenceIds = [];
                            $bulkUpdateData = [];
                            
                            foreach ($val->options['oligo_sequences'] as $sequenceData) {
                                if (isset($sequenceData['oligo_sequence_id'])) {
                                    $sequenceIds[] = $sequenceData['oligo_sequence_id'];
                                    $bulkUpdateData[] = [
                                        'id' => $sequenceData['oligo_sequence_id'],
                                        'order_id' => $order->id,
                                        'status' => 'processing',
                                        'name' => $sequenceData['name'] ?? null,
                                        'sequence' => $sequenceData['sequence'] ?? null,
                                        'sequence_with_s' => $sequenceData['sequence_with_s'] ?? null,
                                        'length' => $sequenceData['length'] ?? null,
                                        'oligo_type' => $sequenceData['oligo_type'] ?? null,
                                        'oligo_form' => $sequenceData['oligo_form'] ?? null,
                                        'five_prime_mod' => $sequenceData['five_prime_mod'] ?? null,
                                        'three_prime_mod' => $sequenceData['three_prime_mod'] ?? null,
                                        's_count' => $sequenceData['s_count'] ?? 0,
                                        'od' => $sequenceData['od'] ?? '3+',
                                        'purity' => $sequenceData['purity'] ?? '3+',
                                        'yield' => $sequenceData['yield'] ?? '100%',
                                        'tat' => $sequenceData['tat'] ?? '48h',
                                        'customization' => $sequenceData['customization'] ?? 'Không',
                                        'unit_price' => $sequenceData['unit_price'] ?? 0,
                                        'surcharge' => $sequenceData['surcharge'] ?? 0,
                                        'dry_form_surcharge' => $sequenceData['dry_form_surcharge'] ?? 0,
                                        'item_surcharge' => $sequenceData['item_surcharge'] ?? 0,
                                        'total_price' => $sequenceData['total_price'] ?? 0,
                                        'base_price' => $sequenceData['base_price'] ?? 0,
                                        'sequence_price' => $sequenceData['sequence_price'] ?? 0,
                                        'modified_price' => $sequenceData['modified_price'] ?? 0,
                                        'product_type' => $sequenceData['product_type'] ?? null,
                                        'session_id' => $sequenceData['session_id'] ?? null,
                                        'probe' => $sequenceData['probe'] ?? null,
                                        'fluorescent_range' => $sequenceData['fluorescent_range'] ?? null,
                                        'quenching_range' => $sequenceData['quenching_range'] ?? null,
                                        'output_amount' => $sequenceData['output_amount'] ?? null,
                                        'updated_at' => now(),
                                    ];
                                }
                            }
                            
                            // ✅ Batch update với upsert (Laravel 8+)
                            // Nhanh hơn nhiều so với loop update
                            if (!empty($bulkUpdateData)) {
                                \App\Models\OligoSequence::upsert(
                                    $bulkUpdateData,
                                    ['id'], // unique key
                                    array_keys($bulkUpdateData[0]) // columns to update
                                );
                                
                                Log::info('Bulk updated OligoSequences (optimized)', [
                                    'count' => count($bulkUpdateData),
                                    'order_id' => $order->id,
                                    'sequence_ids' => $sequenceIds
                                ]);
                            }
                        }
                        
                        // Verify data consistency after update
                        $this->verifyOligoDataConsistency($val->options['oligo_sequences'] ?? [], $order->id);
                    } else {
                        // Handle regular products
                        $extract = explode('_', $val->id);
                        $temp[] = [
                            'product_id' => $extract[0],
                            'uuid' => ($extract[1]) ?? null,
                            'name' => $val->name,
                            'qty' => $val->qty,
                            'price' => $val->price,
                            'priceOriginal' => $val->priceOriginal,
                            'option' => json_encode($val->options), 
                        ];
                    }
                }     
            }
            $order->products()->sync($temp);
        }
        
        /**
         * Verify oligo data consistency between cart and database
         */
        private function verifyOligoDataConsistency($cartSequences, $orderId)
        {
            if (empty($cartSequences)) {
                return;
            }

            $ids = [];
            foreach ($cartSequences as $cartSequence) {
                if (! empty($cartSequence['oligo_sequence_id'])) {
                    $ids[] = (int) $cartSequence['oligo_sequence_id'];
                }
            }
            $ids = array_values(array_unique($ids));
            if ($ids === []) {
                return;
            }

            $byId = \App\Models\OligoSequence::whereIn('id', $ids)->get()->keyBy('id');

            foreach ($cartSequences as $cartSequence) {
                if (! isset($cartSequence['oligo_sequence_id'])) {
                    continue;
                }

                $sid = (int) $cartSequence['oligo_sequence_id'];
                $dbSequence = $byId->get($sid);
                if (! $dbSequence) {
                    Log::error('OligoSequence not found in database:', [
                        'oligo_sequence_id' => $sid,
                    ]);
                    continue;
                }

                $inconsistencies = [];
                if ($dbSequence->name !== ($cartSequence['name'] ?? null)) {
                    $inconsistencies[] = 'name';
                }
                if ($dbSequence->sequence !== ($cartSequence['sequence'] ?? null)) {
                    $inconsistencies[] = 'sequence';
                }
                if ($dbSequence->oligo_type !== ($cartSequence['oligo_type'] ?? null)) {
                    $inconsistencies[] = 'oligo_type';
                }
                if ($dbSequence->oligo_form !== ($cartSequence['oligo_form'] ?? null)) {
                    $inconsistencies[] = 'oligo_form';
                }
                if ($dbSequence->total_price != ($cartSequence['total_price'] ?? 0)) {
                    $inconsistencies[] = 'total_price';
                }

                if (! empty($inconsistencies)) {
                    Log::warning('Oligo data inconsistency detected:', [
                        'oligo_sequence_id' => $sid,
                        'order_id' => $orderId,
                        'inconsistencies' => $inconsistencies,
                    ]);
                }
            }
        }

        private function request($request){
            
            // Lấy danh sách rowIds được chọn từ request
            $selectedRowIds = [];
            $selectedCartItemsRaw = $request->input('selected_cart_items', '');
            if (!empty($selectedCartItemsRaw)) {
                if (is_string($selectedCartItemsRaw)) {
                    $decoded = json_decode($selectedCartItemsRaw, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $selectedRowIds = $decoded;
                    }
                } elseif (is_array($selectedCartItemsRaw)) {
                    $selectedRowIds = $selectedCartItemsRaw;
                }
            }
            
            // ✅ Sử dụng cartAndPromotion() để có giá trị đã trừ discount và tính VAT
            // Chỉ tính tổng tiền cho các items được chọn
            $cartCaculate = $this->cartAndPromotion($selectedRowIds);
            $cartPromotion = $this->cartPromotion($this->reCaculateCart($selectedRowIds)['cartTotal']);

            $payload = $request->except(['_token', 'voucher', 'create']);
            $payload['code'] = 0; // Giá trị tạm thời, sẽ được update = ID ngay sau khi tạo order
            // Lưu cart data với tổng đã trừ discount
            $payload['cart'] = [
                'cartTotal' => $cartCaculate['cartTotal'], // Đã trừ discount
                'cartSubtotal' => $cartCaculate['cartSubtotal'] ?? $cartCaculate['cartTotal'], // Tổng trước giảm giá
                'cartTotalItems' => $cartCaculate['cartTotalItems'] ?? 0,
                'selectedRowIds' => $selectedRowIds, // ✅ Lưu danh sách rowIds được chọn để sau này xóa đúng các sản phẩm
            ];
            
            // Tạo mã PO tự động hoặc sử dụng mã PO tùy chỉnh
            // Chỉ lấy products từ các items được chọn
            $products = $this->getProductsFromCart($selectedRowIds);
            $customerId = $request->input('customer_id') ?? (auth()->guard('customer')->id() ?? null);
            
            // Kiểm tra xem có mã PO tùy chỉnh từ request không
            $customPOCodesRaw = $request->input('po_codes', '');
            $customPOCodes = [];
            
            // Parse JSON if it's a JSON string
            if (is_string($customPOCodesRaw) && !empty($customPOCodesRaw)) {
                $decoded = json_decode($customPOCodesRaw, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $customPOCodes = $decoded;
                }
            } elseif (is_array($customPOCodesRaw)) {
                $customPOCodes = $customPOCodesRaw;
            }
            
            $hasCustomPOCodes = !empty($customPOCodes) && is_array($customPOCodes);
            
            // Debug: Log the received PO codes
            Log::info('Received PO codes:', [
                'raw' => $customPOCodesRaw,
                'parsed' => $customPOCodes,
                'products_count' => count($products),
                'hasCustomPOCodes' => $hasCustomPOCodes
            ]);
            
            if ($hasCustomPOCodes) {
                // Sử dụng mã PO tùy chỉnh từ khách hàng
                $poCodes = [];
                $productIndex = 0;
                
                foreach ($products as $product) {
                    if (isset($customPOCodes[$productIndex])) {
                        $customCode = trim($customPOCodes[$productIndex]);
                        
                        Log::info("Processing PO code for product {$productIndex}:", [
                            'customCode' => $customCode,
                            'isEmpty' => empty($customCode),
                            'productType' => $product['product_type'] ?? 'oligo',
                            'productId' => $product['id'] ?? null,
                            'productName' => $product['name'] ?? null
                        ]);
                        
                        // If custom code is provided and not empty, use it
                        // But reject XXX codes (preview codes)
                        if (!empty($customCode) && !str_contains($customCode, 'XXX')) {
                            $poCodes[] = [
                                'po_code' => $customCode,
                                'product_type' => $product['product_type'] ?? 'oligo',
                                'product_count' => 1,
                                'products' => [[
                                    'id' => $product['id'] ?? null,
                                    'name' => $product['name'] ?? null,
                                    'qty' => $product['qty'] ?? 1,
                                    'price' => $product['price'] ?? 0
                                ]]
                            ];
                            Log::info("Using custom PO code: {$customCode}");
                        } else {
                            // Generate auto code if custom code is empty or contains XXX
                            if (str_contains($customCode, 'XXX')) {
                                Log::info("Rejected XXX preview code, generating real sequence: {$customCode}");
                            } else {
                                Log::info("Empty custom code, generating auto PO code");
                            }
                            // Generate auto code - sequence tăng dần tự động
                            $autoCode = generatePOCode([$product], $customerId);
                            $poCodes[] = [
                                'po_code' => $autoCode,
                                'product_type' => $product['product_type'] ?? 'oligo',
                                'product_count' => 1,
                                'products' => [[
                                    'id' => $product['id'] ?? null,
                                    'name' => $product['name'] ?? null,
                                    'qty' => $product['qty'] ?? 1,
                                    'price' => $product['price'] ?? 0
                                ]]
                            ];
                            Log::info("Generated auto PO code: {$autoCode}");
                        }
                    } else {
                        // Generate auto code if no custom code provided - sequence tăng dần tự động
                        $autoCode = generatePOCode([$product], $customerId);
                        $poCodes[] = [
                            'po_code' => $autoCode,
                            'product_type' => $product['product_type'] ?? 'oligo',
                            'product_count' => 1,
                            'products' => [[
                                'id' => $product['id'] ?? null,
                                'name' => $product['name'] ?? null,
                                'qty' => $product['qty'] ?? 1,
                                'price' => $product['price'] ?? 0
                            ]]
                        ];
                        Log::info("No custom code provided, generated: {$autoCode}");
                    }
                    $productIndex++;
                }
            } else {
                // Tạo nhiều mã PO cho từng sản phẩm (auto-generated)
                // Mỗi sản phẩm sẽ có sequence tăng dần: 001, 002, 003...
                $poCodes = generateMultiplePOCodes($products, $customerId);
            }
            
            $payload['po_codes'] = $poCodes;
            
            // Giữ lại po_code cũ để tương thích (lấy mã PO đầu tiên không rỗng)
            $firstValidPOCode = '';
            foreach ($poCodes as $poData) {
                if (!empty($poData['po_code'])) {
                    $firstValidPOCode = $poData['po_code'];
                    break;
                }
            }
            $payload['po_code'] = $firstValidPOCode;
            
            // Debug: Log final PO codes
            Log::info('Final PO codes being saved:', [
                'po_codes' => $poCodes,
                'po_code' => $firstValidPOCode
            ]);
            $selectedPromo = $cartPromotion['selectedPromotion'] ?? null;
            $payload['promotion']['discount'] = $cartPromotion['discount'] ?? 0;
            $payload['promotion']['name'] = $selectedPromo?->name ?? '';
            $payload['promotion']['code'] = $selectedPromo?->code ?? '';
            $payload['promotion']['startDate'] = $selectedPromo?->startDate ?? '';
            $payload['promotion']['endDate'] = $selectedPromo?->endDate ?? '';
            
            // Thêm thông tin voucher nếu có
            $appliedVoucher = session('applied_voucher');
            if ($appliedVoucher) {
                $payload['promotion']['voucher_id'] = $appliedVoucher['id'] ?? null;
                $payload['promotion']['voucher_code'] = $appliedVoucher['code'] ?? '';
                $payload['promotion']['voucher_name'] = $appliedVoucher['name'] ?? '';
            }
            $payload['confirm'] = 'pending';
            $payload['delivery'] = 'pending';
            
            // Xử lý phương thức thanh toán mới
            $method = $request->input('method', 'online');
            $payload['method'] = $method;
            
            // Kiểm tra xem có checkbox "Giao hàng tới địa chỉ khác" không
            $differentShippingAddress = $request->has('different_shipping_address') && $request->input('different_shipping_address');
            
            if ($differentShippingAddress) {
                // Layout 2 cột: có thông tin thanh toán và giao hàng riêng biệt
                // ✅ FIX: Giữ email người đặt hàng trong order->email, không đổi thành shipping_email
                // Sử dụng thông tin giao hàng cho order chính (fullname, phone, address, company)
                // NHƯNG giữ email người đặt hàng để gửi email xác nhận đúng người
                $payload['fullname'] = $request->input('shipping_fullname');
                $payload['phone'] = $request->input('shipping_phone');
                // ✅ KHÔNG đổi email - giữ email người đặt hàng (từ request hoặc user account)
                // $payload['email'] giữ nguyên giá trị từ request (email người đặt hàng)
                $payload['address'] = $request->input('shipping_address');
                $payload['company'] = $request->input('shipping_company');
                $payload['province_id'] = $request->input('shipping_province_id');
                $payload['ward_id'] = $request->input('shipping_ward_id');
                
                // Lấy thông tin thanh toán từ user đã đăng nhập
                $user = Auth::guard('customer')->user();
                
                // ✅ Đảm bảo email trong payload là email người đặt hàng
                // Nếu user đã đăng nhập, ưu tiên email từ user account
                // Nếu không, dùng email từ request (đã có trong payload)
                if ($user && $user->email) {
                    $payload['email'] = $user->email;
                } else {
                    // Giữ email từ request (đã có trong payload từ $request->except)
                    // Nếu không có trong request, có thể lấy từ payment_info sau
                }
                
                // Lấy tên tỉnh/xã từ database cho cả payment và shipping
                $paymentProvince = null;
                $paymentWard = null;
                if ($user) {
                    if ($user->province_id) {
                        $paymentProvince = \App\Models\Province::where('code', $user->province_id)->first();
                    }
                    if ($user->ward_id) {
                        $paymentWard = \App\Models\Ward::where('code', $user->ward_id)->first();
                    }
                }
                
                $shippingProvince = \App\Models\Province::where('code', $request->input('shipping_province_id'))->first();
                $shippingWard = \App\Models\Ward::where('code', $request->input('shipping_ward_id'))->first();
                
                // Lưu thông tin thanh toán và giao hàng riêng biệt vào notes
                // ✅ Đảm bảo payment_info có email người đặt hàng
                $payerEmail = $user ? ($user->email ?? '') : ($request->input('email') ?? $payload['email'] ?? '');
                $payload['notes'] = [
                    'different_shipping_address' => true,
                    'payment_info' => [
                        'fullname' => $user ? $user->name : ($request->input('fullname') ?? ''),
                        'phone' => $user ? $user->phone : ($request->input('phone') ?? ''),
                        'email' => $payerEmail, // ✅ Email người đặt hàng
                        'address' => $user ? $user->address : ($request->input('address') ?? ''),
                        'company' => $user ? $user->vat_company : ($request->input('company') ?? ''),
                        'province_id' => $user ? $user->province_id : ($request->input('province_id') ?? ''),
                        'ward_id' => $user ? $user->ward_id : ($request->input('ward_id') ?? ''),
                        'province_name' => $paymentProvince ? $paymentProvince->name : '',
                        'ward_name' => $paymentWard ? $paymentWard->name : '',
                    ],
                    'shipping_info' => [
                        'fullname' => $request->input('shipping_fullname'),
                        'phone' => $request->input('shipping_phone'),
                        'email' => $request->input('shipping_email'),
                        'address' => $request->input('shipping_address'),
                        'company' => $request->input('shipping_company'),
                        'province_id' => $request->input('shipping_province_id'),
                        'ward_id' => $request->input('shipping_ward_id'),
                        'province_name' => $shippingProvince ? $shippingProvince->name : '',
                        'ward_name' => $shippingWard ? $shippingWard->name : '',
                    ]
                ];
            } else {
                // Layout 1 cột: sử dụng các field chính
                // Lưu ward_name vào notes để hiển thị sau này
                $wardId = $request->input('ward_id');
                $wardName = null;
                if ($wardId) {
                    $ward = \App\Models\Ward::where('code', $wardId)->first();
                    $wardName = $ward ? $ward->name : null;
                }
                $provinceId = $request->input('province_id');
                $provinceName = null;
                if ($provinceId) {
                    $province = \App\Models\Province::where('code', $provinceId)->first();
                    $provinceName = $province ? $province->name : null;
                }
                
                $payload['notes'] = [
                    'different_shipping_address' => false,
                    'ward_id' => $wardId,
                    'ward_name' => $wardName,
                    'province_name' => $provinceName,
                ];
            }
            
            // Xử lý xuất hóa đơn VAT
            // ✅ FIX: Đọc giá trị thực tế từ input (0 hoặc 1), không dùng has() vì has() trả về true khi field tồn tại bất kể giá trị
            $vatInvoiceValue = $request->input('vat_invoice');
            $vatInvoice = ($vatInvoiceValue === '1' || $vatInvoiceValue === 1) ? 1 : 0;
            $payload['vat_invoice'] = $vatInvoice;
            
            // Tính deadline xuất hóa đơn VAT (3 ngày từ ngày đặt hàng)
            if ($vatInvoice) {
                $payload['vat_invoice_deadline'] = now()->addDays(3);
                // Lưu thông tin xuất hóa đơn VAT
                $payload['tax_company_name'] = $request->input('tax_company_name');
                $payload['tax_code'] = $request->input('tax_code');
                $payload['tax_address'] = $request->input('tax_address');
            } else {
                $payload['vat_invoice_deadline'] = null;
                $payload['tax_company_name'] = null;
                $payload['tax_code'] = null;
                $payload['tax_address'] = null;
            }
            
            // Tính phí giao hàng dựa vào lựa chọn, vùng và ngưỡng miễn phí
            $shippingType = $request->input('delivery_type', 'standard');
            $freeThreshold = (int) getSystemConfig('shipping_free_threshold', env('SHIPPING_FREE_THRESHOLD', 0));
            // ✅ cartCaculate['cartTotal'] đã được trừ discount trong cartAndPromotion()
            $subtotalAfterDiscount = max($cartCaculate['cartTotal'], 0);
            $qualifiesFree = ($freeThreshold > 0) && ($subtotalAfterDiscount >= $freeThreshold);

            // Xác định province_id dùng để tính phí (ưu tiên địa chỉ giao hàng nếu checkbox được chọn)
            $differentShippingAddress = $request->input('different_shipping_address', false);
            if ($differentShippingAddress) {
                // Nếu checkbox "Giao hàng tới địa chỉ khác" được chọn, dùng shipping_province_id
                $shippingProvinceId = $request->input('shipping_province_id')
                    ?? null;
            } else {
                // Nếu không chọn, dùng province_id từ địa chỉ thanh toán
                $shippingProvinceId = $request->input('province_id')
                    ?? $payload['province_id']
                    ?? null;
            }

            $fee = $this->calculateRegionalShippingFee(
                $shippingType,
                $shippingProvinceId,
                $qualifiesFree
            );
            $payload['delivery_type'] = $shippingType; // Lưu vào field delivery_type trong DB
            $payload['shipping'] = $fee;
            
            // ✅ Giá sản phẩm đã bao gồm VAT, không cần tính VAT thêm
            $payload['vat_amount'] = 0;
            $payload['vat_rate'] = 0;
            
            // Tính tổng tiền cần thanh toán (tổng giỏ hàng - giảm giá + phí giao hàng)
            // Giá đã bao gồm VAT nên không cộng VAT nữa
            $totalAmount = $subtotalAfterDiscount + $fee;
            
            // Xử lý trạng thái thanh toán dựa trên phương thức
            switch($method) {
                case 'online':
                    $payload['payment'] = 'unpaid'; // Cần thanh toán trước
                    break;
                case 'debt':
                    // Lấy customer_id từ request hoặc từ user đăng nhập
                    $customerId = $request->input('customer_id') ?? (auth()->guard('customer')->id() ?? null);
                    
                    if(!$customerId) {
                        throw new \Exception('Bạn cần đăng nhập để sử dụng hình thức công nợ.');
                    }
                    
                    // Kiểm tra quyền công nợ
                    $customer = \App\Models\Customer::with('customer_catalogues')->find($customerId);
                    if(!$customer) {
                        throw new \Exception('Không tìm thấy thông tin khách hàng.');
                    }
                    
                    if(!$customer->customer_catalogues) {
                        throw new \Exception('Tài khoản của bạn chưa được phân nhóm. Vui lòng liên hệ admin để được hỗ trợ.');
                    }
                    
                    // Kiểm tra nhóm khách hàng có được phép công nợ không (debt_payment_days > 0)
                    $debtDays = (int)($customer->customer_catalogues->debt_payment_days ?? 0);
                    if($debtDays <= 0) {
                        throw new \Exception('Nhóm khách hàng của bạn không được phép sử dụng hình thức công nợ. Vui lòng chọn phương thức thanh toán khác.');
                    }
                    
                    $payload['payment'] = 'debt'; // Công nợ
                    $payload['debt_payment_deadline'] = now()->addDays($debtDays);
                    
                    Log::info('Debt payment method validated', [
                        'customer_id' => $customerId,
                        'customer_catalogue_id' => $customer->customer_catalogues->id,
                        'debt_days' => $debtDays,
                        'deadline' => $payload['debt_payment_deadline']
                    ]);
                    break;
                case 'accumulated_fund':
                    $payload['payment'] = 'fund'; // Quỹ tích luỹ
                    
                    // Kiểm tra số dư quỹ tích lũy
                    $customerId = $request->input('customer_id') ?? (auth()->guard('customer')->id() ?? null);
                    if($customerId) {
                        $balance = $this->accumulatedFundService->getBalance($customerId);
                        if($balance < $totalAmount) {
                            throw new \Exception(__('messages.error.accumulated_fund_insufficient_balance') . '. Số dư hiện tại: ' . number_format($balance) . ' VNĐ. Tổng thanh toán: ' . number_format($totalAmount) . ' VNĐ');
                        }
                        // Lưu tổng tiền để thanh toán sau
                        $payload['accumulated_fund_amount'] = $totalAmount;
                    } else {
                        throw new \Exception(__('messages.error.accumulated_fund_must_login'));
                    }
                    break;
                case 'promotional_account':
                    $payload['payment'] = 'promotional'; // TK khuyến mãi
                    // Không thể xuất hóa đơn VAT với TK khuyến mãi
                    if ($vatInvoice) {
                        $payload['vat_invoice'] = 0;
                        $payload['vat_invoice_deadline'] = null;
                    }
                    
                    // Kiểm tra số dư TK Khuyến mãi
                    $customerId = auth()->guard('customer')->id();
                    if($customerId) {
                        $balance = $this->promotionalAccountService->getBalance($customerId);
                        if($balance < $totalAmount) {
                            throw new \Exception(__('messages.error.promotional_account_insufficient_balance') . '. Số dư hiện tại: ' . number_format($balance) . ' VNĐ. Tổng thanh toán: ' . number_format($totalAmount) . ' VNĐ');
                        }
                        // Lưu tổng tiền để thanh toán sau
                        $payload['promotional_account_amount'] = $totalAmount;
                    } else {
                        throw new \Exception(__('messages.error.promotional_account_must_login'));
                    }
                    break;
                default:
                    $payload['payment'] = 'unpaid';
            }
            
            return $payload;
        }

        public function cartAndPromotion($selectedRowIds = null){
            $cartCaculate = $this->reCaculateCart($selectedRowIds);
            $cartPromotion = $this->cartPromotion($cartCaculate['cartTotal']);
            
            // ✅ Lưu tổng giá trị sản phẩm trước khi giảm giá (Thành tiền)
            $cartCaculate['cartSubtotal'] = $cartCaculate['cartTotal'];
            
            $cartCaculate['cartTotal'] = $cartCaculate['cartTotal'] - $cartPromotion['discount'];
            $cartCaculate['cartDiscount'] = $cartPromotion['discount'];
            
            // ✅ Giá sản phẩm đã bao gồm VAT, không cần tính VAT thêm
            $cartCaculate['vatAmount'] = 0;
            $cartCaculate['vatRate'] = 0;
            
            // Tổng tiền = subtotal sau giảm giá (đã bao gồm VAT)
            $cartCaculate['total'] = max($cartCaculate['cartTotal'], 0);

            return $cartCaculate;
        }

        public function reCaculateCart($selectedRowIds = null){
            $carts = Cart::instance('shopping')->content();
            $total = 0;
            $totalItems = 0;
            
            // Nếu có danh sách rowIds được chọn, chỉ tính các items đó
            if ($selectedRowIds && is_array($selectedRowIds) && count($selectedRowIds) > 0) {
                foreach($carts as $cart){
                    if (in_array($cart->rowId, $selectedRowIds)) {
                        $subtotal = $cart->price * $cart->qty;
                        $total = $total + $subtotal;
                        $totalItems++;
                    }
                }
            } else {
                // Tính tất cả items (tương thích ngược)
                foreach($carts as $cart){
                    $subtotal = $cart->price * $cart->qty;
                    $total = $total + $subtotal;
                }
                $totalItems = $carts->count(); // Số loại sản phẩm khác nhau thay vì tổng quantity
            }
            
            return [
                'cartTotal' => $total,
                'cartTotalItems' => $totalItems,
            ];
        }

        /**
         * Kiểm tra xem có sản phẩm nào trong giỏ hàng bắt buộc giao hàng Express không
         */
        public function hasRequireExpressDelivery($selectedRowIds = null): bool
        {
            $carts = Cart::instance('shopping')->content();
            
            // ✅ OPTIMIZATION: Collect tất cả product IDs trước để query một lần
            // Fix N+1 query problem - thay vì query từng product trong loop
            $productIds = [];
            foreach($carts as $cart){
                // ✅ Nếu có danh sách items được chọn, chỉ kiểm tra các items đó
                if (!empty($selectedRowIds) && is_array($selectedRowIds) && !in_array($cart->rowId, $selectedRowIds)) {
                    continue; // Bỏ qua items không được chọn
                }
                
                // Kiểm tra sản phẩm oligo
                if (isset($cart->options['type']) && $cart->options['type'] === 'oligo') {
                    if (isset($cart->options['product_id']) && $cart->options['product_id']) {
                        $productIds[] = (int) $cart->options['product_id'];
                    }
                } else {
                    // Kiểm tra sản phẩm thường
                    $extract = explode('_', $cart->id);
                    if (isset($extract[0]) && $extract[0]) {
                        $productIds[] = (int) $extract[0];
                    }
                }
            }
            
            // ✅ OPTIMIZATION: Query MỘT LẦN DUY NHẤT với whereIn + exists
            // Thay vì N queries (N = số sản phẩm), chỉ cần 1 query
            if (!empty($productIds)) {
                $hasExpressProduct = \App\Models\Product::whereIn('id', array_unique($productIds))
                    ->where('require_express_delivery', true)
                    ->exists();
                return $hasExpressProduct;
            }
            
            return false;
        }



        public function remakeCart($carts){
            $currentLanguageId = $this->resolveCurrentLanguageId();
            $cartId = $carts->pluck('id')->all();
            $temp = [];
            $objects = [];
            if(count($cartId)){
                foreach($cartId as $key => $val){
                    $extract = explode('_', $val);
                    if(count($extract) > 1){
                        $temp['variant'][] = $extract[1];
                    }else{
                        $temp['product'][] = $extract[0];
                    }
                }

                
                if(isset($temp['variant'])){
                    $objects['variants'] = $this->productVariantRepository->findByCondition(
                        [], true, [], ['id', 'desc'], ['whereIn' => $temp['variant'], 'whereInField' => 'uuid']
                    )->keyBy('uuid');

                    // Ensure product names can be refreshed for variant cart rows too.
                    $variantProductIds = $objects['variants']->pluck('product_id')->filter()->unique()->values()->all();
                    if (!empty($variantProductIds)) {
                        $temp['product'] = array_values(array_unique(array_merge($temp['product'] ?? [], $variantProductIds)));
                    }
                }
                
                if(isset($temp['product'])){
                    $objects['products'] = $this->productRepository->findByCondition(
                        [
                            config('apps.general.defaultPublish')
                        ], true, ['languages' => function($query) use ($currentLanguageId) {
                            $query->where('language_id', $currentLanguageId);
                        }], ['id', 'desc'], ['whereIn' => $temp['product'], 'whereInField' => 'id']
                    )->keyBy('id');
                }
            
                // ✅ OPTIMIZATION: Collect tất cả oligo product IDs và load MỘT LẦN
                // Fix N+1 query problem cho oligo products
                $oligoProductIds = [];
                foreach($carts as $cart){
                    if (isset($cart->options['type']) && $cart->options['type'] === 'oligo') {
                        if (isset($cart->options['product_id']) && $cart->options['product_id']) {
                            $oligoProductIds[] = (int) $cart->options['product_id'];
                        }
                    }
                }
                
                // Load tất cả oligo products một lần với eager loading
                if (!empty($oligoProductIds)) {
                    $objects['oligo_products'] = $this->productRepository->findByCondition(
                        [], 
                        true, 
                        ['languages' => function($query) use ($currentLanguageId) {
                            $query->where('language_id', $currentLanguageId);
                        }], 
                        ['id', 'desc'], 
                        ['whereIn' => array_unique($oligoProductIds), 'whereInField' => 'id']
                    )->keyBy('id');
                }

                foreach($carts as $keyCart => $cart){
                    $explode = explode('_', $cart->id);
                    $objectId = $explode[1] ?? $explode[0];
                    
                    // Kiểm tra nếu là sản phẩm oligo
                    if (isset($cart->options['type']) && $cart->options['type'] === 'oligo') {
                        // Lấy hình ảnh và tên thực tế của sản phẩm oligo
                        $productImage = '/frontend/resources/img/placeholder.jpg'; // Default
                        $realProductName = null;
                        
                        if (isset($cart->options['product_id']) && $cart->options['product_id']) {
                            $productId = (int) $cart->options['product_id'];
                            
                            // ✅ OPTIMIZATION: Lấy từ collection đã load thay vì query
                            if (isset($objects['oligo_products'][$productId])) {
                                $product = $objects['oligo_products'][$productId];
                                
                                // Update image
                                if ($product->image) {
                                    $productImage = $product->image;
                                    $cart->setImage($productImage);
                                }
                                
                                // Update product name - Store in options since setName() doesn't exist
                                if ($product->languages && !$product->languages->isEmpty()) {
                                    $realProductName = $product->languages->first()->pivot->name;
                                    // Store real name in options for later use
                                    $cart->options['real_name'] = $realProductName;
                                }
                                
                                Log::info('Oligo product updated (optimized)', [
                                    'cart_id' => $cart->id,
                                    'product_id' => $cart->options['product_id'],
                                    'product_image' => $productImage,
                                    'product_name' => $realProductName
                                ]);
                            } else {
                                Log::warning('Oligo product not found', [
                                    'cart_id' => $cart->id,
                                    'product_id' => $cart->options['product_id']
                                ]);
                            }
                        } else {
                            Log::warning('Oligo product has no product_id in options', [
                                'cart_id' => $cart->id,
                                'options' => $cart->options
                            ]);
                        }
                    } 
                    // ✅ Xử lý cho multiple variants
                    elseif (isset($cart->options['multiple_variants']) && $cart->options['multiple_variants']) {
                        // Lấy product_id từ cart ID (format: productId_multi_count_timestamp)
                        $productIdFromCart = (int) $explode[0];
                        
                        if (isset($objects['products'][$productIdFromCart])) {
                            $productItem = $objects['products'][$productIdFromCart];
                            $cart->setImage($productItem->image);
                            $localizedName = $this->resolveProductLanguageName($productItem, $currentLanguageId);
                            if ($localizedName) {
                                $cart->options['real_name'] = $localizedName;
                            }
                            
                            // ✅ Set require_express_delivery vào cart options
                            if (isset($productItem->require_express_delivery)) {
                                $options = $cart->options;
                                $options['require_express_delivery'] = (bool)$productItem->require_express_delivery;
                                $cart->options = $options;
                            }
                            
                            // Tính lại tổng giá từ variants (đảm bảo chính xác)
                            if (isset($cart->options['selected_variants']) && is_array($cart->options['selected_variants'])) {
                                $totalOriginalPrice = 0;
                                foreach ($cart->options['selected_variants'] as $variant) {
                                    // Giá đã bao gồm VAT từ frontend
                                    $totalOriginalPrice += (float) ($variant['price'] ?? 0);
                                }
                                $cart->setPriceOriginal($totalOriginalPrice);
                            } else {
                                $cart->setPriceOriginal($cart->price);
                            }
                        } else {
                            Log::warning('CartService: Không tìm thấy sản phẩm cho multiple variants', [
                                'cart_id' => $cart->id,
                                'product_id' => $productIdFromCart
                            ]);
                            $cart->setImage('/frontend/resources/img/placeholder.jpg')->setPriceOriginal($cart->price);
                        }
                    } 
                    elseif (isset($objects['variants'][$objectId])) {
                        $variantItem = $objects['variants'][$objectId];
                        $variantImage = explode(',' ,$variantItem->album)[0] ?? null;
                        $cart->setImage($variantImage)->setPriceOriginal($variantItem->price);
                        $variantProductId = (int) ($variantItem->product_id ?? 0);
                        if ($variantProductId > 0 && isset($objects['products'][$variantProductId])) {
                            $localizedName = $this->resolveProductLanguageName($objects['products'][$variantProductId], $currentLanguageId);
                            if ($localizedName) {
                                $cart->options['real_name'] = $localizedName;
                            }
                        }
                    } elseif (isset($objects['products'][$objectId])) {
                        $productItem = $objects['products'][$objectId];
                        $cart->setImage($productItem->image)->setPriceOriginal($productItem->price);
                        $localizedName = $this->resolveProductLanguageName($productItem, $currentLanguageId);
                        if ($localizedName) {
                            $cart->options['real_name'] = $localizedName;
                        }
                        
                        // ✅ Set require_express_delivery vào cart options
                        if (isset($productItem->require_express_delivery)) {
                            $options = $cart->options;
                            $options['require_express_delivery'] = (bool)$productItem->require_express_delivery;
                            $cart->options = $options;
                        }
                    } else {
                        // Log error khi không tìm thấy sản phẩm
                        Log::warning('CartService: Không tìm thấy sản phẩm với ID: ' . $objectId);
                        // Set default image nếu không tìm thấy sản phẩm
                        $cart->setImage('/frontend/resources/img/placeholder.jpg')->setPriceOriginal($cart->price);
                    }
                }

            }

            return $carts;
        }

        public function cartPromotion($cartTotal = 0){
            $maxDiscount = 0;
            $selectedPromotion = null;
            
            // Kiểm tra voucher từ session trước
            $appliedVoucher = session('applied_voucher');
            if ($appliedVoucher) {
                $voucherDiscount = $this->calculateVoucherDiscount($appliedVoucher, $cartTotal);
                if ($voucherDiscount > 0) {
                    return [
                        'discount' => $voucherDiscount,
                        'selectedPromotion' => (object) $appliedVoucher
                    ];
                }
            }
            
            // Nếu không có voucher, kiểm tra promotion theo tổng đơn hàng
            $promotions = $this->promotionRepository->getPromotionByCartTotal();
            if(!is_null($promotions)){
                foreach($promotions as $promotion){
                    $discount = $promotion->discountInformation['info'];
                    $amountFrom = $discount['amountFrom'] ?? [];
                    $amountTo = $discount['amountTo'] ?? [];
                    $amountValue = $discount['amountValue'] ?? [];
                    $amountType = $discount['amountType'] ?? [];


                    if(!empty($amountFrom) && count($amountFrom) == count($amountTo) && count($amountTo) == count($amountValue)){
                        for($i = 0; $i < count($amountFrom); $i++){
                            $currentAmountFrom = convert_price($amountFrom[$i]);
                            $currentAmountTo = convert_price($amountTo[$i]);
                            $currentAmountValue = convert_price($amountValue[$i]);
                            $currentAmountType = $amountType[$i];
                            if(($cartTotal > $currentAmountFrom && $cartTotal <= $currentAmountTo) || $cartTotal > $currentAmountTo){

                                if($currentAmountType == 'cash'){
                                    $maxDiscount = max($maxDiscount, $currentAmountValue);
                                }else if($currentAmountType == 'percent'){
                                    $discountValue = ($currentAmountValue/100)*$cartTotal;
                                    $maxDiscount = max($maxDiscount, $discountValue);
                                }
                                $selectedPromotion = $promotion;
                            }

                        }
                    }
                }
            }
            return [
                'discount' => $maxDiscount,
                'selectedPromotion' => $selectedPromotion
            ];
        }
        
        private function calculateVoucherDiscount($voucher, $cartTotal)
        {
            $discountValue = $voucher['discountValue'] ?? 0;
            $discountType = $voucher['discountType'] ?? 'percent';
            $maxDiscountValue = $voucher['maxDiscountValue'] ?? 0;
            
            if ($discountType === 'cash') {
                $discount = $discountValue;
            } else if ($discountType === 'percent') {
                $discount = ($discountValue / 100) * $cartTotal;
            } else {
                $discount = 0;
            }
            
            // Áp dụng giới hạn tối đa nếu có
            if ($maxDiscountValue > 0) {
                $discount = min($discount, $maxDiscountValue);
            }
            
            return $discount;
        }
        
        private function updateVoucherUsage($voucherId)
        {
            try {
                $voucher = $this->promotionRepository->findById($voucherId);
                if ($voucher && $voucher->method === 'voucher') {
                    $voucher->increment('used_count');
                }
            } catch (\Exception $e) {
                Log::error('Error updating voucher usage: ' . $e->getMessage());
            }
        }
        
        /**
         * Get product type from oligo type
         */
        private function getProductTypeFromOligoType($oligoType)
        {
            // Use OligoSequence model method for consistent mapping
            return \App\Models\OligoSequence::mapOligoTypeToProductType($oligoType);
        }
        
        /**
         * Get real product name from database
         * Cải thiện để tìm sản phẩm oligo linh hoạt hơn - không phụ thuộc vào product_id cụ thể
         */
        private function getRealProductName($productId, $language = 1, $productType = null)
        {
            try {
                // Nếu có product_id hợp lệ, tìm sản phẩm trực tiếp
                if ($productId && $productId > 0) {
                    $product = $this->productRepository->findById((int) $productId, ['*'], [
                        'languages' => function($query) use ($language) {
                            $query->where('language_id', $language);
                        }
                    ]);
                    
                    if ($product && $product->languages && !$product->languages->isEmpty()) {
                        return $product->languages->first()->pivot->name;
                    }
                }
                
                // Fallback: Nếu không tìm thấy qua product_id, tìm sản phẩm oligo qua product_type và canonical
                // Điều này đảm bảo hệ thống vẫn hoạt động khi sản phẩm bị xóa và thêm lại
                if ($productType) {
                    // Xác định canonical dựa trên product_type
                    $canonicalMap = [
                        'premium' => 'oligo-tubes',
                        'long' => 'oligo-tubes',
                        'hiod' => 'oligo-tubes',
                        'genomic' => 'oligo-plate',
                        'gspga' => 'oligo-plate',
                        'osp' => 'oligo-plate',
                        'probe' => 'oligo-modification',
                        'endo_exo' => 'oligo-modification',
                        'single_fluor' => 'oligo-modification',
                    ];
                    
                    $canonical = $canonicalMap[$productType] ?? 'oligo-tubes';
                    
                    // Tìm sản phẩm oligo đầu tiên trong catalogue phù hợp
                    $product = \App\Models\Product::whereHas('product_catalogues', function($query) use ($canonical) {
                        $query->where('canonical', $canonical);
                    })->with(['languages' => function($query) use ($language) {
                        $query->where('language_id', $language);
                    }])->first();
                    
                    if ($product && $product->languages && !$product->languages->isEmpty()) {
                        return $product->languages->first()->pivot->name;
                    }
                }
                
                return null;
            } catch (\Exception $e) {
                Log::error('Error getting real product name: ' . $e->getMessage());
                return null;
            }
        }

        private function resolveCurrentLanguageId(): int
        {
            $locale = strtolower((string) app()->getLocale());
            $canonicalCandidates = [$locale];
            if ($locale === 'vn') $canonicalCandidates[] = 'vi';
            if ($locale === 'vi') $canonicalCandidates[] = 'vn';

            $languageId = \App\Models\Language::query()
                ->whereIn(DB::raw('LOWER(TRIM(canonical))'), array_unique($canonicalCandidates))
                ->value('id');

            return (int) ($languageId ?: 1);
        }

        private function resolveProductLanguageName($product, int $languageId): ?string
        {
            if (!$product || !isset($product->languages) || $product->languages->isEmpty()) {
                return null;
            }

            $localized = $product->languages->first(function ($lang) use ($languageId) {
                return (int) ($lang->pivot->language_id ?? 0) === $languageId;
            });

            if ($localized && !empty($localized->pivot->name)) {
                return $localized->pivot->name;
            }

            return $product->languages->first()->pivot->name ?? null;
        }
        
        /**
         * Get product display name
         */
        private function getProductDisplayName($productType)
        {
            $nameMap = [
                'premium' => 'Premium Oligo Tubes',
                'long' => 'Long Oligo Tubes',
                'hiod' => 'HiOD Oligo Tubes', 
                'genomic' => 'Genomic Oligo Tubes',
                'gspga' => 'GSPGA Oligo Tubes',
                'osp' => 'OSP Oligo Tubes',
                'probe' => 'Taqman Probe',
                'endo_exo' => 'Endo-Exo Modification',
                'single_fluor' => 'Single Fluorescence Oligo'
            ];
            
            return $nameMap[$productType] ?? 'Oligo Product';
        }
        
        /**
         * Lấy danh sách sản phẩm từ giỏ hàng để tạo mã PO
         * ✅ OPTIMIZED: Bulk load products để tránh N+1 query
         * @param array|null $selectedRowIds Danh sách rowIds được chọn (nếu có)
         */
        private function getProductsFromCart($selectedRowIds = null)
        {
            $products = [];
            $carts = Cart::instance('shopping')->content();
            
            // ✅ OPTIMIZATION STEP 1: Collect tất cả product IDs trước để bulk load
            $productIds = [];
            foreach ($carts as $cartItem) {
                // Nếu có danh sách items được chọn, chỉ xử lý các items đó
                if (!empty($selectedRowIds) && !in_array($cartItem->rowId, $selectedRowIds)) {
                    continue; // Bỏ qua items không được chọn
                }
                $productId = $cartItem->id;
                if (is_string($productId) && strpos($productId, '_') !== false) {
                    $productId = explode('_', $productId)[0];
                }
                $productId = (int) $productId;
                if ($productId > 0) {
                    $productIds[] = $productId;
                }
            }
            
            // ✅ OPTIMIZATION STEP 2: Bulk load ALL products trong 1 query duy nhất
            $dbProducts = collect();
            if (!empty($productIds)) {
                $dbProducts = \App\Models\Product::whereIn('id', array_unique($productIds))
                    ->with('productCatalogue')
                    ->select(['id', 'product_catalogue_id'])
                    ->get()
                    ->keyBy('id');
                    
                Log::info('Bulk loaded products for cart', [
                    'product_count' => $dbProducts->count(),
                    'product_ids' => array_unique($productIds)
                ]);
            }
            
            // ✅ OPTIMIZATION STEP 3: Loop để map data (KHÔNG CÓ query trong loop)
            foreach ($carts as $cartItem) {
                // ✅ Nếu có danh sách items được chọn, chỉ xử lý các items đó
                if (!empty($selectedRowIds) && !in_array($cartItem->rowId, $selectedRowIds)) {
                    continue; // Bỏ qua items không được chọn
                }
                
                $product = [
                    'id' => $cartItem->id,
                    'name' => $cartItem->name,
                    'qty' => $cartItem->qty,
                    'price' => $cartItem->price,
                    'options' => $cartItem->options,
                ];
                
                // Parse product ID
                $productId = $cartItem->id;
                if (is_string($productId) && strpos($productId, '_') !== false) {
                    $productId = explode('_', $productId)[0];
                }
                $productId = (int) $productId;
                
                // ✅ Lấy product data từ preloaded collection (không query)
                $dbProduct = null;
                if ($productId > 0 && isset($dbProducts[$productId])) {
                    $dbProduct = $dbProducts[$productId];
                }
                
                // Kiểm tra nếu là sản phẩm oligo
                if (isset($cartItem->options['oligo_sequences']) && is_array($cartItem->options['oligo_sequences'])) {
                    $product['oligo_sequences'] = $cartItem->options['oligo_sequences'];
                    $product['product_type'] = 'oligo';
                    
                    // ✅ Lấy product_catalogue_id từ preloaded data
                    if ($dbProduct && $dbProduct->product_catalogue_id) {
                        $product['product_catalogue_id'] = $dbProduct->product_catalogue_id;
                    }
                } else {
                    // Sản phẩm thường - lấy product_catalogue_id + product_type từ preloaded data
                    if ($dbProduct) {
                        if ($dbProduct->product_catalogue_id) {
                            $product['product_catalogue_id'] = $dbProduct->product_catalogue_id;
                        }
                        
                        // Ưu tiên lấy product_type từ ProductCatalogue nếu có
                        if ($dbProduct->productCatalogue && $dbProduct->productCatalogue->product_type) {
                            $product['product_type'] = strtolower($dbProduct->productCatalogue->product_type);
                        }
                    }
                }
                
                // Nếu options có product_type thì override (trường hợp đặc biệt)
                if (isset($cartItem->options['product_type'])) {
                    $product['product_type'] = $cartItem->options['product_type'];
                }
                
                // Fallback cuối cùng: nếu tới đây vẫn chưa có product_type thì xác định theo tên sản phẩm
                if (!isset($product['product_type'])) {
                    $product['product_type'] = determineProductTypeFromName($cartItem->name);
                }
                
                // Lấy mã PO đã có sẵn từ session cho sản phẩm này
                $productKey = 'po_code_' . $cartItem->rowId;
                if (session()->has($productKey)) {
                    $product['existing_po_code'] = session($productKey);
                }
                
                $products[] = $product;
            }
            
            return $products;
        }
        
        /**
         * Tính phí đóng gói cho một group oligo
         */
        private function calculatePackagingFeeForGroup($productType, $subtotal)
        {
            try {
                // Lấy thông tin phí đóng gói từ database
                $packagingFeeSetting = \App\Models\OligoSetting::where('product_type', $productType)->first();
                
                if ($packagingFeeSetting) {
                    $threshold = $packagingFeeSetting->packaging_fee_threshold ?? 0;
                    $fee = $packagingFeeSetting->packaging_fee ?? 0;
                    
                    // Áp dụng phí đóng gói nếu subtotal < threshold
                    return ($subtotal < $threshold) ? $fee : 0;
                }
                
                return 0;
                
            } catch (\Exception $e) {
                Log::error('Calculate packaging fee for group error: ' . $e->getMessage());
                return 0;
            }
        }

        /**
         * Tạo production records cho đơn hàng
         */
        private function createProductionRecordsForOrder($order): void
        {
            try {
                Log::info('Creating production records for order in CartService', [
                    'order_id' => $order->id,
                    'order_code' => $order->code
                ]);

                // Lấy sản phẩm trong đơn hàng
                $products = $order->products;
                
                if ($products->isEmpty()) {
                    Log::warning('No products found in order for production creation', [
                        'order_id' => $order->id,
                        'order_code' => $order->code
                    ]);
                    return;
                }

                $createdCount = 0;

                // Xác định distribution_id một lần trước vòng lặp (tránh N query + N lock)
                $distributionId = $this->determineDistributionId($order);

                // Ghi distribution_id vào orders.notes một lần trước vòng lặp
                if ($distributionId && empty(data_get($order->notes, 'distribution_id'))) {
                    $notes = is_array($order->notes) ? $order->notes : (json_decode($order->notes, true) ?? []);
                    $notes['distribution_id'] = $distributionId;
                    \App\Models\Order::where('id', $order->id)->update(['notes' => json_encode($notes)]);
                    $order->notes = $notes;
                }

                // Tạo production record cho TỪNG order_product (pivot record)
                // Check duplicate cho TỪNG order_product với po_code cụ thể để tránh tạo trùng
                foreach ($products as $productIndex => $product) {
                    // Lấy order_product_id để phân biệt các order_product trùng nhau
                    $orderProductId = $product->pivot->id ?? null;
                    
                    // Lấy thông tin từ pivot table
                    $quantity = $product->pivot->qty ?? 1;
                    
                    // Tìm mã PO đúng cho sản phẩm này theo THỨ TỰ XUẤT HIỆN trong po_codes array
                    $poCode = $this->findPOCodeForProduct($order, $product->id, $orderProductId, $productIndex);
                    
                    // Check duplicate cho TỪNG order_product với po_code cụ thể
                    $existingProduction = \App\Models\Production::where('order_id', $order->id)
                        ->where('product_id', $product->id)
                        ->where('po_code', $poCode)
                        ->first();
                    
                    if ($existingProduction) {
                        Log::info('Production record already exists for order_product with PO code', [
                            'order_id' => $order->id,
                            'product_id' => $product->id,
                            'order_product_id' => $orderProductId,
                            'po_code' => $poCode,
                            'existing_production_id' => $existingProduction->id
                        ]);
                        continue;
                    }
                    
                    // Lấy product_type từ pivot option
                    $productType = null;
                    if (isset($product->pivot->option)) {
                        $option = is_string($product->pivot->option) 
                            ? json_decode($product->pivot->option, true) 
                            : $product->pivot->option;
                        $productType = $option['product_type'] ?? null;
                    }
                    
                    // Xác định group dựa trên product type từ option
                    $group = $this->determineGroup($product);
                    
                    // Tạo production record cho order_product này
                    $production = \App\Models\Production::create([
                        'order_id' => $order->id,
                        'customer_id' => $order->customer_id,
                        'product_id' => $product->id,
                        'po_code' => $poCode,
                        'quantity' => $quantity,
                        'group' => $group,
                        'product_type' => $productType,
                        'status' => 'pending',
                        'branch' => 'main',
                        'distribution_id' => $distributionId,
                    ]);
                    
                    $createdCount++;
                    
                    Log::info('Production record created via CartService', [
                        'production_id' => $production->id,
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'order_product_id' => $orderProductId,
                        'quantity' => $quantity,
                        'po_code' => $poCode,
                        'product_type' => $productType
                    ]);
                }
                
                Log::info('Production records creation completed in CartService', [
                    'order_id' => $order->id,
                    'created_count' => $createdCount
                ]);
                
            } catch (\Exception $e) {
                Log::error('Failed to create production records in CartService', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        /**
         * Tìm mã PO đúng cho sản phẩm từ po_codes array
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
            
            // ✅ ƯU TIÊN 4: Match đơn giản theo product_id (fallback - có thể không chính xác nếu có nhiều sản phẩm trùng)
            if ($order->po_codes && is_array($order->po_codes)) {
                foreach ($order->po_codes as $poData) {
                    if (isset($poData['products']) && is_array($poData['products'])) {
                        foreach ($poData['products'] as $productInfo) {
                            if (isset($productInfo['id']) && $productInfo['id'] == $productId) {
                                return $poData['po_code'];
                            }
                        }
                    }
                }
            }
            
            // Fallback: sử dụng po_code cũ (single string)
            return $order->po_code ?? '';
        }

        /**
         * Xác định group dựa trên tên sản phẩm
         */
        private function determineGroup($product): string
        {
            // Ưu tiên lấy product_type từ pivot option (chính xác nhất)
            if (isset($product->pivot) && isset($product->pivot->option)) {
                $option = is_string($product->pivot->option) 
                    ? json_decode($product->pivot->option, true) 
                    : $product->pivot->option;
                
                if (isset($option['product_type'])) {
                    $productType = $option['product_type'];
                    
                    // Map product_type to group
                    $oligoTypes = ['premium', 'long', 'hiod', 'genomic', 'osp', 'gspga', 'endo_exo', 'single_fluor', 'probe'];
                    if (in_array($productType, $oligoTypes)) {
                        return 'oligo';
                    }
                    
                    // Các loại khác
                    if ($productType === 'bio') return 'bio';
                    if ($productType === 'service') return 'service';
                    if ($productType === 'equipment') return 'equipment';
                }
            }
            
            // Fallback: Kiểm tra tên sản phẩm từ pivot hoặc product
            $name = isset($product->pivot->name) ? $product->pivot->name : $product->name;
            $nameLower = strtolower($name ?? '');
            
            // Kiểm tra nếu là oligo product
            if (strpos($nameLower, 'oligo') !== false || 
                strpos($nameLower, 'primer') !== false ||
                strpos($nameLower, 'probe') !== false) {
                return 'oligo';
            }
            
            // Kiểm tra các loại sản phẩm khác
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
            
            // Mặc định
            return 'general';
        }

        /**
         * Xác định Vùng KV xử lý dựa trên ghi chú đơn hàng hoặc địa chỉ.
         * Sử dụng province_ids từ distribution để xác định
         */
        private function determineDistributionId($order): ?int
        {
            try {
                // Ưu tiên lấy từ notes nếu có
                $notes = $order->notes ?? [];
                if (is_string($notes)) {
                    $decodedNotes = json_decode($notes, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $notes = $decodedNotes;
                    }
                }

                if (is_array($notes) && !empty($notes['distribution_id'])) {
                    return (int) $notes['distribution_id'];
                }

                // Nếu không có province_id, trả về mặc định
                if (!$order->province_id) {
                    return $this->getDefaultDistributionId();
                }

                // Chuẩn hóa province_id về format 2 chữ số
                $provinceId = str_pad($order->province_id, 2, '0', STR_PAD_LEFT);

                // Tìm Vùng KV có province_ids chứa province_id của order
                // Cache 10 phút — bảng distributions hiếm khi thay đổi
                $distributions = \Illuminate\Support\Facades\Cache::remember(
                    'distributions_published',
                    600,
                    fn () => Distribution::where('publish', 2)->get()
                );
                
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
                return $this->getDefaultDistributionId();
            } catch (\Exception $e) {
                Log::error('CartService determineDistributionId failed', [
                    'order_id' => $order->id ?? null,
                    'error' => $e->getMessage()
                ]);
                return $this->getDefaultDistributionId();
            }
        }

        private function getDefaultDistributionId(): ?int
        {
            static $defaultDistributionId = null;

            if ($defaultDistributionId !== null) {
                return $defaultDistributionId;
            }

            $defaultDistributionId = \Illuminate\Support\Facades\Cache::remember(
                'distributions_default_id',
                600,
                fn () => Distribution::where('publish', 2)->orderBy('id', 'ASC')->value('id')
            );

            return $defaultDistributionId;
        }

        /**
         * Xác định Vùng KV và lưu vào orders.notes.distribution_id.
         * distribution_id_virtual là generated column, sẽ tự đồng bộ từ notes.
         */
        private function saveDistributionIdToOrder($order): void
        {
            try {
                $distributionId = $this->determineDistributionId($order);
                if (! $distributionId) {
                    return;
                }

                $notes = $order->notes ?? [];
                if (is_string($notes)) {
                    $notes = json_decode($notes, true) ?? [];
                }

                if (empty($notes['distribution_id'])) {
                    $notes['distribution_id'] = $distributionId;
                    $order->notes = $notes;
                    \App\Models\Order::where('id', $order->id)->update(['notes' => json_encode($notes)]);

                    Log::info('Distribution ID synced to order', [
                        'order_id'        => $order->id,
                        'distribution_id' => $distributionId,
                        'updated_fields'  => ['notes'],
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error('saveDistributionIdToOrder failed', [
                    'order_id' => $order->id ?? null,
                    'error'    => $e->getMessage(),
                ]);
            }
        }

        /**
         * Tính phí ship theo vùng và loại giao hàng.
         * Quy tắc:
         * - Vùng Bắc (01-18): standard 50k, express 100k
         * - Vùng Trung/Nam (còn lại): standard 30k, express 50k
         * - Áp dụng ngưỡng miễn phí nếu đủ điều kiện
         */
        private function calculateRegionalShippingFee(string $shippingType, ?string $provinceId, bool $qualifiesFree): int
        {
            if ($qualifiesFree) {
                return 0;
            }

            // Danh sách tỉnh miền Bắc (theo mã province_id dạng 2 chữ số)
            $mienBac = ['01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18'];

            $provinceCode = $provinceId ? str_pad((string) $provinceId, 2, '0', STR_PAD_LEFT) : null;
            $isMienBac = $provinceCode && in_array($provinceCode, $mienBac, true);

            if ($isMienBac) {
                // Miền Bắc
                if ($shippingType === 'express') {
                    $fee = getSystemConfig('shipping_mien_bac_express', null);
                    // Nếu chưa có cấu hình trong database, trả về 0 (không fallback về env)
                    return $fee !== null ? (int) $fee : 0;
                }
                $fee = getSystemConfig('shipping_mien_bac_standard', null);
                return $fee !== null ? (int) $fee : 0;
            }

            // Miền Trung/Nam (lấy Quảng Trị làm mốc, còn lại coi chung)
            if ($shippingType === 'express') {
                $fee = getSystemConfig('shipping_mien_trung_nam_express', null);
                return $fee !== null ? (int) $fee : 0;
            }
            $fee = getSystemConfig('shipping_mien_trung_nam_standard', null);
            return $fee !== null ? (int) $fee : 0;
        }

        protected function persistCartForAuthenticatedCustomer(): void
        {
            if (!auth()->guard('customer')->check()) {
                return;
            }

            $this->persistCartForCustomerId((int) auth()->guard('customer')->id());
        }

        public function persistCartForCustomerId(int $customerId): void
        {
            $this->upsertStoredCart($customerId);
        }

        public function restoreCartForCustomerId(int $customerId): void
        {
            $this->attemptRestoreCart($customerId);
        }

        private function upsertStoredCart(int $customerId): void
        {
            $cartInstance = Cart::instance('shopping');
            $instanceName = $cartInstance->currentInstance();
            $table = config('cart.database.table', 'shopping_cart');

            try {
                DB::table($table)
                    ->where('identifier', $customerId)
                    ->where('instance', $instanceName)
                    ->delete();

                $content = $cartInstance->content();
                if (method_exists($content, 'isEmpty') ? $content->isEmpty() : $content->count() === 0) {
                    return;
                }

                $cartInstance->store($customerId);
            } catch (CartAlreadyStoredException $e) {
                Log::warning('Cart already stored when attempting to persist', [
                    'customer_id' => $customerId,
                    'instance' => $instanceName,
                    'message' => $e->getMessage(),
                ]);
            } catch (\Throwable $e) {
                Log::error('Failed to persist shopping cart', [
                    'customer_id' => $customerId,
                    'instance' => $instanceName,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        private function attemptRestoreCart(int $customerId): void
        {
            try {
                Cart::instance('shopping')->restore($customerId);
            } catch (\Throwable $e) {
                Log::error('Failed to restore shopping cart', [
                    'customer_id' => $customerId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        /**
         * Tính số lượng plate từ position của các sequences
         * Position format: "1 A01", "2 B05", etc. (plate_number well_position)
         */
        private function calculatePlateCount(array $sequences): int
        {
            $plateNumbers = [];
            
            foreach ($sequences as $sequence) {
                $position = $sequence['position'] ?? null;
                
                if ($position) {
                    // Parse position: "1 A01" -> plate number = 1
                    // Hoặc có thể là "A01" (chỉ có well, không có plate number)
                    if (preg_match('/^(\d+)\s+/', $position, $matches)) {
                        $plateNumber = (int)$matches[1];
                        if (!in_array($plateNumber, $plateNumbers)) {
                            $plateNumbers[] = $plateNumber;
                        }
                    }
                }
            }
            
            // Nếu không có position hoặc không parse được, tính dựa trên số lượng sequences
            // Mỗi plate có 96 wells
            if (empty($plateNumbers)) {
                return (int)ceil(count($sequences) / 96);
            }
            
            return count($plateNumbers);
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
         * CC: email CC theo nhóm sản phẩm (OLI, BIO, SER, IST)
         * @param array $system
         * @param \App\Models\Order|null $order Đơn hàng để xác định nhóm sản phẩm
         * @return array
         */
        private function getOrderEmailCC($system, $order = null){
            $ccEmails = [];
            
            // Lấy email CC theo nhóm sản phẩm nếu có đơn hàng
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
    }

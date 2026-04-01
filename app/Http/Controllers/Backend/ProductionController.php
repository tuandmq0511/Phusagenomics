<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Services\Interfaces\ProductionServiceInterface as ProductionService;
use App\Repositories\Interfaces\ProductionRepositoryInterface as ProductionRepository;
use App\Models\ProductCatalogue;
use App\Models\Distribution;

class ProductionController extends Controller
{
    /** Tổng tiền chưa VAT một dòng order_product (gblock/oligo sum hoặc priceOriginal). */
    private function orderProductLineNetTotal(object $pivot, ?object $productModel = null): int
    {
        $qty = max(1, (int) ($pivot->qty ?? 1));
        $pu = (float) ($pivot->price ?? 0);
        $pe = (float) ($pivot->priceOriginal ?? 0);
        $opt = json_decode($pivot->option ?? '{}', true) ?: [];
        if ($pe <= 0 && ! empty($opt['gblock_items']) && is_array($opt['gblock_items'])) {
            $sum = 0.0;
            foreach ($opt['gblock_items'] as $it) {
                if (! is_array($it)) {
                    continue;
                }
                $sum += isset($it['thanh_tien']) && is_numeric($it['thanh_tien'])
                    ? (float) $it['thanh_tien']
                    : (float) ($it['don_gia'] ?? 0) * max(1, (int) ($it['sl'] ?? 1));
            }
            if ($sum > 0) {
                return (int) round($sum);
            }
        }
        if ($pe <= 0 && ! empty($opt['oligo_sequences']) && is_array($opt['oligo_sequences'])) {
            $sum = 0.0;
            foreach ($opt['oligo_sequences'] as $it) {
                if (! is_array($it)) {
                    continue;
                }
                $sum += isset($it['thanh_tien']) && is_numeric($it['thanh_tien'])
                    ? (float) $it['thanh_tien']
                    : (float) ($it['don_gia'] ?? 0) * max(1, (int) ($it['sl'] ?? 1));
            }
            if ($sum > 0) {
                return (int) round($sum);
            }
        }
        if ($pe <= 0 && $pu > 0) {
            $vr = isset($opt['vat_rate']) && is_numeric($opt['vat_rate']) ? (float) $opt['vat_rate'] : null;
            if ($vr === null && $productModel) {
                $vr = (float) ($productModel->vat_rate ?? 10);
            }
            $vr = $vr ?? 10;
            $pe = $pu / (1 + $vr / 100);
        }

        return (int) round($pe * $qty);
    }

    private function sumOrderPreVatSubtotal($order): int
    {
        if (! $order || ! $order->relationLoaded('products')) {
            $order->load('products');
        }
        $sum = 0;
        foreach ($order->products as $op) {
            $sum += $this->orderProductLineNetTotal($op->pivot, $op);
        }

        return $sum;
    }

    protected $productionService;
    protected $productionRepository;

    public function __construct(
        ProductionService $productionService,
        ProductionRepository $productionRepository,
    ){
        $this->productionService = $productionService;
        $this->productionRepository = $productionRepository;
    }

    public function index(Request $request){
        $this->authorize('modules', 'production.index');
        $productions = $this->productionService->paginate($request);
        
        // ✅ PERFORMANCE: Get product catalogues with Vietnamese names (cached for 1 hour)
        $productCatalogues = Cache::remember('product_catalogues_vn_list', 3600, function() {
            return ProductCatalogue::with(['languages' => function($query) {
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

        // ✅ PERFORMANCE: Get distributions (branches) - cached for 1 hour
        $distributions = Cache::remember('distributions_active_list', 3600, function() {
            return Distribution::where('publish', 2)
                ->orderBy('name', 'ASC')
                ->get()
                ->map(function($distribution) {
                    return [
                        'id' => $distribution->id,
                        'name' => $distribution->name
                    ];
                });
        });
        
        $config = [
            'js' => [
                'backend/library/production.js',
                'backend/js/plugins/switchery/switchery.js',
                'https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js',
                'backend/js/plugins/daterangepicker/daterangepicker.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'backend/css/plugins/daterangepicker/daterangepicker-bs3.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'Production'
        ];
        $config['seo'] = __('messages.production');
        $template = 'backend.production.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'productions',
            'productCatalogues',
            'distributions'
        ));
    }

    public function detail(Request $request, $id){
        $this->authorize('modules', 'production.index');
        $production = $this->productionRepository->findById($id);
        
        // Load relationships cần thiết
        if ($production) {
            $production->load(['order', 'customer', 'product', 'assignedUser']);
        }
        
        $config = [
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'js' => [
                'backend/library/production.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
            ],
        ];
        
        $config['seo'] = __('messages.production');
        $template = 'backend.production.detail';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'production'
        ));
    }

    public function update(Request $request)
    {
        $this->authorize('modules', 'production.index');
        
        // Validate input
        $validated = $request->validate([
            'id' => 'required|integer|exists:productions,id',
            'status' => 'nullable|in:pending,processing,completed,shipping,waiting_delivery,delivered,cancelled',
            'group' => 'nullable|string|max:255',
            'branch' => 'nullable|string|max:255',
            'quantity' => 'nullable|integer|min:1',
            'distribution_id' => 'nullable|integer|exists:distributions,id',
        ]);
        
        try {
            $ok = $this->productionService->update($validated);
            return back()->with($ok ? 'success' : 'error', $ok ? __('messages.success.update') : __('messages.error.update'));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('ProductionController update error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->except(['_token', '_method'])
            ]);
            return back()->with('error', __('messages.error.update') . ': ' . $e->getMessage());
        }
    }

    public function getOrderDetails(Request $request, $id)
    {
        $this->authorize('modules', 'production.index');
        
        try {
            $production = $this->productionRepository->findById($id);
            
            if (!$production) {
                return response()->json(['error' => 'Production not found'], 404);
            }
            
            // Load relationships to ensure data is available
            $production->load(['order', 'customer', 'product.languages']);
            
            // Get related data
            $order = $production->order;
            $customer = $production->customer;
            $product = $production->product;
            
            // Initialize product name (will be updated from order_product)
            $productName = 'Chưa có tên sản phẩm';
            
            // Get actual product price and total from order_product pivot table
            $productPrice = 0;
            $totalAmount = 0;
            
            // Check if VAT invoice is required
            $vatInvoiceRequired = $order->vat_invoice ?? false;
            
            // Get order_product_id and product_type for oligo products
            $orderProductId = null;
            $productId = null; // Add product_id for backward compatibility
            $productType = '';
            $productIdentifier = '';
            $poIndex = null;
            $orderProductOption = null; // Initialize option field
            
            // ✅ FIX: Find the order_product record that matches this production's po_code
            // Match theo po_index - PO code thứ i trong po_codes array tương ứng với product thứ i trong order->products
            if ($order && $production->product_id && $production->po_code) {
                $order->load('products');
                
                // ✅ ƯU TIÊN 1: Tìm po_index từ po_code (chính xác nhất)
                if ($order->po_codes && is_array($order->po_codes)) {
                    foreach ($order->po_codes as $idx => $poCodeData) {
                        if (isset($poCodeData['po_code']) && $poCodeData['po_code'] === $production->po_code) {
                            $poIndex = $idx;
                            break;
                        }
                    }
                }
                
                // ✅ ƯU TIÊN 2: Match theo po_index - product thứ i trong order tương ứng với PO code thứ i
                if ($poIndex !== null && isset($order->products[$poIndex])) {
                    $targetOrderProduct = $order->products[$poIndex];
                    
                    // Verify product_id matches (đảm bảo đúng sản phẩm)
                    if ($targetOrderProduct->pivot->product_id == $production->product_id) {
                        $orderProductId = $targetOrderProduct->pivot->id;
                        $productId = $targetOrderProduct->pivot->product_id;
                        $productIdentifier = $targetOrderProduct->pivot->uuid ?? ('item_' . $poIndex);
                        
                        // Get product_type from option
                        $option = json_decode($targetOrderProduct->pivot->option ?? '{}', true);
                        $productType = $option['product_type'] ?? '';
                        
                        // ✅ Get product name from order_product pivot (includes attributes)
                        $productName = $targetOrderProduct->pivot->name ?? 'Chưa có tên sản phẩm';
                        
                        // Get price and total from order_product pivot
                        $productPrice = $targetOrderProduct->pivot->price ?? 0;
                        $totalAmount = $productPrice * ($production->quantity ?? 0);
                        
                        // Get option field from pivot for Excel file check
                        $orderProductOption = $targetOrderProduct->pivot->option ?? null;
                        
                        \Illuminate\Support\Facades\Log::info('ProductionController - Matched order_product by po_index', [
                            'production_id' => $production->id,
                            'po_code' => $production->po_code,
                            'po_index' => $poIndex,
                            'order_product_id' => $orderProductId,
                            'product_id' => $productId,
                            'product_name' => $productName
                        ]);
                    } else {
                        \Illuminate\Support\Facades\Log::warning('ProductionController - Product ID mismatch at po_index', [
                            'production_id' => $production->id,
                            'po_code' => $production->po_code,
                            'po_index' => $poIndex,
                            'production_product_id' => $production->product_id,
                            'order_product_product_id' => $targetOrderProduct->pivot->product_id
                        ]);
                    }
                }
                
                // ✅ FALLBACK: Nếu không match được theo po_index, dùng logic cũ (match theo product_id + product_type)
                if (!$orderProductId && $order && $production->product_id) {
                    \Illuminate\Support\Facades\Log::info('ProductionController - Using fallback matching logic', [
                        'production_id' => $production->id,
                        'po_code' => $production->po_code,
                        'po_index' => $poIndex
                    ]);
                    
                    // Find the corresponding product by matching product_id
                    $matchedProducts = [];
                    foreach ($order->products as $index => $orderProduct) {
                        if ($orderProduct->pivot->product_id == $production->product_id) {
                            // Get product_type from option
                            $option = json_decode($orderProduct->pivot->option ?? '{}', true);
                            $prodType = $option['product_type'] ?? '';
                            
                            $matchedProducts[] = [
                                'index' => $index,
                                'product' => $orderProduct,
                                'product_type' => $prodType
                            ];
                        }
                    }
                    
                    // If we have multiple products with same product_id, use product_type and order to distinguish
                    if (!empty($matchedProducts)) {
                        $targetProduct = null;
                        
                        if (count($matchedProducts) === 1) {
                            // Only one match, use it
                            $targetProduct = $matchedProducts[0];
                        } else {
                            // Multiple matches, need to find the right one based on po_code's product_type and order
                            $poProductType = null;
                            if ($poIndex !== null && isset($order->po_codes[$poIndex]['product_type'])) {
                                $poProductType = $order->po_codes[$poIndex]['product_type'];
                            }
                            
                            if ($poProductType) {
                                // Count how many products of same type come before this PO
                                $sameTypeBeforeCount = 0;
                                for ($i = 0; $i < $poIndex; $i++) {
                                    if (isset($order->po_codes[$i]['product_type']) && 
                                        $order->po_codes[$i]['product_type'] === $poProductType) {
                                        $sameTypeBeforeCount++;
                                    }
                                }
                                
                                // Find products with matching type
                                $matchingTypeProducts = array_filter($matchedProducts, function($p) use ($poProductType) {
                                    return $p['product_type'] === $poProductType;
                                });
                                
                                $matchingTypeProducts = array_values($matchingTypeProducts);
                                
                                if (isset($matchingTypeProducts[$sameTypeBeforeCount])) {
                                    $targetProduct = $matchingTypeProducts[$sameTypeBeforeCount];
                                } else {
                                    // Fallback to first matching type product
                                    $targetProduct = $matchingTypeProducts[0] ?? $matchedProducts[0];
                                }
                            } else {
                                // No product_type info, use first match
                                $targetProduct = $matchedProducts[0];
                            }
                        }
                        
                        if ($targetProduct) {
                            $orderProductId = $targetProduct['product']->pivot->id;
                            $productId = $targetProduct['product']->pivot->product_id;
                            $productIdentifier = $targetProduct['product']->pivot->uuid ?? ('item_' . $targetProduct['index']);
                            $productType = $targetProduct['product_type'];
                            
                            // ✅ Get product name from order_product pivot (includes attributes like "E gen Primer-Probe Mix")
                            $productName = $targetProduct['product']->pivot->name ?? 'Chưa có tên sản phẩm';
                            
                            // Get price and total from order_product pivot
                            $productPrice = $targetProduct['product']->pivot->price ?? 0;
                            $totalAmount = $productPrice * ($production->quantity ?? 0);
                            
                            // Get option field from pivot for Excel file check
                            $orderProductOption = $targetProduct['product']->pivot->option ?? null;
                        }
                    }
                }
            }
            
            // ✅ Fallback: Get product name from master product if not found in order_product
            if ($productName === 'Chưa có tên sản phẩm' && $product && $product->languages) {
                $vnProduct = $product->languages->where('canonical', 'vn')->first();
                if ($vnProduct) {
                    $productName = $vnProduct->pivot->name;
                } else {
                    $productName = $product->languages->first()->pivot->name ?? 'Chưa có tên sản phẩm';
                }
            }
            
            // Fallback: If we still don't have order_product_option, try to get it from any product with matching product_id
            if (!$orderProductOption && $order && $production->product_id) {
                foreach ($order->products as $orderProduct) {
                    if ($orderProduct->pivot->product_id == $production->product_id) {
                        $orderProductOption = $orderProduct->pivot->option ?? null;
                        if ($orderProductOption && $orderProductOption !== '[]') {
                            // Found option, break
                            break;
                        }
                    }
                }
            }
            
            // Build address information
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            $notes = is_array($notes) ? $notes : [];
            $differentShippingAddress = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
            $paymentInfo = $notes['payment_info'] ?? [];
            $shippingInfo = $notes['shipping_info'] ?? [];
            
            // ✅ Kiểm tra xem đơn hàng có phải là manual order (tạo từ backend) không
            $isManualOrder = isset($notes['manual_order']) && $notes['manual_order'] === true;
            
            // ✅ Nếu chưa có trong notes, kiểm tra trong order_product option
            if (!$isManualOrder && $orderProductOption) {
                $option = is_string($orderProductOption) ? json_decode($orderProductOption, true) : $orderProductOption;
                $isManualOrder = isset($option['manual_order']) && $option['manual_order'] === true;
            }

            // Chuẩn hóa tiền dòng đơn theo order_product (qty pivot, VAT) — khớp chi tiết đơn hàng
            $orderLineQty = (int) ($production->quantity ?? 0);
            $priceExclVatUnit = 0.0;
            $vatRateLine = 10.0;
            $lineVatAmount = 0;
            if ($order && $orderProductId) {
                foreach ($order->products as $op) {
                    if ((int) $op->pivot->id === (int) $orderProductId) {
                        $orderLineQty = max(1, (int) $op->pivot->qty);
                        $pu = (float) ($op->pivot->price ?? 0);
                        $lineNet = $this->orderProductLineNetTotal($op->pivot, $op);
                        $totalAmount = (int) round($pu * $orderLineQty);
                        $lineVatAmount = max(0, $totalAmount - $lineNet);
                        $priceExclVatUnit = $orderLineQty > 0 ? $lineNet / $orderLineQty : 0;
                        $opt = json_decode($op->pivot->option ?? '{}', true) ?: [];
                        $vatRateLine = isset($opt['vat_rate']) && is_numeric($opt['vat_rate']) ? (float) $opt['vat_rate'] : null;
                        if ($priceExclVatUnit > 0 && $pu > 0) {
                            if ($vatRateLine === null || $vatRateLine < 0) {
                                $vatRateLine = round(($pu / $priceExclVatUnit - 1) * 100, 4);
                            }
                        } else {
                            $vatRateLine = $vatRateLine ?? (float) ($op->vat_rate ?? 10);
                        }
                        if ($vatRateLine === null) {
                            $vatRateLine = 10.0;
                        }
                        $productPrice = $pu;
                        break;
                    }
                }
            }

            $orderCheckout = null;
            if ($order) {
                $preVatOrder = $this->sumOrderPreVatSubtotal($order);
                $cartTotal = (int) ($order->cart['cartTotal'] ?? 0);
                $discountAmt = (int) ($order->promotion['discount'] ?? 0);
                $discPctStored = isset($order->promotion['discount_percent']) ? (float) $order->promotion['discount_percent'] : null;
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
                ];
            }

            $billingAddressBase = $paymentInfo['address'] ?? ($customer->address ?? $order->address ?? '');
            $billingWard = $paymentInfo['ward_name'] ?? ($notes['ward_name'] ?? $order->ward_name ?? '');
            $billingProvince = $paymentInfo['province_name'] ?? ($notes['province_name'] ?? $order->province_name ?? '');
            $billingFullAddress = trim(implode(', ', array_filter([$billingAddressBase, $billingWard, $billingProvince])));

            $recipientName = $differentShippingAddress ? ($shippingInfo['fullname'] ?? $order->fullname ?? $customer->name ?? '') : ($order->fullname ?? $customer->name ?? '');
            $recipientCompany = $differentShippingAddress ? ($shippingInfo['company'] ?? $order->company ?? $customer->vat_company ?? '') : ($order->company ?? $customer->vat_company ?? '');
            $recipientPhone = $differentShippingAddress ? ($shippingInfo['phone'] ?? $order->phone ?? $customer->phone ?? '') : ($order->phone ?? $customer->phone ?? '');
            $recipientEmail = $differentShippingAddress ? ($shippingInfo['email'] ?? $order->email ?? $customer->email ?? '') : ($order->email ?? $customer->email ?? '');
            $recipientAddressBase = $differentShippingAddress ? ($shippingInfo['address'] ?? $order->address ?? '') : ($order->address ?? '');
            $recipientWard = $differentShippingAddress ? ($shippingInfo['ward_name'] ?? '') : ($notes['ward_name'] ?? $order->ward_name ?? '');
            $recipientProvince = $differentShippingAddress ? ($shippingInfo['province_name'] ?? '') : ($notes['province_name'] ?? $order->province_name ?? '');
            $recipientFullAddress = trim(implode(', ', array_filter([$recipientAddressBase, $recipientWard, $recipientProvince])));

            // Prepare response data
            $response = [
                'id' => $production->id,
                'po_code' => $production->po_code ?? '',
                'quantity' => $production->quantity ?? 0,
                'group' => $production->group ?? '',
                'status' => $production->status ?? 'pending',
                'branch' => $production->branch ?? '',
                'distribution_id' => $production->distribution_id ?? null,
                'assigned_user_id' => $production->assigned_user_id ?? null,
                'assigned_user_type' => $production->assigned_user_type ?? null,
                'order' => [
                    'id' => $order->id ?? '',
                    'code' => $order->code ?? '',
                    'total' => $totalAmount,
                    'status' => $order->confirm ?? 'pending',
                    'payment_method' => $order->method ?? 'debt',
                    'shipping_fee' => isset($order->cart['shippingFee']) ? $order->cart['shippingFee'] : 0,
                    'discount' => isset($order->promotion['discount']) ? $order->promotion['discount'] : 0,
                    'vat_invoice' => $vatInvoiceRequired,
                    'recipient_name' => $recipientName,
                    'recipient_company' => $recipientCompany,
                    'recipient_phone' => $recipientPhone,
                    'recipient_email' => $recipientEmail,
                    'recipient_address' => $recipientFullAddress ?: ($order->address ?? 'N/A'),
                    'description' => $order->description ?? '', // ✅ Thêm ghi chú
                ],
                'customer' => [
                    'name' => $customer->name ?? '',
                    'phone' => $customer->phone ?? '',
                    'email' => $customer->email ?? '',
                    'address' => $customer->address ?? '',
                    'address_full' => $billingFullAddress ?: ($customer->address ?? ''),
                    'organization' => $customer->vat_company ?? '',
                    // Only include tax information if VAT invoice is required
                    'tax_name' => $vatInvoiceRequired ? ($order->tax_company_name ?? $customer->vat_company ?? '') : '',
                    'tax_code' => $vatInvoiceRequired ? ($order->tax_code ?? $customer->tax_id ?? '') : '',
                    'tax_address' => $vatInvoiceRequired ? ($order->tax_address ?? $customer->tax_address ?? '') : '',
                    'tax_address_full' => $vatInvoiceRequired ? ($order->tax_address ?? $customer->tax_address ?? $billingFullAddress) : '',
                ],
                'product' => [
                    'name' => $productName,
                    'code' => $product->code ?? '',
                    'quantity' => $orderLineQty,
                    'price' => $productPrice,
                    'price_excl_vat' => round($priceExclVatUnit, 2),
                    'vat_rate' => $vatRateLine,
                    'vat_amount' => $lineVatAmount,
                ],
                // Add oligo-related information
                'order_product_id' => $orderProductId,
                'product_id' => $productId, // Add product_id for backward compatibility
                'product_type' => $productType,
                'product_identifier' => $productIdentifier,
                'po_index' => $poIndex,
                // Add option field for Excel file check
                'order_product_option' => $orderProductOption ?? null,
                // ✅ Flag để check xem đơn hàng có phải là manual order không
                'is_manual_order' => $isManualOrder,
                // ✅ Kiểm tra sản phẩm có danh sách chi tiết (oligo_sequences hoặc gblock_items)
                'has_detail_list' => (function() use ($orderProductOption) {
                    if (!$orderProductOption) return false;
                    $opt = is_string($orderProductOption) ? json_decode($orderProductOption, true) : $orderProductOption;
                    return is_array($opt) && (
                        (!empty($opt['oligo_sequences']) && is_array($opt['oligo_sequences'])) ||
                        (!empty($opt['gblock_items']) && is_array($opt['gblock_items']))
                    );
                })(),
                // ✅ Thông tin về ngày tạo vào Quản lý sản xuất và deadline
                'created_at' => $production->created_at ? $production->created_at->format('Y-m-d H:i:s') : null,
                'created_at_formatted' => $production->created_at ? $production->created_at->format('d/m/Y H:i') : null,
                'deadline' => $production->getProcessingDeadline() ? $production->getProcessingDeadline()->format('Y-m-d H:i:s') : null,
                'deadline_formatted' => $production->getProcessingDeadline() ? $production->getProcessingDeadline()->format('d/m/Y') : null,
                'is_overdue' => $production->isOverdue(),
                'days_until_deadline' => $production->getDaysUntilDeadline(),
                'has_deadline' => $production->getProcessingDeadline() !== null,
                'order_checkout' => $orderCheckout,
            ];
            
            // ✅ Lấy thông tin file Excel từ bảng order_product_files
            if ($orderProductId) {
                $excelFile = \App\Models\OrderProductFile::where('order_product_id', $orderProductId)
                    ->where('file_type', 'excel')
                    ->first();
                
                if ($excelFile) {
                    $response['excel_file'] = [
                        'id' => $excelFile->id,
                        'file_name' => $excelFile->file_name,
                        'file_path' => $excelFile->file_path,
                        'file_size' => $excelFile->file_size,
                        'file_exists' => $excelFile->fileExists(),
                        'uploaded_at' => $excelFile->created_at ? $excelFile->created_at->format('Y-m-d H:i:s') : null,
                    ];
                }
            }
            
            return response()->json($response);
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('ProductionController getOrderDetails error', [
                'production_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Failed to fetch order details'], 500);
        }
    }

    public function startProcessing(Request $request, $id)
    {
        $this->authorize('modules', 'production.index');
        
        try {
            $production = $this->productionRepository->findById($id);
            
            if (!$production) {
                return response()->json(['error' => 'Production not found'], 404);
            }
            
            // Lấy thông tin người đang đăng nhập (có thể là User hoặc Customer)
            $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
            $customer = \Illuminate\Support\Facades\Auth::guard('customer')->user();
            
            $assignedUserId = null;
            $assignedUserType = null;
            
            if ($user) {
                $assignedUserId = $user->id;
                $assignedUserType = 'user';
            } elseif ($customer) {
                $assignedUserId = $customer->id;
                $assignedUserType = 'customer';
            }
            
            // Update production status to processing và lưu thông tin người xử lý
            $updateData = [
                'status' => 'processing',
                'processing_started_at' => now()
            ];
            
            if ($assignedUserId) {
                $updateData['assigned_user_id'] = $assignedUserId;
                $updateData['assigned_user_type'] = $assignedUserType;
            }
            
            $production->update($updateData);
            
            \Illuminate\Support\Facades\Log::info('Production started processing', [
                'production_id' => $id,
                'assigned_user_id' => $assignedUserId,
                'assigned_user_type' => $assignedUserType
            ]);
            
            return response()->json([
                'success' => true,
                'message' => __('messages.success.update')
            ]);
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('ProductionController startProcessing error', [
                'production_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Failed to update production status'], 500);
        }
    }

    public function finishProcessing(Request $request, $id)
    {
        $this->authorize('modules', 'production.index');
        
        try {
            $production = $this->productionRepository->findById($id);
            
            if (!$production) {
                return response()->json(['error' => 'Production not found'], 404);
            }
            
            // Update production status to completed và reset processing tracking
            $production->update([
                'status' => 'completed',
                'processing_started_at' => null,
                'assigned_user_id' => null,
                'assigned_user_type' => null
            ]);
            
            // Kiểm tra xem tất cả production của order đã hoàn thành chưa
            $this->checkAndUpdateOrderStatus($production->order);
            
            return response()->json([
                'success' => true,
                'message' => __('messages.success.update')
            ]);
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('ProductionController finishProcessing error', [
                'production_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Failed to update production status'], 500);
        }
    }
    
    /**
     * Kiểm tra và cập nhật trạng thái đơn hàng dựa trên trạng thái production
     */
    private function checkAndUpdateOrderStatus($order)
    {
        if (!$order) {
            return;
        }
        
        $productions = $order->productions;
        
        if ($productions->isEmpty()) {
            return;
        }
        
        // Đếm số lượng production theo trạng thái
        $totalProductions = $productions->count();
        $completedProductions = $productions->where('status', 'completed')->count();
        $processingProductions = $productions->where('status', 'processing')->count();
        $cancelledProductions = $productions->where('status', 'cancelled')->count();
        
        \Illuminate\Support\Facades\Log::info('Checking order production status', [
            'order_id' => $order->id,
            'total' => $totalProductions,
            'completed' => $completedProductions,
            'processing' => $processingProductions,
            'cancelled' => $cancelledProductions
        ]);
        
        // Nếu tất cả production đã hoàn thành hoặc bị hủy
        if ($completedProductions + $cancelledProductions === $totalProductions) {
            // Nếu có ít nhất 1 production hoàn thành thì coi như đơn hàng đã xác nhận
            if ($completedProductions > 0 && $order->confirm !== 'confirm') {
                $order->update(['confirm' => 'confirm']);
                \Illuminate\Support\Facades\Log::info('Order status updated to confirmed', [
                    'order_id' => $order->id
                ]);
            }
        }
    }

    public function exportSingleExcel(Request $request, $id)
    {
        $this->authorize('modules', 'production.index');
        
        try {
            $production = $this->productionRepository->findById($id);
            
            if (!$production) {
                return back()->with('error', $this->tExcel('production.error_not_found', 'Khong tim thay thong tin san xuat'));
            }
            
            $filename = 'production_detail_' . $production->po_code . '_' . date('Y-m-d_H-i-s') . '.xlsx';
            
            return response()->streamDownload(function() use ($production) {
                $this->generateSingleExcelContent($production);
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
            ]);
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('ProductionController exportSingleExcel error', [
                'production_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', $this->tExcel('production.error_export_failed', 'Co loi xay ra khi xuat Excel') . ': ' . $e->getMessage());
        }
    }

    private function generateSingleExcelContent($production)
    {
        // Note: Headers are set in exportSingleExcel() method, don't set here
        
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        
        // Styles
        echo '<Styles>' . "\n";
        echo '<Style ss:ID="Header">' . "\n";
        echo '<Font ss:Bold="1"/>' . "\n";
        echo '<Alignment ss:Horizontal="Left" ss:Vertical="Center"/>' . "\n";
        echo '<Interior ss:Color="#CCCCCC" ss:Pattern="Solid"/>' . "\n";
        echo '</Style>' . "\n";
        echo '<Style ss:ID="Label">' . "\n";
        echo '<Font ss:Bold="1"/>' . "\n";
        echo '<Alignment ss:Horizontal="Left" ss:Vertical="Center"/>' . "\n";
        echo '</Style>' . "\n";
        echo '</Styles>' . "\n";
        
        echo '<Worksheet ss:Name="' . htmlspecialchars($this->tExcel('production.sheet_title', 'Chi tiet san xuat'), ENT_XML1, 'UTF-8') . '">' . "\n";
        echo '<Table>' . "\n";
        
        // Column widths
        echo '<Column ss:Width="200"/>' . "\n";
        echo '<Column ss:Width="300"/>' . "\n";
        
        // Load relationships
        $production->load(['order', 'customer', 'product.languages', 'distribution']);
        
        // ✅ Get product name from order_product pivot (includes attributes)
        $productName = $this->tExcel('production.no_product_name', 'Chua co ten san pham');
        
        // Try to get from order_product first
        if ($production->order_id && $production->product_id) {
            $order = $production->order;
            if ($order) {
                $order->load('products');
                
                // Find matching order_product by product_id and product_type
                foreach ($order->products as $orderProduct) {
                    if ($orderProduct->pivot->product_id == $production->product_id) {
                        // Check product_type if available
                        $option = json_decode($orderProduct->pivot->option ?? '{}', true);
                        $orderProductType = $option['product_type'] ?? '';
                        
                        // If production has product_type, must match
                        if ($production->product_type) {
                            if ($orderProductType === $production->product_type) {
                                $productName = $orderProduct->pivot->name;
                                break;
                            }
                        } else {
                            // No product_type in production, use first match
                            $productName = $orderProduct->pivot->name;
                            break;
                        }
                    }
                }
            }
        }
        
        // Fallback: Get from product master
        if ($productName === $this->tExcel('production.no_product_name', 'Chua co ten san pham') && $production->product && $production->product->languages) {
            $vnProduct = $production->product->languages->where('canonical', 'vn')->first();
            if ($vnProduct) {
                $productName = $vnProduct->pivot->name;
            } else {
                $productName = $production->product->languages->first()->pivot->name ?? $this->tExcel('production.no_product_name', 'Chua co ten san pham');
            }
        }
        
        // Get status text
        $statusText = $this->tExcel('production.status_unprocessed', 'Chua xu ly');
        switch($production->status) {
            case 'processing': $statusText = $this->tExcel('production.status_processing', 'Dang xu ly'); break;
            case 'completed': $statusText = $this->tExcel('production.status_completed', 'Da hoan thanh'); break;
            case 'shipping': $statusText = $this->tExcel('production.status_shipping', 'Dang giao hang'); break;
            case 'waiting_delivery': $statusText = $this->tExcel('production.status_waiting_delivery', 'Cho giao hang'); break;
            case 'delivered': $statusText = $this->tExcel('production.status_delivered', 'Da giao hang'); break;
            case 'cancelled': $statusText = $this->tExcel('production.status_cancelled', 'Da huy'); break;
        }
        
        // Customer information
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Header" ss:MergeAcross="1"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.section_customer', 'Thong tin khach hang'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.label_customer_name', 'Ten khach hang') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($production->customer->name ?? $this->tExcel('production.no_name', 'Chua co ten'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.label_phone', 'So dien thoai') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($production->customer->phone ?? $this->tExcel('production.no_phone', 'Chua co so dien thoai'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">Email:</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($production->customer->email ?? $this->tExcel('production.no_email', 'Chua co email'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row></Row>' . "\n"; // Empty row
        
        // Order information
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Header" ss:MergeAcross="1"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.section_order', 'Thong tin don hang'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.label_order_code', 'Ma don hang') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($production->order_id ?? '', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">PO Code:</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($production->po_code ?? $this->tExcel('production.no_code', 'Chua co ma'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.label_product', 'San pham') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($productName, ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.label_quantity', 'So luong') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="Number">' . ($production->quantity ?? 0) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.label_group', 'Nhom') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars(ucfirst($production->group ?? $this->tExcel('production.no_group', 'Chua phan nhom')), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.label_status', 'Trang thai san xuat') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($statusText, ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.label_region', 'Vung KV') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        // Load distribution relationship nếu chưa có
        if (!$production->relationLoaded('distribution')) {
            $production->load('distribution');
        }
        $distributionName = $production->distribution ? $production->distribution->name : ($production->branch ?? $this->tExcel('production.unknown', 'Chua xac dinh'));
        echo '<Cell><Data ss:Type="String">' . htmlspecialchars($distributionName, ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.label_created_at', 'Ngay tao') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="String">' . ($production->created_at ? htmlspecialchars($production->created_at->format('d/m/Y H:i'), ENT_XML1, 'UTF-8') : $this->tExcel('production.no_info', 'Chua co thong tin')) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">' . htmlspecialchars($this->tExcel('production.label_updated_at', 'Ngay cap nhat') . ':', ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell><Data ss:Type="String">' . ($production->updated_at ? htmlspecialchars($production->updated_at->format('d/m/Y H:i'), ENT_XML1, 'UTF-8') : $this->tExcel('production.no_info', 'Chua co thong tin')) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '</Table>' . "\n";
        echo '</Worksheet>' . "\n";
        echo '</Workbook>' . "\n";
    }

    private function tExcel(string $key, string $fallback = ''): string
    {
        $value = __('excel.' . $key);
        return $value === 'excel.' . $key ? $fallback : $value;
    }

}



<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OligoSequence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Gloudemans\Shoppingcart\Facades\Cart;
// use App\Classes\ExcelReader;

class OligoController extends Controller
{
    /**
     * Determine oligo type based on sequence length and product type
     */
    private static function determineOligoTypeByLength(int $length, string $productType = 'premium'): ?string
    {
        // Sử dụng method mới từ OligoSequence model
        $oligoInfo = \App\Models\OligoSequence::determineOligoInfoByLength($length, $productType);
        
        if ($oligoInfo && !empty($oligoInfo['oligo_type'])) {
            return $oligoInfo['oligo_type'];
        }
        
        // Không có fallback - throw exception nếu không lấy được từ database
        throw new \Exception("Không thể xác định oligo type cho độ dài {$length} và product type {$productType} từ database");
    }

    /**
     * Clean oligo type by removing concatenated modifications
     */
    private function cleanOligoType($oligoType)
    {
        if (!$oligoType) {
            return $oligoType;
        }
        
        // If oligo_type contains comma, take only the first part (the actual oligo type)
        if (strpos($oligoType, ',') !== false) {
            return trim(explode(',', $oligoType)[0]);
        }
        
        return $oligoType;
    }




    




    /**
     * Get pricing data from oligo_settings database
     */
    public function getPricingFromSettings(): JsonResponse
    {
        try {
            $pricing = [];
            
            // Get all product types from oligo_settings
            $settings = \App\Models\OligoSetting::all();
            
            Log::info('OligoSetting count: ' . $settings->count());
            
            foreach ($settings as $setting) {
                $productType = $setting->product_type;
                // Tạo extras array từ các cột riêng biệt
                $extras = $setting->extras ?? [];
                // Một số bản ghi lưu fee_list ở cột riêng nhưng extras.fee_list trống → merge cho frontend dropdown.
                if (!empty($setting->fee_list) && is_array($setting->fee_list)) {
                    if (empty($extras['fee_list']) || !is_array($extras['fee_list'])) {
                        $extras['fee_list'] = $setting->fee_list;
                    }
                }
                
                // Thêm dry_form_surcharge nếu có
                Log::info('Checking dry_form_surcharge', [
                    'product_type' => $productType,
                    'dry_form_surcharge' => $setting->dry_form_surcharge,
                    'type' => gettype($setting->dry_form_surcharge),
                    'empty' => empty($setting->dry_form_surcharge)
                ]);
                
                // Không thêm dry_form_surcharge vào extras nữa, sẽ thêm ở cấp độ productData
                
                // packaging_fee và packaging_fee_threshold sẽ được thêm ở cấp độ productData, không trong extras
                
                // Thêm phụ phí item từ surcharge trong items
                if (is_array($setting->items)) {
                    $totalItemSurcharge = 0;
                    foreach ($setting->items as $item) {
                        if (isset($item['surcharge']) && is_numeric($item['surcharge'])) {
                            $totalItemSurcharge += (int) $item['surcharge'];
                        }
                    }
                    if ($totalItemSurcharge > 0) {
                        $extras['item_surcharge'] = $totalItemSurcharge;
                    }
                }
                
                $pricing[$productType] = [
                    'items' => $setting->items ?? [],
                    'extras' => $extras,
                    'fee_list' => $setting->fee_list ?? [],
                    'dry_form_surcharge' => (int)($setting->dry_form_surcharge ?? 0),
                    'packaging_fee' => (int)($setting->packaging_fee ?? 0),
                    'packaging_fee_threshold' => (int)($setting->packaging_fee_threshold ?? 0)
                ];
                
                Log::info('Product type pricing data', [
                    'product_type' => $productType,
                    'dry_form_surcharge' => $setting->dry_form_surcharge ?? 0,
                    'pricing_data' => $pricing[$productType]
                ]);
                
                Log::info('Product type: ' . $productType, [
                    'items_count' => count($setting->items ?? []),
                    'extras' => $setting->extras,
                    'fee_list' => $setting->fee_list
                ]);
                
                // Also add individual oligo types for backward compatibility
                if (is_array($setting->items)) {
                    foreach ($setting->items as $item) {
                        if (!empty($item['code']) && !empty($item['label'])) {
                            $oligoType = $item['code'];
                            
                            $pricing[$oligoType] = [
                                'base_range' => isset($item['min']) && isset($item['max']) ? ($item['min'] . '-' . $item['max']) : null,
                                'purity' => $item['od'] ?? null,
                                'yield' => $item['purity'] ?? null,
                                'tat' => isset($item['tat']) ? (is_numeric($item['tat']) ? ($item['tat'] . 'h') : $item['tat']) : null,
                                'unit_price' => isset($item['unit_price']) ? (int) $item['unit_price'] : null,
                                'surcharges' => [],
                                'dry_form_surcharge' => (int)($setting->dry_form_surcharge ?? 0)
                            ];
                            
                            // Add surcharges từ database
                            if (is_array($setting->extras)) {
                                foreach ($setting->extras as $key => $value) {
                                    if (is_numeric($value)) {
                                        $pricing[$oligoType]['surcharges'][$key] = (int)$value;
                                    }
                                }
                            }
                        }
                    }
                }
                
                // Items and extras already added above
            }
            
            // Add validation settings for each product type
            foreach ($settings as $setting) {
                $productType = $setting->product_type;
                $pricing[$productType]['name_min'] = $setting->name_min;
                $pricing[$productType]['name_max'] = $setting->name_max;
                $pricing[$productType]['code_chars'] = $setting->code_chars;
                
                // Calculate sequence length limits from items
                $sequenceMin = null;
                $sequenceMax = null;
                
                if (is_array($setting->items)) {
                    foreach ($setting->items as $item) {
                        if (isset($item['min']) && isset($item['max'])) {
                            if ($sequenceMin === null || $item['min'] < $sequenceMin) {
                                $sequenceMin = $item['min'];
                            }
                            if ($sequenceMax === null || $item['max'] > $sequenceMax) {
                                $sequenceMax = $item['max'];
                            }
                        }
                    }
                }
                
                // Set default values if not found in items
                $pricing[$productType]['sequence_min'] = $sequenceMin ?? 6;
                $pricing[$productType]['sequence_max'] = $sequenceMax ?? 65;
            }
            
            Log::info('Final pricing data being returned:', [
                'pricing_count' => count($pricing),
                'pricing_keys' => array_keys($pricing),
                'single_fluor_exists' => isset($pricing['single_fluor']),
                'single_fluor_data' => $pricing['single_fluor'] ?? 'NOT_FOUND'
            ]);
            
            return response()->json([
                'success' => true,
                'data' => $pricing
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting pricing from settings: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Add oligo sequences to cart
     */
    public function addToCart(Request $request): JsonResponse
    {
        // Set locale for translation
        app()->setLocale('vn');
        
        try {
            // Validate request data
            $request->validate([
                'sequences' => 'required|array|min:1',
                'sequences.*.name' => 'required|string|max:255',
                'sequences.*.sequence' => 'required|string',
                'sequences.*.length' => 'required|integer|min:1',
                'sequences.*.oligo_type' => 'required|string',
                'sequences.*.oligo_form' => 'required|string|in:solution,dry,custom',
                'sequences.*.unit_price' => 'required|numeric|min:0',
                'sequences.*.total_price' => 'required|numeric|min:0',
                'sequences.*.sequence_with_s' => 'nullable|string',
                'sequences.*.s_count' => 'nullable|integer|min:0',
                'sequences.*.od' => 'nullable|string',
                'sequences.*.purity' => 'nullable|string',
                'sequences.*.tat' => 'nullable|string',
                'sequences.*.customization' => 'nullable|string',
                'sequences.*.surcharge' => 'nullable|numeric|min:0',
                'sequences.*.dry_form_surcharge' => 'nullable|numeric|min:0',
                'sequences.*.item_surcharge' => 'nullable|numeric|min:0',
                'sequences.*.base_price' => 'nullable|numeric|min:0',
                'sequences.*.sequence_price' => 'nullable|numeric|min:0',
                'sequences.*.modified_price' => 'nullable|numeric|min:0',
                'product_id' => 'nullable|integer',
                'product_type' => 'required|string',
                'session_id' => 'nullable|string'
            ]);

            $sequences = $request->input('sequences');
            $productId = $request->input('product_id', 0);
            $productType = $request->input('product_type');
            $sessionId = $request->input('session_id');

            // Create oligo sequences in database first
            $oligoSequenceIds = [];
            $totalAmount = 0;

            foreach ($sequences as $index => $sequenceData) {
                try {
                    // DEBUG: Log incoming sequence data
                    Log::info("🧬 API Creating OligoSequence #{$index}:", [
                        'name' => $sequenceData['name'] ?? 'N/A',
                        'oligo_form' => $sequenceData['oligo_form'] ?? 'N/A',
                        'od' => $sequenceData['od'] ?? 'N/A',
                        'customization' => $sequenceData['customization'] ?? 'N/A',
                        'modified_price' => $sequenceData['modified_price'] ?? 'N/A',
                        'modifiedPrice' => $sequenceData['modifiedPrice'] ?? 'N/A',
                        'full_data' => $sequenceData
                    ]);
                    
                    // Create oligo sequence record with fallback for camelCase keys
                    $oligoSequence = OligoSequence::create([
                        'name' => $sequenceData['name'],
                        'sequence' => $sequenceData['sequence'],
                        'sequence_with_s' => $sequenceData['sequence_with_s'] ?? $sequenceData['sequenceWithS'] ?? null,
                        'position' => $sequenceData['position'] ?? null, // For Genomic Plate - vị trí trên plate
                        'length' => $sequenceData['length'],
                        'oligo_type' => $this->cleanOligoType($sequenceData['oligo_type'] ?? $sequenceData['oligoType']),
                        'oligo_form' => $sequenceData['oligo_form'] ?? $sequenceData['oligoForm'],
                        'unit_price' => $sequenceData['unit_price'] ?? $sequenceData['unitPrice'],
                        'total_price' => $sequenceData['total_price'] ?? $sequenceData['totalPrice'],
                        'five_prime_mod' => $sequenceData['five_prime_mod'] ?? $sequenceData['modified5prime'] ?? null,
                        'three_prime_mod' => $sequenceData['three_prime_mod'] ?? $sequenceData['modified3prime'] ?? null,
                        'probe' => $sequenceData['probe'] ?? null,
                        'fluorescent_range' => $sequenceData['fluorescent_range'] ?? $sequenceData['fluorescentRange'] ?? null,
                        'quenching_range' => $sequenceData['quenching_range'] ?? $sequenceData['quenchingRange'] ?? null,
                        'output_amount' => $sequenceData['output_amount'] ?? $sequenceData['outputAmount'] ?? null,
                        's_count' => $sequenceData['s_count'] ?? $sequenceData['sCount'] ?? 0,
                        'od' => $sequenceData['od'] ?? '5',
                        'purity' => $sequenceData['purity'] ?? '3+',
                        'yield' => $sequenceData['yield'] ?? '100%',
                        'tat' => $sequenceData['tat'] ?? '48h',
                        'customization' => (function() use ($sequenceData) {
                            // Đảm bảo lưu giá trị gốc thay vì giá trị đã được format
                            $rawCustomization = $sequenceData['customization'] ?? 'Không';
                            
                            // Nếu customization đã được format thành "Có (value)", extract value
                            if (is_string($rawCustomization) && strpos($rawCustomization, 'Có (') === 0) {
                                if (preg_match('/Có \((\d+)\)/', $rawCustomization, $matches)) {
                                    $rawCustomization = $matches[1]; // Extract số từ "Có (50)" → "50"
                                }
                            }
                            
                            return $rawCustomization;
                        })(),
                        'surcharge' => $sequenceData['surcharge'] ?? 0,
                        'dry_form_surcharge' => $sequenceData['dry_form_surcharge'] ?? $sequenceData['dryFormSurcharge'] ?? 0,
                        'item_surcharge' => $sequenceData['item_surcharge'] ?? $sequenceData['itemSurcharge'] ?? 0,
                        'base_price' => $sequenceData['base_price'] ?? $sequenceData['basePrice'] ?? ($sequenceData['unit_price'] * $sequenceData['length']),
                        'sequence_price' => $sequenceData['sequence_price'] ?? $sequenceData['sequencePrice'] ?? ($sequenceData['unit_price'] * $sequenceData['length']),
                        'modified_price' => $sequenceData['modified_price'] ?? $sequenceData['modifiedPrice'] ?? 0,
                        'product_id' => $productId,
                        'product_type' => $productType,
                        'session_id' => $sessionId,
                        'status' => 'pending'
                    ]);

                    $oligoSequenceIds[] = $oligoSequence->id;
                    $totalAmount += $sequenceData['total_price'];
                    
                } catch (\Exception $e) {
                    Log::error("❌ Failed to create OligoSequence #{$index}:", [
                        'error' => $e->getMessage(),
                        'sql_error' => $e instanceof \Illuminate\Database\QueryException ? $e->errorInfo : null,
                        'sequence_data' => $sequenceData
                    ]);
                    
                    return response()->json([
                        'success' => false,
                        'message' => "Lỗi khi lưu chuỗi trình tự #{$index}: " . $e->getMessage()
                    ], 500);
                }
            }

            // Prepare data for CartService with fallback for camelCase keys
            $cartData = [
                'oligo_sequences' => array_map(function($sequence, $index) use ($oligoSequenceIds, $productId) {
                    return [
                        'oligo_sequence_id' => $oligoSequenceIds[$index],
                        'product_id' => $productId,
                        'name' => $sequence['name'],
                        'sequence' => $sequence['sequence'],
                        'sequence_with_s' => $sequence['sequence_with_s'] ?? $sequence['sequenceWithS'] ?? null,
                        'sequenceWithS' => $sequence['sequence_with_s'] ?? $sequence['sequenceWithS'] ?? null,
                        'length' => $sequence['length'],
                        'oligo_type' => $this->cleanOligoType($sequence['oligo_type'] ?? $sequence['oligoType']),
                        'oligoType' => $this->cleanOligoType($sequence['oligo_type'] ?? $sequence['oligoType']),
                        'oligo_form' => $sequence['oligo_form'] ?? $sequence['oligoForm'],
                        'oligoForm' => $sequence['oligo_form'] ?? $sequence['oligoForm'],
                        'unit_price' => $sequence['unit_price'] ?? $sequence['unitPrice'],
                        'unitPrice' => $sequence['unit_price'] ?? $sequence['unitPrice'],
                        'total_price' => $sequence['total_price'] ?? $sequence['totalPrice'],
                        'totalPrice' => $sequence['total_price'] ?? $sequence['totalPrice'],
                        'five_prime_mod' => $sequence['five_prime_mod'] ?? $sequence['modified5prime'] ?? null,
                        'modified5prime' => $sequence['five_prime_mod'] ?? $sequence['modified5prime'] ?? null,
                        'three_prime_mod' => $sequence['three_prime_mod'] ?? $sequence['modified3prime'] ?? null,
                        'modified3prime' => $sequence['three_prime_mod'] ?? $sequence['modified3prime'] ?? null,
                        'probe' => $sequence['probe'] ?? null,
                        'fluorescent_range' => $sequence['fluorescent_range'] ?? $sequence['fluorescentRange'] ?? null,
                        'fluorescentRange' => $sequence['fluorescent_range'] ?? $sequence['fluorescentRange'] ?? null,
                        'quenching_range' => $sequence['quenching_range'] ?? $sequence['quenchingRange'] ?? null,
                        'quenchingRange' => $sequence['quenching_range'] ?? $sequence['quenchingRange'] ?? null,
                        'output_amount' => $sequence['output_amount'] ?? $sequence['outputAmount'] ?? null,
                        'outputAmount' => $sequence['output_amount'] ?? $sequence['outputAmount'] ?? null,
                        's_count' => $sequence['s_count'] ?? $sequence['sCount'] ?? 0,
                        'sCount' => $sequence['s_count'] ?? $sequence['sCount'] ?? 0,
                        'od' => $sequence['od'] ?? null,
                        'purity' => $sequence['purity'] ?? null,
                        'tat' => $sequence['tat'] ?? null,
                        'customization' => (function() use ($sequence) {
                            // Đảm bảo lưu giá trị gốc thay vì giá trị đã được format
                            $rawCustomization = $sequence['customization'] ?? 'Không';
                            
                            // Nếu customization đã được format thành "Có (value)", extract value
                            if (is_string($rawCustomization) && strpos($rawCustomization, 'Có (') === 0) {
                                if (preg_match('/Có \((\d+)\)/', $rawCustomization, $matches)) {
                                    $rawCustomization = $matches[1]; // Extract số từ "Có (50)" → "50"
                                }
                            }
                            
                            return $rawCustomization;
                        })(),
                        'surcharge' => $sequence['surcharge'] ?? 0,
                        'dry_form_surcharge' => $sequence['dry_form_surcharge'] ?? $sequence['dryFormSurcharge'] ?? 0,
                        'dryFormSurcharge' => $sequence['dry_form_surcharge'] ?? $sequence['dryFormSurcharge'] ?? 0,
                        'item_surcharge' => $sequence['item_surcharge'] ?? $sequence['itemSurcharge'] ?? 0,
                        'itemSurcharge' => $sequence['item_surcharge'] ?? $sequence['itemSurcharge'] ?? 0,
                        'base_price' => $sequence['base_price'] ?? $sequence['basePrice'] ?? ($sequence['unit_price'] * $sequence['length']),
                        'basePrice' => $sequence['base_price'] ?? $sequence['basePrice'] ?? ($sequence['unit_price'] * $sequence['length']),
                        'sequence_price' => $sequence['sequence_price'] ?? $sequence['sequencePrice'] ?? ($sequence['unit_price'] * $sequence['length']),
                        'sequencePrice' => $sequence['sequence_price'] ?? $sequence['sequencePrice'] ?? ($sequence['unit_price'] * $sequence['length']),
                        'modified_price' => $sequence['modified_price'] ?? $sequence['modifiedPrice'] ?? 0,
                        'modifiedPrice' => $sequence['modified_price'] ?? $sequence['modifiedPrice'] ?? 0,
                        'position' => $sequence['position'] ?? null  // For Genomic Plate - plate position (e.g., "1 A01")
                    ];
                }, $sequences, array_keys($sequences))
            ];

            // Use CartService to add to cart
            $cartService = app(\App\Services\CartService::class);
            $result = $cartService->create(new \Illuminate\Http\Request($cartData));

            if (!$result) {
                throw new \Exception(__('messages.error.cannot_add_to_cart'));
            }

            return response()->json([
                'success' => true,
                'message' => __('messages.success.oligo_added_to_cart'),
                'data' => [
                    'sequences' => $sequences,
                    'total_amount' => $totalAmount,
                    'cart_count' => \Gloudemans\Shoppingcart\Facades\Cart::instance('shopping')->count(),
                    'oligo_sequence_ids' => $oligoSequenceIds
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => __('messages.error.data_invalid'),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Add oligo to cart failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => __('messages.error.oligo_add_to_cart_failed') . ': ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Hiển thị chi tiết oligo trong giỏ hàng
     */
    public function cartDetails(Request $request)
    {
        // Set locale for translation
        app()->setLocale('vn');
        
        try {
            // Lấy dữ liệu oligo từ Cart instance 'shopping'
            $cartItems = \Gloudemans\Shoppingcart\Facades\Cart::instance('shopping')->content();
            
            if ($cartItems->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.no_oligo_in_cart')
                ], 404);
            }

            // Lấy thông tin chi tiết của các oligo
            $oligoDetails = [];
            foreach ($cartItems as $cartItem) {
                // Chỉ xử lý các item có type = 'oligo'
                if (isset($cartItem->options['type']) && $cartItem->options['type'] === 'oligo') {
                    // Lấy danh sách oligo sequences từ cart item
                    $oligoSequences = $cartItem->options['oligo_sequences'] ?? [];
                    
                    foreach ($oligoSequences as $sequenceData) {
                        // Lấy thông tin chi tiết từ database nếu có oligo_sequence_id
                        if (isset($sequenceData['oligo_sequence_id'])) {
                            $sequence = OligoSequence::with(['user', 'product'])
                                ->where('id', $sequenceData['oligo_sequence_id'])
                                ->first();
                            
                            if ($sequence) {
                                // Kiểm tra quyền truy cập
                                if (auth()->guard('customer')->check()) {
                                    $customerId = auth()->guard('customer')->id();
                                    if ($sequence->user_id != $customerId) {
                                        continue; // Bỏ qua oligo không thuộc về user hiện tại
                                    }
                                }
                                
                                $oligoDetails[] = [
                                    'id' => $sequence->id,
                                    'name' => $sequence->name,
                                    'sequence' => $sequence->sequence,
                                    'sequenceWithS' => $sequence->sequence_with_s,
                                    'length' => $sequence->length,
                                    'oligoType' => $this->cleanOligoType($sequence->oligo_type),
                                    'oligoTypeName' => $this->cleanOligoType($sequence->oligo_type),
                                    'oligoForm' => $sequence->oligo_form,
                                    'oligo_type' => $this->cleanOligoType($sequence->oligo_type),
                                    'oligo_form' => $sequence->oligo_form,
                                    'od' => $sequence->od,
                                    'customization' => $sequence->customization,
                                    'unitPrice' => $sequence->unit_price,
                                    'unit_price' => $sequence->unit_price,
                                    'surcharge' => $sequence->surcharge,
                                    'totalPrice' => $sequence->total_price,
                                    'total_price' => $sequence->total_price,
                                    'modified5prime' => $sequence->five_prime_mod,
                                    'five_prime_mod' => $sequence->five_prime_mod,
                                    'modified3prime' => $sequence->three_prime_mod,
                                    'three_prime_mod' => $sequence->three_prime_mod,
                                    'probe' => $sequence->probe,
                                    'sequencePrice' => $sequence->sequence_price,
                                    'sequence_price' => $sequence->sequence_price,
                                    'modifiedPrice' => $sequence->modified_price,
                                    'modified_price' => $sequence->modified_price,
                                    'basePrice' => $sequence->base_price,
                                    'base_price' => $sequence->base_price,
                                    'sCount' => $sequence->s_count,
                                    's_count' => $sequence->s_count,
                                    'purity' => $sequence->purity,
                                    'yield' => $sequence->yield,
                                    'tat' => $sequence->tat,
                                    'fluorescent_range' => $sequence->fluorescent_range,
                                    'quenching_range' => $sequence->quenching_range,
                                    'output_amount' => $sequence->output_amount,
                                    'outputAmount' => $sequence->output_amount, // Alias
                                    'position' => 'A1', // Default position for genomic types
                                    'fluorescence' => $sequence->five_prime_mod, // For single_fluor compatibility
                                    'created_at' => $sequence->created_at->format('d/m/Y H:i'),
                                    'product_name' => $sequence->product ? $sequence->product->name : 'N/A'
                                ];
                            }
                        } else {
                            // Nếu không có oligo_sequence_id, sử dụng dữ liệu từ cart
                            $oligoDetails[] = [
                                'id' => 'temp_' . uniqid(),
                                'name' => $sequenceData['name'] ?? 'N/A',
                                'sequence' => $sequenceData['sequence'] ?? 'N/A',
                                'length' => $sequenceData['length'] ?? 'N/A',
                                'oligo_type' => $sequenceData['oligo_type'] ?? 'N/A',
                                'oligo_form' => $sequenceData['oligo_form'] ?? 'N/A',
                                'od' => $sequenceData['od'] ?? 'N/A',
                                'customization' => $sequenceData['customization'] ?? 'N/A',
                                'unit_price' => $sequenceData['unit_price'] ?? 0,
                                'surcharge' => $sequenceData['surcharge'] ?? 0,
                                'total_price' => $sequenceData['total_price'] ?? 0,
                                'created_at' => now()->format('d/m/Y H:i'),
                                'product_name' => 'N/A'
                            ];
                        }
                    }
                }
            }

            if (empty($oligoDetails)) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.no_oligo_in_cart')
                ], 404);
            }

            // Nếu request từ AJAX, trả về JSON
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $oligoDetails,
                    'total' => count($oligoDetails)
                ]);
            }
            
            // Nếu request thông thường, trả về view
            $system = \App\Models\System::first() ?? [];
            return view('frontend.oligo.cart-details', compact('oligoDetails', 'system'));

        } catch (\Exception $e) {
            Log::error('Get cart details failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => __('messages.error.cart_detail_error') . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validate oligo sequences before adding to cart
     */
    public function validateSequences(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'sequences' => 'required|array|min:1',
                'sequences.*.name' => 'required|string|max:255',
                'sequences.*.sequence' => 'required|string',
                'sequences.*.oligo_type' => 'required|string',
                'sequences.*.length' => 'required|integer|min:1'
            ]);

            $sequences = $request->input('sequences');
            $errors = [];
            $validatedSequences = [];

            foreach ($sequences as $index => $sequenceData) {
                $sequenceErrors = [];
                
                // Validate sequence characters
                if (!OligoSequence::validateSequence($sequenceData['sequence'])) {
                    $sequenceErrors[] = 'Chuỗi trình tự chứa ký tự không hợp lệ';
                }

                // Validate oligo type and length compatibility
                $lengthValidation = OligoSequence::validateOligoTypeAndLength(
                    $sequenceData['oligo_type'], 
                    $sequenceData['length']
                );
                
                if (!$lengthValidation['valid']) {
                    $sequenceErrors[] = $lengthValidation['error'];
                }

                if (!empty($sequenceErrors)) {
                    $errors["sequence_" . ($index + 1)] = $sequenceErrors;
                } else {
                    $validatedSequences[] = $sequenceData;
                }
            }

            return response()->json([
                'success' => empty($errors),
                'errors' => $errors,
                'validated_sequences' => $validatedSequences,
                'total_sequences' => count($sequences),
                'valid_sequences' => count($validatedSequences)
            ]);

        } catch (\Exception $e) {
            Log::error('Error validating oligo sequences: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available oligo types for a product type
     */
    public function getAvailableOligoTypes(Request $request): JsonResponse
    {
        try {
            $productType = $request->input('product_type', 'premium');
            
            $oligoTypes = OligoSequence::getAvailableOligoTypes($productType);
            
            return response()->json([
                'success' => true,
                'data' => $oligoTypes,
                'product_type' => $productType
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting available oligo types: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'data' => []
            ], 500);
        }
    }
}
<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\FrontendController;
use App\Models\OligoSequence;
use Illuminate\Http\Request;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\Log;
use App\Helpers\OligoDisplayHelper;

class OligoController extends FrontendController
{
    /**
     * Hiển thị chi tiết oligo trong modal
     */
    public function show($id)
    {
        try {
            $sequence = OligoSequence::with(['user', 'product'])->findOrFail($id);
            
            // Kiểm tra quyền truy cập - chỉ cho phép xem oligo của chính user hoặc admin
            if (auth()->guard('customer')->check()) {
                $customerId = auth()->guard('customer')->id();
                if ($sequence->user_id != $customerId) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.error.no_permission_view_oligo')
                    ], 403);
                }
            }
            
            return view('frontend.oligo.show', compact('sequence'));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('messages.error.oligo_not_found_or_error')
            ], 404);
        }
    }

    /**
     * Hiển thị chi tiết oligo trong trang riêng
     */
    public function detail($id)
    {
        try {
            $sequence = OligoSequence::with(['user', 'product'])->findOrFail($id);
            
            // Kiểm tra quyền truy cập
            if (auth()->guard('customer')->check()) {
                $customerId = auth()->guard('customer')->id();
                if ($sequence->user_id != $customerId) {
                    abort(403, __('messages.error.no_permission_view_oligo'));
                }
            }
            
            $seo = [
                'meta_title' => __('messages.meta.oligo_detail') . $sequence->id . ' - ' . $this->system['homepage_company'],
                'meta_keyword' => __('messages.meta.oligo_keyword'),
                'meta_description' => __('messages.meta.oligo_description') . $sequence->name,
                'meta_image' => '',
                'canonical' => route('fe.oligo.detail', $id),
            ];
            
            return view('frontend.oligo.detail', compact('sequence', 'seo'));
        } catch (\Exception $e) {
            abort(404, __('messages.error.oligo_not_found'));
        }
    }

    /**
     * Hiển thị danh sách oligo của user
     */
    public function index(Request $request)
    {
        if (!auth()->guard('customer')->check()) {
            return redirect()->route('fe.auth.login')->with('error', __('messages.error.login_required_view_oligo'));
        }

        $customerId = auth()->guard('customer')->id();
        $query = OligoSequence::with(['product'])
            ->where('user_id', $customerId)
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        // Search by name or sequence
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sequence', 'like', "%{$search}%");
            });
        }

        $sequences = $query->paginate(20);

        $seo = [
            'meta_title' => __('messages.meta.my_oligo_list') . $this->system['homepage_company'],
            'meta_keyword' => __('messages.meta.oligo_keyword'),
            'meta_description' => __('messages.meta.oligo_description'),
            'meta_image' => '',
            'canonical' => route('fe.oligo.index'),
        ];

        return view('frontend.oligo.index', compact('sequences', 'seo'));
    }

    /**
     * Hiển thị chi tiết oligo trong giỏ hàng
     */
    public function cartDetails(Request $request, $cartItemId)
    {
        try {
            // Lấy dữ liệu từ cart item cụ thể thay vì đơn hàng mới nhất
            $cartItem = Cart::instance('shopping')->get($cartItemId);
            
            if (!$cartItem) {
                // Fallback: thử lấy từ default cart
                $cartItem = Cart::instance('default')->get($cartItemId);
            }
            
            if (!$cartItem) {
                $system = \App\Models\System::first() ?? [];
                return view('frontend.oligo.cart-details', [
                    'error' => 'Không tìm thấy sản phẩm trong giỏ hàng',
                    'oligoDetails' => [],
                    'productType' => 'standard',
                    'oligoType' => 'Premium',
                    'packagingFeeInfo' => [
                        'threshold' => 0,
                        'fee' => 0,
                        'applied' => false,
                        'subtotal' => 0,
                        'display_text' => 'Không thể tính phí đóng gói'
                    ],
                    'system' => $system
                ]);
            }
            
            // Kiểm tra xem có phải là sản phẩm oligo không
            if (!isset($cartItem->options['type']) || $cartItem->options['type'] !== 'oligo') {
                $system = \App\Models\System::first() ?? [];
                return view('frontend.oligo.cart-details', [
                    'error' => 'Sản phẩm này không phải là oligo',
                    'oligoDetails' => [],
                    'productType' => 'standard',
                    'oligoType' => 'Premium',
                    'packagingFeeInfo' => [
                        'threshold' => 0,
                        'fee' => 0,
                        'applied' => false,
                        'subtotal' => 0,
                        'display_text' => 'Không thể tính phí đóng gói'
                    ],
                    'system' => $system
                ]);
            }
            
            $oligoDetails = [];
            $productType = $cartItem->options['product_type'] ?? 'standard';
            $oligoSequences = $cartItem->options['oligo_sequences'] ?? [];
            
            if (!empty($oligoSequences)) {
                foreach ($oligoSequences as $sequenceData) {
                    // Log để debug dữ liệu từ cart
                    \Illuminate\Support\Facades\Log::info('Cart sequence data:', $sequenceData);
                    
                    // Support both camelCase and snake_case keys - với fallback tốt hơn
                    $standardizedData = OligoDisplayHelper::formatOligoSequence([
                        'id' => $sequenceData['oligo_sequence_id'] ?? 'temp_' . uniqid(),
                        'name' => $sequenceData['name'] ?? 'Oligo',
                        'sequence' => $sequenceData['sequence'] ?? 'N/A',
                        'sequence_with_s' => $sequenceData['sequence_with_s'] ?? $sequenceData['sequenceWithS'] ?? $sequenceData['sequence'],
                        'length' => $sequenceData['length'] ?? 0,
                        'oligo_type' => $sequenceData['oligo_type'] ?? $sequenceData['oligoType'] ?? 'Premium',
                        'oligo_form' => $sequenceData['oligo_form'] ?? $sequenceData['oligoForm'] ?? 'solution', // ✅ Sửa default từ 'dry' thành 'solution'
                        'od' => $sequenceData['od'] ?? '3+', // ✅ Sửa default từ '5' thành '3+'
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
                        'output_amount' => $sequenceData['output_amount'] ?? $sequenceData['outputAmount'] ?? null,
                        's_count' => $sequenceData['s_count'] ?? $sequenceData['sCount'] ?? 0,
                        'base_price' => $sequenceData['base_price'] ?? $sequenceData['basePrice'] ?? $sequenceData['sequencePrice'] ?? ($sequenceData['unit_price'] ?? 0) * ($sequenceData['length'] ?? 0),
                        'sequence_price' => $sequenceData['sequence_price'] ?? $sequenceData['sequencePrice'] ?? ($sequenceData['unit_price'] ?? 0) * ($sequenceData['length'] ?? 0),
                        'modified_price' => $sequenceData['modified_price'] ?? $sequenceData['modifiedPrice'] ?? 0,
                        'customization' => $sequenceData['customization'] ?? null, // ✅ Để null để OligoDisplayHelper xử lý
                        'position' => $sequenceData['position'] ?? null, // For Genomic Plate - plate position
                    ]);
                    
                    // Add additional fields for display compatibility
                    $standardizedData['created_at'] = now()->format('d/m/Y H:i');
                    $standardizedData['product_name'] = $cartItem->name;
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
                    
                    // Debug data transformation
                    OligoDisplayHelper::debugDataTransformation($sequenceData, $standardizedData, 'Cart Details');
                    
                    $oligoDetails[] = $standardizedData;
                }
                
                if (!empty($oligoDetails)) {
                    $packagingFeeInfo = $this->getPackagingFeeInfo($productType, $oligoDetails);
                    $system = \App\Models\System::first() ?? [];
                    
                    // ✅ Lấy số lượng plate từ cart options
                    $plateCount = $cartItem->options['plate_count'] ?? null;
                    
                    return view('frontend.oligo.cart-details', [
                        'oligoDetails' => $oligoDetails,
                        'productType' => $productType,
                        'oligoType' => $oligoDetails[0]['oligoType'] ?? 'Premium',
                        'packagingFeeInfo' => $packagingFeeInfo,
                        'system' => $system,
                        'plateCount' => $plateCount  // ✅ Thêm số lượng plate
                    ]);
                }
            }
            
            // Nếu không có dữ liệu oligo, trả về lỗi
            $system = \App\Models\System::first() ?? [];
            return view('frontend.oligo.cart-details', [
                'error' => 'Không có dữ liệu oligo cho sản phẩm này',
                'oligoDetails' => [],
                'productType' => 'standard',
                'oligoType' => 'Premium',
                'packagingFeeInfo' => [
                    'threshold' => 0,
                    'fee' => 0,
                    'applied' => false,
                    'subtotal' => 0,
                    'display_text' => 'Không thể tính phí đóng gói'
                ],
                'system' => $system
            ]);
            
        } catch (\Exception $e) {
            Log::error('Cart Details Error: ' . $e->getMessage());
            $system = \App\Models\System::first() ?? [];
            
            return view('frontend.oligo.cart-details', [
                'error' => 'Lỗi khi tải dữ liệu: ' . $e->getMessage(),
                'oligoDetails' => [],
                'productType' => 'standard',
                'oligoType' => 'Premium',
                'packagingFeeInfo' => [
                    'threshold' => 0,
                    'fee' => 0,
                    'applied' => false,
                    'subtotal' => 0,
                    'display_text' => 'Không thể tính phí đóng gói'
                ],
                'system' => $system
            ]);
        }
    }

    /**
     * Lấy thông tin phí đóng gói
     */
    private function getPackagingFeeInfo($productType, $oligoDetails)
    {
        try {
            $subtotal = array_sum(array_column($oligoDetails, 'totalPrice'));
            
            // ✅ FIX: Lấy thông tin phí đóng gói từ database với cấu trúc đúng
            $packagingFeeSetting = \App\Models\OligoSetting::where('product_type', $productType)->first();
            
            if ($packagingFeeSetting) {
                $threshold = $packagingFeeSetting->packaging_fee_threshold ?? 0;
                $fee = $packagingFeeSetting->packaging_fee ?? 0;
                
                return [
                    'threshold' => $threshold,
                    'fee' => $fee,
                    'applied' => $subtotal < $threshold,
                    'subtotal' => $subtotal,
                    'display_text' => $subtotal < $threshold ? 
                        "Phí đóng gói: {$fee}₫ (Tổng tiền < {$threshold}₫)" : 
                        "Miễn phí đóng gói (Tổng tiền ≥ {$threshold}₫)"
                ];
            }
            
            return [
                'threshold' => 0,
                'fee' => 0,
                'applied' => false,
                'subtotal' => $subtotal,
                'display_text' => 'Không thể tính phí đóng gói'
            ];

        } catch (\Exception $e) {
            return [
                'threshold' => 0,
                'fee' => 0,
                'applied' => false,
                'subtotal' => array_sum(array_column($oligoDetails, 'totalPrice')),
                'display_text' => 'Không thể tính phí đóng gói'
            ];
        }
    }
}

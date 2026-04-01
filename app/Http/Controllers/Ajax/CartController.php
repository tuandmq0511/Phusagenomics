<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\FrontendController;
use App\Services\CartService;
use App\Repositories\Interfaces\ProductRepositoryInterface as ProductRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Gloudemans\Shoppingcart\Facades\Cart;


class CartController extends FrontendController
{
    protected $cartService;
    protected $productRepository;
    protected $language;

    public function __construct(
        CartService $cartService,
        ProductRepository $productRepository,
    ){
        $this->cartService = $cartService;
        $this->productRepository = $productRepository;
        parent::__construct(); 
    }

    public function create(Request $request){
        try {
            // Log để debug
            Log::info('AjaxCartController create called with data:', $request->all());
            
            // Kiểm tra duplicate request bằng requestId
            $requestId = $request->input('requestId');
            if ($requestId) {
                $cacheKey = 'cart_request_' . $requestId;
                if (Cache::has($cacheKey)) {
                    Log::warning('Duplicate cart request detected, ignoring', ['requestId' => $requestId]);
                    return response()->json([
                        'messages' => __('messages.error.cart_operation_failed'),
                        'code' => 12, // Code đặc biệt cho duplicate request
                    ]);
                }
                // Lưu request ID với thời gian sống 30 giây
                Cache::put($cacheKey, true, 30);
            }
            
            $flag = $this->cartService->create($request, $this->language);

            $cart = Cart::instance('shopping')->content();
            $cartCaculate = $this->cartService->cartAndPromotion();
            
            Log::info('Cart after adding product:', ['cart_count' => $cart->count(), 'flag' => $flag]);

            // Nếu CartService trả về false, có thể do vi phạm rule (ví dụ: số lượng tối thiểu)
            if (!$flag) {
                return response()->json([
                    'cartTotalItems' => $cartCaculate['cartTotalItems'] ?? $cart->count(),
                    'cartTotal' => $cartCaculate['cartTotal'] ?? 0,
                    'messages' => __('messages.error.cannot_add_to_cart'),
                    'code' => 11,
                ]);
            }

            return response()->json([
                'cartTotalItems' => $cartCaculate['cartTotalItems'] ?? $cart->count(),
                'cartTotal' => $cartCaculate['cartTotal'] ?? 0,
                'messages' => __('messages.success.add_to_cart'),
                'code' => 10,
            ]); 
        } catch (\Exception $e) {
            Log::error('AjaxCartController create error: ' . $e->getMessage());
            $message = __('messages.error.cart_operation_failed');
            if (config('app.debug')) {
                $message .= ': ' . $e->getMessage();
            }
            return response()->json([
                'messages' => $message,
                'code' => 11,
            ], 500);
        }
    }

    public function update(Request $request){
        try {
            // Log để debug
            Log::info('AjaxCartController update called with data:', $request->all());
            
            $response = $this->cartService->update($request);
            
            Log::info('Cart update response:', ['response' => $response]);
            
            return response()->json([
                'response' => $response, 
                'messages' => __('messages.success.update_cart'),
                'code' => (!$response) ? 11 : 10,
            ]); 
        } catch (\Exception $e) {
            Log::error('AjaxCartController update error: ' . $e->getMessage());
            $message = __('messages.error.cart_operation_failed');
            if (config('app.debug')) {
                $message .= ': ' . $e->getMessage();
            }
            return response()->json([
                'messages' => $message,
                'code' => 11,
            ], 500);
        }
    }

    public function delete(Request $request){
        try {
            $response = $this->cartService->delete($request);
            return response()->json([
                'response' => $response,
                'messages' => $response ? __('messages.success.delete') : __('messages.error.delete'),
                'code' => (!$response) ? 11 : 10,
            ]);
        } catch (\Exception $e) {
            Log::error('AjaxCartController delete error: ' . $e->getMessage());
            $message = __('messages.error.cart_operation_failed');
            if (config('app.debug')) {
                $message .= ': ' . $e->getMessage();
            }
            return response()->json([
                'messages' => $message,
                'code' => 11,
            ], 500);
        }
    }

   
}

<?php  
namespace App\Http\ViewComposers;

use Illuminate\View\View;
use App\Services\CartService;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\Log;

class CartComposer
{

    protected $cartService;

    public function __construct(
        CartService $cartService,
    ){
       $this->cartService = $cartService;
    }

    public function compose(View $view)
    {
        
        $carts = Cart::instance('shopping')->content();
        $carts = $this->cartService->remakeCart($carts);
        $cartCaculate = $this->cartService->cartAndPromotion();
        
        // Debug logging - chỉ enable khi cần debug (tốn performance)
        if (config('app.debug') && false) { // Disabled by default
            if ($carts->count() > 0) {
                foreach ($carts as $cart) {
                    $options = $cart->options ?? [];
                    Log::info('Cart item debug', [
                        'id' => $cart->id,
                        'name' => $cart->name,
                        'image' => $cart->image ?? 'null',
                        'options' => $options,
                        'product_id_in_options' => $options['product_id'] ?? 'null',
                        'type' => $options['type'] ?? 'null',
                        'is_oligo' => isset($options['type']) && $options['type'] === 'oligo' ? 'YES' : 'NO'
                    ]);
                    
                    // Kiểm tra nếu là oligo và có product_id
                    if (isset($options['type']) && $options['type'] === 'oligo' && isset($options['product_id'])) {
                        Log::info('Found oligo product with product_id', [
                            'cart_id' => $cart->id,
                            'product_id' => $options['product_id'],
                            'current_image' => $cart->image ?? 'null'
                        ]);
                    }
                }
            }
        }
        
        $view->with('cartShare', $cartCaculate);
        $view->with('cartCount', $carts->count()); // Số loại sản phẩm khác nhau thay vì tổng quantity
        $view->with('carts', $carts);

    }

   

}
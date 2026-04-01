<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\QrCodeController;
use App\Http\Controllers\Backend\Customer\CustomerController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// API để kiểm tra mã khách hàng trùng lặp
Route::get('/check-customer-code/{code}', [CustomerController::class, 'checkCustomerCode'])
    ->where('code', '[A-Za-z0-9_-]+');

Route::post('login', [AuthController::class, 'login'])->name('api.auth.login');

use App\Http\Controllers\Api\v1\ProductController as ProductControllerApi;

// Add this to your routes/api.php file
Route::get('/products/by-category', [ProductControllerApi::class, 'getProductsByCategory']);

// QR Code API Routes
Route::get('/check-status', [QrCodeController::class, 'checkStatus']);
Route::post('/activate-booking', [QrCodeController::class, 'activateBooking']);
Route::post('/deactivate-booking', [QrCodeController::class, 'deactivateBooking']);

// Oligo API Routes
use App\Http\Controllers\Api\OligoController;
Route::post('/oligo/validate-sequences', [OligoController::class, 'validateSequences']);
Route::post('/oligo/add-to-cart', [OligoController::class, 'addToCart'])->middleware('oligo.auth');

Route::get('/oligo/pricing', [OligoController::class, 'getPricing']);
Route::get('/oligo/pricing/settings', [OligoController::class, 'getPricingFromSettings']);
Route::get('/oligo/cart-details', [OligoController::class, 'getCartDetails']);
Route::get('/oligo/types/{productType}', [OligoController::class, 'getAvailableOligoTypes']);
Route::post('/oligo/validate', [OligoController::class, 'validateSequences']);

// CSRF Token API
Route::get('/csrf-token', function () {
    return response()->json([
        'csrf_token' => csrf_token()
    ]);
});


// Order QR Code API Routes
use App\Http\Controllers\Api\OrderQrCodeController;
Route::get('/order/{orderCode}/qr-code', [OrderQrCodeController::class, 'getQrCode']);
Route::post('/vietqr/generate', [OrderQrCodeController::class, 'generateFromVietQrString']);

// Cart API Routes
Route::get('/cart/count', function () {
    try {
        $cart = \Gloudemans\Shoppingcart\Facades\Cart::instance('shopping');
        $count = $cart->count();
        
        return response()->json([
            'success' => true,
            'count' => $count
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'count' => 0,
            'error' => 'Unable to get cart count'
        ], 500);
    }
});

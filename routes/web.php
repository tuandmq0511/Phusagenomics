<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Middleware\AuthenticateMiddleware;
use App\Http\Controllers\Backend\User\AuthController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Ajax\DashboardController as AjaxDashboardController;
use App\Http\Controllers\Backend\User\UserController;
use App\Http\Controllers\Backend\User\UserCatalogueController;
use App\Http\Controllers\Backend\User\PermissionController;
use App\Http\Controllers\Backend\Customer\CustomerCatalogueController;
use App\Http\Controllers\Backend\Customer\SourceController;
use App\Http\Controllers\Backend\DistributionController;
use App\Http\Controllers\Backend\Post\PostCatalogueController;
use App\Http\Controllers\Backend\Post\PostController;
use App\Http\Controllers\Backend\LanguageController;
use App\Http\Controllers\Backend\GenerateController;
use App\Http\Controllers\Backend\MenuController;
use App\Http\Controllers\Backend\SlideController;
use App\Http\Controllers\Backend\WidgetController;
use App\Http\Controllers\Backend\ReportController;
use App\Http\Controllers\Backend\OrderController;
use App\Http\Controllers\Backend\PriceQuoteController;
use App\Http\Controllers\Backend\Promotion\PromotionController;
use App\Http\Controllers\Backend\ReviewController;
use App\Http\Controllers\Ajax\LocationController;
use App\Http\Controllers\Ajax\MenuController as AjaxMenuController;
use App\Http\Controllers\Ajax\SlideController as AjaxSlideController;
use App\Http\Controllers\Ajax\ProductController as AjaxProductController;
use App\Http\Controllers\Ajax\SourceController as AjaxSourceController;
use App\Http\Controllers\Ajax\CartController as AjaxCartController;
use App\Http\Controllers\Ajax\OrderController as AjaxOrderController;
use App\Http\Controllers\Ajax\ReviewController as AjaxReviewController;
use App\Http\Controllers\Ajax\PostController as AjaxPostController;
use App\Http\Controllers\Ajax\DistributionController as AjaxDistributionController;
use App\Http\Controllers\Backend\Product\ProductCatalogueController;
use App\Http\Controllers\Backend\Product\ProductController;
use App\Http\Controllers\Backend\SystemController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\RouterController;
use App\Http\Controllers\Frontend\CartController;
// use App\Http\Controllers\Frontend\Payment\VnpayController; // Không dùng VNPay nữa
use App\Http\Controllers\Frontend\Payment\MomoController;
use App\Http\Controllers\Frontend\Payment\PaypalController;
use App\Http\Controllers\Frontend\CrawlerController;
use App\Http\Controllers\Frontend\ContactController as FeContactController;
use App\Http\Controllers\Frontend\NewsletterController as FeNewsletterController;
use App\Http\Controllers\Frontend\AuthController as FeAuthController;
use App\Http\Controllers\Frontend\AgencyAuthController as FeAgencyAuthController;
use App\Http\Controllers\Frontend\AgencyController as FeAgencyController;
use App\Http\Controllers\Api\QrCodeController;


use App\Http\Controllers\Backend\Lab\LabController;
use App\Http\Controllers\Backend\Location\LocationController as BackendLocationController;
use App\Http\Controllers\Backend\Device\DeviceController;
use App\Http\Controllers\Backend\BookingSlot\BookingSlotController;
use App\Http\Controllers\Frontend\DistributionController as FeDistributionController;
use App\Http\Controllers\Frontend\ProductCatalogueController as FeProductCatalogueController;
use Gloudemans\Shoppingcart\Facades\Cart;
use App\Http\Controllers\Backend\Crm\AgencyController;
use App\Http\Controllers\Backend\Crm\ConstructionController;
use App\Http\Controllers\Ajax\ConstructController as AjaxConstructController;
use App\Http\Controllers\Ajax\CustomerController as AjaxCustomerController;
use App\Http\Controllers\Frontend\MyOrder\MyOrderController;
use App\Mail\WelcomeRegisterMail;
use App\Mail\OrderMail;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Backend\Customer\CustomerController;
use App\Http\Controllers\Frontend\CustomerController as FeCustomerController;
use App\Http\Controllers\Lab\LabBookingController;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
//api
Route::get('/check-status', [QrCodeController::class, 'checkStatus']);

// ⛔ SECURITY: Test routes bị vô hiệu hóa vì lý do bảo mật
// Các routes này đã bị xóa vì cho phép bypass authentication và có thể bị lợi dụng:
// - /test-reset-password: Có thể spam database
// - /test-login-customer/{id}: Cho phép đăng nhập vào BẤT KỲ tài khoản nào chỉ bằng ID (CỰC KỲ NGUY HIỂM!)
// - /test-customer-auth: Expose thông tin user
// - /test-auth-simple: Expose thông tin authentication
//
// Nếu cần test trong môi trường local, uncomment và wrap trong:
// if (app()->environment('local')) { ... }

//bookking admin
Route::put('booking-slot/{booking_group}/update-status', [BookingSlotController::class, 'updateStatus'])
   ->name('booking-slot.update-status-put');
Route::delete('booking-slot/group/{booking_group}', [BookingSlotController::class, 'destroy'])->name('booking-slot.destroyGroup');
Route::delete('booking-slot/{booking_group}', [BookingSlotController::class, 'destroy'])
   ->name('booking-slot.destroy');
Route::match(['get', 'post'], '/send-mail-payment/{id}', [BookingSlotController::class, 'sendMailPayment'])->name('send-mail-payment');


Route::match(['get', 'post'], '/send-mail-checkin/{id}', [BookingSlotController::class, 'sendMailCheckIn'])->name('send-mail-checkin');
Route::get('/checkin/{id}', [BookingSlotController::class, 'ShowCheckIn'])->name('lab-booking.show-checkin');
Route::post('/admin/booking-slot/{booking_group}/update-status', [BookingSlotController::class, 'updateStatus'])
   ->name('admin.booking-slot.update-status');
Route::put('booking-slot/{booking_group}/update-status', [BookingSlotController::class, 'updateStatus'])
   ->name('booking-slot.update-status-duplicate');
Route::get('booking-slot/send-mail-payment/{id}', [BookingSlotController::class, 'sendPaymentMail'])->name('booking-slot.send-payment');


Route::get('/checkin/verify', [\App\Http\Controllers\Lab\CheckInController::class, 'verifyQr']);
Route::get('/booking-qr/{id}', [BookingController::class, 'showQrCode'])->name('booking.qr');
Route::get('/booking', [BookingController::class, 'index'])->name('booking.index');
Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
Route::get('/districts/{provinceCode}', [LocationController::class, 'getDistricts']);
// Test email route đã được loại bỏ để bảo mật

// ✅ SECURITY: Protected với auth middleware và rate limiting
Route::get('/resend-order-mail/{orderId}', function ($orderId) {
   try {
      // Tìm đơn hàng theo ID hoặc code
      $order = \App\Models\Order::with(['products', 'productions'])
         ->where('id', $orderId)
         ->orWhere('code', $orderId)
         ->first();
      
      if (!$order) {
         return "Không tìm thấy đơn hàng với ID/Code: {$orderId}";
      }
      
      // Chuẩn bị dữ liệu cho email (giống như trong OrderController::resendMail)
      $carts = collect($order->products)->map(function($p){
         return (object)[
            'name' => $p->pivot->name,
            'qty' => (int)$p->pivot->qty,
            'price' => (int)$p->pivot->price,
            'priceOriginal' => (int)($p->pivot->priceOriginal ?? $p->pivot->price),
            'options' => $p->pivot->options ?? []
         ];
      });
      
      $cartCaculate = $order->cart ?? [];
      if (!isset($cartCaculate['cartTotal'])) {
         $cartCaculate['cartTotal'] = $order->cart['cartTotal'] ?? 0;
      }
      if (!isset($cartCaculate['cartDiscount'])) {
         $cartCaculate['cartDiscount'] = $order->promotion['discount'] ?? 0;
      }
      
      $data = [
         'order' => $order,
         'carts' => $carts,
         'cartCaculate' => $cartCaculate,
         'cartPromotion' => $order->promotion ?? [],
      ];
      
      // Thêm QR code cho đơn hàng thanh toán online
      if($order->method === 'online' && $order->payment !== 'paid') {
         try {
            $transferContent = $order->fullname . ' thanh toan don hang #' . ($order->code ?? $order->id);
            $bankInfo = config('bank_transfer.bank_name', 'Vietcombank') . "\n" . 
                       config('bank_transfer.account_number', '') . "\n" . 
                       config('bank_transfer.account_holder', '') . "\n" .
                       "So tien: " . number_format($order->cart['cartTotal'] ?? 0) . "d\n" .
                       "Noi dung: " . $transferContent;
            
            $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/';
            $qrCodeSrc = $qrApiUrl . '?size=300x300&data=' . urlencode($bankInfo);
            
            $data['hasQrCode'] = true;
            $data['qrCodeSrc'] = $qrCodeSrc;
            $data['qrCodeDownloadUrl'] = $qrCodeSrc;
         } catch (\Exception $e) {
            $data['hasQrCode'] = false;
         }
      }
      
      // Gửi email
      // ✅ Sử dụng email người đặt hàng, không phải email người nhận
      $emailTo = request('email', $order->getPayerEmail());
      Mail::to($emailTo)->send(new OrderMail($data));
      
      return "✅ Email xác nhận đặt hàng đã được gửi lại thành công!<br>" .
             "📧 Đến: {$emailTo}<br>" .
             "📦 Đơn hàng: #" . ($order->code ?? $order->id) . " (ID: {$order->id})<br>" .
             "👤 Khách hàng: {$order->fullname}";
   } catch (\Exception $e) {
       return "❌ Lỗi khi gửi email: " . $e->getMessage() . "<br>" .
             "Trace: <pre>" . $e->getTraceAsString() . "</pre>";
   }
})->middleware(['auth', 'throttle:5,1']); // ✅ Bảo vệ với auth và rate limit 5 requests/phút

// Test routes đã được loại bỏ để bảo mật

/* FRONTEND ROUTES  */
Route::get('/', [HomeController::class, 'index'])->name('home.index');
// Route::get('/', function () {
//    return redirect()->route('lab-booking.store');
// })->name('home.index');


// My Order pages
Route::get('/lich-su-mua-hang' . config('apps.general.suffix'), [MyOrderController::class, 'index'])->name('my-order.index.html');
Route::get('/lich-su-dat-lich' . config('apps.general.suffix'), [MyOrderController::class, 'bookingsIndex'])->name('customer.bookings.html');
Route::get('/don-hang-cua-toi/{code}', [MyOrderController::class, 'detail'])->name('my-order.detail');
Route::get('/don-hang-cua-toi/{code}/oligo/{productKey}', [MyOrderController::class, 'oligoDetail'])->name('my-order.oligo-detail');
Route::get('/don-hang-cua-toi/{code}/oligo/{productKey}/download-excel', [MyOrderController::class, 'downloadOligoExcel'])->name('my-order.oligo-download-excel');
Route::post('/don-hang-cua-toi/{code}/huy', [MyOrderController::class, 'cancel'])->name('my-order.cancel');
Route::get('/ho-tro-don-hang' . config('apps.general.suffix'), [MyOrderController::class, 'orderSupport'])->name('my-order.support.html')->middleware('auth:customer');

Route::get('crawler', [CrawlerController::class, 'index'])->name('crawler.ckfinder');
Route::get('crawlerUpdate', [CrawlerController::class, 'crawlerUpdate'])->name('crawler.update');
Route::get('crawlerProduct', [CrawlerController::class, 'crawlerProduct'])->name('crawler.product');
Route::get('crawlerUpdateProduct', [CrawlerController::class, 'updateProduct'])->name('crawler.product.update');


Route::get('tim-kiem' . config('apps.general.suffix'), [FeProductCatalogueController::class, 'search'])->name('product.catalogue.search');
Route::get('product/{id}/document/{documentId}/download', [\App\Http\Controllers\Frontend\ProductController::class, 'downloadDocument'])->where(['id' => '[0-9]+', 'documentId' => '[0-9]+'])->name('product.document.download');
Route::get('lien-he' . config('apps.general.suffix'), [FeContactController::class, 'index'])->name('fe.contact.index');
Route::post('lien-he' . config('apps.general.suffix'), [FeContactController::class, 'store'])->name('fe.contact.store');

// Newsletter subscription
Route::post('newsletter/subscribe', [FeNewsletterController::class, 'subscribe'])->name('fe.newsletter.subscribe');
Route::get('newsletter/unsubscribe', [FeNewsletterController::class, 'unsubscribe'])->name('fe.newsletter.unsubscribe');

/* CUSTOMER  */
Route::get('customer/loginOPCE'.config('apps.general.suffix'), [FeAuthController::class, 'index'])->name('fe.auth.login'); 
Route::get('customer/login'.config('apps.general.suffix'), [FeAuthController::class, 'indexTemplate'])->name('fe.auth.login.template');
Route::get('customer/check/login'.config('apps.general.suffix'), [FeAuthController::class, 'login'])->name('fe.auth.dologin');
Route::post('customer/check/login-template'.config('apps.general.suffix'), [FeAuthController::class, 'loginTemplate'])->name('fe.auth.dologin.template');

Route::get('customer/password/forgot'.config('apps.general.suffix'), [FeAuthController::class, 'forgotCustomerPassword'])->name('forgot.customer.password');
Route::get('customer/password/email'.config('apps.general.suffix'), [FeAuthController::class, 'verifyCustomerEmail'])->name('customer.password.email');
Route::get('customer/register'.config('apps.general.suffix'), [FeAuthController::class, 'register'])->name('customer.register');
Route::post('customer/reg'.config('apps.general.suffix'), [FeAuthController::class, 'registerAccount'])->name('customer.reg');

// Sửa lại routes reset password
Route::get('customer/password/reset/{token}'.config('apps.general.suffix'), [FeAuthController::class, 'showResetForm'])->name('customer.password.reset');
Route::post('customer/password/reset'.config('apps.general.suffix'), [FeAuthController::class, 'resetPassword'])->name('customer.password.update');

// Email verification routes
Route::get('customer/verify-email/{token}'.config('apps.general.suffix'), [FeAuthController::class, 'verifyEmail'])->name('customer.verify.email');
Route::post('customer/resend-verification'.config('apps.general.suffix'), [FeAuthController::class, 'resendVerificationEmail'])->name('customer.resend.verification');

// Email change verification route (public - user clicks from email)
Route::get('customer/email-change/verify/{token}'.config('apps.general.suffix'), [FeCustomerController::class, 'verifyEmailChange'])->name('customer.email-change.verify');

Route::group(['middleware' => ['customer']], function () {
   Route::get('customer/profile'.config('apps.general.suffix'), [FeCustomerController::class, 'profile'])->name('customer.profile');
   Route::get('customer/edit-profile'.config('apps.general.suffix'), [FeCustomerController::class, 'editProfile'])->name('customer.edit-profile');
   Route::post('customer/profile/update'.config('apps.general.suffix'), [FeCustomerController::class, 'updateProfile'])->name('customer.profile.update');
   Route::post('customer/email-change/send-verification'.config('apps.general.suffix'), [FeCustomerController::class, 'sendEmailVerification'])->name('customer.email-change.send-verification');
   Route::get('customer/password/change'.config('apps.general.suffix'), [FeCustomerController::class, 'passwordForgot'])->name('customer.password.change');
   Route::post('customer/password/recovery'.config('apps.general.suffix'), [FeCustomerController::class, 'recovery'])->name('customer.password.recovery');
   Route::get('customer/logout'.config('apps.general.suffix'), [FeCustomerController::class, 'logout'])->name('customer.logout');
   Route::get('customer/construction'.config('apps.general.suffix'), [FeCustomerController::class, 'construction'])->name('customer.construction');
   Route::get('customer/construction/{id}/product'.config('apps.general.suffix'), [FeCustomerController::class, 'constructionProduct'])->name('customer.construction.product')->where(['id' => '[0-9]+']);
   Route::get('customer/warranty/check'.config('apps.general.suffix'), [FeCustomerController::class, 'warranty'])->name('customer.check.warranty');
   Route::post('customer/warranty/active', [FeCustomerController::class, 'active'])->name('customer.active.warranty');
   Route::get('lich-su-dat-lich/{id}', [MyOrderController::class, 'bookingDetail'])->name('customer.bookings.show');
   Route::get('customer/notifications'.config('apps.general.suffix'), [\App\Http\Controllers\Ajax\FrontendNotificationController::class, 'index'])->name('customer.notifications');
});




/* AGENCY  */
Route::get('agency/login' . config('apps.general.suffix'), [FeAgencyAuthController::class, 'indexAgency'])->name('fe.auth.agency.login');
Route::get('agency/check/login' . config('apps.general.suffix'), [FeAgencyAuthController::class, 'login'])->name('fe.auth.agency.dologin');
Route::get('agency/password/forgot' . config('apps.general.suffix'), [FeAgencyAuthController::class, 'forgotAgencyPassword'])->name('forgot.agency.password');
Route::get('agency/password/email' . config('apps.general.suffix'), [FeAgencyAuthController::class, 'verifyAgencyEmail'])->name('agency.password.email');
Route::get('agency/password/update' . config('apps.general.suffix'), [FeAgencyAuthController::class, 'updatePassword'])->name('agency.update.password');
Route::post('agency/password/change' . config('apps.general.suffix'), [FeAgencyAuthController::class, 'changePassword'])->name('agency.password.reset');

Route::group(['middleware' => ['agency']], function () {
   Route::get('agency/profile' . config('apps.general.suffix'), [FeAgencyController::class, 'profile'])->name('agency.profile');
   Route::post('agency/profile/update' . config('apps.general.suffix'), [FeAgencyController::class, 'updateProfile'])->name('agency.profile.update');
   Route::get('agency/password/reset' . config('apps.general.suffix'), [FeAgencyController::class, 'passwordForgot'])->name('agency.password.change');
   Route::post('agency/password/recovery' . config('apps.general.suffix'), [FeAgencyController::class, 'recovery'])->name('agency.password.recovery');
   Route::get('agency/logout' . config('apps.general.suffix'), [FeAgencyController::class, 'logout'])->name('agency.logout');
   Route::get('agency/customer' . config('apps.general.suffix'), [FeAgencyController::class, 'customer'])->name('agency.customer');
   Route::get('agency/construction' . config('apps.general.suffix'), [FeAgencyController::class, 'construction'])->name('agency.construction');
   Route::get('agency/construction/{id}/product' . config('apps.general.suffix'), [FeAgencyController::class, 'constructionProduct'])->name('agency.construction.product')->where(['id' => '[0-9]+']);
   Route::get('agency/warranty/check' . config('apps.general.suffix'), [FeAgencyController::class, 'warranty'])->name('agency.check.warranty');
   Route::post('agency/warranty/active', [FeAgencyController::class, 'active'])->name('agency.active.warranty');

   Route::get('agency/construction/create', [FeAgencyController::class, 'createConstruction'])->name('agency.construction.create');
   Route::post('agency/construction/store', [FeAgencyController::class, 'storeConstruction'])->name('agency.construction.store');
   Route::get('agency/construction/{id}/edit', [FeAgencyController::class, 'editConstruction'])->where(['id' => '[0-9]+'])->name('agency.construction.edit');
   Route::post('agency/construction/{id}/update', [FeAgencyController::class, 'updateConstruction'])->where(['id' => '[0-9]+'])->name('agency.construction.update');
   Route::get('agency/construction/{id}/delete', [FeAgencyController::class, 'deleteConstruction'])->where(['id' => '[0-9]+'])->name('agency.construction.delete');
   Route::delete('agency/construction/{id}/destroy', [FeAgencyController::class, 'destroyConstruction'])->where(['id' => '[0-9]+'])->name('agency.construction.destroy');

   Route::get('agency/customer/create', [FeAgencyController::class, 'createCustomer'])->name('agency.customer.create');
   Route::post('agency/customer/store', [FeAgencyController::class, 'storeCustomer'])->name('agency.customer.store');
});




Route::get('he-thong-phan-phoi' . config('apps.general.suffix'), [FeDistributionController::class, 'index'])->name('distribution.list.index');
Route::get('danh-sach-yeu-thich' . config('apps.general.suffix'), [FeProductCatalogueController::class, 'wishlist'])->middleware('customer')->name('product.catalogue.wishlist');
Route::get('gio-hang' . config('apps.general.suffix'), [CartController::class, 'index'])->middleware('customer')->name('fe.cart.index');
Route::get('thanh-toan' . config('apps.general.suffix'), [CartController::class, 'checkout'])->middleware('customer')->name('cart.checkout');

// Lab Booking Routes with .html suffix (phải đặt trước route {canonical})
Route::get('/lab-booking' . config('apps.general.suffix'), [\App\Http\Controllers\Lab\LabBookingController::class, 'index'])->name('lab-booking.index.html');
// GET route without suffix (for direct access)
Route::get('/lab-booking', [\App\Http\Controllers\Lab\LabBookingController::class, 'index'])->name('lab-booking.index');
Route::get('/lab-booking/success/{bookingId}' . config('apps.general.suffix'), [\App\Http\Controllers\Lab\LabBookingController::class, 'success'])->name('lab-booking.success.html');
Route::get('/lab-booking/payment/{bookingId}' . config('apps.general.suffix'), [\App\Http\Controllers\Lab\LabBookingController::class, 'payment'])->name('lab-booking.payment.html');
Route::get('/lab-booking/detail/{bookingId}' . config('apps.general.suffix'), [\App\Http\Controllers\Lab\LabBookingController::class, 'detail'])->name('lab-booking.detail.html');
Route::get('/success-token/{bookingId}' . config('apps.general.suffix'), [\App\Http\Controllers\Lab\LabBookingController::class, 'successToken'])->name('lab-booking.success-token.html');
// API route không cần .html (cho redirect từ API)
Route::get('/success-token/{bookingId}', [\App\Http\Controllers\Lab\LabBookingController::class, 'successToken'])->name('lab-booking.success-token');
// POST routes không cần .html
Route::post('/lab-booking', [\App\Http\Controllers\Lab\LabBookingController::class, 'store'])->name('lab-booking.store');
Route::post('/lab-booking/token-wallet-booking', [\App\Http\Controllers\Lab\LabBookingController::class, 'tokenWalletBooking'])->name('lab-booking.token-wallet-booking');
// API routes không cần .html
Route::group(['prefix' => 'lab-booking/api'], function () {
    Route::get('/labs/{locationId}', [\App\Http\Controllers\Lab\LabBookingController::class, 'getLabsByLocation']);
    Route::get('/devices/{labId}', [\App\Http\Controllers\Lab\LabBookingController::class, 'getDevicesByLab']);
    Route::get('/available-slots/{deviceId}/{date}', [\App\Http\Controllers\Lab\LabBookingController::class, 'checkAvailableSlots']);
    Route::get('/summary', [\App\Http\Controllers\Lab\LabBookingController::class, 'getSummary']);
    Route::post('/cancel/{bookingId}', [\App\Http\Controllers\Lab\LabBookingController::class, 'cancel']);
});


// Accumulated Fund Routes with .html suffix (phải đặt trước route {canonical})
Route::middleware(['auth:customer'])->group(function () {
    Route::get('/accumulated-fund' . config('apps.general.suffix'), [\App\Http\Controllers\Frontend\AccumulatedFundController::class, 'index'])->name('accumulated-fund.index.html');
    // GET route without suffix (for direct access)
    Route::get('/accumulated-fund', [\App\Http\Controllers\Frontend\AccumulatedFundController::class, 'index'])->name('accumulated-fund.index');
    Route::get('/accumulated-fund/balance' . config('apps.general.suffix'), [\App\Http\Controllers\Frontend\AccumulatedFundController::class, 'getBalance'])->name('accumulated-fund.balance.html');
    Route::get('/accumulated-fund/history' . config('apps.general.suffix'), [\App\Http\Controllers\Frontend\AccumulatedFundController::class, 'history'])->name('accumulated-fund.history.html');
    // API routes không cần .html (GET cho API endpoints)
    Route::get('/accumulated-fund/balance', [\App\Http\Controllers\Frontend\AccumulatedFundController::class, 'getBalance'])->name('accumulated-fund.balance');
    // POST routes không cần .html
    Route::post('/accumulated-fund/deposit', [\App\Http\Controllers\Frontend\AccumulatedFundController::class, 'processDeposit'])->name('accumulated-fund.process-deposit');
    Route::post('/accumulated-fund/confirm-payment', [\App\Http\Controllers\Frontend\AccumulatedFundController::class, 'confirmPayment'])->name('accumulated-fund.confirm-payment');
    Route::post('/accumulated-fund/check-promotion', [\App\Http\Controllers\Frontend\AccumulatedFundController::class, 'checkPromotion'])->name('accumulated-fund.check-promotion');
    Route::post('/accumulated-fund/check-deposit-status', [\App\Http\Controllers\Frontend\AccumulatedFundController::class, 'checkDepositStatus'])->name('accumulated-fund.check-deposit-status');
});

Route::get('{canonical}' . config('apps.general.suffix'), [RouterController::class, 'index'])->name('router.index')->where('canonical', '[a-zA-Z0-9-]+');
Route::get('{canonical}/trang-{page}' . config('apps.general.suffix'), [RouterController::class, 'page'])->name('router.page')->where('canonical', '[a-zA-Z0-9-]+')->where('page', '[0-9]+');
Route::post('cart/create', [CartController::class, 'store'])->middleware('customer')->name('cart.store');
Route::post('cart/apply-voucher', [CartController::class, 'applyVoucher'])->middleware('customer')->name('cart.apply-voucher');
Route::get('cart/payment' . config('apps.general.suffix'), [CartController::class, 'payment'])->middleware('customer')->name('cart.payment');
Route::post('cart/process-payment', [CartController::class, 'processPayment'])->middleware('customer')->name('cart.process-payment');
Route::post('cart/cancel-payment', [CartController::class, 'cancelPayment'])->middleware('customer')->name('cart.cancel-payment');
Route::get('cart/{code}/success' . config('apps.general.suffix'), [CartController::class, 'success'])->name('cart.success')->where(['code' => '[0-9]+']);
Route::get('cart/payment-status/{orderId}', [CartController::class, 'checkPaymentStatus'])->middleware('customer')->name('cart.payment.status')->where(['orderId' => '[0-9]+']);

/* FRONTEND SYSTEM */


Route::get('ajax/post/video', [AjaxPostController::class, 'video'])->name('post.video');
Route::post('ajax/product/wishlist', [AjaxProductController::class, 'wishlist'])->name('product.wishlist');

Route::get('ajax/distribution/getMap', [AjaxDistributionController::class, 'getMap'])->name('distribution.getMap');

/* VNPAY - Đã tắt, không sử dụng cổng thanh toán bên thứ ba */
// Route::get('return/vnpay' . config('apps.general.suffix'), [VnpayController::class, 'vnpay_return'])->name('vnpay.return');
// Route::get('return/vnpay_ipn' . config('apps.general.suffix'), [VnpayController::class, 'vnpay_ipn'])->name('vnpay.ipn');

Route::get('return/momo' . config('apps.general.suffix'), [MomoController::class, 'momo_return'])->name('momo.momo_return');
Route::get('return/ipn' . config('apps.general.suffix'), [MomoController::class, 'vnpay_ipn'])->name('momo.momo_ipn');

/* SePay webhook: tự động xác nhận chuyển khoản ngân hàng (VietQR) */
Route::post('webhook/sepay', [\App\Http\Controllers\Webhook\SePayWebhookController::class, 'handle'])->name('webhook.sepay');

// Route::get('paypal/success' . config('apps.general.suffix'), [PaypalController::class, 'success'])->name('paypal.success');
// Route::get('paypal/cancel' . config('apps.general.suffix'), [PaypalController::class, 'cancel'])->name('paypal.cancel');

/* Oligo Details */
Route::get('oligo/details/{id}' . config('apps.general.suffix'), [\App\Http\Controllers\Api\OligoController::class, 'show'])->name('oligo.details');
Route::get('oligo/cart-details/{cartItemId}' . config('apps.general.suffix'), [\App\Http\Controllers\Frontend\OligoController::class, 'cartDetails'])->name('oligo.cart-details');

// Test/debug routes đã được loại bỏ để bảo mật

/* Oligo Template Download - Public route */
Route::get('oligo/download-template', [\App\Http\Controllers\Backend\OligoController::class, 'downloadTemplate'])->name('oligo.download-template');


/* FRONTEND AJAX ROUTE */
Route::post('ajax/review/create', [AjaxReviewController::class, 'create'])->name('ajax.review.create');
Route::get('ajax/product/filter', [AjaxProductController::class, 'filter'])->name('ajax.filter');
Route::post('ajax/cart/create', [AjaxCartController::class, 'create'])->name('ajax.cart.create');
Route::post('ajax/cart/update', [AjaxCartController::class, 'update'])->name('ajax.cart.update');
Route::post('ajax/cart/delete', [AjaxCartController::class, 'delete'])->name('ajax.cart.delete');
Route::get('ajax/location/getLocation', [LocationController::class, 'getLocation'])->name('ajax.location.index');
Route::post('updatePermission', [CustomerCatalogueController::class, 'updatePermission'])->name('customer.catalogue.updatePermission');

// CSRF Token route (moved from api.php to ensure session support)
Route::get('api/csrf-token', function () {
    return response()->json([
        'csrf_token' => csrf_token()
    ]);
})->name('api.csrf-token');


Route::get('ajax/dashboard/findModelObject', [AjaxDashboardController::class, 'findModelObject'])->name('ajax.dashboard.findModelObject');

Route::get('ajax/notifications/refresh', [AjaxDashboardController::class, 'refreshNotifications'])->name('ajax.notifications.refresh');

// Notification routes - ✅ Hỗ trợ CẢ User (web) VÀ Customer (customer)
Route::group(['prefix' => 'notification', 'middleware' => 'auth:web,customer'], function () {
    Route::get('messages', [\App\Http\Controllers\Backend\NotificationController::class, 'messages'])->name('notification.messages');
    Route::get('notifications', [\App\Http\Controllers\Backend\NotificationController::class, 'notifications'])->name('notification.notifications');
    Route::post('mark-read', [\App\Http\Controllers\Backend\NotificationController::class, 'markAsRead'])->name('notification.mark-read');
    Route::post('mark-all-read', [\App\Http\Controllers\Backend\NotificationController::class, 'markAllAsRead'])->name('notification.mark-all-read');
});

// Contact routes (backend) - ✅ Hỗ trợ CẢ User (web) VÀ Customer (customer)
Route::group(['prefix' => 'admin/contact', 'middleware' => ['auth:web,customer', 'locale', 'backend_default_locale']], function () {
    Route::get('/', [\App\Http\Controllers\Backend\ContactController::class, 'index'])->name('contact.index');
    Route::get('/{id}', [\App\Http\Controllers\Backend\ContactController::class, 'show'])->name('contact.show');
    Route::post('/{id}/mark-read', [\App\Http\Controllers\Backend\ContactController::class, 'markAsRead'])->name('contact.mark-read');
});

// Newsletter routes (backend) - ✅ Hỗ trợ CẢ User (web) VÀ Customer (customer)
Route::group(['prefix' => 'admin/newsletter', 'middleware' => ['auth:web,customer', 'locale', 'backend_default_locale']], function () {
    Route::get('/', [\App\Http\Controllers\Backend\NewsletterController::class, 'index'])->name('admin.newsletter.index');
    Route::get('/export', [\App\Http\Controllers\Backend\NewsletterController::class, 'export'])->name('admin.newsletter.export');
    Route::post('/send-promotion', [\App\Http\Controllers\Backend\NewsletterController::class, 'sendPromotion'])->name('admin.newsletter.send-promotion');
    Route::post('/{id}/unsubscribe', [\App\Http\Controllers\Backend\NewsletterController::class, 'unsubscribe'])->name('admin.newsletter.unsubscribe');
    Route::post('/{id}/resubscribe', [\App\Http\Controllers\Backend\NewsletterController::class, 'resubscribe'])->name('admin.newsletter.resubscribe');
});

// Frontend notification routes
Route::get('ajax/frontend/notifications', [\App\Http\Controllers\Ajax\FrontendNotificationController::class, 'getCustomerNotifications'])->name('ajax.frontend.notifications');

// Serve chat attachments (public access for uploaded files)
Route::get('storage/chat-attachments/{path}', function ($path) {
    $filePath = storage_path('app/public/chat-attachments/' . $path);
    
    if (!file_exists($filePath)) {
        abort(404);
    }
    
    return response()->file($filePath);
})->where('path', '.*')->name('chat.attachment');

// Frontend chat routes - yêu cầu đăng nhập
Route::middleware(['auth:customer'])->group(function () {
    Route::post('ajax/chat/send-message', [\App\Http\Controllers\Ajax\ChatController::class, 'sendMessage'])->name('ajax.chat.send-message');
    Route::post('ajax/chat/upload-attachment', [\App\Http\Controllers\Ajax\ChatController::class, 'uploadAttachment'])->name('ajax.chat.upload-attachment');
    Route::get('ajax/chat/get-messages', [\App\Http\Controllers\Ajax\ChatController::class, 'getMessages'])->name('ajax.chat.get-messages');
    Route::get('ajax/chat/get-orders', [\App\Http\Controllers\Ajax\ChatController::class, 'getOrders'])->name('ajax.chat.get-orders');
    Route::get('ajax/chat/get-order-details', [\App\Http\Controllers\Ajax\ChatController::class, 'getOrderDetails'])->name('ajax.chat.get-order-details');
    Route::get('ajax/chat/get-order-messages', [\App\Http\Controllers\Ajax\ChatController::class, 'getOrderMessages'])->name('ajax.chat.get-order-messages');
});

// Order notification routes
Route::middleware(['auth:customer'])->group(function () {
    Route::get('ajax/order/notifications', [\App\Http\Controllers\Ajax\OrderNotificationController::class, 'getOrderNotifications'])->name('ajax.order.notifications');
    Route::post('ajax/order/notifications/mark-read', [\App\Http\Controllers\Ajax\OrderNotificationController::class, 'markAsRead'])->name('ajax.order.notifications.mark-read');
    Route::post('ajax/order/notifications/mark-all-read', [\App\Http\Controllers\Ajax\OrderNotificationController::class, 'markAllAsRead'])->name('ajax.order.notifications.mark-all-read');
});

// ================= BACKEND ROUTES =================

Route::group(['prefix' => 'admin', 'middleware' => ['admin', 'locale', 'backend_default_locale']], function () {
    // Oligo admin actions (moved to OligoController group below). Add only quick view here.
    Route::get('oligo/{id}/quick', [\App\Http\Controllers\Backend\OligoController::class, 'quickShow'])->name('admin.oligo.quick');

    // Order payment admin actions
    Route::patch('order/{order}/method', [\App\Http\Controllers\Backend\OrderPaymentController::class, 'updateMethod'])->name('admin.order.method');
    Route::post('order/{order}/transaction', [\App\Http\Controllers\Backend\OrderPaymentController::class, 'storeTransaction'])->name('admin.order.transaction');
    Route::post('order/{order}/add-payment', [\App\Http\Controllers\Backend\OrderController::class, 'addPayment'])->name('admin.order.add-payment');
    Route::post('order/{orderId}/update-document-link', [\App\Http\Controllers\Backend\OrderController::class, 'updateDocumentLink'])->name('admin.order.update-document-link');
    Route::post('order/{orderId}/update-invoice-number', [\App\Http\Controllers\Backend\OrderController::class, 'updateInvoiceNumber'])->name('admin.order.update-invoice-number');
    Route::get('/', [AuthController::class, 'index'])->name('auth.admin')->middleware('login');
    Route::get('logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');

    Route::get('booking-slot/cancelled/{id}', [\App\Http\Controllers\Backend\BookingSlot\BookingSlotController::class, 'showCancelled'])->name('booking-slot.cancelled.show');
    Route::delete('booking-slot/cancelled/{booking_group}', [\App\Http\Controllers\Backend\BookingSlot\BookingSlotController::class, 'destroyCancelled'])->name('booking-slot.cancelled.destroy');
    Route::post('booking-slot/cancel/{booking_group}', [\App\Http\Controllers\Backend\BookingSlot\BookingSlotController::class, 'cancel'])->name('booking-slot.cancel');
    Route::get('booking-slot/show/{booking_group}', [\App\Http\Controllers\Backend\BookingSlot\BookingSlotController::class, 'show'])->name('admin.booking-slot.show');

    Route::get('dashboard/index', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('dashboard/export', [DashboardController::class, 'exportDashboard'])->name('dashboard.export');
    Route::get('dashboard/export-customers', [DashboardController::class, 'exportCustomers'])->name('dashboard.exportCustomers');
    Route::get('dashboard/booking', [DashboardController::class, 'bookingDashboard'])->name('dashboard.booking');
    Route::get('ajax/booking/chart', [DashboardController::class, 'ajaxBookingChart'])->name('ajax.booking.chart');




    // --- Các group backend giữ nguyên, chỉ di chuyển vào trong group 'admin' này ---
    Route::group(['prefix' => 'user'], function () {
        Route::get('index', [UserController::class, 'index'])->name('user.index');
        Route::get('create', [UserController::class, 'create'])->name('user.create');
        Route::post('store', [UserController::class, 'store'])->name('user.store');
        Route::get('{id}/edit', [UserController::class, 'edit'])->where(['id' => '[0-9]+'])->name('user.edit');
        Route::post('{id}/update', [UserController::class, 'update'])->where(['id' => '[0-9]+'])->name('user.update');
        Route::get('{id}/delete', [UserController::class, 'delete'])->where(['id' => '[0-9]+'])->name('user.delete');
        Route::delete('{id}/destroy', [UserController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('user.destroy');
    });

    Route::group(['prefix' => 'lab'], function () {
        Route::get('index', [LabController::class, 'index'])->name('lab.index');
        Route::get('create', [LabController::class, 'create'])->name('lab.create');
        Route::post('store', [LabController::class, 'store'])->name('lab.store');
        Route::get('edit/{id}', [LabController::class, 'edit'])->name('lab.edit');
        Route::put('update/{id}', [LabController::class, 'update'])->name('lab.update');
        Route::get('delete/{id}', [LabController::class, 'delete'])->name('lab.delete');
    });

    Route::group(['prefix' => 'location'], function () {
        Route::get('index', [BackendLocationController::class, 'index'])->name('location.index');
        Route::get('create', [BackendLocationController::class, 'create'])->name('location.create');
        Route::post('store', [BackendLocationController::class, 'store'])->name('location.store');
        Route::get('edit/{id}', [BackendLocationController::class, 'edit'])->name('location.edit');
        Route::put('update/{id}', [BackendLocationController::class, 'update'])->name('location.update');
        Route::get('delete/{id}', [BackendLocationController::class, 'delete'])->name('location.delete');
    });

    Route::prefix('device')->name('device.')->group(function () {
        Route::get('/index', [DeviceController::class, 'index'])->name('index');
        Route::get('/create', [DeviceController::class, 'create'])->name('create');
        Route::post('/store', [DeviceController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [DeviceController::class, 'edit'])->name('edit');
        Route::put('/update/{device}', [DeviceController::class, 'update'])->name('update');
        Route::get('/delete/{id}', [DeviceController::class, 'delete'])->name('delete');
    });

    Route::prefix('booking-slot')->name('booking-slot.')->group(function () {
        Route::get('/index', [BookingSlotController::class, 'index'])->name('index');
        Route::get('/create', [BookingSlotController::class, 'create'])->name('create');
        Route::post('/store', [BookingSlotController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [BookingSlotController::class, 'edit'])->name('edit');
        Route::put('/{id}/update', [BookingSlotController::class, 'update'])->name('update');
        Route::get('/{id}/show', [BookingSlotController::class, 'show'])->name('show');
        Route::get('/{id}/delete', [BookingSlotController::class, 'delete'])->name('delete');
        Route::put('/{id}/update-status', [BookingSlotController::class, 'updateStatus'])->name('update-status');

        Route::get('/check-availability', [BookingSlotController::class, 'checkAvailability'])->name('checkAvailability');

        Route::match(['get', 'post'], '/send-mail-payment/{id}', [BookingSlotController::class, 'sendMailPayment'])->name('send-mail-payment');

        Route::match(['get', 'post'], '/send-mail-checkin/{id}', [BookingSlotController::class, 'sendMailCheckIn'])->name('send-mail-checkin');

        Route::put('/group/{groupId}/update-status', [BookingSlotController::class, 'updateGroupStatus'])->name('group.update-status');
        Route::delete('/group/{groupId}/destroy', [BookingSlotController::class, 'destroyGroup'])->name('group.destroy');
    });

    Route::group(['prefix' => 'room'], function () {
        Route::get('index', [LabController::class, 'index'])->name('room.index');
        Route::get('create', [LabController::class, 'create'])->name('room.create');
    });

    Route::group(['prefix' => 'user/catalogue'], function () {
        Route::get('index', [UserCatalogueController::class, 'index'])->name('user.catalogue.index');
        Route::get('create', [UserCatalogueController::class, 'create'])->name('user.catalogue.create');
        Route::post('store', [UserCatalogueController::class, 'store'])->name('user.catalogue.store');
        Route::get('{id}/edit', [UserCatalogueController::class, 'edit'])->where(['id' => '[0-9]+'])->name('user.catalogue.edit');
        Route::post('{id}/update', [UserCatalogueController::class, 'update'])->where(['id' => '[0-9]+'])->name('user.catalogue.update');
        Route::get('{id}/delete', [UserCatalogueController::class, 'delete'])->where(['id' => '[0-9]+'])->name('user.catalogue.delete');
        Route::delete('{id}/destroy', [UserCatalogueController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('user.catalogue.destroy');
        Route::get('permission', [UserCatalogueController::class, 'permission'])->name('user.catalogue.permission');
        Route::post('updatePermission', [UserCatalogueController::class, 'updatePermission'])->name('user.catalogue.updatePermission');
    });

    Route::group(['prefix' => 'customer'], function () {
        Route::get('index', [CustomerController::class, 'index'])->name('customer.index');
        Route::get('create', [CustomerController::class, 'create'])->name('customer.create');
        Route::post('store', [CustomerController::class, 'store'])->name('customer.store');
        Route::get('{id}/edit', [CustomerController::class, 'edit'])->where(['id' => '[0-9]+'])->name('customer.edit');
        Route::post('{id}/update', [CustomerController::class, 'update'])->where(['id' => '[0-9]+'])->name('customer.update');
        Route::post('{id}/verify-email', [CustomerController::class, 'verifyCustomerEmailByAdmin'])->where(['id' => '[0-9]+'])->name('customer.verify-email.admin');
        Route::get('{id}/delete', [CustomerController::class, 'delete'])->where(['id' => '[0-9]+'])->name('customer.delete');
        Route::delete('{id}/destroy', [CustomerController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('customer.destroy');
        
        // Routes cho pending registrations
        Route::post('pending/{id}/verify-email', [CustomerController::class, 'verifyPendingRegistrationByAdmin'])->where(['id' => '[0-9]+'])->name('customer.pending.verify-email');
        Route::delete('pending/{id}/delete', [CustomerController::class, 'deletePendingRegistration'])->where(['id' => '[0-9]+'])->name('customer.pending.delete');
    });

    Route::group(['prefix' => 'customer/catalogue'], function () {
      Route::get('index', [CustomerCatalogueController::class, 'index'])->name('customer.catalogue.index');
      Route::get('create', [CustomerCatalogueController::class, 'create'])->name('customer.catalogue.create');
      Route::post('store', [CustomerCatalogueController::class, 'store'])->name('customer.catalogue.store');
      Route::get('{id}/edit', [CustomerCatalogueController::class, 'edit'])->where(['id' => '[0-9]+'])->name('customer.catalogue.edit');
      Route::post('{id}/update', [CustomerCatalogueController::class, 'update'])->where(['id' => '[0-9]+'])->name('customer.catalogue.update');
      Route::get('{id}/delete', [CustomerCatalogueController::class, 'delete'])->where(['id' => '[0-9]+'])->name('customer.catalogue.delete');
      Route::delete('{id}/destroy', [CustomerCatalogueController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('customer.catalogue.destroy');
      Route::get('permission', [CustomerCatalogueController::class, 'permission'])->name('customer.catalogue.permission');
      Route::post('updatePermission', [CustomerCatalogueController::class, 'updatePermission'])->name('customer.catalogue.updatePermission');
   });

    Route::group(['prefix' => 'language'], function () {
        Route::get('index', [LanguageController::class, 'index'])->name('language.index')->middleware(['admin', 'locale']);
        Route::get('create', [LanguageController::class, 'create'])->name('language.create');
        Route::post('store', [LanguageController::class, 'store'])->name('language.store');
        Route::get('{id}/edit', [LanguageController::class, 'edit'])->where(['id' => '[0-9]+'])->name('language.edit');
        Route::post('{id}/update', [LanguageController::class, 'update'])->where(['id' => '[0-9]+'])->name('language.update');
        Route::get('{id}/delete', [LanguageController::class, 'delete'])->where(['id' => '[0-9]+'])->name('language.delete');
        Route::delete('{id}/destroy', [LanguageController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('language.destroy');
        Route::get('{id}/switch', [LanguageController::class, 'swicthBackendLanguage'])->where(['id' => '[0-9]+'])->name('language.switch');
        Route::get('{id}/{languageId}/{model}/translate', [LanguageController::class, 'translate'])->where(['id' => '[0-9]+', 'languageId' => '[0-9]+'])->name('language.translate');
        Route::post('storeTranslate', [LanguageController::class, 'storeTranslate'])->name('language.storeTranslate');
    });

    Route::group(['prefix' => 'generate'], function () {
        Route::get('index', [GenerateController::class, 'index'])->name('generate.index')->middleware(['admin', 'locale']);
        Route::get('create', [GenerateController::class, 'create'])->name('generate.create');
        Route::post('store', [GenerateController::class, 'store'])->name('generate.store');
        Route::get('{id}/edit', [GenerateController::class, 'edit'])->where(['id' => '[0-9]+'])->name('generate.edit');
        Route::post('{id}/update', [GenerateController::class, 'update'])->where(['id' => '[0-9]+'])->name('generate.update');
        Route::get('{id}/delete', [GenerateController::class, 'delete'])->where(['id' => '[0-9]+'])->name('generate.delete');
        Route::delete('{id}/destroy', [GenerateController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('generate.destroy');
    });

    Route::group(['prefix' => 'system'], function () {
        Route::get('index', [SystemController::class, 'index'])->name('system.index');
        Route::post('store', [SystemController::class, 'store'])->name('system.store');
        Route::get('{languageId}/translate', [SystemController::class, 'translate'])->where(['languageId' => '[0-9]+'])->name('system.translate');
        Route::post('{languageId}/saveTranslate', [SystemController::class, 'saveTranslate'])->where(['languageId' => '[0-9]+'])->name('system.save.translate');
    });

    Route::group(['prefix' => 'review'], function () {
        Route::get('index', [ReviewController::class, 'index'])->name('review.index');
        Route::get('{id}/approve', [ReviewController::class, 'approve'])->where(['id' => '[0-9]+'])->name('review.approve');
        Route::get('{id}/reject', [ReviewController::class, 'reject'])->where(['id' => '[0-9]+'])->name('review.reject');
        Route::get('{id}/delete', [ReviewController::class, 'delete'])->where(['id' => '[0-9]+'])->name('review.delete');
        Route::delete('{id}/delete', [ReviewController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('review.destroy');
    });

    Route::group(['prefix' => 'menu'], function () {
        Route::get('index', [MenuController::class, 'index'])->name('menu.index');
        Route::get('create', [MenuController::class, 'create'])->name('menu.create');
        Route::post('store', [MenuController::class, 'store'])->name('menu.store');
        Route::get('{id}/edit', [MenuController::class, 'edit'])->where(['id' => '[0-9]+'])->name('menu.edit');
        Route::get('{id}/editMenu', [MenuController::class, 'editMenu'])->where(['id' => '[0-9]+'])->name('menu.editMenu');
        Route::post('{id}/update', [MenuController::class, 'update'])->where(['id' => '[0-9]+'])->name('menu.update');
        Route::get('{id}/delete', [MenuController::class, 'delete'])->where(['id' => '[0-9]+'])->name('menu.delete');
        Route::delete('{id}/destroy', [MenuController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('menu.destroy');
        Route::get('{id}/children', [MenuController::class, 'children'])->where(['id' => '[0-9]+'])->name('menu.children');
        Route::post('{id}/saveChildren', [MenuController::class, 'saveChildren'])->where(['id' => '[0-9]+'])->name('menu.save.children');
        Route::get('{languageId}/{id}/translate', [MenuController::class, 'translate'])->where(['languageId' => '[0-9]+', 'id' => '[0-9]+'])->name('menu.translate');
        Route::post('{languageId}/saveTranslate', [MenuController::class, 'saveTranslate'])->where(['languageId' => '[0-9]+'])->name('menu.translate.save');
    });

    Route::group(['prefix' => 'post/catalogue'], function () {
        Route::get('index', [PostCatalogueController::class, 'index'])->name('post.catalogue.index');
        Route::get('create', [PostCatalogueController::class, 'create'])->name('post.catalogue.create');
        Route::post('store', [PostCatalogueController::class, 'store'])->name('post.catalogue.store');
        Route::get('{id}/edit', [PostCatalogueController::class, 'edit'])->where(['id' => '[0-9]+'])->name('post.catalogue.edit');
        Route::post('{id}/update', [PostCatalogueController::class, 'update'])->where(['id' => '[0-9]+'])->name('post.catalogue.update');
        Route::get('{id}/delete', [PostCatalogueController::class, 'delete'])->where(['id' => '[0-9]+'])->name('post.catalogue.delete');
        Route::delete('{id}/destroy', [PostCatalogueController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('post.catalogue.destroy');
    });

    Route::group(['prefix' => 'post'], function () {
        Route::get('index', [PostController::class, 'index'])->name('post.index');
        Route::get('create', [PostController::class, 'create'])->name('post.create');
        Route::post('store', [PostController::class, 'store'])->name('post.store');
        Route::get('{id}/edit', [PostController::class, 'edit'])->where(['id' => '[0-9]+'])->name('post.edit');
        Route::post('{id}/update', [PostController::class, 'update'])->where(['id' => '[0-9]+'])->name('post.update');
        Route::get('{id}/delete', [PostController::class, 'delete'])->where(['id' => '[0-9]+'])->name('post.delete');
        Route::delete('{id}/destroy', [PostController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('post.destroy');
    });

    Route::group(['prefix' => 'permission'], function () {
        Route::get('index', [PermissionController::class, 'index'])->name('permission.index');
        Route::get('create', [PermissionController::class, 'create'])->name('permission.create');
        Route::post('store', [PermissionController::class, 'store'])->name('permission.store');
        Route::get('{id}/edit', [PermissionController::class, 'edit'])->where(['id' => '[0-9]+'])->name('permission.edit');
        Route::post('{id}/update', [PermissionController::class, 'update'])->where(['id' => '[0-9]+'])->name('permission.update');
        Route::get('{id}/delete', [PermissionController::class, 'delete'])->where(['id' => '[0-9]+'])->name('permission.delete');
        Route::delete('{id}/destroy', [PermissionController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('permission.destroy');
    });

    Route::group(['prefix' => 'slide'], function () {
        Route::get('index', [SlideController::class, 'index'])->name('slide.index');
        Route::get('create', [SlideController::class, 'create'])->name('slide.create');
        Route::post('store', [SlideController::class, 'store'])->name('slide.store');
        Route::get('{id}/edit', [SlideController::class, 'edit'])->where(['id' => '[0-9]+'])->name('slide.edit');
        Route::post('{id}/update', [SlideController::class, 'update'])->where(['id' => '[0-9]+'])->name('slide.update');
        Route::get('{id}/delete', [SlideController::class, 'delete'])->where(['id' => '[0-9]+'])->name('slide.delete');
        Route::delete('{id}/destroy', [SlideController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('slide.destroy');
    });

    Route::group(['prefix' => 'widget'], function () {
        Route::get('index', [WidgetController::class, 'index'])->name('widget.index');
        Route::get('create', [WidgetController::class, 'create'])->name('widget.create');
        Route::post('store', [WidgetController::class, 'store'])->name('widget.store');
        Route::get('{id}/edit', [WidgetController::class, 'edit'])->where(['id' => '[0-9]+'])->name('widget.edit');
        Route::post('{id}/update', [WidgetController::class, 'update'])->where(['id' => '[0-9]+'])->name('widget.update');
        Route::get('{id}/delete', [WidgetController::class, 'delete'])->where(['id' => '[0-9]+'])->name('widget.delete');
        Route::delete('{id}/destroy', [WidgetController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('widget.destroy');
        Route::get('{languageId}/{id}/translate', [WidgetController::class, 'translate'])->where(['id' => '[0-9]+', 'languageId' => '[0-9]+'])->name('widget.translate');
        Route::post('saveTranslate', [WidgetController::class, 'saveTranslate'])->name('widget.saveTranslate');
    });

    Route::group(['prefix' => 'source'], function () {
        Route::get('index', [SourceController::class, 'index'])->name('source.index');
        Route::get('create', [SourceController::class, 'create'])->name('source.create');
        Route::post('store', [SourceController::class, 'store'])->name('source.store');
        Route::get('{id}/edit', [SourceController::class, 'edit'])->where(['id' => '[0-9]+'])->name('source.edit');
        Route::post('{id}/update', [SourceController::class, 'update'])->where(['id' => '[0-9]+'])->name('source.update');
        Route::get('{id}/delete', [SourceController::class, 'delete'])->where(['id' => '[0-9]+'])->name('source.delete');
        Route::delete('{id}/destroy', [SourceController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('source.destroy');
    });

    Route::group(['prefix' => 'distribution'], function () {
        Route::get('index', [DistributionController::class, 'index'])->name('distribution.index');
        Route::get('create', [DistributionController::class, 'create'])->name('distribution.create');
        Route::post('store', [DistributionController::class, 'store'])->name('distribution.store');
        Route::get('{id}/edit', [DistributionController::class, 'edit'])->where(['id' => '[0-9]+'])->name('distribution.edit');
        Route::post('{id}/update', [DistributionController::class, 'update'])->where(['id' => '[0-9]+'])->name('distribution.update');
        Route::get('{id}/delete', [DistributionController::class, 'delete'])->where(['id' => '[0-9]+'])->name('distribution.delete');
        Route::delete('{id}/destroy', [DistributionController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('distribution.destroy');
    });

    Route::group(['prefix' => 'promotion'], function () {
        Route::get('index', [PromotionController::class, 'index'])->name('promotion.index');
        Route::get('create', [PromotionController::class, 'create'])->name('promotion.create');
        Route::post('store', [PromotionController::class, 'store'])->name('promotion.store');
        Route::get('{id}/edit', [PromotionController::class, 'edit'])->where(['id' => '[0-9]+'])->name('promotion.edit');
        Route::post('{id}/update', [PromotionController::class, 'update'])->where(['id' => '[0-9]+'])->name('promotion.update');
        Route::get('{id}/delete', [PromotionController::class, 'delete'])->where(['id' => '[0-9]+'])->name('promotion.delete');
        Route::delete('{id}/destroy', [PromotionController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('promotion.destroy');
        Route::get('{languageId}/{id}/translate', [PromotionController::class, 'translate'])->where(['id' => '[0-9]+', 'languageId' => '[0-9]+'])->name('promotion.translate');
        Route::post('saveTranslate', [PromotionController::class, 'saveTranslate'])->name('promotion.saveTranslate');
    });

    Route::group(['prefix' => 'product/catalogue', 'middleware' => 'permission:product.catalogue.index'], function () {
        Route::get('index', [ProductCatalogueController::class, 'index'])->name('product.catalogue.index');
        Route::get('create', [ProductCatalogueController::class, 'create'])->name('product.catalogue.create');
        Route::post('store', [ProductCatalogueController::class, 'store'])->name('product.catalogue.store');
        Route::get('{id}/edit', [ProductCatalogueController::class, 'edit'])->where(['id' => '[0-9]+'])->name('product.catalogue.edit');
        Route::post('{id}/update', [ProductCatalogueController::class, 'update'])->where(['id' => '[0-9]+'])->name('product.catalogue.update');
        Route::get('{id}/delete', [ProductCatalogueController::class, 'delete'])->where(['id' => '[0-9]+'])->name('product.catalogue.delete');
        Route::delete('{id}/destroy', [ProductCatalogueController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('product.catalogue.destroy');
    });
    Route::group(['prefix' => 'product', 'middleware' => 'permission:product.index'], function () {
        Route::get('index', [ProductController::class, 'index'])->name('product.index');
        Route::get('create', [ProductController::class, 'create'])->name('product.create');
        Route::post('store', [ProductController::class, 'store'])->name('product.store');
        Route::get('{id}/edit', [ProductController::class, 'edit'])->where(['id' => '[0-9]+'])->name('product.edit');
        Route::post('{id}/update', [ProductController::class, 'update'])->where(['id' => '[0-9]+'])->name('product.update');
        Route::get('{id}/delete', [ProductController::class, 'delete'])->where(['id' => '[0-9]+'])->name('product.delete');
        Route::delete('{id}/destroy', [ProductController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('product.destroy');
    });
   

    Route::group(['prefix' => 'order', 'middleware' => 'permission:order.index'], function () {
        Route::get('index', [OrderController::class, 'index'])->name('order.index');
        Route::get('create', [OrderController::class, 'create'])->name('order.create');
        Route::get('download-import-template', [OrderController::class, 'downloadImportTemplate'])->name('order.download-import-template');
        Route::post('parse-baogia-excel', [OrderController::class, 'parseBaoGiaExcel'])->name('order.parse-baogia-excel');
        Route::post('store', [OrderController::class, 'store'])->name('order.store');
        Route::get('{id}/export-quote', [OrderController::class, 'exportQuoteFromOrderDetail'])->where(['id' => '[0-9]+'])->name('order.export-quote-from-detail');
        Route::get('{id}/detail', [OrderController::class, 'detail'])->where(['id' => '[0-9]+'])->name('order.detail');
        Route::get('{id}/get-customer-chat-session', [OrderController::class, 'getCustomerChatSession'])->where(['id' => '[0-9]+'])->name('order.get-customer-chat-session');
        Route::post('{id}/cancel', [OrderController::class, 'cancel'])->where(['id' => '[0-9]+'])->name('order.cancel');
        Route::post('{id}/restore', [OrderController::class, 'restore'])->where(['id' => '[0-9]+'])->name('order.restore');
        Route::post('{id}/transfer-to-production', [OrderController::class, 'transferToProduction'])->where(['id' => '[0-9]+'])->name('order.transfer-to-production');
        Route::post('{id}/confirm-payment', [OrderController::class, 'confirmPayment'])->where(['id' => '[0-9]+'])->name('order.confirm-payment');
        Route::post('{id}/resend-mail', [OrderController::class, 'resendMail'])->where(['id' => '[0-9]+'])->name('order.resend-mail');
        Route::get('po-details', [OrderController::class, 'getPODetails'])->name('order.po-details');
        Route::post('update-shipping', [OrderController::class, 'updateShipping'])->name('order.update-shipping');
        Route::get('product-detail', [OrderController::class, 'getProductDetail'])->name('order.product-detail');
        Route::post('export-excel', [OrderController::class, 'exportExcel'])->name('order.export-excel');
        Route::post('export-comprehensive-report', [OrderController::class, 'exportComprehensiveReport'])->name('order.export-comprehensive-report');
        Route::post('export-quote', [OrderController::class, 'exportQuoteFromForm'])->name('order.export-quote');
    });

    Route::group(['prefix' => 'price-quote', 'middleware' => 'permission:order.index'], function () {
        Route::get('index', [PriceQuoteController::class, 'index'])->name('price-quote.index');
        Route::get('{id}/open-order', [PriceQuoteController::class, 'openAsOrder'])->where(['id' => '[0-9]+'])->name('price-quote.open-order');
        Route::get('{id}/download-excel', [PriceQuoteController::class, 'downloadExcel'])->where(['id' => '[0-9]+'])->name('price-quote.download-excel');
        Route::delete('{id}/destroy', [PriceQuoteController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('price-quote.destroy');
    });

    // ✅ Route download-excel riêng để cho phép cả user có quyền order.index hoặc production.index
    // Đặt ngoài group order để tránh bị middleware permission:order chặn
    Route::get('order/{id}/download-excel/{productIndex}', [OrderController::class, 'downloadExcel'])
        ->where(['id' => '[0-9]+'])
        ->name('order.download-excel');

    Route::group(['prefix' => 'production', 'middleware' => 'permission:production.index'], function () {
        Route::get('index', [\App\Http\Controllers\Backend\ProductionController::class, 'index'])->name('production.index');
        Route::get('{id}/detail', [\App\Http\Controllers\Backend\ProductionController::class, 'detail'])->where(['id' => '[0-9]+'])->name('production.detail');
        Route::get('{id}/order-details', [\App\Http\Controllers\Backend\ProductionController::class, 'getOrderDetails'])->where(['id' => '[0-9]+'])->name('production.order-details');
        Route::post('{id}/start-processing', [\App\Http\Controllers\Backend\ProductionController::class, 'startProcessing'])->where(['id' => '[0-9]+'])->name('production.start-processing');
        Route::post('{id}/finish-processing', [\App\Http\Controllers\Backend\ProductionController::class, 'finishProcessing'])->where(['id' => '[0-9]+'])->name('production.finish-processing');
        Route::post('update', [\App\Http\Controllers\Backend\ProductionController::class, 'update'])->name('production.update');
        Route::get('{id}/export-excel', [\App\Http\Controllers\Backend\ProductionController::class, 'exportSingleExcel'])->where(['id' => '[0-9]+'])->name('production.export-single-excel');
        
        // Routes cho đồng bộ đơn hàng - sản xuất
        Route::get('sync', [\App\Http\Controllers\Backend\ProductionSyncController::class, 'index'])->name('production.sync');
        Route::get('sync/stats', [\App\Http\Controllers\Backend\ProductionSyncController::class, 'getStats'])->name('production.sync.stats');
        Route::get('sync/missing-orders', [\App\Http\Controllers\Backend\ProductionSyncController::class, 'getMissingOrders'])->name('production.sync.missing-orders');
        Route::post('sync/order', [\App\Http\Controllers\Backend\ProductionSyncController::class, 'syncOrder'])->name('production.sync.order');
        Route::post('sync/all', [\App\Http\Controllers\Backend\ProductionSyncController::class, 'syncAll'])->name('production.sync.all');
        Route::get('sync/refresh', [\App\Http\Controllers\Backend\ProductionSyncController::class, 'refreshStats'])->name('production.sync.refresh');
    });

    // Oligo Management Routes - Di chuyển vào trong group admin để có middleware đầy đủ
    Route::group(['prefix' => 'oligo', 'middleware' => 'permission:production.index'], function () {
        Route::get('/', [\App\Http\Controllers\Backend\OligoController::class, 'index'])->name('admin.oligo.index');
        Route::get('/create', [\App\Http\Controllers\Backend\OligoController::class, 'create'])->name('admin.oligo.create');
        Route::post('/store', [\App\Http\Controllers\Backend\OligoController::class, 'store'])->name('admin.oligo.store');
        // Fixed ordering/constraints so non-numeric paths (e.g., order-detail) aren't captured by {id}
        Route::get('/export', [\App\Http\Controllers\Backend\OligoController::class, 'export'])->name('admin.oligo.export');
        Route::get('/download-template', [\App\Http\Controllers\Backend\OligoController::class, 'downloadTemplate'])->name('admin.oligo.download-template');
        Route::post('/order-detail/save-plate-layout', [\App\Http\Controllers\Backend\OligoController::class, 'savePlateLayout'])->name('admin.oligo.save-plate-layout');
        Route::get('/order-detail', [\App\Http\Controllers\Backend\OligoController::class, 'orderDetail'])->name('admin.oligo.order-detail');
        Route::get('/{id}', [\App\Http\Controllers\Backend\OligoController::class, 'show'])->where(['id' => '[0-9]+'])->name('admin.oligo.show');
        Route::get('/{id}/edit', [\App\Http\Controllers\Backend\OligoController::class, 'edit'])->where(['id' => '[0-9]+'])->name('admin.oligo.edit');
        Route::put('/{id}', [\App\Http\Controllers\Backend\OligoController::class, 'update'])->where(['id' => '[0-9]+'])->name('admin.oligo.update');
        Route::delete('/{id}', [\App\Http\Controllers\Backend\OligoController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('admin.oligo.destroy');
        Route::patch('/{id}/status', [\App\Http\Controllers\Backend\OligoController::class, 'updateStatus'])->where(['id' => '[0-9]+'])->name('admin.oligo.update-status');
    });

    /*CRM*/

    Route::group(['prefix' => 'agency'], function () {
        Route::get('index', [AgencyController::class, 'index'])->name('agency.index');
        Route::get('create', [AgencyController::class, 'create'])->name('agency.create');
        Route::post('store', [AgencyController::class, 'store'])->name('agency.store');
        Route::get('{id}/edit', [AgencyController::class, 'edit'])->where(['id' => '[0-9]+'])->name('agency.edit');
        Route::post('{id}/update', [AgencyController::class, 'update'])->where(['id' => '[0-9]+'])->name('agency.update');
        Route::get('{id}/delete', [AgencyController::class, 'delete'])->where(['id' => '[0-9]+'])->name('agency.delete');
        Route::delete('{id}/destroy', [AgencyController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('agency.destroy');
    });

    Route::group(['prefix' => 'construction'], function () {
        Route::get('index', [ConstructionController::class, 'index'])->name('construction.index');
        Route::get('create', [ConstructionController::class, 'create'])->name('construction.create');
        Route::post('store', [ConstructionController::class, 'store'])->name('construction.store');
        Route::get('{id}/edit', [ConstructionController::class, 'edit'])->where(['id' => '[0-9]+'])->name('construction.edit');
        Route::post('{id}/update', [ConstructionController::class, 'update'])->where(['id' => '[0-9]+'])->name('construction.update');
        Route::get('{id}/delete', [ConstructionController::class, 'delete'])->where(['id' => '[0-9]+'])->name('construction.delete');
        Route::delete('{id}/destroy', [ConstructionController::class, 'destroy'])->where(['id' => '[0-9]+'])->name('construction.destroy');
        Route::get('warranty', [ConstructionController::class, 'warranty'])->name('construction.warranty');
    });

    Route::group(['prefix' => 'report'], function () {
        Route::get('time', [ReportController::class, 'time'])->name('report.time');
        Route::get('product', [ReportController::class, 'product'])->name('report.product');
        Route::get('customer', [ReportController::class, 'customer'])->name('report.customer');
        Route::get('customer/detail', [ReportController::class, 'customerDetail'])->name('report.customer.detail');
        Route::get('debt', [ReportController::class, 'debt'])->name('report.debt');
        Route::get('internal', [ReportController::class, 'internal'])->name('report.internal');
        Route::get('time/export', [ReportController::class, 'exportTime'])->name('report.time.export');
        Route::get('product/export', [ReportController::class, 'exportProduct'])->name('report.product.export');
        Route::get('customer/export', [ReportController::class, 'exportCustomer'])->name('report.customer.export');
        Route::get('customer/export/individual', [ReportController::class, 'exportCustomerIndividual'])->name('report.customer.export.individual');
        Route::get('customer/detail/export', [ReportController::class, 'exportCustomerDetail'])->name('report.customer.detail.export');
        Route::get('debt/export', [ReportController::class, 'exportDebt'])->name('report.debt.export');
        Route::get('debt/export/{customer}', [ReportController::class, 'exportDebtCustomer'])->name('report.debt.export.customer');
        Route::get('internal/export', [ReportController::class, 'exportInternal'])->name('report.internal.export');
    });

    /* AJAX */

    Route::post('ajax/dashboard/changeStatus', [AjaxDashboardController::class, 'changeStatus'])->name('ajax.dashboard.changeStatus');
    Route::post('ajax/dashboard/changeStatusAll', [AjaxDashboardController::class, 'changeStatusAll'])->name('ajax.dashboard.changeStatusAll');
    Route::post('ajax/dashboard/updateOrder', [AjaxDashboardController::class, 'updateOrder'])->name('ajax.dashboard.updateOrder');
    Route::get('ajax/dashboard/getMenu', [AjaxDashboardController::class, 'getMenu'])->name('ajax.dashboard.getMenu');

    Route::get('ajax/dashboard/findPromotionObject', [AjaxDashboardController::class, 'findPromotionObject'])->name('ajax.dashboard.findPromotionObject');
    Route::get('ajax/dashboard/getPromotionConditionValue', [AjaxDashboardController::class, 'getPromotionConditionValue'])->name('ajax.dashboard.getPromotionConditionValue');
    Route::post('ajax/menu/createCatalogue', [AjaxMenuController::class, 'createCatalogue'])->name('ajax.menu.createCatalogue');
    Route::post('ajax/menu/drag', [AjaxMenuController::class, 'drag'])->name('ajax.menu.drag');
    Route::post('ajax/menu/deleteMenu', [AjaxMenuController::class, 'deleteMenu'])->name('ajax.menu.deleteMenu');
    Route::post('ajax/slide/order', [AjaxSlideController::class, 'order'])->name('ajax.slide.order');
    Route::get('ajax/product/loadProductPromotion', [AjaxProductController::class, 'loadProductPromotion'])->name('ajax.loadProductPromotion');

    Route::get('ajax/source/getAllSource', [AjaxSourceController::class, 'getAllSource'])->name('ajax.getAllSource');
    Route::post('ajax/order/update', [AjaxOrderController::class, 'update'])->name('ajax.order.update');

    /* Partner Credit Settings */
    Route::resource('partner-credit-settings', \App\Http\Controllers\Backend\PartnerCreditSettingController::class);
    Route::post('partner-credit-settings/quick-update', [\App\Http\Controllers\Backend\PartnerCreditSettingController::class, 'quickUpdate'])->name('partner-credit-settings.quick-update');
    Route::post('partner-credit-settings/test-command', [\App\Http\Controllers\Backend\PartnerCreditSettingController::class, 'testCommand'])->name('partner-credit-settings.test-command');
    Route::get('ajax/order/chart', [AjaxOrderController::class, 'chart'])->name('ajax.order.chart');

    Route::post('ajax/construct/createAgency', [AjaxConstructController::class, 'createAgency'])->name('ajax.construct.createAgency');
    Route::post('ajax/construct/createCustomer', [AjaxCustomerController::class, 'createCustomer'])->name('ajax.construct.createCustomer');
    Route::get('ajax/customer/search', [AjaxCustomerController::class, 'search'])->name('ajax.customer.search');
    Route::get('ajax/product/search', [AjaxProductController::class, 'search'])->name('ajax.product.search');
    Route::get('ajax/product/{productId}/variants', [AjaxProductController::class, 'getVariants'])->name('ajax.product.variants');
    Route::post('ajax/product/deleteProduct', [AjaxConstructController::class, 'deleteProduct'])->name('ajax.product.deleteProduct');
    Route::get('ajax/dashboard/findInformationObject', [AjaxDashboardController::class, 'findInformationObject'])->name('ajax.findInformationObject');
});

// ================== ADMIN CHAT ROUTES ==================
// Tách riêng ra NGOÀI route group admin để sử dụng middleware riêng
// Middleware 'admin_chat_auth': Cho phép cả Web guard (Admin) và Customer guard (có quyền sản xuất)
Route::group(['prefix' => 'admin/admin-chat', 'middleware' => ['admin_chat_auth', 'locale', 'backend_default_locale']], function () {
    Route::get('/', [\App\Http\Controllers\Backend\AdminChatController::class, 'index'])->name('admin-chat.index');
    Route::get('messages', [\App\Http\Controllers\Backend\AdminChatController::class, 'getMessages'])->name('admin-chat.messages');
    Route::post('send-message', [\App\Http\Controllers\Backend\AdminChatController::class, 'sendMessage'])->name('admin-chat.send-message');
    Route::post('upload-attachment', [\App\Http\Controllers\Backend\AdminChatController::class, 'uploadAttachment'])->name('admin-chat.upload-attachment');
    Route::post('toggle-pin', [\App\Http\Controllers\Backend\AdminChatController::class, 'togglePinMessage'])->name('admin-chat.toggle-pin');
    Route::post('send-to-processor', [\App\Http\Controllers\Backend\AdminChatController::class, 'sendMessageToProcessor'])->name('admin-chat.send-to-processor');
    Route::post('send-to-distribution', [\App\Http\Controllers\Backend\AdminChatController::class, 'sendMessageToDistribution'])->name('admin-chat.send-to-distribution');
    Route::post('send-to-production-management', [\App\Http\Controllers\Backend\AdminChatController::class, 'sendMessageToProductionManagement'])->name('admin-chat.send-to-production-management');
    
    // Route chat với vùng KV - Dành cho Admin và Customer có quyền sản xuất
    Route::get('distribution/{production_id}', [\App\Http\Controllers\Backend\AdminChatController::class, 'chatWithDistribution'])->name('admin-chat.distribution');
    
    Route::get('processor/{production_id}', [\App\Http\Controllers\Backend\AdminChatController::class, 'chatWithProcessor'])->name('admin-chat.processor');
    Route::get('conversations', [\App\Http\Controllers\Backend\AdminChatController::class, 'getRecentConversations'])->name('admin-chat.conversations');
    Route::get('unread-count', [\App\Http\Controllers\Backend\AdminChatController::class, 'getUnreadCount'])->name('admin-chat.unread-count');
    Route::post('mark-read', [\App\Http\Controllers\Backend\AdminChatController::class, 'markAsRead'])->name('admin-chat.mark-read');
    Route::get('conversation', [\App\Http\Controllers\Backend\AdminChatController::class, 'getConversation'])->name('admin-chat.conversation');
    Route::post('clear-cache', [\App\Http\Controllers\Backend\AdminChatController::class, 'clearCache'])->name('admin-chat.clear-cache');
});

Route::get('admin', [AuthController::class, 'index'])->name('auth.admin')->middleware('login');
Route::get('login', [AuthController::class, 'index'])->name('auth.login.form');
Route::get('logout', [AuthController::class, 'logout'])->name('auth.logout');
Route::post('login', [AuthController::class, 'login'])->name('auth.login');

// Redirect root về lab booking (optional)
// Route::get('/', function () {
//     return redirect()->route('lab-booking.index.html');
// });

Route::get('/license/license', function() {
    return view('vendor.license.index');
})->name('license');



// Admin Accumulated Fund Routes
// ✅ Hỗ trợ CẢ User (web) VÀ Customer (customer)
Route::prefix('admin/accumulated-fund')->name('admin.accumulated-fund.')->middleware(['auth:web,customer', 'locale', 'backend_default_locale', 'permission:accumulated_fund.index'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'index'])->name('index');
    Route::get('/transactions', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'transactions'])->name('transactions');
    Route::get('/funds', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'funds'])->name('funds');
    Route::post('/fund/{id}/adjust-balance', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'adjustBalance'])->name('adjust-balance');
    Route::post('/transaction/{id}/approve', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'approveDeposit'])->name('approve-deposit');
    Route::post('/transaction/{id}/reject', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'rejectDeposit'])->name('reject-deposit');
    Route::get('/promotions', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'promotions'])->name('promotions');
    Route::get('/promotions/create', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'createPromotion'])->name('create-promotion');
    Route::post('/promotions', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'storePromotion'])->name('store-promotion');
    Route::get('/promotions/{id}/edit', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'editPromotion'])->name('edit-promotion');
    Route::put('/promotions/{id}', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'updatePromotion'])->name('update-promotion');
    Route::delete('/promotions/{id}', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'deletePromotion'])->name('delete-promotion');
    Route::get('/reports', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [\App\Http\Controllers\Backend\AccumulatedFundAdminController::class, 'exportReports'])->name('reports.export');
});

Route::get('lang/{locale}', function ($locale) {
    $locale = strtolower(trim((string) $locale));
    if ($locale === 'vi') {
        $locale = 'vn';
    }

    if (in_array($locale, ['en', 'vn'])) {
        $currentLocale = strtolower(trim((string) (session('app_locale') ?: session('locale') ?: app()->getLocale())));
        if ($currentLocale === 'vi') {
            $currentLocale = 'vn';
        }

        session(['locale' => $locale]);
        session(['app_locale' => $locale]);
        app()->setLocale($locale);

        // Cố gắng map sang URL tương ứng cùng module ở ngôn ngữ đích.
        // Tránh trường hợp slug/canonical khác nhau giữa VN/EN nhưng redirect back vẫn giữ URL cũ.
        try {
            // Ưu tiên ?from= (gửi từ JS), fallback sang Referer header.
            $fromParam = request()->get('from');
            $referer = !empty($fromParam) ? $fromParam : request()->headers->get('referer');
            if (!empty($referer)) {
                $parts = parse_url($referer);
                $path = trim((string) ($parts['path'] ?? ''), '/');
                $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';

                $suffix = ltrim((string) config('apps.general.suffix', '.html'));
                $suffix = $suffix !== '' ? '.' . $suffix : '';

                $canonical = null;
                $page = null;

                if ($suffix !== '' && str_ends_with($path, $suffix)) {
                    $pathWithoutSuffix = substr($path, 0, -strlen($suffix));

                    // router.page: {canonical}/trang-{page}.html
                    if (preg_match('#^([a-zA-Z0-9-]+)/trang-([0-9]+)$#', $pathWithoutSuffix, $m)) {
                        $canonical = $m[1];
                        $page = (int) $m[2];
                    // router.index: {canonical}.html
                    } elseif (preg_match('#^([a-zA-Z0-9-]+)$#', $pathWithoutSuffix, $m)) {
                        $canonical = $m[1];
                    }
                }

                if (!empty($canonical)) {
                    $sourceCandidates = $currentLocale === 'vn' ? ['vn', 'vi', 'vietnamese'] : ['en', 'eng', 'english'];
                    $targetCandidates = $locale === 'vn' ? ['vn', 'vi', 'vietnamese'] : ['en', 'eng', 'english'];

                    $sourceLanguageId = \App\Models\Language::query()
                        ->whereRaw('LOWER(TRIM(canonical)) IN (?, ?, ?)', $sourceCandidates)
                        ->value('id');

                    $targetLanguageId = \App\Models\Language::query()
                        ->whereRaw('LOWER(TRIM(canonical)) IN (?, ?, ?)', $targetCandidates)
                        ->value('id');

                    if ($targetLanguageId) {
                        // Ưu tiên tìm router ở ngôn ngữ nguồn; nếu locale session lệch thì fallback canonical bất kỳ ngôn ngữ.
                        $sourceRouterQuery = \App\Models\Router::query()
                            ->where('canonical', $canonical);
                        if ($sourceLanguageId) {
                            $sourceRouterQuery->where('language_id', (int) $sourceLanguageId);
                        }
                        $sourceRouter = $sourceRouterQuery->first();
                        if (!$sourceRouter) {
                            $sourceRouter = \App\Models\Router::query()
                                ->where('canonical', $canonical)
                                ->first();
                        }

                        if ($sourceRouter) {
                            $targetRouter = \App\Models\Router::query()
                                ->where('module_id', $sourceRouter->module_id)
                                ->where('controllers', $sourceRouter->controllers)
                                ->where('language_id', (int) $targetLanguageId)
                                ->first();

                            if ($targetRouter && !empty($targetRouter->canonical)) {
                                $targetPath = $targetRouter->canonical;
                                if (!is_null($page) && $page > 1) {
                                    $targetPath .= '/trang-' . $page;
                                }

                                return redirect('/' . ltrim($targetPath, '/') . $suffix . $query);
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fallback redirect()->back() bên dưới nếu không map được.
        }
    }
    return redirect()->back();
})->name('locale.switch');

// Chemical Supplies Management (Hóa chất & VTTH)
Route::prefix('admin/chemical-supplies')->middleware(['auth:web,customer', 'locale', 'backend_default_locale'])->group(function () {
    Route::get('index', [\App\Http\Controllers\Backend\ChemicalSuppliesController::class, 'index'])->name('chemical-supplies.index');
    Route::get('create', [\App\Http\Controllers\Backend\ChemicalSuppliesController::class, 'create'])->name('chemical-supplies.create');
    Route::post('store', [\App\Http\Controllers\Backend\ChemicalSuppliesController::class, 'store'])->name('chemical-supplies.store');
    Route::get('{id}/edit', [\App\Http\Controllers\Backend\ChemicalSuppliesController::class, 'edit'])->name('chemical-supplies.edit');
    Route::put('{id}/update', [\App\Http\Controllers\Backend\ChemicalSuppliesController::class, 'update'])->name('chemical-supplies.update');
    Route::delete('{id}', [\App\Http\Controllers\Backend\ChemicalSuppliesController::class, 'destroy'])->name('chemical-supplies.destroy');
});

// Oligo Settings API (Public - for frontend)
        Route::prefix('admin/oligo-settings/api')->group(function () {
            Route::get('/modification-types', [\App\Http\Controllers\Backend\OligoSettingController::class, 'getModificationTypesApi'])->name('api.oligo.modification-types');
            Route::get('/check-modification-enabled/{oligoType}', [\App\Http\Controllers\Backend\OligoSettingController::class, 'checkModificationEnabled'])->name('api.oligo.check-modification-enabled');
        });

// Oligo Settings (Admin) - ✅ Hỗ trợ CẢ User (web) VÀ Customer (customer)
Route::prefix('admin/oligo-settings')->name('admin.oligo-settings.')->middleware(['auth:web,customer', 'locale', 'backend_default_locale'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Backend\OligoSettingController::class, 'index'])->name('index');
    Route::get('/modifications', [\App\Http\Controllers\Backend\OligoSettingController::class, 'modifications'])->name('modifications');
    Route::put('/modifications', [\App\Http\Controllers\Backend\OligoSettingController::class, 'updateModifications'])->name('update-modifications');
    Route::get('/{productType}', [\App\Http\Controllers\Backend\OligoSettingController::class, 'edit'])->name('edit');
    Route::put('/{productType}', [\App\Http\Controllers\Backend\OligoSettingController::class, 'update'])->name('update');
});

// Debug routes đã được loại bỏ để bảo mật

// ✅ SECURITY: Cron routes được bảo vệ với secret token
// Sử dụng: /cron/schedule?token=YOUR_SECRET_TOKEN
// Đặt CRON_SECRET_TOKEN trong file .env (VD: CRON_SECRET_TOKEN=abc123xyz456)
Route::get('/cron/schedule', function (Illuminate\Http\Request $request) {
    // ✅ SECURITY: Kiểm tra token từ .env
    $cronToken = env('CRON_SECRET_TOKEN');
    
    if (empty($cronToken) || $request->input('token') !== $cronToken) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized. Invalid or missing token.'
        ], 403);
    }
    
    try {
        Artisan::call('schedule:run');
        return response()->json([
            'success' => true,
            'message' => 'Scheduler executed successfully',
            'time' => now()->format('Y-m-d H:i:s')
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Scheduler execution failed: ' . $e->getMessage(),
            'time' => now()->format('Y-m-d H:i:s')
        ], 500);
    }
})->middleware('throttle:10,1'); // ✅ Rate limit: 10 requests per minute

Route::get('/cron/partner-credit', function (Illuminate\Http\Request $request) {
    // ✅ SECURITY: Kiểm tra token từ .env
    $cronToken = env('CRON_SECRET_TOKEN');
    
    if (empty($cronToken) || $request->input('token') !== $cronToken) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized. Invalid or missing token.'
        ], 403);
    }
    
    try {
        Artisan::call('partner:monthly-credit');
        return response()->json([
            'success' => true,
            'message' => 'Partner credit executed successfully',
            'time' => now()->format('Y-m-d H:i:s')
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Partner credit execution failed: ' . $e->getMessage(),
            'time' => now()->format('Y-m-d H:i:s')
        ], 500);
    }
})->middleware('throttle:10,1'); // ✅ Rate limit: 10 requests per minute

// Test email routes đã được loại bỏ để bảo mật



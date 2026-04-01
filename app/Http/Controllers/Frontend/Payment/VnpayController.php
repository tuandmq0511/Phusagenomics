<?php

namespace App\Http\Controllers\Frontend\Payment;

use App\Http\Controllers\FrontendController;
use Illuminate\Http\Request;
use App\Repositories\Interfaces\OrderRepositoryInterface  as OrderRepository;
use App\Services\Interfaces\OrderServiceInterface  as OrderService;
use App\Services\OrderNotificationService;
use Illuminate\Support\Facades\Log;


class VnpayController extends FrontendController
{
  
    protected $orderRepository;
    protected $orderService;
    protected $orderNotificationService;

    public function __construct(
        OrderRepository $orderRepository,
        OrderService $orderService,
        OrderNotificationService $orderNotificationService,
    ){
       
        $this->orderRepository = $orderRepository;
        $this->orderService = $orderService;
        $this->orderNotificationService = $orderNotificationService;
        parent::__construct();
    }


    public function vnpay_return(Request $request){
        // Validate request
        if (!$request->has(['vnp_TxnRef','vnp_ResponseCode','vnp_SecureHash'])) {
            return redirect()->route('home.index')->with('error', __('messages.error.payment_invalid_response'));
        }

        $orderCode = $request->input('vnp_TxnRef');
       
        $system = $this->system;
        $seo = [
            'meta_title' => 'Thông tin thanh toán mã đơn hàng #'.$orderCode,
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => write_url('cart/success', TRUE, TRUE),
        ];

        $configVnpay = vnpayConfig();
          
        $vnp_TmnCode = $configVnpay['vnp_TmnCode'];
        $vnp_HashSecret = $configVnpay['vnp_HashSecret']; 
        $vnp_Url = $configVnpay['vnp_Url'];
        $vnp_Returnurl = $configVnpay['vnp_Returnurl'];
        $vnp_apiUrl = $configVnpay['vnp_apiUrl'];
        $apiUrl = $configVnpay['apiUrl'];
        $startTime = date("YmdHis");
        $expire = date('YmdHis',strtotime('+15 minutes',strtotime($startTime)));


        $vnp_SecureHash = $request->query('vnp_SecureHash');
        $inputData = [];
        foreach ($request->query() as $key => $value) {
            if (substr($key, 0, 4) == 'vnp_') {
                $inputData[$key] = $value;
            }
        }
        
        unset($inputData['vnp_SecureHash']);
        ksort($inputData);
        $i = 0;
        $hashData = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
        }

        $secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);
        if (hash_equals($secureHash, $vnp_SecureHash)) {
            if ($request->query('vnp_ResponseCode') == '00') {
                $order = $this->orderRepository->findByCondition([
                    ['code', '=', $orderCode],
                ], false, ['products']);

                if (!$order) {
                    return redirect()->route('cart.checkout')->with('error', __('messages.error.order_not_found'));
                }

                // Chỉ cập nhật khi chưa paid (idempotent - tránh double processing với IPN)
                if ($order->payment !== 'paid') {
                    $payload['payment'] = 'paid';
                    $payload['confirm'] = 'confirm';
                    $payload['transaction_id'] = $request->query('vnp_TransactionNo', $orderCode);
                    $this->orderService->updatePaymentOnline($payload, $order);

                    // Tạo thông báo thanh toán thành công cho khách hàng
                    if ($order->customer_id) {
                        $this->orderNotificationService->notifyOrderPaid($order);
                    }
                }
                
                // ✅ Giỏ hàng đã được xóa ngay khi tạo order trong CartService
                // Không cần xóa lại ở đây vì cart đã trống từ trước

                $template = 'frontend.cart.component.vnpay';
                return view('frontend.cart.success', compact(
                    'seo',
                    'system',
                    'order',
                    'template',
                    'secureHash',
                    'vnp_SecureHash',
                ));
            } else {
                return redirect()->route('cart.checkout')->with('error', __('messages.error.payment_failed'));
            }
        } else {
            return redirect()->route('cart.checkout')->with('error', __('messages.error.payment_invalid_signature'));
        }
    }

    public function vnpay_ipn(){

        $configVnpay = vnpayConfig();
          
        $vnp_TmnCode = $configVnpay['vnp_TmnCode'];
        $vnp_HashSecret = $configVnpay['vnp_HashSecret']; 
        $vnp_Url = $configVnpay['vnp_Url'];
        $vnp_Returnurl = $configVnpay['vnp_Returnurl'];
        $vnp_apiUrl = $configVnpay['vnp_apiUrl'];
        $apiUrl = $configVnpay['apiUrl'];
        $startTime = date("YmdHis");
        $expire = date('YmdHis',strtotime('+15 minutes',strtotime($startTime)));



        $inputData = array();
        $returnData = array();

        foreach ($_GET as $key => $value) {
            if (substr($key, 0, 4) == "vnp_") {
                $inputData[$key] = $value;
            }
        }

        $vnp_SecureHash = $inputData['vnp_SecureHash'] ?? '';
        unset($inputData['vnp_SecureHash']);
        ksort($inputData);
        $i = 0;
        $hashData = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
        }

        $secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);
        $vnpTranId = $inputData['vnp_TransactionNo']; //Mã giao dịch tại VNPAY
        $vnp_BankCode = $inputData['vnp_BankCode']; //Ngân hàng thanh toán
        $vnp_Amount = $inputData['vnp_Amount']/100; // Số tiền thanh toán VNPAY phản hồi

        $Status = 0; // Là trạng thái thanh toán của giao dịch chưa có IPN lưu tại hệ thống của merchant chiều khởi tạo URL thanh toán.
        $orderId = $inputData['vnp_TxnRef'];
        
        try {
            //Check Orderid    
            //Kiểm tra checksum của dữ liệu
            if (hash_equals($secureHash, $vnp_SecureHash)) {
                //Lấy thông tin đơn hàng lưu trong Database và kiểm tra trạng thái của đơn hàng, mã đơn hàng là: $orderId            
                //Việc kiểm tra trạng thái của đơn hàng giúp hệ thống không xử lý trùng lặp, xử lý nhiều lần một giao dịch
                //Giả sử: $order = mysqli_fetch_assoc($result);   

                $payload = [];
                $order = $this->orderRepository->findByCondition([
                    ['code', '=', $orderId],
                ], false, ['products']);

                if ($order != NULL) {

                    $orderAmount = $order->cart['cartTotal'] - $order->promotion['discount'];

                    if($orderAmount == $vnp_Amount) //Kiểm tra số tiền thanh toán của giao dịch: giả sử số tiền kiểm tra là đúng. //$order["Amount"] == $vnp_Amount
                    {
                        if ($order->payment != NULL && $order->payment == 'unpaid') {
                            $notifyPaid = false;
                            if (($inputData['vnp_ResponseCode'] ?? '') == '00' || ($inputData['vnp_TransactionStatus'] ?? '') == '00') {
                               $payload['payment'] = 'paid';
                               $payload['confirm'] = 'confirm';
                               $notifyPaid = true;
                            } else {
                                $payload['payment'] = 'failed';
                                $payload['confirm'] = 'confirm';
                            }

                            $flag = $this->orderService->updatePaymentOnline($payload, $order);

                            // Notify sau khi update DB thành công
                            if ($notifyPaid && $order->customer_id) {
                                $this->orderNotificationService->notifyOrderPaid($order);
                            }

                                  
                            $returnData['RspCode'] = '00';
                            $returnData['Message'] = 'Confirm Success';
                        } else {
                            $returnData['RspCode'] = '02';
                            $returnData['Message'] = 'Order already confirmed';
                        }
                    }
                    else {
                        $returnData['RspCode'] = '04';
                        $returnData['Message'] = 'invalid amount';
                    }
                } else {
                    $returnData['RspCode'] = '01';
                    $returnData['Message'] = 'Order not found';
                }
            } else {
                $returnData['RspCode'] = '97';
                $returnData['Message'] = 'Invalid signature';
            }
        } catch (\Exception $e) {
            $returnData['RspCode'] = '99';
            $returnData['Message'] = 'Unknow error';
        }
        //Trả lại VNPAY theo định dạng JSON
        echo json_encode($returnData);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Helpers\PaymentQrCodeHelper;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class OrderQrCodeController extends Controller
{
    /**
     * Get QR code for order payment
     */
    public function getQrCode(Request $request, string $orderCode): JsonResponse
    {
        try {
            // Tìm đơn hàng
            $order = Order::where('code', $orderCode)->first();
            
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không tồn tại'
                ], 404);
            }
            
            // Kiểm tra quyền truy cập (chỉ chủ đơn hàng mới được xem)
            if (auth()->guard('customer')->check()) {
                $customerId = auth()->guard('customer')->id();
                if ($order->customer_id !== $customerId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Bạn không có quyền truy cập đơn hàng này'
                    ], 403);
                }
            } else {
                // Nếu không đăng nhập, kiểm tra guest cookie
                $guestCookie = $request->cookie('guest_cookie');
                if (!$guestCookie || $order->guest_cookie !== $guestCookie) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Bạn không có quyền truy cập đơn hàng này'
                    ], 403);
                }
            }
            
            // Chỉ tạo QR code cho đơn hàng online chưa thanh toán
            if ($order->method !== 'online' || $order->payment === 'paid') {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng này không cần QR code thanh toán'
                ], 400);
            }
            
            // Tạo QR code
            $qrCodeUrl = PaymentQrCodeHelper::getPaymentQrCodeUrl($order, 200);
            
            if (!$qrCodeUrl) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể tạo QR code'
                ], 500);
            }
            
            return response()->json([
                'success' => true,
                'qrCodeUrl' => $qrCodeUrl,
                'orderCode' => $order->code,
                'amount' => $order->cart['cartTotal'] ?? 0,
                'customerName' => $order->fullname,
                'customerPhone' => $order->phone
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get QR code failed: ' . $e->getMessage(), [
                'order_code' => $orderCode,
                'error' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tạo QR code'
            ], 500);
        }
    }

    /**
     * Generate QR code from VietQR EMV string
     * Tạo QR code thanh toán từ chuỗi VietQR EMV
     */
    public function generateFromVietQrString(Request $request): JsonResponse
    {
        try {
            $vietQrString = $request->input('vietqr_string') ?? $request->input('vietqr');
            
            if (empty($vietQrString)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Chuỗi VietQR không được để trống'
                ], 400);
            }

            // Lấy các tham số tùy chọn
            $size = (int) ($request->input('size', 300));
            $format = $request->input('format', 'svg'); // svg hoặc png
            
            // Validate format
            if (!in_array($format, ['svg', 'png'])) {
                $format = 'svg';
            }

            // Tạo QR code
            $result = PaymentQrCodeHelper::generateQrCodeFromVietQrString(
                $vietQrString,
                $size,
                null,
                $format
            );

            if (!$result) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể tạo QR code từ chuỗi VietQR'
                ], 500);
            }

            return response()->json([
                'success' => true,
                'qrCodeUrl' => $result['url'],
                'qrCodePath' => $result['path'],
                'filename' => $result['filename'],
                'format' => $format,
                'size' => $size,
                'vietqr_string_length' => strlen($vietQrString)
            ]);
            
        } catch (\Exception $e) {
            Log::error('Generate QR code from VietQR string failed: ' . $e->getMessage(), [
                'error' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tạo QR code: ' . $e->getMessage()
            ], 500);
        }
    }
}

<?php

namespace App\Helpers;

use App\Models\Order;

class OrderHelper
{
    /**
     * Kiểm tra xem đơn hàng có thể hủy được không
     * Áp dụng cho TẤT CẢ payment_method: chỉ hủy khi chưa thanh toán, trong vòng 2 tiếng và chưa chuyển vào QL sản xuất
     * 
     * @param Order $order
     * @param bool $isAdmin Nếu là admin thì bỏ qua kiểm tra production (admin luôn có quyền hủy)
     * @return array
     */
    public static function canCancelOrder(Order $order, bool $isAdmin = false): array
    {
        // ✅ Admin luôn có thể hủy đơn hàng (bỏ qua tất cả điều kiện)
        if ($isAdmin) {
            return [
                'can_cancel' => true,
                'message' => ''
            ];
        }
        
        $canCancel = true;
        $errorMessage = '';
        
        // Kiểm tra nếu đã thanh toán
        if($order->payment === 'paid') {
            $canCancel = false;
            $errorMessage = __('messages.error.paid_order_cannot_cancel');
            return [
                'can_cancel' => $canCancel,
                'message' => $errorMessage
            ];
        }
        
        // Kiểm tra nếu đơn hàng đã được chuyển vào QL sản xuất (đã có production records)
        // Đảm bảo load relationship nếu chưa có
        if (!$order->relationLoaded('productions')) {
            $order->load('productions');
        }
        
        if ($order->productions->isNotEmpty()) {
            $canCancel = false;
            $errorMessage = __('messages.error.order_in_production_cannot_cancel', [], 'vi') ?: 'Đơn hàng đã được chuyển vào quản lý sản xuất, không thể hủy';
            return [
                'can_cancel' => $canCancel,
                'message' => $errorMessage
            ];
        }
        
        // Kiểm tra thời gian: chỉ hủy trong vòng 2 tiếng kể từ lúc tạo đơn
        $createdAt = $order->created_at instanceof \Carbon\Carbon ? $order->created_at : \Carbon\Carbon::parse($order->created_at);
        $minutesDiff = now()->diffInMinutes($createdAt);
        $withinTwoHours = $minutesDiff <= 120;
        
        if (!$withinTwoHours) {
            $canCancel = false;
            $errorMessage = __('messages.error.cancel_time_exceeded');
        }
        
        return [
            'can_cancel' => $canCancel,
            'message' => $errorMessage
        ];
    }
    
    /**
     * Xác định trạng thái đơn hàng
     * @param Order $order
     * @param string $context 'frontend' hoặc 'backend'
     */
    public static function getOrderStatus(Order $order, string $context = 'backend'): array
    {
        $orderStatus = 'new'; // Mặc định là mới đặt
        $statusText = __('messages.my_order.status_new');
        $statusClass = 'badge-primary';
        $statusIcon = '<i class="fa fa-exclamation-circle text-primary"></i>';
        
        // Kiểm tra trạng thái hủy đơn trước (ưu tiên cao nhất)
        if($order->confirm === 'cancle') {
            $orderStatus = 'cancelled';
            $statusText = __('messages.my_order.status_cancelled');
            $statusClass = 'badge-danger';
            $statusIcon = '<i class="fa fa-times-circle text-danger"></i>';
        }
        // Kiểm tra trạng thái giao hàng (ưu tiên cao - không phụ thuộc vào confirm)
        elseif($order->delivery === 'shipping') {
            $orderStatus = 'shipping';
            $statusText = __('messages.my_order.status_shipping');
            $statusClass = 'badge-info';
            $statusIcon = '<i class="fa fa-truck text-primary"></i>';
        }
        elseif($order->delivery === 'delivered') {
            $orderStatus = 'completed';
            $statusText = __('messages.my_order.status_delivered');
            $statusClass = 'badge-success';
            $statusIcon = '<i class="fa fa-check-circle text-success"></i>';
        }
        // Kiểm tra trạng thái xác nhận
        elseif($order->confirm === 'confirm') {
            // Kiểm tra trạng thái production để phân biệt "đang xử lý" và "đã hoàn thành"
            $productions = $order->productions;
            $allCompleted = true;
            $hasProcessing = false;
            
            foreach($productions as $production) {
                if($production->status === 'processing') {
                    $hasProcessing = true;
                    $allCompleted = false;
                } elseif($production->status !== 'completed' && $production->status !== 'shipping' && $production->status !== 'delivered') {
                    $allCompleted = false;
                }
            }
            
            if($allCompleted && !$hasProcessing) {
                // Tất cả production đã hoàn thành
                $orderStatus = 'completed';
                $statusText = __('messages.my_order.status_completed');
                $statusClass = 'badge-success';
                $statusIcon = '<i class="fa fa-check-circle text-success"></i>';
            } else {
                // Vẫn đang xử lý
                $orderStatus = 'processing';
                $statusText = __('messages.my_order.status_processing');
                $statusClass = 'badge-warning';
                $statusIcon = '<i class="fa fa-clock-o text-warning"></i>';
            }
        }
        // Trạng thái pending hoặc chưa xác nhận
        elseif($order->confirm === 'pending') {
            // Phân biệt đơn hàng online chưa thanh toán
            if($order->method === 'online' && $order->payment === 'unpaid') {
                $orderStatus = 'awaiting_payment';
                // Frontend: "Chờ xác nhận" - dễ hiểu cho khách hàng
                // Backend: "Chờ thanh toán" - rõ ràng cho admin
                $statusText = ($context === 'frontend')
                    ? __('messages.my_order.pending_confirmation')
                    : __('messages.my_order.status_awaiting_payment');
                $statusClass = 'badge-warning';
                $statusIcon = '<i class="fa fa-clock-o text-warning"></i>';
            } else {
                $orderStatus = 'new';
                $statusText = __('messages.my_order.status_new');
                $statusClass = 'badge-primary';
                $statusIcon = '<i class="fa fa-exclamation-circle text-primary"></i>';
            }
        }
        // Fallback: kiểm tra trường status nếu có
        elseif($order->status) {
            switch($order->status) {
                case 'processing':
                case 'confirmed':
                    $orderStatus = 'processing';
                    $statusText = __('messages.my_order.status_processing');
                    $statusClass = 'badge-warning';
                    $statusIcon = '<i class="fa fa-clock-o text-warning"></i>';
                    break;
                case 'completed':
                case 'delivered':
                    $orderStatus = 'completed';
                    $statusText = __('messages.my_order.status_completed');
                    $statusClass = 'badge-success';
                    $statusIcon = '<i class="fa fa-check-circle text-success"></i>';
                    break;
                case 'cancelled':
                case 'canceled':
                    $orderStatus = 'cancelled';
                    $statusText = __('messages.my_order.status_cancelled');
                    $statusClass = 'badge-danger';
                    $statusIcon = '<i class="fa fa-times-circle text-danger"></i>';
                    break;
            }
        }
        
        return [
            'status' => $orderStatus,
            'text' => $statusText,
            'class' => $statusClass,
            'icon' => $statusIcon
        ];
    }
    
    /**
     * Tính toán thông tin thanh toán của đơn hàng
     */
    public static function getPaymentInfo(Order $order): array
    {
        $logs = $order->notes ? (is_array($order->notes) ? $order->notes : json_decode($order->notes, true)) : [];
        $payments = collect($logs)->where('type', 'payment')->values();
        $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
        
        $cartTotal = (int)($order->cart['cartTotal'] ?? 0); // Đã trừ discount (CartService::cartAndPromotion)
        $discount = (int)($order->promotion['discount'] ?? 0);
        $shippingFee = (int)($order->shipping ?? 0);
        $totalPayable = max($cartTotal + $shippingFee, 0); // Không trừ lại discount (cartTotal đã sau giảm giá)
        $remainingAmount = max($totalPayable - $paidAmount, 0);
        
        return [
            'paid_amount' => $paidAmount,
            'total_payable' => $totalPayable,
            'remaining_amount' => $remainingAmount,
            'cart_total' => $cartTotal,
            'discount' => $discount,
            'shipping_fee' => $shippingFee,
            'payments' => $payments
        ];
    }
    
    /**
     * Lấy thông tin hiển thị hình thức thanh toán
     */
    public static function getPaymentMethodDisplay(string $method): array
    {
        switch($method) {
            case 'debt':
                return ['text' => 'Công nợ', 'class' => 'badge-warning'];
            case 'online':
                return ['text' => 'Thanh toán trực tuyến', 'class' => 'badge-primary'];
            case 'accumulated_fund':
                return ['text' => 'Quỹ tích lũy', 'class' => 'badge-info'];
            case 'promotional_account':
                return ['text' => 'TK khuyến mãi', 'class' => 'badge-success'];
            case 'cash':
                return ['text' => 'Tiền mặt', 'class' => 'badge-success'];
            case 'transfer':
                return ['text' => 'Chuyển khoản', 'class' => 'badge-info'];
            case 'wallet':
                return ['text' => 'Quỹ tích lũy', 'class' => 'badge-primary'];
            default:
                return ['text' => 'Chưa xác định', 'class' => 'badge-secondary'];
        }
    }
    
    /**
     * Lấy thông tin hiển thị hạn công nợ
     */
    public static function getDebtDeadlineDisplay(?string $deadline): array
    {
        if (!$deadline) {
            return ['text' => '-', 'class' => ''];
        }
        
        $deadlineDate = \Carbon\Carbon::parse($deadline);
        $now = \Carbon\Carbon::now();
        $daysLeft = $now->diffInDays($deadlineDate, false);
        
        if($daysLeft > 0) {
            $text = $deadlineDate->format('d/m/Y');
            $class = $daysLeft <= 3 ? 'text-danger' : ($daysLeft <= 7 ? 'text-warning' : 'text-success');
        } else {
            $text = $deadlineDate->format('d/m/Y') . ' (Quá hạn)';
            $class = 'text-danger';
        }
        
        return ['text' => $text, 'class' => $class];
    }
}

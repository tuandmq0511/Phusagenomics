<?php

namespace App\Services;

use App\Models\OrderNotification;
use App\Models\Order;
use App\Models\Customer;
use Illuminate\Support\Facades\Log;

class OrderNotificationService
{
    /**
     * Lấy số lượng thông báo chưa đọc của khách hàng
     */
    public function getUnreadCount($customerId)
    {
        return OrderNotification::forCustomer($customerId)
                              ->unread()
                              ->count();
    }

    /**
     * Lấy thông báo gần đây của khách hàng.
     * Luôn bao gồm thông báo CHƯA ĐỌC (bất kể tuổi), cộng thêm thông báo đã đọc trong 7 ngày gần nhất.
     * Đảm bảo badge count và danh sách hiển thị nhất quán.
     */
    public function getRecentNotifications($customerId, $limit = 10)
    {
        $cutoff = \Carbon\Carbon::now()->subDays(7);

        return OrderNotification::forCustomer($customerId)
                              ->where(function ($q) use ($cutoff) {
                                  $q->where('is_read', false) // Luôn lấy chưa đọc
                                    ->orWhere('created_at', '>=', $cutoff); // Hoặc đã đọc trong 7 ngày
                              })
                              ->orderBy('created_at', 'desc')
                              ->limit($limit)
                              ->get()
                              ->map(function ($notification) {
                                  return [
                                      'id' => $notification->id,
                                      'type' => $notification->type,
                                      'title' => $notification->localizedTitle(),
                                      'message' => $notification->localizedMessage(),
                                      'is_read' => $notification->is_read,
                                      'time_ago' => $notification->time_ago,
                                      'icon' => $notification->icon,
                                      'color' => $notification->color,
                                      'order_id' => $notification->order_id,
                                      'data' => $notification->data,
                                      'created_at' => $notification->created_at->format('Y-m-d H:i:s')
                                  ];
                              });
    }

    /**
     * Đánh dấu thông báo đã đọc
     */
    public function markAsRead($notificationId, $customerId)
    {
        $notification = OrderNotification::where('id', $notificationId)
                                       ->where('customer_id', $customerId)
                                       ->first();

        if ($notification) {
            $notification->markAsRead();
            return true;
        }

        return false;
    }

    /**
     * Đánh dấu tất cả thông báo đã đọc
     */
    public function markAllAsRead($customerId)
    {
        return OrderNotification::markAllAsReadForCustomer($customerId);
    }

    /**
     * Tạo thông báo đơn hàng được tạo
     */
    public function notifyOrderCreated($order)
    {
        try {
            OrderNotification::createFromTemplate(
                $order->customer_id,
                'order_created',
                $order
            );
            
            Log::info("Order created notification sent for order #{$order->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send order created notification: " . $e->getMessage());
        }
    }

    /**
     * Tạo thông báo thanh toán thành công
     */
    public function notifyOrderPaid($order)
    {
        try {
            OrderNotification::createFromTemplate(
                $order->customer_id,
                'order_paid',
                $order
            );
            
            Log::info("Order paid notification sent for order #{$order->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send order paid notification: " . $e->getMessage());
        }
    }

    /**
     * Tạo thông báo đơn hàng đã giao
     */
    public function notifyOrderShipped($order)
    {
        try {
            OrderNotification::createFromTemplate(
                $order->customer_id,
                'order_shipped',
                $order
            );
            
            Log::info("Order shipped notification sent for order #{$order->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send order shipped notification: " . $e->getMessage());
        }
    }

    /**
     * Tạo thông báo đơn hàng giao thành công
     */
    public function notifyOrderDelivered($order)
    {
        try {
            OrderNotification::createFromTemplate(
                $order->customer_id,
                'order_delivered',
                $order
            );
            
            Log::info("Order delivered notification sent for order #{$order->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send order delivered notification: " . $e->getMessage());
        }
    }

    /**
     * Tạo thông báo đơn hàng bị hủy
     */
    public function notifyOrderCancelled($order, $reason = null)
    {
        try {
            $data = $reason ? ['reason' => $reason] : null;
            
            OrderNotification::createFromTemplate(
                $order->customer_id,
                'order_cancelled',
                $order,
                $data
            );
            
            Log::info("Order cancelled notification sent for order #{$order->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send order cancelled notification: " . $e->getMessage());
        }
    }

    /**
     * Tạo thông báo nạp tiền thành công
     */
    public function notifyPaymentSuccess($customerId, $amount, $method = null)
    {
        try {
            $data = [
                'amount' => $amount,
                'method' => $method
            ];
            
            OrderNotification::createNotification(
                $customerId,
                'payment_success',
                'Nạp tiền thành công',
                "Bạn đã nạp tiền thành công số tiền " . number_format($amount) . " VNĐ" . ($method ? " qua {$method}" : ""),
                null,
                $data
            );
            
            Log::info("Payment success notification sent for customer #{$customerId}");
        } catch (\Exception $e) {
            Log::error("Failed to send payment success notification: " . $e->getMessage());
        }
    }

    /**
     * Tạo thông báo đặt cọc thành công
     */
    public function notifyDepositSuccess($order, $amount)
    {
        try {
            $data = ['amount' => $amount];
            
            OrderNotification::createNotification(
                $order->customer_id,
                'deposit_success',
                'Đặt cọc thành công',
                "Bạn đã đặt cọc thành công số tiền " . number_format($amount) . " VNĐ cho đơn hàng #{$order->id}",
                $order->id,
                $data
            );
            
            Log::info("Deposit success notification sent for order #{$order->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send deposit success notification: " . $e->getMessage());
        }
    }

    /**
     * Tạo thông báo tùy chỉnh
     */
    public function notifyCustom($customerId, $title, $message, $type = 'custom', $orderId = null, $data = null)
    {
        try {
            OrderNotification::createNotification(
                $customerId,
                $type,
                $title,
                $message,
                $orderId,
                $data
            );
            
            Log::info("Custom notification sent for customer #{$customerId}");
        } catch (\Exception $e) {
            Log::error("Failed to send custom notification: " . $e->getMessage());
        }
    }

    /**
     * Lấy dữ liệu thông báo cho API
     */
    public function getNotificationData($customerId)
    {
        return [
            'count' => $this->getUnreadCount($customerId),
            'notifications' => $this->getRecentNotifications($customerId)
        ];
    }

}



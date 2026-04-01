<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class OrderNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'order_id',
        'type',
        'title',
        'message',
        'is_read',
        'data',
        'read_at'
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'data' => 'array',
        'read_at' => 'datetime'
    ];

    // Relationship với Customer
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    // Relationship với Order
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    // Scope để lấy thông báo chưa đọc
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    // Scope để lấy thông báo của khách hàng
    public function scopeForCustomer($query, $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    // Scope để lấy thông báo gần đây
    public function scopeRecent($query, $days = 7)
    {
        return $query->where('created_at', '>=', Carbon::now()->subDays($days));
    }

    // Đánh dấu đã đọc
    public function markAsRead()
    {
        $this->update([
            'is_read' => true,
            'read_at' => now()
        ]);
    }

    // Đánh dấu tất cả thông báo của khách hàng là đã đọc
    public static function markAllAsReadForCustomer($customerId)
    {
        return static::where('customer_id', $customerId)
                    ->where('is_read', false)
                    ->update([
                        'is_read' => true,
                        'read_at' => now()
                    ]);
    }

    // Lấy thông báo mẫu theo loại
    public static function getSampleNotification($type, $order = null)
    {
        $notifications = [
            'order_created' => [
                'title' => 'Đơn hàng đã được tạo',
                'message' => 'Đơn hàng #' . ($order->id ?? 'XXX') . ' đã được tạo thành công. Chúng tôi sẽ xử lý đơn hàng của bạn sớm nhất.',
                'icon' => 'fa-shopping-cart',
                'color' => '#28a745'
            ],
            'order_paid' => [
                'title' => 'Thanh toán thành công',
                'message' => 'Đơn hàng #' . ($order->id ?? 'XXX') . ' đã được thanh toán thành công. Cảm ơn bạn!',
                'icon' => 'fa-credit-card',
                'color' => '#007bff'
            ],
            'order_shipped' => [
                'title' => 'Đơn hàng đã được giao',
                'message' => 'Đơn hàng #' . ($order->id ?? 'XXX') . ' đã được giao cho đơn vị vận chuyển.',
                'icon' => 'fa-truck',
                'color' => '#ffc107'
            ],
            'order_delivered' => [
                'title' => 'Đơn hàng đã giao thành công',
                'message' => 'Đơn hàng #' . ($order->id ?? 'XXX') . ' đã được giao thành công. Cảm ơn bạn đã mua hàng!',
                'icon' => 'fa-check-circle',
                'color' => '#28a745'
            ],
            'order_cancelled' => [
                'title' => 'Đơn hàng đã bị hủy',
                'message' => 'Đơn hàng #' . ($order->id ?? 'XXX') . ' đã bị hủy. Liên hệ hỗ trợ để biết thêm chi tiết.',
                'icon' => 'fa-times-circle',
                'color' => '#dc3545'
            ],
            'payment_success' => [
                'title' => 'Nạp tiền thành công',
                'message' => 'Bạn đã nạp tiền thành công. Số dư tài khoản đã được cập nhật.',
                'icon' => 'fa-wallet',
                'color' => '#28a745'
            ],
            'deposit_success' => [
                'title' => 'Đặt cọc thành công',
                'message' => 'Bạn đã đặt cọc thành công cho đơn hàng. Chúng tôi sẽ xử lý đơn hàng của bạn.',
                'icon' => 'fa-hand-holding-usd',
                'color' => '#17a2b8'
            ]
        ];

        return $notifications[$type] ?? [
            'title' => 'Thông báo mới',
            'message' => 'Bạn có thông báo mới từ hệ thống.',
            'icon' => 'fa-bell',
            'color' => '#6c757d'
        ];
    }

    // Tạo thông báo mới
    public static function createNotification($customerId, $type, $title, $message, $orderId = null, $data = null)
    {
        return static::create([
            'customer_id' => $customerId,
            'order_id' => $orderId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
            'is_read' => false
        ]);
    }

    // Tạo thông báo từ mẫu
    public static function createFromTemplate($customerId, $type, $order = null, $data = null)
    {
        $template = static::getSampleNotification($type, $order);
        
        return static::createNotification(
            $customerId,
            $type,
            $template['title'],
            $template['message'],
            $order ? $order->id : null,
            $data
        );
    }

    // Lấy thời gian hiển thị
    public function getTimeAgoAttribute()
    {
        return $this->created_at->diffForHumans();
    }

    // Lấy icon cho thông báo
    public function getIconAttribute()
    {
        $template = static::getSampleNotification($this->type);
        return $template['icon'] ?? 'fa-bell';
    }

    // Lấy màu cho thông báo
    public function getColorAttribute()
    {
        $template = static::getSampleNotification($this->type);
        return $template['color'] ?? '#6c757d';
    }

    /**
     * Tiêu đề hiển thị theo locale hiện tại (không dùng chuỗi cố định trong DB).
     */
    public function localizedTitle(): string
    {
        switch ($this->type) {
            case 'order_created':
                return __('messages.notification.order_created_title');
            case 'order_paid':
                return __('messages.notification.order_paid_title');
            case 'order_shipped':
                return __('messages.notification.order_shipped_title');
            case 'order_delivered':
                return __('messages.notification.order_delivered_title');
            case 'order_cancelled':
                return __('messages.notification.order_cancelled_title');
            case 'payment_success':
                return __('messages.notification.payment_success_title');
            case 'deposit_success':
                return __('messages.notification.deposit_success_title');
            default:
                return $this->title ?? '';
        }
    }

    /**
     * Nội dung hiển thị theo locale hiện tại.
     */
    public function localizedMessage(): string
    {
        $orderId = $this->order_id;
        switch ($this->type) {
            case 'order_created':
                return __('messages.notification.order_created_message', ['order_id' => $orderId]);
            case 'order_paid':
                return __('messages.notification.order_paid_message', ['order_id' => $orderId]);
            case 'order_shipped':
                return __('messages.notification.order_shipped_message', ['order_id' => $orderId]);
            case 'order_delivered':
                return __('messages.notification.order_delivered_message', ['order_id' => $orderId]);
            case 'order_cancelled':
                $base = __('messages.notification.order_cancelled_message', ['order_id' => $orderId]);
                $reason = $this->data['reason'] ?? null;
                if (!empty($reason)) {
                    return $base . ' ' . __('messages.notification.order_cancelled_reason', ['reason' => $reason]);
                }

                return $base;
            case 'payment_success':
                $amount = isset($this->data['amount']) ? number_format((float) $this->data['amount']) : '';
                $method = $this->data['method'] ?? null;
                if ($method) {
                    return __('messages.notification.payment_success_message_via', ['amount' => $amount, 'method' => $method]);
                }

                return __('messages.notification.payment_success_message', ['amount' => $amount]);
            case 'deposit_success':
                $amount = isset($this->data['amount']) ? number_format((float) $this->data['amount']) : '';

                return __('messages.notification.deposit_success_message', [
                    'amount' => $amount,
                    'order_id' => $orderId,
                ]);
            default:
                return $this->message ?? '';
        }
    }
}
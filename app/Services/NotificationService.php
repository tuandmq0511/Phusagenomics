<?php

namespace App\Services;

use App\Models\Order;
use App\Models\BookingSlot;
use App\Models\AdminChatMessage;
use App\Models\Contact;
use App\Models\AdminNotificationRead;
use App\Models\AccumulatedFundTransaction;
use App\Models\Review;
use App\Models\Production;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class NotificationService
{
    /** Per-request cache for getSystemNotifications() to avoid duplicate heavy queries. */
    private $systemNotificationsCache = null;

    /**
     * Lấy số lượng thông báo chưa đọc
     */
    public function getUnreadCount()
    {
        // Reuse cached results — is_read is already embedded in each notification
        $systemNotifications  = $this->getSystemNotifications();
        $messageNotifications = $this->getMessageNotifications();

        $systemCount  = count(array_filter($systemNotifications,  fn($n) => !$n['is_read']));
        $messageCount = count(array_filter($messageNotifications, fn($n) => !$n['is_read']));
        $chatCount    = $this->getFilteredChatUnreadCount();

        return [
            'system'   => $systemCount,
            'messages' => $messageCount,
            'chat'     => $chatCount,
            'total'    => $systemCount + $messageCount + $chatCount,
        ];
    }

    /**
     * Lấy thông báo hệ thống (bell) - đơn hàng, booking, hệ thống
     * Có phân quyền theo distribution_id và permissions của user
     */
    private function getSystemNotifications()
    {
        if ($this->systemNotificationsCache !== null) {
            return $this->systemNotificationsCache;
        }

        $notifications = [];
        $userId = Auth::id();
        
        // ✅ HỖ TRỢ CẢ USER (web) VÀ CUSTOMER (customer)
        // Lấy user hiện tại từ cả 2 guards
        $user = Auth::guard('web')->user() ?: Auth::guard('customer')->user();
        
        if (!$user) {
            $this->systemNotificationsCache = [];
            return [];
        }

        $userDistributionId = $user->distribution_id ?? null;
        
        // ✅ Xác định Super Admin
        // - User (table users): user_catalogue_id = 1
        // - Customer (table customers): KHÔNG có Super Admin (luôn bị phân quyền)
        $isWebUser = Auth::guard('web')->check();
        $isSuperAdmin = ($isWebUser && $user->user_catalogue_id == 1);
        
        // ✅ LOGIC ĐÚNG: Kiểm tra permissions (Super Admin hoặc có quyền cụ thể)
        // ✅ FIX: Đảm bảo method hasPermission không bị lỗi nếu user không có user_catalogues
        $canViewOrders = $isSuperAdmin;
        $canViewBookings = $isSuperAdmin;
        $canViewAccumulatedFund = $isSuperAdmin;
        $canViewReviews = $isSuperAdmin;
        $canViewProductions = $isSuperAdmin;
        
        if (!$isSuperAdmin && $user && method_exists($user, 'hasPermission')) {
            // Kiểm tra permissions an toàn (tránh lỗi nếu user không có user_catalogues)
            try {
                // Load user_catalogues nếu chưa load (cho Customer)
                if (method_exists($user, 'user_catalogues')) {
                    if (method_exists($user, 'relationLoaded') && !$user->relationLoaded('user_catalogues')) {
                        if (method_exists($user, 'load')) {
                            $user->load('user_catalogues.permissions');
                        }
                    }
                }
                
                // Kiểm tra permissions
                $canViewOrders = $canViewOrders || $user->hasPermission('order.index') || $user->hasPermission('order.detail');
                $canViewBookings = $canViewBookings || $user->hasPermission('booking.index');
                $canViewAccumulatedFund = $canViewAccumulatedFund || $user->hasPermission('accumulated-fund.index') || $user->hasPermission('accumulated-fund.transactions');
                $canViewReviews = $canViewReviews || $user->hasPermission('review.index');
                $canViewProductions = $canViewProductions || $user->hasPermission('production.index');
            } catch (\Exception $e) {
                // Nếu có lỗi khi kiểm tra permission, log và không hiển thị thông báo
                Log::warning('Error checking permissions for notifications', [
                    'user_id' => $user->id ?? null,
                    'user_type' => get_class($user),
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        // ✅ Lấy đơn hàng mới (CHỈ với quyền ORDER - TÁCH RIÊNG với PRODUCTION)
        if ($canViewOrders) {
            $ordersQuery = Order::with('customer')
                ->where('created_at', '>=', Carbon::now()->subDays(7));
            
            // ✅ PHÂN QUYỀN: Nếu user có distribution_id, chỉ lấy đơn hàng của distribution đó
            if ($userDistributionId) {
                // Lọc đơn hàng có ít nhất 1 production thuộc distribution của user
                $ordersQuery->whereHas('productions', function($q) use ($userDistributionId) {
                    $q->where('distribution_id', $userDistributionId);
                });
            }
            
            $recentOrders = $ordersQuery->orderBy('created_at', 'desc')
                ->limit(3)
                ->get();
                
            foreach ($recentOrders as $order) {
                $notifications[] = [
                    'id' => $order->id,
                    'type' => 'order',
                    'title' => 'Đơn hàng mới',
                    'message' => "Đơn hàng #{$order->code} từ {$order->fullname}",
                    'url' => route('order.index') . '?search=' . $order->code,
                    'time' => $this->getTimeAgo($order->created_at),
                    'timestamp' => $order->created_at->timestamp,
                    'avatar' => $this->getCustomerAvatar($order->customer),
                    'is_read' => false,
                ];
            }
        }

        // Lấy booking mới (CHỈ nếu có quyền)
        if ($canViewBookings) {
            $recentBookings = BookingSlot::where('created_at', '>=', Carbon::now()->subDays(3))
                ->orderBy('created_at', 'desc')
                ->limit(2)
                ->get();

            // Batch-load customers by email to avoid N+1
            $bookingEmails = $recentBookings->pluck('email')->filter()->unique()->values()->toArray();
            $bookingCustomers = [];
            if (!empty($bookingEmails)) {
                \App\Models\Customer::whereIn('email', $bookingEmails)
                    ->get(['id', 'name', 'email', 'image'])
                    ->each(function ($c) use (&$bookingCustomers) {
                        $bookingCustomers[$c->email] = $c;
                    });
            }

            foreach ($recentBookings as $booking) {
                $customer = $booking->email ? ($bookingCustomers[$booking->email] ?? null) : null;
                $notifications[] = [
                    'id' => $booking->id,
                    'type' => 'booking',
                    'title' => 'Đặt lịch mới',
                    'message' => "Lịch đặt #{$booking->id} từ {$booking->name}",
                    'url' => route('admin.booking-slot.show', $booking->id),
                    'time' => $this->getTimeAgo($booking->created_at),
                    'timestamp' => $booking->created_at->timestamp,
                    'avatar' => $this->getCustomerAvatar($customer),
                    'is_read' => false,
                ];
            }
        }

        // Lấy yêu cầu nạp quỹ tích lũy đang chờ phê duyệt (CHỈ nếu có quyền)
        if ($canViewAccumulatedFund) {
            $depositsQuery = AccumulatedFundTransaction::with('customer')
                ->where('type', 'deposit')
                ->where('status', 'pending')
                ->whereNull('deleted_at')
                ->where('created_at', '>=', Carbon::now()->subDays(7));

            if ($userDistributionId) {
                $depositsQuery->whereHas('customer.distributions', function($q) use ($userDistributionId) {
                    $q->where('distributions.id', $userDistributionId);
                });
            }

            $pendingDeposits = $depositsQuery->orderBy('created_at', 'desc')
                ->limit(3)
                ->get();

            foreach ($pendingDeposits as $deposit) {
                $customerName = $deposit->customer ? $deposit->customer->name : 'Khách hàng';
                $amount = number_format($deposit->amount, 0, ',', '.');
                $notifications[] = [
                    'id' => $deposit->id,
                    'type' => 'accumulated_fund_deposit',
                    'title' => 'Yêu cầu nạp quỹ tích lũy',
                    'message' => "{$customerName} yêu cầu nạp {$amount} VNĐ (Mã: {$deposit->transaction_code})",
                    'url' => route('admin.accumulated-fund.transactions') . '?status=pending&search=' . $deposit->transaction_code,
                    'time' => $this->getTimeAgo($deposit->created_at),
                    'timestamp' => $deposit->created_at->timestamp,
                    'avatar' => $this->getCustomerAvatar($deposit->customer),
                    'is_read' => false,
                ];
            }
        }

        // Lấy đánh giá chờ duyệt (CHỈ nếu có quyền)
        if ($canViewReviews) {
            $pendingReviews = Review::where('publish', 0)
                ->where('created_at', '>=', Carbon::now()->subDays(7))
                ->orderBy('created_at', 'desc')
                ->limit(3)
                ->get();

            foreach ($pendingReviews as $review) {
                $reviewerName = $review->fullname ?: 'Khách hàng';
                $scoreText = $review->score > 0 ? " ({$review->score} sao)" : '';
                $messagePreview = mb_substr($review->description, 0, 50);
                if (mb_strlen($review->description) > 50) {
                    $messagePreview .= '...';
                }
                $notifications[] = [
                    'id' => $review->id,
                    'type' => 'review',
                    'title' => 'Đánh giá chờ duyệt',
                    'message' => "{$reviewerName} đã đánh giá{$scoreText}: \"{$messagePreview}\"",
                    'url' => route('review.index') . '?publish=0',
                    'time' => $this->getTimeAgo($review->created_at),
                    'timestamp' => $review->created_at->timestamp,
                    'avatar' => $this->generateAvatarFromName($review->fullname ?: 'Khách hàng'),
                    'is_read' => false,
                ];
            }
        }

        // ✅ Lấy đơn hàng quá hạn (CHỈ với quyền PRODUCTION)
        if ($canViewProductions) {
            $productionsQuery = Production::whereNotIn('status', ['completed', 'shipping'])
                ->with(['order', 'product'])
                ->orderBy('created_at', 'asc') // oldest first = most likely overdue
                ->limit(100);                  // prevent full-table scan

            if ($userDistributionId) {
                $productionsQuery->where('distribution_id', $userDistributionId);
            }

            $filteredProductions = $productionsQuery->get()
                ->filter(fn($p) => $p->getProcessingDeadline() !== null && $p->isOverdue());

            // Batch-load assignedUser to avoid N+1 User::find / Customer::find
            $userIds     = $filteredProductions->where('assigned_user_type', 'user')
                            ->pluck('assigned_user_id')->filter()->unique()->values()->toArray();
            $customerIds = $filteredProductions->where('assigned_user_type', 'customer')
                            ->pluck('assigned_user_id')->filter()->unique()->values()->toArray();

            $assignedUsers     = !empty($userIds)
                ? \App\Models\User::whereIn('id', $userIds)->get()->keyBy('id')
                : collect();
            $assignedCustomers = !empty($customerIds)
                ? \App\Models\Customer::whereIn('id', $customerIds)->get()->keyBy('id')
                : collect();

            $overdueProductions = $filteredProductions
                ->each(function ($production) use ($assignedUsers, $assignedCustomers) {
                    if ($production->assigned_user_id && $production->assigned_user_type) {
                        $map = $production->assigned_user_type === 'user' ? $assignedUsers : $assignedCustomers;
                        $production->setRelation('assignedUser', $map->get($production->assigned_user_id));
                    }
                })
                ->groupBy('order_id')
                ->map(fn($prods) => $prods->sortByDesc(fn($p) => $p->getDaysUntilDeadline() !== null ? abs($p->getDaysUntilDeadline()) : 0)->first())
                ->sortByDesc(fn($p) => $p->getDaysUntilDeadline() !== null ? abs($p->getDaysUntilDeadline()) : 0)
                ->take(5);

            foreach ($overdueProductions as $production) {
                $order = $production->order;
                if (!$order) continue;

                $daysOverdue    = $production->getDaysUntilDeadline();
                $deadline       = $production->getProcessingDeadline();
                $assignedUser   = $production->relationLoaded('assignedUser')
                    ? $production->getRelation('assignedUser')
                    : null;
                $processorName  = $assignedUser
                    ? ($assignedUser->name ?? ($assignedUser->email ?? 'Không xác định'))
                    : 'Chưa được gán';

                $daysOverdueAbs = $daysOverdue !== null ? abs($daysOverdue) : 0;
                $severity  = $daysOverdueAbs >= 7 ? 'Rất nghiêm trọng' : ($daysOverdueAbs >= 3 ? 'Nghiêm trọng' : 'Cảnh báo');
                $icon      = $daysOverdueAbs >= 7 ? '🔴' : ($daysOverdueAbs >= 3 ? '🟠' : '🟡');
                $deadlineText  = $deadline ? $deadline->format('d/m/Y') : 'N/A';
                $timeReference = $production->created_at;
                $poCode        = $production->po_code ?? null;

                $notifications[] = [
                    'id'        => $order->id,
                    'type'      => 'overdue_production_order',
                    'title'     => "{$icon} Đơn hàng quá hạn xử lý ({$severity})",
                    'message'   => "Đơn hàng #{$order->code} quá hạn {$daysOverdueAbs} ngày (Deadline: {$deadlineText}). Người xử lý: {$processorName}",
                    'url'       => '#',
                    'time'      => $this->getTimeAgo($timeReference),
                    'timestamp' => $timeReference ? $timeReference->timestamp : now()->timestamp,
                    'avatar'    => $this->getCustomerAvatar($order->customer),
                    'is_read'   => false,
                    'metadata'  => [
                        'days_overdue'       => $daysOverdue,
                        'deadline'           => $deadline ? $deadline->toISOString() : null,
                        'processor_name'     => $processorName,
                        'order_code'         => $order->code,
                        'order_id'           => $order->id,
                        'production_id'      => $production->id,
                        'po_code'            => $poCode,
                        'po_index'           => 0,
                        'distribution_id'    => $production->distribution_id,
                        'distribution_name'  => $production->distribution ? $production->distribution->name : null,
                        'has_assigned_user'  => (bool) ($production->assigned_user_id && $production->assigned_user_type),
                        'assigned_user_id'   => $production->assigned_user_id,
                        'assigned_user_type' => $production->assigned_user_type,
                    ],
                ];
            }
        } // End if ($canViewProductions)
        
        // --- Batch-resolve is_read for all notifications in a single pass ---
        [$resolvedUserId, $resolvedUserType] = \App\Models\AdminNotificationRead::getCurrentUserInfoPublic($userId);
        if ($resolvedUserId && !empty($notifications)) {
            $items = array_map(fn($n) => ['type' => $n['type'], 'id' => $n['id']], $notifications);
            $readSet = AdminNotificationRead::getBatchReadSet($resolvedUserId, $resolvedUserType, $items);
            foreach ($notifications as &$notification) {
                $notification['is_read'] = isset($readSet[$notification['type'] . ':' . $notification['id']]);
            }
            unset($notification);
        }

        // Sắp xếp: ưu tiên cảnh báo (overdue_production_order) luôn hiển thị trên đầu
        usort($notifications, function($a, $b) {
            $aIsWarning = ($a['type'] === 'overdue_production_order');
            $bIsWarning = ($b['type'] === 'overdue_production_order');
            if ($aIsWarning && !$bIsWarning) return -1;
            if (!$aIsWarning && $bIsWarning) return 1;
            return $b['timestamp'] - $a['timestamp'];
        });

        $this->systemNotificationsCache = $notifications;
        return $this->systemNotificationsCache;
    }

    /**
     * Lấy tin nhắn/email (mail) - liên hệ, phản hồi, tin nhắn từ khách hàng
     */
    private function getMessageNotifications()
    {
        $notifications = [];
        $userId = Auth::id();
        
        // ✅ HỖ TRỢ CẢ USER (web) VÀ CUSTOMER (customer)
        $user = Auth::guard('web')->user() ?: Auth::guard('customer')->user();
        
        if (!$user) {
            return []; // Không có user → không có notifications
        }
        
        // ✅ Xác định Super Admin
        $isWebUser = Auth::guard('web')->check();
        $isSuperAdmin = ($isWebUser && $user->user_catalogue_id == 1);
        
        // ✅ Kiểm tra quyền xem contact
        $canViewContacts = $isSuperAdmin;
        if (!$isSuperAdmin && $user && method_exists($user, 'hasPermission')) {
            try {
                $canViewContacts = $canViewContacts || $user->hasPermission('contact.index');
            } catch (\Exception $e) {
                Log::warning('Error checking contact permission', [
                    'user_id' => $user->id ?? null,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        // Lấy tin nhắn liên hệ từ bảng contacts (CHỈ nếu có quyền)
        if ($canViewContacts) {
            $recentContacts = Contact::where('created_at', '>=', Carbon::now()->subDays(7))
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();
                
            foreach ($recentContacts as $contact) {
                $notifications[] = [
                    'id' => $contact->id,
                    'type' => 'contact',
                    'title' => 'Liên hệ mới',
                    'message' => "{$contact->name} đã gửi tin nhắn: \"{$contact->subject}\"",
                    'url' => route('contact.index') . '?id=' . $contact->id,
                    'time' => $this->getTimeAgo($contact->created_at),
                    'timestamp' => $contact->created_at->timestamp,
                    'avatar' => $this->generateAvatarFromName($contact->name),
                    'is_read' => false,
                ];
            }
        }

        // Batch-resolve is_read
        [$resolvedUserId, $resolvedUserType] = \App\Models\AdminNotificationRead::getCurrentUserInfoPublic($userId);
        if ($resolvedUserId && !empty($notifications)) {
            $items = array_map(fn($n) => ['type' => $n['type'], 'id' => $n['id']], $notifications);
            $readSet = AdminNotificationRead::getBatchReadSet($resolvedUserId, $resolvedUserType, $items);
            foreach ($notifications as &$notification) {
                $notification['is_read'] = isset($readSet[$notification['type'] . ':' . $notification['id']]);
            }
            unset($notification);
        }

        return $notifications;
    }

    /**
     * Lấy thông báo hệ thống gần đây (cho bell)
     * ✅ LOGIC MỚI: TẤT CẢ chưa đọc + giới hạn đã đọc
     * 
     * @param int $limitRead Số lượng thông báo đã đọc tối đa (mặc định: 5)
     * @return array TẤT CẢ thông báo chưa đọc + top N đã đọc
     */
    public function getSystemRecentNotifications($limitRead = 5)
    {
        $notifications = $this->getSystemNotifications();
        
        // Tách thành 2 nhóm: chưa đọc và đã đọc
        $unreadNotifications = array_filter($notifications, function($n) {
            return !$n['is_read'];
        });
        
        $readNotifications = array_filter($notifications, function($n) {
            return $n['is_read'];
        });
        
        // Sắp xếp chưa đọc: Ưu tiên cảnh báo (overdue) trước, sau đó theo timestamp
        usort($unreadNotifications, function($a, $b) {
            $aIsWarning = ($a['type'] === 'overdue_production_order');
            $bIsWarning = ($b['type'] === 'overdue_production_order');
            
            if ($aIsWarning && !$bIsWarning) return -1;
            if (!$aIsWarning && $bIsWarning) return 1;
            
            // Cùng loại: sắp theo timestamp (mới nhất trước)
            return $b['timestamp'] - $a['timestamp'];
        });
        
        // Sắp xếp đã đọc: Mới nhất trước
        usort($readNotifications, function($a, $b) {
            return $b['timestamp'] - $a['timestamp'];
        });
        
        // ✅ Lấy TẤT CẢ chưa đọc + giới hạn đã đọc
        $limitedReadNotifications = array_slice($readNotifications, 0, $limitRead);
        
        // Kết hợp: TẤT CẢ chưa đọc + top N đã đọc
        $result = array_merge($unreadNotifications, $limitedReadNotifications);
        
        // Loại bỏ timestamp trước khi trả về
        $result = array_map(function($notification) {
            unset($notification['timestamp']);
            return $notification;
        }, $result);
        
        return $result;
    }

    /**
     * Lấy chat notifications gần đây (có phân quyền)
     */
    public function getChatRecentNotifications($limit = 3)
    {
        return $this->getFilteredChatMessages($limit);
    }
    
    /**
     * Lấy số lượng chat messages chưa đọc có phân quyền
     */
    private function getFilteredChatUnreadCount()
    {
        // ✅ HỖ TRỢ CẢ USER (web) VÀ CUSTOMER (customer)
        $user = Auth::guard('web')->user() ?: Auth::guard('customer')->user();
        
        if (!$user) {
            return 0;
        }
        
        // ✅ Xác định Super Admin
        $isWebUser = Auth::guard('web')->check();
        $isSuperAdmin = ($isWebUser && $user->user_catalogue_id == 1);
        
        // ✅ Kiểm tra quyền xem chat
        $canViewChat = $isSuperAdmin;
        if (!$isSuperAdmin && $user && method_exists($user, 'hasPermission')) {
            try {
                $canViewChat = $canViewChat || $user->hasPermission('chat.index');
            } catch (\Exception $e) {
                Log::warning('Error checking chat permission in getFilteredChatUnreadCount', [
                    'user_id' => $user->id ?? null,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        if (!$canViewChat) {
            return 0;
        }
        
        // Lấy conversations có phân quyền (giới hạn 20 để đếm nhanh)
        $conversations = $this->getFilteredChatMessages(20);
        
        // Đếm tổng số unread từ các conversations
        $totalUnread = $conversations->sum('unread_count');
        
        return $totalUnread;
    }

    /**
     * Lấy tin nhắn gần đây (cho mail)
     */
    public function getMessageRecentNotifications($limit = 5)
    {
        $notifications = $this->getMessageNotifications();
        
        // Loại bỏ timestamp trước khi trả về
        $notifications = array_map(function($notification) {
            unset($notification['timestamp']);
            return $notification;
        }, $notifications);
        
        return array_slice($notifications, 0, $limit);
    }

    /**
     * Lấy chat messages có phân quyền (filter theo distribution_id và permissions)
     * 
     * @param int $limit Số lượng conversations tối đa
     * @return \Illuminate\Support\Collection
     */
    public function getFilteredChatMessages($limit = 20)
    {
        // ✅ HỖ TRỢ CẢ USER (web) VÀ CUSTOMER (customer)
        $user = Auth::guard('web')->user() ?: Auth::guard('customer')->user();
        
        if (!$user) {
            return collect([]);
        }
        
        // ✅ Xác định Super Admin
        $isWebUser = Auth::guard('web')->check();
        $isSuperAdmin = ($isWebUser && $user->user_catalogue_id == 1);
        
        // ✅ Kiểm tra quyền xem chat
        $canViewChat = $isSuperAdmin;
        if (!$isSuperAdmin && $user && method_exists($user, 'hasPermission')) {
            try {
                $canViewChat = $canViewChat || $user->hasPermission('chat.index');
            } catch (\Exception $e) {
                Log::warning('Error checking chat permission', [
                    'user_id' => $user->id ?? null,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        if (!$canViewChat) {
            return collect([]);
        }
        
        // Lấy conversations (fetch extra to allow for distribution filtering)
        $conversations = AdminChatMessage::getRecentConversations(min($limit * 2, 60));
        
        // ✅ PHÂN QUYỀN: Filter theo distribution_id
        // Super Admin luôn thấy tất cả, không filter
        $userDistributionIds = []; // Mảng các distribution_id mà user thuộc về
        $userDistributionId = null; // Single distribution_id (để tương thích với logic cũ)
        
        if (!$isSuperAdmin) {
            if ($isWebUser) {
                // User (web): có distribution_id trực tiếp
                $userDistributionId = $user->distribution_id ?? null;
                if ($userDistributionId) {
                    $userDistributionIds = [$userDistributionId];
                }
            } elseif (Auth::guard('customer')->check()) {
                // Customer: lấy từ relationship distributions
                if (method_exists($user, 'relationLoaded') && method_exists($user, 'load')) {
                    if (!$user->relationLoaded('distributions')) {
                        $user->load('distributions');
                    }
                }
                $userDistributionIds = $user->distributions->pluck('id')->toArray();
                // Nếu chỉ có 1 distribution, set userDistributionId để tương thích
                if (count($userDistributionIds) == 1) {
                    $userDistributionId = $userDistributionIds[0];
                }
            }
        }
        
        // Filter conversations theo distribution_id (chỉ nếu không phải Super Admin)
        // ✅ CSKH (chat.index): Chỉ lọc chat theo distribution KHI là chat vùng KV (session distribution_*).
        //    Chat thường từ khách (không phải distribution_) → hiển thị cho tất cả user có chat.index.
        if (!empty($userDistributionIds)) {
            $conversations = $conversations->filter(function($conversation) use ($userDistributionIds, $userDistributionId) {
                // ✅ Chỉ áp dụng lọc distribution cho chat vùng KV (distribution_*)
                if ($conversation->session_id && str_starts_with($conversation->session_id, 'distribution_')) {
                    if (preg_match('/^distribution_(\d+)_/', $conversation->session_id, $matches)) {
                        $sessionDistributionId = (int)($matches[1] ?? 0);
                        return in_array($sessionDistributionId, $userDistributionIds);
                    }
                }
                // Chat thường (từ frontend, không phải distribution_): CSKH có quyền chat.index được xem tất cả
                return true;
            });
        } elseif ($userDistributionId) {
            $conversations = $conversations->filter(function($conversation) use ($userDistributionId) {
                if ($conversation->session_id && str_starts_with($conversation->session_id, 'distribution_')) {
                    if (preg_match('/^distribution_(\d+)_/', $conversation->session_id, $matches)) {
                        $sessionDistributionId = (int)($matches[1] ?? 0);
                        return $sessionDistributionId == $userDistributionId;
                    }
                }
                return true;
            });
        }
        
        // Ưu tiên hội thoại có tin chưa đọc (unread_count > 0) để dropdown bell hiển thị đúng khi badge > 0
        $conversations = $conversations->sort(function ($a, $b) {
            $aUnread = (int) ($a->unread_count ?? 0);
            $bUnread = (int) ($b->unread_count ?? 0);
            if ($aUnread > 0 && $bUnread === 0) return -1;
            if ($aUnread === 0 && $bUnread > 0) return 1;
            $aTime = $a->last_message_at ? strtotime($a->last_message_at) : 0;
            $bTime = $b->last_message_at ? strtotime($b->last_message_at) : 0;
            return $bTime <=> $aTime; // mới nhất trước
        })->values();
        return $conversations->take($limit);
    }

    /**
     * Lấy thông báo gần đây (tổng hợp - để tương thích ngược)
     */
    public function getRecentNotifications($limit = 5)
    {
        return $this->getSystemRecentNotifications($limit);
    }

    /**
     * Lấy thời gian tương đối
     */
    private function getTimeAgo($datetime)
    {
        $now = Carbon::now();
        $diff = $now->diffInMinutes($datetime);
        
        if ($diff < 60) {
            return $diff . ' phút trước';
        } elseif ($diff < 1440) {
            return floor($diff / 60) . ' giờ trước';
        } else {
            return floor($diff / 1440) . ' ngày trước';
        }
    }

    /**
     * Lấy avatar của khách hàng
     */
    private function getCustomerAvatar($customer)
    {
        if ($customer && $customer->image && !empty($customer->image)) {
            // Nếu image đã có prefix storage/, dùng trực tiếp
            if (strpos($customer->image, 'storage/') === 0) {
                return asset($customer->image);
            }
            
            // Nếu image có prefix http:// hoặc https://, dùng trực tiếp
            if (strpos($customer->image, 'http://') === 0 || strpos($customer->image, 'https://') === 0) {
                return $customer->image;
            }
            
            // Thử helper image() trước
            $imageUrl = image($customer->image);
            
            // Nếu helper trả về placeholder, thử tạo URL trực tiếp
            if (strpos($imageUrl, 'placeholder') !== false) {
                // Kiểm tra file có tồn tại trong các đường dẫn khác nhau
                $possiblePaths = [
                    'storage/' . $customer->image,  // Đường dẫn storage (ưu tiên)
                    'userfiles/' . $customer->image,
                    $customer->image
                ];
                
                foreach ($possiblePaths as $path) {
                    $fullPath = public_path($path);
                    if (file_exists($fullPath)) {
                        $imageUrl = asset($path);
                        break;
                    }
                }
            }
            
            return $imageUrl;
        }
        
        // Nếu có customer nhưng không có hình ảnh, tạo avatar dựa trên tên
        if ($customer && $customer->name) {
            return $this->generateAvatarFromName($customer->name);
        }
        
        return asset('backend/img/profile_small.jpg');
    }

    /**
     * Tạo avatar từ tên khách hàng
     */
    private function generateAvatarFromName($name)
    {
        $initials = '';
        $words = explode(' ', trim($name));
        foreach ($words as $word) {
            if (!empty($word)) {
                $initials .= strtoupper(substr($word, 0, 1));
            }
        }
        
        // Giới hạn 2 ký tự đầu
        $initials = substr($initials, 0, 2);
        
        // Tạo màu cố định dựa trên tên (hash của tên)
        $colors = ['#007bff', '#28a745', '#dc3545', '#ffc107', '#17a2b8', '#6f42c1', '#fd7e14', '#20c997', '#6610f2', '#e83e8c'];
        $colorIndex = crc32(strtolower($name)) % count($colors);
        $color = $colors[$colorIndex];
        
        return "https://ui-avatars.com/api/?name=" . urlencode($initials) . "&background=" . substr($color, 1) . "&color=fff&size=40";
    }

    /**
     * Lấy avatar mặc định
     */
    private function getDefaultAvatar($type)
    {
        $avatars = [
            'order' => asset('backend/img/profile_small.jpg'),
            'booking' => asset('backend/img/profile_small.jpg'),
            'default' => asset('backend/img/profile_small.jpg')
        ];
        
        return $avatars[$type] ?? $avatars['default'];
    }
}

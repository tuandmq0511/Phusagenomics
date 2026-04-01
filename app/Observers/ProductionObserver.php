<?php

namespace App\Observers;

use App\Models\Production;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class ProductionObserver
{
    /**
     * Handle the Production "updated" event.
     * This is called when production status changes
     * Quy định: QL đơn hàng = QL sản xuất
     * - Mới đặt = Chưa xử lý (pending)
     * - Đang xử lý = Đang xử lý (processing) 
     * - Đã hoàn thành = Đã hoàn thành (completed)
     * - Đang giao hàng = Đang giao hàng (shipping)
     */
    public function updated(Production $production): void
    {
        // Chỉ xử lý khi status thay đổi
        if ($production->isDirty('status')) {
            Log::info('Production status updated', [
                'production_id' => $production->id,
                'order_id' => $production->order_id,
                'old_status' => $production->getOriginal('status'),
                'new_status' => $production->status
            ]);
            
            $order = $production->order;
            if (!$order) {
                return;
            }
            
            // Đồng bộ trạng thái order theo production status
            switch ($production->status) {
                case 'pending':
                    // Chưa xử lý = Mới đặt
                    if ($order->confirm !== 'pending') {
                        $order->update(['confirm' => 'pending']);
                        Log::info('Order set to pending due to production pending', [
                            'order_id' => $order->id,
                            'production_id' => $production->id
                        ]);
                    }
                    break;
                    
                case 'processing':
                    // Đang xử lý = Đang xử lý (confirm = confirm)
                    if ($order->confirm !== 'confirm') {
                        $order->update(['confirm' => 'confirm']);
                        Log::info('Order confirmed due to production processing', [
                            'order_id' => $order->id,
                            'production_id' => $production->id
                        ]);
                    }
                    break;
                    
                case 'completed':
                    // Đã hoàn thành = Đã hoàn thành
                    // Cập nhật confirm nếu chưa confirm
                    if ($order->confirm !== 'confirm') {
                        $order->update(['confirm' => 'confirm']);
                        Log::info('Order confirmed due to production completion', [
                            'order_id' => $order->id,
                            'production_id' => $production->id
                        ]);
                    }
                    
                    // Nếu có tracking_code thì set delivery = shipping, nếu không thì giữ nguyên pending
                    if ($order->tracking_code && $order->delivery === 'pending') {
                        $order->update(['delivery' => 'shipping']);
                        Log::info('Order delivery set to shipping due to production completion with tracking code', [
                            'order_id' => $order->id,
                            'production_id' => $production->id,
                            'tracking_code' => $order->tracking_code
                        ]);
                    }
                    break;
                    
                case 'shipping':
                    // Đang giao hàng = Đang giao hàng (confirm = confirm)
                    if ($order->confirm !== 'confirm') {
                        $order->update(['confirm' => 'confirm']);
                        Log::info('Order confirmed due to production shipping', [
                            'order_id' => $order->id,
                            'production_id' => $production->id
                        ]);
                    }
                    break;
                    
                case 'cancelled':
                    // Đã hủy = Đã hủy
                    if ($order->confirm !== 'cancle') {
                        $order->update(['confirm' => 'cancle']);
                        Log::info('Order cancelled due to production cancellation', [
                            'order_id' => $order->id,
                            'production_id' => $production->id
                        ]);
                    }
                    break;
            }
        }
    }
}
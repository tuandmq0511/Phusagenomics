<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\ProductionSyncService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductionSyncController extends Controller
{
    protected $syncService;

    public function __construct(ProductionSyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    /**
     * Hiển thị trang quản lý đồng bộ
     */
    public function index()
    {
        $this->authorize('modules', 'production.index');
        $syncStats = $this->syncService->getCachedSyncStats();
        $missingOrders = $this->syncService->getMissingOrders(20);

        return view('backend.production.sync', compact('syncStats', 'missingOrders'));
    }

    /**
     * API: Lấy thống kê đồng bộ
     */
    public function getStats(): JsonResponse
    {
        $this->authorize('modules', 'production.index');
        $stats = $this->syncService->checkSyncStatus();
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * API: Lấy danh sách đơn hàng thiếu production
     */
    public function getMissingOrders(Request $request): JsonResponse
    {
        $this->authorize('modules', 'production.index');
        $limit = $request->get('limit', 10);
        $missingOrders = $this->syncService->getMissingOrders($limit);
        
        return response()->json([
            'success' => true,
            'data' => $missingOrders
        ]);
    }

    /**
     * API: Đồng bộ một đơn hàng cụ thể
     */
    public function syncOrder(Request $request): JsonResponse
    {
        $this->authorize('modules', 'production.index');
        $request->validate([
            'order_id' => 'required|integer|exists:orders,id'
        ]);

        $result = $this->syncService->syncOrder($request->order_id);
        
        // Xóa cache sau khi đồng bộ
        $this->syncService->clearSyncStatsCache();
        
        return response()->json($result);
    }

    /**
     * API: Đồng bộ tất cả đơn hàng thiếu
     */
    public function syncAll(): JsonResponse
    {
        $this->authorize('modules', 'production.index');
        $result = $this->syncService->syncAllMissingOrders();
        
        // Xóa cache sau khi đồng bộ
        $this->syncService->clearSyncStatsCache();
        
        return response()->json($result);
    }

    /**
     * API: Làm mới thống kê
     */
    public function refreshStats(): JsonResponse
    {
        $this->authorize('modules', 'production.index');
        $this->syncService->clearSyncStatsCache();
        $stats = $this->syncService->checkSyncStatus();
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}
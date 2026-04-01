<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Helpers\OrderHelper;
use Illuminate\Support\Facades\DB;

class CheckOrderStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:check-status {--fix : Fix inconsistent order data}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kiểm tra và thống kê trạng thái hiển thị của các đơn hàng';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Đang kiểm tra trạng thái đơn hàng...');
        $this->newLine();

        // Lấy tất cả đơn hàng
        $orders = Order::with('productions')->get();
        
        $stats = [
            'total' => $orders->count(),
            'new' => 0,
            'awaiting_payment' => 0,
            'processing' => 0,
            'completed' => 0,
            'shipping' => 0,
            'cancelled' => 0,
        ];
        
        $statusByMethod = [
            'online' => [],
            'debt' => [],
            'accumulated_fund' => [],
            'promotional_account' => [],
            'other' => [],
        ];

        $inconsistentOrders = [];

        foreach ($orders as $order) {
            $statusInfo = OrderHelper::getOrderStatus($order, 'backend');
            $status = $statusInfo['status'];
            $statusText = $statusInfo['text'];
            
            // Đếm theo trạng thái
            if (isset($stats[$status])) {
                $stats[$status]++;
            }
            
            // Phân loại theo phương thức thanh toán
            $method = $order->method ?? 'other';
            if (!isset($statusByMethod[$method])) {
                $statusByMethod[$method] = [];
            }
            if (!isset($statusByMethod[$method][$statusText])) {
                $statusByMethod[$method][$statusText] = 0;
            }
            $statusByMethod[$method][$statusText]++;
            
            // Kiểm tra các trường hợp không nhất quán
            if ($order->confirm === 'pending') {
                // Đơn hàng online đã thanh toán nhưng vẫn pending
                if ($order->method === 'online' && $order->payment === 'paid') {
                    $inconsistentOrders[] = [
                        'id' => $order->id,
                        'code' => $order->code,
                        'issue' => 'Đơn hàng online đã thanh toán nhưng confirm vẫn là pending (nên là confirm)',
                        'current' => "confirm={$order->confirm}, payment={$order->payment}",
                        'suggested' => "confirm=confirm"
                    ];
                }
                
                // Đơn hàng accumulated_fund hoặc promotional_account đã paid nhưng vẫn pending
                if (in_array($order->method, ['accumulated_fund', 'promotional_account']) && $order->payment === 'paid') {
                    $inconsistentOrders[] = [
                        'id' => $order->id,
                        'code' => $order->code,
                        'issue' => "Đơn hàng {$order->method} đã thanh toán nhưng confirm vẫn là pending",
                        'current' => "confirm={$order->confirm}, payment={$order->payment}",
                        'suggested' => "confirm=confirm"
                    ];
                }
            }
        }

        // Hiển thị thống kê tổng quan
        $this->info('📊 THỐNG KÊ TỔNG QUAN:');
        $this->table(
            ['Trạng thái', 'Số lượng', 'Tỷ lệ'],
            [
                ['Tổng đơn hàng', $stats['total'], '100%'],
                ['Mới đặt', $stats['new'], $this->percentage($stats['new'], $stats['total'])],
                ['Chờ thanh toán', $stats['awaiting_payment'], $this->percentage($stats['awaiting_payment'], $stats['total'])],
                ['Đang xử lý', $stats['processing'], $this->percentage($stats['processing'], $stats['total'])],
                ['Đã hoàn thành', $stats['completed'], $this->percentage($stats['completed'], $stats['total'])],
                ['Đang giao hàng', $stats['shipping'], $this->percentage($stats['shipping'], $stats['total'])],
                ['Đã hủy', $stats['cancelled'], $this->percentage($stats['cancelled'], $stats['total'])],
            ]
        );
        
        $this->newLine();
        
        // Hiển thị thống kê theo phương thức thanh toán
        $this->info('💳 THỐNG KÊ THEO PHƯƠNG THỨC THANH TOÁN:');
        
        foreach ($statusByMethod as $method => $statuses) {
            if (empty($statuses)) continue;
            
            $methodName = $this->getMethodName($method);
            $this->newLine();
            $this->line("  <fg=cyan>▶ {$methodName}:</>");
            
            $tableData = [];
            foreach ($statuses as $statusText => $count) {
                $tableData[] = ['    ' . $statusText, $count];
            }
            
            $this->table(['Trạng thái', 'Số lượng'], $tableData);
        }

        // Hiển thị các đơn hàng không nhất quán
        if (!empty($inconsistentOrders)) {
            $this->newLine();
            $this->warn('⚠️  PHÁT HIỆN ' . count($inconsistentOrders) . ' ĐƠN HÀNG CÓ DỮ LIỆU KHÔNG NHẤT QUÁN:');
            
            $tableData = [];
            foreach ($inconsistentOrders as $item) {
                $tableData[] = [
                    $item['id'],
                    $item['code'],
                    $item['issue'],
                    $item['current'],
                    $item['suggested']
                ];
            }
            
            $this->table(
                ['ID', 'Mã ĐH', 'Vấn đề', 'Hiện tại', 'Đề xuất'],
                $tableData
            );
            
            // Nếu có flag --fix, tự động sửa
            if ($this->option('fix')) {
                if ($this->confirm('Bạn có muốn tự động sửa các đơn hàng không nhất quán này?')) {
                    $this->fixInconsistentOrders($inconsistentOrders);
                }
            } else {
                $this->newLine();
                $this->info('💡 Để tự động sửa các đơn hàng này, chạy lệnh với flag --fix:');
                $this->line('   <fg=yellow>php artisan orders:check-status --fix</>');
            }
        } else {
            $this->newLine();
            $this->info('✅ Tất cả đơn hàng đều có dữ liệu nhất quán!');
        }
        
        $this->newLine();
        $this->info('✨ Hoàn thành kiểm tra!');
        
        return 0;
    }
    
    /**
     * Tính phần trăm
     */
    private function percentage($count, $total)
    {
        if ($total == 0) return '0%';
        return round(($count / $total) * 100, 1) . '%';
    }
    
    /**
     * Lấy tên phương thức thanh toán
     */
    private function getMethodName($method)
    {
        $names = [
            'online' => 'Thanh toán trực tuyến',
            'debt' => 'Công nợ',
            'accumulated_fund' => 'Quỹ tích lũy',
            'promotional_account' => 'TK khuyến mãi',
            'cash' => 'Tiền mặt',
            'transfer' => 'Chuyển khoản',
            'wallet' => 'Quỹ tích lũy',
            'other' => 'Khác'
        ];
        
        return $names[$method] ?? $method;
    }
    
    /**
     * Sửa các đơn hàng không nhất quán
     */
    private function fixInconsistentOrders($inconsistentOrders)
    {
        $this->info('🔧 Đang sửa các đơn hàng không nhất quán...');
        
        DB::beginTransaction();
        try {
            $fixed = 0;
            
            foreach ($inconsistentOrders as $item) {
                $order = Order::find($item['id']);
                if (!$order) continue;
                
                // Sửa: Đơn hàng đã thanh toán nhưng vẫn pending -> đổi sang confirm
                if ($order->payment === 'paid' && $order->confirm === 'pending') {
                    $order->confirm = 'confirm';
                    $order->save();
                    
                    $this->line("  ✓ Đã sửa đơn hàng #{$order->code}: confirm = confirm");
                    $fixed++;
                }
            }
            
            DB::commit();
            
            $this->newLine();
            $this->info("✅ Đã sửa thành công {$fixed} đơn hàng!");
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('❌ Có lỗi xảy ra khi sửa đơn hàng: ' . $e->getMessage());
        }
    }
}


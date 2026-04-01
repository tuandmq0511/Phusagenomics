<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
        
        // Chạy command hủy đơn hàng chưa thanh toán mỗi 5 phút
        // Chỉ chạy trong giờ hành chính (8h-17h)
        $schedule->command('bookings:cancel-unpaid')
            ->everyFiveMinutes()
            ->between('08:00', '17:00')
            ->weekdays() // Chỉ chạy từ thứ 2 đến thứ 6
            ->withoutOverlapping()
            ->runInBackground();

        // Cộng tiền hàng tháng cho đối tác theo cấu hình admin
        $schedule->command('partner:monthly-credit')
            ->monthlyOn(\App\Models\PartnerCreditSetting::getCreditDay(), \App\Models\PartnerCreditSetting::getCreditTime())
            ->withoutOverlapping()
            ->runInBackground();

        // Dọn dẹp tin nhắn chat cũ (>6 tháng) mỗi tuần vào Chủ nhật lúc 2h sáng
        $schedule->command('chat:clean', ['--days' => 180])
            ->weekly()
            ->sundays()
            ->at('02:00')
            ->withoutOverlapping()
            ->runInBackground();
            
        // Dọn dẹp pending registrations đã hết hạn mỗi giờ
        $schedule->call(function () {
            \App\Models\PendingRegistration::cleanupExpired();
        })->hourly();
        
        // Kiểm tra đơn hàng quá hạn xử lý mỗi giờ (deadline từ sản phẩm)
        $schedule->command('orders:check-overdue')
            ->hourly()
            ->withoutOverlapping()
            ->runInBackground();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BookingSlot;
use App\Mail\BookingCancelledMail;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CancelUnpaidBookings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bookings:cancel-unpaid';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hủy các đơn hàng chưa thanh toán sau 30 phút trong giờ hành chính (8h-17h)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Bắt đầu kiểm tra và hủy đơn hàng chưa thanh toán...');

        // Kiểm tra xem có trong giờ hành chính không (8h-17h)
        $currentTime = Carbon::now();
        $currentHour = $currentTime->hour;
        
        if ($currentHour < 8 || $currentHour >= 17) {
            $this->info('Không trong giờ hành chính (8h-17h). Bỏ qua.');
            return 0;
        }

        // Tìm các booking group có trạng thái 'pending' và tạo sau 30 phút
        $thirtyMinutesAgo = Carbon::now()->subMinutes(30);
        
        $unpaidBookings = BookingSlot::where('status', 'pending')
            ->where('created_at', '<=', $thirtyMinutesAgo)
            ->with(['device', 'lab.location', 'timeSlot'])
            ->get()
            ->groupBy('booking_group');

        if ($unpaidBookings->isEmpty()) {
            $this->info('Không có đơn hàng nào cần hủy.');
            return 0;
        }

        $cancelledCount = 0;
        $emailCount = 0;

        foreach ($unpaidBookings as $bookingGroup => $bookingSlots) {
            try {
                // Cập nhật trạng thái thành 'cancelled'
                BookingSlot::where('booking_group', $bookingGroup)
                    ->update([
                        'status' => 'cancelled',
                        'updated_at' => Carbon::now()
                    ]);

                $cancelledCount++;

                // Gửi email thông báo hủy
                $firstBooking = $bookingSlots->first();
                if ($firstBooking && $firstBooking->email) {
                    try {
                        Mail::to($firstBooking->email)
                            ->send(new BookingCancelledMail($bookingSlots));
                        
                        $emailCount++;
                        $this->info("Đã gửi email hủy cho booking group: {$bookingGroup}");
                        
                    } catch (\Exception $e) {
                        Log::error("Lỗi gửi email hủy booking {$bookingGroup}: " . $e->getMessage());
                        $this->error("Lỗi gửi email cho booking group: {$bookingGroup}");
                    }
                }

                $this->info("Đã hủy booking group: {$bookingGroup}");

            } catch (\Exception $e) {
                Log::error("Lỗi hủy booking group {$bookingGroup}: " . $e->getMessage());
                $this->error("Lỗi hủy booking group: {$bookingGroup}");
            }
        }

        $this->info("Hoàn thành! Đã hủy {$cancelledCount} booking group, gửi {$emailCount} email thông báo.");
        
        return 0;
    }
}

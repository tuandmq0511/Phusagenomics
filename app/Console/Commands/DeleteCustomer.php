<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class DeleteCustomer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:customer {email} {--force : Xóa vĩnh viễn khỏi database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Xóa tài khoản khách hàng theo email (soft delete hoặc force delete)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        $force = $this->option('force');
        
        if (empty($email)) {
            $this->error('Vui lòng nhập email để xóa!');
            $this->info('Cách sử dụng: php artisan delete:customer email@example.com [--force]');
            return 1;
        }
        
        $this->info("🔍 Đang tìm tài khoản với email: {$email}");
        $this->newLine();
        
        // Tìm customer (bao gồm cả đã xóa)
        $customer = Customer::withTrashed()->where('email', $email)->first();
        
        if (!$customer) {
            $this->error("❌ Không tìm thấy tài khoản với email: {$email}");
            return 1;
        }
        
        // Hiển thị thông tin tài khoản
        $this->info("═══════════════════════════════════════════════════════");
        $this->info("📋 THÔNG TIN TÀI KHOẢN:");
        $this->info("═══════════════════════════════════════════════════════");
        $this->line("   ID: {$customer->id}");
        $this->line("   Tên: {$customer->name}");
        $this->line("   Email: {$customer->email}");
        $this->line("   Số điện thoại: " . ($customer->phone ?? 'N/A'));
        $this->line("   Ngày tạo: {$customer->created_at}");
        
        if ($customer->trashed()) {
            $this->warn("   ⚠️  TRẠNG THÁI: Đã bị xóa (Soft Delete)");
            $this->line("   Ngày xóa: {$customer->deleted_at}");
        } else {
            $this->info("   ✅ TRẠNG THÁI: Đang hoạt động");
        }
        
        $this->newLine();
        
        // Kiểm tra dữ liệu liên quan
        $this->info("🔍 Đang kiểm tra dữ liệu liên quan...");
        
        try {
            $ordersCount = DB::table('orders')->where('customer_id', $customer->id)->count();
            $this->info("   📦 Đơn hàng: {$ordersCount}");
        } catch (\Exception $e) {
            $this->warn("   📦 Đơn hàng: Không thể kiểm tra");
        }
        
        try {
            $cartCount = DB::table('carts')->where('customer_id', $customer->id)->count();
            $this->info("   🛒 Giỏ hàng: {$cartCount}");
        } catch (\Exception $e) {
            // Bảng carts có thể không tồn tại
        }
        
        try {
            $tokenWallet = DB::table('token_wallets')->where('customer_id', $customer->id)->whereNull('deleted_at')->first();
            $this->info("   💰 Ví token: " . ($tokenWallet ? 'Có' : 'Không'));
        } catch (\Exception $e) {
            $this->warn("   💰 Ví token: Không thể kiểm tra");
        }
        
        try {
            $tokenTransactions = DB::table('token_transactions')->where('customer_id', $customer->id)->count();
            $this->info("   💸 Giao dịch token: {$tokenTransactions}");
        } catch (\Exception $e) {
            $this->warn("   💸 Giao dịch token: Không thể kiểm tra");
        }
        
        try {
            $bookingSlots = DB::table('booking_slots')->where('email', $customer->email)->count();
            $this->info("   📅 Booking slots: {$bookingSlots}");
        } catch (\Exception $e) {
            $this->warn("   📅 Booking slots: Không thể kiểm tra");
        }
        
        try {
            $pendingRegistrations = DB::table('pending_registrations')->where('email', $customer->email)->count();
            $this->info("   📝 Pending registrations: {$pendingRegistrations}");
        } catch (\Exception $e) {
            $this->warn("   📝 Pending registrations: Không thể kiểm tra");
        }
        
        $this->newLine();
        
        // Xác nhận xóa
        if ($force) {
            $this->warn("⚠️  CẢNH BÁO: Bạn đang xóa VĨNH VIỄN tài khoản này!");
            $this->warn("   → Tất cả dữ liệu liên quan sẽ bị xóa hoặc mất liên kết");
            
            if (!$this->confirm('Bạn có chắc chắn muốn xóa VĨNH VIỄN tài khoản này?', false)) {
                $this->info('Đã hủy thao tác xóa.');
                return 0;
            }
        } else {
            $this->info("ℹ️  Bạn sẽ thực hiện SOFT DELETE (tài khoản vẫn còn trong database)");
            
            if (!$this->confirm('Bạn có chắc chắn muốn xóa tài khoản này?', true)) {
                $this->info('Đã hủy thao tác xóa.');
                return 0;
            }
        }
        
        $this->newLine();
        $this->info("🗑️  Đang xóa tài khoản...");
        
        DB::beginTransaction();
        try {
            if ($force) {
                // Xóa vĩnh viễn
                // Xóa các bản ghi liên quan trước
                try {
                    DB::table('customer_user_catalogue')->where('customer_id', $customer->id)->delete();
                } catch (\Exception $e) {}
                
                try {
                    DB::table('customer_distribution')->where('customer_id', $customer->id)->delete();
                } catch (\Exception $e) {}
                
                try {
                    DB::table('customer_product_catalogue')->where('customer_id', $customer->id)->delete();
                } catch (\Exception $e) {}
                
                // Xóa token wallet và transactions
                try {
                    $tokenWallet = DB::table('token_wallets')->where('customer_id', $customer->id)->whereNull('deleted_at')->first();
                    if ($tokenWallet) {
                        DB::table('token_transactions')->where('customer_id', $customer->id)->delete();
                        DB::table('token_wallets')->where('customer_id', $customer->id)->delete();
                    }
                } catch (\Exception $e) {}
                
                // Xóa pending registrations
                try {
                    DB::table('pending_registrations')->where('email', $customer->email)->delete();
                } catch (\Exception $e) {}
                
                // Xóa customer
                $customer->forceDelete();
                
                $this->info("✅ Đã xóa VĨNH VIỄN tài khoản khỏi database");
                $this->info("   → Email '{$email}' có thể được sử dụng để đăng ký lại");
            } else {
                // Soft delete
                $customer->delete();
                
                $this->info("✅ Đã xóa tài khoản (Soft Delete)");
                $this->warn("   → Email '{$email}' vẫn không thể đăng ký lại (cần xóa vĩnh viễn)");
            }
            
            DB::commit();
            
            $this->newLine();
            $this->info("═══════════════════════════════════════════════════════");
            $this->info("✅ HOÀN TẤT!");
            $this->info("═══════════════════════════════════════════════════════");
            
            return 0;
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ Lỗi khi xóa tài khoản: " . $e->getMessage());
            $this->error("   → Đã rollback transaction");
            return 1;
        }
    }
}

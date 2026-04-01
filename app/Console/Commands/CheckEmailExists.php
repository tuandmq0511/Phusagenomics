<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class CheckEmailExists extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:email {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kiểm tra email có tồn tại trong database (bao gồm cả bản ghi đã xóa)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        
        if (empty($email)) {
            $this->error('Vui lòng nhập email để kiểm tra!');
            $this->info('Cách sử dụng: php artisan check:email your-email@example.com');
            return 1;
        }
        
        $this->info("🔍 Đang kiểm tra email: {$email}");
        $this->newLine();
        
        // Kiểm tra trong bảng customers (bao gồm cả soft deleted)
        $allCustomers = DB::table('customers')
            ->where('email', $email)
            ->get();
        
        // Kiểm tra với Eloquent (chỉ bản ghi chưa xóa)
        $activeCustomer = Customer::where('email', $email)->first();
        
        // Kiểm tra với withTrashed (bao gồm cả soft deleted)
        $customerWithTrashed = Customer::withTrashed()->where('email', $email)->first();
        
        $this->info("═══════════════════════════════════════════════════════");
        $this->info("📊 KẾT QUẢ KIỂM TRA");
        $this->info("═══════════════════════════════════════════════════════");
        $this->newLine();
        
        if ($allCustomers->isEmpty()) {
            $this->info("✅ Email '{$email}' KHÔNG tồn tại trong database");
            $this->info("   → Bạn có thể đăng ký với email này!");
            return 0;
        }
        
        $this->warn("⚠️  Email '{$email}' ĐÃ TỒN TẠI trong database!");
        $this->newLine();
        
        // Hiển thị chi tiết từng bản ghi
        foreach ($allCustomers as $index => $customer) {
            $this->info("📌 Bản ghi #" . ($index + 1) . ":");
            $this->line("   ID: {$customer->id}");
            $this->line("   Tên: {$customer->name}");
            $this->line("   Email: {$customer->email}");
            $this->line("   Số điện thoại: " . ($customer->phone ?? 'N/A'));
            $this->line("   Ngày tạo: {$customer->created_at}");
            
            // Kiểm tra trạng thái
            if ($customer->deleted_at) {
                $this->error("   ⚠️  TRẠNG THÁI: ĐÃ BỊ XÓA (Soft Delete)");
                $this->line("   Ngày xóa: {$customer->deleted_at}");
                $this->line("   → Email này đã bị xóa, nhưng vẫn còn trong database");
            } else {
                $this->info("   ✅ TRẠNG THÁI: ĐANG HOẠT ĐỘNG");
                if ($customer->email_verified_at) {
                    $this->info("   ✅ Email đã được xác nhận: {$customer->email_verified_at}");
                } else {
                    $this->warn("   ⚠️  Email CHƯA được xác nhận");
                }
            }
            
            $this->newLine();
        }
        
        // Tóm tắt
        $this->info("═══════════════════════════════════════════════════════");
        $this->info("📋 TÓM TẮT:");
        
        if ($activeCustomer) {
            $this->error("   ❌ Có tài khoản ĐANG HOẠT ĐỘNG với email này");
            $this->info("      → Bạn KHÔNG THỂ đăng ký với email này");
        } else {
            $this->warn("   ⚠️  Không có tài khoản đang hoạt động");
        }
        
        if ($customerWithTrashed && $customerWithTrashed->trashed()) {
            $this->warn("   ⚠️  Có tài khoản ĐÃ BỊ XÓA (soft delete)");
            $this->info("      → Bạn có thể khôi phục hoặc xóa vĩnh viễn để đăng ký lại");
        }
        
        $this->newLine();
        
        // Gợi ý
        if ($activeCustomer) {
            $this->info("💡 GỢI Ý:");
            $this->line("   - Nếu đây là email của bạn, hãy đăng nhập thay vì đăng ký");
            $this->line("   - Nếu bạn quên mật khẩu, hãy sử dụng chức năng 'Quên mật khẩu'");
        } elseif ($customerWithTrashed && $customerWithTrashed->trashed()) {
            $this->info("💡 GỢI Ý:");
            $this->line("   - Xóa vĩnh viễn bản ghi đã soft delete để có thể đăng ký lại");
            $this->line("   - Hoặc khôi phục tài khoản nếu đó là tài khoản của bạn");
        }
        
        return 0;
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Cập nhật mã khách hàng hiện tại từ timestamp sang format 5 chữ số
        $customers = DB::table('customers')
            ->where('code', 'REGEXP', '^[0-9]{10,}$') // Tìm các mã là timestamp (10+ chữ số)
            ->orderBy('id')
            ->get();

        $counter = 1;
        foreach ($customers as $customer) {
            $newCode = str_pad($counter, 5, '0', STR_PAD_LEFT);
            
            // Kiểm tra xem mã mới đã tồn tại chưa
            while (DB::table('customers')->where('code', $newCode)->exists()) {
                $counter++;
                $newCode = str_pad($counter, 5, '0', STR_PAD_LEFT);
            }
            
            // Cập nhật mã khách hàng
            DB::table('customers')
                ->where('id', $customer->id)
                ->update(['code' => $newCode]);
            
            $counter++;
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Không thể reverse vì không biết timestamp gốc
        // Để trống hoặc có thể tạo lại timestamp nếu cần
    }
};

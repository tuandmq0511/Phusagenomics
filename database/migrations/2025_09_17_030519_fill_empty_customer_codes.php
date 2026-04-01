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
        // Tìm mã khách hàng cao nhất hiện tại (format 5 chữ số)
        $maxCode = DB::table('customers')
            ->where('code', 'REGEXP', '^[0-9]{5}$')
            ->max('code');
        
        $counter = $maxCode ? (int)$maxCode + 1 : 1;
        
        // Cập nhật các khách hàng có mã rỗng hoặc không đúng format
        $customers = DB::table('customers')
            ->where(function($query) {
                $query->whereNull('code')
                      ->orWhere('code', '')
                      ->orWhere('code', 'REGEXP', '^[^0-9]') // Không bắt đầu bằng số
                      ->orWhere('code', 'REGEXP', '^[0-9]{1,4}$') // Ít hơn 5 chữ số
                      ->orWhere('code', 'REGEXP', '^[0-9]{6,}$'); // Nhiều hơn 5 chữ số
            })
            ->orderBy('id')
            ->get();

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
        // Không thể reverse vì không biết giá trị gốc
    }
};

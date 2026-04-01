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
        // Cập nhật tất cả mã khách hàng để chúng theo ID
        $customers = DB::table('customers')
            ->orderBy('id')
            ->get();

        foreach ($customers as $customer) {
            $newCode = str_pad($customer->id, 5, '0', STR_PAD_LEFT);
            
            // Cập nhật mã khách hàng theo ID
            DB::table('customers')
                ->where('id', $customer->id)
                ->update(['code' => $newCode]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Không thể reverse vì không biết mã gốc
    }
};

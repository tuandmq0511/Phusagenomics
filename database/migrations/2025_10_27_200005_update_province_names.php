<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('provinces')) {
            return;
        }
        
        // Cập nhật tên đầy đủ cho các thành phố
        DB::table('provinces')
            ->where('code', '92')
            ->update(['name' => 'Thành phố Cần Thơ']);
            
        DB::table('provinces')
            ->where('code', '48')
            ->update(['name' => 'Thành phố Đà Nẵng']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Khôi phục tên cũ
        DB::table('provinces')
            ->where('code', '92')
            ->update(['name' => 'Cần Thơ']);
            
        DB::table('provinces')
            ->where('code', '48')
            ->update(['name' => 'Đà Nẵng']);
    }
};


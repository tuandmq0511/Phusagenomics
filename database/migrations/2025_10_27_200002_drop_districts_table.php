<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Xóa bảng districts vì không còn sử dụng theo cấu trúc mới
        Schema::dropIfExists('districts');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Khôi phục bảng districts nếu cần rollback
        Schema::create('districts', function (Blueprint $table) {
            $table->string('code', 10)->primary();
            $table->string('name', 255);
            $table->string('province_code', 10)->nullable();
            
            // Không cần timestamps vì bảng gốc không có
        });
    }
};


<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tạo UUID cho các product variants chưa có UUID
        $variants = DB::table('product_variants')
            ->whereNull('uuid')
            ->orWhere('uuid', '')
            ->get();
        
        foreach ($variants as $variant) {
            DB::table('product_variants')
                ->where('id', $variant->id)
                ->update(['uuid' => Str::uuid()->toString()]);
        }
        
        // Đảm bảo cột uuid không nullable
        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('uuid', 36)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Không cần rollback - UUID là dữ liệu quan trọng
    }
};


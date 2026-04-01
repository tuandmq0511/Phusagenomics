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
        Schema::table('customers', function (Blueprint $table) {
            // Di chuyển dữ liệu từ organization sang vat_company nếu organization có dữ liệu và vat_company trống
            DB::statement("UPDATE customers SET vat_company = organization WHERE organization IS NOT NULL AND organization != '' AND (vat_company IS NULL OR vat_company = '')");
            
            // Xóa cột organization
            $table->dropColumn('organization');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Khôi phục cột organization
            $table->string('organization')->nullable()->after('district');
        });
    }
};

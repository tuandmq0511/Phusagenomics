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
        Schema::table('orders', function (Blueprint $table) {
            // Kiểm tra xem cột đã tồn tại chưa
            if (!Schema::hasColumn('orders', 'customer_type')) {
                $table->enum('customer_type', ['personal', 'company', 'university', 'research_institute'])
                    ->default('personal')
                    ->after('customer_id')
                    ->comment('Loại khách hàng: personal, company, university, research_institute');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'customer_type')) {
                $table->dropColumn('customer_type');
            }
        });
    }
};

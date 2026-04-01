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
        Schema::table('email_change_requests', function (Blueprint $table) {
            // Kiểm tra và thêm cột email_verified nếu chưa tồn tại
            if (!Schema::hasColumn('email_change_requests', 'email_verified')) {
                $table->boolean('email_verified')->default(false)->after('verified_at');
            }
            
            // Kiểm tra và thêm cột email_verified_at nếu chưa tồn tại
            if (!Schema::hasColumn('email_change_requests', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('verified_at');
            }
        });
        
        // Thêm composite index nếu chưa tồn tại (sau khi đảm bảo các cột đã có)
        try {
            Schema::table('email_change_requests', function (Blueprint $table) {
                $table->index(['customer_id', 'email_verified'], 'email_change_requests_customer_email_verified_index');
            });
        } catch (\Exception $e) {
            // Index đã tồn tại, bỏ qua
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_change_requests', function (Blueprint $table) {
            // Xóa index trước khi xóa cột
            $table->dropIndex('email_change_requests_customer_email_verified_index');
            // Xóa các cột
            $table->dropColumn(['email_verified', 'email_verified_at']);
        });
    }
};

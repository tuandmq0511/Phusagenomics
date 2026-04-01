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
        if (!Schema::hasTable('productions')) {
            return;
        }
        
        Schema::table('productions', function (Blueprint $table) {
            // Thêm trường để lưu ID người xử lý (có thể là User hoặc Customer)
            $table->unsignedBigInteger('assigned_user_id')->nullable()->after('distribution_id')->comment('ID người được gán xử lý (users.id hoặc customers.id)');
            $table->string('assigned_user_type', 20)->nullable()->after('assigned_user_id')->comment('Loại người xử lý: user hoặc customer');
            // Thêm trường để lưu thời gian bắt đầu xử lý
            $table->timestamp('processing_started_at')->nullable()->after('assigned_user_type')->comment('Thời gian bắt đầu xử lý');
            
            // Thêm index để tối ưu query
            $table->index(['assigned_user_id', 'assigned_user_type']);
            $table->index('processing_started_at');
            $table->index(['status', 'processing_started_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('productions', function (Blueprint $table) {
            $table->dropIndex(['assigned_user_id', 'assigned_user_type']);
            $table->dropIndex(['processing_started_at']);
            $table->dropIndex(['status', 'processing_started_at']);
            $table->dropColumn(['assigned_user_id', 'assigned_user_type', 'processing_started_at']);
        });
    }
};

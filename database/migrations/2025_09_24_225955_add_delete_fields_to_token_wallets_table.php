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
        Schema::table('token_wallets', function (Blueprint $table) {
            $table->boolean('is_deleted')->default(false)->after('total_bonus');
            $table->unsignedBigInteger('deleted_by')->nullable()->after('is_deleted');
            $table->text('delete_reason')->nullable()->after('deleted_by');
            
            $table->foreign('deleted_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('token_wallets', function (Blueprint $table) {
            $table->dropForeign(['deleted_by']);
            $table->dropColumn(['is_deleted', 'deleted_by', 'delete_reason']);
        });
    }
};

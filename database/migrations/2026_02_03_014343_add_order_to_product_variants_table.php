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
        Schema::table('product_variants', function (Blueprint $table) {
            if (!Schema::hasColumn('product_variants', 'order')) {
                $table->integer('order')->default(0)->after('id');
            }
        });
        
        // Set order cho các variant hiện có dựa trên id để giữ thứ tự hiện tại
        DB::statement('UPDATE product_variants SET `order` = id WHERE `order` = 0');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('product_variants', 'order')) {
                $table->dropColumn('order');
            }
        });
    }
};

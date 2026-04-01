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
        // Thêm permission cho quản lý tin nhắn liên hệ
        $exists = DB::table('permissions')
            ->where('canonical', 'contact.index')
            ->exists();
        
        if (!$exists) {
            DB::table('permissions')->insert([
                'name' => 'Quản lý tin nhắn liên hệ',
                'canonical' => 'contact.index',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('permissions')
            ->where('canonical', 'contact.index')
            ->delete();
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        // Đã tồn tại cột google_maps_url, không cần thay đổi gì nữa
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        // Không cần rollback gì vì không thay đổi
    }
}; 
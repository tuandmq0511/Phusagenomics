<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        if (!Schema::hasTable('labs')) {
            return;
        }
        
        Schema::table('labs', function (Blueprint $table) {
            $table->string('staff_name')->nullable();
            $table->string('staff_phone')->nullable();
            $table->string('staff_email')->nullable();
        });
    }

    public function down()
    {
        Schema::table('labs', function (Blueprint $table) {
            $table->dropColumn(['staff_name', 'staff_phone', 'staff_email']);
        });
    }
}; 
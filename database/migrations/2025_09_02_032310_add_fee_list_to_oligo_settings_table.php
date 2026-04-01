<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('oligo_settings', 'fee_list')) {
            Schema::table('oligo_settings', function (Blueprint $table) {
                $table->json('fee_list')->nullable()->after('extras');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('oligo_settings', 'fee_list')) {
            Schema::table('oligo_settings', function (Blueprint $table) {
                $table->dropColumn('fee_list');
            });
        }
    }
};
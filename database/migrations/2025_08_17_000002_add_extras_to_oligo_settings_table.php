<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('oligo_settings', 'extras')) {
            Schema::table('oligo_settings', function (Blueprint $table) {
                $table->json('extras')->nullable()->after('items');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('oligo_settings', 'extras')) {
            Schema::table('oligo_settings', function (Blueprint $table) {
                $table->dropColumn('extras');
            });
        }
    }
};



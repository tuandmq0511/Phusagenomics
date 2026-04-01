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
        Schema::table('customers', function (Blueprint $table) {
            // Thêm các trường thông tin VAT
            $table->string('vat_company')->nullable()->after('description');
            $table->string('tax_id')->nullable()->after('vat_company');
            $table->text('tax_address')->nullable()->after('tax_id');
            
            // Thêm các trường tỉnh/huyện
            $table->string('province')->nullable()->after('tax_address');
            $table->string('district')->nullable()->after('province');
            
            // Thêm trường organization (cơ quan, tổ chức)
            $table->string('organization')->nullable()->after('district');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn([
                'vat_company',
                'tax_id', 
                'tax_address',
                'province',
                'district',
                'organization'
            ]);
        });
    }
};

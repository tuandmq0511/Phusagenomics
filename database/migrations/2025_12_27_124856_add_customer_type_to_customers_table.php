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
            // Thêm field customer_type với các giá trị: 
            // 'personal' = Cá nhân
            // 'company' = Công ty
            // 'research_institute' = Viện nghiên cứu  
            // 'university' = Trường đại học
            $table->enum('customer_type', ['personal', 'company', 'research_institute', 'university'])
                  ->default('personal')
                  ->after('customer_catalogue_id')
                  ->comment('Loại khách hàng: personal, company, research_institute, university');
        });
        
        // Thêm field tương tự cho bảng pending_registrations nếu tồn tại
        if (Schema::hasTable('pending_registrations')) {
            Schema::table('pending_registrations', function (Blueprint $table) {
                if (!Schema::hasColumn('pending_registrations', 'customer_type')) {
                    $table->enum('customer_type', ['personal', 'company', 'research_institute', 'university'])
                          ->default('personal')
                          ->after('email')
                          ->comment('Loại khách hàng');
                }
                
                if (!Schema::hasColumn('pending_registrations', 'vat_company')) {
                    $table->string('vat_company')->nullable()->after('customer_type');
                }
                
                if (!Schema::hasColumn('pending_registrations', 'tax_id')) {
                    $table->string('tax_id')->nullable()->after('vat_company');
                }
                
                if (!Schema::hasColumn('pending_registrations', 'tax_address')) {
                    $table->text('tax_address')->nullable()->after('tax_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('customer_type');
        });
        
        if (Schema::hasTable('pending_registrations')) {
            Schema::table('pending_registrations', function (Blueprint $table) {
                if (Schema::hasColumn('pending_registrations', 'customer_type')) {
                    $table->dropColumn('customer_type');
                }
                if (Schema::hasColumn('pending_registrations', 'vat_company')) {
                    $table->dropColumn('vat_company');
                }
                if (Schema::hasColumn('pending_registrations', 'tax_id')) {
                    $table->dropColumn('tax_id');
                }
                if (Schema::hasColumn('pending_registrations', 'tax_address')) {
                    $table->dropColumn('tax_address');
                }
            });
        }
    }
};

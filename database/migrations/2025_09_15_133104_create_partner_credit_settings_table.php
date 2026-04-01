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
        Schema::create('partner_credit_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key')->unique()->comment('Tên cấu hình');
            $table->text('setting_value')->nullable()->comment('Giá trị cấu hình');
            $table->text('description')->nullable()->comment('Mô tả cấu hình');
            $table->string('setting_type')->default('string')->comment('Kiểu dữ liệu: string, number, boolean, json');
            $table->boolean('is_active')->default(true)->comment('Trạng thái hoạt động');
            $table->unsignedBigInteger('created_by')->nullable()->comment('Người tạo');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('Người cập nhật cuối');
            $table->timestamps();

            // Indexes
            $table->index('setting_key');
            $table->index('is_active');
            
            // Foreign keys
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });

        // Insert default settings
        DB::table('partner_credit_settings')->insert([
            [
                'setting_key' => 'partner_monthly_credit_amount',
                'setting_value' => '20000000',
                'description' => 'Số tiền cộng hàng tháng cho đối tác (VNĐ)',
                'setting_type' => 'number',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'setting_key' => 'partner_credit_enabled',
                'setting_value' => 'true',
                'description' => 'Bật/tắt chức năng cộng tiền tự động cho đối tác',
                'setting_type' => 'boolean',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'setting_key' => 'partner_credit_day',
                'setting_value' => '1',
                'description' => 'Ngày trong tháng để cộng tiền (1-31)',
                'setting_type' => 'number',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'setting_key' => 'partner_credit_time',
                'setting_value' => '09:00',
                'description' => 'Giờ cộng tiền (HH:MM)',
                'setting_type' => 'string',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_credit_settings');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // bảng này dùng để lưu các tỉnh/thành phố, ví dụ như Hà Nội, Đà Nẵng, TP.HCM.
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        // mỗi lab thuộc một địa điểm (location), ví dụ: Lab tại Hà Nội.
        Schema::create('labs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('location_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        });

        // mỗi phòng lab có 3 thiết bị (máy), ví dụ: Máy 1, Máy 2, Máy 3.
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('price');
            $table->foreignId('lab_id')->constrained()->onDelete('cascade');
            $table->string('status')->default('active');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // bảng đặt lịch tự do theo thời gian (start_time và end_time), không theo slot cố định.
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->foreignId('device_id')->constrained()->onDelete('cascade');
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])->default('pending');
            $table->timestamps();
        });

        // bảng này định nghĩa các khung giờ cố định, ví dụ: 08:00-09:30 là slot 1.
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('slot_index');
            $table->timestamps();
        });

        // bảng này dùng đặt theo slot đã định nghĩa, và rằng có giới hạn duy nhất 1 người/thiết bị/slot/ngày.
        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->foreignId('device_id')->constrained()->onDelete('cascade');
            $table->date('booking_date');
            
            $table->foreignId('time_slot_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['pending', 'confirmed', 'paid', 'cancelled'])->default('pending');
            $table->longText('qrcode')->nullable(); // Dùng kiểu longText cho mã QR
            
            $table->timestamps();

            $table->unique(['device_id', 'booking_date', 'time_slot_id']);
        });

        // bảng này dùng để lưu lịch sử thao tác của người dùng lên đặt chỗ, ví dụ như tạo, hủy, chỉnh sửa.
        Schema::create('booking_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_slot_id')->constrained()->onDelete('cascade');
            $table->string('action');
            $table->string('performed_by');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_logs');
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('time_slots');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('labs');
        Schema::dropIfExists('locations');
    }
};
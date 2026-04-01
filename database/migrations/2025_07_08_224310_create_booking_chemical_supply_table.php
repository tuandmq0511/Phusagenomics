<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('booking_chemical_supply', function (Blueprint $table) {
            $table->id();
            $table->string('booking_group');
            $table->unsignedBigInteger('chemical_supply_id');
            $table->integer('price_at_booking');
            $table->integer('quantity')->default(1);
            $table->timestamps();

            $table->foreign('chemical_supply_id')->references('id')->on('chemical_supplies')->onDelete('cascade');
            $table->index('booking_group');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('booking_chemical_supply');
    }
}; 
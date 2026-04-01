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
        Schema::create('oligo_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->text('sequence');
            $table->integer('length');
            $table->string('oligo_type', 50);
            $table->string('oligo_form', 20);
            $table->integer('unit_price');
            $table->integer('surcharge')->default(0);
            $table->integer('total_price');
            $table->string('purity', 10)->default('3+');
            $table->string('yield', 10);
            $table->string('tat', 10);
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('product_id')->references('id')->on('products')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('set null');

            // Indexes
            $table->index(['user_id', 'status']);
            $table->index(['order_id']);
            $table->index(['oligo_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oligo_sequences');
    }
};

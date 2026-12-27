<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->string('order_code', 16)->unique();
            $table->unsignedInteger('total_price');
            $table->enum('status', ['ready_pickup', 'completed', 'cancelled', 'expired'])
                ->default('ready_pickup')
                ->index();
            $table->dateTime('session_deadline_at');
            $table->dateTime('pickup_expires_at')->index();
            $table->boolean('is_extended')->default(false);
            $table->enum('payment_method', ['tunai', 'qris_lapak'])->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->enum('cancelled_by', ['buyer'])->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

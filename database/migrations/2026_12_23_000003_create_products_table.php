<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('name', 120);
            $table->enum('unit', ['250 gr', '500 gr', '1 kg']);
            $table->string('photo_path', 255)->nullable();
            $table->string('photo_2_path', 255)->nullable();
            $table->string('condition_note', 160);
            $table->text('description')->nullable();
            $table->unsignedInteger('original_price');
            $table->unsignedInteger('discount_price');
            $table->unsignedTinyInteger('discount_percent');
            $table->unsignedInteger('stock');
            $table->time('pickup_start');
            $table->time('pickup_deadline');
            $table->enum('status', ['available', 'sold_out', 'expired'])->default('available')->index();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

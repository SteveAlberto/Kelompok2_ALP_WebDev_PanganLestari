<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('store_name', 120);
            $table->string('address', 255);
            $table->string('district', 60)->index();
            $table->string('pickup_hours', 60)->default('08:00-19:00 WITA');
            $table->string('maps_url', 500)->nullable();
            $table->boolean('is_open')->default(true)->index();
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};

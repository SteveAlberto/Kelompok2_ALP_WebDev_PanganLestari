<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->date('available_date')->nullable()->after('stock');
            $table->boolean('manually_closed')->default(false)->after('status');
            $table->index(['status', 'available_date'], 'products_status_available_date_index');
        });

        $today = Carbon::today('Asia/Makassar')->toDateString();
        DB::table('products')
            ->whereNull('available_date')
            ->update(['available_date' => $today]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_status_available_date_index');
            $table->dropColumn(['available_date', 'manually_closed']);
        });
    }
};

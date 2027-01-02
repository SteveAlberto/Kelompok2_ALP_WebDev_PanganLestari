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

        $fallbackDate = Carbon::today('Asia/Makassar')->toDateString();
        DB::table('products')
            ->whereNull('available_date')
            ->select(['id', 'created_at'])
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($fallbackDate): void {
                foreach ($rows as $row) {
                    $date = $row->created_at
                        ? Carbon::parse($row->created_at)->timezone('Asia/Makassar')->toDateString()
                        : $fallbackDate;

                    DB::table('products')
                        ->where('id', $row->id)
                        ->update(['available_date' => $date]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_status_available_date_index');
            $table->dropColumn(['available_date', 'manually_closed']);
        });
    }
};

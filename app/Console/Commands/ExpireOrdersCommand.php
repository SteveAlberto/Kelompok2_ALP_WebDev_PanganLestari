<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpireOrdersCommand extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Kedaluwarsakan pesanan ready_pickup yang melewati batas waktu 60 menit dan kembalikan stok produk.';

    public function handle(OrderService $orderService): int
    {
        $expiredCount = $orderService->expireOverdueOrders();

        $this->info("Berhasil mengkedaluwarsakan {$expiredCount} pesanan.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\ProductService;
use Illuminate\Console\Command;

class ExpireProductsCommand extends Command
{
    protected $signature = 'products:expire';

    protected $description = 'Ubah status produk available yang melewati pickup_deadline menjadi expired.';

    public function handle(ProductService $productService): int
    {
        $expiredCount = $productService->expireOverdueProducts();

        $this->info("Berhasil menandai {$expiredCount} produk sebagai expired.");

        return self::SUCCESS;
    }
}

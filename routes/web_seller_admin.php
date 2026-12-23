<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


$getDummyStore = static function (): object {
    return (object) [
        'id' => 1,
        'slug' => 'daeng-rani',
        'store_name' => session('dummy_store_name', 'Lapak Daeng Rani'),
        'address' => session('dummy_store_address', 'Pasar Terong Blok B, Makassar'),
        'short_address' => 'Pasar Terong Blok B',
        'district' => session('dummy_store_district', 'Bontoala'),
        'phone' => '0812-3456-7890',
        'pickup_hours' => session('dummy_store_pickup_hours', 'Setiap hari, 08.00–19.00 WITA'),
        'maps_url' => session('dummy_store_maps_url', 'https://maps.google.com/?q=Pasar+Terong+Makassar'),
        'is_open' => (bool) session('dummy_store_is_open', true),
        'rating_avg' => 4.8,
        'rating_count' => 24,
    ];
};

$getDummyProducts = static function (): array {
    return [
        (object) [
            'id' => 1,
            'name' => 'Tomat Merah Lokal',
            'category_ids' => [2, 4],
            'category_names' => ['Tomat & Cabai', 'Buah'],
            'unit' => '1 kg',
            'condition_note' => 'Bentuk kurang mulus',
            'description' => 'Kulit kurang mulus tapi daging padat & segar. Cocok untuk sambal/tumis.',
            'original_price' => 14000,
            'discount_price' => 7500,
            'stock' => 4,
            'sold_today' => 3,
            'pickup_start' => '08:00',
            'pickup_deadline' => '11:00',
            'status' => 'available',
            'has_active_orders' => true,
            'photo_url' => 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?auto=format&fit=crop&w=400&q=80',
            'photo_2_url' => 'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?auto=format&fit=crop&w=400&q=80',
        ],
        (object) [
            'id' => 2,
            'name' => 'Cabai Rawit Merah',
            'category_ids' => [2],
            'category_names' => ['Tomat & Cabai'],
            'unit' => '500 gr',
            'condition_note' => 'Stok berlebih',
            'description' => 'Hasil panen melimpah pagi ini, pedas segar siap diolah.',
            'original_price' => 26000,
            'discount_price' => 16000,
            'stock' => 4,
            'sold_today' => 2,
            'pickup_start' => '11:00',
            'pickup_deadline' => '15:00',
            'status' => 'available',
            'has_active_orders' => false,
            'photo_url' => 'https://images.unsplash.com/photo-1588252303782-cb80119abd6d?auto=format&fit=crop&w=400&q=80',
            'photo_2_url' => null,
        ],
        (object) [
            'id' => 3,
            'name' => 'Bawang Merah',
            'category_ids' => [5],
            'category_names' => ['Bumbu & Rempah'],
            'unit' => '500 gr',
            'condition_note' => 'Ukuran campur',
            'description' => 'Bawang merah Enrekang ukuran kecil-sedang, aroma wangi.',
            'original_price' => 16000,
            'discount_price' => 10000,
            'stock' => 0,
            'sold_today' => 6,
            'pickup_start' => '08:00',
            'pickup_deadline' => '13:00',
            'status' => 'sold_out',
            'has_active_orders' => false,
            'photo_url' => 'https://images.unsplash.com/photo-1618512496248-a07fe83aa8cb?auto=format&fit=crop&w=400&q=80',
            'photo_2_url' => null,
        ],
    ];
};

Route::get('/lapak', function () use ($getDummyStore, $getDummyProducts) {
    $products = $getDummyProducts();

    return view('seller.dashboard', [
        'store' => $getDummyStore(),
        'products' => $products,
        'kpi' => (object) [
            'pending_orders' => 2,
            'saved_kg_week' => 18,
            'active_products' => count($products),
            'last_updated' => 'hari ini, 08.15 WITA',
        ],
    ]);
})->name('seller.dashboard');

Route::patch('/lapak/status', function (Request $request) {
    $isOpen = filter_var($request->input('is_open', true), FILTER_VALIDATE_BOOLEAN);
    session(['dummy_store_is_open' => $isOpen]);

    return back()->with('success', $isOpen
        ? 'Lapak dibuka! Pembeli kini dapat memesan stok bahan segar Anda.'
        : 'Lapak ditutup sementara. Stok Anda tidak akan muncul untuk pesanan baru.'
    );
})->name('seller.status.update');

Route::delete('/lapak/produk/{id}', function (int $id) {
    if ($id === 1) {
        return back()
            ->with('error_code', 'PRODUCT_HAS_ACTIVE_ORDERS')
            ->with('error', 'Produk tidak dapat dihapus karena masih memiliki pesanan aktif yang menunggu diambil pembeli.');
    }

    return back()->with('success', 'Stok bahan baku berhasil dihapus dari lapak.');
})->name('seller.products.destroy');

Route::get('/admin/reports', fn () => response('Stub: /admin/reports (Moderasi Laporan Admin — Jonathan)'))->name('admin.reports');

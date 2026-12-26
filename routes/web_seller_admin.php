<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Seller, Public Reviews & Admin Routes — MILIK JONATHAN (feat/fe-seller-admin)
|--------------------------------------------------------------------------
| Menggunakan dummy array lokal sebelum backend Steven merge ke develop.
| Hapus dummy & arahkan ke Controller Steven saat integrasi (Commit 6).
*/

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

$getDummyCategories = static function (): array {
    return [
        (object) ['id' => 1, 'name' => 'Sayuran Hijau'],
        (object) ['id' => 2, 'name' => 'Tomat & Cabai'],
        (object) ['id' => 3, 'name' => 'Umbi & Akar'],
        (object) ['id' => 4, 'name' => 'Buah'],
        (object) ['id' => 5, 'name' => 'Bumbu & Rempah'],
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

Route::get('/lapak/produk/tambah', function () use ($getDummyStore, $getDummyCategories) {
    return view('seller.product-form', [
        'store' => $getDummyStore(),
        'categories' => $getDummyCategories(),
        'pendingCount' => 2,
    ]);
})->name('seller.products.create');

Route::post('/lapak/produk', function (Request $request) {
    return redirect()
        ->route('seller.dashboard')
        ->with('success', 'Stok "' . ($request->input('name') ?: 'Bahan Baku') . '" berhasil ditayangkan di lapak.');
})->name('seller.products.store');

Route::get('/lapak/produk/{id}/edit', function (int $id) use ($getDummyStore, $getDummyProducts, $getDummyCategories) {
    $product = collect($getDummyProducts())->firstWhere('id', $id) ?? $getDummyProducts()[0];

    return view('seller.product-form', [
        'store' => $getDummyStore(),
        'categories' => $getDummyCategories(),
        'product' => $product,
        'pendingCount' => 2,
    ]);
})->name('seller.products.edit');

Route::patch('/lapak/produk/{id}', function (Request $request, int $id) {
    if ($request->boolean('quick_status_only')) {
        return back()->with('success', 'Status stok produk berhasil diperbarui menjadi Habis Terjual.');
    }

    return redirect()
        ->route('seller.dashboard')
        ->with('success', 'Perubahan stok bahan baku berhasil disimpan.');
})->name('seller.products.update');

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

Route::get('/lapak/verifikasi', function (Request $request) use ($getDummyStore) {
    $pendingOrders = [
        (object) [
            'order_code' => 'PL-7492',
            'buyer_name' => 'Rizky Saputra',
            'buyer_phone' => '0813-xxxx-4821',
            'items' => [
                (object) ['product_name' => 'Tomat Merah Lokal', 'unit' => '1 kg', 'quantity' => 2],
            ],
            'item_summary' => 'Tomat Merah Lokal (1 kg) × 2',
            'total_price' => 15000,
            'pickup_deadline_label' => '10.33 WITA',
            'is_extended' => true,
            'status' => 'pending',
        ],
        (object) [
            'order_code' => 'PL-7495',
            'buyer_name' => 'Siti Aminah',
            'buyer_phone' => '0821-xxxx-9104',
            'items' => [
                (object) ['product_name' => 'Cabai Rawit Merah', 'unit' => '500 gr', 'quantity' => 1],
            ],
            'item_summary' => 'Cabai Rawit 500 gr (×1 pak)',
            'total_price' => 16000,
            'pickup_deadline_label' => '11.45 WITA',
            'is_extended' => true,
            'status' => 'pending',
        ],
    ];

    $code = strtoupper(trim((string) $request->query('order_code', '')));
    $order = null;
    $lookupError = null;
    $lookupErrorMeta = null;

    if ($code === '') {
        $order = $pendingOrders[0];
        $code = $order->order_code;
    } else {
        $found = collect($pendingOrders)->first(fn ($o) => strtoupper($o->order_code) === $code);
        if ($found) {
            $order = $found;
        } elseif ($code === 'PL-7488') {
            $lookupError = 'ALREADY_VERIFIED';
            $lookupErrorMeta = (object) [
                'verified_at_label' => 'hari ini, 09.30 WITA',
                'payment_method_label' => 'Tunai',
            ];
        } elseif ($code === 'PL-7461') {
            $lookupError = 'ORDER_EXPIRED';
            $lookupErrorMeta = (object) [
                'buyer_name' => 'Budi Santoso',
                'item_summary' => 'Tomat Merah Lokal · 1 kg (×1 kg)',
            ];
        } elseif ($code === 'PL-7450') {
            $lookupError = 'ORDER_CANCELLED';
        } else {
            $lookupError = '404';
        }
    }

    return view('seller.verify', [
        'store' => $getDummyStore(),
        'order' => $order,
        'searchedCode' => $code,
        'lookupError' => $lookupError,
        'lookupErrorMeta' => $lookupErrorMeta,
        'pendingOrders' => $pendingOrders,
        'pendingCount' => count($pendingOrders),
    ]);
})->name('seller.verify');

Route::patch('/lapak/verifikasi/{order_code}', function (Request $request, string $order_code) {
    $method = $request->input('payment_method', 'tunai') === 'qris_lapak' ? 'QRIS Lapak' : 'Tunai';

    return redirect()
        ->route('seller.verify')
        ->with('success', "Pesanan {$order_code} berhasil diverifikasi & lunas via {$method}.");
})->name('seller.verify.confirm');

Route::get('/lapak/riwayat', function (Request $request) use ($getDummyStore, $getDummyProducts) {
    $period = $request->query('period', 'week');
    if (!in_array($period, ['today', 'week', 'month'], true)) {
        $period = 'week';
    }

    $allOrders = [
        (object) [
            'order_code' => 'PL-7488',
            'buyer_name' => 'Andi Pratama',
            'item_summary' => 'Tomat Merah Lokal · 1 kg (×2 kg)',
            'desktop_item_summary' => 'Tomat Merah Lokal (1 kg) × 2',
            'total_price' => 15000,
            'status' => 'completed',
            'payment_method_label' => 'Tunai',
            'date_group' => 'Hari Ini · 12 Des',
            'time_label' => '09.30 WITA',
            'desktop_time' => '12 Des, 09.30 WITA',
            'footer_note' => 'Terverifikasi 09.30 WITA',
            'period_bucket' => 'today',
        ],
        (object) [
            'order_code' => 'PL-7485',
            'buyer_name' => 'Rizky Saputra',
            'item_summary' => 'Cabai Rawit Merah · 500 gr (×1 pak)',
            'desktop_item_summary' => 'Cabai Rawit Merah (500 gr) × 1',
            'total_price' => 16000,
            'status' => 'completed',
            'payment_method_label' => 'QRIS Lapak',
            'date_group' => 'Hari Ini · 12 Des',
            'time_label' => '08.45 WITA',
            'desktop_time' => '12 Des, 08.45 WITA',
            'footer_note' => 'Terverifikasi 08.45 WITA',
            'period_bucket' => 'today',
        ],
        (object) [
            'order_code' => 'PL-7461',
            'buyer_name' => 'Budi Santoso',
            'item_summary' => 'Tomat Merah Lokal · 1 kg (×1 kg)',
            'desktop_item_summary' => 'Tomat Merah Lokal (1 kg) × 1',
            'total_price' => 7500,
            'status' => 'expired',
            'payment_method_label' => null,
            'date_group' => 'Hari Ini · 12 Des',
            'time_label' => '08.10 WITA',
            'desktop_time' => '12 Des, 08.10 WITA',
            'footer_note' => 'Lewat batas 60 menit · Stok dikembalikan ke lapak',
            'period_bucket' => 'today',
        ],
        (object) [
            'order_code' => 'PL-7450',
            'buyer_name' => 'Nurul Hidayah',
            'item_summary' => 'Bawang Merah · 500 gr (×1 pak)',
            'desktop_item_summary' => 'Bawang Merah (500 gr) × 1',
            'total_price' => 10000,
            'status' => 'cancelled',
            'payment_method_label' => null,
            'date_group' => 'Kemarin · 11 Des',
            'time_label' => '18.05 WITA',
            'desktop_time' => '11 Des, 18.05 WITA',
            'footer_note' => 'Dibatalkan pembeli · Stok dikembalikan ke lapak',
            'period_bucket' => 'week',
        ],
        (object) [
            'order_code' => 'PL-7420',
            'buyer_name' => 'Ibu Kartini',
            'item_summary' => 'Bawang Merah · 500 gr (×2 pak)',
            'desktop_item_summary' => 'Bawang Merah (500 gr) × 2',
            'total_price' => 20000,
            'status' => 'completed',
            'payment_method_label' => 'Tunai',
            'date_group' => 'Kemarin · 11 Des',
            'time_label' => '17.10 WITA',
            'desktop_time' => '11 Des, 17.10 WITA',
            'footer_note' => 'Terverifikasi 17.10 WITA',
            'period_bucket' => 'week',
        ],
        (object) [
            'order_code' => 'PL-7401',
            'buyer_name' => 'Warung Bu Narti',
            'item_summary' => 'Tomat Merah Lokal · 1 kg (×4 kg)',
            'desktop_item_summary' => 'Tomat Merah Lokal (1 kg) × 4',
            'total_price' => 30000,
            'status' => 'completed',
            'payment_method_label' => 'QRIS Lapak',
            'date_group' => 'Kemarin · 11 Des',
            'time_label' => '11.20 WITA',
            'desktop_time' => '11 Des, 11.20 WITA',
            'footer_note' => 'Terverifikasi 11.20 WITA',
            'period_bucket' => 'month',
        ],
    ];

    $filteredOrders = match ($period) {
        'today' => array_values(array_filter($allOrders, fn ($o) => $o->period_bucket === 'today')),
        'week' => array_values(array_filter($allOrders, fn ($o) => in_array($o->period_bucket, ['today', 'week'], true))),
        default => $allOrders,
    };

    $summaryByPeriod = [
        'today' => (object) ['revenue' => 31000, 'paid_count' => 2, 'saved_kg' => 2.5],
        'week' => (object) ['revenue' => 195000, 'paid_count' => 12, 'saved_kg' => 18],
        'month' => (object) ['revenue' => 740000, 'paid_count' => 46, 'saved_kg' => 68.5],
    ];

    return view('seller.orders-history', [
        'store' => $getDummyStore(),
        'period' => $period,
        'statusFilter' => $request->query('status', 'all'),
        'searchQuery' => (string) $request->query('q', ''),
        'summary' => $summaryByPeriod[$period],
        'kpi' => (object) [
            'pending_orders' => 2,
            'saved_kg_week' => 18,
            'active_products' => count($getDummyProducts()),
        ],
        'orders' => $filteredOrders,
    ]);
})->name('seller.orders.history');

Route::get('/lapak/akun', function () use ($getDummyStore) {
    return view('seller.account', [
        'store' => $getDummyStore(),
        'pendingCount' => 2,
    ]);
})->name('seller.account');

Route::patch('/lapak/profil', function (Request $request) {
    session([
        'dummy_store_name' => $request->input('store_name', 'Lapak Daeng Rani'),
        'dummy_store_district' => $request->input('district', 'Bontoala'),
        'dummy_store_address' => $request->input('address', 'Pasar Terong Blok B, Makassar'),
        'dummy_store_pickup_hours' => $request->input('pickup_hours', 'Setiap hari, 08.00–19.00 WITA'),
        'dummy_store_maps_url' => $request->input('maps_url', ''),
    ]);

    return back()->with('success', 'Pengaturan profil & lokasi lapak berhasil diperbarui.');
})->name('seller.profile.update');

Route::get('/lapak/{store}/ulasan', function (string $store) use ($getDummyStore) {
    return view('stores.ratings', [
        'store' => $getDummyStore(),
        'breakdown' => [5 => 80, 4 => 16, 3 => 4, 2 => 0, 1 => 0],
        'summaryChips' => ['Sesuai foto (18)', 'Layak masak (15)', 'Penjual ramah (12)'],
        'reviews' => [
            (object) [
                'buyer_name' => 'Andi Pratama',
                'created_at_label' => '2 hari lalu',
                'rating' => 5,
                'product_label' => 'Tomat Merah Lokal · 1 kg',
                'comment' => 'Kulit memang agak kurang mulus tapi dagingnya masih padat banget, langsung buat sambal enak.',
            ],
            (object) [
                'buyer_name' => 'Ibu Kartini',
                'created_at_label' => '4 hari lalu',
                'rating' => 5,
                'product_label' => 'Bawang Merah · 500 gr',
                'comment' => 'Harganya hemat jauh dari pasar biasa, penjualnya ramah dan langsung dilayani pas sebut kode.',
            ],
            (object) [
                'buyer_name' => 'Rizky Saputra',
                'created_at_label' => '1 minggu lalu',
                'rating' => 4,
                'product_label' => 'Cabai Rawit Merah · 500 gr',
                'comment' => 'Ada beberapa yang agak layu tapi mayoritas masih segar. Sesuai catatan deskripsi.',
            ],
        ],
    ]);
})->name('stores.ratings');

Route::get('/admin/reports', function (Request $request) {
    $statusOverrides = session('dummy_report_statuses', []);
    $noteOverrides = session('dummy_report_notes', []);

    $baseReports = [
        (object) [
            'id' => 104,
            'order_code' => 'PL-7468',
            'status' => 'pending',
            'reason' => 'Kualitas tidak sesuai deskripsi',
            'description' => 'Di keterangan ditulis hanya kulit kurang mulus, tetapi sekitar 40% tomat di bagian bawah kantong sudah lembek dan berair saat dibuka di rumah.',
            'photo_url' => 'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?auto=format&fit=crop&w=800&q=80',
            'store_name' => 'Lapak Daeng Rani',
            'store_district' => 'Bontoala',
            'reporter_name' => 'Fajar Ramadhan',
            'reporter_phone' => '0852-xxxx-3319',
            'item_summary' => 'Tomat Merah Lokal · 1 kg (×2 kg)',
            'order_status_label' => 'Lunas · Diambil 09.10 WITA',
            'total_price' => 15000,
            'payment_method_label' => 'Tunai',
            'created_at_label' => '12 Des 2026, 10.15 WITA',
            'admin_note' => null,
            'reviewed_at_label' => null,
        ],
        (object) [
            'id' => 103,
            'order_code' => 'PL-7459',
            'status' => 'pending',
            'reason' => 'Berat tidak sesuai takaran',
            'description' => 'Memesan Cabai Rawit Merah 500 gr (2 pak = 1 kg), tetapi saat ditimbang ulang di dapur totalnya hanya sekitar 780 gram.',
            'photo_url' => 'https://images.unsplash.com/photo-1588252303782-cb80119abd6d?auto=format&fit=crop&w=800&q=80',
            'store_name' => 'Lapak Sayur Pa\'baeng-baeng',
            'store_district' => 'Tamalate',
            'reporter_name' => 'Siti Rahma',
            'reporter_phone' => '0811-xxxx-7720',
            'item_summary' => 'Cabai Rawit Merah · 500 gr (×2 pak)',
            'order_status_label' => 'Lunas · Diambil 08.30 WITA',
            'total_price' => 32000,
            'payment_method_label' => 'QRIS Lapak',
            'created_at_label' => '12 Des 2026, 09.40 WITA',
            'admin_note' => null,
            'reviewed_at_label' => null,
        ],
        (object) [
            'id' => 102,
            'order_code' => 'PL-7412',
            'status' => 'resolved',
            'reason' => 'Bahan sudah busuk / tidak layak konsumsi',
            'description' => 'Bayam yang diterima sudah berlendir dan berbau menyengat sehingga tidak bisa dimasak.',
            'photo_url' => 'https://images.unsplash.com/photo-1576045057995-568f588f82fb?auto=format&fit=crop&w=800&q=80',
            'store_name' => 'Lapak Segar Panakkukang',
            'store_district' => 'Panakkukang',
            'reporter_name' => 'Dian Kusuma',
            'reporter_phone' => '0813-xxxx-6044',
            'item_summary' => 'Bayam Hijau · 500 gr (×1 pak)',
            'order_status_label' => 'Lunas · Diambil 11 Des',
            'total_price' => 6000,
            'payment_method_label' => 'Tunai',
            'created_at_label' => '11 Des 2026, 15.20 WITA',
            'admin_note' => 'Peringatan kualitas ke-1 telah dikirim ke pemilik lapak dan penjual bersedia mengganti stok pembeli.',
            'reviewed_at_label' => '11 Des 2026, 16.05 WITA',
        ],
        (object) [
            'id' => 101,
            'order_code' => 'PL-7398',
            'status' => 'dismissed',
            'reason' => 'Bentuk kurang rapi',
            'description' => 'Ukuran wortel tidak seragam dan ada yang bengkok.',
            'photo_url' => 'https://images.unsplash.com/photo-1598170845058-32b9d6a5da37?auto=format&fit=crop&w=800&q=80',
            'store_name' => 'Lapak Tani Rappocini',
            'store_district' => 'Rappocini',
            'reporter_name' => 'Hendra Wijaya',
            'reporter_phone' => '0823-xxxx-1902',
            'item_summary' => 'Wortel Lokal · 1 kg (×1 kg)',
            'order_status_label' => 'Lunas · Diambil 10 Des',
            'total_price' => 8500,
            'payment_method_label' => 'QRIS Lapak',
            'created_at_label' => '10 Des 2026, 14.00 WITA',
            'admin_note' => 'Ditolak karena kondisi "Ukuran campur & bentuk kurang mulus" sudah dicantumkan jelas pada katalog food-rescue.',
            'reviewed_at_label' => '10 Des 2026, 15.10 WITA',
        ],
    ];

    $reports = array_map(static function (object $r) use ($statusOverrides, $noteOverrides) {
        if (isset($statusOverrides[$r->id])) {
            $r->status = $statusOverrides[$r->id];
            $r->admin_note = $noteOverrides[$r->id] ?? $r->admin_note;
            $r->reviewed_at_label = 'Baru saja';
        }
        return $r;
    }, $baseReports);

    $counts = (object) [
        'pending' => count(array_filter($reports, fn ($r) => $r->status === 'pending')),
        'resolved' => count(array_filter($reports, fn ($r) => $r->status === 'resolved')),
        'dismissed' => count(array_filter($reports, fn ($r) => $r->status === 'dismissed')),
    ];

    return view('admin.reports', [
        'activeStatus' => $request->query('status', 'pending'),
        'counts' => $counts,
        'reports' => $reports,
    ]);
})->name('admin.reports');

Route::patch('/admin/reports/{id}', function (Request $request, int $id) {
    $status = $request->input('status');
    if (!in_array($status, ['resolved', 'dismissed'], true)) {
        return back()->with('error', 'Status moderasi tidak valid.');
    }

    $statuses = session('dummy_report_statuses', []);
    $notes = session('dummy_report_notes', []);
    $statuses[$id] = $status;
    $notes[$id] = trim((string) $request->input('admin_note', ''));
    session([
        'dummy_report_statuses' => $statuses,
        'dummy_report_notes' => $notes,
    ]);

    $label = $status === 'resolved' ? 'ditindak & ditandai Resolved' : 'ditolak (Dismissed)';

    return redirect()
        ->route('admin.reports', ['status' => $status])
        ->with('success', "Laporan #RPT-{$id} berhasil {$label}.");
})->name('admin.reports.update');

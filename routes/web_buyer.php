<?php

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

$makassarDistricts = [
    'Biringkanaya',
    'Bontoala',
    'Kepulauan Sangkarrang',
    'Makassar',
    'Mamajang',
    'Manggala',
    'Mariso',
    'Panakkukang',
    'Rappocini',
    'Tallo',
    'Tamalanrea',
    'Tamalate',
    'Ujung Pandang',
    'Ujung Tanah',
    'Wajo',
];

$categories = [
    ['id' => 1, 'name' => 'Tomat & Cabai', 'slug' => 'tomat-cabai'],
    ['id' => 2, 'name' => 'Sayur Daun', 'slug' => 'sayur-daun'],
    ['id' => 3, 'name' => 'Umbi & Bumbu', 'slug' => 'umbi-bumbu'],
    ['id' => 4, 'name' => 'Buah', 'slug' => 'buah'],
    ['id' => 5, 'name' => 'Paket Hemat', 'slug' => 'paket-hemat'],
];

$demoProducts = [
    [
        'id' => 1,
        'name' => 'Tomat Merah Lokal',
        'unit' => '1 kg',
        'stock' => 4,
        'stock_unit_label' => 'kg',
        'weight_kg_per_unit' => 1.0,
        'original_price' => 14000,
        'discount_price' => 7500,
        'discount_percent' => 46,
        'condition_note' => 'Bentuk kurang mulus',
        'description' => 'Kulit kurang mulus & ukuran campur, daging padat masih segar layak masak. Sebaiknya dimasak dalam 24 jam.',
        'pickup_start' => '08:00',
        'pickup_deadline' => '19:00',
        'status' => 'available',
        'photo_url' => asset('images/demo/tomat-1.png'),
        'photo_urls' => [asset('images/demo/tomat-1.png'), asset('images/demo/tomat-2.png')],
        'categories' => [
            ['id' => 1, 'name' => 'Tomat & Cabai', 'slug' => 'tomat-cabai'],
            ['id' => 4, 'name' => 'Buah', 'slug' => 'buah'],
        ],
        'store' => [
            'id' => 1,
            'store_name' => 'Lapak Daeng Rani',
            'address' => 'Pasar Terong Blok B No. 12, Makassar',
            'district' => 'Panakkukang',
            'phone' => '6281234567890',
            'pickup_hours' => '08:00-19:00 WITA',
            'maps_url' => 'https://maps.google.com/?q=Pasar+Terong+Makassar',
            'is_open' => true,
            'average_rating' => 4.8,
            'rating_count' => 24,
        ],
    ],
    [
        'id' => 2,
        'name' => 'Wortel Lokal',
        'unit' => '500 gr',
        'stock' => 6,
        'stock_unit_label' => 'pak',
        'weight_kg_per_unit' => 0.5,
        'original_price' => 9000,
        'discount_price' => 5000,
        'discount_percent' => 44,
        'condition_note' => 'Ukuran campur, segar',
        'description' => 'Ukuran campur hasil panen pagi, cocok untuk sup, tumis, atau kaldu sayur.',
        'pickup_start' => '11:00',
        'pickup_deadline' => '18:00',
        'status' => 'available',
        'photo_url' => asset('images/demo/wortel.png'),
        'photo_urls' => [asset('images/demo/wortel.png')],
        'categories' => [
            ['id' => 3, 'name' => 'Umbi & Bumbu', 'slug' => 'umbi-bumbu'],
        ],
        'store' => [
            'id' => 2,
            'store_name' => 'Kios Sayur Baji',
            'address' => 'Jl. Pengayoman No. 18, Makassar',
            'district' => 'Rappocini',
            'phone' => '6281298765432',
            'pickup_hours' => '09:00-18:00 WITA',
            'maps_url' => 'https://maps.google.com/?q=Pengayoman+Makassar',
            'is_open' => true,
            'average_rating' => 4.9,
            'rating_count' => 31,
        ],
    ],
    [
        'id' => 3,
        'name' => 'Buncis Segar',
        'unit' => '500 gr',
        'stock' => 6,
        'stock_unit_label' => 'pak',
        'weight_kg_per_unit' => 0.5,
        'original_price' => 11000,
        'discount_price' => 6000,
        'discount_percent' => 45,
        'condition_note' => 'Stok berlebih, layak tumis',
        'description' => 'Polong masih renyah dan hijau, sebaiknya diolah pada hari yang sama.',
        'pickup_start' => '10:00',
        'pickup_deadline' => '19:00',
        'status' => 'available',
        'photo_url' => asset('images/demo/buncis.png'),
        'photo_urls' => [asset('images/demo/buncis.png')],
        'categories' => [
            ['id' => 2, 'name' => 'Sayur Daun', 'slug' => 'sayur-daun'],
        ],
        'store' => [
            'id' => 3,
            'store_name' => 'Lapak Hj. Rahma',
            'address' => 'Pasar Toddopuli Blok A, Makassar',
            'district' => 'Tamalate',
            'phone' => '6281355566677',
            'pickup_hours' => '08:00-19:00 WITA',
            'maps_url' => 'https://maps.google.com/?q=Pasar+Toddopuli+Makassar',
            'is_open' => true,
            'average_rating' => 4.7,
            'rating_count' => 19,
        ],
    ],
    [
        'id' => 4,
        'name' => 'Cabai Rawit Merah',
        'unit' => '500 gr',
        'stock' => 4,
        'stock_unit_label' => 'pak',
        'weight_kg_per_unit' => 0.5,
        'original_price' => 26000,
        'discount_price' => 16000,
        'discount_percent' => 38,
        'condition_note' => 'Stok berlebih',
        'description' => 'Rasa pedas segar, sebagian kecil bertangkai lepas. Cocok untuk sambal atau bumbu giling.',
        'pickup_start' => '08:00',
        'pickup_deadline' => '19:00',
        'status' => 'available',
        'photo_url' => asset('images/demo/tomat-2.png'),
        'photo_urls' => [asset('images/demo/tomat-2.png')],
        'categories' => [
            ['id' => 1, 'name' => 'Tomat & Cabai', 'slug' => 'tomat-cabai'],
        ],
        'store' => [
            'id' => 1,
            'store_name' => 'Lapak Daeng Rani',
            'address' => 'Pasar Terong Blok B No. 12, Makassar',
            'district' => 'Panakkukang',
            'phone' => '6281234567890',
            'pickup_hours' => '08:00-19:00 WITA',
            'maps_url' => 'https://maps.google.com/?q=Pasar+Terong+Makassar',
            'is_open' => true,
            'average_rating' => 4.8,
            'rating_count' => 24,
        ],
    ],
    [
        'id' => 5,
        'name' => 'Bayam Hijau Segar',
        'unit' => '250 gr',
        'stock' => 5,
        'stock_unit_label' => 'pak',
        'weight_kg_per_unit' => 0.25,
        'original_price' => 5000,
        'discount_price' => 3000,
        'discount_percent' => 40,
        'condition_note' => 'Segar dipetik pagi',
        'description' => 'Daun masih segar, segera bilas dan masak sayur bening dalam 12 jam.',
        'pickup_start' => '08:00',
        'pickup_deadline' => '15:00',
        'status' => 'available',
        'photo_url' => asset('images/demo/buncis.png'),
        'photo_urls' => [asset('images/demo/buncis.png')],
        'categories' => [
            ['id' => 2, 'name' => 'Sayur Daun', 'slug' => 'sayur-daun'],
        ],
        'store' => [
            'id' => 2,
            'store_name' => 'Kios Sayur Baji',
            'address' => 'Jl. Pengayoman No. 18, Makassar',
            'district' => 'Rappocini',
            'phone' => '6281298765432',
            'pickup_hours' => '09:00-18:00 WITA',
            'maps_url' => 'https://maps.google.com/?q=Pengayoman+Makassar',
            'is_open' => true,
            'average_rating' => 4.9,
            'rating_count' => 31,
        ],
    ],
    [
        'id' => 6,
        'name' => 'Paket Sayur Sop',
        'unit' => '500 gr',
        'stock' => 4,
        'stock_unit_label' => 'pak',
        'weight_kg_per_unit' => 0.5,
        'original_price' => 12000,
        'discount_price' => 6500,
        'discount_percent' => 46,
        'condition_note' => 'Siap masak hari ini',
        'description' => 'Campuran wortel, buncis, kentang, dan seledri segar ukuran campur siap rebus.',
        'pickup_start' => '12:00',
        'pickup_deadline' => '19:00',
        'status' => 'available',
        'photo_url' => asset('images/demo/wortel.png'),
        'photo_urls' => [asset('images/demo/wortel.png')],
        'categories' => [
            ['id' => 5, 'name' => 'Paket Hemat', 'slug' => 'paket-hemat'],
            ['id' => 3, 'name' => 'Umbi & Bumbu', 'slug' => 'umbi-bumbu'],
        ],
        'store' => [
            'id' => 3,
            'store_name' => 'Lapak Hj. Rahma',
            'address' => 'Pasar Toddopuli Blok A, Makassar',
            'district' => 'Tamalate',
            'phone' => '6281355566677',
            'pickup_hours' => '08:00-19:00 WITA',
            'maps_url' => 'https://maps.google.com/?q=Pasar+Toddopuli+Makassar',
            'is_open' => true,
            'average_rating' => 4.7,
            'rating_count' => 19,
        ],
    ],
];

$defaultActiveOrders = fn () => [
    [
        'id' => 101,
        'order_code' => 'PL-7492',
        'status' => 'ready_pickup',
        'total_price' => 15000,
        'session_window' => '08.00–19.00 WITA',
        'session_deadline_at' => Carbon::now('Asia/Makassar')->addHours(3)->toIso8601String(),
        'pickup_expires_at' => Carbon::now('Asia/Makassar')->addMinutes(14)->toIso8601String(),
        'is_extended' => false,
        'can_extend' => true,
        'store' => [
            'id' => 1,
            'store_name' => 'Lapak Daeng Rani',
            'address' => 'Pasar Terong Blok B No. 12, Makassar',
            'district' => 'Panakkukang',
            'phone' => '6281234567890',
            'maps_url' => 'https://maps.google.com/?q=Pasar+Terong+Makassar',
        ],
        'items' => [
            [
                'product_id' => 1,
                'product_name' => 'Tomat Merah Lokal',
                'unit' => '1 kg',
                'quantity' => 2,
                'original_price_at_order' => 14000,
                'price_at_order' => 7500,
                'weight_kg_per_unit' => 1.0,
                'max_stock' => 4,
                'photo_url' => asset('images/demo/tomat-1.png'),
                'pickup_deadline' => '19:00',
            ],
        ],
    ],
];

$defaultHistoryOrders = fn () => [
    [
        'id' => 98,
        'order_code' => 'PL-7410',
        'display_date' => '10 Des, 09.30',
        'status' => 'completed',
        'total_price' => 10000,
        'has_rated' => false,
        'user_rating' => null,
        'has_reported' => false,
        'store' => [
            'id' => 2,
            'store_name' => 'Kios Sayur Baji',
            'address' => 'Jl. Pengayoman No. 18, Makassar',
            'district' => 'Rappocini',
        ],
        'items' => [
            [
                'product_id' => 2,
                'product_name' => 'Wortel Lokal',
                'unit' => '500 gr',
                'quantity' => 2,
                'original_price_at_order' => 9000,
                'price_at_order' => 5000,
                'weight_kg_per_unit' => 0.5,
                'max_stock' => 6,
                'photo_url' => asset('images/demo/wortel.png'),
                'pickup_deadline' => '18:00',
            ],
        ],
    ],
    [
        'id' => 95,
        'order_code' => 'PL-7388',
        'display_date' => '8 Des, 16.45',
        'status' => 'completed',
        'total_price' => 16000,
        'has_rated' => true,
        'user_rating' => 5,
        'has_reported' => false,
        'store' => [
            'id' => 1,
            'store_name' => 'Lapak Daeng Rani',
            'address' => 'Pasar Terong Blok B No. 12, Makassar',
            'district' => 'Panakkukang',
        ],
        'items' => [
            [
                'product_id' => 4,
                'product_name' => 'Cabai Rawit Merah',
                'unit' => '500 gr',
                'quantity' => 1,
                'original_price_at_order' => 26000,
                'price_at_order' => 16000,
                'weight_kg_per_unit' => 0.5,
                'max_stock' => 4,
                'photo_url' => asset('images/demo/tomat-2.png'),
                'pickup_deadline' => '19:00',
            ],
        ],
    ],
    [
        'id' => 91,
        'order_code' => 'PL-7305',
        'display_date' => '5 Des, 11.15',
        'status' => 'expired',
        'total_price' => 7500,
        'has_rated' => false,
        'user_rating' => null,
        'has_reported' => false,
        'store' => [
            'id' => 1,
            'store_name' => 'Lapak Daeng Rani',
            'address' => 'Pasar Terong Blok B No. 12, Makassar',
            'district' => 'Panakkukang',
        ],
        'items' => [
            [
                'product_id' => 1,
                'product_name' => 'Tomat Merah Lokal',
                'unit' => '1 kg',
                'quantity' => 1,
                'original_price_at_order' => 14000,
                'price_at_order' => 7500,
                'weight_kg_per_unit' => 1.0,
                'max_stock' => 4,
                'photo_url' => asset('images/demo/tomat-1.png'),
                'pickup_deadline' => '19:00',
            ],
        ],
    ],
    [
        'id' => 88,
        'order_code' => 'PL-7290',
        'display_date' => '2 Des, 08.20',
        'status' => 'cancelled',
        'total_price' => 6000,
        'has_rated' => false,
        'user_rating' => null,
        'has_reported' => false,
        'store' => [
            'id' => 3,
            'store_name' => 'Lapak Hj. Rahma',
            'address' => 'Pasar Toddopuli Blok A, Makassar',
            'district' => 'Tamalate',
        ],
        'items' => [
            [
                'product_id' => 3,
                'product_name' => 'Buncis Segar',
                'unit' => '500 gr',
                'quantity' => 1,
                'original_price_at_order' => 11000,
                'price_at_order' => 6000,
                'weight_kg_per_unit' => 0.5,
                'max_stock' => 6,
                'photo_url' => asset('images/demo/buncis.png'),
                'pickup_deadline' => '19:00',
            ],
        ],
    ],
];

$loadOrdersState = function (Request $request) use ($defaultActiveOrders, $defaultHistoryOrders) {
    $active = $request->session()->get('demo_active_orders');
    if (! is_array($active)) {
        $active = $defaultActiveOrders();
        $request->session()->put('demo_active_orders', $active);
    }

    $history = $request->session()->get('demo_history_orders');
    if (! is_array($history)) {
        $history = $defaultHistoryOrders();
        $request->session()->put('demo_history_orders', $history);
    }

    return [$active, $history];
};

$demoImpact = [
    'saved_kg' => 4.5,
    'saved_display' => '4,5 kg',
    'total_savings' => 38500,
];

Route::get('/katalog', function (Request $request) use ($demoProducts, $categories, $makassarDistricts, $loadOrdersState) {
    [$activeOrders] = $loadOrdersState($request);
    $search = trim((string) $request->query('search', ''));
    $district = trim((string) $request->query('district', ''));
    $categoryId = trim((string) $request->query('category_id', ''));
    $storeId = trim((string) $request->query('store_id', ''));
    $availableNow = $request->boolean('available_now');
    $sort = (string) $request->query('sort', 'newest');
    if (! in_array($sort, ['newest', 'cheapest', 'highest_discount', 'highest_rating'], true)) {
        $sort = 'newest';
    }

    $items = collect($demoProducts);

    if ($search !== '') {
        $needle = mb_strtolower($search);
        $items = $items->filter(fn (array $p) => str_contains(mb_strtolower($p['name'] . ' ' . $p['condition_note'] . ' ' . $p['store']['store_name']), $needle));
    }

    if ($district !== '') {
        $items = $items->filter(fn (array $p) => strcasecmp($p['store']['district'], $district) === 0);
    }

    if ($categoryId !== '') {
        $items = $items->filter(fn (array $p) => collect($p['categories'])->pluck('id')->map('strval')->contains($categoryId));
    }

    if ($storeId !== '') {
        $items = $items->filter(fn (array $p) => (string) $p['store']['id'] === $storeId);
    }

    if ($availableNow) {
        $nowTime = now('Asia/Makassar')->format('H:i');
        $items = $items->filter(fn (array $p) => $p['status'] === 'available' && $p['stock'] > 0 && $p['pickup_start'] <= $nowTime && $p['pickup_deadline'] >= $nowTime);
    }

    $items = match ($sort) {
        'cheapest' => $items->sortBy('discount_price'),
        'highest_discount' => $items->sortByDesc('discount_percent'),
        'highest_rating' => $items->sortByDesc(fn (array $p) => $p['store']['average_rating']),
        default => $items->sortBy('id'),
    };

    $activeStoreCount = collect($demoProducts)->pluck('store.id')->unique()->count();

    return view('buyer.catalog', [
        'products' => $items->values()->all(),
        'categories' => $categories,
        'districts' => $makassarDistricts,
        'activeOrderCount' => count($activeOrders),
        'activeStoreCount' => $activeStoreCount,
        'filters' => [
            'search' => $search,
            'district' => $district,
            'category_id' => $categoryId,
            'store_id' => $storeId,
            'available_now' => $availableNow ? '1' : '',
            'sort' => $sort,
        ],
    ]);
})->name('catalog.index');

Route::get('/bahan/{id}', function (Request $request, int $id) use ($demoProducts, $loadOrdersState) {
    [$activeOrders] = $loadOrdersState($request);
    $product = collect($demoProducts)->firstWhere('id', $id);
    abort_if(! $product, 404);

    return view('buyer.product-detail', [
        'product' => $product,
        'activeOrderCount' => count($activeOrders),
    ]);
})->whereNumber('id')->name('products.show');

Route::post('/pesanan', function (Request $request) use ($demoProducts, $loadOrdersState) {
    $validated = $request->validate([
        'store_id' => ['required', 'integer'],
        'items' => ['required', 'array', 'min:1'],
        'items.*.product_id' => ['required', 'integer'],
        'items.*.quantity' => ['required', 'integer', 'min:1'],
    ]);

    [$activeOrders] = $loadOrdersState($request);
    if (count($activeOrders) >= 5) {
        return redirect()
            ->route('orders.index')
            ->with('error', 'Maksimal 5 pesanan aktif sekaligus.');
    }

    $productsById = collect($demoProducts)->keyBy('id');
    $orderItems = [];
    $totalPrice = 0;
    $store = null;

    foreach ($validated['items'] as $row) {
        $prod = $productsById->get((int) $row['product_id']);
        if (! $prod) {
            continue;
        }
        $qty = (int) $row['quantity'];
        $totalPrice += (int) $prod['discount_price'] * $qty;
        $store = $prod['store'];
        $orderItems[] = [
            'product_id' => (int) $prod['id'],
            'product_name' => $prod['name'],
            'unit' => $prod['unit'],
            'quantity' => $qty,
            'original_price_at_order' => (int) $prod['original_price'],
            'price_at_order' => (int) $prod['discount_price'],
            'weight_kg_per_unit' => (float) $prod['weight_kg_per_unit'],
            'max_stock' => (int) $prod['stock'],
            'photo_url' => $prod['photo_url'],
            'pickup_deadline' => $prod['pickup_deadline'],
        ];
    }

    $code = 'PL-' . random_int(1000, 9999);
    if ($store && count($orderItems) > 0) {
        $newOrder = [
            'id' => random_int(200, 9999),
            'order_code' => $code,
            'status' => 'ready_pickup',
            'total_price' => $totalPrice,
            'session_window' => '08.00–19.00 WITA',
            'session_deadline_at' => Carbon::now('Asia/Makassar')->addHours(3)->toIso8601String(),
            'pickup_expires_at' => Carbon::now('Asia/Makassar')->addMinutes(60)->toIso8601String(),
            'is_extended' => false,
            'can_extend' => false,
            'store' => $store,
            'items' => $orderItems,
        ];
        array_unshift($activeOrders, $newOrder);
        $request->session()->put('demo_active_orders', $activeOrders);
    }

    return redirect()
        ->route('orders.index')
        ->with('success', "Pesanan berhasil dibuat dengan kode {$code}.")
        ->with('clear_cart', true);
})->name('orders.store');

Route::get('/pesanan', function (Request $request) use ($loadOrdersState, $demoImpact) {
    [$activeOrders, $historyOrders] = $loadOrdersState($request);
    $tab = (string) $request->query('tab', 'aktif');

    if ($tab === 'riwayat') {
        $statusFilter = (string) $request->query('status', '');
        if (! in_array($statusFilter, ['', 'completed', 'cancelled', 'expired'], true)) {
            $statusFilter = '';
        }

        $filtered = $statusFilter === ''
            ? $historyOrders
            : array_values(array_filter($historyOrders, fn (array $o) => ($o['status'] ?? '') === $statusFilter));

        return view('buyer.orders-history', [
            'historyOrders' => $filtered,
            'activeOrderCount' => count($activeOrders),
            'activeStatus' => $statusFilter,
            'impact' => $demoImpact,
        ]);
    }

    return view('buyer.orders-active', [
        'activeOrders' => $activeOrders,
        'impact' => $demoImpact,
    ]);
})->name('orders.index');

Route::patch('/pesanan/{id}/extend', function (Request $request, int $id) use ($loadOrdersState) {
    [$activeOrders] = $loadOrdersState($request);
    $updated = false;

    foreach ($activeOrders as &$order) {
        if ((int) ($order['id'] ?? 0) !== $id) {
            continue;
        }
        if (! empty($order['is_extended'])) {
            return redirect()
                ->route('orders.index')
                ->with('error', 'Pesanan ini sudah pernah diperpanjang 1 kali.');
        }

        $currentExpires = Carbon::parse($order['pickup_expires_at'])->timezone('Asia/Makassar');
        $sessionDeadline = Carbon::parse($order['session_deadline_at'])->timezone('Asia/Makassar');
        $extended = $currentExpires->copy()->addMinutes(45);
        if ($extended->greaterThan($sessionDeadline)) {
            $extended = $sessionDeadline;
        }

        $order['pickup_expires_at'] = $extended->toIso8601String();
        $order['is_extended'] = true;
        $order['can_extend'] = false;
        $updated = true;
        break;
    }
    unset($order);

    if ($updated) {
        $request->session()->put('demo_active_orders', $activeOrders);

        return redirect()
            ->route('orders.index')
            ->with('success', 'Waktu pengambilan berhasil diperpanjang +45 menit.');
    }

    return redirect()
        ->route('orders.index')
        ->with('error', 'Pesanan tidak ditemukan.');
})->whereNumber('id')->name('orders.extend');

Route::patch('/pesanan/{id}/batal', function (Request $request, int $id) use ($loadOrdersState) {
    [$activeOrders, $historyOrders] = $loadOrdersState($request);
    $foundIndex = null;

    foreach ($activeOrders as $idx => $order) {
        if ((int) ($order['id'] ?? 0) === $id) {
            $foundIndex = $idx;
            break;
        }
    }

    if ($foundIndex === null) {
        return redirect()
            ->route('orders.index')
            ->with('error', 'Pesanan aktif tidak ditemukan.');
    }

    $cancelled = $activeOrders[$foundIndex];
    array_splice($activeOrders, $foundIndex, 1);

    $cancelled['status'] = 'cancelled';
    $cancelled['cancelled_by'] = 'buyer';
    $cancelled['display_date'] = Carbon::now('Asia/Makassar')->format('d M, H.i');
    $cancelled['has_rated'] = false;
    $cancelled['user_rating'] = null;
    $cancelled['has_reported'] = false;
    array_unshift($historyOrders, $cancelled);

    $request->session()->put('demo_active_orders', array_values($activeOrders));
    $request->session()->put('demo_history_orders', array_values($historyOrders));

    return redirect()
        ->route('orders.index', ['tab' => 'riwayat'])
        ->with('success', "Pesanan {$cancelled['order_code']} dibatalkan dan stok dikembalikan.");
})->whereNumber('id')->name('orders.cancel');

Route::post('/pesanan/{id}/rating', function (Request $request, int $id) use ($loadOrdersState) {
    $validated = $request->validate([
        'rating' => ['required', 'integer', 'min:1', 'max:5'],
        'tags' => ['nullable', 'array'],
        'tags.*' => ['string', Rule::in(['sesuai_foto', 'layak_masak', 'penjual_ramah', 'ambil_cepat'])],
        'comment' => ['nullable', 'string', 'max:500'],
    ]);

    [, $historyOrders] = $loadOrdersState($request);
    $found = false;

    foreach ($historyOrders as &$order) {
        if ((int) ($order['id'] ?? 0) !== $id) {
            continue;
        }
        if (($order['status'] ?? '') !== 'completed') {
            return redirect()
                ->route('orders.index', ['tab' => 'riwayat'])
                ->with('error', 'Rating hanya dapat diberikan untuk pesanan yang sudah selesai.');
        }
        if (! empty($order['has_rated'])) {
            return redirect()
                ->route('orders.index', ['tab' => 'riwayat'])
                ->with('error', 'Pesanan ini sudah pernah diberi rating.');
        }
        $order['has_rated'] = true;
        $order['user_rating'] = (int) $validated['rating'];
        $found = true;
        break;
    }
    unset($order);

    if ($found) {
        $request->session()->put('demo_history_orders', $historyOrders);

        return redirect()
            ->route('orders.index', ['tab' => 'riwayat'])
            ->with('success', 'Terima kasih, penilaianmu berhasil disimpan.');
    }

    return redirect()
        ->route('orders.index', ['tab' => 'riwayat'])
        ->with('error', 'Pesanan tidak ditemukan.');
})->whereNumber('id')->name('orders.rating');

Route::post('/pesanan/{id}/report', function (Request $request, int $id) use ($loadOrdersState) {
    $request->validate([
        'reason' => ['required', Rule::in(['bahan_busuk', 'foto_tidak_sesuai', 'harga_tidak_sesuai', 'lapak_tutup', 'lainnya'])],
        'description' => ['nullable', 'required_if:reason,lainnya', 'string', 'max:500'],
        'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
    ]);

    [, $historyOrders] = $loadOrdersState($request);
    $found = false;

    foreach ($historyOrders as &$order) {
        if ((int) ($order['id'] ?? 0) !== $id) {
            continue;
        }
        if (! empty($order['has_reported'])) {
            return redirect()
                ->route('orders.index', ['tab' => 'riwayat'])
                ->with('error', 'Pesanan ini sudah pernah dilaporkan.');
        }
        $order['has_reported'] = true;
        $found = true;
        break;
    }
    unset($order);

    if ($found) {
        $request->session()->put('demo_history_orders', $historyOrders);

        return redirect()
            ->route('orders.index', ['tab' => 'riwayat'])
            ->with('success', 'Laporanmu telah dikirim dan akan ditinjau tim PanganLestari.');
    }

    return redirect()
        ->route('orders.index', ['tab' => 'riwayat'])
        ->with('error', 'Pesanan tidak ditemukan.');
})->whereNumber('id')->name('orders.report');

Route::get('/akun', function (Request $request) use ($loadOrdersState, $demoImpact, $makassarDistricts) {
    [$activeOrders] = $loadOrdersState($request);
    $profile = $request->session()->get('demo_buyer_profile', [
        'name' => 'Steve Alberto',
        'phone' => '0813-4567-8910',
        'district' => 'Panakkukang',
    ]);

    return view('buyer.account', [
        'profile' => $profile,
        'impact' => $demoImpact,
        'districts' => $makassarDistricts,
        'activeOrderCount' => count($activeOrders),
    ]);
})->name('account.index');

Route::patch('/akun/profil', function (Request $request) use ($makassarDistricts) {
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:120'],
        'phone' => ['required', 'string', 'min:9', 'max:20'],
        'district' => ['required', Rule::in($makassarDistricts)],
    ]);

    $request->session()->put('demo_buyer_profile', $validated);

    return redirect()
        ->route('account.index')
        ->with('success', 'Profil berhasil diperbarui.');
})->name('account.update');

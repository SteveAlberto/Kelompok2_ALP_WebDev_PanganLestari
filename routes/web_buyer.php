<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
            'pickup_hours' => '08:00-19:00 WITA',
            'maps_url' => 'https://maps.google.com/?q=Pasar+Toddopuli+Makassar',
            'is_open' => true,
            'average_rating' => 4.7,
            'rating_count' => 19,
        ],
    ],
];

Route::get('/katalog', function (Request $request) use ($demoProducts, $categories, $makassarDistricts) {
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
        $nowTime = now()->format('H:i');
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
        'activeOrderCount' => 1,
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

Route::get('/bahan/{id}', function (int $id) use ($demoProducts) {
    $product = collect($demoProducts)->firstWhere('id', $id);
    abort_if(! $product, 404);

    return view('buyer.product-detail', [
        'product' => $product,
        'activeOrderCount' => 1,
    ]);
})->whereNumber('id')->name('products.show');

Route::post('/pesanan', function (Request $request) {
    $request->validate([
        'store_id' => ['required', 'integer'],
        'items' => ['required', 'array', 'min:1'],
        'items.*.product_id' => ['required', 'integer'],
        'items.*.quantity' => ['required', 'integer', 'min:1'],
    ]);

    $code = 'PL-' . random_int(1000, 9999);

    return redirect()
        ->route('orders.index')
        ->with('success', "Pesanan berhasil dibuat dengan kode {$code}.")
        ->with('clear_cart', true);
})->name('orders.store');

Route::get('/pesanan', fn () => response('Stub: /pesanan (Commit #5 — Steve)'))->name('orders.index');
Route::get('/akun', fn () => response('Stub: /akun (Commit #6 — Steve)'))->name('account.index');

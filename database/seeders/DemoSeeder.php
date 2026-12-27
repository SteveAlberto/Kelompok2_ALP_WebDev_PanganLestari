<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreRating;
use App\Models\StoreReport;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $buyerRole = Role::where('name', 'buyer')->firstOrFail();
        $sellerRole = Role::where('name', 'seller')->firstOrFail();
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        $buyer = User::updateOrCreate(
            ['phone' => '6281345678910'],
            [
                'role_id' => $buyerRole->id,
                'name' => 'Rizky Saputra',
                'district' => 'Panakkukang',
                'password' => Hash::make('password123'),
            ]
        );

        $buyer2 = User::updateOrCreate(
            ['phone' => '6285211223344'],
            [
                'role_id' => $buyerRole->id,
                'name' => 'Fajar Ramadhan',
                'district' => 'Rappocini',
                'password' => Hash::make('password123'),
            ]
        );

        $sellerRani = User::updateOrCreate(
            ['phone' => '6281234567890'],
            [
                'role_id' => $sellerRole->id,
                'name' => 'Daeng Rani',
                'district' => 'Panakkukang',
                'password' => Hash::make('password123'),
            ]
        );

        $sellerBaji = User::updateOrCreate(
            ['phone' => '6281298765432'],
            [
                'role_id' => $sellerRole->id,
                'name' => 'Baji Minasa',
                'district' => 'Rappocini',
                'password' => Hash::make('password123'),
            ]
        );

        $sellerRahma = User::updateOrCreate(
            ['phone' => '6281355566677'],
            [
                'role_id' => $sellerRole->id,
                'name' => 'Hj. Rahma',
                'district' => 'Tamalate',
                'password' => Hash::make('password123'),
            ]
        );

        User::updateOrCreate(
            ['phone' => '6281111111111'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Admin PanganLestari',
                'district' => 'Ujung Pandang',
                'password' => Hash::make('password123'),
            ]
        );

        $storeRani = Store::updateOrCreate(
            ['user_id' => $sellerRani->id],
            [
                'store_name' => 'Lapak Daeng Rani',
                'address' => 'Pasar Terong Blok B, Makassar',
                'district' => 'Panakkukang',
                'pickup_hours' => '08:00-19:00 WITA',
                'maps_url' => 'https://maps.google.com/?q=Pasar+Terong+Makassar',
                'is_open' => true,
                'average_rating' => 5.00,
                'rating_count' => 1,
            ]
        );

        $storeBaji = Store::updateOrCreate(
            ['user_id' => $sellerBaji->id],
            [
                'store_name' => 'Kios Sayur Baji',
                'address' => 'Jl. Pengayoman No. 18, Makassar',
                'district' => 'Rappocini',
                'pickup_hours' => '08:00-20:00 WITA',
                'maps_url' => 'https://maps.google.com/?q=Pengayoman+Makassar',
                'is_open' => true,
                'average_rating' => 4.80,
                'rating_count' => 1,
            ]
        );

        $storeRahma = Store::updateOrCreate(
            ['user_id' => $sellerRahma->id],
            [
                'store_name' => 'Lapak Hj. Rahma',
                'address' => 'Pasar Toddopuli Blok A, Makassar',
                'district' => 'Tamalate',
                'pickup_hours' => '08:00-21:00 WITA',
                'maps_url' => 'https://maps.google.com/?q=Pasar+Toddopuli+Makassar',
                'is_open' => true,
                'average_rating' => 0.00,
                'rating_count' => 0,
            ]
        );

        $cats = Category::all()->keyBy('slug');

        $productsData = [
            [
                'store_id' => $storeRani->id,
                'name' => 'Tomat Merah Lokal',
                'unit' => '1 kg',
                'condition_note' => 'Bentuk kurang mulus',
                'description' => 'Kulit kurang mulus & ukuran campur, daging padat masih segar layak masak. Sebaiknya dimasak dalam 24 jam.',
                'original_price' => 14000,
                'discount_price' => 7500,
                'discount_percent' => 46,
                'stock' => 4,
                'pickup_start' => '08:00:00',
                'pickup_deadline' => '19:00:00',
                'status' => 'available',
                'category_slugs' => ['tomat-cabai', 'buah'],
            ],
            [
                'store_id' => $storeRani->id,
                'name' => 'Cabai Rawit Merah',
                'unit' => '500 gr',
                'condition_note' => 'Stok berlebih',
                'description' => 'Rasa pedas segar, sebagian kecil bertangkai lepas. Cocok untuk sambal atau bumbu giling.',
                'original_price' => 26000,
                'discount_price' => 16000,
                'discount_percent' => 38,
                'stock' => 5,
                'pickup_start' => '08:00:00',
                'pickup_deadline' => '19:00:00',
                'status' => 'available',
                'category_slugs' => ['tomat-cabai'],
            ],
            [
                'store_id' => $storeRani->id,
                'name' => 'Bawang Merah Enrekang',
                'unit' => '500 gr',
                'condition_note' => 'Ukuran campur',
                'description' => 'Bawang merah Enrekang ukuran kecil-sedang, aroma wangi siap tumis.',
                'original_price' => 16000,
                'discount_price' => 10000,
                'discount_percent' => 38,
                'stock' => 6,
                'pickup_start' => '08:00:00',
                'pickup_deadline' => '23:00:00',
                'status' => 'available',
                'category_slugs' => ['umbi-bumbu'],
            ],
            [
                'store_id' => $storeBaji->id,
                'name' => 'Wortel Lokal',
                'unit' => '500 gr',
                'condition_note' => 'Ukuran campur, segar',
                'description' => 'Ukuran campur hasil panen pagi, cocok untuk sup, tumis, atau kaldu sayur.',
                'original_price' => 9000,
                'discount_price' => 5000,
                'discount_percent' => 44,
                'stock' => 6,
                'pickup_start' => '08:00:00',
                'pickup_deadline' => '20:00:00',
                'status' => 'available',
                'category_slugs' => ['umbi-bumbu'],
            ],
            [
                'store_id' => $storeBaji->id,
                'name' => 'Bayam Hijau Segar',
                'unit' => '250 gr',
                'condition_note' => 'Segar dipetik pagi',
                'description' => 'Daun masih segar, segera bilas dan masak sayur bening dalam 12 jam.',
                'original_price' => 5000,
                'discount_price' => 3000,
                'discount_percent' => 40,
                'stock' => 5,
                'pickup_start' => '08:00:00',
                'pickup_deadline' => '18:00:00',
                'status' => 'available',
                'category_slugs' => ['sayur-daun'],
            ],
            [
                'store_id' => $storeRahma->id,
                'name' => 'Buncis Segar',
                'unit' => '500 gr',
                'condition_note' => 'Stok berlebih, layak tumis',
                'description' => 'Polong masih renyah dan hijau, sebaiknya diolah pada hari yang sama.',
                'original_price' => 11000,
                'discount_price' => 6000,
                'discount_percent' => 45,
                'stock' => 6,
                'pickup_start' => '08:00:00',
                'pickup_deadline' => '21:00:00',
                'status' => 'available',
                'category_slugs' => ['sayur-daun'],
            ],
            [
                'store_id' => $storeRahma->id,
                'name' => 'Paket Sayur Sop',
                'unit' => '500 gr',
                'condition_note' => 'Siap masak hari ini',
                'description' => 'Campuran wortel, buncis, kentang, dan seledri segar ukuran campur siap rebus.',
                'original_price' => 12000,
                'discount_price' => 6500,
                'discount_percent' => 46,
                'stock' => 4,
                'pickup_start' => '08:00:00',
                'pickup_deadline' => '21:00:00',
                'status' => 'available',
                'category_slugs' => ['paket-hemat', 'umbi-bumbu'],
            ],
        ];

        $seededProducts = [];
        foreach ($productsData as $item) {
            $categorySlugs = $item['category_slugs'];
            unset($item['category_slugs']);

            $product = Product::updateOrCreate(
                ['store_id' => $item['store_id'], 'name' => $item['name']],
                $item
            );

            $categoryIds = collect($categorySlugs)
                ->map(fn (string $slug) => $cats->get($slug)?->id)
                ->filter()
                ->values()
                ->all();

            $product->categories()->sync($categoryIds);
            $seededProducts[$item['name']] = $product;
        }

        $now = Carbon::now('Asia/Makassar');

        // Seed 2 historical orders so buyer impact, seller history, store rating, and admin report moderation work immediately
        $ratedOrder = Order::updateOrCreate(
            ['order_code' => 'PL-7388'],
            [
                'buyer_id' => $buyer->id,
                'store_id' => $storeRani->id,
                'total_price' => 15000,
                'status' => 'completed',
                'session_deadline_at' => $now->copy()->subDays(2)->setTime(19, 0),
                'pickup_expires_at' => $now->copy()->subDays(2)->setTime(10, 30),
                'is_extended' => false,
                'payment_method' => 'tunai',
                'verified_at' => $now->copy()->subDays(2)->setTime(10, 15),
                'cancelled_by' => null,
            ]
        );

        if ($ratedOrder->items()->count() === 0) {
            OrderItem::create([
                'order_id' => $ratedOrder->id,
                'product_id' => $seededProducts['Tomat Merah Lokal']->id,
                'product_name' => 'Tomat Merah Lokal',
                'unit' => '1 kg',
                'quantity' => 2,
                'original_price_at_order' => 14000,
                'price_at_order' => 7500,
                'weight_kg_per_unit' => 1.00,
                'pickup_start' => '08:00:00',
                'pickup_deadline' => '19:00:00',
            ]);
        }

        StoreRating::updateOrCreate(
            ['order_id' => $ratedOrder->id],
            [
                'store_id' => $storeRani->id,
                'buyer_id' => $buyer->id,
                'rating' => 5,
                'tags' => ['sesuai_foto', 'layak_masak', 'penjual_ramah'],
                'comment' => 'Kulit memang agak kurang mulus tapi dagingnya masih padat dan segar.',
                'created_at' => $now->copy()->subDays(2)->setTime(12, 0),
            ]
        );

        $unratedOrder = Order::updateOrCreate(
            ['order_code' => 'PL-7410'],
            [
                'buyer_id' => $buyer->id,
                'store_id' => $storeBaji->id,
                'total_price' => 10000,
                'status' => 'completed',
                'session_deadline_at' => $now->copy()->subDay()->setTime(20, 0),
                'pickup_expires_at' => $now->copy()->subDay()->setTime(10, 30),
                'is_extended' => false,
                'payment_method' => 'qris_lapak',
                'verified_at' => $now->copy()->subDay()->setTime(9, 45),
                'cancelled_by' => null,
            ]
        );

        if ($unratedOrder->items()->count() === 0) {
            OrderItem::create([
                'order_id' => $unratedOrder->id,
                'product_id' => $seededProducts['Wortel Lokal']->id,
                'product_name' => 'Wortel Lokal',
                'unit' => '500 gr',
                'quantity' => 2,
                'original_price_at_order' => 9000,
                'price_at_order' => 5000,
                'weight_kg_per_unit' => 0.50,
                'pickup_start' => '08:00:00',
                'pickup_deadline' => '20:00:00',
            ]);
        }

        $reportedOrder = Order::updateOrCreate(
            ['order_code' => 'PL-7468'],
            [
                'buyer_id' => $buyer2->id,
                'store_id' => $storeBaji->id,
                'total_price' => 5000,
                'status' => 'completed',
                'session_deadline_at' => $now->copy()->subDay()->setTime(20, 0),
                'pickup_expires_at' => $now->copy()->subDay()->setTime(11, 0),
                'is_extended' => false,
                'payment_method' => 'tunai',
                'verified_at' => $now->copy()->subDay()->setTime(10, 30),
                'cancelled_by' => null,
            ]
        );

        if ($reportedOrder->items()->count() === 0) {
            OrderItem::create([
                'order_id' => $reportedOrder->id,
                'product_id' => $seededProducts['Wortel Lokal']->id,
                'product_name' => 'Wortel Lokal',
                'unit' => '500 gr',
                'quantity' => 1,
                'original_price_at_order' => 9000,
                'price_at_order' => 5000,
                'weight_kg_per_unit' => 0.50,
                'pickup_start' => '08:00:00',
                'pickup_deadline' => '20:00:00',
            ]);
        }

        StoreRating::updateOrCreate(
            ['order_id' => $reportedOrder->id],
            [
                'store_id' => $storeBaji->id,
                'buyer_id' => $buyer2->id,
                'rating' => 5,
                'tags' => ['sesuai_foto', 'ambil_cepat'],
                'comment' => 'Pengambilan cepat dan harga hemat.',
                'created_at' => $now->copy()->subDay()->setTime(11, 15),
            ]
        );
        // Keep storeBaji rating consistent with seeded StoreRating
        $storeBaji->update(['average_rating' => 5.00, 'rating_count' => 1]);

        StoreReport::updateOrCreate(
            ['order_id' => $reportedOrder->id],
            [
                'store_id' => $storeBaji->id,
                'buyer_id' => $buyer2->id,
                'reviewed_by' => null,
                'reason' => 'foto_tidak_sesuai',
                'description' => 'Ukuran wortel di bagian bawah kemasan lebih kecil dari foto katalog.',
                'photo_path' => null,
                'status' => 'pending',
                'created_at' => $now->copy()->subHours(6),
            ]
        );
    }
}

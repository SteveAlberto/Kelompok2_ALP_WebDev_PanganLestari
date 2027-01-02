<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreReport;
use App\Models\User;
use App\Services\DomainException;
use App\Services\OrderService;
use App\Services\ProductService;
use App\Services\StoreReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class OrderAndStockFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $seller;
    private User $admin;
    private Store $store;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'buyer'], [
            'can_place_order' => true,
            'can_manage_store' => false,
            'can_view_reports' => false,
            'can_moderate_reports' => false,
        ]);
        Role::firstOrCreate(['name' => 'seller'], [
            'can_place_order' => false,
            'can_manage_store' => true,
            'can_view_reports' => false,
            'can_moderate_reports' => false,
        ]);
        Role::firstOrCreate(['name' => 'admin'], [
            'can_place_order' => false,
            'can_manage_store' => false,
            'can_view_reports' => true,
            'can_moderate_reports' => true,
        ]);

        $this->buyer = User::factory()->create(['password' => Hash::make('password123')]);
        $this->seller = User::factory()->seller()->create(['password' => Hash::make('password123')]);
        $this->admin = User::factory()->admin()->create(['password' => Hash::make('password123')]);

        $this->store = Store::create([
            'user_id' => $this->seller->id,
            'store_name' => 'Lapak Uji',
            'address' => 'Jl. Pengayoman No. 1',
            'district' => 'Panakkukang',
            'pickup_hours' => '08:00-23:55 WITA',
            'is_open' => true,
            'average_rating' => 0,
            'rating_count' => 0,
        ]);

        $this->category = Category::create([
            'name' => 'Tomat & Cabai',
            'slug' => 'tomat-cabai',
        ]);
    }

    private function createActiveProduct(array $overrides = []): Product
    {
        $now = Carbon::now('Asia/Makassar');
        $start = $now->copy()->subMinutes(30);
        if (! $start->isSameDay($now)) {
            $start = $now->copy()->startOfDay();
        }
        $deadline = $now->copy()->addMinutes(120);
        if (! $deadline->isSameDay($now)) {
            $deadline = $now->copy()->setTime(23, 59, 0);
        }

        $product = Product::create(array_merge([
            'store_id' => $this->store->id,
            'name' => 'Tomat Segar',
            'unit' => '1 kg',
            'condition_note' => 'Bentuk kurang mulus',
            'original_price' => 14000,
            'discount_price' => 7500,
            'discount_percent' => 46,
            'stock' => 5,
            'available_date' => $now->toDateString(),
            'pickup_start' => $start->format('H:i:s'),
            'pickup_deadline' => $deadline->format('H:i:s'),
            'status' => 'available',
            'manually_closed' => false,
        ], $overrides));

        $product->categories()->sync([$this->category->id]);

        return $product;
    }

    public function test_order_create_cancel_verify_and_expire_restore_stock(): void
    {
        $orderService = app(OrderService::class);
        $product = $this->createActiveProduct(['stock' => 4]);

        $order1 = $orderService->createOrder($this->buyer, [
            'store_id' => $this->store->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);
        $this->assertSame(2, $product->fresh()->stock);

        $orderService->cancelOrder($this->buyer, $order1->id);
        $this->assertSame('cancelled', $order1->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock);

        $order2 = $orderService->createOrder($this->buyer, [
            'store_id' => $this->store->id,
            'items' => [['product_id' => $product->id, 'quantity' => 4]],
        ]);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame('sold_out', $product->fresh()->status);

        $order2->update(['pickup_expires_at' => Carbon::now('Asia/Makassar')->subMinute()]);
        $expired = $orderService->expireOverdueOrders(storeId: $this->store->id);
        $this->assertSame(1, $expired);
        $this->assertSame('expired', $order2->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame('available', $product->fresh()->status);

        $order3 = $orderService->createOrder($this->buyer, [
            'store_id' => $this->store->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);
        $verified = $orderService->verifyOrderByCode($this->store, $order3->order_code, 'tunai');
        $this->assertSame('completed', $verified->status);
        $this->assertSame('tunai', $verified->payment_method);
    }

    public function test_manually_closed_product_is_not_reopened_by_cancelled_order(): void
    {
        $orderService = app(OrderService::class);
        $productService = app(ProductService::class);
        $product = $this->createActiveProduct(['stock' => 4]);

        $order = $orderService->createOrder($this->buyer, [
            'store_id' => $this->store->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $productService->updateProduct($product->fresh(), $this->store, ['status' => 'sold_out']);
        $this->assertTrue($product->fresh()->manually_closed);

        $orderService->cancelOrder($this->buyer, $order->id);
        $fresh = $product->fresh();
        $this->assertSame(4, $fresh->stock);
        $this->assertSame('sold_out', $fresh->status);
    }

    public function test_yesterday_product_is_hidden_unorderable_and_expired_including_sold_out(): void
    {
        $productService = app(ProductService::class);
        $orderService = app(OrderService::class);
        $yesterday = Carbon::today('Asia/Makassar')->subDay()->toDateString();

        $oldAvail = $this->createActiveProduct([
            'name' => 'Sayur Kemarin',
            'available_date' => $yesterday,
            'status' => 'available',
        ]);
        $oldSoldOut = $this->createActiveProduct([
            'name' => 'Habis Kemarin',
            'available_date' => $yesterday,
            'status' => 'sold_out',
            'stock' => 0,
        ]);

        $this->assertSame(0, $productService->listCatalog([], 20)->total());

        $caughtCode = null;
        try {
            $orderService->createOrder($this->buyer, [
                'store_id' => $this->store->id,
                'items' => [['product_id' => $oldAvail->id, 'quantity' => 1]],
            ]);
        } catch (DomainException $e) {
            $caughtCode = $e->errorCode();
        }
        $this->assertSame('PICKUP_WINDOW_CLOSED', $caughtCode);

        $expiredCount = $productService->expireOverdueProducts();
        $this->assertSame(2, $expiredCount);
        $this->assertSame('expired', $oldAvail->fresh()->status);
        $this->assertSame('expired', $oldSoldOut->fresh()->status);
    }

    public function test_edit_product_rejects_stale_expected_stock_after_order(): void
    {
        $productService = app(ProductService::class);
        $orderService = app(OrderService::class);
        $product = $this->createActiveProduct(['stock' => 10]);

        $orderService->createOrder($this->buyer, [
            'store_id' => $this->store->id,
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ]);

        $this->expectException(ValidationException::class);
        $productService->updateProduct($product, $this->store, [
            'discount_price' => 7000,
            'stock' => 10,
            'expected_stock' => 10,
        ]);
    }

    public function test_incompatible_pickup_windows_are_rejected_with_clear_error(): void
    {
        $orderService = app(OrderService::class);
        $morning = $this->createActiveProduct([
            'name' => 'Sesi Pagi',
            'pickup_start' => '08:00:00',
            'pickup_deadline' => '11:00:00',
        ]);
        $afternoon = $this->createActiveProduct([
            'name' => 'Sesi Sore',
            'pickup_start' => '13:00:00',
            'pickup_deadline' => '17:00:00',
        ]);

        $caughtCode = null;
        try {
            $orderService->createOrder($this->buyer, [
                'store_id' => $this->store->id,
                'items' => [
                    ['product_id' => $morning->id, 'quantity' => 1],
                    ['product_id' => $afternoon->id, 'quantity' => 1],
                ],
            ]);
        } catch (DomainException $e) {
            $caughtCode = $e->errorCode();
        }

        $this->assertSame('INCOMPATIBLE_PICKUP_WINDOWS', $caughtCode);
    }

    public function test_api_unauthenticated_and_profile_password_security(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'error_code' => 'UNAUTHENTICATED',
            ]);

        $token1 = $this->buyer->createToken('device-1')->plainTextToken;
        $this->buyer->createToken('device-2');

        $this->withToken($token1)
            ->patchJson('/api/v1/auth/profile', ['password' => 'newpass123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);

        $this->withToken($token1)
            ->patchJson('/api/v1/auth/profile', [
                'current_password' => 'password123',
                'password' => 'newpass123',
            ])
            ->assertOk();

        $this->assertSame(1, $this->buyer->tokens()->count());
    }

    public function test_web_edge_cases_and_report_immutability(): void
    {
        $this->get('/katalog?search[]=x&district[]=y')->assertOk();

        $this->get('/daftar/lapak')->assertRedirect(route('register', ['role' => 'seller']));

        $this->actingAs($this->seller)
            ->patch('/lapak/profil', [
                'store_name' => 'Lapak Uji',
                'district' => 'Panakkukang',
                'address' => 'Jl. Pengayoman',
                'pickup_hours' => 'teks sembarang',
            ])
            ->assertSessionHasErrors(['pickup_hours']);

        $order = Order::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'order_code' => 'PL-4455',
            'total_price' => 10000,
            'status' => 'completed',
            'session_deadline_at' => Carbon::now('Asia/Makassar'),
            'pickup_expires_at' => Carbon::now('Asia/Makassar'),
            'is_extended' => false,
        ]);

        $report = StoreReport::create([
            'order_id' => $order->id,
            'store_id' => $this->store->id,
            'buyer_id' => $this->buyer->id,
            'reason' => 'lapak_tutup',
            'description' => 'Lapak tutup saat datang',
            'status' => 'pending',
            'created_at' => Carbon::now('Asia/Makassar'),
        ]);

        $reviewService = app(StoreReviewService::class);
        $reviewService->moderateReport($this->admin, $report->id, 'resolved', 'Teguran', closeStore: true);
        $this->assertFalse($this->store->fresh()->is_open);

        $caughtCode = null;
        try {
            $reviewService->moderateReport($this->admin, $report->id, 'dismissed', 'Coba ubah');
        } catch (DomainException $e) {
            $caughtCode = $e->errorCode();
        }
        $this->assertSame('REPORT_ALREADY_MODERATED', $caughtCode);
    }

    public function test_rate_limited_auth_endpoints_work_without_500(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'phone' => $this->buyer->phone,
            'password' => 'wrongpassword',
        ])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'error_code' => 'INVALID_CREDENTIALS',
            ]);

        $this->postJson('/api/v1/auth/login', [
            'phone' => $this->buyer->phone,
            'password' => 'password123',
        ])->assertOk();
    }

    public function test_followup_audit_fixes_stock_verify_suspension_and_pickup_hours(): void
    {
        $product = $this->createActiveProduct(['stock' => 10]);

        $sellerToken = $this->seller->createToken('seller-api')->plainTextToken;
        $this->withToken($sellerToken)
            ->patchJson("/api/v1/seller/products/{$product->id}", ['stock' => 9])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['expected_stock']);

        $this->actingAs($this->seller)
            ->get('/lapak/verifikasi?order_code[]=x')
            ->assertOk();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Penjual Baru',
            'phone' => '089900112233',
            'password' => 'password123',
            'role' => 'seller',
            'store_name' => 'Lapak Test',
            'district' => 'Panakkukang',
            'address' => 'Jl. Pengayoman',
            'pickup_hours' => 'buka kapan saja',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pickup_hours']);

        $this->store->update(['is_open' => false, 'admin_suspended' => true]);
        $this->actingAs($this->seller)
            ->get('/lapak')
            ->assertOk()
            ->assertSee('Lapak dinonaktifkan sementara oleh Admin');

        $this->actingAs($this->seller)
            ->patch('/lapak/status', ['is_open' => 1])
            ->assertSessionHas('error');
        $this->assertFalse($this->store->fresh()->is_open);

        $this->actingAs($this->admin)
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('Cabut Penangguhan');

        $this->actingAs($this->admin)
            ->patch("/admin/stores/{$this->store->id}/unsuspend")
            ->assertSessionHas('success');
        $this->assertFalse($this->store->fresh()->admin_suspended);
        $this->assertFalse($this->store->fresh()->is_open);

        $this->actingAs($this->admin)
            ->patch("/admin/stores/{$this->store->id}/unsuspend")
            ->assertSessionHas('error');

        $this->actingAs($this->seller)
            ->patch('/lapak/status', ['is_open' => 1])
            ->assertSessionHas('success');
        $this->assertTrue($this->store->fresh()->is_open);

        $this->actingAs($this->seller)
            ->patch('/lapak/profil', [
                'store_name' => 'Lapak Uji',
                'district' => 'Panakkukang',
                'address' => 'Jl. Pengayoman',
                'pickup_hours' => ['08:00-19:00'],
            ])
            ->assertSessionHasErrors(['pickup_hours']);

        $sellerRole = Role::where('name', 'seller')->firstOrFail();
        $sellerRole->update(['can_manage_store' => false]);
        $this->assertFalse($this->seller->fresh()->load('role')->hasRole('seller'));
        $sellerRole->update(['can_manage_store' => true]);
        $this->assertTrue($this->seller->fresh()->load('role')->hasRole('seller'));
    }

    public function test_v4_audit_fixes_localization_bounds_cancel_cap_and_report_rules(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone', 'password'])
            ->assertSee('wajib diisi');

        $this->get('/bahan/99999999999999999999999')->assertNotFound();
        $this->getJson('/api/v1/products/99999999999999999999999')->assertNotFound();

        $this->postJson('/api/v1/auth/login', [
            'phone' => ['081234567890'],
            'password' => ['password123'],
        ])->assertStatus(422);

        $this->getJson('/api/v1/products?search[]=tomat&district[]=Panakkukang&sort[]=termurah')
            ->assertOk();

        $this->actingAs($this->seller)
            ->get('/lapak/riwayat?period[]=today&search[]=PL&status[]=completed')
            ->assertOk();

        $highStockProduct = $this->createActiveProduct(['stock' => 1002]);
        $sellerToken = $this->seller->createToken('seller-high-stock')->plainTextToken;
        $this->withToken($sellerToken)
            ->patchJson("/api/v1/seller/products/{$highStockProduct->id}", [
                'stock' => 500,
                'expected_stock' => 1002,
            ])
            ->assertOk();
        $this->assertSame(500, $highStockProduct->fresh()->stock);

        $orderService = app(OrderService::class);
        $expensiveProduct = $this->createActiveProduct([
            'name' => 'Bahan Premium',
            'original_price' => 2500000,
            'discount_price' => 2000000,
            'stock' => 60,
        ]);

        $totalErr = null;
        try {
            $orderService->createOrder($this->buyer, [
                'store_id' => $this->store->id,
                'items' => [['product_id' => $expensiveProduct->id, 'quantity' => 55]],
            ]);
        } catch (DomainException $e) {
            $totalErr = $e->errorCode();
        }
        $this->assertSame('ORDER_TOTAL_EXCEEDED', $totalErr);

        $cancelProduct = $this->createActiveProduct(['stock' => 20]);
        $extraActiveOrder = $orderService->createOrder($this->buyer, [
            'store_id' => $this->store->id,
            'items' => [['product_id' => $cancelProduct->id, 'quantity' => 1]],
        ]);
        $lastOrder = null;
        for ($i = 0; $i < 5; $i++) {
            $order = $orderService->createOrder($this->buyer, [
                'store_id' => $this->store->id,
                'items' => [['product_id' => $cancelProduct->id, 'quantity' => 1]],
            ]);
            $orderService->cancelOrder($this->buyer, $order->id);
            $lastOrder = $order;
        }

        $orderService->cancelOrder($this->buyer, $extraActiveOrder->id);
        $this->assertSame('cancelled', $extraActiveOrder->fresh()->status);

        $cancelCapErr = null;
        try {
            $orderService->createOrder($this->buyer, [
                'store_id' => $this->store->id,
                'items' => [['product_id' => $cancelProduct->id, 'quantity' => 1]],
            ]);
        } catch (DomainException $e) {
            $cancelCapErr = $e->errorCode();
        }
        $this->assertSame('DAILY_CANCEL_LIMIT_REACHED', $cancelCapErr);

        $reviewService = app(StoreReviewService::class);
        $invalidReasonThrown = false;
        try {
            $reviewService->submitReport($this->buyer, $lastOrder->id, [
                'reason' => 'bahan_busuk',
                'description' => 'Seharusnya ditolak untuk order batal',
            ]);
        } catch (ValidationException $e) {
            $invalidReasonThrown = array_key_exists('reason', $e->errors());
        }
        $this->assertTrue($invalidReasonThrown);

        $validReport = $reviewService->submitReport($this->buyer, $lastOrder->id, [
            'reason' => 'lapak_tutup',
            'description' => 'Lapak tutup saat hendak mengambil pesanan',
        ]);
        $this->assertSame('lapak_tutup', $validReport->reason);

        $this->actingAs($this->buyer, 'web')
            ->post('/keluar')
            ->assertSessionHas('clear_cart', true);
    }

    public function test_v5_audit_fixes_trusted_proxy_forms_pagination_and_4xx(): void
    {
        $this->assertNull(config('trustedproxy.proxies'));

        for ($i = 1; $i <= 10; $i++) {
            $this->withServerVariables(['HTTP_X_FORWARDED_FOR' => "198.51.100.{$i}"])
                ->postJson('/api/v1/auth/login', [
                    'phone' => $this->buyer->phone,
                    'password' => 'wrongpassword',
                ])
                ->assertStatus(401);
        }

        $this->withServerVariables(['HTTP_X_FORWARDED_FOR' => '198.51.100.99'])
            ->postJson('/api/v1/auth/login', [
                'phone' => $this->buyer->phone,
                'password' => 'wrongpassword',
            ])
            ->assertStatus(429)
            ->assertJson(['error_code' => 'TOO_MANY_REQUESTS']);

        $this->followingRedirects()
            ->from('/masuk')
            ->post('/masuk', ['phone' => ['081234567890'], 'password' => ['wrong']])
            ->assertOk();

        $this->followingRedirects()
            ->from('/daftar')
            ->post('/daftar', ['name' => ['Test'], 'phone' => ['0812'], 'role' => ['buyer'], 'password' => ['short']])
            ->assertOk();

        $this->actingAs($this->buyer, 'web')
            ->followingRedirects()
            ->from('/akun')
            ->patch('/akun/profil', ['name' => ['Test'], 'phone' => ['0812'], 'district' => ['Panakkukang']])
            ->assertOk();

        $this->actingAs($this->seller, 'web')
            ->followingRedirects()
            ->from('/lapak/produk/tambah')
            ->post('/lapak/produk', [
                'name' => ['Tomat'],
                'unit' => ['1 kg'],
                'stock' => ['5'],
                'original_price' => ['10000'],
                'discount_price' => ['5000'],
                'category_ids' => [['1']],
            ])
            ->assertOk();

        $products = [];
        for ($i = 1; $i <= 21; $i++) {
            $products[] = $this->createActiveProduct(['name' => "Bahan Uji {$i}"]);
        }

        $this->actingAs($this->seller, 'web')
            ->get('/lapak?page=2')
            ->assertOk()
            ->assertDontSee('dark:');

        $pageTwoProduct = $products[0];
        $this->actingAs($this->seller, 'web')
            ->followingRedirects()
            ->from('/lapak?page=2')
            ->delete("/lapak/produk/{$pageTwoProduct->id}")
            ->assertOk()
            ->assertSee('Stok bahan baku berhasil dihapus dari lapak.')
            ->assertDontSee('Belum ada stok bahan baku');

        $sellerToken = $this->seller->createToken('seller-dash-meta')->plainTextToken;
        $this->withToken($sellerToken)
            ->getJson('/api/v1/seller/dashboard?per_page=10')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 20)
            ->assertJsonPath('meta.last_page', 2);

        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertSee('(dan 1 kesalahan lainnya)')
            ->assertDontSee('more error');

        $this->get('/keluar')
            ->assertStatus(405)
            ->assertSee('Metode permintaan tidak diizinkan')
            ->assertDontSee('Oops! An Error Occurred');
    }

    public function test_v6_audit_fixes_cleared_old_inputs_errors_expired_cap_and_redirects(): void
    {
        $product = $this->createActiveProduct([
            'description' => 'Deskripsi lama unik',
            'original_price' => 15000,
            'discount_price' => 9000,
            'stock' => 10,
        ]);

        $this->actingAs($this->seller, 'web')
            ->followingRedirects()
            ->from("/lapak/produk/{$product->id}/edit")
            ->patch("/lapak/produk/{$product->id}", [
                'name' => 'Tomat Segar',
                'category_ids' => [$this->category->id],
                'unit' => '1 kg',
                'condition_note' => 'Bentuk kurang mulus',
                'description' => '',
                'original_price' => 10000,
                'discount_price' => 12000,
                'stock' => 10,
                'expected_stock' => 10,
                'pickup_start' => '08:00',
                'pickup_deadline' => '19:00',
                'status' => 'available',
            ])
            ->assertOk()
            ->assertDontSee('Deskripsi lama unik');

        $this->store->update(['maps_url' => 'https://maps.google.com/?q=pasar-terong-unik']);
        $this->actingAs($this->seller, 'web')
            ->followingRedirects()
            ->from('/lapak/akun')
            ->patch('/lapak/profil', [
                'store_name' => 'Lapak Uji',
                'district' => 'Panakkukang',
                'address' => 'Jl. Pengayoman',
                'pickup_hours' => 'teks-invalid',
                'maps_url' => '',
            ])
            ->assertOk()
            ->assertDontSee('value="https://maps.google.com/?q=pasar-terong-unik"', false);

        $storelessSeller = User::factory()->seller()->create(['password' => Hash::make('password123')]);
        $this->actingAs($storelessSeller, 'web')
            ->get('/lapak')
            ->assertStatus(403)
            ->assertSee('Akses ditolak')
            ->assertSee('Kembali ke Katalog');

        for ($i = 1; $i <= 10; $i++) {
            $this->post('/masuk', [
                'phone' => '089912345678',
                'password' => 'wrongpassword',
            ])->assertStatus(302);
        }
        $this->post('/masuk', [
            'phone' => '089912345678',
            'password' => 'wrongpassword',
        ])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak permintaan')
            ->assertSee('Kembali ke Katalog');

        $orderService = app(OrderService::class);
        $expProduct = $this->createActiveProduct(['stock' => 20]);
        $lastExpiredOrder = null;
        for ($i = 0; $i < 5; $i++) {
            $o = $orderService->createOrder($this->buyer, [
                'store_id' => $this->store->id,
                'items' => [['product_id' => $expProduct->id, 'quantity' => 1]],
            ]);
            $o->update(['pickup_expires_at' => Carbon::now('Asia/Makassar')->subMinute()]);
            $orderService->expireOverdueOrders(storeId: $this->store->id);
            $lastExpiredOrder = $o->fresh();
        }

        $expiredCapCode = null;
        try {
            $orderService->createOrder($this->buyer, [
                'store_id' => $this->store->id,
                'items' => [['product_id' => $expProduct->id, 'quantity' => 1]],
            ]);
        } catch (DomainException $e) {
            $expiredCapCode = $e->errorCode();
        }
        $this->assertSame('DAILY_CANCEL_LIMIT_REACHED', $expiredCapCode);

        $sellerToken = $this->seller->createToken('seller-v6-attr')->plainTextToken;
        $productErrRes = $this->withToken($sellerToken)
            ->postJson('/api/v1/seller/products', [
                'name' => '',
                'category_ids' => [999999],
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.name.0', 'Nama bahan wajib diisi.');
        $this->assertSame(
            'Kategori bahan yang dipilih tidak valid.',
            $productErrRes->json('errors')['category_ids.0'][0] ?? null
        );

        $this->getJson('/api/v1/endpoint-tidak-ada')
            ->assertStatus(404)
            ->assertJson([
                'status' => 'error',
                'error_code' => 'NOT_FOUND',
                'message' => 'Alamat atau data yang diminta tidak ditemukan.',
            ]);

        $this->getJson('/api/v1/auth/login')
            ->assertStatus(405)
            ->assertJson([
                'status' => 'error',
                'error_code' => 'METHOD_NOT_ALLOWED',
                'message' => 'Metode permintaan tidak diizinkan untuk alamat ini.',
            ]);

        $this->get('/katalog?page=99')
            ->assertRedirect(route('catalog.index', ['page' => 1]));

        $completedOrder = Order::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'order_code' => 'PL-9988',
            'total_price' => 9000,
            'status' => 'completed',
            'session_deadline_at' => Carbon::now('Asia/Makassar'),
            'pickup_expires_at' => Carbon::now('Asia/Makassar'),
            'is_extended' => false,
            'verified_at' => Carbon::now('Asia/Makassar'),
        ]);
        app(StoreReviewService::class)->submitRating($this->buyer, $completedOrder->id, [
            'rating' => 5,
            'comment' => 'Bagus',
        ]);

        $this->get("/toko/{$this->store->id}/ulasan?page=99")
            ->assertRedirect(route('stores.ratings', ['store' => $this->store->id, 'page' => 1]));

        $this->actingAs($this->seller, 'web')
            ->get('/lapak/riwayat?page=99')
            ->assertRedirect(route('seller.orders.history', ['page' => 1]));

        $freshBuyer = User::factory()->create(['password' => Hash::make('password123')]);
        $orderService->createOrder($freshBuyer, [
            'store_id' => $this->store->id,
            'items' => [['product_id' => $expProduct->id, 'quantity' => 1]],
        ]);
        $this->actingAs($freshBuyer, 'web')
            ->get('/pesanan')
            ->assertOk()
            ->assertSee('serverNowMs');
    }

    public function test_v7_audit_fixes_rating_lock_yesterday_expired_closed_store_and_api_errors(): void
    {
        $orderService = app(OrderService::class);
        $reviewService = app(StoreReviewService::class);

        $yesterday = Carbon::yesterday('Asia/Makassar')->setTime(15, 0, 0);
        for ($i = 1; $i <= 5; $i++) {
            Order::create([
                'buyer_id' => $this->buyer->id,
                'store_id' => $this->store->id,
                'order_code' => "PL-Y00{$i}",
                'total_price' => 7500,
                'status' => 'expired',
                'session_deadline_at' => $yesterday,
                'pickup_expires_at' => $yesterday,
                'is_extended' => false,
            ]);
        }

        $product = $this->createActiveProduct(['stock' => 20]);
        $todayOrder = $orderService->createOrder($this->buyer, [
            'store_id' => $this->store->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);
        $this->assertSame('ready_pickup', $todayOrder->status);

        $closedSeller = User::factory()->seller()->create(['password' => Hash::make('password123')]);
        $closedStore = Store::create([
            'user_id' => $closedSeller->id,
            'store_name' => 'Lapak Tutup',
            'address' => 'Jl. Pettarani',
            'district' => 'Panakkukang',
            'pickup_hours' => '08:00-23:55 WITA',
            'is_open' => true,
            'average_rating' => 0,
            'rating_count' => 0,
        ]);
        $closedProduct = $this->createActiveProduct([
            'store_id' => $closedStore->id,
            'name' => 'Bayam Segar',
            'stock' => 20,
        ]);
        $buyer2 = User::factory()->create(['password' => Hash::make('password123')]);
        for ($i = 0; $i < 5; $i++) {
            $o = $orderService->createOrder($buyer2, [
                'store_id' => $closedStore->id,
                'items' => [['product_id' => $closedProduct->id, 'quantity' => 1]],
            ]);
            $orderService->cancelOrder($buyer2, $o->id);
        }
        $closedStore->update(['is_open' => false]);

        $orderAfterClosedStore = $orderService->createOrder($buyer2, [
            'store_id' => $this->store->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);
        $this->assertSame('ready_pickup', $orderAfterClosedStore->status);

        $this->actingAs($buyer2, 'web')
            ->get('/pesanan')
            ->assertOk()
            ->assertSee('maks. 5 kali per hari');

        $scores = [5, 4, 3];
        foreach ($scores as $idx => $score) {
            $rater = User::factory()->create(['password' => Hash::make('password123')]);
            $doneOrder = Order::create([
                'buyer_id' => $rater->id,
                'store_id' => $this->store->id,
                'order_code' => 'PL-RT0' . ($idx + 1),
                'total_price' => 7500,
                'status' => 'completed',
                'session_deadline_at' => Carbon::now('Asia/Makassar'),
                'pickup_expires_at' => Carbon::now('Asia/Makassar'),
                'is_extended' => false,
                'verified_at' => Carbon::now('Asia/Makassar'),
            ]);
            $reviewService->submitRating($rater, $doneOrder->id, ['rating' => $score]);
        }
        $this->store->refresh();
        $this->assertSame(3, (int) $this->store->rating_count);
        $this->assertSame(4.0, (float) $this->store->average_rating);

        Route::post('/api/v1/_test/too-large', function () {
            throw new PostTooLargeException('The POST data is too large.');
        });
        Route::get('/api/v1/_test/server-error', function () {
            throw new RuntimeException('Simulated failure');
        });

        $this->postJson('/api/v1/_test/too-large')
            ->assertStatus(413)
            ->assertJson([
                'status' => 'error',
                'error_code' => 'PAYLOAD_TOO_LARGE',
                'message' => 'Ukuran data atau berkas yang dikirim terlalu besar.',
            ]);

        $this->getJson('/api/v1/_test/server-error')
            ->assertStatus(500)
            ->assertJson([
                'status' => 'error',
                'error_code' => 'SERVER_ERROR',
                'message' => 'Terjadi gangguan pada server. Silakan coba lagi nanti.',
            ]);
    }
}

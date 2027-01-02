<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Order\VerifyOrderRequest;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Requests\Store\UpdateStoreRequest;
use App\Http\Requests\Store\UpdateStoreStatusRequest;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Services\AuthService;
use App\Services\DomainException;
use App\Services\MediaStorageService;
use App\Services\OrderService;
use App\Services\ProductService;
use App\Services\StoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SellerWebController extends Controller
{
    public function __construct(
        private readonly StoreService $storeService,
        private readonly ProductService $productService,
        private readonly OrderService $orderService,
        private readonly MediaStorageService $mediaStorage,
        private readonly AuthService $authService,
    ) {}

    public function dashboard(Request $request): View|RedirectResponse
    {
        if ($request->query('tab') === 'riwayat') {
            return $this->history($request);
        }

        $store = $this->requireSellerStore($request);
        $summary = $this->storeService->getDashboardSummary($store);
        $productsPaginator = $this->productService->listSellerProducts($store, 20);

        if ($productsPaginator->currentPage() > $productsPaginator->lastPage() && $productsPaginator->total() > 0) {
            Session::reflash();

            return redirect()->route('seller.dashboard', array_merge(
                $request->query(),
                ['page' => $productsPaginator->lastPage()]
            ));
        }

        $products = collect($productsPaginator->items())
            ->map(fn (Product $p) => $this->formatProduct($p))
            ->all();

        return view('seller.dashboard', [
            'store' => $this->formatStore($store),
            'products' => $products,
            'productsPaginator' => $productsPaginator,
            'summary' => (object) $summary,
            'kpi' => (object) [
                'pending_orders' => $summary['pending_pickups'],
                'saved_kg_week' => $summary['saved_kg_this_week'],
                'active_products' => $summary['active_products'],
                'last_updated' => 'hari ini, ' . Carbon::now('Asia/Makassar')->format('H.i') . ' WITA',
            ],
        ]);
    }

    public function createProduct(Request $request): View
    {
        $store = $this->requireSellerStore($request);
        $pendingCount = $this->storeService->countPendingPickups($store);

        return view('seller.product-form', [
            'store' => $this->formatStore($store),
            'categories' => Category::orderBy('id')->get(),
            'pendingCount' => $pendingCount,
        ]);
    }

    public function storeProduct(StoreProductRequest $request): RedirectResponse
    {
        $store = $this->requireSellerStore($request);

        try {
            $product = $this->productService->createProduct(
                $store,
                $request->validated(),
                $request->file('photo'),
                $request->file('photo_2')
            );
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('seller.dashboard')
            ->with('success', "Stok \"{$product->name}\" berhasil ditayangkan di lapak.");
    }

    public function editProduct(Request $request, int $id): View
    {
        $store = $this->requireSellerStore($request);
        $product = Product::with(['categories'])
            ->where('store_id', $store->id)
            ->find($id);

        if (! $product) {
            abort(404);
        }

        $pendingCount = $this->storeService->countPendingPickups($store);

        return view('seller.product-form', [
            'store' => $this->formatStore($store),
            'categories' => Category::orderBy('id')->get(),
            'product' => $this->formatProduct($product),
            'pendingCount' => $pendingCount,
        ]);
    }

    public function updateProduct(UpdateProductRequest $request, int $id): RedirectResponse
    {
        $store = $this->requireSellerStore($request);
        $product = Product::find($id);
        if (! $product) {
            abort(404);
        }

        try {
            $this->productService->updateProduct(
                $product,
                $store,
                $request->validated(),
                $request->file('photo'),
                $request->file('photo_2')
            );
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($request->boolean('quick_status_only')) {
            return back()->with('success', 'Status stok produk berhasil diperbarui.');
        }

        return redirect()
            ->route('seller.dashboard')
            ->with('success', 'Perubahan stok bahan baku berhasil disimpan.');
    }

    public function destroyProduct(Request $request, int $id): RedirectResponse
    {
        $store = $this->requireSellerStore($request);
        $product = Product::find($id);
        if (! $product) {
            abort(404);
        }

        try {
            $this->productService->deleteProduct($product, $store);
        } catch (DomainException $e) {
            return back()
                ->with('error_code', $e->errorCode())
                ->with('error', $e->getMessage());
        }

        return back()->with('success', 'Stok bahan baku berhasil dihapus dari lapak.');
    }

    public function verify(Request $request): View
    {
        $store = $this->requireSellerStore($request);
        $this->orderService->expireOverdueOrders(storeId: $store->id);

        $pendingCollection = Order::with(['buyer', 'items'])
            ->where('store_id', $store->id)
            ->where('status', 'ready_pickup')
            ->orderBy('pickup_expires_at')
            ->get();

        $pendingOrders = $pendingCollection->map(fn (Order $o) => $this->formatPendingOrder($o))->all();

        $rawCode = $request->query('order_code', '');
        $code = is_scalar($rawCode) ? strtoupper(trim((string) $rawCode)) : '';
        $order = null;
        $lookupError = null;
        $lookupErrorMeta = null;

        if ($code !== '') {
            try {
                $found = $this->orderService->checkOrderByCode($store, $code);
                $order = $this->formatPendingOrder($found);
            } catch (DomainException $e) {
                $lookupError = $e->errorCode() === 'ORDER_NOT_FOUND' ? '404' : $e->errorCode();
                $meta = $e->meta();
                if ($meta !== []) {
                    $verifiedAt = isset($meta['verified_at'])
                        ? Carbon::parse($meta['verified_at'])->timezone('Asia/Makassar')->translatedFormat('d M Y, H.i') . ' WITA'
                        : null;
                    $paymentLabel = match ($meta['payment_method'] ?? null) {
                        'qris_lapak' => 'QRIS Lapak',
                        'tunai' => 'Tunai',
                        default => null,
                    };

                    $lookupErrorMeta = (object) [
                        'verified_at_label' => $verifiedAt,
                        'payment_method_label' => $paymentLabel,
                        'buyer_name' => $meta['buyer_name'] ?? null,
                        'item_summary' => $meta['item_summary'] ?? null,
                    ];
                }
            }
        }

        return view('seller.verify', [
            'store' => $this->formatStore($store),
            'order' => $order,
            'searchedCode' => $code,
            'lookupError' => $lookupError,
            'lookupErrorMeta' => $lookupErrorMeta,
            'pendingOrders' => $pendingOrders,
            'pendingCount' => count($pendingOrders),
        ]);
    }

    public function confirmVerify(VerifyOrderRequest $request, string $order_code): RedirectResponse
    {
        $store = $this->requireSellerStore($request);

        try {
            $order = $this->orderService->verifyOrderByCode(
                $store,
                $order_code,
                $request->validated('payment_method')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('seller.verify', ['order_code' => strtoupper(trim($order_code))])
                ->with('verify_error_code', $e->errorCode())
                ->with('error', $e->getMessage());
        }

        $methodLabel = $order->payment_method === 'qris_lapak' ? 'QRIS Lapak' : 'Tunai';

        return redirect()
            ->route('seller.verify')
            ->with('success', "Pesanan {$order->order_code} berhasil diverifikasi & lunas via {$methodLabel}.");
    }

    public function history(Request $request): View|RedirectResponse
    {
        $store = $this->requireSellerStore($request);

        $period = is_scalar($request->query('period')) ? (string) $request->query('period') : 'week';
        if (! in_array($period, ['today', 'week', 'month', 'all'], true)) {
            $period = 'week';
        }

        $statusFilter = is_scalar($request->query('status')) ? (string) $request->query('status') : 'all';
        if (! in_array($statusFilter, ['all', 'completed', 'expired', 'cancelled'], true)) {
            $statusFilter = 'all';
        }

        $rawSearch = $request->query('search') ?? $request->query('q', '');
        $searchQuery = is_scalar($rawSearch) ? trim((string) $rawSearch) : '';

        $result = $this->orderService->listSellerOrders($store, [
            'period' => $period,
            'status' => $statusFilter === 'all' ? 'history' : $statusFilter,
            'search' => $searchQuery,
        ], 50);

        if ($result['orders']->currentPage() > $result['orders']->lastPage() && $result['orders']->total() > 0) {
            Session::reflash();
            $targetRoute = $request->routeIs('seller.dashboard') ? 'seller.dashboard' : 'seller.orders.history';

            return redirect()->route($targetRoute, array_merge(
                $request->query(),
                ['page' => $result['orders']->lastPage()]
            ));
        }

        $kpiSummary = $this->storeService->getDashboardSummary($store);

        $orders = collect($result['orders']->items())->map(function (Order $o) {
            $createdAt = $o->created_at?->copy()->timezone('Asia/Makassar');
            $verifiedAt = $o->verified_at?->copy()->timezone('Asia/Makassar');

            $paymentLabel = match ($o->payment_method) {
                'qris_lapak' => 'QRIS Lapak',
                'tunai' => 'Tunai',
                default => null,
            };

            $footerNote = match ($o->status) {
                'completed' => 'Terverifikasi ' . ($verifiedAt ? $verifiedAt->format('H.i') . ' WITA' : ''),
                'expired' => 'Lewat batas 60 menit · Stok dikembalikan ke lapak',
                'cancelled' => 'Dibatalkan pembeli · Stok dikembalikan ke lapak',
                default => '',
            };

            return (object) [
                'order_code' => $o->order_code,
                'buyer_name' => $o->buyer?->name ?? 'Pembeli',
                'item_summary' => $o->items->map(fn (OrderItem $i) => "{$i->product_name} ({$i->unit}) × {$i->quantity}")->implode(', '),
                'desktop_item_summary' => $o->items->map(fn (OrderItem $i) => "{$i->product_name} ({$i->unit}) × {$i->quantity}")->implode(', '),
                'total_price' => (int) $o->total_price,
                'status' => $o->status,
                'payment_method_label' => $paymentLabel,
                'date_group' => $createdAt ? $createdAt->translatedFormat('d M Y') : '',
                'time_label' => $createdAt ? $createdAt->format('H.i') . ' WITA' : '',
                'desktop_time' => $createdAt ? $createdAt->translatedFormat('d M, H.i') . ' WITA' : '',
                'footer_note' => $footerNote,
            ];
        })->all();

        return view('seller.orders-history', [
            'store' => $this->formatStore($store),
            'period' => $period,
            'statusFilter' => $statusFilter,
            'searchQuery' => $searchQuery,
            'summary' => (object) $result['summary'],
            'kpi' => (object) [
                'pending_orders' => $kpiSummary['pending_pickups'],
                'saved_kg_week' => $kpiSummary['saved_kg_this_week'],
                'active_products' => $kpiSummary['active_products'],
            ],
            'orders' => $orders,
            'ordersPaginator' => $result['orders'],
        ]);
    }

    public function account(Request $request): View
    {
        $store = $this->requireSellerStore($request);
        $pendingCount = $this->storeService->countPendingPickups($store);

        return view('seller.account', [
            'store' => $this->formatStore($store),
            'sellerUser' => $request->user(),
            'pendingCount' => $pendingCount,
            'districts' => StoreService::MAKASSAR_DISTRICTS,
        ]);
    }

    public function updateUserAccount(UpdateProfileRequest $request): RedirectResponse
    {
        try {
            $this->authService->updateProfile($request->user(), $request->validated());
        } catch (ValidationException $e) {
            return back()->withInput($request->except('password'))->withErrors($e->errors());
        }

        return back()->with('success', 'Data akun & kata sandi penjual berhasil diperbarui.');
    }

    public function updateProfile(UpdateStoreRequest $request): RedirectResponse
    {
        $store = $this->requireSellerStore($request);

        try {
            $this->storeService->updateStore($store, $request->validated());
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return back()->with('success', 'Pengaturan profil & lokasi lapak berhasil diperbarui.');
    }

    public function updateStatus(UpdateStoreStatusRequest $request): RedirectResponse
    {
        $store = $this->requireSellerStore($request);

        try {
            $updated = $this->storeService->updateStatus($store, (bool) $request->validated('is_open'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            $updated->is_open
                ? 'Lapak dibuka! Pembeli kini dapat memesan stok bahan segar Anda.'
                : 'Lapak ditutup sementara. Stok Anda tidak akan muncul untuk pesanan baru.'
        );
    }

    private function requireSellerStore(Request $request): Store
    {
        $store = $request->user()?->store;
        if (! $store) {
            abort(403, 'Profil lapak penjual belum tersedia.');
        }

        $store->refresh();
        $store->loadMissing('user');

        return $store;
    }

    private function formatStore(Store $store): object
    {
        return (object) [
            'id' => $store->id,
            'slug' => (string) $store->id,
            'store_name' => $store->store_name,
            'address' => $store->address,
            'short_address' => Str::before($store->address, ','),
            'district' => $store->district,
            'phone' => $store->user?->phone ?? '',
            'pickup_hours' => $store->pickup_hours,
            'maps_url' => $store->maps_url,
            'is_open' => (bool) $store->is_open,
            'admin_suspended' => (bool) $store->admin_suspended,
            'average_rating' => (float) $store->average_rating,
            'rating_avg' => (float) $store->average_rating,
            'rating_count' => (int) $store->rating_count,
        ];
    }

    private function formatProduct(Product $product): object
    {
        $todayDate = Carbon::today('Asia/Makassar')->toDateString();
        $availableDate = $product->available_date?->toDateString();

        return (object) [
            'id' => $product->id,
            'name' => $product->name,
            'category_ids' => $product->categories->pluck('id')->all(),
            'category_names' => $product->categories->pluck('name')->all(),
            'unit' => $product->unit,
            'condition_note' => $product->condition_note,
            'description' => $product->description,
            'original_price' => (int) $product->original_price,
            'discount_price' => (int) $product->discount_price,
            'discount_percent' => (int) $product->discount_percent,
            'stock' => (int) $product->stock,
            'available_date' => $availableDate,
            'is_scheduled_tomorrow' => $availableDate !== null && $availableDate > $todayDate,
            'pickup_start' => substr((string) $product->pickup_start, 0, 5),
            'pickup_deadline' => substr((string) $product->pickup_deadline, 0, 5),
            'status' => $product->status,
            'sold_today' => (int) ($product->sold_today ?? 0),
            'has_active_orders' => (int) ($product->active_orders_count ?? 0) > 0,
            'photo_url' => $this->mediaStorage->url($product->photo_path),
            'photo_2_url' => $this->mediaStorage->url($product->photo_2_path),
        ];
    }

    private function formatPendingOrder(Order $order): object
    {
        $expiresAt = $order->pickup_expires_at?->copy()->timezone('Asia/Makassar');

        return (object) [
            'id' => $order->id,
            'order_code' => $order->order_code,
            'buyer_name' => $order->buyer?->name ?? 'Pembeli',
            'buyer_phone' => $order->buyer?->phone ?? '',
            'items' => $order->items->map(fn (OrderItem $i) => (object) [
                'product_name' => $i->product_name,
                'unit' => $i->unit,
                'quantity' => (int) $i->quantity,
            ])->all(),
            'item_summary' => $order->items->map(fn (OrderItem $i) => "{$i->product_name} ({$i->unit}) × {$i->quantity}")->implode(', '),
            'total_price' => (int) $order->total_price,
            'pickup_deadline_label' => $expiresAt ? $expiresAt->format('H.i') . ' WITA' : '',
            'is_extended' => (bool) $order->is_extended,
            'status' => 'pending',
        ];
    }
}

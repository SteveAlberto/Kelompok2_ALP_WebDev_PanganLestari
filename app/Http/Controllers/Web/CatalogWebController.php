<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\DomainException;
use App\Services\MediaStorageService;
use App\Services\ProductService;
use App\Services\StoreService;
use App\Support\WeightFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CatalogWebController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $district = trim((string) $request->query('district', ''));
        $categoryId = trim((string) $request->query('category_id', ''));
        $storeId = trim((string) $request->query('store_id', ''));
        $availableNow = $request->boolean('available_now');
        $sort = (string) $request->query('sort', 'newest');
        if (! in_array($sort, ['newest', 'cheapest', 'highest_discount', 'highest_rating'], true)) {
            $sort = 'newest';
        }

        $filters = [
            'search' => $search,
            'district' => $district,
            'category_id' => $categoryId,
            'store_id' => $storeId,
            'available_now' => $availableNow ? '1' : '',
            'sort' => $sort,
        ];

        $paginator = $this->productService->listCatalog($filters, 12);
        $paginator->through(fn (Product $product) => $this->formatProduct($product));

        $categories = Category::orderBy('id')->get()->map(fn (Category $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
        ])->all();

        $now = Carbon::now('Asia/Makassar');
        $activeOrderCount = $request->user()
            ? Order::where('buyer_id', $request->user()->id)
                ->where('status', 'ready_pickup')
                ->where('pickup_expires_at', '>', $now)
                ->count()
            : 0;

        $activeStoreCount = $this->productService->countActiveCatalogStores($filters);

        return view('buyer.catalog', [
            'products' => $paginator,
            'categories' => $categories,
            'districts' => StoreService::MAKASSAR_DISTRICTS,
            'activeOrderCount' => $activeOrderCount,
            'activeStoreCount' => $activeStoreCount,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, int $id): View
    {
        try {
            $productModel = $this->productService->getPublicProduct($id);
        } catch (DomainException) {
            abort(404);
        }

        $productModel->loadMissing('store.user');

        $now = Carbon::now('Asia/Makassar');
        $activeOrderCount = $request->user()
            ? Order::where('buyer_id', $request->user()->id)
                ->where('status', 'ready_pickup')
                ->where('pickup_expires_at', '>', $now)
                ->count()
            : 0;

        return view('buyer.product-detail', [
            'product' => $this->formatProduct($productModel),
            'activeOrderCount' => $activeOrderCount,
        ]);
    }

    private function formatProduct(Product $product): array
    {
        $photo1 = $this->mediaStorage->url($product->photo_path);
        $photo2 = $this->mediaStorage->url($product->photo_2_path);
        $store = $product->store;

        $now = Carbon::now('Asia/Makassar');
        $nowTime = $now->format('H:i:s');
        $todayDate = $now->toDateString();
        $createdAt = $product->created_at?->copy()->timezone('Asia/Makassar');

        $pickupStartFull = (string) $product->pickup_start;
        $pickupDeadlineFull = (string) $product->pickup_deadline;

        $isScheduledTomorrow = $createdAt !== null
            && $createdAt->toDateString() === $todayDate
            && $createdAt->format('H:i:s') >= $pickupDeadlineFull
            && $nowTime >= $pickupDeadlineFull;

        $isBeforeStart = ! $isScheduledTomorrow && $nowTime < $pickupStartFull;
        $isSessionClosed = ! $isScheduledTomorrow && $nowTime >= $pickupDeadlineFull;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'unit' => $product->unit,
            'stock' => (int) $product->stock,
            'stock_unit_label' => WeightFormatter::stockUnitLabel($product->unit),
            'weight_kg_per_unit' => WeightFormatter::kgPerUnit($product->unit),
            'original_price' => (int) $product->original_price,
            'discount_price' => (int) $product->discount_price,
            'discount_percent' => (int) $product->discount_percent,
            'condition_note' => $product->condition_note,
            'description' => $product->description,
            'pickup_start' => substr($pickupStartFull, 0, 5),
            'pickup_deadline' => substr($pickupDeadlineFull, 0, 5),
            'is_scheduled_tomorrow' => $isScheduledTomorrow,
            'is_before_start' => $isBeforeStart,
            'is_session_closed' => $isSessionClosed,
            'status' => $product->status,
            'photo_url' => $photo1,
            'photo_urls' => array_values(array_filter([$photo1, $photo2])),
            'categories' => $product->categories->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
            ])->all(),
            'store' => [
                'id' => $store?->id,
                'store_name' => $store?->store_name,
                'address' => $store?->address,
                'district' => $store?->district,
                'phone' => $store?->user?->phone,
                'pickup_hours' => $store?->pickup_hours,
                'maps_url' => $store?->maps_url,
                'is_open' => (bool) ($store?->is_open ?? false),
                'average_rating' => (float) ($store?->average_rating ?? 0),
                'rating_count' => (int) ($store?->rating_count ?? 0),
            ],
        ];
    }
}

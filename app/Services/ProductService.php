<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductService
{
    public function __construct(
        private readonly MediaStorageService $mediaStorage,
        private readonly StoreService $storeService,
    ) {}

    public function buildCatalogQuery(array $filters)
    {
        $now = Carbon::now('Asia/Makassar');
        $nowTime = $now->format('H:i:s');
        $todayDate = $now->toDateString();

        $query = Product::query()
            ->select('products.*')
            ->join('stores', 'stores.id', '=', 'products.store_id')
            ->with(['store.user', 'categories'])
            ->where('products.status', '!=', 'expired')
            ->where(function ($q) use ($todayDate, $nowTime) {
                $q->where('products.pickup_deadline', '>=', $nowTime)
                    ->orWhere(function ($tomorrow) use ($todayDate) {
                        $tomorrow->whereDate('products.created_at', $todayDate)
                            ->whereRaw('TIME(products.created_at) >= products.pickup_deadline');
                    });
            });

        if (! empty($filters['search'])) {
            $needle = '%' . mb_strtolower(trim((string) $filters['search'])) . '%';
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(products.name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(products.condition_note) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(stores.store_name) LIKE ?', [$needle]);
            });
        }

        if (! empty($filters['district'])) {
            $district = $this->storeService->matchDistrict((string) $filters['district']);
            if ($district !== null) {
                $query->whereRaw('LOWER(stores.district) = ?', [mb_strtolower($district)]);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $categoryIds = [];
        if (! empty($filters['category_ids']) && is_array($filters['category_ids'])) {
            $categoryIds = array_values(array_filter(array_map('intval', $filters['category_ids'])));
        } elseif (! empty($filters['category_id'])) {
            $categoryIds = [(int) $filters['category_id']];
        }

        if ($categoryIds !== []) {
            $query->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds));
        }

        if (! empty($filters['store_id'])) {
            $query->where('products.store_id', (int) $filters['store_id']);
        }

        $availableNow = filter_var($filters['available_now'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($availableNow) {
            $query->where('products.status', 'available')
                ->where('products.stock', '>', 0)
                ->where('stores.is_open', true)
                ->where('products.pickup_start', '<=', $nowTime)
                ->where('products.pickup_deadline', '>=', $nowTime);
        }

        $sort = (string) ($filters['sort'] ?? 'newest');
        match ($sort) {
            'cheapest' => $query->orderBy('products.discount_price')->orderByDesc('products.id'),
            'highest_discount' => $query->orderByDesc('products.discount_percent')->orderByDesc('products.id'),
            'highest_rating' => $query->orderByDesc('stores.average_rating')->orderByDesc('products.id'),
            default => $query->orderByDesc('products.created_at')->orderByDesc('products.id'),
        };

        return $query;
    }

    public function listCatalog(array $filters, int $limit = 15): LengthAwarePaginator
    {
        $limit = min(max($limit, 1), 50);

        return $this->buildCatalogQuery($filters)->paginate($limit);
    }

    public function countActiveCatalogStores(array $filters): int
    {
        return (int) $this->buildCatalogQuery($filters)
            ->where('stores.is_open', true)
            ->reorder()
            ->distinct('products.store_id')
            ->count('products.store_id');
    }

    public function getPublicProduct(int $productId): Product
    {
        $product = Product::with(['store.user', 'categories'])->find($productId);

        if (! $product) {
            throw new DomainException('PRODUCT_NOT_FOUND', 'Produk tidak ditemukan.', 404);
        }

        return $product;
    }

    public function listSellerProducts(Store $store)
    {
        $todayStart = Carbon::now('Asia/Makassar')->startOfDay();

        return Product::with(['categories', 'store'])
            ->withCount([
                'orderItems as active_orders_count' => fn ($q) => $q->whereHas(
                    'order',
                    fn ($oq) => $oq->where('status', 'ready_pickup')
                ),
            ])
            ->withSum([
                'orderItems as sold_today' => fn ($q) => $q->whereHas(
                    'order',
                    fn ($oq) => $oq->where('status', 'completed')
                        ->where('verified_at', '>=', $todayStart)
                ),
            ], 'quantity')
            ->where('store_id', $store->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function createProduct(
        Store $store,
        array $data,
        ?UploadedFile $photo = null,
        ?UploadedFile $photo2 = null
    ): Product {
        $this->validateBusinessRules($data);

        $stock = (int) $data['stock'];
        $requestedStatus = $data['status'] ?? ($stock === 0 ? 'sold_out' : 'available');
        if ($stock === 0 && $requestedStatus === 'available') {
            throw ValidationException::withMessages([
                'status' => ['Status tidak boleh available jika stok bernilai 0.'],
            ]);
        }
        $status = $stock === 0 ? 'sold_out' : $requestedStatus;

        $originalPrice = (int) $data['original_price'];
        $discountPrice = (int) $data['discount_price'];
        $discountPercent = max(1, (int) round((($originalPrice - $discountPrice) / $originalPrice) * 100));

        $photoPath = $photo ? $this->mediaStorage->upload($photo, 'products') : null;
        $photo2Path = $photo2 ? $this->mediaStorage->upload($photo2, 'products') : null;

        try {
            return DB::transaction(function () use (
                $store,
                $data,
                $stock,
                $status,
                $originalPrice,
                $discountPrice,
                $discountPercent,
                $photoPath,
                $photo2Path
            ) {
                $product = Product::create([
                    'store_id' => $store->id,
                    'name' => trim((string) $data['name']),
                    'unit' => $data['unit'],
                    'photo_path' => $photoPath,
                    'photo_2_path' => $photo2Path,
                    'condition_note' => trim((string) $data['condition_note']),
                    'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                    'original_price' => $originalPrice,
                    'discount_price' => $discountPrice,
                    'discount_percent' => $discountPercent,
                    'stock' => $stock,
                    'pickup_start' => $this->normalizeTime((string) $data['pickup_start']),
                    'pickup_deadline' => $this->normalizeTime((string) $data['pickup_deadline']),
                    'status' => $status,
                ]);

                $product->categories()->sync($data['category_ids']);

                return $product->load(['store', 'categories']);
            });
        } catch (\Throwable $e) {
            $this->mediaStorage->delete($photoPath);
            $this->mediaStorage->delete($photo2Path);
            throw $e;
        }
    }

    public function updateProduct(
        Product $product,
        Store $store,
        array $data,
        ?UploadedFile $photo = null,
        ?UploadedFile $photo2 = null
    ): Product {
        if ((int) $product->store_id !== (int) $store->id) {
            throw new DomainException('FORBIDDEN_PRODUCT', 'Produk ini bukan milik lapak Anda.', 403);
        }

        $merged = [
            'original_price' => $data['original_price'] ?? $product->original_price,
            'discount_price' => $data['discount_price'] ?? $product->discount_price,
            'pickup_start' => $data['pickup_start'] ?? $product->pickup_start,
            'pickup_deadline' => $data['pickup_deadline'] ?? $product->pickup_deadline,
        ];
        $this->validateBusinessRules($merged);

        $stock = array_key_exists('stock', $data) ? (int) $data['stock'] : (int) $product->stock;
        $requestedStatus = $data['status'] ?? $product->status;

        if ($stock === 0 && ($data['status'] ?? null) === 'available') {
            throw ValidationException::withMessages([
                'status' => ['Status tidak boleh available jika stok bernilai 0.'],
            ]);
        }

        if ($stock === 0 && $requestedStatus !== 'expired') {
            $status = 'sold_out';
        } elseif ($stock > 0 && $product->status === 'sold_out' && ! array_key_exists('status', $data)) {
            $status = 'available';
        } else {
            $status = $requestedStatus;
        }

        $originalPrice = (int) $merged['original_price'];
        $discountPrice = (int) $merged['discount_price'];
        $discountPercent = max(1, (int) round((($originalPrice - $discountPrice) / $originalPrice) * 100));

        $oldPhoto1 = $product->photo_path;
        $oldPhoto2 = $product->photo_2_path;
        $newPhoto1 = $photo ? $this->mediaStorage->upload($photo, 'products') : $oldPhoto1;
        $newPhoto2 = $photo2 ? $this->mediaStorage->upload($photo2, 'products') : $oldPhoto2;

        $removePhoto2 = filter_var($data['remove_photo_2'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (! $photo2 && $removePhoto2) {
            $newPhoto2 = null;
        }

        try {
            $updated = DB::transaction(function () use (
                $product,
                $data,
                $merged,
                $stock,
                $status,
                $originalPrice,
                $discountPrice,
                $discountPercent,
                $newPhoto1,
                $newPhoto2
            ) {
                $product->update([
                    'name' => array_key_exists('name', $data) ? trim((string) $data['name']) : $product->name,
                    'unit' => $data['unit'] ?? $product->unit,
                    'photo_path' => $newPhoto1,
                    'photo_2_path' => $newPhoto2,
                    'condition_note' => array_key_exists('condition_note', $data) ? trim((string) $data['condition_note']) : $product->condition_note,
                    'description' => array_key_exists('description', $data) ? (filled($data['description']) ? trim((string) $data['description']) : null) : $product->description,
                    'original_price' => $originalPrice,
                    'discount_price' => $discountPrice,
                    'discount_percent' => $discountPercent,
                    'stock' => $stock,
                    'pickup_start' => $this->normalizeTime((string) $merged['pickup_start']),
                    'pickup_deadline' => $this->normalizeTime((string) $merged['pickup_deadline']),
                    'status' => $status,
                ]);

                if (! empty($data['category_ids']) && is_array($data['category_ids'])) {
                    $product->categories()->sync($data['category_ids']);
                }

                return $product->fresh(['store', 'categories']);
            });
        } catch (\Throwable $e) {
            if ($photo && $newPhoto1 !== $oldPhoto1) {
                $this->mediaStorage->delete($newPhoto1);
            }
            if ($photo2 && $newPhoto2 !== $oldPhoto2) {
                $this->mediaStorage->delete($newPhoto2);
            }
            throw $e;
        }

        if ($photo && $oldPhoto1 && $oldPhoto1 !== $newPhoto1) {
            $this->mediaStorage->delete($oldPhoto1);
        }
        if (($photo2 || $removePhoto2) && $oldPhoto2 && $oldPhoto2 !== $newPhoto2) {
            $this->mediaStorage->delete($oldPhoto2);
        }

        return $updated;
    }

    public function deleteProduct(Product $product, Store $store): void
    {
        if ((int) $product->store_id !== (int) $store->id) {
            throw new DomainException('FORBIDDEN_PRODUCT', 'Produk ini bukan milik lapak Anda.', 403);
        }

        $hasActiveOrders = OrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('status', 'ready_pickup'))
            ->exists();

        if ($hasActiveOrders) {
            throw new DomainException(
                'PRODUCT_HAS_ACTIVE_ORDERS',
                'Produk tidak dapat dihapus karena masih memiliki pesanan aktif yang menunggu diambil pembeli.',
                409
            );
        }

        $product->delete();
    }

    public function expireOverdueProducts(): int
    {
        $now = Carbon::now('Asia/Makassar');
        $nowTime = $now->format('H:i:s');
        $todayDate = $now->toDateString();

        return Product::where('status', 'available')
            ->where('pickup_deadline', '<', $nowTime)
            ->whereNot(function ($q) use ($todayDate) {
                $q->whereDate('created_at', $todayDate)
                    ->whereRaw('TIME(created_at) >= pickup_deadline');
            })
            ->update(['status' => 'expired']);
    }

    private function validateBusinessRules(array $data): void
    {
        $originalPrice = (int) $data['original_price'];
        $discountPrice = (int) $data['discount_price'];

        if ($discountPrice >= $originalPrice) {
            throw ValidationException::withMessages([
                'discount_price' => ['Harga diskon harus lebih rendah daripada harga normal.'],
            ]);
        }

        $start = $this->normalizeTime((string) $data['pickup_start']);
        $deadline = $this->normalizeTime((string) $data['pickup_deadline']);

        if ($deadline <= $start) {
            throw ValidationException::withMessages([
                'pickup_deadline' => ['Batas jam pengambilan harus lebih akhir daripada jam mulai pengambilan.'],
            ]);
        }
    }

    private function normalizeTime(string $time): string
    {
        $trimmed = trim($time);

        return strlen($trimmed) === 5 ? "{$trimmed}:00" : $trimmed;
    }
}

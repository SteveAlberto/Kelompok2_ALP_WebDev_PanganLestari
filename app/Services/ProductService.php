<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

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
                $q->where('products.available_date', '>', $todayDate)
                    ->orWhere(function ($todayQuery) use ($todayDate, $nowTime) {
                        $todayQuery->where('products.available_date', '=', $todayDate)
                            ->where('products.pickup_deadline', '>=', $nowTime);
                    });
            });

        if (! empty($filters['ids'])) {
            $rawIds = is_array($filters['ids'])
                ? $filters['ids']
                : explode(',', (string) $filters['ids']);
            $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $rawIds), fn ($id) => $id > 0))), 0, 50);
            if ($ids !== []) {
                $query->whereIn('products.id', $ids);
            }
        }

        if (! empty($filters['search']) && is_scalar($filters['search'])) {
            $needle = '%' . mb_strtolower(trim((string) $filters['search'])) . '%';
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(products.name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(products.condition_note) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(stores.store_name) LIKE ?', [$needle]);
            });
        }

        if (! empty($filters['district']) && is_scalar($filters['district'])) {
            $district = $this->storeService->matchDistrict((string) $filters['district']);
            if ($district !== null) {
                $query->whereRaw('LOWER(stores.district) = ?', [mb_strtolower($district)]);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $categoryIds = [];
        if (! empty($filters['category_ids']) && is_array($filters['category_ids'])) {
            $categoryIds = array_values(array_filter(array_map(fn ($v) => is_scalar($v) ? (int) $v : 0, $filters['category_ids'])));
        } elseif (! empty($filters['category_id']) && is_scalar($filters['category_id'])) {
            $categoryIds = [(int) $filters['category_id']];
        }

        if ($categoryIds !== []) {
            $query->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds));
        }

        if (! empty($filters['store_id']) && is_scalar($filters['store_id'])) {
            $query->where('products.store_id', (int) $filters['store_id']);
        }

        $availableNow = is_scalar($filters['available_now'] ?? false)
            && filter_var($filters['available_now'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($availableNow) {
            $query->where('products.status', 'available')
                ->where('products.stock', '>', 0)
                ->where('products.available_date', '=', $todayDate)
                ->where('stores.is_open', true)
                ->where('products.pickup_start', '<=', $nowTime)
                ->where('products.pickup_deadline', '>=', $nowTime);
        }

        $sort = is_scalar($filters['sort'] ?? null) ? (string) $filters['sort'] : 'newest';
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

    public function listSellerProducts(Store $store, int $limit = 20): LengthAwarePaginator
    {
        $todayStart = Carbon::now('Asia/Makassar')->startOfDay();
        $limit = min(max($limit, 1), 50);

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
            ->paginate($limit);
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
        $normalizedStart = $this->normalizeTime((string) $data['pickup_start']);
        $normalizedDeadline = $this->normalizeTime((string) $data['pickup_deadline']);
        $availableDate = $this->resolveAvailableDate($normalizedDeadline);
        $manuallyClosed = $status === 'sold_out' && $stock > 0;

        $photoPath = $photo ? $this->uploadMediaSafely($photo, 'products') : null;
        try {
            $photo2Path = $photo2 ? $this->uploadMediaSafely($photo2, 'products') : null;
        } catch (\Throwable $e) {
            $this->deleteMediaQuietly($photoPath);
            throw $e;
        }

        try {
            return DB::transaction(function () use (
                $store,
                $data,
                $stock,
                $status,
                $manuallyClosed,
                $availableDate,
                $normalizedStart,
                $normalizedDeadline,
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
                    'available_date' => $availableDate,
                    'pickup_start' => $normalizedStart,
                    'pickup_deadline' => $normalizedDeadline,
                    'status' => $status,
                    'manually_closed' => $manuallyClosed,
                ]);

                $product->categories()->sync($data['category_ids']);

                return $product->load(['store', 'categories']);
            });
        } catch (\Throwable $e) {
            $this->deleteMediaQuietly($photoPath);
            $this->deleteMediaQuietly($photo2Path);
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

        $originalPrice = (int) $merged['original_price'];
        $discountPrice = (int) $merged['discount_price'];
        $discountPercent = max(1, (int) round((($originalPrice - $discountPrice) / $originalPrice) * 100));
        $normalizedStart = $this->normalizeTime((string) $merged['pickup_start']);
        $normalizedDeadline = $this->normalizeTime((string) $merged['pickup_deadline']);

        $oldPhoto1 = $product->photo_path;
        $oldPhoto2 = $product->photo_2_path;
        $newPhoto1 = $photo ? $this->uploadMediaSafely($photo, 'products') : $oldPhoto1;
        try {
            $newPhoto2 = $photo2 ? $this->uploadMediaSafely($photo2, 'products') : $oldPhoto2;
        } catch (\Throwable $e) {
            if ($photo && $newPhoto1 !== $oldPhoto1) {
                $this->deleteMediaQuietly($newPhoto1);
            }
            throw $e;
        }

        $removePhoto2 = filter_var($data['remove_photo_2'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (! $photo2 && $removePhoto2) {
            $newPhoto2 = null;
        }

        try {
            $updated = DB::transaction(function () use (
                $product,
                $data,
                $normalizedStart,
                $normalizedDeadline,
                $originalPrice,
                $discountPrice,
                $discountPercent,
                $newPhoto1,
                $newPhoto2
            ) {
                $locked = Product::where('id', $product->id)->lockForUpdate()->first();
                if (! $locked) {
                    throw new DomainException('PRODUCT_NOT_FOUND', 'Produk tidak ditemukan atau sudah dihapus.', 404);
                }

                if (array_key_exists('stock', $data)) {
                    if (! array_key_exists('expected_stock', $data) || $data['expected_stock'] === null || $data['expected_stock'] === '') {
                        throw ValidationException::withMessages([
                            'expected_stock' => ['Stok awal (expected_stock) wajib disertakan saat mengubah jumlah stok.'],
                        ]);
                    }

                    if ((int) $locked->stock !== (int) $data['expected_stock']) {
                        throw ValidationException::withMessages([
                            'stock' => ["Stok produk sudah berubah menjadi {$locked->stock} karena ada transaksi baru. Jumlah stok telah diperbarui, silakan periksa ulang lalu simpan kembali."],
                        ]);
                    }
                }

                $stock = array_key_exists('stock', $data) ? (int) $data['stock'] : (int) $locked->stock;
                $requestedStatus = $data['status'] ?? $locked->status;

                if ($stock === 0 && ($data['status'] ?? null) === 'available') {
                    throw ValidationException::withMessages([
                        'status' => ['Status tidak boleh available jika stok bernilai 0.'],
                    ]);
                }

                if ($stock === 0 && $requestedStatus !== 'expired') {
                    $status = 'sold_out';
                } elseif ($stock > 0 && $locked->status === 'sold_out' && ! array_key_exists('status', $data)) {
                    $status = 'available';
                } else {
                    $status = $requestedStatus;
                }

                $manuallyClosed = $status === 'sold_out' && $stock > 0;
                $availableDate = $locked->available_date?->toDateString()
                    ?? $this->resolveAvailableDate($normalizedDeadline);

                if (
                    $status === 'available'
                    && (
                        $locked->status === 'expired'
                        || $locked->status === 'sold_out'
                        || $availableDate < Carbon::today('Asia/Makassar')->toDateString()
                        || array_key_exists('pickup_deadline', $data)
                    )
                ) {
                    $availableDate = $this->resolveAvailableDate($normalizedDeadline);
                }

                $locked->update([
                    'name' => array_key_exists('name', $data) ? trim((string) $data['name']) : $locked->name,
                    'unit' => $data['unit'] ?? $locked->unit,
                    'photo_path' => $newPhoto1,
                    'photo_2_path' => $newPhoto2,
                    'condition_note' => array_key_exists('condition_note', $data) ? trim((string) $data['condition_note']) : $locked->condition_note,
                    'description' => array_key_exists('description', $data) ? (filled($data['description']) ? trim((string) $data['description']) : null) : $locked->description,
                    'original_price' => $originalPrice,
                    'discount_price' => $discountPrice,
                    'discount_percent' => $discountPercent,
                    'stock' => $stock,
                    'available_date' => $availableDate,
                    'pickup_start' => $normalizedStart,
                    'pickup_deadline' => $normalizedDeadline,
                    'status' => $status,
                    'manually_closed' => $manuallyClosed,
                ]);

                if (! empty($data['category_ids']) && is_array($data['category_ids'])) {
                    $locked->categories()->sync($data['category_ids']);
                }

                return $locked->fresh(['store', 'categories']);
            });
        } catch (\Throwable $e) {
            if ($photo && $newPhoto1 !== $oldPhoto1) {
                $this->deleteMediaQuietly($newPhoto1);
            }
            if ($photo2 && $newPhoto2 !== $oldPhoto2) {
                $this->deleteMediaQuietly($newPhoto2);
            }
            throw $e;
        }

        if ($photo && $oldPhoto1 && $oldPhoto1 !== $newPhoto1) {
            $this->deleteMediaQuietly($oldPhoto1);
        }
        if (($photo2 || $removePhoto2) && $oldPhoto2 && $oldPhoto2 !== $newPhoto2) {
            $this->deleteMediaQuietly($oldPhoto2);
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

        return Product::whereIn('status', ['available', 'sold_out'])
            ->where(function ($q) use ($todayDate, $nowTime) {
                $q->where('available_date', '<', $todayDate)
                    ->orWhere(function ($todayQuery) use ($todayDate, $nowTime) {
                        $todayQuery->where('available_date', '=', $todayDate)
                            ->where('pickup_deadline', '<', $nowTime);
                    });
            })
            ->update([
                'status' => 'expired',
                'manually_closed' => false,
            ]);
    }

    private function resolveAvailableDate(string $normalizedDeadline): string
    {
        $now = Carbon::now('Asia/Makassar');

        return $now->format('H:i:s') >= $normalizedDeadline
            ? $now->copy()->addDay()->toDateString()
            : $now->toDateString();
    }

    private function uploadMediaSafely(UploadedFile $file, string $folder): string
    {
        try {
            return $this->mediaStorage->upload($file, $folder);
        } catch (ConnectionException|RuntimeException $e) {
            Log::error('Media upload failed', ['folder' => $folder, 'error' => $e->getMessage()]);
            throw new DomainException(
                'MEDIA_UPLOAD_FAILED',
                'Gagal mengunggah foto ke penyimpanan. Silakan coba lagi beberapa saat.',
                503
            );
        }
    }

    private function deleteMediaQuietly(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        try {
            $this->mediaStorage->delete($path);
        } catch (\Throwable $e) {
            Log::warning('Media cleanup delete failed', ['path' => $path, 'error' => $e->getMessage()]);
        }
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

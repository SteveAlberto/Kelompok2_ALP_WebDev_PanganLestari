<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\WeightFormatter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderService
{
    public const MAX_ACTIVE_ORDERS = 5;

    public const MAX_DAILY_CANCELLATIONS = 5;

    public const MAX_ORDER_TOTAL_PRICE = 100000000;

    public const PICKUP_DURATION_MINUTES = 60;

    public const EXTEND_MINUTES = 45;

    public const EXTEND_WINDOW_MINUTES = 15;

    public function expireOverdueOrders(?int $buyerId = null, ?int $storeId = null): int
    {
        $now = Carbon::now('Asia/Makassar');

        $existsQuery = Order::where('status', 'ready_pickup')
            ->where('pickup_expires_at', '<=', $now);

        if ($buyerId !== null) {
            $existsQuery->where('buyer_id', $buyerId);
        }
        if ($storeId !== null) {
            $existsQuery->where('store_id', $storeId);
        }

        if (! $existsQuery->exists()) {
            return 0;
        }

        return DB::transaction(function () use ($now, $buyerId, $storeId) {
            $query = Order::where('status', 'ready_pickup')
                ->where('pickup_expires_at', '<=', $now)
                ->with('items')
                ->orderBy('id')
                ->lockForUpdate();

            if ($buyerId !== null) {
                $query->where('buyer_id', $buyerId);
            }
            if ($storeId !== null) {
                $query->where('store_id', $storeId);
            }

            $overdueOrders = $query->get();

            foreach ($overdueOrders as $order) {
                $order->update([
                    'status' => 'expired',
                    'cancelled_by' => null,
                ]);

                $this->restoreOrderStock($order);
            }

            return $overdueOrders->count();
        });
    }

    public function createOrder(User $buyer, array $data): Order
    {
        $storeId = (int) $data['store_id'];
        $this->expireOverdueOrders(buyerId: $buyer->id);
        $this->expireOverdueOrders(storeId: $storeId);

        $rawItems = $data['items'] ?? [];

        $quantitiesByProduct = [];
        foreach ($rawItems as $row) {
            $pid = (int) $row['product_id'];
            $qty = (int) $row['quantity'];
            $quantitiesByProduct[$pid] = ($quantitiesByProduct[$pid] ?? 0) + $qty;
        }

        ksort($quantitiesByProduct);
        $productIds = array_keys($quantitiesByProduct);

        return DB::transaction(function () use ($buyer, $storeId, $quantitiesByProduct, $productIds) {
            User::where('id', $buyer->id)->lockForUpdate()->first();

            $activeCount = Order::where('buyer_id', $buyer->id)
                ->where('status', 'ready_pickup')
                ->count();

            if ($activeCount >= self::MAX_ACTIVE_ORDERS) {
                throw new DomainException(
                    'MAX_ACTIVE_ORDERS',
                    'Maksimal 5 pesanan aktif sekaligus.',
                    400
                );
            }

            $todayStart = Carbon::now('Asia/Makassar')->startOfDay();
            $todayAbandoned = Order::where('buyer_id', $buyer->id)
                ->whereHas('store', fn ($sq) => $sq->where('is_open', true))
                ->where(function ($q) use ($todayStart) {
                    $q->where(function ($sub) use ($todayStart) {
                        $sub->where('status', 'cancelled')
                            ->where('cancelled_by', 'buyer')
                            ->where('updated_at', '>=', $todayStart);
                    })->orWhere(function ($sub) use ($todayStart) {
                        $sub->where('status', 'expired')
                            ->where('pickup_expires_at', '>=', $todayStart);
                    });
                })
                ->count();

            if ($todayAbandoned >= self::MAX_DAILY_CANCELLATIONS) {
                throw new DomainException(
                    'DAILY_CANCEL_LIMIT_REACHED',
                    'Batas pembatalan atau pesanan kedaluwarsa hari ini (maks. 5 kali) telah tercapai. Silakan pesan kembali besok.',
                    429
                );
            }

            $store = Store::where('id', $storeId)->lockForUpdate()->first();
            if (! $store) {
                throw new DomainException('STORE_NOT_FOUND', 'Lapak tidak ditemukan.', 404);
            }

            if (! $store->is_open) {
                throw new DomainException(
                    'STORE_CLOSED',
                    'Lapak sedang tutup dan belum menerima pesanan baru.',
                    400
                );
            }

            $products = Product::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $now = Carbon::now('Asia/Makassar');
            $todayDate = $now->toDateString();
            $totalPrice = 0;
            $maxPickupStart = null;
            $minPickupDeadline = null;
            $itemsToInsert = [];

            foreach ($quantitiesByProduct as $productId => $qty) {
                $product = $products->get($productId);

                if (! $product) {
                    throw new DomainException(
                        'PRODUCT_NOT_FOUND',
                        'Salah satu bahan baku tidak ditemukan atau sudah dihapus.',
                        404
                    );
                }

                if ((int) $product->store_id !== $storeId) {
                    throw new DomainException(
                        'DIFFERENT_STORE_ITEMS',
                        'Semua bahan dalam satu pesanan harus berasal dari lapak yang sama.',
                        422
                    );
                }

                if ($product->available_date !== null) {
                    $productDate = $product->available_date->toDateString();
                    if ($productDate < $todayDate) {
                        throw new DomainException(
                            'PICKUP_WINDOW_CLOSED',
                            "Sesi pengambilan {$product->name} sudah berakhir pada tanggal sebelumnya.",
                            400
                        );
                    }
                    if ($productDate > $todayDate) {
                        $dateFormatted = $product->available_date->format('d/m/Y');
                        throw new DomainException(
                            'PICKUP_NOT_STARTED',
                            "Stok {$product->name} baru tersedia mulai tanggal {$dateFormatted}.",
                            400
                        );
                    }
                }

                if ($product->status !== 'available' || (int) $product->stock < $qty) {
                    throw new DomainException(
                        'INSUFFICIENT_STOCK',
                        "Stok {$product->name} tidak mencukupi (tersisa {$product->stock}).",
                        422
                    );
                }

                $startString = (string) $product->pickup_start;
                if ($maxPickupStart === null || $startString > $maxPickupStart) {
                    $maxPickupStart = $startString;
                }

                $deadlineString = (string) $product->pickup_deadline;
                if ($minPickupDeadline === null || $deadlineString < $minPickupDeadline) {
                    $minPickupDeadline = $deadlineString;
                }

                $newStock = (int) $product->stock - $qty;
                $product->stock = $newStock;
                if ($newStock === 0) {
                    $product->status = 'sold_out';
                    $product->manually_closed = false;
                }
                $product->save();

                $totalPrice += (int) $product->discount_price * $qty;

                $itemsToInsert[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit' => $product->unit,
                    'quantity' => $qty,
                    'original_price_at_order' => (int) $product->original_price,
                    'price_at_order' => (int) $product->discount_price,
                    'weight_kg_per_unit' => WeightFormatter::kgPerUnit($product->unit),
                    'pickup_start' => $product->pickup_start,
                    'pickup_deadline' => $product->pickup_deadline,
                ];
            }

            if ($totalPrice > self::MAX_ORDER_TOTAL_PRICE) {
                throw new DomainException(
                    'ORDER_TOTAL_EXCEEDED',
                    'Total pesanan melebihi batas transaksi maksimal (Rp 100.000.000).',
                    422
                );
            }

            if ((string) $maxPickupStart >= (string) $minPickupDeadline) {
                throw new DomainException(
                    'INCOMPATIBLE_PICKUP_WINDOWS',
                    'Jam pengambilan bahan di keranjang tidak saling bertemu. Pisahkan pesanan untuk sesi yang berbeda.',
                    422
                );
            }

            $sessionStartAt = Carbon::today('Asia/Makassar')
                ->setTimeFromTimeString((string) $maxPickupStart);

            if ($now->lessThan($sessionStartAt)) {
                $startFormatted = substr((string) $maxPickupStart, 0, 5);
                throw new DomainException(
                    'PICKUP_NOT_STARTED',
                    "Sesi pengambilan bahan yang dipilih baru dimulai pukul {$startFormatted} WITA.",
                    400
                );
            }

            $sessionDeadlineAt = Carbon::today('Asia/Makassar')
                ->setTimeFromTimeString((string) $minPickupDeadline);

            if ($sessionDeadlineAt->lessThanOrEqualTo($now)) {
                throw new DomainException(
                    'PICKUP_WINDOW_CLOSED',
                    'Batas waktu pengambilan untuk bahan yang dipilih sudah berakhir hari ini.',
                    400
                );
            }

            $sixtyMinutesFromNow = $now->copy()->addMinutes(self::PICKUP_DURATION_MINUTES);
            $pickupExpiresAt = $sixtyMinutesFromNow->lessThan($sessionDeadlineAt)
                ? $sixtyMinutesFromNow
                : $sessionDeadlineAt->copy();

            $order = null;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                try {
                    $order = Order::create([
                        'buyer_id' => $buyer->id,
                        'store_id' => $store->id,
                        'order_code' => $this->generateUniqueOrderCode(),
                        'total_price' => $totalPrice,
                        'status' => 'ready_pickup',
                        'session_deadline_at' => $sessionDeadlineAt,
                        'pickup_expires_at' => $pickupExpiresAt,
                        'is_extended' => false,
                        'payment_method' => null,
                        'verified_at' => null,
                        'cancelled_by' => null,
                    ]);
                    break;
                } catch (UniqueConstraintViolationException $e) {
                    if ($attempt === 4) {
                        throw $e;
                    }
                } catch (QueryException $e) {
                    if ((string) $e->getCode() !== '23000' || $attempt === 4) {
                        throw $e;
                    }
                }
            }

            foreach ($itemsToInsert as $itemRow) {
                $itemRow['order_id'] = $order->id;
                OrderItem::create($itemRow);
            }

            return $order->load(['store.user', 'items.product', 'rating', 'report']);
        }, 3);
    }

    public function listBuyerOrders(User $buyer, mixed $status = null, int $limit = 20, string $pageName = 'page'): LengthAwarePaginator
    {
        $this->expireOverdueOrders(buyerId: $buyer->id);

        $limit = min(max($limit, 1), 50);
        $statusValue = is_scalar($status) ? (string) $status : null;

        $query = Order::with(['store.user', 'items.product', 'rating', 'report'])
            ->where('buyer_id', $buyer->id);

        if ($statusValue === 'active' || $statusValue === 'ready_pickup') {
            $query->where('status', 'ready_pickup');
        } elseif ($statusValue === 'history') {
            $query->whereIn('status', ['completed', 'cancelled', 'expired']);
        } elseif (in_array($statusValue, ['completed', 'cancelled', 'expired'], true)) {
            $query->where('status', $statusValue);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate($limit, ['*'], $pageName);
    }

    public function getBuyerOrder(User $buyer, int $orderId): Order
    {
        $this->expireOverdueOrders(buyerId: $buyer->id);

        $order = Order::with(['store.user', 'items.product', 'rating', 'report'])->find($orderId);

        if (! $order) {
            throw new DomainException('ORDER_NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
        }

        if ((int) $order->buyer_id !== (int) $buyer->id) {
            throw new DomainException('FORBIDDEN_ORDER', 'Pesanan ini bukan milik Anda.', 403);
        }

        return $order;
    }

    public function extendOrder(User $buyer, int $orderId): Order
    {
        $this->expireOverdueOrders(buyerId: $buyer->id);

        return DB::transaction(function () use ($buyer, $orderId) {
            $order = Order::where('id', $orderId)->lockForUpdate()->first();

            if (! $order) {
                throw new DomainException('ORDER_NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
            }

            if ((int) $order->buyer_id !== (int) $buyer->id) {
                throw new DomainException('FORBIDDEN_ORDER', 'Pesanan ini bukan milik Anda.', 403);
            }

            if ($order->status !== 'ready_pickup') {
                throw new DomainException(
                    'ORDER_NOT_ACTIVE',
                    'Hanya pesanan aktif yang dapat diperpanjang.',
                    400
                );
            }

            if ($order->is_extended) {
                throw new DomainException(
                    'ALREADY_EXTENDED',
                    'Waktu pengambilan pesanan ini sudah pernah diperpanjang 1 kali.',
                    409
                );
            }

            $now = Carbon::now('Asia/Makassar');
            $expiresAt = $order->pickup_expires_at->copy()->timezone('Asia/Makassar');
            $sessionDeadline = $order->session_deadline_at->copy()->timezone('Asia/Makassar');

            if ($expiresAt->lessThanOrEqualTo($now)) {
                throw new DomainException('ORDER_EXPIRED', 'Pesanan sudah kedaluwarsa.', 400);
            }

            $remainingSeconds = $now->diffInSeconds($expiresAt, false);
            if ($remainingSeconds > self::EXTEND_WINDOW_MINUTES * 60) {
                throw new DomainException(
                    'EXTEND_TOO_EARLY',
                    'Perpanjangan waktu hanya bisa dilakukan saat sisa waktu <= 15 menit.',
                    400
                );
            }

            if (! $expiresAt->lt($sessionDeadline)) {
                throw new DomainException(
                    'SESSION_DEADLINE_REACHED',
                    'Waktu pengambilan sudah mencapai batas jam sesi lapak.',
                    400
                );
            }

            $extended = $expiresAt->copy()->addMinutes(self::EXTEND_MINUTES);
            if ($extended->greaterThan($sessionDeadline)) {
                $extended = $sessionDeadline->copy();
            }

            $order->update([
                'pickup_expires_at' => $extended,
                'is_extended' => true,
            ]);

            return $order->fresh(['store.user', 'items.product', 'rating', 'report']);
        });
    }

    public function cancelOrder(User $buyer, int $orderId): Order
    {
        $this->expireOverdueOrders(buyerId: $buyer->id);

        return DB::transaction(function () use ($buyer, $orderId) {
            User::where('id', $buyer->id)->lockForUpdate()->first();

            $order = Order::with('items')->where('id', $orderId)->lockForUpdate()->first();

            if (! $order) {
                throw new DomainException('ORDER_NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
            }

            if ((int) $order->buyer_id !== (int) $buyer->id) {
                throw new DomainException('FORBIDDEN_ORDER', 'Pesanan ini bukan milik Anda.', 403);
            }

            if ($order->status !== 'ready_pickup') {
                throw new DomainException(
                    'ORDER_NOT_ACTIVE',
                    'Hanya pesanan aktif yang dapat dibatalkan.',
                    400
                );
            }

            $order->update([
                'status' => 'cancelled',
                'cancelled_by' => 'buyer',
            ]);

            $this->restoreOrderStock($order);

            return $order->fresh(['store.user', 'items.product', 'rating', 'report']);
        });
    }

    public function listSellerOrders(Store $store, array $filters = [], int $limit = 20): array
    {
        $this->expireOverdueOrders(storeId: $store->id);

        $limit = min(max($limit, 1), 50);

        $baseQuery = Order::where('store_id', $store->id);

        $period = is_scalar($filters['period'] ?? null) ? (string) $filters['period'] : 'all';
        $now = Carbon::now('Asia/Makassar');
        if ($period === 'today') {
            $baseQuery->where('created_at', '>=', $now->copy()->startOfDay());
        } elseif ($period === 'week') {
            $baseQuery->where('created_at', '>=', $now->copy()->startOfWeek());
        } elseif ($period === 'month') {
            $baseQuery->where('created_at', '>=', $now->copy()->startOfMonth());
        }

        if (! empty($filters['search']) && is_scalar($filters['search'])) {
            $needle = '%' . mb_strtolower(trim((string) $filters['search'])) . '%';
            $baseQuery->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(order_code) LIKE ?', [$needle])
                    ->orWhereHas('buyer', fn ($bq) => $bq->whereRaw('LOWER(name) LIKE ?', [$needle]));
            });
        }

        $completedQuery = (clone $baseQuery)->where('status', 'completed');
        $summaryStats = (clone $completedQuery)
            ->selectRaw('COUNT(*) as paid_count, COALESCE(SUM(total_price), 0) as revenue')
            ->first();

        $revenue = (int) ($summaryStats->revenue ?? 0);
        $paidCount = (int) ($summaryStats->paid_count ?? 0);

        $savedKg = $paidCount > 0
            ? (float) OrderItem::query()
                ->whereIn('order_id', (clone $completedQuery)->select('id'))
                ->selectRaw('COALESCE(SUM(quantity * weight_kg_per_unit), 0) as total_kg')
                ->value('total_kg')
            : 0.0;

        $status = is_scalar($filters['status'] ?? null) ? (string) $filters['status'] : '';
        if ($status === 'history') {
            $baseQuery->whereIn('status', ['completed', 'cancelled', 'expired']);
        } elseif (in_array($status, ['ready_pickup', 'completed', 'cancelled', 'expired'], true)) {
            $baseQuery->where('status', $status);
        }

        $orders = $baseQuery
            ->with(['buyer', 'items.product'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($limit);

        return [
            'orders' => $orders,
            'summary' => [
                'revenue' => $revenue,
                'paid_count' => $paidCount,
                'saved_kg' => round($savedKg, 2),
                'saved_display' => WeightFormatter::format($savedKg),
            ],
        ];
    }

    public function checkOrderByCode(Store $store, string $orderCode): Order
    {
        $this->expireOverdueOrders(storeId: $store->id);

        $normalizedCode = strtoupper(trim($orderCode));
        $order = Order::with(['buyer', 'store', 'items.product'])
            ->where('order_code', $normalizedCode)
            ->first();

        $this->assertSellerCanProcessOrder($store, $order);

        return $order;
    }

    public function verifyOrderByCode(Store $store, string $orderCode, string $paymentMethod): Order
    {
        $this->expireOverdueOrders(storeId: $store->id);

        $normalizedCode = strtoupper(trim($orderCode));

        return DB::transaction(function () use ($store, $normalizedCode, $paymentMethod) {
            $order = Order::with(['buyer', 'store', 'items.product'])
                ->where('order_code', $normalizedCode)
                ->lockForUpdate()
                ->first();

            $this->assertSellerCanProcessOrder($store, $order);

            $order->update([
                'status' => 'completed',
                'payment_method' => $paymentMethod,
                'verified_at' => Carbon::now('Asia/Makassar'),
            ]);

            return $order->fresh(['buyer', 'store', 'items.product']);
        });
    }

    private function assertSellerCanProcessOrder(Store $store, ?Order $order): void
    {
        if (! $order) {
            throw new DomainException(
                'ORDER_NOT_FOUND',
                'Kode pesanan tidak ditemukan.',
                404
            );
        }

        if ((int) $order->store_id !== (int) $store->id) {
            throw new DomainException(
                'FORBIDDEN_ORDER',
                'Kode pesanan ini bukan milik lapak Anda.',
                403
            );
        }

        if ($order->status === 'completed') {
            throw new DomainException(
                'ALREADY_VERIFIED',
                'Pesanan ini sudah diverifikasi & lunas sebelumnya.',
                409,
                [
                    'verified_at' => $order->verified_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
                    'payment_method' => $order->payment_method,
                ]
            );
        }

        if ($order->status === 'expired') {
            throw new DomainException(
                'ORDER_EXPIRED',
                'Batas waktu pengambilan untuk kode ini telah berakhir dan stok telah dikembalikan.',
                400,
                [
                    'buyer_name' => $order->buyer?->name,
                    'item_summary' => $order->items->map(
                        fn (OrderItem $i) => "{$i->product_name} · {$i->unit} (×{$i->quantity})"
                    )->implode(', '),
                ]
            );
        }

        if ($order->status === 'cancelled') {
            throw new DomainException(
                'ORDER_CANCELLED',
                'Pesanan ini sudah dibatalkan oleh pembeli.',
                400
            );
        }
    }

    private function restoreOrderStock(Order $order): void
    {
        $now = Carbon::now('Asia/Makassar');
        $nowTime = $now->format('H:i:s');
        $todayDate = $now->toDateString();

        $sortedItems = $order->items->sortBy('product_id');

        foreach ($sortedItems as $item) {
            $product = Product::withTrashed()->where('id', $item->product_id)->lockForUpdate()->first();
            if (! $product) {
                continue;
            }

            $product->stock = (int) $product->stock + (int) $item->quantity;

            if ($product->status === 'sold_out' && $product->stock > 0 && ! $product->manually_closed) {
                $productDate = $product->available_date?->toDateString() ?? $todayDate;
                $isOverdue = $productDate < $todayDate
                    || ($productDate === $todayDate && (string) $product->pickup_deadline < $nowTime);
                $product->status = $isOverdue ? 'expired' : 'available';
            }

            $product->save();
        }
    }

    private function generateUniqueOrderCode(): string
    {
        for ($attempt = 0; $attempt < 25; $attempt++) {
            $code = 'PL-' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            if (! Order::where('order_code', $code)->exists()) {
                return $code;
            }
        }

        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $maxIndex = strlen($alphabet) - 1;
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }
            $code = 'PL-' . $suffix;
            if (! Order::where('order_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Gagal menghasilkan kode pesanan unik.');
    }
}

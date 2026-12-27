<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\WeightFormatter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public const MAX_ACTIVE_ORDERS = 5;

    public const PICKUP_DURATION_MINUTES = 60;

    public const EXTEND_MINUTES = 45;

    public const EXTEND_WINDOW_MINUTES = 15;

    public function expireOverdueOrders(): int
    {
        $now = Carbon::now('Asia/Makassar');

        return DB::transaction(function () use ($now) {
            $overdueOrders = Order::where('status', 'ready_pickup')
                ->where('pickup_expires_at', '<=', $now)
                ->with('items')
                ->lockForUpdate()
                ->get();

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
        $this->expireOverdueOrders();

        $storeId = (int) $data['store_id'];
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
            $activeCount = Order::where('buyer_id', $buyer->id)
                ->where('status', 'ready_pickup')
                ->lockForUpdate()
                ->count();

            if ($activeCount >= self::MAX_ACTIVE_ORDERS) {
                throw new DomainException(
                    'MAX_ACTIVE_ORDERS',
                    'Maksimal 5 pesanan aktif sekaligus.',
                    400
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
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $now = Carbon::now('Asia/Makassar');
            $totalPrice = 0;
            $minPickupDeadline = null;
            $itemsToInsert = [];

            foreach ($quantitiesByProduct as $productId => $qty) {
                /** @var Product|null $product */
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

                if ($product->status !== 'available' || (int) $product->stock < $qty) {
                    throw new DomainException(
                        'INSUFFICIENT_STOCK',
                        "Stok {$product->name} tidak mencukupi (tersisa {$product->stock}).",
                        422
                    );
                }

                $deadlineString = (string) $product->pickup_deadline;
                if ($minPickupDeadline === null || $deadlineString < $minPickupDeadline) {
                    $minPickupDeadline = $deadlineString;
                }

                $newStock = (int) $product->stock - $qty;
                $product->stock = $newStock;
                if ($newStock === 0) {
                    $product->status = 'sold_out';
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

            foreach ($itemsToInsert as $itemRow) {
                $itemRow['order_id'] = $order->id;
                OrderItem::create($itemRow);
            }

            return $order->load(['store', 'items.product', 'rating', 'report']);
        });
    }

    public function listBuyerOrders(User $buyer, ?string $status = null, int $limit = 20): LengthAwarePaginator
    {
        $this->expireOverdueOrders();

        $limit = min(max($limit, 1), 50);

        $query = Order::with(['store', 'items.product', 'rating', 'report'])
            ->where('buyer_id', $buyer->id);

        if ($status === 'active' || $status === 'ready_pickup') {
            $query->where('status', 'ready_pickup');
        } elseif ($status === 'history') {
            $query->whereIn('status', ['completed', 'cancelled', 'expired']);
        } elseif (in_array($status, ['completed', 'cancelled', 'expired'], true)) {
            $query->where('status', $status);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate($limit);
    }

    public function getBuyerOrder(User $buyer, int $orderId): Order
    {
        $this->expireOverdueOrders();

        $order = Order::with(['store', 'items.product', 'rating', 'report'])->find($orderId);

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
        $this->expireOverdueOrders();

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

            return $order->fresh(['store', 'items.product', 'rating', 'report']);
        });
    }

    public function cancelOrder(User $buyer, int $orderId): Order
    {
        $this->expireOverdueOrders();

        return DB::transaction(function () use ($buyer, $orderId) {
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

            return $order->fresh(['store', 'items.product', 'rating', 'report']);
        });
    }

    public function listSellerOrders(Store $store, array $filters = [], int $limit = 20): array
    {
        $this->expireOverdueOrders();

        $limit = min(max($limit, 1), 50);

        $baseQuery = Order::with(['buyer', 'items.product'])
            ->where('store_id', $store->id);

        $period = (string) ($filters['period'] ?? 'all');
        $now = Carbon::now('Asia/Makassar');
        if ($period === 'today') {
            $baseQuery->where('created_at', '>=', $now->copy()->startOfDay());
        } elseif ($period === 'week') {
            $baseQuery->where('created_at', '>=', $now->copy()->startOfWeek());
        } elseif ($period === 'month') {
            $baseQuery->where('created_at', '>=', $now->copy()->startOfMonth());
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status === 'history') {
            $baseQuery->whereIn('status', ['completed', 'cancelled', 'expired']);
        } elseif (in_array($status, ['ready_pickup', 'completed', 'cancelled', 'expired'], true)) {
            $baseQuery->where('status', $status);
        }

        if (! empty($filters['search'])) {
            $needle = '%' . mb_strtolower(trim((string) $filters['search'])) . '%';
            $baseQuery->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(order_code) LIKE ?', [$needle])
                    ->orWhereHas('buyer', fn ($bq) => $bq->whereRaw('LOWER(name) LIKE ?', [$needle]));
            });
        }

        // Calculate summary over the filtered period/status set
        $summaryOrders = (clone $baseQuery)->where('status', 'completed')->with('items')->get();
        $revenue = (int) $summaryOrders->sum('total_price');
        $paidCount = $summaryOrders->count();
        $savedKg = (float) $summaryOrders->sum(function (Order $o) {
            return $o->items->sum(fn (OrderItem $i) => $i->quantity * $i->weight_kg_per_unit);
        });

        $orders = $baseQuery->orderByDesc('created_at')->orderByDesc('id')->paginate($limit);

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
        $this->expireOverdueOrders();

        $normalizedCode = strtoupper(trim($orderCode));
        $order = Order::with(['buyer', 'store', 'items.product'])
            ->whereRaw('UPPER(order_code) = ?', [$normalizedCode])
            ->first();

        $this->assertSellerCanProcessOrder($store, $order);

        return $order;
    }

    public function verifyOrderByCode(Store $store, string $orderCode, string $paymentMethod): Order
    {
        $this->expireOverdueOrders();

        $normalizedCode = strtoupper(trim($orderCode));

        return DB::transaction(function () use ($store, $normalizedCode, $paymentMethod) {
            $order = Order::with(['buyer', 'store', 'items.product'])
                ->whereRaw('UPPER(order_code) = ?', [$normalizedCode])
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
        $nowTime = Carbon::now('Asia/Makassar')->format('H:i:s');

        foreach ($order->items as $item) {
            $product = Product::withTrashed()->where('id', $item->product_id)->lockForUpdate()->first();
            if (! $product) {
                continue;
            }

            $product->stock = (int) $product->stock + (int) $item->quantity;

            if ($product->status === 'sold_out' && $product->stock > 0) {
                $product->status = ((string) $product->pickup_deadline < $nowTime) ? 'expired' : 'available';
            }

            $product->save();
        }
    }

    private function generateUniqueOrderCode(): string
    {
        do {
            $code = 'PL-' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}

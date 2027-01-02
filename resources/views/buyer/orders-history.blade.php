@extends('layouts.app')

@section('title', 'Riwayat Pesanan — PanganLestari')

@section('content')
@php
    $activeCount = (int) ($activeOrderCount ?? 0);
    $statusFilter = (string) ($activeStatus ?? '');
    $impactData = $impact ?? ['saved_display' => '0 gr', 'total_savings' => 0];
    $statusTabs = [
        '' => 'Semua',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];
@endphp

<x-buyer.desktop-navbar
    active-nav="orders"
    :active-order-count="$activeCount"
/>

<header class="sticky top-0 z-20 border-b border-border-organic bg-canvas px-[16px] pt-[16px] pb-[13px] lg:static lg:border-b-0 lg:px-[24px] lg:pt-[24px] lg:pb-0">
    <div class="mx-auto flex max-w-[1200px] flex-col gap-[12px] lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-col gap-[12px] lg:flex-row lg:items-center lg:gap-[20px]">
            <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-ink">
                Pesanan Saya
            </h1>

            <nav aria-label="Status pesanan"
                 class="grid w-full grid-cols-2 gap-[4px] rounded-[12px] border border-border-organic bg-surface p-[5px] lg:w-[224px] lg:p-[4px]">
                <a href="{{ route('orders.index') }}"
                   class="flex min-h-[44px] items-center justify-center rounded-[8px] px-[12px] text-[14px] leading-[18px] font-semibold text-muted transition hover:text-ink lg:min-h-[36px] lg:text-[13px]">
                    Aktif ({{ $activeCount }})
                </a>
                <span aria-current="page"
                      class="flex min-h-[44px] items-center justify-center rounded-[8px] bg-primary px-[12px] text-[14px] leading-[18px] font-semibold text-white lg:min-h-[36px] lg:text-[13px]">
                    Riwayat
                </span>
            </nav>
        </div>

        <div class="hidden items-center gap-[8px] rounded-full border border-border-organic bg-soft-sage px-[14px] py-[8px] lg:inline-flex">
            <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="" class="h-[18px] w-[18px] shrink-0">
            <span class="text-[13px] leading-[18px] font-semibold text-primary tabular-nums">
                {{ $impactData['saved_display'] }} bahan diselamatkan · Hemat Rp {{ number_format((int) $impactData['total_savings'], 0, ',', '.') }}
            </span>
        </div>
    </div>
</header>

<main class="mx-auto flex w-full max-w-[1200px] flex-col gap-[16px] px-[16px] pt-[16px] pb-[112px] lg:px-[24px] lg:pt-[20px] lg:pb-[88px]">
    <section class="flex items-center gap-[12px] rounded-[16px] border border-border-organic bg-soft-sage p-[17px] lg:hidden">
        <div class="flex size-[44px] shrink-0 items-center justify-center rounded-full bg-surface">
            <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="" class="h-[24px] w-[24px]">
        </div>
        <div class="min-w-0">
            <h2 class="text-[16px] leading-[22px] font-semibold text-primary">
                Dampak Penyelamatanmu
            </h2>
            <p class="text-[14px] leading-[20px] font-semibold text-primary tabular-nums">
                {{ $impactData['saved_display'] }} bahan diselamatkan · Hemat Rp {{ number_format((int) $impactData['total_savings'], 0, ',', '.') }}
            </p>
        </div>
    </section>

    <nav aria-label="Filter status riwayat" class="-mx-[16px] flex items-center gap-[8px] overflow-x-auto px-[16px] pb-[2px] lg:mx-0 lg:px-0 lg:pb-0">
        @foreach ($statusTabs as $key => $label)
            @php
                $isActiveStatus = $statusFilter === $key;
                $tabUrl = $key === ''
                    ? route('orders.index', ['tab' => 'riwayat'])
                    : route('orders.index', ['tab' => 'riwayat', 'status' => $key]);
            @endphp
            <a href="{{ $tabUrl }}"
               class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-full px-[16px] text-[14px] leading-[18px] font-semibold whitespace-nowrap transition {{ $isActiveStatus ? 'bg-primary text-white' : 'border border-border-organic bg-surface text-ink hover:border-primary/40' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if (count($historyOrders) === 0)
        <section class="flex flex-col items-center justify-center rounded-[16px] border border-border-organic bg-surface px-[24px] py-[56px] text-center shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
            <h2 class="text-[16px] leading-[22px] font-semibold text-ink">
                Belum ada riwayat pesanan
            </h2>
            <p class="mt-[6px] max-w-xs text-[14px] leading-[20px] text-muted">
                Pesanan yang sudah selesai, dibatalkan, atau kedaluwarsa akan tampil di sini.
            </p>
        </section>
    @else
        <section aria-label="Daftar riwayat pesanan" class="grid grid-cols-1 gap-[12px] lg:grid-cols-2 lg:gap-[20px]">
            @foreach ($historyOrders as $order)
                @php
                    $orderId = data_get($order, 'id');
                    $orderCode = data_get($order, 'order_code');
                    $orderDate = data_get($order, 'display_date', '');
                    $status = data_get($order, 'status', 'completed');
                    $totalPrice = (int) data_get($order, 'total_price', 0);
                    $hasRated = (bool) data_get($order, 'has_rated', false);
                    $userRating = (int) data_get($order, 'user_rating', 5);
                    $hasReported = (bool) data_get($order, 'has_reported', false);
                    $store = data_get($order, 'store', []);
                    $storeId = (int) data_get($store, 'id', 1);
                    $storeName = data_get($store, 'store_name', '');
                    $storeAddress = data_get($store, 'address', '');
                    $storeDistrict = data_get($store, 'district', '');
                    $items = data_get($order, 'items', []);
                    $firstItem = $items[0] ?? [];
                    $extraCount = max(0, count($items) - 1);
                    $itemName = data_get($firstItem, 'product_name', 'Bahan Segar');
                    $itemUnit = data_get($firstItem, 'unit', '500 gr');
                    $itemQty = (int) data_get($firstItem, 'quantity', 1);
                    $neutralPhotoPlaceholder = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 120'%3E%3Crect width='120' height='120' rx='16' fill='%23EAF3ED'/%3E%3Cpath d='M60 34c-14 0-24 10-24 24 0 16 14 28 24 28s24-12 24-28c0-14-10-24-24-24zm0 8c6 0 11 4 13 10-6 2-13 6-18 13-3-3-5-7-5-11 0-7 4-12 10-12z' fill='%231F5E3B' opacity='0.55'/%3E%3C/svg%3E";
                    $fallbackPhoto = function ($name, $photo) use ($neutralPhotoPlaceholder) {
                        if (! empty($photo)) {
                            return $photo;
                        }
                        $lower = mb_strtolower((string) $name);
                        if (str_contains($lower, 'wortel') || str_contains($lower, 'bawang') || str_contains($lower, 'paket')) {
                            return asset('images/demo/wortel.png');
                        }
                        if (str_contains($lower, 'buncis') || str_contains($lower, 'bayam')) {
                            return asset('images/demo/buncis.png');
                        }
                        if (str_contains($lower, 'tomat') || str_contains($lower, 'cabai')) {
                            return asset('images/demo/tomat-1.png');
                        }
                        return $neutralPhotoPlaceholder;
                    };
                    $itemPhoto = $fallbackPhoto($itemName, data_get($firstItem, 'photo_url'));
                    $cancelledBy = data_get($order, 'cancelled_by');

                    $statusMeta = match ($status) {
                        'completed' => ['label' => 'Selesai', 'bg' => 'bg-soft-sage', 'text' => 'text-primary'],
                        'expired' => ['label' => 'Kedaluwarsa', 'bg' => 'bg-warning-bg', 'text' => 'text-warning-text'],
                        'cancelled' => ['label' => 'Dibatalkan', 'bg' => 'bg-danger-bg', 'text' => 'text-danger-text'],
                        default => ['label' => ucfirst($status), 'bg' => 'bg-canvas', 'text' => 'text-muted'],
                    };

                    $isMuted = in_array($status, ['expired', 'cancelled'], true);

                    $reorderPayload = [
                        'store_id' => $storeId,
                        'store_name' => $storeName,
                        'store_address' => $storeAddress,
                        'items' => collect($items)->map(fn ($it) => [
                            'product_id' => (int) data_get($it, 'product_id', 1),
                            'name' => (string) data_get($it, 'product_name', ''),
                            'unit' => (string) data_get($it, 'unit', '500 gr'),
                            'weight_kg_per_unit' => (float) data_get($it, 'weight_kg_per_unit', 0.5),
                            'original_price' => (int) data_get($it, 'current_original_price', data_get($it, 'original_price_at_order', data_get($it, 'price_at_order', 0))),
                            'discount_price' => (int) data_get($it, 'current_discount_price', data_get($it, 'price_at_order', 0)),
                            'quantity' => (int) data_get($it, 'quantity', 1),
                            'max_stock' => (int) data_get($it, 'max_stock', 6),
                            'photo_url' => $fallbackPhoto(data_get($it, 'product_name', ''), data_get($it, 'photo_url')),
                            'pickup_start' => data_get($it, 'pickup_start', '08:00'),
                            'pickup_deadline' => data_get($it, 'pickup_deadline', '19:00'),
                        ])->values()->all(),
                    ];
                @endphp

                <article class="flex h-full flex-col gap-[12px] rounded-[16px] border border-border-organic bg-surface p-[13px] shadow-[0_2px_4px_rgba(28,36,30,0.04)] lg:p-[16px]">
                    <header class="flex items-center justify-between gap-[8px] border-b border-border-organic pb-[9px]">
                        <p class="font-mono text-[13px] leading-[18px] font-semibold text-ink tabular-nums lg:text-[14px]">
                            {{ $orderCode }} · {{ $orderDate }}
                        </p>
                        <span class="shrink-0 rounded-full px-[12px] py-[4px] text-[12px] leading-[16px] font-semibold {{ $statusMeta['bg'] }} {{ $statusMeta['text'] }}">
                            {{ $statusMeta['label'] }}
                        </span>
                    </header>

                    <div class="flex items-start gap-[12px]">
                        <img src="{{ $itemPhoto }}"
                             alt="{{ $itemName }}"
                             class="size-[64px] shrink-0 rounded-[12px] bg-canvas object-cover {{ $isMuted ? 'opacity-75 grayscale' : '' }}">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-[16px] leading-[22px] font-semibold text-ink">
                                {{ $itemName }} ({{ $itemUnit }}) × {{ $itemQty }}
                                @if ($extraCount > 0)
                                    <span class="text-[13px] font-medium text-muted">+{{ $extraCount }} item lainnya</span>
                                @endif
                            </h3>
                            <p class="mt-[2px] text-[14px] leading-[20px] text-muted">
                                {{ $storeName }}@if ($storeDistrict) · {{ $storeDistrict }}@endif
                            </p>
                            @if ($status === 'expired')
                                <p class="mt-[2px] text-[12px] leading-[16px] font-medium text-warning-text">
                                    Lewat batas 60 menit · Stok dikembalikan ke lapak
                                </p>
                            @elseif ($status === 'cancelled')
                                <p class="mt-[2px] text-[12px] leading-[16px] font-medium text-danger-text">
                                    {{ $cancelledBy === 'seller' ? 'Dibatalkan oleh penjual' : 'Dibatalkan oleh pembeli' }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-auto flex items-center justify-between gap-[12px] pt-[2px]">
                        <div>
                            <p class="text-[16px] leading-[22px] font-bold tabular-nums {{ $isMuted ? 'text-muted' : 'text-primary' }}">
                                Rp {{ number_format($totalPrice, 0, ',', '.') }}
                            </p>
                            @if ($status === 'completed')
                                <p class="text-[11px] leading-[14px] font-medium text-muted">Bayar di lapak</p>
                            @endif
                        </div>

                        @if ($hasReported)
                            <span class="inline-flex items-center gap-[4px] text-[12px] leading-[16px] font-semibold text-muted">
                                Sudah Dilaporkan
                            </span>
                        @else
                            <button type="button"
                                    data-open-report-modal
                                    data-order-id="{{ $orderId }}"
                                    data-order-code="{{ $orderCode }}"
                                    data-order-status="{{ $status }}"
                                    data-store-name="{{ $storeName }}"
                                    data-item-summary="{{ $itemName }} ({{ $itemUnit }}) × {{ $itemQty }}"
                                    class="inline-flex min-h-[36px] cursor-pointer items-center gap-[4px] rounded-[8px] px-[8px] text-[12px] leading-[16px] font-semibold text-muted transition hover:bg-danger-bg hover:text-danger-text">
                                <img src="{{ asset('images/icons/flag-report.svg') }}" alt="" class="h-[16px] w-[16px] shrink-0">
                                <span>Laporkan</span>
                            </button>
                        @endif
                    </div>

                    <footer class="flex items-center justify-between gap-[8px] border-t border-border-organic pt-[10px]">
                        @if ($status === 'completed')
                            @if ($hasRated)
                                <span class="inline-flex min-h-[36px] items-center rounded-full bg-warning-bg px-[12px] text-[12px] leading-[16px] font-semibold text-warning-text tabular-nums">
                                    <span class="mr-[4px] text-star">★</span>{{ $userRating }} · Sudah Dinilai
                                </span>
                                <button type="button"
                                        data-reorder-payload='@json($reorderPayload)'
                                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-[12px] border border-primary bg-surface px-[18px] text-[14px] leading-[18px] font-semibold text-primary transition hover:bg-soft-sage">
                                    Pesan Lagi
                                </button>
                            @else
                                <button type="button"
                                        data-open-rating-modal
                                        data-order-id="{{ $orderId }}"
                                        data-order-code="{{ $orderCode }}"
                                        data-store-name="{{ $storeName }}"
                                        data-item-summary="{{ $itemName }} ({{ $itemUnit }}) × {{ $itemQty }}"
                                        data-item-photo="{{ $itemPhoto }}"
                                        class="flex min-h-[44px] flex-1 cursor-pointer items-center justify-center gap-[6px] rounded-[12px] bg-primary px-[14px] text-[14px] leading-[18px] font-semibold text-white transition hover:bg-primary-hover">
                                    <img src="{{ asset('images/icons/star-gold.svg') }}" alt="" class="h-[16px] w-[16px] shrink-0">
                                    <span>Beri Rating</span>
                                </button>
                                <button type="button"
                                        data-reorder-payload='@json($reorderPayload)'
                                        class="flex min-h-[44px] flex-1 cursor-pointer items-center justify-center rounded-[12px] border border-primary bg-surface px-[14px] text-[14px] leading-[18px] font-semibold text-primary transition hover:bg-soft-sage">
                                    Pesan Lagi
                                </button>
                            @endif
                        @else
                            <span class="text-[12px] leading-[16px] font-medium text-muted">
                                {{ $status === 'expired' ? 'Tidak diambil' : ($cancelledBy === 'seller' ? 'Dibatalkan penjual' : 'Dibatalkan pembeli') }}
                            </span>
                            <button type="button"
                                    data-reorder-payload='@json($reorderPayload)'
                                    class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-[12px] border border-primary bg-surface px-[18px] text-[14px] leading-[18px] font-semibold text-primary transition hover:bg-soft-sage">
                                Pesan Lagi
                            </button>
                        @endif
                    </footer>
                </article>
            @endforeach
        </section>

        @if (isset($historyPaginator) && method_exists($historyPaginator, 'hasPages') && $historyPaginator->hasPages())
            <div class="mt-[16px]">
                {{ $historyPaginator->appends(request()->query())->links() }}
            </div>
        @endif
    @endif
</main>

<x-buyer.cart-modal :catalog-url="route('catalog.index')" />

<x-buyer.rating-modal />

<x-buyer.report-modal />

<x-buyer.mobile-bottom-nav
    active-nav="orders"
    :active-order-count="$activeCount"
/>
@endsection

@push('scripts')
<script>
    (function () {
        document.querySelectorAll('[data-reorder-payload]').forEach((btn) => {
            btn.addEventListener('click', () => {
                try {
                    const payload = JSON.parse(btn.dataset.reorderPayload || 'null');
                    if (!payload || !payload.store_id) return;
                    const redirectUrl = `{{ route('catalog.index') }}?store_id=${encodeURIComponent(payload.store_id)}&open_cart=1`;
                    if (window.PanganLestariCart && typeof window.PanganLestariCart.loadReorder === 'function') {
                        window.PanganLestariCart.loadReorder(payload, () => {
                            window.location.href = redirectUrl;
                        });
                    } else {
                        window.localStorage.setItem('pl_cart_v1', JSON.stringify(payload));
                        window.location.href = redirectUrl;
                    }
                } catch (_) {}
            });
        });

        document.querySelectorAll('[data-open-rating-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                window.dispatchEvent(new CustomEvent('pl:open-rating', {
                    detail: {
                        orderId: btn.dataset.orderId,
                        orderCode: btn.dataset.orderCode,
                        storeName: btn.dataset.storeName,
                        itemSummary: btn.dataset.itemSummary,
                        itemPhoto: btn.dataset.itemPhoto,
                    },
                }));
            });
        });

        document.querySelectorAll('[data-open-report-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                window.dispatchEvent(new CustomEvent('pl:open-report', {
                    detail: {
                        orderId: btn.dataset.orderId,
                        orderCode: btn.dataset.orderCode,
                        orderStatus: btn.dataset.orderStatus || 'completed',
                        storeName: btn.dataset.storeName,
                        itemSummary: btn.dataset.itemSummary,
                    },
                }));
            });
        });
    })();
</script>
@endpush

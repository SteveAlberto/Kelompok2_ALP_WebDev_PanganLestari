@extends('layouts.app')

@section('title', 'Dasbor Lapak Penjual — PanganLestari')

@section('content')
@php
    $storeData = $store ?? (object) [
        'id' => 0,
        'slug' => '0',
        'store_name' => 'Lapak PanganLestari',
        'address' => 'Kota Makassar',
        'short_address' => 'Kota Makassar',
        'district' => '',
        'is_open' => true,
        'rating_avg' => 0,
        'rating_count' => 0,
    ];
    $storeObj = is_array($storeData) ? (object) $storeData : $storeData;

    $kpiObj = is_array($kpi ?? null) ? (object) $kpi : ($kpi ?? (object) [
        'pending_orders' => 0,
        'saved_kg_week' => 0,
        'active_products' => 0,
        'last_updated' => 'hari ini',
    ]);

    $productItems = collect($products ?? [])->map(fn ($item) => is_array($item) ? (object) $item : $item);
    $activeStockCount = $productItems->filter(fn ($p) => ($p->status ?? 'available') === 'available' && (int) ($p->stock ?? 0) > 0)->count();
    $displayCount = (int) ($kpiObj->active_products ?? $activeStockCount);
    $savedKgFormatted = rtrim(rtrim(number_format((float) ($kpiObj->saved_kg_week ?? 0), 1, ',', '.'), '0'), ',');

    $createProductUrl = \Illuminate\Support\Facades\Route::has('seller.products.create')
        ? route('seller.products.create')
        : url('/lapak/produk/tambah');
    $verifyUrl = \Illuminate\Support\Facades\Route::has('seller.verify')
        ? route('seller.verify')
        : url('/lapak/verifikasi');
    $statusToggleUrl = \Illuminate\Support\Facades\Route::has('seller.status.update')
        ? route('seller.status.update')
        : url('/lapak/status');

    $unitLabelFor = static function (string $unit): string {
        return trim(strtolower($unit)) === '1 kg' ? 'kg' : 'pak';
    };

    $fallbackSvg = "data:image/svg+xml," . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160"><rect width="160" height="160" fill="#EAF3ED"/><path d="M58 104c18-6 34-22 44-44-16 6-34 8-48 22-8 8-6 18 4 22Z" fill="#1F5E3B" opacity="0.25"/><circle cx="80" cy="80" r="26" fill="none" stroke="#1F5E3B" stroke-width="4" opacity="0.45"/></svg>');

    $resolveProductPhoto = static function (?string $photoUrl, string $productName) use ($fallbackSvg): string {
        if (! empty($photoUrl)) {
            return $photoUrl;
        }
        $lower = strtolower($productName);
        if (str_contains($lower, 'wortel') || str_contains($lower, 'bawang') || str_contains($lower, 'paket')) {
            return asset('images/demo/wortel.png');
        }
        if (str_contains($lower, 'buncis') || str_contains($lower, 'bayam') || str_contains($lower, 'sayur')) {
            return asset('images/demo/buncis.png');
        }
        if (str_contains($lower, 'tomat') || str_contains($lower, 'cabai')) {
            return asset('images/demo/tomat-1.png');
        }
        return $fallbackSvg;
    };
@endphp

<x-seller.shell
    :store="$storeObj"
    active-nav="dashboard"
    :pending-count="$kpiObj->pending_orders ?? 0"
>
    <div class="flex flex-col gap-3 px-4 pt-4 lg:hidden">
        <x-seller.mobile-dashboard-header
            :store="$storeObj"
            :pending-count="$kpiObj->pending_orders ?? 0"
            :saved-kg="$kpiObj->saved_kg_week ?? 0"
            :active-stock-count="$displayCount"
            active-tab="stock"
        />

        @if (!empty($storeObj->admin_suspended))
            <div role="alert" class="flex items-start gap-2.5 rounded-[16px] border border-danger-text/25 bg-danger-bg p-3.5 text-[13px] leading-[18px] text-danger-text">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" x2="12" y1="8" y2="12"/>
                    <line x1="12" x2="12.01" y1="16" y2="16"/>
                </svg>
                <div>
                    <p class="font-semibold">Lapak dinonaktifkan sementara oleh Admin</p>
                    <p class="mt-0.5 text-danger-text/90">Lapak ditutup akibat tindak lanjut laporan pembeli. Hubungi tim PanganLestari agar lapak dapat dibuka kembali.</p>
                </div>
            </div>
        @endif

        @if (session('error_code') === 'PRODUCT_HAS_ACTIVE_ORDERS' || request('error_code') === 'PRODUCT_HAS_ACTIVE_ORDERS')
            <div role="alert" class="flex items-start gap-2.5 rounded-[16px] border border-danger-text/25 bg-danger-bg p-3.5 text-[13px] leading-[18px] text-danger-text">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" x2="12" y1="8" y2="12"/>
                    <line x1="12" x2="12.01" y1="16" y2="16"/>
                </svg>
                <div>
                    <p class="font-semibold">Produk belum bisa dihapus</p>
                    <p class="mt-0.5 text-danger-text/90">Masih ada pesanan aktif yang menunggu diambil. Selesaikan pesanan dulu atau tandai stok habis.</p>
                </div>
            </div>
        @endif

        <section aria-label="Daftar stok lapak" class="flex flex-col gap-3">
            @forelse ($productItems as $product)
                @php
                    $isExpired = ($product->status ?? 'available') === 'expired';
                    $isSoldOut = ! $isExpired && (($product->status ?? 'available') === 'sold_out' || (int) ($product->stock ?? 0) <= 0);
                    $isInactive = $isExpired || $isSoldOut;
                    $soldToday = (int) ($product->sold_today ?? 0);
                    $unitText = $product->unit ?? '1 kg';
                    $stockUnitLabel = $unitLabelFor($unitText);
                    $editUrl = \Illuminate\Support\Facades\Route::has('seller.products.edit')
                        ? route('seller.products.edit', ['id' => $product->id])
                        : url('/lapak/produk/' . $product->id . '/edit');
                    $updateUrl = \Illuminate\Support\Facades\Route::has('seller.products.update')
                        ? route('seller.products.update', ['id' => $product->id])
                        : url('/lapak/produk/' . $product->id);
                    $deleteUrl = \Illuminate\Support\Facades\Route::has('seller.products.destroy')
                        ? route('seller.products.destroy', ['id' => $product->id])
                        : url('/lapak/produk/' . $product->id);
                    $pickupStart = str_replace(':', '.', substr((string) ($product->pickup_start ?? '08:00'), 0, 5));
                    $pickupDeadline = str_replace(':', '.', substr((string) ($product->pickup_deadline ?? '11:00'), 0, 5));
                    $photoUrl = $resolveProductPhoto($product->photo_url ?? null, (string) ($product->name ?? ''));
                @endphp

                <article class="flex flex-col gap-3 rounded-[16px] border border-border-organic bg-surface p-3 {{ $isInactive ? '' : 'shadow-[0_2px_4px_rgba(28,36,30,0.04)]' }}">
                    <div class="flex items-start gap-3">
                        <div class="relative size-20 shrink-0 overflow-hidden rounded-[12px] bg-canvas">
                            <img src="{{ $photoUrl }}"
                                 alt="{{ $product->name }}"
                                 loading="lazy"
                                 onerror="this.onerror=null;this.src='{{ $fallbackSvg }}';"
                                 class="size-full object-cover {{ $isInactive ? 'grayscale opacity-75' : '' }}">
                        </div>

                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="text-[16px] leading-[22px] font-semibold {{ $isInactive ? 'text-muted' : 'text-ink' }}">
                                    {{ $product->name }} · {{ $unitText }}
                                </h2>
                                @if ($isExpired)
                                    <span class="shrink-0 rounded-full bg-warning-bg px-2.5 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-warning-text">
                                        Kedaluwarsa
                                    </span>
                                @elseif ($isSoldOut)
                                    <span class="shrink-0 rounded-full border border-border-organic bg-canvas px-2.5 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted">
                                        Habis Terjual
                                    </span>
                                @endif
                            </div>

                            <p class="flex items-baseline gap-2 tabular-nums">
                                <span class="{{ $isInactive ? 'text-[16px] leading-[22px] font-semibold text-muted' : 'text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-primary' }}">
                                    Rp {{ number_format((int) ($product->discount_price ?? 0), 0, ',', '.') }}
                                </span>
                                @if (!empty($product->original_price) && (int) $product->original_price > (int) ($product->discount_price ?? 0))
                                    <span class="text-[14px] leading-[20px] text-muted line-through">
                                        Rp {{ number_format((int) $product->original_price, 0, ',', '.') }}
                                    </span>
                                @endif
                            </p>

                            @if (!$isInactive && !empty($product->condition_note))
                                <div class="pt-0.5">
                                    <span class="inline-flex items-center rounded-full bg-warning-bg px-2.5 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-warning-text">
                                        {{ $product->condition_note }}
                                    </span>
                                </div>
                            @endif

                            <p class="text-[14px] leading-[20px] text-muted tabular-nums">
                                @if ($isExpired)
                                    Sesi {{ $pickupStart }}–{{ $pickupDeadline }} berakhir · Sisa {{ (int) ($product->stock ?? 0) }} {{ $stockUnitLabel }}
                                @elseif ($isSoldOut)
                                    {{ $soldToday > 0 ? "Terjual {$soldToday} {$stockUnitLabel} hari ini" : 'Stok habis · Belum terjual hari ini' }}
                                @else
                                    Sisa {{ (int) ($product->stock ?? 0) }} {{ $stockUnitLabel }} · {{ !empty($product->is_scheduled_tomorrow) ? 'Tersedia Besok' : 'Tersedia' }} {{ $pickupStart }}–{{ $pickupDeadline }}
                                @endif
                            </p>
                        </div>
                    </div>

                    @if ($isExpired || $isSoldOut)
                        <div class="flex items-center gap-2 border-t border-border-organic pt-2.5">
                            <a href="{{ $editUrl }}"
                               class="flex min-h-[48px] flex-1 items-center justify-center rounded-[12px] border border-primary bg-surface px-3 py-3 text-[14px] leading-[18px] font-semibold text-primary transition hover:bg-soft-sage">
                                {{ $isExpired ? 'Aktifkan Ulang' : 'Isi Stok Lagi' }}
                            </a>
                            <button type="button"
                                    data-delete-trigger
                                    data-delete-url="{{ $deleteUrl }}"
                                    data-product-name="{{ $product->name }} · {{ $unitText }}"
                                    aria-label="Hapus {{ $product->name }}"
                                    class="flex min-h-[48px] min-w-[48px] items-center justify-center rounded-[12px] border border-border-organic bg-surface text-danger-text transition hover:border-danger-text/40 hover:bg-danger-bg cursor-pointer">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18"/>
                                    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                </svg>
                            </button>
                        </div>
                    @else
                        <div class="flex items-center gap-2 border-t border-border-organic pt-2.5">
                            <a href="{{ $editUrl }}"
                               class="flex min-h-[48px] flex-1 items-center justify-center rounded-[12px] border border-border-organic bg-surface px-3 py-3 text-[14px] leading-[18px] font-semibold text-ink transition hover:bg-canvas">
                                Ubah
                            </a>
                            <form method="POST" action="{{ $updateUrl }}" class="flex-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="sold_out">
                                <input type="hidden" name="quick_status_only" value="1">
                                <button type="submit"
                                        class="flex min-h-[48px] w-full items-center justify-center rounded-[12px] border border-border-organic bg-surface px-3 py-3 text-[14px] leading-[18px] font-semibold text-discount transition hover:border-discount/40 hover:bg-warning-bg/60 cursor-pointer">
                                    Tandai Habis
                                </button>
                            </form>
                            <button type="button"
                                    data-delete-trigger
                                    data-delete-url="{{ $deleteUrl }}"
                                    data-product-name="{{ $product->name }} · {{ $unitText }}"
                                    aria-label="Hapus {{ $product->name }}"
                                    class="flex min-h-[48px] min-w-[48px] items-center justify-center rounded-[12px] border border-border-organic bg-surface text-danger-text transition hover:border-danger-text/40 hover:bg-danger-bg cursor-pointer">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18"/>
                                    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                </svg>
                            </button>
                        </div>
                    @endif
                </article>
            @empty
                <div class="flex flex-col items-center justify-center gap-3 rounded-[16px] border border-border-organic bg-surface px-6 py-10 text-center">
                    <span class="flex size-12 items-center justify-center rounded-full bg-soft-sage text-primary">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m7.5 4.27 9 5.15"/>
                            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                            <path d="m3.3 7 8.7 5 8.7-5"/>
                            <path d="M12 22V12"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-[16px] font-semibold text-ink">Belum ada stok bahan baku hari ini</p>
                        <p class="mt-1 text-[14px] text-muted">Tambahkan bahan segar berlebih agar bisa segera diselamatkan pembeli sekitar.</p>
                    </div>
                    <a href="{{ $createProductUrl }}"
                       class="mt-1 inline-flex min-h-[48px] items-center justify-center rounded-[12px] bg-primary px-5 py-3 text-[14px] font-semibold text-surface transition hover:bg-primary-hover">
                        + Tambah Stok Pertama
                    </a>
                </div>
            @endforelse

            @if (isset($productsPaginator) && $productsPaginator->hasPages())
                <div class="pt-1">
                    {{ $productsPaginator->appends(request()->query())->links() }}
                </div>
            @endif
        </section>
    </div>

    <div class="hidden lg:flex lg:flex-col lg:gap-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-ink">
                    Dasbor Lapak Penjual
                </h1>
                <p class="text-[14px] leading-[20px] text-muted">
                    Kelola stok bahan segar dan pantau pesanan pembeli hari ini.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <form method="POST" action="{{ $statusToggleUrl }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_open" value="{{ ($storeObj->is_open ?? true) ? 0 : 1 }}">
                    <button type="submit"
                            class="inline-flex min-h-[48px] items-center gap-2 rounded-[12px] border px-4 py-3 text-[14px] leading-[18px] font-semibold transition cursor-pointer {{ ($storeObj->is_open ?? true) ? 'border-primary/20 bg-soft-sage text-primary hover:bg-[#dcebe1]' : 'border-danger-text/25 bg-danger-bg text-danger-text hover:bg-[#fbdad8]' }}">
                        <span class="size-2.5 rounded-full {{ ($storeObj->is_open ?? true) ? 'bg-primary' : 'bg-danger-text' }}"></span>
                        <span>{{ ($storeObj->is_open ?? true) ? 'Lapak Buka' : 'Lapak Tutup' }}</span>
                    </button>
                </form>

                <a href="{{ $createProductUrl }}"
                   class="inline-flex min-h-[48px] items-center justify-center gap-1.5 rounded-[12px] bg-primary px-4 py-3 text-[14px] leading-[18px] font-semibold text-surface transition hover:bg-primary-hover">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/>
                        <path d="M12 5v14"/>
                    </svg>
                    <span>Tambah Stok</span>
                </a>
            </div>
        </header>

        @if (!empty($storeObj->admin_suspended))
            <div role="alert" class="flex items-start gap-3 rounded-[16px] border border-danger-text/25 bg-danger-bg p-4 text-[14px] leading-[20px] text-danger-text">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" x2="12" y1="8" y2="12"/>
                    <line x1="12" x2="12.01" y1="16" y2="16"/>
                </svg>
                <div>
                    <p class="font-semibold">Lapak dinonaktifkan sementara oleh Admin</p>
                    <p class="mt-0.5 text-danger-text/90">Lapak Anda sedang ditutup akibat tindak lanjut laporan pembeli sehingga tidak dapat dibuka sendiri. Hubungi tim PanganLestari untuk mengaktifkan kembali.</p>
                </div>
            </div>
        @endif

        @if (session('error_code') === 'PRODUCT_HAS_ACTIVE_ORDERS' || request('error_code') === 'PRODUCT_HAS_ACTIVE_ORDERS')
            <div role="alert" class="flex items-start gap-3 rounded-[16px] border border-danger-text/25 bg-danger-bg p-4 text-[14px] leading-[20px] text-danger-text">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" x2="12" y1="8" y2="12"/>
                    <line x1="12" x2="12.01" y1="16" y2="16"/>
                </svg>
                <div>
                    <p class="font-semibold">Produk belum bisa dihapus</p>
                    <p class="mt-0.5 text-danger-text/90">Produk masih memiliki pesanan aktif yang menunggu diambil pembeli. Selesaikan verifikasi pengambilan terlebih dahulu atau tandai stok habis.</p>
                </div>
            </div>
        @endif

        <section aria-label="Ringkasan performa lapak" class="grid grid-cols-3 gap-4">
            <a href="{{ $verifyUrl }}"
               class="flex items-center justify-between rounded-[16px] border border-[#F3D9B1] bg-warning-bg p-4 transition hover:brightness-[0.98]">
                <div class="flex flex-col gap-1">
                    <div class="flex items-center gap-1.5 text-[#5A1C00]">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span class="text-[14px] leading-[18px] font-semibold">Menunggu Diambil</span>
                    </div>
                    <p class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-[#5A1C00] tabular-nums">
                        {{ (int) ($kpiObj->pending_orders ?? 0) }} Pesanan
                    </p>
                </div>
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-[#5A1C00]" aria-hidden="true">
                    <path d="m9 18 6-6-6-6"/>
                </svg>
            </a>

            <article class="flex flex-col gap-1 rounded-[16px] border border-border-organic bg-soft-sage p-4">
                <div class="flex items-center gap-1.5 text-primary">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                    <span class="text-[14px] leading-[18px] font-semibold">Diselamatkan (Minggu ini)</span>
                </div>
                <p class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-primary tabular-nums">
                    {{ $savedKgFormatted }} kg
                </p>
            </article>

            <article class="flex flex-col gap-1 rounded-[16px] border border-border-organic bg-surface p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                <div class="flex items-center gap-1.5 text-muted">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m7.5 4.27 9 5.15"/>
                        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                        <path d="m3.3 7 8.7 5 8.7-5"/>
                        <path d="M12 22V12"/>
                    </svg>
                    <span class="text-[14px] leading-[18px] font-semibold">Stok Aktif</span>
                </div>
                <p class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-ink tabular-nums">
                    {{ $displayCount }} Bahan
                </p>
            </article>
        </section>

        <section aria-label="Daftar stok lapak" class="overflow-hidden rounded-[16px] border border-border-organic bg-surface shadow-[0_2px_8px_rgba(28,36,30,0.04)]">
            <div class="flex items-center justify-between border-b border-border-organic px-4 py-3">
                <h2 class="text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-ink">
                    Stok Lapak Aktif ({{ $displayCount }})
                </h2>
                <p class="text-[14px] leading-[20px] text-muted">
                    Terakhir diperbarui {{ $kpiObj->last_updated ?? 'hari ini, 08.15 WITA' }}
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-border-organic bg-canvas">
                            <th class="px-4 py-3 text-[14px] leading-[18px] font-semibold text-muted">Bahan Baku</th>
                            <th class="px-4 py-3 text-[14px] leading-[18px] font-semibold text-muted">Kondisi</th>
                            <th class="px-4 py-3 text-[14px] leading-[18px] font-semibold text-muted">Harga</th>
                            <th class="px-4 py-3 text-[14px] leading-[18px] font-semibold text-muted">Stok &amp; Sesi Tersedia</th>
                            <th class="px-4 py-3 text-right text-[14px] leading-[18px] font-semibold text-muted">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-organic">
                        @forelse ($productItems as $product)
                            @php
                                $isExpired = ($product->status ?? 'available') === 'expired';
                                $isSoldOut = ! $isExpired && (($product->status ?? 'available') === 'sold_out' || (int) ($product->stock ?? 0) <= 0);
                                $isInactive = $isExpired || $isSoldOut;
                                $soldToday = (int) ($product->sold_today ?? 0);
                                $unitText = $product->unit ?? '1 kg';
                                $stockUnitLabel = $unitLabelFor($unitText);
                                $editUrl = \Illuminate\Support\Facades\Route::has('seller.products.edit')
                                    ? route('seller.products.edit', ['id' => $product->id])
                                    : url('/lapak/produk/' . $product->id . '/edit');
                                $updateUrl = \Illuminate\Support\Facades\Route::has('seller.products.update')
                                    ? route('seller.products.update', ['id' => $product->id])
                                    : url('/lapak/produk/' . $product->id);
                                $deleteUrl = \Illuminate\Support\Facades\Route::has('seller.products.destroy')
                                    ? route('seller.products.destroy', ['id' => $product->id])
                                    : url('/lapak/produk/' . $product->id);
                                $pickupStart = str_replace(':', '.', substr((string) ($product->pickup_start ?? '08:00'), 0, 5));
                                $pickupDeadline = str_replace(':', '.', substr((string) ($product->pickup_deadline ?? '11:00'), 0, 5));
                                $photoUrl = $resolveProductPhoto($product->photo_url ?? null, (string) ($product->name ?? ''));
                            @endphp
                            <tr class="transition hover:bg-canvas/60">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="size-12 shrink-0 overflow-hidden rounded-[12px] bg-canvas">
                                            <img src="{{ $photoUrl }}"
                                                 alt="{{ $product->name }}"
                                                 loading="lazy"
                                                 onerror="this.onerror=null;this.src='{{ $fallbackSvg }}';"
                                                 class="size-full object-cover {{ $isInactive ? 'grayscale opacity-75' : '' }}">
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-[16px] leading-[22px] font-semibold {{ $isInactive ? 'text-muted' : 'text-ink' }}">
                                                {{ $product->name }} · {{ $unitText }}
                                            </p>
                                            @if (!empty($product->category_names))
                                                <p class="mt-0.5 text-[12px] leading-[16px] text-muted">
                                                    {{ is_array($product->category_names) ? implode(' · ', $product->category_names) : $product->category_names }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($isExpired)
                                        <span class="inline-flex items-center rounded-full bg-warning-bg px-3 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-warning-text">
                                            Kedaluwarsa
                                        </span>
                                    @elseif ($isSoldOut)
                                        <span class="inline-flex items-center rounded-full border border-border-organic bg-canvas px-3 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted">
                                            Habis Terjual
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-warning-bg px-3 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-warning-text">
                                            {{ $product->condition_note ?? 'Stok berlebih' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 tabular-nums whitespace-nowrap">
                                    <p class="text-[16px] leading-[22px] font-semibold {{ $isInactive ? 'text-muted' : 'text-primary' }}">
                                        Rp {{ number_format((int) ($product->discount_price ?? 0), 0, ',', '.') }}
                                    </p>
                                    @if (!empty($product->original_price) && (int) $product->original_price > (int) ($product->discount_price ?? 0))
                                        <p class="text-[14px] leading-[20px] text-muted line-through">
                                            Rp {{ number_format((int) $product->original_price, 0, ',', '.') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-[14px] leading-[20px] tabular-nums {{ $isInactive ? 'text-muted' : 'text-ink' }}">
                                    @if ($isExpired)
                                        Sesi {{ $pickupStart }}–{{ $pickupDeadline }} berakhir · Sisa {{ (int) ($product->stock ?? 0) }} {{ $stockUnitLabel }}
                                    @elseif ($isSoldOut)
                                        {{ $soldToday > 0 ? "Terjual {$soldToday} {$stockUnitLabel} hari ini" : 'Stok habis · Belum terjual hari ini' }}
                                    @else
                                        Sisa {{ (int) ($product->stock ?? 0) }} {{ $stockUnitLabel }} · {{ !empty($product->is_scheduled_tomorrow) ? 'Tersedia Besok' : 'Tersedia' }} {{ $pickupStart }}–{{ $pickupDeadline }}
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($isExpired || $isSoldOut)
                                            <a href="{{ $editUrl }}"
                                               class="inline-flex min-h-[44px] items-center justify-center rounded-[12px] border border-primary bg-surface px-4 py-2.5 text-[14px] leading-[18px] font-semibold text-primary transition hover:bg-soft-sage">
                                                {{ $isExpired ? 'Aktifkan Ulang' : 'Isi Stok Lagi' }}
                                            </a>
                                        @else
                                            <a href="{{ $editUrl }}"
                                               class="inline-flex min-h-[44px] items-center justify-center rounded-[12px] border border-border-organic bg-surface px-3.5 py-2.5 text-[14px] leading-[18px] font-semibold text-ink transition hover:bg-canvas">
                                                Ubah
                                            </a>
                                            <form method="POST" action="{{ $updateUrl }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="sold_out">
                                                <input type="hidden" name="quick_status_only" value="1">
                                                <button type="submit"
                                                        class="inline-flex min-h-[44px] items-center justify-center rounded-[12px] border border-border-organic bg-surface px-3.5 py-2.5 text-[14px] leading-[18px] font-semibold whitespace-nowrap text-discount transition hover:border-discount/40 hover:bg-warning-bg/60 cursor-pointer">
                                                    Tandai Habis
                                                </button>
                                            </form>
                                        @endif

                                        <button type="button"
                                                data-delete-trigger
                                                data-delete-url="{{ $deleteUrl }}"
                                                data-product-name="{{ $product->name }} · {{ $unitText }}"
                                                title="Hapus stok"
                                                aria-label="Hapus {{ $product->name }}"
                                                class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[12px] border border-border-organic bg-surface text-danger-text transition hover:border-danger-text/40 hover:bg-danger-bg cursor-pointer">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"/>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <p class="text-[16px] font-semibold text-ink">Belum ada stok bahan baku di lapak Anda</p>
                                    <p class="mt-1 text-[14px] text-muted">Klik tombol "Tambah Stok" di kanan atas untuk mulai menayangkan bahan segar.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (isset($productsPaginator) && $productsPaginator->hasPages())
                <div class="border-t border-border-organic px-4 py-3">
                    {{ $productsPaginator->appends(request()->query())->links() }}
                </div>
            @endif
        </section>
    </div>

    <div id="delete-product-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="delete-modal-title"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/50 p-4 backdrop-blur-[2px]">
        <div class="w-full max-w-md rounded-[16px] border border-border-organic bg-surface p-6 shadow-xl">
            <div class="flex items-start gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-danger-bg text-danger-text">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 6h18"/>
                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                    </svg>
                </span>
                <div>
                    <h3 id="delete-modal-title" class="text-[18px] leading-[24px] font-bold text-ink">
                        Hapus Stok dari Lapak?
                    </h3>
                    <p class="mt-1.5 text-[14px] leading-[20px] text-muted">
                        Anda akan menghapus <strong id="delete-modal-product-name" class="font-semibold text-ink">produk ini</strong> dari daftar lapak.
                    </p>
                    <p class="mt-2 rounded-[12px] bg-warning-bg px-3 py-2 text-[12px] leading-[16px] text-warning-text">
                        Catatan: Penghapusan akan ditolak otomatis jika masih ada pesanan aktif menunggu diambil pembeli.
                    </p>
                </div>
            </div>

            <form id="delete-product-form" method="POST" action="#" class="mt-5 flex items-center justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button"
                        id="delete-modal-cancel"
                        class="min-h-[44px] rounded-[12px] border border-border-organic bg-surface px-4 py-2.5 text-[14px] font-semibold text-ink transition hover:bg-canvas cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="min-h-[44px] rounded-[12px] bg-danger-text px-4 py-2.5 text-[14px] font-semibold text-surface transition hover:bg-[#911b12] cursor-pointer">
                    Ya, Hapus Stok
                </button>
            </form>
        </div>
    </div>
</x-seller.shell>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('delete-product-modal');
        const form = document.getElementById('delete-product-form');
        const nameEl = document.getElementById('delete-modal-product-name');
        const cancelBtn = document.getElementById('delete-modal-cancel');

        if (!modal || !form || !nameEl) return;

        const openModal = (url, productName) => {
            form.setAttribute('action', url);
            nameEl.textContent = productName;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        const closeModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        document.querySelectorAll('[data-delete-trigger]').forEach((btn) => {
            btn.addEventListener('click', () => {
                openModal(btn.dataset.deleteUrl, btn.dataset.productName);
            });
        });

        cancelBtn?.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    });
</script>
@endpush

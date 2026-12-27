@props([
    'store' => null,
    'pendingCount' => 0,
    'savedKg' => 0,
    'activeStockCount' => 0,
    'activeTab' => 'stock',
])

@php
    $storeObj = is_array($store) ? (object) $store : ($store ?? (object) [
        'id' => 1,
        'slug' => 'daeng-rani',
        'store_name' => 'Lapak Daeng Rani',
        'address' => 'Pasar Terong Blok B, Makassar',
        'is_open' => true,
        'rating_avg' => 4.8,
        'rating_count' => 24,
    ]);

    $storeSlug = $storeObj->slug ?? $storeObj->id ?? 'daeng-rani';
    $storeName = $storeObj->store_name ?? 'Lapak PanganLestari';
    $address = $storeObj->address ?? 'Kota Makassar';
    $isOpen = (bool) ($storeObj->is_open ?? true);
    $ratingAvg = number_format((float) ($storeObj->rating_avg ?? 4.8), 1);
    $ratingCount = (int) ($storeObj->rating_count ?? 24);
    $formattedKg = rtrim(rtrim(number_format((float) $savedKg, 1, ',', '.'), '0'), ',');

    $ratingsUrl = \Illuminate\Support\Facades\Route::has('stores.ratings')
        ? route('stores.ratings', ['store' => $storeSlug])
        : url('/lapak/' . $storeSlug . '/ulasan');
    $createProductUrl = \Illuminate\Support\Facades\Route::has('seller.products.create')
        ? route('seller.products.create')
        : url('/lapak/produk/tambah');
    $verifyUrl = \Illuminate\Support\Facades\Route::has('seller.verify')
        ? route('seller.verify')
        : url('/lapak/verifikasi');
    $dashboardUrl = \Illuminate\Support\Facades\Route::has('seller.dashboard')
        ? route('seller.dashboard')
        : url('/lapak');
    $historyUrl = \Illuminate\Support\Facades\Route::has('seller.orders.history')
        ? route('seller.orders.history')
        : url('/lapak/riwayat');
    $statusToggleUrl = \Illuminate\Support\Facades\Route::has('seller.status.update')
        ? route('seller.status.update')
        : url('/lapak/status');
@endphp

<div class="flex flex-col gap-3 lg:hidden">
    <header class="flex items-center justify-between gap-3 rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
        <div class="flex min-w-0 flex-col items-start gap-1">
            <div class="flex items-center gap-1.5 max-w-full">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" class="shrink-0 text-[#1F5E3B]" aria-hidden="true">
                    <path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2l1 4a3 3 0 0 1-1.5 2.6V19a1 1 0 0 1-1 1H5.5a1 1 0 0 1-1-1v-6.4A3 3 0 0 1 3 10l1-4Zm6 9v3h4v-3h-4Z"/>
                </svg>
                <h1 class="truncate text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-[#1C241E]">
                    {{ $storeName }}
                </h1>
            </div>

            <p class="w-full truncate text-[14px] leading-[20px] text-[#5C6860]">
                {{ $address }}
            </p>

            <a href="{{ $ratingsUrl }}"
               class="mt-0.5 inline-flex items-center gap-1 rounded-full border border-[#E8E6DF] bg-[#FAF9F5] px-2.5 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#1C241E] transition hover:border-[#1F5E3B]/40 tabular-nums">
                <span class="text-[#F59E0B]" aria-hidden="true">★</span>
                <span>{{ $ratingAvg }} · {{ $ratingCount }} ulasan ›</span>
            </a>
        </div>

        <form method="POST" action="{{ $statusToggleUrl }}" class="shrink-0">
            @csrf
            @method('PATCH')
            <input type="hidden" name="is_open" value="{{ $isOpen ? 0 : 1 }}">
            <button type="submit"
                    aria-label="Ubah status lapak"
                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] whitespace-nowrap transition cursor-pointer {{ $isOpen ? 'bg-[#EAF3ED] text-[#1F5E3B] hover:bg-[#dcebe1]' : 'bg-[#FEECEB] text-[#B42318] hover:bg-[#fbdad8]' }}">
                <span class="size-2 rounded-full {{ $isOpen ? 'bg-[#1F5E3B]' : 'bg-[#B42318]' }}"></span>
                <span>{{ $isOpen ? 'Lapak Buka' : 'Lapak Tutup' }}</span>
            </button>
        </form>
    </header>

    <a href="{{ $createProductUrl }}"
       class="flex min-h-[48px] w-full items-center justify-center gap-1.5 rounded-[12px] bg-[#1F5E3B] px-4 py-3 text-[15px] leading-[20px] font-semibold text-[#FFFFFF] transition hover:bg-[#16442B]">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 12h14"/>
            <path d="M12 5v14"/>
        </svg>
        <span>Tambah Stok</span>
    </a>

    <section aria-label="Ringkasan lapak" class="grid grid-cols-2 gap-2">
        <a href="{{ $verifyUrl }}"
           class="flex flex-col gap-1 rounded-[16px] border border-[#F3D9B1] bg-[#FEF5E7] p-3 transition hover:brightness-[0.98]">
            <div class="flex items-center gap-1 text-[#945B09]">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
                <span class="truncate text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#5A1C00]">Menunggu Diambil</span>
            </div>
            <div class="flex items-center justify-between gap-1">
                <p class="text-[20px] leading-[28px] font-bold tracking-[-0.2px] text-[#5A1C00] tabular-nums">
                    {{ (int) $pendingCount }} Pesanan
                </p>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-[#5A1C00]" aria-hidden="true">
                    <path d="m9 18 6-6-6-6"/>
                </svg>
            </div>
        </a>

        <article class="flex flex-col gap-1 rounded-[16px] border border-[#E8E6DF] bg-[#EAF3ED] p-3">
            <div class="flex items-center gap-1 text-[#1F5E3B]">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                    <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                    <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                </svg>
                <span class="truncate text-[12px] leading-[16px] font-semibold tracking-[0.1px]">Diselamatkan</span>
            </div>
            <div class="flex items-baseline justify-between gap-1">
                <p class="text-[20px] leading-[28px] font-bold tracking-[-0.2px] text-[#1F5E3B] tabular-nums">
                    {{ $formattedKg }} kg
                </p>
                <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#5C6860] whitespace-nowrap">
                    Minggu ini
                </span>
            </div>
        </article>
    </section>

    <div role="tablist" aria-label="Kelola lapak"
         class="grid grid-cols-2 gap-1 rounded-[12px] border border-[#E8E6DF] bg-[#FFFFFF] p-1">
        <a href="{{ $dashboardUrl }}"
           role="tab"
           aria-selected="{{ $activeTab === 'stock' ? 'true' : 'false' }}"
           class="flex min-h-[48px] items-center justify-center rounded-[8px] px-3 py-3 text-center text-[14px] leading-[18px] font-semibold transition {{ $activeTab === 'stock' ? 'bg-[#1F5E3B] text-[#FFFFFF]' : 'text-[#5C6860] hover:text-[#1C241E]' }}">
            Stok Lapak ({{ (int) $activeStockCount }})
        </a>

        <a href="{{ $historyUrl }}"
           role="tab"
           aria-selected="{{ $activeTab === 'history' ? 'true' : 'false' }}"
           class="flex min-h-[48px] items-center justify-center rounded-[8px] px-3 py-3 text-center text-[14px] leading-[18px] font-semibold transition {{ $activeTab === 'history' ? 'bg-[#1F5E3B] text-[#FFFFFF]' : 'text-[#5C6860] hover:text-[#1C241E]' }}">
            Riwayat Penjualan
        </a>
    </div>
</div>

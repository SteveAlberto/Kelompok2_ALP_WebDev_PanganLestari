@extends('layouts.app')

@section('title', 'Katalog Bahan Segar — PanganLestari')

@section('content')
@php
    $currentFilters = $filters ?? [];
    $activeCategory = $currentFilters['category_id'] ?? '';
    $activeSort = $currentFilters['sort'] ?? 'newest';
    $activeDistrict = $currentFilters['district'] ?? '';
    $activeStoreId = $currentFilters['store_id'] ?? '';
    $availableNow = ! empty($currentFilters['available_now']);
    $searchQuery = $currentFilters['search'] ?? '';

    $sortOptions = [
        'newest' => 'Terbaru',
        'cheapest' => 'Termurah',
        'highest_discount' => 'Diskon Tertinggi',
        'highest_rating' => 'Rating Tertinggi',
    ];

    $queryWith = function (array $overrides) use ($currentFilters) {
        $params = array_merge($currentFilters, $overrides);
        return array_filter($params, fn ($v) => $v !== null && $v !== '' && $v !== false && $v !== '0');
    };

    $activeStoreName = null;
    if ($activeStoreId) {
        foreach ($products as $p) {
            $storeObj = data_get($p, 'store');
            if ((string) data_get($storeObj, 'id') === (string) $activeStoreId) {
                $activeStoreName = data_get($storeObj, 'store_name');
                break;
            }
        }
    }
@endphp

<x-buyer.desktop-navbar
    active-nav="catalog"
    :show-search="true"
    :active-order-count="$activeOrderCount ?? 0"
    :districts="$districts ?? []"
    :filters="$currentFilters"
/>

<header class="sticky top-0 z-20 border-b border-[#E8E6DF] bg-[#FAF9F5] px-[16px] pt-[8px] pb-[9px] lg:hidden">
    <div class="mx-auto flex min-h-[48px] max-w-[768px] items-center justify-between gap-2 py-[4px]">
        <a href="{{ route('catalog.index') }}" class="flex shrink-0 items-center gap-[6px] rounded-[8px]">
            <div class="flex size-[32px] shrink-0 items-center justify-center rounded-full bg-[#EAF3ED]">
                <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="PanganLestari" class="h-[20px] w-[20px]">
            </div>
            <span class="text-[16px] leading-[22px] font-semibold tracking-[-0.4px] text-[#1C241E]">
                PanganLestari
            </span>
        </a>

        <form method="GET" action="{{ route('catalog.index') }}" class="relative shrink-0">
            @foreach ($queryWith(['district' => null]) as $k => $v)
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endforeach
            <img src="{{ asset('images/icons/map-pin.svg') }}"
                 alt=""
                 class="pointer-events-none absolute top-1/2 left-[8px] h-[16px] w-[16px] -translate-y-1/2">
            <select name="district"
                    aria-label="Pilih kecamatan di Makassar"
                    onchange="this.form.submit()"
                    class="min-h-[40px] max-w-[164px] cursor-pointer appearance-none rounded-full bg-[#EAF3ED] py-[8px] pr-[24px] pl-[26px] text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#1F5E3B] focus:ring-2 focus:ring-[#1F5E3B]/20 focus:outline-none">
                <option value="">Makassar</option>
                @foreach ($districts as $district)
                    <option value="{{ $district }}" {{ $activeDistrict === $district ? 'selected' : '' }}>
                        {{ $district }}
                    </option>
                @endforeach
            </select>
            <img src="{{ asset('images/icons/chevron-down.svg') }}"
                 alt=""
                 class="pointer-events-none absolute top-1/2 right-[6px] h-[16px] w-[16px] -translate-y-1/2">
        </form>
    </div>
</header>

<main class="mx-auto flex w-full max-w-[1200px] flex-col gap-[12px] px-[16px] pt-[16px] pb-[156px] lg:gap-[20px] lg:px-[24px] lg:pt-[24px] lg:pb-[104px]">
    <form method="GET"
          action="{{ route('catalog.index') }}"
          class="flex min-h-[48px] w-full items-center gap-[8px] rounded-[12px] border border-[#E8E6DF] bg-[#FFFFFF] px-[13px] shadow-[0_2px_4px_rgba(28,36,30,0.04)] lg:hidden">
        @foreach ($queryWith(['search' => null]) as $k => $v)
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endforeach
        <button type="submit" aria-label="Cari bahan segar" class="flex shrink-0 items-center justify-center">
            <img src="{{ asset('images/icons/search.svg') }}" alt="" class="h-[22px] w-[22px]">
        </button>
        <input type="search"
               name="search"
               value="{{ $searchQuery }}"
               placeholder="Cari tomat, cabai, wortel, buncis..."
               class="w-full bg-transparent text-[14px] leading-[20px] text-[#1C241E] placeholder:text-[#5C6860] focus:outline-none">
    </form>

    <aside class="flex w-full items-start justify-between gap-[12px] rounded-[16px] bg-[#EAF3ED] px-[16px] py-[12px] lg:items-center lg:border lg:border-[#1F5E3B]/10 lg:px-[20px] lg:py-[14px]">
        <div class="flex items-start gap-[8px] lg:items-center lg:gap-[10px]">
            <img src="{{ asset('images/icons/shield-check.svg') }}" alt="" class="mt-[2px] h-[20px] w-[20px] shrink-0 lg:mt-0">
            <p class="text-[14px] leading-[20px] font-normal text-[#1F5E3B]">
                <span class="hidden font-semibold lg:inline">Selamatkan Bahan Baku Segar Makassar —</span>
                Pesan di web, bayar di lapak saat ambil (Tunai/QRIS). Wajib diambil maks. 60 menit setelah pesan.
            </p>
        </div>
        <span class="hidden shrink-0 rounded-full border border-[#E8E6DF] bg-[#FFFFFF] px-[12px] py-[5px] text-[12px] leading-[16px] font-semibold text-[#1C241E] tabular-nums lg:inline-flex">
            {{ $activeStoreCount ?? 3 }} Lapak Aktif Hari Ini
        </span>
    </aside>

    @if ($activeStoreId)
        <div class="flex items-center gap-[8px]">
            <span class="inline-flex items-center gap-[8px] rounded-full border border-[#1F5E3B]/25 bg-[#EAF3ED] px-[12px] py-[6px] text-[12px] leading-[16px] font-semibold text-[#1F5E3B]">
                <span>Menampilkan lapak: {{ $activeStoreName ?? ('#' . $activeStoreId) }}</span>
                <a href="{{ route('catalog.index', $queryWith(['store_id' => null])) }}"
                   aria-label="Hapus filter lapak"
                   class="inline-flex size-[18px] items-center justify-center rounded-full bg-[#1F5E3B]/15 text-[#1F5E3B] hover:bg-[#1F5E3B]/25">
                    ×
                </a>
            </span>
        </div>
    @endif

    <div class="flex flex-col gap-[10px] lg:flex-row lg:items-center lg:justify-between">
        <nav aria-label="Kategori bahan" class="-mx-[16px] flex items-center gap-[8px] overflow-x-auto px-[16px] pb-[2px] lg:mx-0 lg:flex-wrap lg:overflow-visible lg:px-0 lg:pb-0">
            <a href="{{ route('catalog.index', $queryWith(['category_id' => null])) }}"
               class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-full px-[16px] text-[14px] leading-[18px] font-semibold whitespace-nowrap transition {{ empty($activeCategory) ? 'bg-[#1F5E3B] text-white' : 'border border-[#E8E6DF] bg-[#FFFFFF] text-[#1C241E] hover:border-[#1F5E3B]/40' }}">
                Semua
            </a>
            @foreach ($categories as $category)
                @php
                    $catId = (string) data_get($category, 'id');
                    $isActiveCat = (string) $activeCategory === $catId;
                @endphp
                <a href="{{ route('catalog.index', $queryWith(['category_id' => $catId])) }}"
                   class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-full px-[16px] text-[14px] leading-[18px] font-semibold whitespace-nowrap transition {{ $isActiveCat ? 'bg-[#1F5E3B] text-white' : 'border border-[#E8E6DF] bg-[#FFFFFF] text-[#1C241E] hover:border-[#1F5E3B]/40' }}">
                    {{ data_get($category, 'name') }}
                </a>
            @endforeach
        </nav>

        <div class="flex flex-wrap items-center gap-[8px] lg:shrink-0">
            <a href="{{ route('catalog.index', $queryWith(['available_now' => $availableNow ? null : '1'])) }}"
               class="inline-flex min-h-[40px] items-center gap-[6px] rounded-full px-[12px] text-[12px] leading-[16px] font-semibold whitespace-nowrap transition {{ $availableNow ? 'border border-[#1F5E3B] bg-[#EAF3ED] text-[#1F5E3B]' : 'border border-[#E8E6DF] bg-[#FFFFFF] text-[#5C6860] hover:border-[#1F5E3B]/40' }}">
                <span class="size-[7px] rounded-full {{ $availableNow ? 'bg-[#1F5E3B]' : 'bg-[#5C6860]/50' }}"></span>
                Tersedia Sekarang
            </a>

            <form method="GET" action="{{ route('catalog.index') }}" class="relative flex items-center gap-[6px]">
                @foreach ($queryWith(['sort' => null]) as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <span class="text-[12px] font-semibold text-[#5C6860]">Urutkan:</span>
                <div class="relative">
                    <select name="sort"
                            aria-label="Urutkan produk"
                            onchange="this.form.submit()"
                            class="min-h-[40px] cursor-pointer appearance-none rounded-full border border-[#E8E6DF] bg-[#FFFFFF] py-[8px] pr-[30px] pl-[13px] text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#1C241E] focus:border-[#1F5E3B] focus:outline-none">
                        @foreach ($sortOptions as $sortKey => $sortLabel)
                            <option value="{{ $sortKey }}" {{ $activeSort === $sortKey ? 'selected' : '' }}>{{ $sortLabel }}</option>
                        @endforeach
                    </select>
                    <img src="{{ asset('images/icons/chevron-down.svg') }}"
                         alt=""
                         class="pointer-events-none absolute top-1/2 right-[10px] h-[16px] w-[16px] -translate-y-1/2">
                </div>
            </form>
        </div>
    </div>

    @if (count($products) === 0)
        <section class="flex flex-col items-center justify-center rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] px-6 py-16 text-center">
            <div class="flex size-[52px] items-center justify-center rounded-full bg-[#EAF3ED]">
                <img src="{{ asset('images/icons/search.svg') }}" alt="" class="h-[24px] w-[24px]">
            </div>
            <h2 class="mt-4 text-[16px] leading-[22px] font-semibold text-[#1C241E]">
                Tidak ada bahan yang cocok
            </h2>
            <p class="mt-1 max-w-sm text-[14px] leading-[20px] text-[#5C6860]">
                Coba ubah kata kunci pencarian, kategori, atau pilih kecamatan lain di Kota Makassar.
            </p>
            <a href="{{ route('catalog.index') }}"
               class="mt-5 inline-flex min-h-[44px] items-center justify-center rounded-[12px] bg-[#1F5E3B] px-5 text-[14px] font-semibold text-white transition hover:bg-[#16442B]">
                Reset Filter
            </a>
        </section>
    @else
        <section aria-label="Daftar bahan segar hemat" class="grid grid-cols-1 gap-[12px] lg:grid-cols-3 lg:gap-[20px]">
            @foreach ($products as $product)
                @php
                    $pid = data_get($product, 'id');
                    $pname = data_get($product, 'name');
                    $punit = data_get($product, 'unit');
                    $pstock = (int) data_get($product, 'stock', 0);
                    $pstockLabel = data_get($product, 'stock_unit_label', $punit === '1 kg' ? 'kg' : 'pak');
                    $poriginal = (int) data_get($product, 'original_price', 0);
                    $pdiscount = (int) data_get($product, 'discount_price', 0);
                    $ppercent = (int) data_get($product, 'discount_percent', 0);
                    $pcondition = data_get($product, 'condition_note');
                    $pstartRaw = data_get($product, 'pickup_start', '08:00');
                    $pdeadlineRaw = data_get($product, 'pickup_deadline', '19:00');
                    $pstart = str_replace(':', '.', $pstartRaw);
                    $pdeadline = str_replace(':', '.', $pdeadlineRaw);
                    $pphotoRaw = data_get($product, 'photo_url');
                    $pnameLower = mb_strtolower((string) $pname);
                    if (! empty($pphotoRaw)) {
                        $pphoto = $pphotoRaw;
                    } elseif (str_contains($pnameLower, 'wortel') || str_contains($pnameLower, 'bawang') || str_contains($pnameLower, 'paket')) {
                        $pphoto = asset('images/demo/wortel.png');
                    } elseif (str_contains($pnameLower, 'buncis') || str_contains($pnameLower, 'bayam')) {
                        $pphoto = asset('images/demo/buncis.png');
                    } else {
                        $pphoto = asset('images/demo/tomat-1.png');
                    }
                    $isAvailable = $pstock > 0 && data_get($product, 'status', 'available') === 'available';
                    $pweight = (float) data_get($product, 'weight_kg_per_unit', 0.5);
                    $store = data_get($product, 'store', []);
                    $storeId = data_get($store, 'id');
                    $storeName = data_get($store, 'store_name');
                    $storeAddress = data_get($store, 'address');
                    $storeDistrict = data_get($store, 'district');
                    $storeRating = number_format((float) data_get($store, 'average_rating', 0), 1);

                    $cartPayload = [
                        'product_id' => (int) $pid,
                        'name' => $pname,
                        'unit' => $punit,
                        'weight_kg_per_unit' => $pweight,
                        'original_price' => $poriginal,
                        'discount_price' => $pdiscount,
                        'quantity' => 1,
                        'max_stock' => $pstock,
                        'photo_url' => $pphoto,
                        'pickup_deadline' => $pdeadlineRaw,
                        'store_id' => (int) $storeId,
                        'store_name' => $storeName,
                        'store_address' => $storeAddress,
                    ];
                @endphp

                <article class="flex flex-col overflow-hidden rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] shadow-[0_2px_4px_rgba(28,36,30,0.04)] transition hover:border-[#1F5E3B]/30">
                    <div class="flex flex-col gap-[12px] p-[13px] lg:hidden">
                        <div class="flex items-start gap-[12px]">
                            <a href="{{ route('products.show', $pid) }}"
                               class="relative size-[96px] shrink-0 overflow-hidden rounded-[12px] bg-[#FAF9F5]">
                                <img src="{{ $pphoto }}"
                                     alt="{{ $pname }} {{ $punit }}"
                                     class="h-full w-full object-cover">
                                <span class="pointer-events-none absolute inset-x-0 top-0 h-[40px] bg-gradient-to-b from-[#1C241E]/55 to-transparent"></span>
                                <span class="absolute top-[4px] left-[4px] rounded-full bg-[#D95D24] px-[8px] py-[2px] text-[12px] leading-[16px] font-semibold text-white tabular-nums">
                                    -{{ $ppercent }}%
                                </span>
                            </a>

                            <div class="flex min-w-0 flex-1 flex-col gap-[4px]">
                                <a href="{{ route('products.show', $pid) }}"
                                   class="text-[16px] leading-[22px] font-semibold text-[#1C241E] hover:text-[#1F5E3B]">
                                    {{ $pname }} · {{ $punit }}
                                </a>
                                <div>
                                    <span class="inline-flex rounded-full bg-[#FEF5E7] px-[8px] py-[4px] text-[12px] leading-[16px] font-semibold text-[#945B09]">
                                        {{ $pcondition }}
                                    </span>
                                </div>
                                <div class="flex items-baseline gap-[8px] pt-[2px]">
                                    <span class="text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-[#1F5E3B] tabular-nums">
                                        Rp {{ number_format($pdiscount, 0, ',', '.') }}
                                    </span>
                                    <span class="text-[14px] leading-[20px] text-[#5C6860] line-through tabular-nums">
                                        Rp {{ number_format($poriginal, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-end justify-between gap-[8px] border-t border-[#E8E6DF] pt-[9px]">
                            <div class="flex min-w-0 flex-1 flex-col gap-[2px]">
                                <div class="flex items-start gap-[6px]">
                                    <img src="{{ asset('images/icons/store-mini.svg') }}" alt="" class="mt-[2px] h-[16px] w-[16px] shrink-0">
                                    <p class="text-[14px] leading-[20px] text-[#1C241E]">
                                        {{ $storeName }} ·
                                        <span class="text-[#F59E0B]">★</span>
                                        <span class="font-semibold tabular-nums">{{ $storeRating }}</span>
                                        · {{ $storeDistrict }}
                                    </p>
                                </div>
                                <p class="text-[13px] leading-[18px] text-[#5C6860] tabular-nums">
                                    Tersedia {{ $pstart }}–{{ $pdeadline }} · Sisa {{ $pstock }} {{ $pstockLabel }}
                                </p>
                            </div>

                            @if ($isAvailable)
                                <div class="shrink-0"
                                     data-cart-control
                                     data-variant="mobile"
                                     data-product='@json($cartPayload)'>
                                    <button type="button"
                                            data-cart-add
                                            class="flex min-h-[44px] shrink-0 cursor-pointer items-center justify-center rounded-[12px] bg-[#1F5E3B] px-[18px] text-[14px] leading-[18px] font-semibold text-white transition hover:bg-[#16442B]">
                                        Pesan
                                    </button>
                                </div>
                            @else
                                <button type="button"
                                        disabled
                                        class="flex min-h-[44px] shrink-0 cursor-not-allowed items-center justify-center rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-[14px] text-[13px] leading-[18px] font-semibold text-[#5C6860]">
                                    Stok Habis
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="hidden h-full flex-col lg:flex">
                        <a href="{{ route('products.show', $pid) }}" class="relative block aspect-[4/3] w-full overflow-hidden bg-[#FAF9F5]">
                            <img src="{{ $pphoto }}"
                                 alt="{{ $pname }} {{ $punit }}"
                                 class="h-full w-full object-cover transition duration-300 hover:scale-[1.03]">
                            <span class="pointer-events-none absolute inset-x-0 top-0 h-[56px] bg-gradient-to-b from-[#1C241E]/50 to-transparent"></span>
                            <span class="absolute top-[12px] left-[12px] rounded-full bg-[#D95D24] px-[10px] py-[4px] text-[12px] leading-[16px] font-semibold text-white tabular-nums">
                                -{{ $ppercent }}%
                            </span>
                        </a>

                        <div class="flex flex-1 flex-col gap-[8px] p-[16px]">
                            <a href="{{ route('products.show', $pid) }}"
                               class="text-[16px] leading-[22px] font-bold text-[#1C241E] transition hover:text-[#1F5E3B]">
                                {{ $pname }} · {{ $punit }}
                            </a>

                            <div>
                                <span class="inline-flex rounded-full bg-[#FEF5E7] px-[10px] py-[4px] text-[12px] leading-[16px] font-semibold text-[#945B09]">
                                    {{ $pcondition }}
                                </span>
                            </div>

                            <div class="flex items-baseline gap-[8px]">
                                <span class="text-[20px] leading-[26px] font-bold tracking-[-0.2px] text-[#1F5E3B] tabular-nums">
                                    Rp {{ number_format($pdiscount, 0, ',', '.') }}
                                </span>
                                <span class="text-[14px] leading-[20px] text-[#5C6860] line-through tabular-nums">
                                    Rp {{ number_format($poriginal, 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="mt-auto flex flex-col gap-[4px] pt-[6px] text-[13px] leading-[18px]">
                                <div class="flex items-center gap-[6px] text-[#1C241E]">
                                    <img src="{{ asset('images/icons/store-mini.svg') }}" alt="" class="h-[15px] w-[15px] shrink-0">
                                    <span class="truncate">{{ $storeName }}</span>
                                    <span>·</span>
                                    <span class="shrink-0 font-semibold tabular-nums">
                                        <span class="text-[#F59E0B]">★</span> {{ $storeRating }}
                                    </span>
                                    <span class="shrink-0 text-[#5C6860]">· {{ $storeDistrict }}</span>
                                </div>
                                <p class="text-[#5C6860] tabular-nums">
                                    Tersedia {{ $pstart }}–{{ $pdeadline }} · Sisa {{ $pstock }} {{ $pstockLabel }}
                                </p>
                            </div>

                            @if ($isAvailable)
                                <div class="mt-[8px]"
                                     data-cart-control
                                     data-variant="desktop"
                                     data-product='@json($cartPayload)'>
                                    <button type="button"
                                            data-cart-add
                                            class="flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-[#1F5E3B] px-[16px] text-[14px] leading-[18px] font-semibold text-white transition hover:bg-[#16442B]">
                                        Pesan
                                    </button>
                                </div>
                            @else
                                <div class="mt-[8px]">
                                    <button type="button"
                                            disabled
                                            class="flex min-h-[44px] w-full cursor-not-allowed items-center justify-center rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-[16px] text-[14px] leading-[18px] font-semibold text-[#5C6860]">
                                        Stok Habis
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </section>

        @if (method_exists($products, 'hasPages') && $products->hasPages())
            <div class="mt-[8px]">
                {{ $products->appends(request()->query())->links() }}
            </div>
        @endif
    @endif
</main>

<x-buyer.cart-modal :catalog-url="route('catalog.index')" />

<x-buyer.mobile-bottom-nav
    active-nav="catalog"
    :active-order-count="$activeOrderCount ?? 0"
/>
@endsection

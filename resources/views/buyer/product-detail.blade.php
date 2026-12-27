@extends('layouts.app')

@section('title', data_get($product, 'name', 'Detail Bahan') . ' — PanganLestari')

@section('content')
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
    $pdescription = data_get($product, 'description');
    $pstartRaw = data_get($product, 'pickup_start', '08:00');
    $pdeadlineRaw = data_get($product, 'pickup_deadline', '19:00');
    $pstart = str_replace(':', '.', $pstartRaw);
    $pdeadline = str_replace(':', '.', $pdeadlineRaw);
    $pweight = (float) data_get($product, 'weight_kg_per_unit', 0.5);
    $photoUrls = array_values(array_filter(data_get($product, 'photo_urls', [data_get($product, 'photo_url')])));
    if (empty($photoUrls)) {
        $pnameLower = mb_strtolower((string) $pname);
        if (str_contains($pnameLower, 'tomat')) {
            $photoUrls = [asset('images/demo/tomat-1.png'), asset('images/demo/tomat-2.png')];
        } elseif (str_contains($pnameLower, 'wortel') || str_contains($pnameLower, 'bawang') || str_contains($pnameLower, 'paket')) {
            $photoUrls = [asset('images/demo/wortel.png')];
        } elseif (str_contains($pnameLower, 'buncis') || str_contains($pnameLower, 'bayam')) {
            $photoUrls = [asset('images/demo/buncis.png')];
        } else {
            $photoUrls = [asset('images/demo/tomat-1.png')];
        }
    }
    $primaryPhoto = $photoUrls[0] ?? '';
    $isAvailable = $pstock > 0 && data_get($product, 'status', 'available') === 'available';
    $pcategories = data_get($product, 'categories', []);
    $store = data_get($product, 'store', []);
    $storeId = data_get($store, 'id');
    $storeName = data_get($store, 'store_name');
    $storeAddress = data_get($store, 'address');
    $storeDistrict = data_get($store, 'district');
    $storeHours = data_get($store, 'pickup_hours', '08:00-19:00 WITA');
    $storeMapsUrl = data_get($store, 'maps_url');
    $storeRating = number_format((float) data_get($store, 'average_rating', 0), 1);
    $storeRatingCount = (int) data_get($store, 'rating_count', 0);

    $detailCartPayload = [
        'product_id' => (int) $pid,
        'name' => $pname,
        'unit' => $punit,
        'weight_kg_per_unit' => $pweight,
        'original_price' => $poriginal,
        'discount_price' => $pdiscount,
        'max_stock' => $pstock,
        'photo_url' => $primaryPhoto,
        'pickup_deadline' => $pdeadlineRaw,
        'store_id' => (int) $storeId,
        'store_name' => $storeName,
        'store_address' => $storeAddress,
    ];
@endphp

<x-buyer.desktop-navbar
    active-nav="catalog"
    :active-order-count="$activeOrderCount ?? 0"
/>

<header class="sticky top-0 z-20 border-b border-[#E8E6DF] bg-[#FAF9F5] px-[16px] pt-[8px] pb-[9px] lg:hidden">
    <div class="mx-auto flex min-h-[48px] max-w-[768px] items-center gap-[8px]">
        <a href="{{ route('catalog.index') }}"
           aria-label="Kembali ke katalog"
           class="-ml-[8px] flex size-[48px] shrink-0 items-center justify-center rounded-[12px] transition hover:bg-[#E8E6DF]/50">
            <img src="{{ asset('images/icons/arrow-left.svg') }}" alt="" class="h-[24px] w-[24px]">
        </a>
        <h1 class="text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-[#1C241E]">
            Detail Bahan
        </h1>
    </div>
</header>

<main class="mx-auto w-full max-w-[768px] px-[16px] pt-[16px] pb-[150px] lg:max-w-[1040px] lg:px-[24px] lg:pt-[24px] lg:pb-[104px]">
    <nav aria-label="Breadcrumb" class="mb-[16px] hidden items-center gap-[8px] text-[13px] font-medium text-[#5C6860] lg:flex">
        <a href="{{ route('catalog.index') }}" class="hover:text-[#1F5E3B]">Katalog Belanja</a>
        <span>/</span>
        <span class="text-[#1C241E]">{{ $pname }}</span>
    </nav>

    <div class="flex flex-col gap-[16px] lg:grid lg:grid-cols-12 lg:items-start lg:gap-[24px]">
        <div class="flex flex-col gap-[16px] lg:col-span-7">
            <section aria-label="Foto bahan"
                     class="overflow-hidden rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] shadow-[0_2px_8px_rgba(28,36,30,0.04)]">
                <div class="relative aspect-[4/3] w-full overflow-hidden bg-[#FAF9F5]">
                    <img id="detail-main-photo"
                         src="{{ $primaryPhoto }}"
                         alt="{{ $pname }} {{ $punit }}"
                         class="h-full w-full object-cover">

                    <div class="pointer-events-none absolute inset-x-0 top-0 h-[64px] bg-gradient-to-b from-[#1C241E]/50 to-transparent"></div>
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-[64px] bg-gradient-to-t from-[#1C241E]/50 to-transparent"></div>

                    <span class="absolute top-[12px] left-[12px] rounded-full bg-[#D95D24] px-[12px] py-[4px] text-[14px] leading-[18px] font-semibold text-white shadow-sm tabular-nums">
                        -{{ $ppercent }}%
                    </span>

                    @if (count($photoUrls) > 1)
                        <button type="button"
                                id="detail-photo-toggle"
                                data-photos='@json($photoUrls)'
                                class="absolute right-[12px] bottom-[12px] flex min-h-[36px] cursor-pointer items-center gap-[6px] rounded-full bg-[#1C241E]/90 px-[12px] py-[8px] text-[12px] leading-[16px] font-semibold text-white transition hover:bg-[#1C241E] tabular-nums">
                            <img src="{{ asset('images/icons/camera.svg') }}" alt="" class="h-[16px] w-[16px]">
                            <span id="detail-photo-counter">1/{{ count($photoUrls) }} Foto</span>
                        </button>
                    @endif
                </div>
            </section>

            <article class="flex flex-col gap-[12px] rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                <header class="flex items-center gap-[8px]">
                    <img src="{{ asset('images/icons/condition-check.svg') }}" alt="" class="h-[20px] w-[20px] shrink-0">
                    <h2 class="text-[16px] leading-[22px] font-semibold text-[#1C241E]">
                        Kondisi Bahan &amp; Saran Pakai
                    </h2>
                </header>
                <div class="flex flex-col gap-[8px] text-[14px] leading-[20px] text-[#1C241E]">
                    <p>
                        <strong class="font-semibold">Kondisi:</strong>
                        {{ $pcondition }}
                    </p>
                    @if ($pdescription)
                        <p>
                            <strong class="font-semibold">Saran konsumsi:</strong>
                            {{ $pdescription }}
                        </p>
                    @endif
                </div>
            </article>
        </div>

        <div class="flex flex-col gap-[16px] lg:col-span-5">
            <section class="flex flex-col gap-[8px]">
                <div class="flex items-start justify-between gap-[12px]">
                    <h1 class="text-[20px] leading-[28px] font-bold tracking-[-0.2px] text-[#1C241E] lg:text-[24px] lg:leading-[32px]">
                        {{ $pname }} · {{ $punit }}
                    </h1>
                    <span class="shrink-0 rounded-full bg-[#EAF3ED] px-[12px] py-[4px] text-[12px] leading-[16px] font-semibold text-[#1F5E3B] tabular-nums">
                        Sisa {{ $pstock }} {{ $pstockLabel }}
                    </span>
                </div>

                <div class="flex items-baseline gap-[12px]">
                    <span class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-[#1F5E3B] tabular-nums">
                        Rp {{ number_format($pdiscount, 0, ',', '.') }}
                    </span>
                    <span class="text-[16px] leading-[24px] text-[#5C6860] line-through tabular-nums">
                        Rp {{ number_format($poriginal, 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-[8px]">
                    <span class="inline-flex items-center gap-[6px] rounded-full bg-[#EAF3ED] px-[12px] py-[4px] text-[12px] leading-[16px] font-semibold text-[#1F5E3B] tabular-nums">
                        <img src="{{ asset('images/icons/clock-green.svg') }}" alt="" class="h-[16px] w-[16px]">
                        Sesi Tersedia: {{ $pstart }}–{{ $pdeadline }} WITA
                    </span>

                    @foreach ($pcategories as $cat)
                        <span class="inline-flex rounded-full border border-[#E8E6DF] bg-[#FFFFFF] px-[10px] py-[4px] text-[12px] leading-[16px] font-semibold text-[#5C6860]">
                            {{ data_get($cat, 'name') }}
                        </span>
                    @endforeach
                </div>
            </section>

            <article class="flex flex-col gap-[12px] rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                <div class="flex items-start justify-between gap-[12px]">
                    <div class="flex min-w-0 flex-col gap-[6px]">
                        <h2 class="text-[16px] leading-[22px] font-semibold text-[#1C241E]">
                            {{ $storeName }}
                        </h2>
                        <a href="{{ url('/toko/' . $storeId . '/ulasan') }}"
                           class="inline-flex w-fit items-center gap-[4px] rounded-full border border-[#E2E6E3] bg-[#F5F7F5] px-[12px] py-[4px] text-[12px] leading-[16px] font-semibold transition hover:border-[#1F5E3B]/40">
                            <span class="text-[#F59E0B]">★</span>
                            <span class="text-[#1C241E] tabular-nums">{{ $storeRating }}</span>
                            <span class="text-[#5C6860] tabular-nums">({{ $storeRatingCount }} ulasan)</span>
                            <span class="text-[#5C6860]">·</span>
                            <span class="text-[#1F5E3B]">Lihat ulasan ›</span>
                        </a>
                        <p class="text-[14px] leading-[20px] text-[#5C6860]">
                            {{ $storeAddress }} · {{ $storeDistrict }}
                        </p>
                    </div>

                    @if ($storeMapsUrl)
                        <a href="{{ $storeMapsUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-[4px] rounded-[12px] border border-[#E8E6DF] bg-[#FFFFFF] px-[13px] text-[14px] font-semibold text-[#1C241E] transition hover:border-[#1F5E3B]/40">
                            <img src="{{ asset('images/icons/map-pin.svg') }}" alt="" class="h-[18px] w-[18px]">
                            Peta
                        </a>
                    @endif
                </div>

                <div class="flex items-center gap-[6px] border-t border-[#E8E6DF] pt-[9px] text-[14px] leading-[20px] text-[#1C241E] tabular-nums">
                    <img src="{{ asset('images/icons/clock-dark.svg') }}" alt="" class="h-[18px] w-[18px] shrink-0">
                    <span>Buka {{ str_replace(':', '.', $storeHours) }}</span>
                </div>
            </article>

            <aside class="flex items-start gap-[10px] rounded-[16px] border border-[#F3D9B1] bg-[#FEF5E7] p-[17px]">
                <img src="{{ asset('images/icons/timer-amber.svg') }}" alt="" class="mt-[2px] h-[20px] w-[20px] shrink-0">
                <p class="text-[14px] leading-[20px] text-[#945B09]">
                    Wajib diambil maks. 60 menit setelah pesan (stok dilepas otomatis jika lewat). Bayar di lapak saat ambil (Tunai/QRIS).
                </p>
            </aside>

            <section class="hidden flex-col gap-[12px] rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)] lg:flex">
                <div class="flex items-center justify-between gap-[12px]">
                    <div class="flex items-center overflow-hidden rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5]">
                        <button type="button"
                                data-qty-step="-1"
                                aria-label="Kurangi jumlah"
                                class="flex size-[48px] cursor-pointer items-center justify-center text-[18px] font-bold text-[#1C241E] transition hover:bg-[#E8E6DF]/50">
                            −
                        </button>
                        <span class="detail-qty-display min-w-[68px] text-center text-[15px] font-semibold text-[#1C241E] tabular-nums">
                            1 {{ $pstockLabel }}
                        </span>
                        <button type="button"
                                data-qty-step="1"
                                aria-label="Tambah jumlah"
                                class="flex size-[48px] cursor-pointer items-center justify-center text-[18px] font-bold text-[#1C241E] transition hover:bg-[#E8E6DF]/50">
                            +
                        </button>
                    </div>

                    <div class="text-right">
                        <p class="text-[12px] leading-[16px] font-semibold text-[#5C6860]">Bayar di Lapak</p>
                        <p class="detail-total-display text-[18px] leading-[24px] font-bold text-[#1F5E3B] tabular-nums">
                            Rp {{ number_format($pdiscount, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                @if ($isAvailable)
                    <button type="button"
                            data-detail-add
                            data-product='@json($detailCartPayload)'
                            class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-[#1F5E3B] px-[16px] text-[15px] leading-[20px] font-semibold text-white transition hover:bg-[#16442B]">
                        Tambah ke Keranjang
                    </button>
                @else
                    <button type="button"
                            disabled
                            class="flex min-h-[48px] w-full cursor-not-allowed items-center justify-center rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-[16px] text-[15px] leading-[20px] font-semibold text-[#5C6860]">
                        Stok Habis
                    </button>
                @endif
            </section>
        </div>
    </div>
</main>

<x-buyer.cart-modal :catalog-url="route('catalog.index')" />

<footer class="fixed inset-x-0 bottom-0 z-30 border-t border-[#E8E6DF] bg-[#FFFFFF] px-[16px] pt-[12px] pb-[14px] shadow-[0_-4px_8px_rgba(28,36,30,0.06)] lg:hidden">
    <div class="mx-auto flex max-w-[768px] flex-col gap-[8px]">
        <div class="flex items-center justify-between gap-[12px]">
            <div class="flex items-center overflow-hidden rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5]">
                <button type="button"
                        data-qty-step="-1"
                        aria-label="Kurangi jumlah"
                        class="flex size-[48px] cursor-pointer items-center justify-center text-[18px] font-bold text-[#1C241E]">
                    −
                </button>
                <span class="detail-qty-display min-w-[64px] text-center text-[15px] font-semibold text-[#1C241E] tabular-nums">
                    1 {{ $pstockLabel }}
                </span>
                <button type="button"
                        data-qty-step="1"
                        aria-label="Tambah jumlah"
                        class="flex size-[48px] cursor-pointer items-center justify-center text-[18px] font-bold text-[#1C241E]">
                    +
                </button>
            </div>

            <div class="text-right">
                <p class="text-[12px] leading-[16px] font-semibold text-[#5C6860]">Bayar di Lapak</p>
                <p class="detail-total-display text-[18px] leading-[24px] font-bold text-[#1F5E3B] tabular-nums">
                    Rp {{ number_format($pdiscount, 0, ',', '.') }}
                </p>
            </div>
        </div>

        @if ($isAvailable)
            <button type="button"
                    data-detail-add
                    data-product='@json($detailCartPayload)'
                    class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-[#1F5E3B] px-[16px] text-[15px] leading-[20px] font-semibold text-white transition hover:bg-[#16442B]">
                Tambah ke Keranjang
            </button>
        @else
            <button type="button"
                    disabled
                    class="flex min-h-[48px] w-full cursor-not-allowed items-center justify-center rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-[16px] text-[15px] leading-[20px] font-semibold text-[#5C6860]">
                Stok Habis
            </button>
        @endif
    </div>
</footer>
@endsection

@push('scripts')
<script>
    (function () {
        const photoToggle = document.getElementById('detail-photo-toggle');
        const mainPhoto = document.getElementById('detail-main-photo');
        const photoCounter = document.getElementById('detail-photo-counter');

        if (photoToggle && mainPhoto && photoCounter) {
            let photos = [];
            try {
                photos = JSON.parse(photoToggle.dataset.photos || '[]');
            } catch (_) {}
            let currentIdx = 0;

            photoToggle.addEventListener('click', () => {
                if (photos.length < 2) return;
                currentIdx = (currentIdx + 1) % photos.length;
                mainPhoto.src = photos[currentIdx];
                photoCounter.textContent = `${currentIdx + 1}/${photos.length} Foto`;
            });
        }

        const unitPrice = {{ (int) $pdiscount }};
        const maxStock = Math.max(1, {{ (int) $pstock }});
        const stockLabel = @json($pstockLabel);
        let qty = 1;

        function formatRupiah(amount) {
            return 'Rp ' + amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function syncQty() {
            document.querySelectorAll('.detail-qty-display').forEach((el) => {
                el.textContent = `${qty} ${stockLabel}`;
            });
            document.querySelectorAll('.detail-total-display').forEach((el) => {
                el.textContent = formatRupiah(qty * unitPrice);
            });
            document.querySelectorAll('[data-detail-add]').forEach((btn) => {
                btn.dataset.quantity = String(qty);
            });
        }

        document.querySelectorAll('[data-qty-step]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const delta = parseInt(btn.dataset.qtyStep, 10) || 0;
                qty = Math.min(maxStock, Math.max(1, qty + delta));
                syncQty();
            });
        });

        syncQty();
    })();
</script>
@endpush

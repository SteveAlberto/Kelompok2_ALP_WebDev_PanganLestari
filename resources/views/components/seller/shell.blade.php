@props([
    'store' => null,
    'activeNav' => 'dashboard',
    'pendingCount' => 0,
    'hideBottomNav' => false,
    'desktopPadding' => true,
])

@php
    $storeObj = is_array($store) ? (object) $store : ($store ?? (object) [
        'id' => 1,
        'slug' => 'daeng-rani',
        'store_name' => 'Lapak Daeng Rani',
        'address' => 'Pasar Terong Blok B, Makassar',
        'short_address' => 'Pasar Terong Blok B',
        'district' => 'Bontoala',
        'is_open' => true,
        'rating_avg' => 4.8,
        'rating_count' => 24,
    ]);

    $storeSlug = $storeObj->slug ?? $storeObj->id ?? 'daeng-rani';
    $storeName = $storeObj->store_name ?? 'Lapak PanganLestari';
    $shortAddress = $storeObj->short_address ?? $storeObj->address ?? 'Kota Makassar';
    $isOpen = (bool) ($storeObj->is_open ?? true);
    $ratingAvg = number_format((float) ($storeObj->rating_avg ?? 4.8), 1);
    $ratingCount = (int) ($storeObj->rating_count ?? 24);
    $badgeCount = (int) $pendingCount;

    $ratingsUrl = \Illuminate\Support\Facades\Route::has('stores.ratings')
        ? route('stores.ratings', ['store' => $storeSlug])
        : url('/lapak/' . $storeSlug . '/ulasan');
    $dashboardUrl = \Illuminate\Support\Facades\Route::has('seller.dashboard')
        ? route('seller.dashboard')
        : url('/lapak');
    $createProductUrl = \Illuminate\Support\Facades\Route::has('seller.products.create')
        ? route('seller.products.create')
        : url('/lapak/produk/tambah');
    $verifyUrl = \Illuminate\Support\Facades\Route::has('seller.verify')
        ? route('seller.verify')
        : url('/lapak/verifikasi');
    $historyUrl = \Illuminate\Support\Facades\Route::has('seller.orders.history')
        ? route('seller.orders.history')
        : url('/lapak/riwayat');
    $accountUrl = \Illuminate\Support\Facades\Route::has('seller.account')
        ? route('seller.account')
        : url('/lapak/akun');
    $catalogUrl = \Illuminate\Support\Facades\Route::has('catalog.index')
        ? route('catalog.index')
        : url('/katalog');
    $statusToggleUrl = \Illuminate\Support\Facades\Route::has('seller.status.update')
        ? route('seller.status.update')
        : url('/lapak/status');
@endphp

<div class="min-h-screen bg-[#FAF9F5] text-[#1C241E] lg:flex">
    <aside class="hidden lg:flex lg:w-[240px] lg:shrink-0 lg:flex-col lg:justify-between bg-[#FFFFFF] border-r border-[#E8E6DF] px-4 py-4 sticky top-0 h-screen overflow-y-auto">
        <div class="flex flex-col gap-4">
            <a href="{{ $dashboardUrl }}" class="flex items-center gap-2 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F5E3B]">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#EAF3ED] text-[#1F5E3B]">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                </span>
                <span class="text-[18px] leading-[24px] font-bold tracking-[-0.45px] text-[#1C241E]">
                    PanganLestari
                </span>
            </a>

            <div class="flex flex-col gap-2 rounded-[16px] border border-[#E8E6DF] bg-[#FAF9F5] p-3">
                <div class="flex flex-col gap-0.5">
                    <p class="text-[16px] leading-[22px] font-semibold text-[#1C241E] truncate" title="{{ $storeName }}">
                        {{ $storeName }}
                    </p>
                    <p class="text-[14px] leading-[20px] text-[#5C6860] truncate" title="{{ $shortAddress }}">
                        {{ $shortAddress }}
                    </p>
                </div>

                <div class="flex flex-col items-start gap-1.5">
                    <form method="POST" action="{{ $statusToggleUrl }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_open" value="{{ $isOpen ? 0 : 1 }}">
                        <button type="submit"
                                title="Klik untuk ubah status buka/tutup lapak"
                                class="inline-flex min-h-[32px] items-center gap-1.5 rounded-full px-2.5 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] transition cursor-pointer {{ $isOpen ? 'bg-[#EAF3ED] text-[#1F5E3B] hover:bg-[#dcebe1]' : 'bg-[#FEECEB] text-[#B42318] hover:bg-[#fbdad8]' }}">
                            <span class="size-2 rounded-full {{ $isOpen ? 'bg-[#1F5E3B]' : 'bg-[#B42318]' }}"></span>
                            <span>{{ $isOpen ? 'Lapak Buka' : 'Lapak Tutup' }}</span>
                        </button>
                    </form>

                    <a href="{{ $ratingsUrl }}"
                       class="inline-flex min-h-[32px] items-center gap-1 rounded-full border border-[#E8E6DF] bg-[#FFFFFF] px-2.5 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#1C241E] transition hover:border-[#1F5E3B]/40 tabular-nums">
                        <span class="text-[#F59E0B]" aria-hidden="true">★</span>
                        <span>{{ $ratingAvg }} ({{ $ratingCount }} ulasan)</span>
                    </a>
                </div>
            </div>

            <nav aria-label="Navigasi mitra penjual" class="flex flex-col gap-1">
                <a href="{{ $dashboardUrl }}"
                   class="flex min-h-[48px] items-center gap-2 rounded-[12px] px-3 py-3 text-[14px] leading-[18px] font-semibold transition {{ $activeNav === 'dashboard' ? 'bg-[#EAF3ED] text-[#1F5E3B]' : 'text-[#1C241E] hover:bg-[#FAF9F5]' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                        <path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/>
                        <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>
                        <path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/>
                        <path d="M2 7h20"/>
                        <path d="M22 7v3a2 2 0 0 1-2 2a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12a2 2 0 0 1-2-2V7"/>
                    </svg>
                    <span>Dasbor Lapak</span>
                </a>

                <a href="{{ $createProductUrl }}"
                   class="flex min-h-[48px] items-center gap-2 rounded-[12px] px-3 py-3 text-[14px] leading-[18px] font-semibold transition {{ $activeNav === 'create' ? 'bg-[#EAF3ED] text-[#1F5E3B]' : 'text-[#1C241E] hover:bg-[#FAF9F5]' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                        <rect width="18" height="18" x="3" y="3" rx="2"/>
                        <path d="M8 12h8"/>
                        <path d="M12 8v8"/>
                    </svg>
                    <span>Tambah Stok</span>
                </a>

                <a href="{{ $verifyUrl }}"
                   class="flex min-h-[48px] items-center justify-between rounded-[12px] px-3 py-3 text-[14px] leading-[18px] font-semibold transition {{ $activeNav === 'verify' ? 'bg-[#EAF3ED] text-[#1F5E3B]' : 'text-[#1C241E] hover:bg-[#FAF9F5]' }}">
                    <span class="flex items-center gap-2">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                            <rect width="18" height="14" x="3" y="5" rx="2"/>
                            <path d="M7 15h4"/>
                            <path d="M15 15h2"/>
                            <path d="M7 11h2"/>
                            <path d="M13 11h4"/>
                        </svg>
                        <span>Verifikasi Kode</span>
                    </span>
                    @if ($badgeCount > 0)
                        <span class="inline-flex h-6 min-w-[24px] items-center justify-center rounded-full bg-[#D95D24] px-2 text-[12px] leading-[16px] font-semibold text-[#171D19] tabular-nums">
                            {{ $badgeCount }}
                        </span>
                    @endif
                </a>

                <a href="{{ $historyUrl }}"
                   class="flex min-h-[48px] items-center gap-2 rounded-[12px] px-3 py-3 text-[14px] leading-[18px] font-semibold transition {{ $activeNav === 'history' ? 'bg-[#EAF3ED] text-[#1F5E3B]' : 'text-[#1C241E] hover:bg-[#FAF9F5]' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                        <path d="M3 3v5h5"/>
                        <path d="M12 7v5l4 2"/>
                    </svg>
                    <span>Riwayat Penjualan</span>
                </a>

                <a href="{{ $ratingsUrl }}"
                   class="flex min-h-[44px] items-center gap-2 rounded-[12px] px-3 py-2.5 text-[14px] leading-[18px] font-semibold text-[#5C6860] transition hover:bg-[#FAF9F5] hover:text-[#1C241E]">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        <path d="m12 7 1.18 2.39 2.64.38-1.91 1.86.45 2.63L12 13.02l-2.36 1.24.45-2.63-1.91-1.86 2.64-.38z"/>
                    </svg>
                    <span>Lihat Ulasan Pembeli</span>
                </a>

                <a href="{{ $accountUrl }}"
                   class="flex min-h-[48px] items-center gap-2 rounded-[12px] px-3 py-2 text-[14px] leading-[18px] font-semibold transition {{ $activeNav === 'account' ? 'bg-[#EAF3ED] text-[#1F5E3B]' : 'text-[#1C241E] hover:bg-[#FAF9F5]' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <span class="leading-[18px]">Akun &amp; Pengaturan Lapak</span>
                </a>
            </nav>
        </div>

        <div class="border-t border-[#E8E6DF] pt-3 mt-4">
            <a href="{{ $catalogUrl }}"
               class="flex min-h-[48px] items-center gap-2 rounded-[12px] px-3 py-3 text-[14px] leading-[18px] font-semibold text-[#5C6860] transition hover:bg-[#FAF9F5] hover:text-[#1C241E]">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                    <path d="M15 3h6v6"/>
                    <path d="M10 14 21 3"/>
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                </svg>
                <span>Lihat Katalog Pembeli</span>
            </a>
        </div>
    </aside>

    <main class="flex-1 min-w-0 {{ $hideBottomNav ? 'pb-[96px] lg:pb-10' : 'pb-[88px] lg:pb-10' }} {{ $desktopPadding ? 'lg:px-8 xl:px-[72px] lg:py-6' : '' }}">
        <div class="mx-auto w-full max-w-[768px] lg:max-w-[1024px]">
            {{ $slot }}
        </div>
    </main>

    @unless ($hideBottomNav)
        @php
            $isLapakTab = in_array($activeNav, ['dashboard', 'history'], true);
            $isVerifyTab = $activeNav === 'verify';
            $isAccountTab = $activeNav === 'account';
        @endphp
        <nav aria-label="Navigasi penjual"
             class="fixed inset-x-0 bottom-0 z-30 border-t border-[#E8E6DF] bg-[#FFFFFF] shadow-[0_-4px_8px_rgba(28,36,30,0.06)] lg:hidden">
            <div class="mx-auto flex h-[68px] max-w-[768px] items-stretch justify-center">
                <a href="{{ $dashboardUrl }}"
                   class="flex flex-1 flex-col items-center justify-center gap-1 min-h-[48px] transition {{ $isLapakTab ? 'text-[#1F5E3B]' : 'text-[#5C6860] hover:text-[#1C241E]' }}"
                   @if($isLapakTab) aria-current="page" @endif>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="{{ $isLapakTab ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="{{ $isLapakTab ? '1.6' : '2' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/>
                        <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>
                        <path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/>
                        <path d="M2 7h20"/>
                    </svg>
                    <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px]">Lapak</span>
                </a>

                <a href="{{ $verifyUrl }}"
                   class="flex flex-1 flex-col items-center justify-center gap-1 min-h-[48px] transition {{ $isVerifyTab ? 'text-[#1F5E3B]' : 'text-[#5C6860] hover:text-[#1C241E]' }}"
                   @if($isVerifyTab) aria-current="page" @endif>
                    <span class="relative inline-flex">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="18" height="14" x="3" y="5" rx="2"/>
                            <path d="M7 15h4"/>
                            <path d="M15 15h2"/>
                            <path d="M7 11h2"/>
                            <path d="M13 11h4"/>
                        </svg>
                        @if ($badgeCount > 0)
                            <span class="absolute -right-2 -top-1 inline-flex h-[20px] min-w-[20px] items-center justify-center rounded-full bg-[#D95D24] px-1.5 text-[12px] leading-[16px] font-semibold text-[#171D19] tabular-nums">
                                {{ $badgeCount }}
                            </span>
                        @endif
                    </span>
                    <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px]">Verifikasi</span>
                </a>

                <a href="{{ $accountUrl }}"
                   class="flex flex-1 flex-col items-center justify-center gap-1 min-h-[48px] transition {{ $isAccountTab ? 'text-[#1F5E3B]' : 'text-[#5C6860] hover:text-[#1C241E]' }}"
                   @if($isAccountTab) aria-current="page" @endif>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="{{ $isAccountTab ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="{{ $isAccountTab ? '1.6' : '2' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px]">Akun</span>
                </a>
            </div>
        </nav>
    @endunless
</div>

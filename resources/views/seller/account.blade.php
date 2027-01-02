@extends('layouts.app')

@section('title', 'Akun & Pengaturan Lapak — PanganLestari')

@section('content')
@php
    $storeObj = is_array($store ?? null) ? (object) $store : ($store ?? (object) [
        'id' => 0,
        'slug' => '0',
        'store_name' => 'Lapak PanganLestari',
        'address' => 'Kota Makassar',
        'short_address' => 'Kota Makassar',
        'district' => '',
        'phone' => '',
        'pickup_hours' => '08:00-19:00 WITA',
        'maps_url' => '',
        'is_open' => true,
        'rating_avg' => 0,
        'rating_count' => 0,
    ]);

    $isOpen = (bool) ($storeObj->is_open ?? true);
    $storeSlug = $storeObj->slug ?? $storeObj->id ?? 'daeng-rani';

    $makassarDistricts = $districts ?? [
        'Biringkanaya',
        'Bontoala',
        'Kepulauan Sangkarrang',
        'Makassar',
        'Mamajang',
        'Manggala',
        'Mariso',
        'Panakkukang',
        'Rappocini',
        'Tallo',
        'Tamalanrea',
        'Tamalate',
        'Ujung Pandang',
        'Ujung Tanah',
        'Wajo',
    ];

    $statusUrl = \Illuminate\Support\Facades\Route::has('seller.status.update')
        ? route('seller.status.update')
        : url('/lapak/status');
    $profileUrl = \Illuminate\Support\Facades\Route::has('seller.profile.update')
        ? route('seller.profile.update')
        : url('/lapak/profil');
    $userAccountUrl = \Illuminate\Support\Facades\Route::has('seller.user.update')
        ? route('seller.user.update')
        : url('/lapak/akun-pengguna');
    $sellerAccount = $sellerUser ?? auth()->user();
    $oldStr = static function (string $key, mixed $default = ''): string {
        $val = old($key);
        if ($val === null) {
            return (string) ($default ?? '');
        }
        return is_scalar($val) ? (string) $val : (string) ($default ?? '');
    };
    $ratingsUrl = \Illuminate\Support\Facades\Route::has('stores.ratings')
        ? route('stores.ratings', ['store' => $storeSlug])
        : url('/lapak/' . $storeSlug . '/ulasan');
    $logoutUrl = \Illuminate\Support\Facades\Route::has('logout')
        ? route('logout')
        : url('/keluar');
@endphp

<x-seller.shell
    :store="$storeObj"
    active-nav="account"
    :pending-count="$pendingCount ?? 2"
>
    <header class="sticky top-0 z-20 flex min-h-[64px] items-center border-b border-border-organic bg-canvas/95 px-4 py-2 backdrop-blur-sm lg:hidden">
        <p class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-ink">
            Akun &amp; Pengaturan Lapak
        </p>
    </header>

    <header class="mb-6 hidden flex-col gap-1 lg:flex">
        <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-ink">
            Akun &amp; Pengaturan Lapak
        </h1>
        <p class="text-[14px] leading-[20px] text-muted">
            Atur status operasional lapak, alamat pasar di Kota Makassar, dan jadwal pengambilan bahan baku.
        </p>
    </header>

    @if ($errors->any())
        <div class="mx-4 mt-4 rounded-[16px] border border-danger-text/25 bg-danger-bg p-4 text-[14px] text-danger-text lg:mx-0 lg:mt-0 lg:mb-5">
            <p class="font-semibold">Periksa kembali data pengaturan lapak:</p>
            <ul class="mt-1 list-disc pl-5 text-[13px] space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 px-4 pt-4 lg:grid-cols-12 lg:items-start lg:gap-6 lg:px-0 lg:pt-0">
        <div class="flex flex-col gap-4 lg:col-span-5">
            <section aria-label="Profil lapak" class="flex items-center gap-3 rounded-[16px] border border-border-organic bg-surface p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                <div class="flex size-14 shrink-0 items-center justify-center rounded-full bg-soft-sage text-primary">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2l1 4a3 3 0 0 1-1.5 2.6V19a1 1 0 0 1-1 1H5.5a1 1 0 0 1-1-1v-6.4A3 3 0 0 1 3 10l1-4Zm6 9v3h4v-3h-4Z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="truncate text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-ink">
                        {{ $storeObj->store_name }}
                    </h2>
                    <p class="mt-0.5 text-[14px] leading-[20px] text-muted">
                        {{ $storeObj->address }}
                        @if (!empty($storeObj->district))
                            · Kec. {{ $storeObj->district }}
                        @endif
                        @if (!empty($storeObj->phone))
                            · {{ $storeObj->phone }}
                        @endif
                    </p>
                </div>
            </section>

            <section aria-label="Status operasional lapak" class="flex flex-col gap-2.5 rounded-[16px] border border-border-organic bg-surface p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex flex-col gap-0.5">
                        <h2 class="text-[16px] leading-[22px] font-semibold text-ink">
                            Status Lapak Sekarang
                        </h2>
                        <p class="text-[14px] leading-[18px] font-semibold {{ $isOpen ? 'text-primary' : 'text-danger-text' }}">
                            {{ $isOpen ? 'Lapak Buka · Menerima pesanan' : 'Lapak Tutup · Tidak menerima pesanan' }}
                        </p>
                    </div>

                    <form method="POST" action="{{ $statusUrl }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_open" value="{{ $isOpen ? 0 : 1 }}">
                        <button type="submit"
                                role="switch"
                                aria-checked="{{ $isOpen ? 'true' : 'false' }}"
                                aria-label="Ubah status buka atau tutup lapak"
                                class="relative inline-flex h-[36px] w-[64px] shrink-0 items-center rounded-full p-1 transition cursor-pointer {{ $isOpen ? 'bg-primary justify-end' : 'bg-[#D0D5D1] justify-start' }}">
                            <span class="size-7 rounded-full bg-surface shadow-sm transition-transform"></span>
                        </button>
                    </form>
                </div>

                <div class="border-t border-border-organic pt-2">
                    @if (!empty($storeObj->admin_suspended))
                        <p class="text-[13px] leading-[19px] font-semibold text-danger-text">
                            Lapak ini sedang dinonaktifkan sementara oleh Admin akibat laporan pembeli. Hubungi tim PanganLestari untuk membuka kembali.
                        </p>
                    @else
                        <p class="text-[14px] leading-[20px] text-muted">
                            Matikan saat lapak tutup agar stok tidak bisa dipesan pembeli.
                        </p>
                    @endif
                </div>
            </section>

            <nav aria-label="Tautan cepat lapak" class="overflow-hidden rounded-[16px] border border-border-organic bg-surface shadow-[0_2px_8px_rgba(28,36,30,0.04)]">
                <a href="#form-pengaturan-lapak"
                   class="flex min-h-[56px] items-center justify-between gap-3 px-4 py-3.5 transition hover:bg-canvas">
                    <span class="flex items-center gap-3">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-primary" aria-hidden="true">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span class="text-[14px] leading-[18px] font-semibold text-ink">Edit Info Lapak &amp; Lokasi Pasar</span>
                    </span>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </a>

                <a href="#input-pickup-hours"
                   class="flex min-h-[56px] items-center justify-between gap-3 border-t border-border-organic px-4 py-3 transition hover:bg-canvas">
                    <span class="flex items-center gap-3">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-primary" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span class="flex flex-col">
                            <span class="text-[14px] leading-[18px] font-semibold text-ink">Atur Jam Operasional</span>
                            <span class="text-[13px] leading-[18px] text-muted">{{ $storeObj->pickup_hours ?? 'Setiap hari, 08.00–19.00 WITA' }}</span>
                        </span>
                    </span>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </a>

                <a href="{{ $ratingsUrl }}"
                   class="flex min-h-[56px] items-center justify-between gap-3 border-t border-border-organic px-4 py-3 transition hover:bg-canvas">
                    <span class="flex items-center gap-3">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-star" aria-hidden="true">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                        </svg>
                        <span class="flex flex-col">
                            <span class="text-[14px] leading-[18px] font-semibold text-ink">Ulasan Pembeli Lapak</span>
                            <span class="text-[13px] leading-[18px] text-muted tabular-nums">★ {{ number_format((float) ($storeObj->rating_avg ?? 4.8), 1) }} ({{ (int) ($storeObj->rating_count ?? 24) }} ulasan)</span>
                        </span>
                    </span>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </a>
            </nav>

            <form method="POST" action="{{ $logoutUrl }}" class="hidden lg:block">
                @csrf
                <button type="submit"
                        class="flex min-h-[48px] w-full items-center justify-center gap-2 rounded-[12px] border border-danger-text bg-surface px-4 py-3 text-[14px] leading-[18px] font-semibold text-danger-text transition hover:bg-danger-bg cursor-pointer">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" x2="9" y1="12" y2="12"/>
                    </svg>
                    <span>Keluar dari Akun</span>
                </button>
            </form>
        </div>

        <div class="flex flex-col gap-4 lg:col-span-7">
        <section id="form-pengaturan-lapak" aria-label="Form pengaturan profil lapak" class="rounded-[16px] border border-border-organic bg-surface p-4 shadow-[0_2px_8px_rgba(28,36,30,0.04)] lg:p-6">
            <h2 class="text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-ink">
                Informasi &amp; Lokasi Lapak
            </h2>
            <p class="mt-1 text-[14px] leading-[20px] text-muted">
                Data ini ditampilkan kepada pembeli agar mudah menemukan lapak Anda saat pengambilan bahan baku.
            </p>

            <form method="POST" action="{{ $profileUrl }}" class="mt-4 flex flex-col gap-4">
                @csrf
                @method('PATCH')

                <div class="flex flex-col gap-1.5">
                    <label for="input-store-name" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Nama Lapak <span class="text-danger-text">*</span>
                    </label>
                    <input id="input-store-name"
                           name="store_name"
                           type="text"
                           required
                           maxlength="120"
                           value="{{ $oldStr('store_name', $storeObj->store_name ?? '') }}"
                           placeholder="Contoh: Lapak Daeng Rani"
                           class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[15px] text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="input-district" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Kecamatan (Kota Makassar) <span class="text-danger-text">*</span>
                    </label>
                    <div class="relative">
                        <select id="input-district"
                                name="district"
                                required
                                class="min-h-[48px] w-full cursor-pointer appearance-none rounded-[12px] border border-border-organic bg-surface py-3 pr-10 pl-3.5 text-[15px] text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            <option value="" disabled @selected(!$oldStr('district', $storeObj->district ?? ''))>Pilih 1 dari 15 kecamatan Makassar</option>
                            @foreach ($makassarDistricts as $kec)
                                <option value="{{ $kec }}" @selected($oldStr('district', $storeObj->district ?? '') === $kec)>
                                    {{ $kec }}
                                </option>
                            @endforeach
                        </select>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted" aria-hidden="true">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="input-address" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Alamat Lengkap / Blok Pasar <span class="text-danger-text">*</span>
                    </label>
                    <textarea id="input-address"
                              name="address"
                              rows="2"
                              required
                              maxlength="255"
                              placeholder="Contoh: Pasar Terong Blok B No. 14, Makassar"
                              class="w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[14px] leading-[20px] text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">{{ $oldStr('address', $storeObj->address ?? '') }}</textarea>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="input-pickup-hours" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Jam Operasional Pengambilan <span class="text-danger-text">*</span>
                    </label>
                    <input id="input-pickup-hours"
                           name="pickup_hours"
                           type="text"
                           required
                           maxlength="60"
                           value="{{ $oldStr('pickup_hours', $storeObj->pickup_hours ?? '08:00-19:00 WITA') }}"
                           placeholder="Setiap hari, 08.00–19.00 WITA"
                           class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[15px] text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <label for="input-maps-url" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Tautan Google Maps (Opsional)
                        </label>
                        @if (!empty($storeObj->maps_url))
                            <a href="{{ $storeObj->maps_url }}" target="_blank" rel="noopener noreferrer"
                               class="text-[12px] font-semibold text-primary hover:underline">
                                Uji Buka Peta ↗
                            </a>
                        @endif
                    </div>
                    <input id="input-maps-url"
                           name="maps_url"
                           type="url"
                           value="{{ $oldStr('maps_url', $storeObj->maps_url ?? '') }}"
                           placeholder="https://maps.google.com/?q=..."
                           class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[14px] text-ink placeholder:text-muted/70 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="flex min-h-[48px] w-full items-center justify-center rounded-[12px] bg-primary px-5 py-3 text-[15px] leading-[20px] font-semibold text-surface transition hover:bg-primary-hover cursor-pointer">
                        Simpan Perubahan Lapak
                    </button>
                </div>
            </form>
        </section>

        <section id="form-akun-penjual" aria-label="Pengaturan akun dan kata sandi penjual" class="rounded-[16px] border border-border-organic bg-surface p-4 shadow-[0_2px_8px_rgba(28,36,30,0.04)] lg:p-6">
            <h2 class="text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-ink">
                Data Akun &amp; Kata Sandi
            </h2>
            <p class="mt-1 text-[14px] leading-[20px] text-muted">
                Perbarui nama pemilik, nomor WhatsApp, atau ubah kata sandi akun penjual Anda.
            </p>

            <form method="POST" action="{{ $userAccountUrl }}" class="mt-4 flex flex-col gap-4">
                @csrf
                @method('PATCH')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <label for="seller-user-name" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Nama Pemilik <span class="text-danger-text">*</span>
                        </label>
                        <input id="seller-user-name"
                               name="name"
                               type="text"
                               required
                               maxlength="120"
                               value="{{ $oldStr('name', $sellerAccount?->name ?? '') }}"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[15px] text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="seller-user-phone" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Nomor WhatsApp <span class="text-danger-text">*</span>
                        </label>
                        <input id="seller-user-phone"
                               name="phone"
                               type="tel"
                               required
                               inputmode="tel"
                               value="{{ $oldStr('phone', $sellerAccount?->phone ?? ($storeObj->phone ?? '')) }}"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[15px] text-ink tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <label for="seller-user-current-password" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Kata Sandi Saat Ini
                        </label>
                        <input id="seller-user-current-password"
                               name="current_password"
                               type="password"
                               autocomplete="current-password"
                               placeholder="Wajib jika ubah WA / sandi"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[15px] text-ink placeholder:text-muted/70 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="seller-user-password" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Kata Sandi Baru (Opsional)
                        </label>
                        <input id="seller-user-password"
                               name="password"
                               type="password"
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="Min. 8 karakter · kosongkan jika tetap"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[15px] text-ink placeholder:text-muted/70 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="flex min-h-[48px] w-full items-center justify-center rounded-[12px] border border-primary bg-surface px-5 py-3 text-[15px] leading-[20px] font-semibold text-primary transition hover:bg-soft-sage cursor-pointer">
                        Simpan Data Akun
                    </button>
                </div>
            </form>
        </section>
        </div>

        <form method="POST" action="{{ $logoutUrl }}" class="lg:hidden">
            @csrf
            <button type="submit"
                    class="flex min-h-[48px] w-full items-center justify-center gap-2 rounded-[12px] border border-danger-text bg-surface px-4 py-3 text-[14px] leading-[18px] font-semibold text-danger-text transition hover:bg-danger-bg cursor-pointer">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" x2="9" y1="12" y2="12"/>
                </svg>
                <span>Keluar dari Akun</span>
            </button>
        </form>
    </div>
</x-seller.shell>
@endsection

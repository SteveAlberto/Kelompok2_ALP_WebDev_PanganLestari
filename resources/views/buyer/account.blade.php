@extends('layouts.app')

@section('title', 'Akun Saya — PanganLestari')

@section('content')
@php
    $userProfile = $profile ?? [
        'name' => 'Pembeli',
        'phone' => '',
        'district' => null,
    ];
    $impactData = $impact ?? [
        'saved_display' => '0 gr',
        'total_savings' => 0,
    ];
    $activeCount = (int) ($activeOrderCount ?? 0);
    $words = preg_split('/\s+/', trim((string) ($userProfile['name'] ?? 'P')));
    $initials = strtoupper(substr($words[0] ?? 'P', 0, 1) . substr($words[1] ?? '', 0, 1));
    $oldStr = static function (string $key, mixed $default = ''): string {
        $val = old($key, $default);
        return is_scalar($val) ? (string) $val : '';
    };
@endphp

<x-buyer.desktop-navbar
    active-nav="account"
    :active-order-count="$activeCount"
    :districts="$districts ?? []"
/>

<header class="sticky top-0 z-20 flex min-h-[64px] items-center border-b border-border-organic bg-canvas px-[16px] py-[12px] lg:static lg:min-h-0 lg:border-b-0 lg:px-[24px] lg:pt-[24px] lg:pb-0">
    <div class="mx-auto max-w-[1200px]">
        <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-ink">
            Akun Saya
        </h1>
    </div>
</header>

<main class="mx-auto w-full max-w-[1200px] px-[16px] pt-[16px] pb-[112px] lg:px-[24px] lg:pt-[20px] lg:pb-[88px]">
    <div class="grid grid-cols-1 gap-[16px] lg:grid-cols-12 lg:items-start lg:gap-[24px]">
        <section class="flex flex-col gap-[16px] lg:col-span-5">
            <article class="flex items-center gap-[14px] rounded-[16px] border border-border-organic bg-surface p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                <div class="flex size-[56px] shrink-0 items-center justify-center rounded-full bg-soft-sage text-[18px] font-bold text-primary">
                    {{ $initials }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-[8px]">
                        <h2 class="truncate text-[18px] leading-[24px] font-bold text-ink">
                            {{ $userProfile['name'] }}
                        </h2>
                        <span class="shrink-0 rounded-full bg-soft-sage px-[10px] py-[3px] text-[12px] leading-[16px] font-semibold text-primary">
                            Pembeli
                        </span>
                    </div>
                    <p class="mt-[2px] text-[14px] leading-[20px] text-muted tabular-nums">
                        {{ $userProfile['phone'] }} (WhatsApp)
                    </p>
                </div>
            </article>

            <article class="flex items-center gap-[12px] rounded-[16px] border border-border-organic bg-soft-sage p-[17px]">
                <div class="flex size-[44px] shrink-0 items-center justify-center rounded-full bg-surface">
                    <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="" class="h-[24px] w-[24px]">
                </div>
                <div class="min-w-0">
                    <h3 class="text-[16px] leading-[22px] font-semibold text-primary">
                        Dampak Penyelamatanmu
                    </h3>
                    <p class="text-[14px] leading-[20px] font-semibold text-primary tabular-nums">
                        {{ $impactData['saved_display'] }} bahan diselamatkan · Hemat Rp {{ number_format((int) $impactData['total_savings'], 0, ',', '.') }}
                    </p>
                </div>
            </article>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-[8px] rounded-[12px] border border-danger-text bg-surface px-[16px] text-[14px] leading-[18px] font-semibold text-danger-text transition hover:bg-danger-bg">
                    <img src="{{ asset('images/icons/logout-red.svg') }}" alt="" class="h-[20px] w-[20px] shrink-0">
                    <span>Keluar dari Akun</span>
                </button>
            </form>
        </section>

        <section class="flex flex-col gap-[16px] lg:col-span-7">
            <form method="POST"
                  action="{{ route('account.update') }}"
                  class="flex flex-col gap-[14px] rounded-[16px] border border-border-organic bg-surface p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)] lg:p-[20px]">
                @csrf
                @method('PATCH')

                <header class="flex items-center gap-[10px]">
                    <img src="{{ asset('images/icons/user-edit.svg') }}" alt="" class="h-[22px] w-[22px] shrink-0">
                    <h2 class="text-[16px] leading-[22px] font-bold text-ink">
                        Edit Profil &amp; Nomor WhatsApp
                    </h2>
                </header>

                <div class="grid grid-cols-1 gap-[12px] sm:grid-cols-2">
                    <div class="flex flex-col gap-[4px]">
                        <label for="account_name" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Nama Lengkap
                        </label>
                        <input type="text"
                               id="account_name"
                               name="name"
                               value="{{ $oldStr('name', (string) ($userProfile['name'] ?? '')) }}"
                               required
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas px-[13px] text-[14px] text-ink focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                        @error('name')
                            <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-[4px]">
                        <label for="account_phone" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Nomor WhatsApp
                        </label>
                        <input type="tel"
                               id="account_phone"
                               name="phone"
                               value="{{ $oldStr('phone', (string) ($userProfile['phone'] ?? '')) }}"
                               required
                               inputmode="tel"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas px-[13px] text-[14px] text-ink tabular-nums focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                        @error('phone')
                            <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col gap-[4px]">
                    <label for="account_district" class="flex items-center gap-[6px] text-[14px] leading-[18px] font-semibold text-ink">
                        <img src="{{ asset('images/icons/map-pin.svg') }}" alt="" class="h-[18px] w-[18px] shrink-0">
                        <span>Lokasi Utama (Kecamatan Makassar)</span>
                    </label>
                    <div class="relative">
                        @php $selectedDistrict = $oldStr('district', (string) ($userProfile['district'] ?? '')); @endphp
                        <select id="account_district"
                                name="district"
                                class="min-h-[48px] w-full appearance-none rounded-[12px] border border-border-organic bg-canvas py-[12px] pr-[40px] pl-[13px] text-[14px] text-ink focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                            <option value="" {{ empty($selectedDistrict) ? 'selected' : '' }}>Pilih Kecamatan (Opsional)</option>
                            @foreach ($districts as $district)
                                <option value="{{ $district }}" {{ $selectedDistrict === $district ? 'selected' : '' }}>
                                    {{ $district }}
                                </option>
                            @endforeach
                        </select>
                        <img src="{{ asset('images/icons/chevron-down.svg') }}"
                             alt=""
                             class="pointer-events-none absolute top-1/2 right-[13px] h-[20px] w-[20px] -translate-y-1/2">
                    </div>
                    @error('district')
                        <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-[12px] sm:grid-cols-2">
                    <div class="flex flex-col gap-[4px]">
                        <label for="account_current_password" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Kata Sandi Saat Ini
                        </label>
                        <input type="password"
                               id="account_current_password"
                               name="current_password"
                               autocomplete="current-password"
                               placeholder="Wajib jika ubah WA / kata sandi"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas px-[13px] text-[14px] text-ink placeholder:text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                        @error('current_password')
                            <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-[4px]">
                        <label for="account_password" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Kata Sandi Baru (Opsional)
                        </label>
                        <input type="password"
                               id="account_password"
                               name="password"
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="Kosongkan jika tidak mengganti"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas px-[13px] text-[14px] text-ink placeholder:text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                        @error('password')
                            <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-[10px] pt-[4px]">
                    @if (! empty($userProfile['district']))
                        <a href="{{ route('catalog.index', ['district' => $userProfile['district']]) }}"
                           class="inline-flex items-center gap-[4px] text-[13px] font-semibold text-primary hover:text-primary-hover">
                            <span>Lihat bahan di {{ $userProfile['district'] }}</span>
                            <img src="{{ asset('images/icons/chevron-right.svg') }}" alt="" class="h-[16px] w-[16px]">
                        </a>
                    @else
                        <a href="{{ route('catalog.index') }}"
                           class="inline-flex items-center gap-[4px] text-[13px] font-semibold text-primary hover:text-primary-hover">
                            <span>Lihat katalog bahan segar</span>
                            <img src="{{ asset('images/icons/chevron-right.svg') }}" alt="" class="h-[16px] w-[16px]">
                        </a>
                    @endif

                    <button type="submit"
                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-[12px] bg-primary px-[20px] text-[14px] font-semibold text-white transition hover:bg-primary-hover">
                        Simpan Perubahan
                    </button>
                </div>
            </form>

            <article class="flex flex-col gap-[10px] rounded-[16px] border border-border-organic bg-surface p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)] lg:p-[20px]">
                <header class="flex items-center gap-[10px]">
                    <img src="{{ asset('images/icons/help-circle.svg') }}" alt="" class="h-[22px] w-[22px] shrink-0">
                    <h2 class="text-[16px] leading-[22px] font-bold text-ink">
                        Bantuan &amp; Syarat Ketentuan
                    </h2>
                </header>
                <ul class="list-disc space-y-[6px] pl-[20px] text-[14px] leading-[20px] text-muted">
                    <li>Stok dikunci selama <strong class="font-semibold text-ink">60 menit</strong> setelah pesanan dibuat (maks. jam tutup sesi lapak).</li>
                    <li>Tombol <strong class="font-semibold text-ink">+45 menit</strong> aktif otomatis saat sisa waktu ≤ 15 menit dan hanya dapat dipakai 1 kali.</li>
                    <li>Pembayaran dilakukan langsung di lapak saat pengambilan (<strong class="font-semibold text-ink">Tunai / QRIS</strong>).</li>
                    <li>Setiap akun memiliki <strong class="font-semibold text-ink">1 peran permanen</strong>. Laporan kendala dapat dikirim untuk seluruh pesanan di menu Riwayat.</li>
                </ul>
            </article>
        </section>
    </div>
</main>

<x-buyer.cart-modal :catalog-url="route('catalog.index')" />

<x-buyer.mobile-bottom-nav
    active-nav="account"
    :active-order-count="$activeCount"
/>
@endsection

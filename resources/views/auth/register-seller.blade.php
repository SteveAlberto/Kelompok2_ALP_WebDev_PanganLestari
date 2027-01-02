@extends('layouts.app')

@section('title', 'Lengkapi Profil Lapak — PanganLestari')

@section('content')
@php
    $oldStr = static function (string $key, mixed $default = ''): string {
        $val = old($key, $default);
        return is_scalar($val) ? (string) $val : '';
    };
    $pickupHoursOld = $oldStr('pickup_hours', '08:00-19:00 WITA');
    $selectedDistrictOld = $oldStr('district');
    $openTimeDefault = '08:00';
    $closeTimeDefault = '19:00';
    if (preg_match('/^(\d{2}:\d{2})-(\d{2}:\d{2})\s*WITA$/', $pickupHoursOld, $matches)) {
        $openTimeDefault = $matches[1];
        $closeTimeDefault = $matches[2];
    }
    $districtList = $districts ?? [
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
@endphp

<div class="mx-auto flex min-h-screen w-full max-w-[448px] flex-col">
    <header class="sticky top-0 z-10 border-b border-border-organic bg-canvas px-[16px] pt-[8px] pb-[9px]">
        <div class="flex min-h-[48px] items-center justify-between gap-2">
            <div class="flex items-center gap-[4px]">
                <a href="{{ route('register', ['role' => 'seller']) }}"
                   aria-label="Kembali ke langkah 1"
                   class="-ml-[8px] flex size-[48px] shrink-0 items-center justify-center rounded-[12px] transition hover:bg-border-organic/50">
                    <img src="{{ asset('images/icons/arrow-left.svg') }}" alt="" class="h-[24px] w-[24px]">
                </a>
                <h1 class="text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-ink">
                    Lengkapi Profil Lapak
                </h1>
            </div>

            <span class="shrink-0 rounded-full bg-soft-sage px-[12px] py-[4px] text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-primary">
                Langkah 2 dari 2
            </span>
        </div>
    </header>

    <main class="flex flex-1 flex-col gap-[16px] px-[16px] pt-[16px] pb-[40px]">
        <form method="POST" action="{{ route('register.seller.submit') }}" class="flex w-full flex-col gap-[16px]">
            @csrf

            <section class="flex w-full flex-col gap-[12px] rounded-[16px] border border-border-organic bg-surface p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                <div class="flex w-full flex-col gap-[4px]">
                    <label for="store_name" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Nama Lapak / Toko
                    </label>
                    <input type="text"
                           id="store_name"
                           name="store_name"
                           value="{{ $oldStr('store_name') }}"
                           required
                           placeholder="Lapak Daeng Rani"
                           class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas px-[13px] py-[12px] text-[14px] leading-[20px] text-ink placeholder:text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                    @error('store_name')
                        <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full flex-col gap-[4px]">
                    <label for="district" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Area / Kecamatan (Makassar)
                    </label>
                    <div class="relative w-full">
                        <select id="district"
                                name="district"
                                required
                                class="min-h-[48px] w-full appearance-none rounded-[12px] border border-border-organic bg-canvas py-[12px] pr-[40px] pl-[13px] text-[14px] leading-[20px] text-ink focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                            <option value="" disabled {{ $selectedDistrictOld !== '' ? '' : 'selected' }}>Pilih kecamatan di Makassar</option>
                            @foreach ($districtList as $district)
                                <option value="{{ $district }}" {{ $selectedDistrictOld === $district ? 'selected' : '' }}>
                                    {{ $district }}
                                </option>
                            @endforeach
                        </select>
                        <img src="{{ asset('images/icons/chevron-down.svg') }}"
                             alt=""
                             class="pointer-events-none absolute top-1/2 right-[13px] h-[21px] w-[21px] -translate-y-1/2">
                    </div>
                    @error('district')
                        <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full flex-col gap-[4px]">
                    <label for="address" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Alamat Lengkap / Nomor Blok
                    </label>
                    <input type="text"
                           id="address"
                           name="address"
                           value="{{ $oldStr('address') }}"
                           required
                           placeholder="Pasar Terong Blok B No. 12, Makassar"
                           class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas px-[13px] py-[12px] text-[14px] leading-[20px] text-ink placeholder:text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                    @error('address')
                        <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full flex-col gap-[4px]">
                    <span class="text-[14px] leading-[18px] font-semibold text-ink">
                        Jam Operasional Lapak
                    </span>
                    <input type="hidden" name="pickup_hours" id="pickup-hours-input" value="{{ $pickupHoursOld }}">
                    <div class="grid w-full grid-cols-2 gap-[8px]">
                        <div class="flex flex-col gap-[4px]">
                            <label for="open_time" class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted">
                                Buka
                            </label>
                            <div class="relative flex items-center">
                                <input type="time"
                                       id="open_time"
                                       value="{{ $openTimeDefault }}"
                                       required
                                       class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas py-[12px] pr-[52px] pl-[13px] text-[14px] leading-[20px] text-ink tabular-nums focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                                <span class="pointer-events-none absolute right-[12px] text-[12px] font-semibold text-muted">WITA</span>
                            </div>
                        </div>

                        <div class="flex flex-col gap-[4px]">
                            <label for="close_time" class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted">
                                Tutup
                            </label>
                            <div class="relative flex items-center">
                                <input type="time"
                                       id="close_time"
                                       value="{{ $closeTimeDefault }}"
                                       required
                                       class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas py-[12px] pr-[52px] pl-[13px] text-[14px] leading-[20px] text-ink tabular-nums focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                                <span class="pointer-events-none absolute right-[12px] text-[12px] font-semibold text-muted">WITA</span>
                            </div>
                        </div>
                    </div>
                    <p id="pickup-hours-error" class="hidden text-[12px] font-medium text-danger-text">
                        Jam tutup harus lebih akhir daripada jam buka lapak.
                    </p>
                    @error('pickup_hours')
                        <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full flex-col gap-[4px]">
                    <label for="maps_url" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Link Google Maps Lapak (Opsional)
                    </label>
                    <div class="relative flex w-full items-center">
                        <img src="{{ asset('images/icons/map-pin.svg') }}"
                             alt=""
                             class="pointer-events-none absolute top-1/2 left-[12px] h-[20px] w-[20px] -translate-y-1/2">
                        <input type="url"
                               id="maps_url"
                               name="maps_url"
                               value="{{ $oldStr('maps_url') }}"
                               placeholder="Tempel tautan Google Maps di sini"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas py-[12px] pr-[13px] pl-[45px] text-[14px] leading-[20px] text-ink placeholder:text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                    </div>
                    @error('maps_url')
                        <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            <aside class="flex w-full items-center gap-[8px] rounded-[16px] border border-border-organic bg-soft-sage p-[13px]">
                <img src="{{ asset('images/icons/info-circle.svg') }}" alt="" class="h-[20px] w-[20px] shrink-0">
                <p class="text-[14px] leading-[20px] font-normal text-primary">
                    Status lapak bisa diubah kapan saja lewat menu Akun.
                </p>
            </aside>

            <button type="submit"
                    class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-primary px-[16px] py-[14px] text-center text-[15px] leading-[20px] font-semibold text-white transition hover:bg-primary-hover focus:ring-2 focus:ring-primary/30 focus:outline-none">
                Selesai &amp; Buka Lapak
            </button>
        </form>
    </main>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const openInput = document.getElementById('open_time');
        const closeInput = document.getElementById('close_time');
        const hiddenInput = document.getElementById('pickup-hours-input');
        const hoursError = document.getElementById('pickup-hours-error');
        const sellerForm = hiddenInput ? hiddenInput.closest('form') : null;

        function validateHours() {
            if (!openInput || !closeInput) return true;
            const valid = (closeInput.value || '') > (openInput.value || '');
            hoursError?.classList.toggle('hidden', valid);
            return valid;
        }

        function syncPickupHours() {
            if (!openInput || !closeInput || !hiddenInput) return;
            const openVal = openInput.value || '08:00';
            const closeVal = closeInput.value || '19:00';
            hiddenInput.value = `${openVal}-${closeVal} WITA`;
            validateHours();
        }

        if (openInput && closeInput) {
            openInput.addEventListener('change', syncPickupHours);
            closeInput.addEventListener('change', syncPickupHours);
            syncPickupHours();
        }

        sellerForm?.addEventListener('submit', (e) => {
            syncPickupHours();
            if (!validateHours()) {
                e.preventDefault();
                closeInput?.focus();
            }
        });
    })();
</script>
@endpush

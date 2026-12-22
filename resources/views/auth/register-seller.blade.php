@extends('layouts.app')

@section('title', 'Lengkapi Profil Lapak — PanganLestari')

@section('content')
@php
    $pickupHoursOld = old('pickup_hours', '08:00-19:00 WITA');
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
    {{-- Sticky Clean Top Bar --}}
    <header class="sticky top-0 z-10 border-b border-[#E8E6DF] bg-[#FAF9F5] px-[16px] pt-[8px] pb-[9px]">
        <div class="flex min-h-[48px] items-center justify-between gap-2">
            <div class="flex items-center gap-[4px]">
                <a href="{{ route('register', ['role' => 'seller']) }}"
                   aria-label="Kembali ke langkah 1"
                   class="-ml-[8px] flex size-[48px] shrink-0 items-center justify-center rounded-[12px] transition hover:bg-[#E8E6DF]/50">
                    <img src="{{ asset('images/icons/arrow-left.svg') }}" alt="" class="h-[24px] w-[24px]">
                </a>
                <h1 class="text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-[#1C241E]">
                    Lengkapi Profil Lapak
                </h1>
            </div>

            <span class="shrink-0 rounded-full bg-[#EAF3ED] px-[12px] py-[4px] text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#1F5E3B]">
                Langkah 2 dari 2
            </span>
        </div>
    </header>

    {{-- Main Form Content --}}
    <main class="flex flex-1 flex-col gap-[16px] px-[16px] pt-[16px] pb-[40px]">
        <form method="POST" action="{{ route('register.seller.submit') }}" class="flex w-full flex-col gap-[16px]">
            @csrf

            {{-- White Form Card --}}
            <section class="flex w-full flex-col gap-[12px] rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                <div class="flex w-full flex-col gap-[4px]">
                    <label for="store_name" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Nama Lapak / Toko
                    </label>
                    <input type="text"
                           id="store_name"
                           name="store_name"
                           value="{{ old('store_name') }}"
                           required
                           placeholder="Lapak Daeng Rani"
                           class="min-h-[48px] w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-[13px] py-[12px] text-[14px] leading-[20px] text-[#1C241E] placeholder:text-[#5C6860] focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                    @error('store_name')
                        <p class="text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full flex-col gap-[4px]">
                    <label for="district" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Area / Kecamatan (Makassar)
                    </label>
                    <div class="relative w-full">
                        <select id="district"
                                name="district"
                                required
                                class="min-h-[48px] w-full appearance-none rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] py-[12px] pr-[40px] pl-[13px] text-[14px] leading-[20px] text-[#1C241E] focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                            <option value="" disabled {{ old('district') ? '' : 'selected' }}>Pilih kecamatan di Makassar</option>
                            @foreach ($districtList as $district)
                                <option value="{{ $district }}" {{ old('district') === $district ? 'selected' : '' }}>
                                    {{ $district }}
                                </option>
                            @endforeach
                        </select>
                        <img src="{{ asset('images/icons/chevron-down.svg') }}"
                             alt=""
                             class="pointer-events-none absolute top-1/2 right-[13px] h-[21px] w-[21px] -translate-y-1/2">
                    </div>
                    @error('district')
                        <p class="text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full flex-col gap-[4px]">
                    <label for="address" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Alamat Lengkap / Nomor Blok
                    </label>
                    <input type="text"
                           id="address"
                           name="address"
                           value="{{ old('address') }}"
                           required
                           placeholder="Pasar Terong Blok B No. 12, Makassar"
                           class="min-h-[48px] w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-[13px] py-[12px] text-[14px] leading-[20px] text-[#1C241E] placeholder:text-[#5C6860] focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                    @error('address')
                        <p class="text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Side-by-Side Time Pickers --}}
                <div class="flex w-full flex-col gap-[4px]">
                    <span class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Jam Operasional Lapak
                    </span>
                    <input type="hidden" name="pickup_hours" id="pickup-hours-input" value="{{ $pickupHoursOld }}">
                    <div class="grid w-full grid-cols-2 gap-[8px]">
                        <div class="flex flex-col gap-[4px]">
                            <label for="open_time" class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#5C6860]">
                                Buka
                            </label>
                            <div class="relative flex items-center">
                                <input type="time"
                                       id="open_time"
                                       value="{{ $openTimeDefault }}"
                                       required
                                       class="min-h-[48px] w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] py-[12px] pr-[52px] pl-[13px] text-[14px] leading-[20px] text-[#1C241E] tabular-nums focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                                <span class="pointer-events-none absolute right-[12px] text-[12px] font-semibold text-[#5C6860]">WITA</span>
                            </div>
                        </div>

                        <div class="flex flex-col gap-[4px]">
                            <label for="close_time" class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#5C6860]">
                                Tutup
                            </label>
                            <div class="relative flex items-center">
                                <input type="time"
                                       id="close_time"
                                       value="{{ $closeTimeDefault }}"
                                       required
                                       class="min-h-[48px] w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] py-[12px] pr-[52px] pl-[13px] text-[14px] leading-[20px] text-[#1C241E] tabular-nums focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                                <span class="pointer-events-none absolute right-[12px] text-[12px] font-semibold text-[#5C6860]">WITA</span>
                            </div>
                        </div>
                    </div>
                    @error('pickup_hours')
                        <p class="text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Optional Google Maps Input --}}
                <div class="flex w-full flex-col gap-[4px]">
                    <label for="maps_url" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Link Google Maps Lapak (Opsional)
                    </label>
                    <div class="relative flex w-full items-center">
                        <img src="{{ asset('images/icons/map-pin.svg') }}"
                             alt=""
                             class="pointer-events-none absolute top-1/2 left-[12px] h-[20px] w-[20px] -translate-y-1/2">
                        <input type="url"
                               id="maps_url"
                               name="maps_url"
                               value="{{ old('maps_url') }}"
                               placeholder="Tempel tautan Google Maps di sini"
                               class="min-h-[48px] w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] py-[12px] pr-[13px] pl-[45px] text-[14px] leading-[20px] text-[#1C241E] placeholder:text-[#5C6860] focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                    </div>
                    @error('maps_url')
                        <p class="text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            {{-- Soft Sage Reassurance Note --}}
            <aside class="flex w-full items-center gap-[8px] rounded-[16px] border border-[#E8E6DF] bg-[#EAF3ED] p-[13px]">
                <img src="{{ asset('images/icons/info-circle.svg') }}" alt="" class="h-[20px] w-[20px] shrink-0">
                <p class="text-[14px] leading-[20px] font-normal text-[#1F5E3B]">
                    Status lapak bisa diubah kapan saja lewat menu Akun.
                </p>
            </aside>

            {{-- Submit CTA --}}
            <button type="submit"
                    class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-[#1F5E3B] px-[16px] py-[14px] text-center text-[15px] leading-[20px] font-semibold text-white transition hover:bg-[#16442B] focus:ring-2 focus:ring-[#1F5E3B]/30 focus:outline-none">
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

        function syncPickupHours() {
            if (!openInput || !closeInput || !hiddenInput) return;
            const openVal = openInput.value || '08:00';
            const closeVal = closeInput.value || '19:00';
            hiddenInput.value = `${openVal}-${closeVal} WITA`;
        }

        if (openInput && closeInput) {
            openInput.addEventListener('change', syncPickupHours);
            closeInput.addEventListener('change', syncPickupHours);
            syncPickupHours();
        }
    })();
</script>
@endpush

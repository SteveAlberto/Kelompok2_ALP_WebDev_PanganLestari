@extends('layouts.app')

@section('title', 'Masuk — PanganLestari')

@section('content')
<main class="mx-auto flex min-h-screen w-full max-w-[448px] flex-col items-start justify-center gap-[16px] px-[16px] py-[39px]">
    {{-- Top Branding --}}
    <header class="flex w-full flex-col items-center gap-[8px]">
        <div class="flex items-center gap-[8px]">
            <div class="flex size-[44px] shrink-0 items-center justify-center rounded-full bg-[#EAF3ED]">
                <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="Logo PanganLestari" class="h-[26px] w-[26px]">
            </div>
            <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.6px] text-[#1C241E]">
                PanganLestari
            </h1>
        </div>
        <p class="max-w-[300px] text-center text-[14px] leading-[20px] font-normal text-[#5C6860]">
            Selamatkan bahan baku segar, hemat belanja harian.
        </p>
    </header>

    {{-- Main White Card --}}
    <section class="flex w-full flex-col gap-[16px] rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
        {{-- Tab Switcher --}}
        <nav aria-label="Pilih masuk atau daftar" class="grid w-full grid-cols-2 gap-[4px] rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] p-[5px]">
            <span aria-current="page"
                  class="flex min-h-[48px] items-center justify-center rounded-[8px] bg-[#1F5E3B] px-4 text-center text-[14px] leading-[18px] font-semibold text-white">
                Masuk
            </span>
            <a href="{{ route('register') }}"
               class="flex min-h-[48px] items-center justify-center rounded-[8px] px-4 text-center text-[14px] leading-[18px] font-semibold text-[#5C6860] transition hover:text-[#1C241E]">
                Daftar
            </a>
        </nav>

        {{-- Form Masuk --}}
        <form method="POST" action="{{ route('login.submit') }}" class="flex w-full flex-col gap-[12px]">
            @csrf

            <div class="flex w-full flex-col gap-[4px]">
                <label for="phone" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                    Nomor WhatsApp
                </label>
                <input type="tel"
                       id="phone"
                       name="phone"
                       value="{{ old('phone') }}"
                       required
                       autocomplete="tel"
                       inputmode="tel"
                       placeholder="Contoh: 0813-4567-8910"
                       class="min-h-[48px] w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-[13px] py-[12px] text-[14px] leading-[20px] text-[#1C241E] tabular-nums placeholder:text-[#5C6860] focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                @error('phone')
                    <p class="text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex w-full flex-col gap-[4px]">
                <label for="password" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                    Kata Sandi
                </label>
                <div class="relative flex w-full items-center">
                    <input type="password"
                           id="password"
                           name="password"
                           minlength="8"
                           required
                           autocomplete="current-password"
                           placeholder="Masukkan kata sandi"
                           class="min-h-[48px] w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] py-[12px] pr-[49px] pl-[13px] text-[14px] leading-[20px] text-[#1C241E] placeholder:text-[#5C6860] focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                    <button type="button"
                            data-toggle-password="password"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                            class="absolute top-0 right-0 flex size-[48px] items-center justify-center rounded-r-[12px] opacity-80 transition hover:opacity-100 focus:outline-none">
                        <img src="{{ asset('images/icons/eye.svg') }}" alt="" class="h-[20px] w-[20px]">
                    </button>
                </div>
                @error('password')
                    <p class="text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-[4px]">
                <button type="submit"
                        class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-[#1F5E3B] px-[16px] py-[14px] text-center text-[15px] leading-[20px] font-semibold text-white transition hover:bg-[#16442B] focus:ring-2 focus:ring-[#1F5E3B]/30 focus:outline-none">
                    Masuk
                </button>
            </div>

            {{-- Bottom Link --}}
            <div class="flex w-full items-center justify-center gap-[4px] pt-[4px] text-[14px] leading-[20px]">
                <span class="text-[#5C6860]">Belum punya akun?</span>
                <a href="{{ route('register') }}"
                   class="inline-flex min-h-[48px] items-center font-semibold text-[#1F5E3B] transition hover:text-[#16442B]">
                    Daftar di sini
                </a>
            </div>
        </form>
    </section>
</main>
@endsection

@push('scripts')
<script>
    (function () {
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.dataset.togglePassword);
                if (!target) return;
                const isPassword = target.type === 'password';
                target.type = isPassword ? 'text' : 'password';
                btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
                btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                btn.classList.toggle('opacity-100', isPassword);
                btn.classList.toggle('opacity-80', !isPassword);
            });
        });
    })();
</script>
@endpush

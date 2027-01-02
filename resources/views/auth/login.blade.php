@extends('layouts.app')

@section('title', 'Masuk — PanganLestari')

@section('content')
@php
    $oldStr = static function (string $key, mixed $default = ''): string {
        $val = old($key, $default);
        return is_scalar($val) ? (string) $val : '';
    };
@endphp
<main class="mx-auto flex min-h-screen w-full max-w-[448px] flex-col items-start justify-center gap-[16px] px-[16px] py-[39px]">
    <header class="flex w-full flex-col items-center gap-[8px]">
        <div class="flex items-center gap-[8px]">
            <div class="flex size-[44px] shrink-0 items-center justify-center rounded-full bg-soft-sage">
                <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="Logo PanganLestari" class="h-[26px] w-[26px]">
            </div>
            <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.6px] text-ink">
                PanganLestari
            </h1>
        </div>
        <p class="max-w-[300px] text-center text-[14px] leading-[20px] font-normal text-muted">
            Selamatkan bahan baku segar, hemat belanja harian.
        </p>
    </header>

    <section class="flex w-full flex-col gap-[16px] rounded-[16px] border border-border-organic bg-surface p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
        <nav aria-label="Pilih masuk atau daftar" class="grid w-full grid-cols-2 gap-[4px] rounded-[12px] border border-border-organic bg-canvas p-[5px]">
            <span aria-current="page"
                  class="flex min-h-[48px] items-center justify-center rounded-[8px] bg-primary px-4 text-center text-[14px] leading-[18px] font-semibold text-white">
                Masuk
            </span>
            <a href="{{ route('register') }}"
               class="flex min-h-[48px] items-center justify-center rounded-[8px] px-4 text-center text-[14px] leading-[18px] font-semibold text-muted transition hover:text-ink">
                Daftar
            </a>
        </nav>

        <form method="POST" action="{{ route('login.submit') }}" class="flex w-full flex-col gap-[12px]">
            @csrf

            <div class="flex w-full flex-col gap-[4px]">
                <label for="phone" class="text-[14px] leading-[18px] font-semibold text-ink">
                    Nomor WhatsApp
                </label>
                <input type="tel"
                       id="phone"
                       name="phone"
                       value="{{ $oldStr('phone') }}"
                       required
                       autocomplete="tel"
                       inputmode="tel"
                       placeholder="Contoh: 0813-4567-8910"
                       class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas px-[13px] py-[12px] text-[14px] leading-[20px] text-ink tabular-nums placeholder:text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                @error('phone')
                    <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex w-full flex-col gap-[4px]">
                <label for="password" class="text-[14px] leading-[18px] font-semibold text-ink">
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
                           class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas py-[12px] pr-[49px] pl-[13px] text-[14px] leading-[20px] text-ink placeholder:text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                    <button type="button"
                            data-toggle-password="password"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                            class="absolute top-0 right-0 flex size-[48px] cursor-pointer items-center justify-center rounded-r-[12px] text-muted transition hover:text-ink focus-visible:ring-2 focus-visible:ring-primary/30 focus-visible:outline-none">
                        <svg data-icon-show width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg data-icon-hide width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden" aria-hidden="true">
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                            <line x1="2" x2="22" y1="2" y2="22"/>
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-[4px]">
                <button type="submit"
                        class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-primary px-[16px] py-[14px] text-center text-[15px] leading-[20px] font-semibold text-white transition hover:bg-primary-hover focus:ring-2 focus:ring-primary/30 focus:outline-none">
                    Masuk
                </button>
            </div>

            <div class="flex w-full items-center justify-center gap-[4px] pt-[4px] text-[14px] leading-[20px]">
                <span class="text-muted">Belum punya akun?</span>
                <a href="{{ route('register') }}"
                   class="inline-flex min-h-[48px] items-center font-semibold text-primary transition hover:text-primary-hover">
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
                btn.querySelector('[data-icon-show]')?.classList.toggle('hidden', isPassword);
                btn.querySelector('[data-icon-hide]')?.classList.toggle('hidden', !isPassword);
            });
        });
    })();
</script>
@endpush

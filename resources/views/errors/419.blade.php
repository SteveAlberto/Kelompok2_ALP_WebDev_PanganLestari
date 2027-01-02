@extends('layouts.app')

@section('title', 'Sesi Halaman Berakhir — PanganLestari')

@section('content')
<main class="mx-auto flex min-h-screen w-full max-w-[480px] flex-col items-center justify-center px-4 py-12 text-center">
    <div class="w-full rounded-[20px] border border-border-organic bg-surface p-6 shadow-[0_2px_8px_rgba(28,36,30,0.06)]">
        <span class="inline-flex rounded-full bg-warning-bg px-3.5 py-1 text-[13px] font-bold text-warning-text tabular-nums">419</span>
        <h1 class="mt-3 text-[22px] leading-[28px] font-bold text-ink">Sesi halaman telah berakhir</h1>
        <p class="mt-2 text-[14px] leading-[20px] text-muted">
            Halaman terlalu lama tidak digunakan sehingga formulir perlu dimuat ulang demi keamanan.
        </p>
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/katalog') }}"
           class="mt-5 inline-flex min-h-[48px] w-full items-center justify-center rounded-[12px] bg-primary px-5 text-[14px] font-semibold text-surface transition hover:bg-primary-hover">
            Muat Ulang Halaman
        </a>
    </div>
</main>
@endsection

@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan — PanganLestari')

@section('content')
<main class="mx-auto flex min-h-screen w-full max-w-[480px] flex-col items-center justify-center px-4 py-12 text-center">
    <div class="w-full rounded-[20px] border border-border-organic bg-surface p-6 shadow-[0_2px_8px_rgba(28,36,30,0.06)]">
        <span class="inline-flex rounded-full bg-soft-sage px-3.5 py-1 text-[13px] font-bold text-primary tabular-nums">404</span>
        <h1 class="mt-3 text-[22px] leading-[28px] font-bold text-ink">Halaman tidak ditemukan</h1>
        <p class="mt-2 text-[14px] leading-[20px] text-muted">
            Tautan yang kamu buka tidak tersedia atau bahan baku sudah dihapus dari lapak.
        </p>
        <a href="{{ url('/katalog') }}"
           class="mt-5 inline-flex min-h-[48px] w-full items-center justify-center rounded-[12px] bg-primary px-5 text-[14px] font-semibold text-surface transition hover:bg-primary-hover">
            Kembali ke Katalog
        </a>
    </div>
</main>
@endsection

@extends('layouts.app')

@php
    $statusCode = isset($exception) && method_exists($exception, 'getStatusCode')
        ? (int) $exception->getStatusCode()
        : 400;

    $copy = match ($statusCode) {
        401 => [
            'title' => 'Belum masuk akun',
            'description' => 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.',
            'cta_url' => url('/masuk'),
            'cta_label' => 'Ke Halaman Masuk',
        ],
        403 => [
            'title' => 'Akses ditolak',
            'description' => 'Akun kamu tidak memiliki izin untuk membuka halaman atau melakukan tindakan ini.',
            'cta_url' => url('/katalog'),
            'cta_label' => 'Kembali ke Katalog',
        ],
        405 => [
            'title' => 'Metode permintaan tidak diizinkan',
            'description' => 'Halaman ini tidak dapat diakses secara langsung dengan metode permintaan tersebut.',
            'cta_url' => url('/katalog'),
            'cta_label' => 'Kembali ke Katalog',
        ],
        413 => [
            'title' => 'Ukuran data terlalu besar',
            'description' => 'Berkas atau data yang kamu kirim melebihi batas ukuran server. Perkecil ukuran foto lalu coba lagi.',
            'cta_url' => url()->previous() ?: url('/katalog'),
            'cta_label' => 'Kembali',
        ],
        429 => [
            'title' => 'Terlalu banyak permintaan',
            'description' => 'Kamu melakukan terlalu banyak percobaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.',
            'cta_url' => url()->previous() ?: url('/katalog'),
            'cta_label' => 'Coba Lagi Nanti',
        ],
        default => [
            'title' => 'Permintaan tidak dapat diproses',
            'description' => 'Terjadi kesalahan pada permintaan yang dikirim. Silakan kembali ke katalog dan coba lagi.',
            'cta_url' => url('/katalog'),
            'cta_label' => 'Kembali ke Katalog',
        ],
    };
@endphp

@section('title', $copy['title'] . ' — PanganLestari')

@section('content')
<main class="mx-auto flex min-h-screen w-full max-w-[480px] flex-col items-center justify-center px-4 py-12 text-center">
    <div class="w-full rounded-[20px] border border-border-organic bg-surface p-6 shadow-[0_2px_8px_rgba(28,36,30,0.06)]">
        <span class="inline-flex rounded-full bg-warning-bg px-3.5 py-1 text-[13px] font-bold text-warning-text tabular-nums">{{ $statusCode }}</span>
        <h1 class="mt-3 text-[22px] leading-[28px] font-bold text-ink">{{ $copy['title'] }}</h1>
        <p class="mt-2 text-[14px] leading-[20px] text-muted">
            {{ $copy['description'] }}
        </p>
        <a href="{{ $copy['cta_url'] }}"
           class="mt-5 inline-flex min-h-[48px] w-full items-center justify-center rounded-[12px] bg-primary px-5 text-[14px] font-semibold text-surface transition hover:bg-primary-hover">
            {{ $copy['cta_label'] }}
        </a>
    </div>
</main>
@endsection

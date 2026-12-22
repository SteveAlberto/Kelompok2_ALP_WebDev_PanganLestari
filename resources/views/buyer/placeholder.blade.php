@extends('layouts.app')

@section('title', 'PanganLestari — Fase 0 Siap')

@section('content')
    <main class="mx-auto flex min-h-screen max-w-2xl items-center justify-center px-4 py-12">
        <div class="w-full rounded-2xl border border-[#E8E6DF] bg-[#FFFFFF] p-8 shadow-sm">
            <span class="inline-flex items-center rounded-full bg-[#EAF3ED] px-3 py-1 text-xs font-semibold text-[#1F5E3B]">
                Fase 0 Siap • Warm Organic Market
            </span>

            <h1 class="mt-4 text-2xl font-bold tracking-tight text-[#1C241E]">
                PanganLestari (SDG 12.3)
            </h1>

            <p class="mt-2 text-sm leading-relaxed text-[#5C6860]">
                Fondasi Laravel, Sanctum, Tailwind CSS v4, dan font
                <strong class="font-semibold text-[#1C241E]">Plus Jakarta Sans</strong>
                sudah aktif. Seluruh anggota kelompok dapat langsung mulai kerja paralel di branch masing-masing.
            </p>

            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-[#E8E6DF] bg-[#FAF9F5] p-3">
                    <p class="text-xs font-medium text-[#5C6860]">Steve (FE Auth &amp; Buyer)</p>
                    <p class="mt-1 text-xs font-semibold text-[#1F5E3B] tabular-nums">feat/fe-buyer-auth</p>
                </div>
                <div class="rounded-xl border border-[#E8E6DF] bg-[#FAF9F5] p-3">
                    <p class="text-xs font-medium text-[#5C6860]">Jonathan (FE Seller/Admin)</p>
                    <p class="mt-1 text-xs font-semibold text-[#1F5E3B] tabular-nums">feat/fe-seller-admin</p>
                </div>
                <div class="rounded-xl border border-[#E8E6DF] bg-[#FAF9F5] p-3">
                    <p class="text-xs font-medium text-[#5C6860]">Steven (Backend &amp; API)</p>
                    <p class="mt-1 text-xs font-semibold text-[#1F5E3B] tabular-nums">feat/backend-core-api</p>
                </div>
            </div>
        </div>
    </main>
@endsection

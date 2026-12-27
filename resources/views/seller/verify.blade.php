@extends('layouts.app')

@section('title', 'Verifikasi Pengambilan — PanganLestari')

@section('content')
@php
    $storeObj = is_array($store ?? null) ? (object) $store : ($store ?? (object) [
        'id' => 1,
        'slug' => 'daeng-rani',
        'store_name' => 'Lapak Daeng Rani',
        'address' => 'Pasar Terong Blok B, Makassar',
        'short_address' => 'Pasar Terong Blok B',
        'is_open' => true,
        'rating_avg' => 4.8,
        'rating_count' => 24,
    ]);

    $searchedCode = strtoupper(trim((string) ($searchedCode ?? request('order_code', ''))));
    $orderObj = isset($order) && !empty($order) ? (is_array($order) ? (object) $order : $order) : null;
    $errorCode = $lookupError ?? session('verify_error_code');
    $errorMeta = is_array($lookupErrorMeta ?? null) ? (object) $lookupErrorMeta : ($lookupErrorMeta ?? null);

    $pendingList = collect($pendingOrders ?? [])->map(fn ($o) => is_array($o) ? (object) $o : $o);
    $otherPending = $orderObj
        ? $pendingList->filter(fn ($p) => strtoupper((string) ($p->order_code ?? '')) !== strtoupper((string) ($orderObj->order_code ?? '')))->values()
        : $pendingList;

    $verifyUrl = \Illuminate\Support\Facades\Route::has('seller.verify')
        ? route('seller.verify')
        : url('/lapak/verifikasi');

    $confirmAction = $orderObj
        ? (\Illuminate\Support\Facades\Route::has('seller.verify.confirm')
            ? route('seller.verify.confirm', ['order_code' => $orderObj->order_code])
            : url('/lapak/verifikasi/' . $orderObj->order_code))
        : '#';
@endphp

<x-seller.shell
    :store="$storeObj"
    active-nav="verify"
    :pending-count="$pendingCount ?? $pendingList->count()"
>
    <header class="sticky top-0 z-20 border-b border-[#E8E6DF] bg-[#FAF9F5]/95 px-4 py-3 backdrop-blur-sm lg:hidden">
        <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-[#1C241E]">
            Verifikasi Pengambilan
        </h1>
    </header>

    <header class="mb-6 hidden flex-col gap-1 lg:flex">
        <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-[#1C241E]">
            Verifikasi Pengambilan
        </h1>
        <p class="text-[14px] leading-[20px] text-[#5C6860]">
            Masukkan kode unik <span class="font-mono font-semibold text-[#1C241E]">PL-XXXX</span> dari pembeli untuk konfirmasi serah terima &amp; pembayaran di lapak.
        </p>
    </header>

    <div class="grid grid-cols-1 gap-6 px-4 pt-4 lg:grid-cols-12 lg:items-start lg:px-0 lg:pt-0">
        <div class="flex flex-col gap-5 lg:col-span-7">
            <section aria-label="Cari kode unik pembeli" class="flex flex-col gap-2">
                <label for="input-order-code" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                    Masukkan Kode Unik Pembeli
                </label>

                <form method="GET" action="{{ $verifyUrl }}" class="flex items-center gap-2">
                    <input id="input-order-code"
                           name="order_code"
                           type="text"
                           value="{{ $searchedCode ?: ($orderObj->order_code ?? '') }}"
                           placeholder="PL-7492"
                           autocomplete="off"
                           spellcheck="false"
                           class="min-h-[48px] flex-1 rounded-[12px] border border-[#E8E6DF] bg-[#FFFFFF] px-3.5 py-3 font-mono text-[18px] leading-[24px] font-bold tracking-[0.9px] text-[#1C241E] uppercase placeholder:font-normal placeholder:text-[#5C6860]/50 focus:border-[#1F5E3B] focus:outline-none focus:ring-2 focus:ring-[#1F5E3B]/20">

                    <button type="submit"
                            class="inline-flex min-h-[48px] shrink-0 items-center justify-center rounded-[12px] bg-[#1F5E3B] px-5 py-3 text-[14px] leading-[18px] font-semibold text-[#FFFFFF] transition hover:bg-[#16442B] cursor-pointer">
                        Cek Kode
                    </button>
                </form>
            </section>

            @if ($errorCode === 'NOT_FOUND' || $errorCode === '404' || $errorCode === 'FORBIDDEN_ORDER')
                <article role="alert" class="rounded-[16px] border border-[#B42318]/25 bg-[#FEECEB] p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#FFFFFF] text-[#B42318]">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"/>
                                <path d="m21 21-4.3-4.3"/>
                                <path d="m14 8-6 6"/>
                                <path d="m8 8 6 6"/>
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-[16px] leading-[22px] font-bold text-[#B42318]">Kode Tidak Ditemukan (404)</h2>
                                @if ($searchedCode)
                                    <span class="rounded-full bg-[#FFFFFF] px-2.5 py-0.5 font-mono text-[12px] font-bold text-[#B42318]">{{ $searchedCode }}</span>
                                @endif
                            </div>
                            <p class="mt-1 text-[14px] leading-[20px] text-[#B42318]/90">
                                Kode pengambilan tidak terdaftar di lapak Anda. Pastikan pembeli menunjukkan kode dengan format <span class="font-mono font-semibold">PL-XXXX</span> yang benar.
                            </p>
                        </div>
                    </div>
                </article>
            @elseif ($errorCode === 'ORDER_EXPIRED')
                <article role="alert" class="rounded-[16px] border border-[#F3D9B1] bg-[#FEF5E7] p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#FFFFFF] text-[#945B09]">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-[16px] leading-[22px] font-bold text-[#945B09]">Pesanan Kedaluwarsa</h2>
                                <span class="rounded-full bg-[#FFFFFF] px-2.5 py-0.5 font-mono text-[12px] font-semibold text-[#945B09]">ORDER_EXPIRED</span>
                            </div>
                            <p class="mt-1 text-[14px] leading-[20px] text-[#945B09]/95">
                                Batas waktu pengambilan untuk kode <span class="font-mono font-bold">{{ $searchedCode }}</span> telah berakhir. Sistem telah mengembalikan stok secara otomatis ke daftar lapak.
                            </p>
                            @if ($errorMeta && !empty($errorMeta->buyer_name))
                                <p class="mt-2 text-[13px] text-[#5C6860]">
                                    Pembeli: {{ $errorMeta->buyer_name }} · {{ $errorMeta->item_summary ?? '' }}
                                </p>
                            @endif
                        </div>
                    </div>
                </article>
            @elseif ($errorCode === 'ORDER_CANCELLED')
                <article role="alert" class="rounded-[16px] border border-[#B42318]/25 bg-[#FEECEB] p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#FFFFFF] text-[#B42318]">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <path d="m15 9-6 6"/>
                                <path d="m9 9 6 6"/>
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-[16px] leading-[22px] font-bold text-[#B42318]">Pesanan Dibatalkan</h2>
                                <span class="rounded-full bg-[#FFFFFF] px-2.5 py-0.5 font-mono text-[12px] font-semibold text-[#B42318]">ORDER_CANCELLED</span>
                            </div>
                            <p class="mt-1 text-[14px] leading-[20px] text-[#B42318]/90">
                                Pesanan <span class="font-mono font-bold">{{ $searchedCode }}</span> sudah dibatalkan oleh pembeli dan tidak bisa diverifikasi. Stok telah kembali tersedia di lapak.
                            </p>
                        </div>
                    </div>
                </article>
            @elseif ($errorCode === 'ALREADY_VERIFIED')
                <article role="status" class="rounded-[16px] border border-[#1F5E3B]/25 bg-[#EAF3ED] p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#FFFFFF] text-[#1F5E3B]">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-[16px] leading-[22px] font-bold text-[#1F5E3B]">Sudah Lunas &amp; Terverifikasi</h2>
                                <span class="rounded-full bg-[#FFFFFF] px-2.5 py-0.5 font-mono text-[12px] font-semibold text-[#1F5E3B]">ALREADY_VERIFIED</span>
                            </div>
                            <p class="mt-1 text-[14px] leading-[20px] text-[#1F5E3B]/90">
                                Kode <span class="font-mono font-bold">{{ $searchedCode }}</span> sudah diverifikasi sebelumnya
                                @if ($errorMeta && !empty($errorMeta->verified_at_label))
                                    pada <strong class="font-semibold">{{ $errorMeta->verified_at_label }}</strong>
                                @endif
                                @if ($errorMeta && !empty($errorMeta->payment_method_label))
                                    ({{ $errorMeta->payment_method_label }})
                                @endif
                                . Cek detail transaksi di halaman Riwayat Penjualan.
                            </p>
                        </div>
                    </div>
                </article>
            @endif

            @isset($orderObj)
                <article class="overflow-hidden rounded-[16px] border-2 border-[#1F5E3B] bg-[#FFFFFF] shadow-[0_2px_8px_rgba(28,36,30,0.04)]">
                    <div class="flex items-center justify-between gap-3 border-b border-[#E8E6DF] bg-[#EAF3ED] px-4 py-3">
                        <p class="font-mono text-[28px] leading-[34px] font-bold tracking-[2px] text-[#1F5E3B] tabular-nums">
                            {{ $orderObj->order_code }}
                        </p>
                        <span class="inline-flex items-center gap-1 rounded-full bg-[#1F5E3B] px-3 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#FFFFFF]">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <path d="m9 12 2 2 4-4"/>
                            </svg>
                            <span>Kode Valid</span>
                        </span>
                    </div>

                    <div class="flex flex-col gap-3.5 p-4">
                        @if (!empty($orderObj->is_extended))
                            <div class="inline-flex w-fit max-w-full items-center gap-2 rounded-full border border-[#F3D9B1] bg-[#FEF5E7] px-3.5 py-1.5 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#945B09]">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <polyline points="12 6 12 12 16 14"/>
                                </svg>
                                <span>Di jalan (+45 mnt) · Maks. jam tutup lapak</span>
                            </div>
                        @endif

                        <div class="flex flex-col gap-1">
                            <p class="text-[16px] leading-[22px] font-semibold text-[#1C241E]">
                                Pembeli: {{ $orderObj->buyer_name ?? 'Pembeli PanganLestari' }}
                                @if (!empty($orderObj->buyer_phone))
                                    <span class="font-medium text-[#5C6860] tabular-nums">({{ $orderObj->buyer_phone }})</span>
                                @endif
                            </p>

                            @if (!empty($orderObj->items) && is_iterable($orderObj->items))
                                <div class="mt-0.5 flex flex-col gap-0.5 text-[14px] leading-[20px] text-[#5C6860]">
                                    @foreach ($orderObj->items as $item)
                                        @php $itemObj = is_array($item) ? (object) $item : $item; @endphp
                                        <p>Item: {{ $itemObj->product_name }} ({{ $itemObj->unit }}) × {{ $itemObj->quantity }}</p>
                                    @endforeach
                                </div>
                            @elseif (!empty($orderObj->item_summary))
                                <p class="text-[14px] leading-[20px] text-[#5C6860]">
                                    Item: {{ $orderObj->item_summary }}
                                </p>
                            @endif

                            <p class="text-[14px] leading-[20px] text-[#5C6860] tabular-nums">
                                Batas Ambil: <strong class="font-semibold text-[#1C241E]">{{ $orderObj->pickup_deadline_label ?? '10.33 WITA' }}</strong>
                            </p>
                        </div>

                        <div role="status" class="flex items-center gap-2.5 rounded-[12px] border border-[#F3D9B1] bg-[#FEF5E7] p-3.5 text-[#5A1C00]">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-[#945B09]" aria-hidden="true">
                                <rect width="20" height="12" x="2" y="6" rx="2"/>
                                <circle cx="12" cy="12" r="2"/>
                                <path d="M6 12h.01M18 12h.01"/>
                            </svg>
                            <p class="text-[14px] leading-[20px] font-semibold tabular-nums">
                                Tagih Bayar di Tempat: <span class="font-bold">Rp {{ number_format((int) ($orderObj->total_price ?? 0), 0, ',', '.') }}</span> (Tunai / QRIS Lapak)
                            </p>
                        </div>

                        <form method="POST" action="{{ $confirmAction }}" class="flex flex-col gap-3">
                            @csrf
                            @method('PATCH')

                            <fieldset class="flex flex-col gap-1.5">
                                <legend class="text-[13px] leading-[18px] font-semibold text-[#1C241E]">
                                    Pilih Metode Pembayaran Diterima
                                </legend>
                                <div class="grid grid-cols-2 gap-2" id="payment-method-group">
                                    <label class="payment-option flex min-h-[48px] items-center justify-center gap-2 rounded-[12px] border border-[#1F5E3B] bg-[#EAF3ED] px-3 py-2.5 text-[14px] font-semibold text-[#1F5E3B] transition cursor-pointer">
                                        <input type="radio" name="payment_method" value="tunai" checked class="sr-only payment-radio">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect width="20" height="12" x="2" y="6" rx="2"/>
                                            <circle cx="12" cy="12" r="2"/>
                                        </svg>
                                        <span>Tunai</span>
                                    </label>
                                    <label class="payment-option flex min-h-[48px] items-center justify-center gap-2 rounded-[12px] border border-[#E8E6DF] bg-[#FFFFFF] px-3 py-2.5 text-[14px] font-semibold text-[#1C241E] transition hover:border-[#1F5E3B]/50 cursor-pointer">
                                        <input type="radio" name="payment_method" value="qris_lapak" class="sr-only payment-radio">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect width="14" height="20" x="5" y="2" rx="2" ry="2"/>
                                            <path d="M12 18h.01"/>
                                        </svg>
                                        <span>QRIS Lapak</span>
                                    </label>
                                </div>
                            </fieldset>

                            <button type="submit"
                                    class="flex min-h-[48px] w-full items-center justify-center gap-2 rounded-[12px] bg-[#1F5E3B] px-4 py-3.5 text-[15px] leading-[20px] font-semibold text-[#FFFFFF] transition hover:bg-[#16442B] cursor-pointer">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                    <polyline points="22 4 12 14.01 9 11.01"/>
                                </svg>
                                <span>Konfirmasi Serah Terima &amp; Lunas</span>
                            </button>

                            <p class="text-center text-[12px] leading-[16px] text-[#5C6860]">
                                Pesanan yang melewati batas ambil otomatis kedaluwarsa oleh sistem (60 menit) dan stok kembali ke lapak.
                            </p>
                        </form>
                    </div>
                </article>
            @else
                @if (!$errorCode)
                    <div class="rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-6 text-center shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#EAF3ED] text-[#1F5E3B]">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="18" height="14" x="3" y="5" rx="2"/>
                                <path d="M7 15h4"/>
                                <path d="M15 15h2"/>
                                <path d="M7 11h2"/>
                                <path d="M13 11h4"/>
                            </svg>
                        </span>
                        <p class="mt-3 text-[16px] font-semibold text-[#1C241E]">Siap Verifikasi Pengambilan</p>
                        <p class="mt-1 text-[14px] text-[#5C6860]">Ketik kode <span class="font-mono font-semibold text-[#1C241E]">PL-XXXX</span> dari pembeli di atas atau pilih pesanan dari antrean menunggu diambil.</p>
                    </div>
                @endif
            @endisset
        </div>

        <section aria-label="Menunggu diambil lainnya" class="flex flex-col gap-3 lg:col-span-5">
            <h2 class="text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-[#1C241E]">
                Menunggu Diambil {{ $orderObj ? 'Lainnya ' : '' }}({{ $otherPending->count() }})
            </h2>

            @forelse ($otherPending as $pending)
                <a href="{{ $verifyUrl . '?order_code=' . urlencode($pending->order_code) }}"
                   class="group flex flex-col gap-2 rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-3.5 shadow-[0_2px_4px_rgba(28,36,30,0.04)] transition hover:border-[#1F5E3B]/50">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-[13px] leading-[16px] font-semibold tracking-[0.1px] text-[#5C6860] group-hover:text-[#1F5E3B]">
                            {{ $pending->order_code }}
                        </span>
                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                            @if (!empty($pending->is_extended))
                                <span class="inline-flex items-center rounded-full border border-[#F3D9B1] bg-[#FEF5E7] px-2.5 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#945B09]">
                                    Di jalan (+45 mnt)
                                </span>
                            @endif
                            <span class="inline-flex items-center rounded-full border border-[#E8E6DF] bg-[#FAF9F5] px-2.5 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#5C6860]">
                                Menunggu
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-0.5">
                        <h3 class="text-[16px] leading-[22px] font-semibold text-[#1C241E]">
                            {{ $pending->buyer_name }} · {{ $pending->item_summary }}
                        </h3>
                        <p class="text-[14px] leading-[20px] text-[#5C6860] tabular-nums">
                            Rp {{ number_format((int) ($pending->total_price ?? 0), 0, ',', '.') }} · Batas {{ $pending->pickup_deadline_label ?? '11.45 WITA' }}
                        </p>
                    </div>
                </a>
            @empty
                <div class="rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-5 text-center text-[14px] text-[#5C6860]">
                    Tidak ada pesanan lain yang sedang menunggu diambil.
                </div>
            @endforelse
        </section>
    </div>
</x-seller.shell>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const codeInput = document.getElementById('input-order-code');
        codeInput?.addEventListener('input', () => {
            codeInput.value = codeInput.value.toUpperCase();
        });

        const paymentRadios = Array.from(document.querySelectorAll('.payment-radio'));
        const syncPaymentUI = () => {
            paymentRadios.forEach((radio) => {
                const label = radio.closest('.payment-option');
                if (!label) return;
                if (radio.checked) {
                    label.classList.add('border-[#1F5E3B]', 'bg-[#EAF3ED]', 'text-[#1F5E3B]');
                    label.classList.remove('border-[#E8E6DF]', 'bg-[#FFFFFF]', 'text-[#1C241E]');
                } else {
                    label.classList.remove('border-[#1F5E3B]', 'bg-[#EAF3ED]', 'text-[#1F5E3B]');
                    label.classList.add('border-[#E8E6DF]', 'bg-[#FFFFFF]', 'text-[#1C241E]');
                }
            });
        };
        paymentRadios.forEach((r) => r.addEventListener('change', syncPaymentUI));
        syncPaymentUI();
    });
</script>
@endpush

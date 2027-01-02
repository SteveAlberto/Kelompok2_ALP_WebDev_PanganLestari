@extends('layouts.app')

@section('title', 'Pesanan Saya — PanganLestari')

@section('content')
@php
    $activeCount = count($activeOrders);
    $impactData = $impact ?? ['saved_display' => '0 gr', 'total_savings' => 0];
@endphp

<x-buyer.desktop-navbar
    active-nav="orders"
    :active-order-count="$activeCount"
/>

<header class="sticky top-0 z-20 border-b border-border-organic bg-canvas px-[16px] pt-[16px] pb-[13px] lg:static lg:border-b-0 lg:px-[24px] lg:pt-[24px] lg:pb-0">
    <div class="mx-auto flex max-w-[1200px] flex-col gap-[12px] lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-col gap-[12px] lg:flex-row lg:items-center lg:gap-[20px]">
            <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-ink">
                Pesanan Saya
            </h1>

            <nav aria-label="Status pesanan"
                 class="grid w-full grid-cols-2 gap-[4px] rounded-[12px] border border-border-organic bg-surface p-[5px] lg:w-[224px] lg:p-[4px]">
                <span aria-current="page"
                      class="flex min-h-[44px] items-center justify-center rounded-[8px] bg-primary px-[12px] text-[14px] leading-[18px] font-semibold text-white lg:min-h-[36px] lg:text-[13px]">
                    Aktif ({{ $activeCount }})
                </span>
                <a href="{{ route('orders.index', ['tab' => 'riwayat']) }}"
                   class="flex min-h-[44px] items-center justify-center rounded-[8px] px-[12px] text-[14px] leading-[18px] font-semibold text-muted transition hover:text-ink lg:min-h-[36px] lg:text-[13px]">
                    Riwayat
                </a>
            </nav>
        </div>

        <div class="hidden items-center gap-[8px] rounded-full border border-border-organic bg-soft-sage px-[14px] py-[8px] lg:inline-flex">
            <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="" class="h-[18px] w-[18px] shrink-0">
            <span class="text-[13px] leading-[18px] font-semibold text-primary tabular-nums">
                {{ $impactData['saved_display'] }} bahan diselamatkan · Hemat Rp {{ number_format((int) $impactData['total_savings'], 0, ',', '.') }}
            </span>
        </div>
    </div>
</header>

<main class="mx-auto w-full max-w-[1200px] px-[16px] pt-[16px] pb-[112px] lg:px-[24px] lg:pt-[20px] lg:pb-[88px]">
    @if ($activeCount === 0)
        <section class="mx-auto flex max-w-[520px] flex-col items-center justify-center rounded-[16px] border border-border-organic bg-surface px-[24px] py-[56px] text-center shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
            <div class="flex size-[52px] items-center justify-center rounded-full bg-soft-sage">
                <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="" class="h-[26px] w-[26px]">
            </div>
            <h2 class="mt-[16px] text-[16px] leading-[22px] font-semibold text-ink">
                Belum ada pesanan aktif
            </h2>
            <p class="mt-[6px] max-w-xs text-[14px] leading-[20px] text-muted">
                Pilih bahan baku segar berlebih di katalog untuk mendapatkan kode pengambilan unik.
            </p>
            <a href="{{ route('catalog.index') }}"
               class="mt-[20px] inline-flex min-h-[48px] items-center justify-center rounded-[12px] bg-primary px-[24px] text-[14px] font-semibold text-white transition hover:bg-primary-hover">
                Mulai Belanja
            </a>
        </section>
    @else
        <div class="{{ $activeCount === 1 ? 'grid grid-cols-1 gap-[16px] lg:grid-cols-12 lg:items-start lg:gap-[24px]' : 'grid grid-cols-1 gap-[16px] lg:grid-cols-2 lg:gap-[20px]' }}">
            @foreach ($activeOrders as $order)
                @php
                    $orderId = data_get($order, 'id');
                    $orderCode = data_get($order, 'order_code');
                    $totalPrice = (int) data_get($order, 'total_price', 0);
                    $expiresIso = data_get($order, 'pickup_expires_at');
                    $sessionIso = data_get($order, 'session_deadline_at');
                    $deadlineLabel = \Illuminate\Support\Carbon::parse($expiresIso)->timezone('Asia/Makassar')->format('H.i');
                    $sessionWindow = data_get($order, 'session_window', '08.00–19.00 WITA');
                    $isExtended = (bool) data_get($order, 'is_extended', false);
                    $canExtend = (bool) data_get($order, 'can_extend', false);
                    $store = data_get($order, 'store', []);
                    $storeName = data_get($store, 'store_name');
                    $storeAddress = data_get($store, 'address');
                    $storeMapsUrl = data_get($store, 'maps_url');
                    $storePhone = preg_replace('/\D+/', '', (string) data_get($store, 'phone', ''));
                    $waMessage = urlencode("Halo {$storeName}, saya sudah pesan di PanganLestari dengan kode {$orderCode}.");
                    $items = data_get($order, 'items', []);
                    $itemSummary = collect($items)->map(function ($it) {
                        $name = data_get($it, 'product_name');
                        $unit = data_get($it, 'unit');
                        $qty = (int) data_get($it, 'quantity', 1);
                        return "{$name} ({$unit}) × {$qty}";
                    })->implode(', ');
                    $remainingMinutes = max(0, (int) ceil(\Illuminate\Support\Carbon::now()->diffInSeconds(\Illuminate\Support\Carbon::parse($expiresIso), false) / 60));
                @endphp

                <article class="flex flex-col gap-[16px] rounded-[16px] border border-border-organic bg-surface p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)] {{ $activeCount === 1 ? 'lg:col-span-7' : '' }}">
                    <div class="flex flex-wrap items-center gap-[8px]">
                        <span class="inline-flex items-center rounded-full bg-warning-bg px-[12px] py-[4px] text-[12px] leading-[16px] font-semibold text-warning-text">
                            Menunggu Diambil
                        </span>

                        @if ($isExtended)
                            <span class="inline-flex items-center rounded-full bg-soft-sage px-[12px] py-[4px] text-[12px] leading-[16px] font-semibold text-primary">
                                Diperpanjang (+45 mnt)
                            </span>
                        @endif

                        <span class="inline-flex items-center gap-[4px] rounded-full bg-[#FFEDE7] px-[12px] py-[4px] text-[12px] leading-[16px] font-semibold text-[#A63B00] tabular-nums"
                              data-countdown-wrapper>
                            <img src="{{ asset('images/icons/clock-alert.svg') }}" alt="" class="h-[16px] w-[16px] shrink-0">
                            <span data-countdown-target="{{ $expiresIso }}"
                                  data-session-deadline="{{ $sessionIso }}"
                                  data-is-extended="{{ $isExtended ? '1' : '0' }}"
                                  data-deadline-label="{{ $deadlineLabel }}"
                                  data-extend-btn="extend-btn-{{ $orderId }}"
                                  data-cancel-btn="cancel-btn-{{ $orderId }}">
                                Sisa {{ $remainingMinutes }} mnt · Batas {{ $deadlineLabel }} WITA
                            </span>
                        </span>
                    </div>

                    <section class="flex flex-col items-center gap-[12px] rounded-[16px] border-2 border-dashed border-primary bg-soft-sage p-[18px]">
                        <p class="font-mono text-[28px] leading-[34px] font-bold tracking-[2px] text-primary tabular-nums">
                            {{ $orderCode }}
                        </p>
                        <button type="button"
                                data-copy-code="{{ $orderCode }}"
                                class="inline-flex min-h-[44px] cursor-pointer items-center justify-center gap-[6px] rounded-[12px] border border-border-organic bg-surface px-[18px] text-[14px] leading-[18px] font-semibold text-ink transition hover:border-primary/40">
                            <img src="{{ asset('images/icons/copy.svg') }}" alt="" class="h-[18px] w-[18px]">
                            <span>Salin Kode</span>
                        </button>
                        <p class="max-w-[260px] text-center text-[14px] leading-[20px] text-primary">
                            Sebutkan kode unik ini ke penjual saat di lapak.
                        </p>
                    </section>

                    <div class="flex flex-col gap-[6px]">
                        @if ($isExtended)
                            <div class="flex min-h-[48px] w-full items-center justify-center gap-[8px] rounded-[12px] border border-border-organic bg-canvas px-[16px] text-[14px] font-semibold text-muted">
                                <img src="{{ asset('images/icons/clock-extend.svg') }}" alt="" class="h-[20px] w-[20px] opacity-60">
                                <span>Perpanjangan +45 menit sudah digunakan (maks. 1×)</span>
                            </div>
                        @else
                            <form method="POST" action="{{ route('orders.extend', $orderId) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        id="extend-btn-{{ $orderId }}"
                                        {{ $canExtend ? '' : 'disabled' }}
                                        class="flex min-h-[48px] w-full items-center justify-center gap-[8px] rounded-[12px] border px-[16px] text-[14px] leading-[18px] font-semibold transition {{ $canExtend ? 'cursor-pointer border-[#F3D9B1] bg-warning-bg text-warning-text hover:bg-[#FDEBD0]' : 'cursor-not-allowed border-border-organic bg-canvas text-muted opacity-75' }}">
                                    <img src="{{ asset('images/icons/clock-extend.svg') }}" alt="" class="h-[20px] w-[20px] shrink-0">
                                    <span>{{ $canExtend ? 'Masih di Jalan (+45 mnt)' : 'Aktif otomatis saat sisa waktu ≤ 15 menit' }}</span>
                                </button>
                            </form>
                            <p class="text-center text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted">
                                Bisa diklik 1 kali jika masih di jalan (maks. jam tutup sesi)
                            </p>
                        @endif
                    </div>

                    <dl class="flex flex-col gap-[8px] border-t border-border-organic pt-[13px] text-[14px] leading-[20px]">
                        <div class="flex items-start justify-between gap-[12px]">
                            <dt class="shrink-0 text-muted">Item</dt>
                            <dd class="text-right font-medium text-ink">{{ $itemSummary }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-[12px]">
                            <dt class="shrink-0 text-muted">Sesi Tersedia</dt>
                            <dd class="text-right text-ink tabular-nums">{{ $sessionWindow }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-[12px]">
                            <dt class="shrink-0 text-muted">Lokasi</dt>
                            <dd class="text-right text-ink">{{ $storeName }} · {{ $storeAddress }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-[12px]">
                            <dt class="shrink-0 text-muted">Bayar di Tempat</dt>
                            <dd class="text-right text-[16px] leading-[22px] font-semibold text-primary tabular-nums">
                                Rp {{ number_format($totalPrice, 0, ',', '.') }} (Tunai/QRIS)
                            </dd>
                        </div>
                    </dl>

                    <div class="flex flex-col gap-[8px] pt-[4px]">
                        <div class="grid grid-cols-2 gap-[8px]">
                            @if (! empty($storeMapsUrl))
                                <a href="{{ $storeMapsUrl }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="flex min-h-[48px] items-center justify-center gap-[6px] rounded-[12px] border border-border-organic bg-surface px-[12px] text-[14px] leading-[18px] font-semibold text-ink transition hover:border-primary/40">
                                    <img src="{{ asset('images/icons/map-fold.svg') }}" alt="" class="h-[18px] w-[18px] shrink-0">
                                    <span>Buka Maps</span>
                                </a>
                            @else
                                <span aria-disabled="true"
                                      class="flex min-h-[48px] cursor-not-allowed items-center justify-center gap-[6px] rounded-[12px] border border-border-organic bg-canvas px-[12px] text-[13px] leading-[18px] font-semibold text-muted">
                                    <img src="{{ asset('images/icons/map-fold.svg') }}" alt="" class="h-[18px] w-[18px] shrink-0 opacity-50">
                                    <span>Peta Belum Ada</span>
                                </span>
                            @endif

                            @if (! empty($storePhone))
                                <a href="https://wa.me/{{ $storePhone }}?text={{ $waMessage }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="flex min-h-[48px] items-center justify-center gap-[6px] rounded-[12px] border border-primary bg-surface px-[12px] text-[14px] leading-[18px] font-semibold text-primary transition hover:bg-soft-sage">
                                    <img src="{{ asset('images/icons/chat-wa.svg') }}" alt="" class="h-[18px] w-[18px] shrink-0">
                                    <span>Chat WA Penjual</span>
                                </a>
                            @else
                                <span aria-disabled="true"
                                      class="flex min-h-[48px] cursor-not-allowed items-center justify-center gap-[6px] rounded-[12px] border border-border-organic bg-canvas px-[12px] text-[13px] leading-[18px] font-semibold text-muted">
                                    <img src="{{ asset('images/icons/chat-wa.svg') }}" alt="" class="h-[18px] w-[18px] shrink-0 opacity-50">
                                    <span>WA Belum Ada</span>
                                </span>
                            @endif
                        </div>

                        <button type="button"
                                id="cancel-btn-{{ $orderId }}"
                                data-open-cancel-modal
                                data-cancel-url="{{ route('orders.cancel', $orderId) }}"
                                data-order-code="{{ $orderCode }}"
                                class="flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-[12px] text-[14px] leading-[18px] font-semibold text-danger-text transition hover:bg-danger-bg disabled:cursor-not-allowed disabled:opacity-50">
                            Batalkan Pesanan
                        </button>
                    </div>
                </article>
            @endforeach

            @if ($activeCount === 1)
                <aside class="hidden flex-col gap-[16px] lg:col-span-5 lg:flex">
                    <section class="flex flex-col gap-[16px] rounded-[16px] border border-border-organic bg-surface p-[20px] shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                        <h2 class="text-[16px] leading-[22px] font-bold text-ink">
                            Cara Ambil di Lapak
                        </h2>

                        <ol class="flex flex-col gap-[14px]">
                            <li class="flex items-start gap-[12px]">
                                <span class="flex size-[28px] shrink-0 items-center justify-center rounded-full bg-soft-sage text-[13px] font-bold text-primary tabular-nums">1</span>
                                <div>
                                    <p class="text-[14px] leading-[20px] font-semibold text-ink">Datang sebelum batas waktu</p>
                                    <p class="mt-[2px] text-[13px] leading-[18px] text-muted">Stok dikunci 60 menit. Bila masih di jalan saat sisa ≤ 15 menit, gunakan tombol +45 mnt (maks. 1×).</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-[12px]">
                                <span class="flex size-[28px] shrink-0 items-center justify-center rounded-full bg-soft-sage text-[13px] font-bold text-primary tabular-nums">2</span>
                                <div>
                                    <p class="text-[14px] leading-[20px] font-semibold text-ink">Sebutkan kode <span class="font-mono">PL-XXXX</span></p>
                                    <p class="mt-[2px] text-[13px] leading-[18px] text-muted">Tunjukkan atau sebutkan kode unik pesanan ke penjual agar pesanan diverifikasi.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-[12px]">
                                <span class="flex size-[28px] shrink-0 items-center justify-center rounded-full bg-soft-sage text-[13px] font-bold text-primary tabular-nums">3</span>
                                <div>
                                    <p class="text-[14px] leading-[20px] font-semibold text-ink">Bayar langsung di lapak</p>
                                    <p class="mt-[2px] text-[13px] leading-[18px] text-muted">Pembayaran dilakukan langsung di tempat menggunakan Tunai atau QRIS lapak.</p>
                                </div>
                            </li>
                        </ol>
                    </section>

                    <div class="rounded-[16px] border border-primary/15 bg-soft-sage p-[16px] text-[13px] leading-[19px] text-primary">
                        Kamu dapat memiliki hingga <strong class="font-semibold">5 pesanan aktif</strong> sekaligus. Pesanan yang melewati batas waktu akan dibatalkan otomatis dan stok kembali ke lapak. Batas pembatalan maupun pesanan kedaluwarsa adalah <strong class="font-semibold">maks. 5 kali per hari</strong> (tidak menghitung pesanan pada lapak yang ditutup penjual).
                    </div>
                </aside>
            @endif
        </div>
    @endif
</main>

<x-buyer.cart-modal :catalog-url="route('catalog.index')" />

<div id="pl-cancel-order-modal"
     role="alertdialog"
     aria-modal="true"
     aria-labelledby="pl-cancel-order-title"
     class="fixed inset-0 z-[60] hidden items-center justify-center bg-ink/55 p-[16px] backdrop-blur-[1.5px]">
    <div class="w-full max-w-[400px] rounded-[20px] border border-border-organic bg-surface p-[20px] shadow-2xl">
        <h3 id="pl-cancel-order-title" class="text-[18px] leading-[24px] font-bold text-ink">
            Batalkan pesanan?
        </h3>
        <p id="pl-cancel-order-desc" class="mt-[8px] text-[14px] leading-[20px] text-muted">
            Stok bahan baku akan langsung dikembalikan ke lapak penjual. Pembatalan dan pesanan kedaluwarsa dibatasi maks. 5 kali per hari (kecuali lapak sedang ditutup penjual).
        </p>
        <div class="mt-[16px] grid grid-cols-2 gap-[8px]">
            <button type="button"
                    id="pl-cancel-order-close"
                    class="flex min-h-[44px] cursor-pointer items-center justify-center rounded-[12px] border border-border-organic bg-surface px-[14px] text-[14px] font-semibold text-ink transition hover:bg-canvas">
                Kembali
            </button>
            <form id="pl-cancel-order-form" method="POST" action="#">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-danger-text px-[14px] text-[14px] font-semibold text-white transition hover:opacity-90">
                    Ya, Batalkan
                </button>
            </form>
        </div>
    </div>
</div>

<x-buyer.mobile-bottom-nav
    active-nav="orders"
    :active-order-count="$activeCount"
/>
@endsection

@push('scripts')
<script>
    (function () {
        const cancelModal = document.getElementById('pl-cancel-order-modal');
        const cancelForm = document.getElementById('pl-cancel-order-form');
        const cancelDesc = document.getElementById('pl-cancel-order-desc');
        const cancelClose = document.getElementById('pl-cancel-order-close');
        let lastCancelTrigger = null;

        function closeCancelModal() {
            if (!cancelModal) return;
            cancelModal.classList.add('hidden');
            cancelModal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            if (lastCancelTrigger && typeof lastCancelTrigger.focus === 'function') {
                lastCancelTrigger.focus();
            }
        }

        document.querySelectorAll('[data-open-cancel-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!cancelModal || !cancelForm) return;
                lastCancelTrigger = btn;
                cancelForm.action = btn.dataset.cancelUrl || '#';
                const code = btn.dataset.orderCode || '';
                if (cancelDesc) {
                    cancelDesc.textContent = `Batalkan pesanan ${code}? Stok bahan baku akan langsung dikembalikan ke lapak penjual.`;
                }
                cancelModal.classList.remove('hidden');
                cancelModal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                cancelClose?.focus();
            });
        });

        cancelClose?.addEventListener('click', closeCancelModal);
        cancelModal?.addEventListener('click', (e) => {
            if (e.target === cancelModal) closeCancelModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && cancelModal && !cancelModal.classList.contains('hidden')) {
                closeCancelModal();
            }
        });

        document.querySelectorAll('[data-copy-code]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const code = btn.dataset.copyCode || '';
                const label = btn.querySelector('span');
                const original = label ? label.textContent : 'Salin Kode';
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(code);
                    } else {
                        const input = document.createElement('input');
                        input.value = code;
                        document.body.appendChild(input);
                        input.select();
                        document.execCommand('copy');
                        input.remove();
                    }
                    if (label) label.textContent = 'Tersalin!';
                    setTimeout(() => {
                        if (label) label.textContent = original;
                    }, 1800);
                } catch (_) {}
            });
        });

        const timers = document.querySelectorAll('[data-countdown-target]');
        if (!timers.length) return;
        const serverNowMs = {{ now()->getTimestampMs() }};
        const clockOffsetMs = serverNowMs - Date.now();
        let reloadScheduled = false;

        function tick() {
            const now = Date.now() + clockOffsetMs;
            timers.forEach((el) => {
                const targetMs = Date.parse(el.dataset.countdownTarget || '');
                if (Number.isNaN(targetMs)) return;

                const deadlineLabel = el.dataset.deadlineLabel || '';
                const diffSec = Math.floor((targetMs - now) / 1000);
                const extendBtn = document.getElementById(el.dataset.extendBtn || '');
                const cancelBtn = document.getElementById(el.dataset.cancelBtn || '');

                if (diffSec <= 0) {
                    el.textContent = 'Waktu habis · Memperbarui status...';
                    if (extendBtn) {
                        extendBtn.disabled = true;
                        extendBtn.classList.add('cursor-not-allowed', 'opacity-60');
                    }
                    if (cancelBtn) {
                        cancelBtn.disabled = true;
                    }
                    if (!reloadScheduled) {
                        reloadScheduled = true;
                        setTimeout(() => window.location.reload(), 2000);
                    }
                    return;
                }

                const mins = Math.floor(diffSec / 60);
                const secs = String(diffSec % 60).padStart(2, '0');
                el.textContent = `Sisa ${mins} mnt ${secs} dtk · Batas ${deadlineLabel} WITA`;

                const sessionMs = Date.parse(el.dataset.sessionDeadline || '');
                const isExtended = el.dataset.isExtended === '1';
                const beforeSessionEnd = Number.isNaN(sessionMs) || targetMs < sessionMs;

                if (extendBtn && !isExtended && diffSec <= 900 && beforeSessionEnd) {
                    extendBtn.disabled = false;
                    extendBtn.classList.remove('cursor-not-allowed', 'border-border-organic', 'bg-canvas', 'text-muted', 'opacity-75');
                    extendBtn.classList.add('cursor-pointer', 'border-[#F3D9B1]', 'bg-warning-bg', 'text-warning-text', 'hover:bg-[#FDEBD0]');
                    const span = extendBtn.querySelector('span');
                    if (span) span.textContent = 'Masih di Jalan (+45 mnt)';
                }
            });
        }

        tick();
        setInterval(tick, 1000);
    })();
</script>
@endpush

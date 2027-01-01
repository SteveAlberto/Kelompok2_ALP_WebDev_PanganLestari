@props([
    'catalogUrl' => route('catalog.index'),
    'mobileBarBottom' => 'bottom-[80px]',
])

<div id="pl-cart-root"
     data-clear-cart="{{ session('clear_cart') ? '1' : '0' }}"
     data-trash-icon="{{ asset('images/icons/trash.svg') }}"
     data-catalog-url="{{ $catalogUrl }}">

    <div id="pl-floating-cart-bar"
         class="fixed inset-x-0 {{ $mobileBarBottom }} z-40 hidden px-[16px] lg:right-auto lg:bottom-[24px] lg:left-1/2 lg:w-full lg:max-w-[460px] lg:-translate-x-1/2 lg:px-0">
        <button type="button"
                id="pl-floating-cart-trigger"
                class="flex min-h-[56px] w-full cursor-pointer items-center justify-between gap-[12px] rounded-[16px] bg-primary px-[14px] py-[10px] text-left text-white shadow-[0_8px_12px_rgba(31,94,59,0.28)] transition hover:bg-primary-hover">
            <div class="min-w-0 flex-1">
                <p id="pl-bar-count" class="text-[14px] leading-[18px] font-bold tabular-nums">0 item</p>
                <p id="pl-bar-store" class="truncate text-[12px] leading-[16px] text-soft-sage/90"></p>
            </div>
            <div class="flex shrink-0 items-center gap-[8px]">
                <span id="pl-bar-total" class="text-[16px] leading-[22px] font-bold tabular-nums">Rp 0</span>
                <span class="flex size-[36px] items-center justify-center rounded-[12px] bg-white/15">
                    <img src="{{ asset('images/icons/cart-bag-white.svg') }}" alt="" class="h-[20px] w-[20px]">
                </span>
            </div>
        </button>
    </div>

    <div id="pl-cart-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="pl-cart-modal-title"
         class="fixed inset-0 z-50 hidden items-end justify-center bg-ink/55 backdrop-blur-[1.5px] lg:items-center lg:p-6">
        <div id="pl-cart-modal-panel"
             class="flex max-h-[88vh] w-full flex-col overflow-hidden rounded-t-[24px] border-t border-border-organic bg-surface shadow-2xl lg:max-w-[460px] lg:rounded-[20px] lg:border">

            <div class="shrink-0 px-[16px] pt-[12px] pb-[12px]">
                <div class="mx-auto mb-[12px] h-[4px] w-[40px] rounded-full bg-[#DCDAD2] lg:hidden"></div>
                <div class="flex items-center justify-between gap-[12px]">
                    <h2 id="pl-cart-modal-title" class="text-[20px] leading-[28px] font-bold tracking-[-0.2px] text-ink">
                        Ringkasan Pesanan
                    </h2>
                    <button type="button"
                            id="pl-cart-modal-close"
                            aria-label="Tutup ringkasan pesanan"
                            class="flex size-[40px] shrink-0 cursor-pointer items-center justify-center rounded-full transition hover:bg-canvas">
                        <img src="{{ asset('images/icons/close.svg') }}" alt="" class="h-[22px] w-[22px]">
                    </button>
                </div>
            </div>

            <div class="flex flex-1 flex-col gap-[12px] overflow-y-auto px-[16px] pb-[16px]">
                <div class="flex items-center gap-[8px] rounded-[12px] border border-border-organic bg-soft-sage px-[13px] py-[9px]">
                    <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="" class="h-[20px] w-[20px] shrink-0">
                    <p id="pl-modal-impact" class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-primary tabular-nums">
                        Hemat Rp 0 · Selamatkan 0 gr bahan baku!
                    </p>
                </div>

                <section class="flex flex-col gap-[8px] rounded-[16px] border border-border-organic bg-surface p-[13px]">
                    <div class="flex items-start gap-[8px]">
                        <img src="{{ asset('images/icons/store-green.svg') }}" alt="" class="mt-[2px] h-[20px] w-[20px] shrink-0">
                        <div class="min-w-0">
                            <p id="pl-modal-store-name" class="text-[16px] leading-[22px] font-semibold text-ink"></p>
                            <p id="pl-modal-store-address" class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted"></p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-[6px]">
                        <span class="inline-flex items-center gap-[4px] rounded-full bg-warning-bg px-[8px] py-[4px] text-[12px] leading-[16px] font-semibold text-warning-text tabular-nums">
                            <img src="{{ asset('images/icons/clock-amber-sm.svg') }}" alt="" class="h-[14px] w-[14px] shrink-0">
                            <span id="pl-modal-deadline">Ambil maks. 19.00 WITA</span>
                        </span>
                        <span class="inline-flex items-center gap-[4px] rounded-full bg-soft-sage px-[8px] py-[4px] text-[12px] leading-[16px] font-semibold text-primary">
                            <img src="{{ asset('images/icons/wallet-green.svg') }}" alt="" class="h-[14px] w-[14px] shrink-0">
                            <span>Bayar di Lapak (Tunai / QRIS)</span>
                        </span>
                    </div>
                </section>

                <div id="pl-modal-sync-notice"
                     role="alert"
                     aria-live="assertive"
                     class="hidden rounded-[12px] border border-warning-text/30 bg-warning-bg px-[13px] py-[9px] text-[12px] leading-[18px] font-semibold text-warning-text"></div>

                <div id="pl-modal-items" class="divide-y divide-border-organic border-y border-border-organic"></div>

                <div class="flex flex-col gap-[6px] pt-[2px]">
                    <a id="pl-modal-add-more"
                       href="{{ $catalogUrl }}"
                       class="text-[14px] leading-[20px] font-semibold text-primary transition hover:text-primary-hover">
                        + Tambah bahan lain dari lapak ini
                    </a>
                    <p class="text-[12px] leading-[18px] text-muted">
                        Stok baru dikunci selama 60 menit saat tombol pesan ditekan.
                    </p>
                </div>
            </div>

            <footer class="shrink-0 border-t border-border-organic bg-surface px-[16px] pt-[12px] pb-[16px]">
                <div class="mb-[10px] flex items-baseline justify-between gap-[12px]">
                    <span class="text-[14px] leading-[20px] text-muted">Total Bayar di Lapak</span>
                    <span id="pl-modal-total" class="text-[20px] leading-[26px] font-bold text-primary tabular-nums">Rp 0</span>
                </div>
                @auth
                    @if (auth()->user()->hasRole('buyer'))
                        <form id="pl-checkout-form" method="POST" action="{{ route('orders.store') }}">
                            @csrf
                            <div id="pl-checkout-hidden-inputs"></div>
                            <button type="submit"
                                    id="pl-checkout-submit"
                                    class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-primary px-[16px] text-[15px] leading-[20px] font-semibold text-white transition hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60">
                                Pesan &amp; Dapat Kode PL-XXXX
                            </button>
                        </form>
                    @else
                        <button type="button"
                                disabled
                                class="flex min-h-[48px] w-full cursor-not-allowed items-center justify-center rounded-[12px] border border-border-organic bg-canvas px-[16px] text-[14px] leading-[20px] font-semibold text-muted">
                            Pemesanan hanya tersedia untuk akun Pembeli
                        </button>
                    @endif
                @else
                    <a href="{{ route('login', ['redirect' => 'checkout']) }}"
                       class="flex min-h-[48px] w-full items-center justify-center rounded-[12px] bg-primary px-[16px] text-[15px] leading-[20px] font-semibold text-white transition hover:bg-primary-hover">
                        Masuk untuk Pesan &amp; Dapat Kode
                    </a>
                @endauth
            </footer>
        </div>
    </div>

    <div id="pl-cart-switch-modal"
         role="alertdialog"
         aria-modal="true"
         aria-labelledby="pl-switch-title"
         class="fixed inset-0 z-[60] hidden items-center justify-center bg-ink/60 p-[16px] backdrop-blur-[1.5px]">
        <div class="w-full max-w-[380px] rounded-[20px] border border-border-organic bg-surface p-[20px] shadow-2xl">
            <h3 id="pl-switch-title" class="text-[18px] leading-[24px] font-bold text-ink">
                Ganti isi keranjang?
            </h3>
            <p id="pl-switch-message" class="mt-[8px] text-[14px] leading-[20px] text-muted"></p>
            <div class="mt-[16px] grid grid-cols-2 gap-[8px]">
                <button type="button"
                        id="pl-switch-cancel"
                        class="flex min-h-[44px] cursor-pointer items-center justify-center rounded-[12px] border border-border-organic bg-surface px-[14px] text-[14px] font-semibold text-ink transition hover:bg-canvas">
                    Batal
                </button>
                <button type="button"
                        id="pl-switch-confirm"
                        class="flex min-h-[44px] cursor-pointer items-center justify-center rounded-[12px] bg-primary px-[14px] text-[14px] font-semibold text-white transition hover:bg-primary-hover">
                    Ganti Lapak
                </button>
            </div>
        </div>
    </div>
</div>

@extends('layouts.app')

@section('title', 'Riwayat Penjualan — PanganLestari')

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

    $period = $period ?? request('period', 'week');
    if (!in_array($period, ['today', 'week', 'month'], true)) {
        $period = 'week';
    }
    $periodLabels = [
        'today' => 'Hari Ini',
        'week' => 'Minggu Ini',
        'month' => 'Bulan Ini',
    ];
    $currentPeriodLabel = $periodLabels[$period];

    $statusFilter = $statusFilter ?? request('status', 'all');
    if (!in_array($statusFilter, ['all', 'completed', 'expired', 'cancelled'], true)) {
        $statusFilter = 'all';
    }
    $searchQuery = trim((string) ($searchQuery ?? request('q', '')));

    $summaryObj = is_array($summary ?? null) ? (object) $summary : ($summary ?? (object) [
        'revenue' => 195000,
        'paid_count' => 12,
        'saved_kg' => 18,
    ]);

    $kpiObj = is_array($kpi ?? null) ? (object) $kpi : ($kpi ?? (object) [
        'pending_orders' => 2,
        'saved_kg_week' => $summaryObj->saved_kg ?? 18,
        'active_products' => 3,
    ]);

    $savedKgFormatted = rtrim(rtrim(number_format((float) ($summaryObj->saved_kg ?? 18), 1, ',', '.'), '0'), ',');
    $orderCollection = collect($orders ?? [])->map(fn ($o) => is_array($o) ? (object) $o : $o);
    $groupedOrders = $orderCollection->groupBy(fn ($o) => $o->date_group ?? 'Hari Ini');

    $historyUrl = \Illuminate\Support\Facades\Route::has('seller.orders.history')
        ? route('seller.orders.history')
        : url('/lapak/riwayat');

    $statusMeta = static function (string $status): array {
        return match ($status) {
            'completed', 'paid', 'lunas' => [
                'key' => 'completed',
                'label' => 'Lunas',
                'pill' => 'bg-[#EAF3ED] text-[#1F5E3B]',
                'muted' => false,
            ],
            'expired', 'kedaluwarsa' => [
                'key' => 'expired',
                'label' => 'Kedaluwarsa',
                'pill' => 'bg-[#FEF5E7] text-[#945B09]',
                'muted' => true,
            ],
            'cancelled', 'dibatalkan' => [
                'key' => 'cancelled',
                'label' => 'Dibatalkan',
                'pill' => 'bg-[#FEECEB] text-[#B42318]',
                'muted' => true,
            ],
            default => [
                'key' => 'completed',
                'label' => ucfirst($status),
                'pill' => 'bg-[#FAF9F5] text-[#5C6860]',
                'muted' => false,
            ],
        };
    };
@endphp

<x-seller.shell
    :store="$storeObj"
    active-nav="history"
    :pending-count="$kpiObj->pending_orders ?? 0"
>
    <div class="flex flex-col gap-3 px-4 pt-4 lg:hidden">
        <x-seller.mobile-dashboard-header
            :store="$storeObj"
            :pending-count="$kpiObj->pending_orders ?? 0"
            :saved-kg="$kpiObj->saved_kg_week ?? 18"
            :active-stock-count="$kpiObj->active_products ?? 3"
            active-tab="history"
        />

        <div class="flex flex-wrap items-center gap-2" role="navigation" aria-label="Pilih periode penjualan">
            @foreach ($periodLabels as $key => $label)
                <a href="{{ $historyUrl . '?' . http_build_query(array_filter(['period' => $key, 'status' => $statusFilter !== 'all' ? $statusFilter : null, 'q' => $searchQuery ?: null])) }}"
                   class="inline-flex min-h-[44px] items-center justify-center rounded-full px-4 py-2.5 text-[14px] leading-[18px] font-semibold transition {{ $period === $key ? 'bg-[#1F5E3B] text-[#FFFFFF]' : 'border border-[#E8E6DF] bg-[#FFFFFF] text-[#1C241E] hover:border-[#1F5E3B]/50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <section aria-label="Ringkasan pemasukan" class="flex items-center justify-between gap-3 rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-3.5 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
            <div class="flex flex-col gap-0.5">
                <p class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#5C6860]">
                    Pemasukan ({{ $currentPeriodLabel }})
                </p>
                <p class="text-[20px] leading-[28px] font-bold tracking-[-0.2px] text-[#1F5E3B] tabular-nums">
                    Rp {{ number_format((int) ($summaryObj->revenue ?? 0), 0, ',', '.') }}
                </p>
            </div>

            <div class="flex flex-col items-end gap-1">
                <span class="inline-flex items-center rounded-full bg-[#EAF3ED] px-3 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#1F5E3B] tabular-nums">
                    {{ (int) ($summaryObj->paid_count ?? 0) }} transaksi lunas
                </span>
                <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#5C6860]">
                    Tunai / QRIS
                </span>
            </div>
        </section>

        <section aria-label="Cari dan saring transaksi" class="flex flex-col gap-2">
            <div class="flex min-h-[48px] items-center gap-2 rounded-[12px] border border-[#E8E6DF] bg-[#FFFFFF] px-3.5 focus-within:border-[#1F5E3B] focus-within:ring-2 focus-within:ring-[#1F5E3B]/20">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-[#5C6860]" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
                <input type="search"
                       data-history-search
                       value="{{ $searchQuery }}"
                       placeholder="Cari kode PL-... atau nama pembeli..."
                       aria-label="Cari kode PL atau nama pembeli"
                       class="h-11 w-full bg-transparent text-[14px] text-[#1C241E] placeholder:text-[#5C6860] focus:outline-none">
            </div>

            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status transaksi">
                @foreach (['all' => 'Semua', 'completed' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan'] as $stKey => $stLabel)
                    <button type="button"
                            data-history-status-btn="{{ $stKey }}"
                            class="history-status-btn inline-flex min-h-[40px] items-center justify-center rounded-full px-3.5 py-2 text-[12px] leading-[16px] font-semibold tracking-[0.1px] transition cursor-pointer {{ $statusFilter === $stKey ? 'bg-[#1F5E3B] text-[#FFFFFF]' : 'border border-[#E8E6DF] bg-[#FFFFFF] text-[#1C241E] hover:border-[#1F5E3B]/50' }}">
                        {{ $stLabel }}
                    </button>
                @endforeach
            </div>
        </section>

        <section aria-label="Daftar transaksi penjualan" class="flex flex-col gap-4" id="mobile-history-list">
            @forelse ($groupedOrders as $dateLabel => $items)
                <div class="history-date-group flex flex-col gap-2">
                    <h2 class="text-[14px] leading-[18px] font-semibold text-[#5C6860]">
                        {{ $dateLabel }}
                    </h2>

                    @foreach ($items as $order)
                        @php
                            $meta = $statusMeta((string) ($order->status ?? 'completed'));
                            $searchable = strtolower(($order->order_code ?? '') . ' ' . ($order->buyer_name ?? '') . ' ' . ($order->item_summary ?? ''));
                        @endphp
                        <article class="history-item flex flex-col gap-2 rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-3.5 {{ $meta['muted'] ? '' : 'shadow-[0_2px_4px_rgba(28,36,30,0.04)]' }}"
                                 data-status="{{ $meta['key'] }}"
                                 data-search="{{ $searchable }}">
                            <header class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[14px] leading-[18px] font-semibold {{ $meta['muted'] ? 'text-[#5C6860]' : 'text-[#1C241E]' }}">
                                    {{ $order->order_code }}
                                </span>
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] {{ $meta['pill'] }}">
                                    {{ $meta['label'] }}
                                </span>
                            </header>

                            <div class="flex flex-col gap-0.5">
                                <p class="text-[16px] leading-[22px] font-semibold {{ $meta['muted'] ? 'text-[#5C6860]' : 'text-[#1C241E]' }}">
                                    {{ $order->buyer_name }}
                                </p>
                                <p class="text-[14px] leading-[20px] text-[#5C6860]">
                                    {{ $order->item_summary }}
                                </p>
                            </div>

                            <footer class="flex items-center justify-between gap-2 border-t border-[#E8E6DF] pt-2.5">
                                @if ($meta['key'] === 'completed')
                                    <span class="text-[16px] leading-[22px] font-semibold text-[#1F5E3B] tabular-nums">
                                        Rp {{ number_format((int) ($order->total_price ?? 0), 0, ',', '.') }}
                                    </span>
                                    <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#5C6860] tabular-nums">
                                        {{ $order->footer_note ?? ('Terverifikasi ' . ($order->time_label ?? '')) }}
                                    </span>
                                @elseif ($meta['key'] === 'expired')
                                    <span class="text-[12px] leading-[16px] font-medium text-[#5C6860]">
                                        {{ $order->footer_note ?? 'Lewat batas 60 menit · Stok dikembalikan ke lapak' }}
                                    </span>
                                @else
                                    <span class="text-[12px] leading-[16px] font-medium text-[#B42318]">
                                        {{ $order->footer_note ?? 'Dibatalkan pembeli · Stok dikembalikan ke lapak' }}
                                    </span>
                                @endif
                            </footer>
                        </article>
                    @endforeach
                </div>
            @empty
                <div class="rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-6 text-center text-[14px] text-[#5C6860]">
                    Belum ada riwayat transaksi pada periode {{ strtolower($currentPeriodLabel) }}.
                </div>
            @endforelse

            <div id="mobile-history-empty" class="hidden rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-6 text-center text-[14px] text-[#5C6860]">
                Tidak ada transaksi yang cocok dengan pencarian atau filter status.
            </div>
        </section>
    </div>

    <div class="hidden lg:flex lg:flex-col lg:gap-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-[#1C241E]">
                    Riwayat Penjualan
                </h1>
                <p class="text-[14px] leading-[20px] text-[#5C6860]">
                    Rekap transaksi penyelamatan bahan baku di {{ $storeObj->store_name ?? 'Lapak Anda' }}.
                </p>
            </div>

            <div class="flex items-center gap-2" role="navigation" aria-label="Pilih periode penjualan desktop">
                @foreach ($periodLabels as $key => $label)
                    <a href="{{ $historyUrl . '?' . http_build_query(array_filter(['period' => $key, 'status' => $statusFilter !== 'all' ? $statusFilter : null, 'q' => $searchQuery ?: null])) }}"
                       class="inline-flex min-h-[48px] items-center justify-center rounded-full px-4 py-3 text-[14px] leading-[18px] font-semibold transition {{ $period === $key ? 'bg-[#1F5E3B] text-[#FFFFFF]' : 'border border-[#E8E6DF] bg-[#FFFFFF] text-[#1C241E] hover:border-[#1F5E3B]/50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </header>

        <section aria-label="Ringkasan penjualan" class="grid grid-cols-3 gap-4">
            <article class="flex flex-col gap-1 rounded-[16px] border border-[#E8E6DF] bg-[#EAF3ED] p-4">
                <div class="flex items-center gap-1.5 text-[#1F5E3B]">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                    <span class="text-[14px] leading-[18px] font-semibold">Bahan Diselamatkan</span>
                </div>
                <p class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-[#1F5E3B] tabular-nums">
                    {{ $savedKgFormatted }} kg
                </p>
            </article>

            <article class="flex flex-col gap-1 rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                <div class="flex items-center gap-1.5 text-[#5C6860]">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="20" height="12" x="2" y="6" rx="2"/>
                        <circle cx="12" cy="12" r="2"/>
                        <path d="M6 12h.01M18 12h.01"/>
                    </svg>
                    <span class="text-[14px] leading-[18px] font-semibold">Pemasukan Penyelamatan</span>
                </div>
                <p class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-[#1F5E3B] tabular-nums">
                    Rp {{ number_format((int) ($summaryObj->revenue ?? 0), 0, ',', '.') }}
                </p>
            </article>

            <article class="flex flex-col gap-1 rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
                <div class="flex items-center gap-1.5 text-[#5C6860]">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                        <path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/>
                        <path d="M12 17.5v-11"/>
                    </svg>
                    <span class="text-[14px] leading-[18px] font-semibold">Transaksi Lunas</span>
                </div>
                <p class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-[#1C241E] tabular-nums">
                    {{ (int) ($summaryObj->paid_count ?? 0) }} Pesanan
                </p>
            </article>
        </section>

        <section aria-label="Tabel riwayat penjualan" class="overflow-hidden rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] shadow-[0_2px_8px_rgba(28,36,30,0.04)]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E8E6DF] px-4 py-4">
                <div class="flex min-h-[48px] w-full max-w-[384px] items-center gap-2 rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-3.5 focus-within:border-[#1F5E3B] focus-within:bg-[#FFFFFF] focus-within:ring-2 focus-within:ring-[#1F5E3B]/20">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-[#5C6860]" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="search"
                           data-history-search
                           value="{{ $searchQuery }}"
                           placeholder="Cari kode PL-... atau pembeli..."
                           aria-label="Cari kode PL atau pembeli"
                           class="h-11 w-full bg-transparent text-[14px] text-[#1C241E] placeholder:text-[#5C6860] focus:outline-none">
                </div>

                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status tabel">
                    @foreach (['all' => 'Semua', 'completed' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan'] as $stKey => $stLabel)
                        <button type="button"
                                data-history-status-btn="{{ $stKey }}"
                                class="history-status-btn inline-flex min-h-[40px] items-center justify-center rounded-full px-3.5 py-2 text-[12px] leading-[16px] font-semibold tracking-[0.1px] transition cursor-pointer {{ $statusFilter === $stKey ? 'bg-[#1F5E3B] text-[#FFFFFF]' : 'border border-[#E8E6DF] bg-[#FAF9F5] text-[#1C241E] hover:border-[#1F5E3B]/50' }}">
                            {{ $stLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-[#E8E6DF] bg-[#FAF9F5]">
                            <th class="px-4 py-3 text-[14px] leading-[18px] font-semibold text-[#5C6860]">Kode</th>
                            <th class="px-4 py-3 text-[14px] leading-[18px] font-semibold text-[#5C6860]">Waktu</th>
                            <th class="px-4 py-3 text-[14px] leading-[18px] font-semibold text-[#5C6860]">Pembeli</th>
                            <th class="px-4 py-3 text-[14px] leading-[18px] font-semibold text-[#5C6860]">Item Bahan Baku</th>
                            <th class="px-4 py-3 text-[14px] leading-[18px] font-semibold text-[#5C6860]">Nominal (Tunai/QRIS)</th>
                            <th class="px-4 py-3 text-right text-[14px] leading-[18px] font-semibold text-[#5C6860]">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E8E6DF]" id="desktop-history-tbody">
                        @forelse ($orderCollection as $order)
                            @php
                                $meta = $statusMeta((string) ($order->status ?? 'completed'));
                                $searchable = strtolower(($order->order_code ?? '') . ' ' . ($order->buyer_name ?? '') . ' ' . ($order->item_summary ?? ''));
                            @endphp
                            <tr class="history-item transition hover:bg-[#FAF9F5]/60"
                                data-status="{{ $meta['key'] }}"
                                data-search="{{ $searchable }}">
                                <td class="px-4 py-4 font-mono text-[14px] font-semibold whitespace-nowrap {{ $meta['muted'] ? 'text-[#5C6860]' : 'text-[#1C241E]' }}">
                                    {{ $order->order_code }}
                                </td>
                                <td class="px-4 py-4 text-[14px] text-[#5C6860] whitespace-nowrap tabular-nums">
                                    {{ $order->desktop_time ?? $order->time_label ?? '-' }}
                                </td>
                                <td class="px-4 py-4 text-[14px] font-semibold {{ $meta['muted'] ? 'text-[#5C6860] font-normal' : 'text-[#1C241E]' }}">
                                    {{ $order->buyer_name }}
                                </td>
                                <td class="px-4 py-4 text-[14px] {{ $meta['muted'] ? 'text-[#5C6860]' : 'text-[#1C241E]' }}">
                                    {{ $order->desktop_item_summary ?? $order->item_summary }}
                                </td>
                                <td class="px-4 py-4 text-[14px] whitespace-nowrap tabular-nums">
                                    @if ($meta['key'] === 'completed')
                                        <span class="font-semibold text-[#1F5E3B]">
                                            Rp {{ number_format((int) ($order->total_price ?? 0), 0, ',', '.') }}
                                        </span>
                                        @if (!empty($order->payment_method_label))
                                            <span class="ml-1 text-[12px] text-[#5C6860]">({{ $order->payment_method_label }})</span>
                                        @endif
                                    @else
                                        <span class="text-[#5C6860]">
                                            Rp {{ number_format((int) ($order->total_price ?? 0), 0, ',', '.') }} ({{ $meta['key'] === 'expired' ? 'Kedaluwarsa' : 'Batal' }})
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] {{ $meta['pill'] }}">
                                        {{ $meta['label'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-[14px] text-[#5C6860]">
                                    Belum ada riwayat transaksi pada periode {{ strtolower($currentPeriodLabel) }}.
                                </td>
                            </tr>
                        @endforelse
                        <tr id="desktop-history-empty" class="hidden">
                            <td colspan="6" class="px-6 py-10 text-center text-[14px] text-[#5C6860]">
                                Tidak ada transaksi yang cocok dengan pencarian atau filter status.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-seller.shell>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const searchInputs = Array.from(document.querySelectorAll('[data-history-search]'));
        const statusBtns = Array.from(document.querySelectorAll('[data-history-status-btn]'));
        const items = Array.from(document.querySelectorAll('.history-item'));
        const mobileGroups = Array.from(document.querySelectorAll('.history-date-group'));
        const mobileEmpty = document.getElementById('mobile-history-empty');
        const desktopEmpty = document.getElementById('desktop-history-empty');

        let activeStatus = @json($statusFilter);
        let query = @json(strtolower($searchQuery));

        const applyFilters = () => {
            let visibleMobile = 0;
            let visibleDesktop = 0;

            items.forEach((el) => {
                const st = el.dataset.status || 'completed';
                const txt = el.dataset.search || '';
                const matchStatus = activeStatus === 'all' || st === activeStatus;
                const matchQuery = !query || txt.includes(query);
                const show = matchStatus && matchQuery;

                el.classList.toggle('hidden', !show);
                if (show) {
                    if (el.tagName === 'TR') visibleDesktop++;
                    else visibleMobile++;
                }
            });

            mobileGroups.forEach((group) => {
                const hasVisible = group.querySelectorAll('.history-item:not(.hidden)').length > 0;
                group.classList.toggle('hidden', !hasVisible);
            });

            if (mobileEmpty) {
                mobileEmpty.classList.toggle('hidden', visibleMobile > 0 || items.length === 0);
            }
            if (desktopEmpty) {
                desktopEmpty.classList.toggle('hidden', visibleDesktop > 0 || items.length === 0);
            }

            statusBtns.forEach((btn) => {
                const isSelected = btn.dataset.historyStatusBtn === activeStatus;
                btn.classList.toggle('bg-[#1F5E3B]', isSelected);
                btn.classList.toggle('text-[#FFFFFF]', isSelected);
                btn.classList.toggle('border', !isSelected);
                btn.classList.toggle('border-[#E8E6DF]', !isSelected);
                btn.classList.toggle('text-[#1C241E]', !isSelected);
                if (!isSelected) {
                    btn.classList.add('bg-[#FFFFFF]');
                } else {
                    btn.classList.remove('bg-[#FFFFFF]', 'bg-[#FAF9F5]');
                }
            });
        };

        searchInputs.forEach((input) => {
            input.addEventListener('input', () => {
                query = input.value.trim().toLowerCase();
                searchInputs.forEach((other) => {
                    if (other !== input) other.value = input.value;
                });
                applyFilters();
            });
        });

        statusBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                activeStatus = btn.dataset.historyStatusBtn || 'all';
                applyFilters();
            });
        });

        applyFilters();
    });
</script>
@endpush
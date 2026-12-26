@extends('layouts.app')

@section('title', 'Panel Moderasi Laporan Admin — PanganLestari')

@section('content')
@php
    $activeStatus = $activeStatus ?? request('status', 'pending');
    if (!in_array($activeStatus, ['pending', 'resolved', 'dismissed'], true)) {
        $activeStatus = 'pending';
    }

    $countsObj = is_array($counts ?? null) ? (object) $counts : ($counts ?? (object) [
        'pending' => 2,
        'resolved' => 2,
        'dismissed' => 1,
    ]);

    $reportsList = collect($reports ?? [])->map(fn ($r) => is_array($r) ? (object) $r : $r);
    $filteredReports = $reportsList->filter(fn ($r) => ($r->status ?? 'pending') === $activeStatus)->values();

    $reportsIndexUrl = \Illuminate\Support\Facades\Route::has('admin.reports')
        ? route('admin.reports')
        : url('/admin/reports');
    $catalogUrl = \Illuminate\Support\Facades\Route::has('catalog.index')
        ? route('catalog.index')
        : url('/katalog');
    $logoutUrl = \Illuminate\Support\Facades\Route::has('logout')
        ? route('logout')
        : url('/keluar');

    $fallbackEvidenceSvg = "data:image/svg+xml," . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="400" height="260" viewBox="0 0 400 260"><rect width="400" height="260" fill="#FAF9F5"/><rect x="145" y="85" width="110" height="90" rx="12" fill="#EAF3ED" stroke="#1F5E3B" stroke-width="3" opacity="0.5"/><circle cx="180" cy="115" r="10" fill="#1F5E3B" opacity="0.45"/><path d="M155 162l32-30 22 20 16-14 20 24H155Z" fill="#1F5E3B" opacity="0.35"/></svg>');

    $statusBadgeMap = [
        'pending' => ['label' => 'Pending · Perlu Tinjauan', 'class' => 'border border-[#F3D9B1] bg-[#FEF5E7] text-[#945B09]'],
        'resolved' => ['label' => 'Resolved · Ditindak', 'class' => 'bg-[#EAF3ED] text-[#1F5E3B]'],
        'dismissed' => ['label' => 'Dismissed · Ditolak', 'class' => 'border border-[#E8E6DF] bg-[#FAF9F5] text-[#5C6860]'],
    ];
@endphp

<div class="min-h-screen bg-[#FAF9F5] pb-14 text-[#1C241E]">
    <header class="sticky top-0 z-20 border-b border-[#E8E6DF] bg-[#FFFFFF]">
        <div class="mx-auto flex min-h-[68px] w-full max-w-[1280px] flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <a href="{{ $reportsIndexUrl }}" class="flex items-center gap-2.5">
                    <span class="flex size-9 items-center justify-center rounded-full bg-[#EAF3ED] text-[#1F5E3B]">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                            <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                        </svg>
                    </span>
                    <span class="text-[18px] leading-[24px] font-bold tracking-[-0.45px] text-[#1C241E]">
                        PanganLestari
                    </span>
                </a>
                <span class="inline-flex items-center gap-1 rounded-full bg-[#EAF3ED] px-3 py-1 text-[12px] font-semibold text-[#1F5E3B]">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <span>Admin Moderasi</span>
                </span>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ $catalogUrl }}"
                   class="inline-flex min-h-[40px] items-center gap-1.5 rounded-[12px] border border-[#E8E6DF] bg-[#FFFFFF] px-3.5 py-2 text-[13px] font-semibold text-[#5C6860] transition hover:bg-[#FAF9F5] hover:text-[#1C241E]">
                    <span>Katalog Publik</span>
                </a>
                <form method="POST" action="{{ $logoutUrl }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex min-h-[40px] items-center gap-1.5 rounded-[12px] border border-[#B42318]/30 bg-[#FFFFFF] px-3.5 py-2 text-[13px] font-semibold text-[#B42318] transition hover:bg-[#FEECEB] cursor-pointer">
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-[1280px] flex-col gap-6 px-4 pt-6 sm:px-6 lg:px-8">
        <section class="flex flex-col gap-1">
            <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-[#1C241E] lg:text-[28px] lg:leading-[36px]">
                Panel Moderasi Laporan Pembeli
            </h1>
            <p class="text-[14px] leading-[20px] text-[#5C6860]">
                Tinjau foto bukti dan detail pesanan dari pembeli di 15 kecamatan Makassar untuk menjaga standar kualitas pangan layak konsumsi (SDG 12.3).
            </p>
        </section>

        <section aria-label="Ringkasan status laporan" class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:gap-4">
            <a href="{{ $reportsIndexUrl }}?status=pending"
               class="flex items-center justify-between rounded-[16px] border p-4 transition {{ $activeStatus === 'pending' ? 'border-[#D95D24] bg-[#FEF5E7] shadow-[0_2px_8px_rgba(28,36,30,0.06)]' : 'border-[#F3D9B1] bg-[#FEF5E7]/70 hover:bg-[#FEF5E7]' }}">
                <div class="flex flex-col gap-1">
                    <span class="text-[13px] font-semibold text-[#945B09]">Menunggu Tinjauan (Pending)</span>
                    <p class="text-[26px] leading-[32px] font-bold text-[#5A1C00] tabular-nums">
                        {{ (int) ($countsObj->pending ?? 0) }} Laporan
                    </p>
                </div>
                <span class="flex size-11 items-center justify-center rounded-full bg-[#FFFFFF] text-[#D95D24]">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/>
                        <line x1="4" x2="4" y1="22" y2="15"/>
                    </svg>
                </span>
            </a>

            <a href="{{ $reportsIndexUrl }}?status=resolved"
               class="flex items-center justify-between rounded-[16px] border p-4 transition {{ $activeStatus === 'resolved' ? 'border-[#1F5E3B] bg-[#EAF3ED] shadow-[0_2px_8px_rgba(28,36,30,0.06)]' : 'border-[#E8E6DF] bg-[#EAF3ED]/70 hover:bg-[#EAF3ED]' }}">
                <div class="flex flex-col gap-1">
                    <span class="text-[13px] font-semibold text-[#1F5E3B]">Ditindak &amp; Selesai (Resolved)</span>
                    <p class="text-[26px] leading-[32px] font-bold text-[#1F5E3B] tabular-nums">
                        {{ (int) ($countsObj->resolved ?? 0) }} Laporan
                    </p>
                </div>
                <span class="flex size-11 items-center justify-center rounded-full bg-[#FFFFFF] text-[#1F5E3B]">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </span>
            </a>

            <a href="{{ $reportsIndexUrl }}?status=dismissed"
               class="flex items-center justify-between rounded-[16px] border p-4 transition {{ $activeStatus === 'dismissed' ? 'border-[#1C241E]/40 bg-[#FFFFFF] shadow-[0_2px_8px_rgba(28,36,30,0.06)]' : 'border-[#E8E6DF] bg-[#FFFFFF] hover:bg-[#FAF9F5]' }}">
                <div class="flex flex-col gap-1">
                    <span class="text-[13px] font-semibold text-[#5C6860]">Ditolak (Dismissed)</span>
                    <p class="text-[26px] leading-[32px] font-bold text-[#1C241E] tabular-nums">
                        {{ (int) ($countsObj->dismissed ?? 0) }} Laporan
                    </p>
                </div>
                <span class="flex size-11 items-center justify-center rounded-full bg-[#FAF9F5] text-[#5C6860]">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="m15 9-6 6"/>
                        <path d="m9 9 6 6"/>
                    </svg>
                </span>
            </a>
        </section>

        <section class="flex flex-col gap-3 rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-4 shadow-[0_2px_8px_rgba(28,36,30,0.04)] sm:flex-row sm:items-center sm:justify-between">
            <div role="tablist" aria-label="Filter status moderasi laporan" class="flex flex-wrap items-center gap-2">
                @foreach ([
                    'pending' => ['label' => 'Pending', 'count' => (int) ($countsObj->pending ?? 0)],
                    'resolved' => ['label' => 'Resolved', 'count' => (int) ($countsObj->resolved ?? 0)],
                    'dismissed' => ['label' => 'Dismissed', 'count' => (int) ($countsObj->dismissed ?? 0)],
                ] as $tabKey => $tabMeta)
                    <a href="{{ $reportsIndexUrl }}?status={{ $tabKey }}"
                       role="tab"
                       aria-selected="{{ $activeStatus === $tabKey ? 'true' : 'false' }}"
                       class="inline-flex min-h-[44px] items-center gap-2 rounded-full px-4 py-2 text-[14px] font-semibold transition {{ $activeStatus === $tabKey ? 'bg-[#1F5E3B] text-[#FFFFFF]' : 'border border-[#E8E6DF] bg-[#FAF9F5] text-[#1C241E] hover:border-[#1F5E3B]/50' }}">
                        <span>{{ $tabMeta['label'] }}</span>
                        <span class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full px-1.5 text-[12px] font-bold tabular-nums {{ $activeStatus === $tabKey ? 'bg-[#FFFFFF]/20 text-[#FFFFFF]' : 'bg-[#FFFFFF] text-[#5C6860]' }}">
                            {{ $tabMeta['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="flex min-h-[44px] w-full items-center gap-2 rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-3.5 focus-within:border-[#1F5E3B] focus-within:bg-[#FFFFFF] focus-within:ring-2 focus-within:ring-[#1F5E3B]/20 sm:max-w-[320px]">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-[#5C6860]" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
                <input id="admin-report-search"
                       type="search"
                       placeholder="Cari kode PL-..., lapak, atau pelapor..."
                       aria-label="Cari laporan"
                       class="h-10 w-full bg-transparent text-[14px] text-[#1C241E] placeholder:text-[#5C6860] focus:outline-none">
            </div>
        </section>

        <section aria-label="Daftar laporan pembeli" class="flex flex-col gap-4" id="admin-reports-list">
            @forelse ($filteredReports as $report)
                @php
                    $st = $report->status ?? 'pending';
                    $badge = $statusBadgeMap[$st] ?? $statusBadgeMap['pending'];
                    $updateUrl = \Illuminate\Support\Facades\Route::has('admin.reports.update')
                        ? route('admin.reports.update', ['id' => $report->id])
                        : url('/admin/reports/' . $report->id);
                    $photoUrl = $report->photo_url ?? null;
                    $searchBlob = strtolower(
                        ($report->order_code ?? '') . ' ' .
                        ($report->store_name ?? '') . ' ' .
                        ($report->reporter_name ?? '') . ' ' .
                        ($report->reason ?? '') . ' ' .
                        ($report->description ?? '')
                    );
                @endphp

                <article class="admin-report-card overflow-hidden rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] shadow-[0_2px_8px_rgba(28,36,30,0.04)]"
                         data-search="{{ $searchBlob }}">
                    <header class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E8E6DF] bg-[#FAF9F5] px-5 py-3.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="font-mono text-[14px] font-bold text-[#1C241E]">
                                #RPT-{{ str_pad((string) $report->id, 3, '0', STR_PAD_LEFT) }}
                            </span>
                            <span class="text-[#E8E6DF]" aria-hidden="true">|</span>
                            <span class="rounded-full border border-[#E8E6DF] bg-[#FFFFFF] px-2.5 py-0.5 font-mono text-[13px] font-bold text-[#1F5E3B]">
                                {{ $report->order_code ?? 'PL-XXXX' }}
                            </span>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-[12px] leading-[16px] font-semibold {{ $badge['class'] }}">
                                {{ $badge['label'] }}
                            </span>
                        </div>
                        <time class="text-[13px] font-medium text-[#5C6860] tabular-nums">
                            Dilaporkan {{ $report->created_at_label ?? 'Hari ini' }}
                        </time>
                    </header>

                    <div class="grid grid-cols-1 gap-5 p-5 lg:grid-cols-12">
                        <div class="flex flex-col gap-2 lg:col-span-4">
                            <p class="text-[12px] font-semibold tracking-[0.1px] text-[#5C6860] uppercase">
                                Foto Bukti Laporan
                            </p>
                            @if ($photoUrl)
                                <button type="button"
                                        data-lightbox-src="{{ $photoUrl }}"
                                        data-lightbox-caption="Bukti Laporan #RPT-{{ str_pad((string) $report->id, 3, '0', STR_PAD_LEFT) }} · {{ $report->order_code }} ({{ $report->store_name }})"
                                        class="group relative block h-56 w-full overflow-hidden rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] text-left cursor-zoom-in">
                                    <img src="{{ $photoUrl }}"
                                         alt="Foto bukti laporan {{ $report->order_code }}"
                                         loading="lazy"
                                         onerror="this.onerror=null;this.src='{{ $fallbackEvidenceSvg }}';"
                                         class="size-full object-cover transition duration-200 group-hover:scale-[1.02]">
                                    <span class="absolute right-2.5 bottom-2.5 inline-flex items-center gap-1 rounded-full bg-[#1C241E]/80 px-3 py-1 text-[12px] font-semibold text-[#FFFFFF] backdrop-blur-xs">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="11" cy="11" r="8"/>
                                            <path d="m21 21-4.3-4.3"/>
                                            <line x1="11" x2="11" y1="8" y2="14"/>
                                            <line x1="8" x2="14" y1="11" y2="11"/>
                                        </svg>
                                        <span>Perbesar Foto</span>
                                    </span>
                                </button>
                            @else
                                <div class="flex h-56 w-full flex-col items-center justify-center gap-1.5 rounded-[12px] border border-dashed border-[#E8E6DF] bg-[#FAF9F5] text-[#5C6860]">
                                    <span class="text-[13px] font-medium">Tidak ada foto bukti dilampirkan</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-col gap-4 lg:col-span-8">
                            <div class="flex flex-col gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FEECEB] px-3 py-1 text-[12px] font-semibold text-[#B42318]">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                                            <path d="M12 9v4"/>
                                            <path d="M12 17h.01"/>
                                        </svg>
                                        <span>Alasan: {{ $report->reason ?? 'Ketidaksesuaian bahan baku' }}</span>
                                    </span>
                                </div>

                                <div class="rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] p-3.5">
                                    <p class="text-[12px] font-semibold text-[#5C6860]">Deskripsi Keluhan Pembeli</p>
                                    <p class="mt-1 text-[14px] leading-[22px] text-[#1C241E]">
                                        "{{ $report->description ?? '-' }}"
                                    </p>
                                </div>
                            </div>

                            <dl class="grid grid-cols-1 gap-3 rounded-[12px] border border-[#E8E6DF] bg-[#FFFFFF] p-3.5 text-[13px] sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <dt class="text-[#5C6860]">Lapak Terlapor</dt>
                                    <dd class="mt-0.5 font-semibold text-[#1C241E]">{{ $report->store_name ?? '-' }}</dd>
                                    <dd class="text-[12px] text-[#5C6860]">Kec. {{ $report->store_district ?? 'Makassar' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[#5C6860]">Pembeli (Pelapor)</dt>
                                    <dd class="mt-0.5 font-semibold text-[#1C241E]">{{ $report->reporter_name ?? '-' }}</dd>
                                    <dd class="text-[12px] text-[#5C6860] tabular-nums">{{ $report->reporter_phone ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[#5C6860]">Item Pesanan</dt>
                                    <dd class="mt-0.5 font-semibold text-[#1C241E]">{{ $report->item_summary ?? '-' }}</dd>
                                    <dd class="text-[12px] text-[#5C6860]">{{ $report->order_status_label ?? 'Lunas · Diambil' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[#5C6860]">Total Transaksi</dt>
                                    <dd class="mt-0.5 font-bold text-[#1F5E3B] tabular-nums">
                                        Rp {{ number_format((int) ($report->total_price ?? 0), 0, ',', '.') }}
                                    </dd>
                                    <dd class="text-[12px] text-[#5C6860]">{{ $report->payment_method_label ?? 'Tunai' }}</dd>
                                </div>
                            </dl>

                            @if ($st === 'pending')
                                <form method="POST" action="{{ $updateUrl }}" class="flex flex-col gap-3 border-t border-[#E8E6DF] pt-4">
                                    @csrf
                                    @method('PATCH')

                                    <div class="flex flex-col gap-1">
                                        <label for="admin-note-{{ $report->id }}" class="text-[13px] font-semibold text-[#1C241E]">
                                            Catatan Tinjauan Admin (Opsional)
                                        </label>
                                        <textarea id="admin-note-{{ $report->id }}"
                                                  name="admin_note"
                                                  rows="2"
                                                  placeholder="Contoh: Teguran kualitas telah dikirim ke lapak, atau laporan tidak disertai bukti yang sesuai..."
                                                  class="w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-3.5 py-2.5 text-[14px] text-[#1C241E] placeholder:text-[#5C6860]/70 focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:outline-none focus:ring-2 focus:ring-[#1F5E3B]/20"></textarea>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-end gap-2.5">
                                        <button type="submit"
                                                name="status"
                                                value="dismissed"
                                                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-[12px] border border-[#B42318] bg-[#FFFFFF] px-4 py-2.5 text-[14px] font-semibold text-[#B42318] transition hover:bg-[#FEECEB] cursor-pointer">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="12" cy="12" r="10"/>
                                                <path d="m15 9-6 6"/>
                                                <path d="m9 9 6 6"/>
                                            </svg>
                                            <span>Tolak / Dismiss</span>
                                        </button>

                                        <button type="submit"
                                                name="status"
                                                value="resolved"
                                                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-[12px] bg-[#1F5E3B] px-5 py-2.5 text-[14px] font-semibold text-[#FFFFFF] transition hover:bg-[#16442B] cursor-pointer">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                            <span>Tindak &amp; Resolve</span>
                                        </button>
                                    </div>
                                </form>
                            @else
                                <div class="flex flex-col gap-1 rounded-[12px] border border-[#E8E6DF] {{ $st === 'resolved' ? 'bg-[#EAF3ED]/70' : 'bg-[#FAF9F5]' }} p-3.5 text-[13px]">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold {{ $st === 'resolved' ? 'text-[#1F5E3B]' : 'text-[#5C6860]' }}">
                                            {{ $st === 'resolved' ? 'Tindakan Moderasi Selesai (Resolved)' : 'Laporan Ditolak (Dismissed)' }}
                                        </span>
                                        @if (!empty($report->reviewed_at_label))
                                            <span class="text-[12px] text-[#5C6860] tabular-nums">Ditinjau {{ $report->reviewed_at_label }}</span>
                                        @endif
                                    </div>
                                    <p class="text-[#1C241E]">
                                        <span class="font-semibold">Catatan tinjauan:</span>
                                        {{ !empty($report->admin_note) ? $report->admin_note : 'Tidak ada catatan tambahan.' }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="flex flex-col items-center justify-center gap-2 rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] px-6 py-12 text-center">
                    <span class="flex size-12 items-center justify-center rounded-full bg-[#EAF3ED] text-[#1F5E3B]">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                    </span>
                    <p class="text-[16px] font-semibold text-[#1C241E]">Tidak ada laporan pada tab {{ ucfirst($activeStatus) }}</p>
                    <p class="text-[14px] text-[#5C6860]">Semua laporan pembeli pada status ini telah bersih.</p>
                </div>
            @endforelse

            <div id="admin-reports-search-empty" class="hidden rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] px-6 py-10 text-center text-[14px] text-[#5C6860]">
                Tidak ada laporan yang cocok dengan kata kunci pencarian.
            </div>
        </section>
    </main>

    <div id="evidence-lightbox"
         role="dialog"
         aria-modal="true"
         aria-label="Pratinjau foto bukti laporan"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-[#1C241E]/80 p-4 backdrop-blur-xs">
        <div class="relative flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-[16px] bg-[#FFFFFF] shadow-2xl">
            <div class="flex items-center justify-between gap-3 border-b border-[#E8E6DF] px-4 py-3">
                <p id="lightbox-caption" class="truncate text-[14px] font-semibold text-[#1C241E]">Foto Bukti Laporan</p>
                <button type="button"
                        id="lightbox-close"
                        aria-label="Tutup pratinjau foto"
                        class="flex size-9 items-center justify-center rounded-full bg-[#FAF9F5] text-[#1C241E] transition hover:bg-[#E8E6DF] cursor-pointer">
                    ✕
                </button>
            </div>
            <div class="flex items-center justify-center overflow-auto bg-[#1C241E] p-3">
                <img id="lightbox-image" src="" alt="Foto bukti laporan ukuran penuh" class="max-h-[75vh] w-auto rounded-[8px] object-contain">
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Live Search Filter
        const searchInput = document.getElementById('admin-report-search');
        const cards = Array.from(document.querySelectorAll('.admin-report-card'));
        const emptyEl = document.getElementById('admin-reports-search-empty');

        searchInput?.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();
            let visible = 0;
            cards.forEach((card) => {
                const match = !q || (card.dataset.search || '').includes(q);
                card.classList.toggle('hidden', !match);
                if (match) visible++;
            });
            if (emptyEl) {
                emptyEl.classList.toggle('hidden', visible > 0 || cards.length === 0);
            }
        });

        // Lightbox Photo Inspection
        const lightbox = document.getElementById('evidence-lightbox');
        const lightboxImg = document.getElementById('lightbox-image');
        const lightboxCaption = document.getElementById('lightbox-caption');
        const lightboxClose = document.getElementById('lightbox-close');

        const closeLightbox = () => {
            lightbox?.classList.add('hidden');
            lightbox?.classList.remove('flex');
        };

        document.querySelectorAll('[data-lightbox-src]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!lightbox || !lightboxImg) return;
                lightboxImg.src = btn.dataset.lightboxSrc || '';
                if (lightboxCaption) lightboxCaption.textContent = btn.dataset.lightboxCaption || 'Foto Bukti Laporan';
                lightbox.classList.remove('hidden');
                lightbox.classList.add('flex');
            });
        });

        lightboxClose?.addEventListener('click', closeLightbox);
        lightbox?.addEventListener('click', (e) => {
            if (e.target === lightbox) closeLightbox();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && lightbox && !lightbox.classList.contains('hidden')) {
                closeLightbox();
            }
        });
    });
</script>
@endpush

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
    $filteredReports = $reportsList;
    $rawSearchQuery = $searchQuery ?? request('q', '');
    $searchQuery = is_scalar($rawSearchQuery) ? trim((string) $rawSearchQuery) : '';
    $searchSuffix = $searchQuery !== '' ? '&q=' . urlencode($searchQuery) : '';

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
        'pending' => ['label' => 'Pending · Perlu Tinjauan', 'class' => 'border border-[#F3D9B1] bg-warning-bg text-warning-text'],
        'resolved' => ['label' => 'Resolved · Ditindak', 'class' => 'bg-soft-sage text-primary'],
        'dismissed' => ['label' => 'Dismissed · Ditolak', 'class' => 'border border-border-organic bg-canvas text-muted'],
    ];
@endphp

<div class="min-h-screen bg-canvas pb-14 text-ink">
    <header class="sticky top-0 z-20 border-b border-border-organic bg-surface">
        <div class="mx-auto flex min-h-[76px] w-full max-w-[1280px] flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <a href="{{ $reportsIndexUrl }}" class="flex items-center gap-2.5">
                    <span class="flex size-9 items-center justify-center rounded-full bg-soft-sage text-primary">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                            <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                        </svg>
                    </span>
                    <span class="text-[18px] leading-[24px] font-bold tracking-[-0.45px] text-ink">
                        PanganLestari
                    </span>
                </a>
                <span class="inline-flex items-center gap-1 rounded-full bg-soft-sage px-3 py-1 text-[12px] font-semibold text-primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <span>Admin Moderasi</span>
                </span>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ $catalogUrl }}"
                   class="inline-flex min-h-[40px] items-center gap-1.5 rounded-[12px] border border-border-organic bg-surface px-3.5 py-2 text-[13px] font-semibold text-muted transition hover:bg-canvas hover:text-ink">
                    <span>Katalog Publik</span>
                </a>
                <form method="POST" action="{{ $logoutUrl }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex min-h-[40px] items-center gap-1.5 rounded-[12px] border border-danger-text/30 bg-surface px-3.5 py-2 text-[13px] font-semibold text-danger-text transition hover:bg-danger-bg cursor-pointer">
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-[1280px] flex-col gap-6 px-4 pt-6 sm:px-6 lg:px-8">
        <section class="flex flex-col gap-1">
            <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-ink lg:text-[28px] lg:leading-[36px]">
                Panel Moderasi Laporan Pembeli
            </h1>
            <p class="text-[14px] leading-[20px] text-muted">
                Tinjau laporan pembeli dan foto bukti untuk menjaga kualitas bahan di setiap lapak.
            </p>
        </section>

        @if (isset($suspendedStores) && $suspendedStores->isNotEmpty())
            <section aria-label="Lapak dinonaktifkan sementara" class="flex flex-col gap-3 rounded-[16px] border border-danger-text/25 bg-danger-bg/60 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-[15px] leading-[20px] font-bold text-danger-text">
                        Lapak Dinonaktifkan Sementara ({{ $suspendedStores->count() }})
                    </h2>
                    <span class="text-[12px] text-danger-text/80">Penjual tidak dapat membuka lapak sebelum penangguhan dicabut oleh Admin.</span>
                </div>
                <div class="flex flex-col gap-2">
                    @foreach ($suspendedStores as $suspendedStore)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-[12px] border border-border-organic bg-surface px-3.5 py-2.5">
                            <div class="min-w-0">
                                <p class="text-[14px] font-semibold text-ink">{{ $suspendedStore->store_name }}</p>
                                <p class="text-[12px] text-muted">Kec. {{ $suspendedStore->district }} · {{ $suspendedStore->address }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.stores.unsuspend', ['id' => $suspendedStore->id]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex min-h-[40px] cursor-pointer items-center justify-center rounded-[10px] bg-primary px-4 py-2 text-[13px] font-semibold text-surface transition hover:bg-primary-hover">
                                    Cabut Penangguhan
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-label="Ringkasan status laporan" class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:gap-4">
            <a href="{{ $reportsIndexUrl }}?status=pending"
               class="flex items-center justify-between rounded-[16px] border p-4 transition {{ $activeStatus === 'pending' ? 'border-discount bg-warning-bg shadow-[0_2px_8px_rgba(28,36,30,0.06)]' : 'border-[#F3D9B1] bg-warning-bg/70 hover:bg-warning-bg' }}">
                <div class="flex flex-col gap-1">
                    <span class="text-[13px] font-semibold text-warning-text">Menunggu Tinjauan (Pending)</span>
                    <p class="text-[26px] leading-[32px] font-bold text-[#5A1C00] tabular-nums">
                        {{ (int) ($countsObj->pending ?? 0) }} Laporan
                    </p>
                </div>
                <span class="flex size-11 items-center justify-center rounded-full bg-surface text-discount">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/>
                        <line x1="4" x2="4" y1="22" y2="15"/>
                    </svg>
                </span>
            </a>

            <a href="{{ $reportsIndexUrl }}?status=resolved"
               class="flex items-center justify-between rounded-[16px] border p-4 transition {{ $activeStatus === 'resolved' ? 'border-primary bg-soft-sage shadow-[0_2px_8px_rgba(28,36,30,0.06)]' : 'border-border-organic bg-soft-sage/70 hover:bg-soft-sage' }}">
                <div class="flex flex-col gap-1">
                    <span class="text-[13px] font-semibold text-primary">Ditindak &amp; Selesai (Resolved)</span>
                    <p class="text-[26px] leading-[32px] font-bold text-primary tabular-nums">
                        {{ (int) ($countsObj->resolved ?? 0) }} Laporan
                    </p>
                </div>
                <span class="flex size-11 items-center justify-center rounded-full bg-surface text-primary">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </span>
            </a>

            <a href="{{ $reportsIndexUrl }}?status=dismissed"
               class="flex items-center justify-between rounded-[16px] border p-4 transition {{ $activeStatus === 'dismissed' ? 'border-ink/40 bg-surface shadow-[0_2px_8px_rgba(28,36,30,0.06)]' : 'border-border-organic bg-surface hover:bg-canvas' }}">
                <div class="flex flex-col gap-1">
                    <span class="text-[13px] font-semibold text-muted">Ditolak (Dismissed)</span>
                    <p class="text-[26px] leading-[32px] font-bold text-ink tabular-nums">
                        {{ (int) ($countsObj->dismissed ?? 0) }} Laporan
                    </p>
                </div>
                <span class="flex size-11 items-center justify-center rounded-full bg-canvas text-muted">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="m15 9-6 6"/>
                        <path d="m9 9 6 6"/>
                    </svg>
                </span>
            </a>
        </section>

        <section class="flex flex-col gap-3 rounded-[16px] border border-border-organic bg-surface p-4 shadow-[0_2px_8px_rgba(28,36,30,0.04)] sm:flex-row sm:items-center sm:justify-between">
            <div role="tablist" aria-label="Filter status moderasi laporan" class="flex flex-wrap items-center gap-2">
                @foreach ([
                    'pending' => ['label' => 'Pending', 'count' => (int) ($countsObj->pending ?? 0)],
                    'resolved' => ['label' => 'Resolved', 'count' => (int) ($countsObj->resolved ?? 0)],
                    'dismissed' => ['label' => 'Dismissed', 'count' => (int) ($countsObj->dismissed ?? 0)],
                ] as $tabKey => $tabMeta)
                    <a href="{{ $reportsIndexUrl }}?status={{ $tabKey }}{{ $searchSuffix }}"
                       role="tab"
                       aria-selected="{{ $activeStatus === $tabKey ? 'true' : 'false' }}"
                       class="inline-flex min-h-[44px] items-center gap-2 rounded-full px-4 py-2 text-[14px] font-semibold transition {{ $activeStatus === $tabKey ? 'bg-primary text-surface' : 'border border-border-organic bg-canvas text-ink hover:border-primary/50' }}">
                        <span>{{ $tabMeta['label'] }}</span>
                        <span class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full px-1.5 text-[12px] font-bold tabular-nums {{ $activeStatus === $tabKey ? 'bg-surface/20 text-surface' : 'bg-surface text-muted' }}">
                            {{ $tabMeta['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ $reportsIndexUrl }}" class="flex w-full items-center gap-2 sm:max-w-[380px]">
                <input type="hidden" name="status" value="{{ $activeStatus }}">
                <div class="flex min-h-[44px] flex-1 items-center gap-2 rounded-[12px] border border-border-organic bg-canvas px-3.5 focus-within:border-primary focus-within:bg-surface focus-within:ring-2 focus-within:ring-primary/20">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-muted" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input id="admin-report-search"
                           type="search"
                           name="q"
                           value="{{ $searchQuery }}"
                           placeholder="Cari kode PL-..., lapak, atau pelapor..."
                           aria-label="Cari laporan"
                           class="h-10 w-full bg-transparent text-[14px] text-ink placeholder:text-muted focus:outline-none">
                </div>
                <button type="submit"
                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-[12px] bg-primary px-4 py-2 text-[14px] font-semibold text-surface transition hover:bg-primary-hover">
                    Cari
                </button>
                @if ($searchQuery !== '')
                    <a href="{{ $reportsIndexUrl }}?status={{ $activeStatus }}"
                       class="inline-flex min-h-[44px] items-center justify-center rounded-[12px] border border-border-organic bg-surface px-3 py-2 text-[13px] font-semibold text-muted transition hover:bg-canvas hover:text-ink">
                        Reset
                    </a>
                @endif
            </form>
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
                @endphp

                <article class="admin-report-card overflow-hidden rounded-[16px] border border-border-organic bg-surface shadow-[0_2px_8px_rgba(28,36,30,0.04)]">
                    <header class="flex flex-wrap items-center justify-between gap-2 border-b border-border-organic bg-canvas px-5 py-3.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="font-mono text-[14px] font-bold text-ink">
                                #RPT-{{ str_pad((string) $report->id, 3, '0', STR_PAD_LEFT) }}
                            </span>
                            <span class="text-border-organic" aria-hidden="true">|</span>
                            <span class="rounded-full border border-border-organic bg-surface px-2.5 py-0.5 font-mono text-[13px] font-bold text-primary">
                                {{ $report->order_code ?? 'PL-XXXX' }}
                            </span>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-[12px] leading-[16px] font-semibold {{ $badge['class'] }}">
                                {{ $badge['label'] }}
                            </span>
                        </div>
                        <time class="text-[13px] font-medium text-muted tabular-nums">
                            Dilaporkan {{ $report->created_at_label ?? 'Hari ini' }}
                        </time>
                    </header>

                    <div class="grid grid-cols-1 gap-5 p-5 lg:grid-cols-12">
                        <div class="flex flex-col gap-2 lg:col-span-4">
                            <p class="text-[12px] font-semibold tracking-[0.1px] text-muted uppercase">
                                Foto Bukti Laporan
                            </p>
                            @if ($photoUrl)
                                <button type="button"
                                        data-lightbox-src="{{ $photoUrl }}"
                                        data-lightbox-caption="Bukti Laporan #RPT-{{ str_pad((string) $report->id, 3, '0', STR_PAD_LEFT) }} · {{ $report->order_code }} ({{ $report->store_name }})"
                                        class="group relative block h-56 w-full overflow-hidden rounded-[12px] border border-border-organic bg-canvas text-left cursor-zoom-in">
                                    <img src="{{ $photoUrl }}"
                                         alt="Foto bukti laporan {{ $report->order_code }}"
                                         loading="lazy"
                                         onerror="this.onerror=null;this.src='{{ $fallbackEvidenceSvg }}';"
                                         class="size-full object-cover transition duration-200 group-hover:scale-[1.02]">
                                    <span class="absolute right-2.5 bottom-2.5 inline-flex items-center gap-1 rounded-full bg-ink/80 px-3 py-1 text-[12px] font-semibold text-surface backdrop-blur-xs">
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
                                <div class="flex h-56 w-full flex-col items-center justify-center gap-1.5 rounded-[12px] border border-dashed border-border-organic bg-canvas text-muted">
                                    <span class="text-[13px] font-medium">Tidak ada foto bukti dilampirkan</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-col gap-4 lg:col-span-8">
                            <div class="flex flex-col gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-danger-bg px-3 py-1 text-[12px] font-semibold text-danger-text">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                                            <path d="M12 9v4"/>
                                            <path d="M12 17h.01"/>
                                        </svg>
                                        <span>Alasan: {{ $report->reason ?? 'Ketidaksesuaian bahan baku' }}</span>
                                    </span>
                                </div>

                                <div class="rounded-[12px] border border-border-organic bg-canvas p-3.5">
                                    <p class="text-[12px] font-semibold text-muted">Deskripsi Keluhan Pembeli</p>
                                    <p class="mt-1 text-[14px] leading-[22px] text-ink">
                                        "{{ $report->description ?? '-' }}"
                                    </p>
                                </div>
                            </div>

                            <dl class="grid grid-cols-1 gap-3 rounded-[12px] border border-border-organic bg-surface p-3.5 text-[13px] sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <dt class="text-muted">Lapak Terlapor</dt>
                                    <dd class="mt-0.5 font-semibold text-ink">{{ $report->store_name ?? '-' }}</dd>
                                    <dd class="text-[12px] text-muted">Kec. {{ $report->store_district ?? 'Makassar' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Pembeli (Pelapor)</dt>
                                    <dd class="mt-0.5 font-semibold text-ink">{{ $report->reporter_name ?? '-' }}</dd>
                                    <dd class="text-[12px] text-muted tabular-nums">{{ $report->reporter_phone ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Item Pesanan</dt>
                                    <dd class="mt-0.5 font-semibold text-ink">{{ $report->item_summary ?? '-' }}</dd>
                                    <dd class="text-[12px] text-muted">{{ $report->order_status_label ?? 'Lunas · Diambil' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Total Transaksi</dt>
                                    <dd class="mt-0.5 font-bold text-primary tabular-nums">
                                        Rp {{ number_format((int) ($report->total_price ?? 0), 0, ',', '.') }}
                                    </dd>
                                    <dd class="text-[12px] text-muted">{{ $report->payment_method_label ?? 'Tunai' }}</dd>
                                </div>
                            </dl>

                            @if ($st === 'pending')
                                <form method="POST" action="{{ $updateUrl }}" class="flex flex-col gap-3 border-t border-border-organic pt-4">
                                    @csrf
                                    @method('PATCH')

                                    <div class="flex flex-col gap-1">
                                        <label for="admin-note-{{ $report->id }}" class="text-[13px] font-semibold text-ink">
                                            Catatan Tinjauan Admin (Opsional)
                                        </label>
                                        <textarea id="admin-note-{{ $report->id }}"
                                                  name="admin_note"
                                                  rows="2"
                                                  placeholder="Contoh: Teguran kualitas telah dikirim ke lapak, atau laporan tidak disertai bukti yang sesuai..."
                                                  class="w-full rounded-[12px] border border-border-organic bg-canvas px-3.5 py-2.5 text-[14px] text-ink placeholder:text-muted/70 focus:border-primary focus:bg-surface focus:outline-none focus:ring-2 focus:ring-primary/20"></textarea>
                                    </div>

                                    <label class="inline-flex items-center gap-2 text-[13px] font-medium text-ink cursor-pointer">
                                        <input type="checkbox"
                                               name="close_store"
                                               value="1"
                                               class="size-4 rounded border-border-organic text-primary focus:ring-primary/30">
                                        <span>Tutup sementara lapak terlapor saat ditindak (Resolve)</span>
                                    </label>

                                    <div class="flex flex-wrap items-center justify-end gap-2.5">
                                        <button type="submit"
                                                name="status"
                                                value="dismissed"
                                                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-[12px] border border-danger-text bg-surface px-4 py-2.5 text-[14px] font-semibold text-danger-text transition hover:bg-danger-bg cursor-pointer">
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
                                                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-[12px] bg-primary px-5 py-2.5 text-[14px] font-semibold text-surface transition hover:bg-primary-hover cursor-pointer">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                            <span>Tindak &amp; Resolve</span>
                                        </button>
                                    </div>
                                </form>
                            @else
                                <div class="flex flex-col gap-1 rounded-[12px] border border-border-organic {{ $st === 'resolved' ? 'bg-soft-sage/70' : 'bg-canvas' }} p-3.5 text-[13px]">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold {{ $st === 'resolved' ? 'text-primary' : 'text-muted' }}">
                                            {{ $st === 'resolved' ? 'Tindakan Moderasi Selesai (Resolved)' : 'Laporan Ditolak (Dismissed)' }}
                                        </span>
                                        @if (!empty($report->reviewed_at_label))
                                            <span class="text-[12px] text-muted tabular-nums">Ditinjau {{ $report->reviewed_at_label }}</span>
                                        @endif
                                    </div>
                                    <p class="text-ink">
                                        <span class="font-semibold">Catatan tinjauan:</span>
                                        {{ !empty($report->admin_note) ? $report->admin_note : 'Tidak ada catatan tambahan.' }}
                                    </p>
                                    @if (!empty($report->store_suspended) && !empty($report->store_id))
                                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-border-organic pt-2.5">
                                            <span class="text-[12px] font-semibold text-danger-text">Lapak ini sedang dinonaktifkan sementara oleh Admin.</span>
                                            <form method="POST" action="{{ route('admin.stores.unsuspend', ['id' => $report->store_id]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="inline-flex min-h-[36px] cursor-pointer items-center justify-center rounded-[10px] border border-primary bg-surface px-3.5 py-1.5 text-[12px] font-semibold text-primary transition hover:bg-soft-sage">
                                                    Cabut Penangguhan
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="flex flex-col items-center justify-center gap-2 rounded-[16px] border border-border-organic bg-surface px-6 py-12 text-center">
                    <span class="flex size-12 items-center justify-center rounded-full bg-soft-sage text-primary">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                    </span>
                    @if ($searchQuery !== '')
                        <p class="text-[16px] font-semibold text-ink">Tidak ada laporan cocok untuk "{{ $searchQuery }}"</p>
                        <p class="text-[14px] text-muted">Coba kata kunci lain atau reset pencarian pada tab {{ ucfirst($activeStatus) }}.</p>
                        <a href="{{ $reportsIndexUrl }}?status={{ $activeStatus }}"
                           class="mt-1 inline-flex min-h-[40px] items-center justify-center rounded-[12px] border border-border-organic bg-canvas px-4 py-2 text-[13px] font-semibold text-ink transition hover:bg-soft-sage">
                            Reset Pencarian
                        </a>
                    @else
                        <p class="text-[16px] font-semibold text-ink">Tidak ada laporan pada tab {{ ucfirst($activeStatus) }}</p>
                        <p class="text-[14px] text-muted">Semua laporan pembeli pada status ini telah bersih.</p>
                    @endif
                </div>
            @endforelse

            @if (isset($reportsPaginator) && $reportsPaginator->hasPages())
                <div class="pt-2">
                    {{ $reportsPaginator->appends(request()->query())->links() }}
                </div>
            @endif
        </section>
    </main>

    <div id="evidence-lightbox"
         role="dialog"
         aria-modal="true"
         aria-label="Pratinjau foto bukti laporan"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/80 p-4 backdrop-blur-xs">
        <div class="relative flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-[16px] bg-surface shadow-2xl">
            <div class="flex items-center justify-between gap-3 border-b border-border-organic px-4 py-3">
                <p id="lightbox-caption" class="truncate text-[14px] font-semibold text-ink">Foto Bukti Laporan</p>
                <button type="button"
                        id="lightbox-close"
                        aria-label="Tutup pratinjau foto"
                        class="flex size-9 items-center justify-center rounded-full bg-canvas text-ink transition hover:bg-border-organic cursor-pointer">
                    ✕
                </button>
            </div>
            <div class="flex items-center justify-center overflow-auto bg-ink p-3">
                <img id="lightbox-image" src="" alt="Foto bukti laporan ukuran penuh" class="max-h-[75vh] w-auto rounded-[8px] object-contain">
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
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

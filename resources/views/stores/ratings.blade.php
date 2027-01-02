@extends('layouts.app')

@section('title', 'Ulasan Lapak — PanganLestari')

@section('content')
@php
    $storeObj = is_array($store ?? null) ? (object) $store : ($store ?? (object) [
        'id' => 0,
        'slug' => '0',
        'store_name' => 'Lapak PanganLestari',
        'address' => 'Kota Makassar',
        'district' => '',
        'rating_avg' => 0,
        'rating_count' => 0,
    ]);

    $ratingAvg = number_format((float) ($storeObj->rating_avg ?? 0), 1);
    $ratingCount = (int) ($storeObj->rating_count ?? 0);
    $filledStars = (int) round((float) ($storeObj->rating_avg ?? 0));

    $breakdown = $breakdown ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    $summaryChips = $summaryChips ?? [];

    $reviewsList = collect($reviews ?? [])->map(fn ($r) => is_array($r) ? (object) $r : $r);
    $initialFilter = $activeRatingFilter ?? request('rating', 'all');
    if (!in_array($initialFilter, ['all', '5', '4', '3'], true)) {
        $initialFilter = 'all';
    }
    $ratingsBaseUrl = route('stores.ratings', ['store' => $storeObj->id]);

    $fallbackBackUrl = \Illuminate\Support\Facades\Route::has('seller.dashboard')
        ? route('seller.dashboard')
        : url('/katalog');
@endphp

<div class="min-h-screen bg-canvas pb-10 text-ink">
    <header class="sticky top-0 z-20 border-b border-border-organic bg-canvas/95 backdrop-blur-sm">
        <div class="mx-auto flex min-h-[64px] w-full max-w-[768px] items-center justify-between gap-3 px-4 py-2 lg:min-h-[76px] lg:max-w-[1024px] lg:px-6">
            <div class="flex items-center gap-2">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : $fallbackBackUrl }}"
                   onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
                   aria-label="Kembali ke halaman sebelumnya"
                   class="-ml-2 flex size-12 items-center justify-center rounded-[12px] text-ink transition hover:bg-border-organic/50">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 19-7-7 7-7"/>
                        <path d="M19 12H5"/>
                    </svg>
                </a>
                <h1 class="text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-ink lg:text-[20px]">
                    Ulasan Lapak
                </h1>
            </div>

            <span class="hidden items-center gap-1.5 rounded-full bg-soft-sage px-3 py-1 text-[12px] font-semibold text-primary sm:inline-flex">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <span>Ulasan Pembeli Terverifikasi</span>
            </span>
        </div>
    </header>

    <main class="mx-auto w-full max-w-[768px] px-4 pt-4 lg:max-w-[1024px] lg:px-6 lg:pt-6">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-start lg:gap-6">
            <section aria-label="Ringkasan rating lapak"
                     class="flex flex-col gap-3 rounded-[16px] border border-border-organic bg-surface p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)] lg:sticky lg:top-[84px] lg:col-span-5 lg:p-5">
                <div class="flex flex-col gap-1">
                    <h2 class="text-[20px] leading-[28px] font-bold tracking-[-0.2px] text-ink">
                        {{ $storeObj->store_name }}
                    </h2>
                    <p class="text-[14px] leading-[20px] text-muted">
                        {{ $storeObj->address }}
                    </p>
                </div>

                <div class="flex items-center gap-4 pt-1">
                    <div class="flex shrink-0 flex-col items-start gap-1 pr-2">
                        <p class="text-[36px] leading-[40px] font-extrabold text-ink tabular-nums">
                            {{ $ratingAvg }}
                        </p>
                        <div class="flex items-center gap-0.5" aria-label="Rating {{ $ratingAvg }} dari 5">
                            @for ($s = 1; $s <= 5; $s++)
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="{{ $s <= $filledStars ? '#F59E0B' : '#DCDAD2' }}" aria-hidden="true">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                            @endfor
                        </div>
                        <p class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted tabular-nums whitespace-nowrap">
                            {{ $ratingCount }} ulasan pembeli
                        </p>
                    </div>

                    <div class="flex flex-1 flex-col gap-1.5">
                        @foreach ([5, 4, 3, 2, 1] as $star)
                            @php
                                $pct = max(0, min(100, (int) ($breakdown[$star] ?? 0)));
                                $barColor = $star === 5 ? 'bg-primary' : 'bg-star';
                            @endphp
                            <div class="flex items-center gap-2">
                                <span class="w-6 shrink-0 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted tabular-nums">
                                    {{ $star }}★
                                </span>
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-canvas">
                                    @if ($pct > 0)
                                        <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if (!empty($summaryChips))
                    <div class="flex flex-wrap gap-2 border-t border-border-organic pt-3">
                        @foreach ($summaryChips as $chip)
                            <span class="inline-flex items-center rounded-full bg-soft-sage px-3 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-primary">
                                {{ $chip }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="flex flex-col gap-4 lg:col-span-7">
                <nav aria-label="Filter rating ulasan" class="-mx-4 overflow-x-auto px-4 lg:mx-0 lg:px-0">
                    <div class="flex items-center gap-2">
                        @foreach (['all' => 'Semua (' . $ratingCount . ')', '5' => '5 ★', '4' => '4 ★', '3' => '≤ 3 ★'] as $fKey => $fLabel)
                            @php $fKeyStr = (string) $fKey; @endphp
                            <a href="{{ $fKeyStr === 'all' ? $ratingsBaseUrl : $ratingsBaseUrl . '?rating=' . $fKeyStr }}"
                               class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-full px-4 py-2.5 text-[14px] leading-[18px] font-semibold transition {{ $initialFilter === $fKeyStr ? 'bg-primary text-surface' : 'border border-border-organic bg-surface text-ink hover:border-primary/50' }}">
                                {{ $fLabel }}
                            </a>
                        @endforeach
                    </div>
                </nav>

                <section aria-label="Daftar ulasan pembeli" class="flex flex-col gap-3" id="reviews-list">
                    @forelse ($reviewsList as $review)
                        @php
                            $stars = max(1, min(5, (int) ($review->rating ?? 5)));
                            $bucket = $stars >= 5 ? '5' : ($stars === 4 ? '4' : '3');
                        @endphp
                        <article class="review-card flex flex-col gap-2 rounded-[16px] border border-border-organic bg-surface p-4 shadow-[0_2px_4px_rgba(28,36,30,0.04)]"
                                 data-rating-bucket="{{ $bucket }}">
                            <header class="flex items-center justify-between gap-2">
                                <h3 class="text-[16px] leading-[22px] font-semibold text-ink">
                                    {{ $review->buyer_name ?? 'Pembeli PanganLestari' }}
                                </h3>
                                <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted whitespace-nowrap">
                                    {{ $review->created_at_label ?? 'Baru saja' }}
                                </span>
                            </header>

                            <div class="flex flex-wrap items-center gap-2">
                                <div class="flex items-center gap-0.5 text-[15px] leading-none" aria-label="{{ $stars }} bintang">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <span class="{{ $i <= $stars ? 'text-star' : 'text-[#DCDAD2]' }}" aria-hidden="true">★</span>
                                    @endfor
                                </div>
                                @if (!empty($review->product_label))
                                    <span class="inline-flex items-center rounded-full bg-soft-sage px-3 py-1 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-primary">
                                        {{ $review->product_label }}
                                    </span>
                                @endif
                            </div>

                            <p class="text-[14px] leading-[20px] text-ink">
                                {{ $review->comment ?? '' }}
                            </p>
                        </article>
                    @empty
                        <div class="rounded-[16px] border border-border-organic bg-surface p-6 text-center text-[14px] text-muted">
                            {{ $initialFilter === 'all' ? 'Belum ada ulasan pembeli untuk lapak ini.' : 'Belum ada ulasan dengan filter bintang ini.' }}
                        </div>
                    @endforelse
                </section>

                @if (isset($ratingsPaginator) && method_exists($ratingsPaginator, 'hasPages') && $ratingsPaginator->hasPages())
                    <div class="pt-2">
                        {{ $ratingsPaginator->appends(request()->query())->links() }}
                    </div>
                @endif
            </div>
        </div>
    </main>
</div>
@endsection

@props([
    'activeNav' => 'catalog',
    'showSearch' => true,
    'activeOrderCount' => 0,
    'districts' => [],
    'filters' => [],
])

@php
    $navActive = $activeNav;
    $orderBadge = (int) $activeOrderCount;
    $districtList = ! empty($districts) ? $districts : [
        'Biringkanaya',
        'Bontoala',
        'Kepulauan Sangkarrang',
        'Makassar',
        'Mamajang',
        'Manggala',
        'Mariso',
        'Panakkukang',
        'Rappocini',
        'Tallo',
        'Tamalanrea',
        'Tamalate',
        'Ujung Pandang',
        'Ujung Tanah',
        'Wajo',
    ];
    $currentFilters = $filters;
@endphp

<header class="sticky top-0 z-30 hidden border-b border-border-organic bg-surface lg:block">
    <div class="mx-auto flex min-h-[76px] max-w-[1200px] items-center justify-between gap-[16px] px-[24px] py-[12px]">
        <a href="{{ route('catalog.index') }}" class="flex shrink-0 items-center gap-[8px] rounded-[8px]">
            <div class="flex size-[36px] shrink-0 items-center justify-center rounded-full bg-soft-sage">
                <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="PanganLestari" class="h-[22px] w-[22px]">
            </div>
            <span class="text-[18px] leading-[24px] font-bold tracking-[-0.45px] text-ink">
                PanganLestari
            </span>
        </a>

        <form method="GET"
              action="{{ route('catalog.index') }}"
              class="flex max-w-[576px] flex-1 items-center gap-[4px] rounded-[12px] border border-border-organic bg-canvas p-[5px]">
            @if (! empty($currentFilters['category_id']))
                <input type="hidden" name="category_id" value="{{ $currentFilters['category_id'] }}">
            @endif
            @if (! empty($currentFilters['sort']))
                <input type="hidden" name="sort" value="{{ $currentFilters['sort'] }}">
            @endif
            @if (! empty($currentFilters['available_now']))
                <input type="hidden" name="available_now" value="1">
            @endif
            @if (! empty($currentFilters['store_id']))
                <input type="hidden" name="store_id" value="{{ $currentFilters['store_id'] }}">
            @endif

            <div class="relative shrink-0">
                <img src="{{ asset('images/icons/map-pin.svg') }}"
                     alt=""
                     class="pointer-events-none absolute top-1/2 left-[10px] h-[16px] w-[16px] -translate-y-1/2">
                <select name="district"
                        aria-label="Filter kecamatan di Makassar"
                        onchange="this.form.submit()"
                        class="min-h-[40px] max-w-[205px] cursor-pointer appearance-none rounded-[8px] bg-soft-sage py-[8px] pr-[28px] pl-[30px] text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    <option value="">Semua Kecamatan</option>
                    @foreach ($districtList as $district)
                        <option value="{{ $district }}" {{ ($currentFilters['district'] ?? '') === $district ? 'selected' : '' }}>
                            {{ $district }}
                        </option>
                    @endforeach
                </select>
                <img src="{{ asset('images/icons/chevron-down.svg') }}"
                     alt=""
                     class="pointer-events-none absolute top-1/2 right-[8px] h-[16px] w-[16px] -translate-y-1/2">
            </div>

            <div class="flex flex-1 items-center gap-[8px] px-[8px]">
                <img src="{{ asset('images/icons/search.svg') }}" alt="" class="h-[18px] w-[18px] shrink-0">
                <input type="search"
                       name="search"
                       value="{{ $currentFilters['search'] ?? '' }}"
                       placeholder="Cari tomat, cabai, wortel, buncis..."
                       class="min-h-[36px] w-full bg-transparent text-[14px] leading-[20px] text-ink placeholder:text-muted focus:outline-none">
            </div>
        </form>

        <nav aria-label="Navigasi utama desktop" class="flex shrink-0 items-center gap-[20px]">
            @php
                $navRole = auth()->check() ? auth()->user()->roleName() : 'guest';
                $showBuyerOrdersNav = ! in_array($navRole, ['seller', 'admin'], true);
            @endphp
            <a href="{{ route('catalog.index') }}"
               class="inline-flex min-h-[40px] items-center border-b-2 text-[14px] leading-[18px] font-semibold transition {{ $navActive === 'catalog' ? 'border-primary text-primary' : 'border-transparent text-muted hover:text-ink' }}">
                Belanja
            </a>

            @if ($showBuyerOrdersNav)
                <a href="{{ route('orders.index') }}"
                   class="inline-flex min-h-[40px] items-center gap-[6px] border-b-2 text-[14px] leading-[18px] font-semibold transition {{ $navActive === 'orders' ? 'border-primary text-primary' : 'border-transparent text-muted hover:text-ink' }}">
                    <span>Pesanan Saya</span>
                    @if ($orderBadge > 0)
                        <span class="inline-flex h-[20px] min-w-[20px] items-center justify-center rounded-full bg-discount px-[6px] text-[12px] leading-[16px] font-semibold text-white tabular-nums">
                            {{ $orderBadge }}
                        </span>
                    @endif
                </a>
            @endif

            @auth
                @php
                    $roleName = auth()->user()->roleName();
                    $profileRoute = match ($roleName) {
                        'seller' => route('seller.dashboard'),
                        'admin' => route('admin.reports'),
                        default => route('account.index'),
                    };
                    $profileLabel = match ($roleName) {
                        'seller' => 'Lapak',
                        'admin' => 'Admin',
                        default => 'Akun',
                    };
                    $userInitial = strtoupper(substr(auth()->user()->name ?? 'P', 0, 1));
                @endphp
                <a href="{{ $profileRoute }}"
                   class="inline-flex min-h-[40px] items-center gap-[8px] rounded-full border border-border-organic bg-surface py-[4px] pr-[12px] pl-[4px] text-[14px] leading-[18px] font-semibold transition {{ $navActive === 'account' ? 'border-primary bg-soft-sage text-primary' : 'text-ink hover:border-primary/40' }}">
                    <span class="flex size-[28px] items-center justify-center rounded-full bg-soft-sage text-[12px] font-bold text-primary">
                        {{ $userInitial }}
                    </span>
                    <span>{{ $profileLabel }}</span>
                </a>
            @else
                <a href="{{ route('login') }}"
                   class="inline-flex min-h-[40px] items-center justify-center rounded-full bg-primary px-[16px] text-[14px] leading-[18px] font-semibold text-white transition hover:bg-primary-hover">
                    Masuk
                </a>
            @endauth
        </nav>
    </div>
</header>

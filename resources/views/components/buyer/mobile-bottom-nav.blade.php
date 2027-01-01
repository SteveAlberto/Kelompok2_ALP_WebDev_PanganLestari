@props([
    'activeNav' => 'catalog',
    'activeOrderCount' => 0,
])

@php
    $navActive = $activeNav;
    $orderBadge = (int) $activeOrderCount;
    $navRole = auth()->check() ? auth()->user()->roleName() : 'guest';
    $showBuyerOrdersNav = ! in_array($navRole, ['seller', 'admin'], true);
@endphp

<nav aria-label="Navigasi utama mobile"
     class="fixed inset-x-0 bottom-0 z-30 border-t border-border-organic bg-surface shadow-[0_-4px_8px_rgba(28,36,30,0.06)] lg:hidden">
    <div class="mx-auto grid h-[68px] max-w-[768px] {{ $showBuyerOrdersNav ? 'grid-cols-3' : 'grid-cols-2' }}">
        <a href="{{ route('catalog.index') }}"
           aria-current="{{ $navActive === 'catalog' ? 'page' : 'false' }}"
           class="flex min-h-[48px] flex-col items-center justify-center gap-[4px]">
            <img src="{{ asset('images/icons/nav-shop-active.svg') }}"
                 alt=""
                 class="h-[24px] w-[24px] {{ $navActive === 'catalog' ? 'opacity-100' : 'opacity-55 grayscale' }}">
            <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] {{ $navActive === 'catalog' ? 'text-primary' : 'text-muted' }}">
                Belanja
            </span>
        </a>

        @if ($showBuyerOrdersNav)
            <a href="{{ route('orders.index') }}"
               aria-current="{{ $navActive === 'orders' ? 'page' : 'false' }}"
               class="flex min-h-[48px] flex-col items-center justify-center gap-[4px]">
                <span class="relative inline-flex items-center justify-center">
                    <img src="{{ asset('images/icons/nav-orders.svg') }}"
                         alt=""
                         class="h-[24px] w-[24px] {{ $navActive === 'orders' ? 'opacity-100' : 'opacity-75' }}">
                    @if ($orderBadge > 0)
                        <span class="absolute -top-[4px] -right-[8px] flex h-[20px] min-w-[20px] items-center justify-center rounded-full bg-discount px-[6px] text-[12px] leading-[16px] font-semibold text-white tabular-nums">
                            {{ $orderBadge }}
                        </span>
                    @endif
                </span>
                <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] {{ $navActive === 'orders' ? 'text-primary' : 'text-muted' }}">
                    Pesanan
                </span>
            </a>
        @endif

        @auth
            @php
                $roleName = auth()->user()->roleName();
                $mobileProfileRoute = match ($roleName) {
                    'seller' => route('seller.dashboard'),
                    'admin' => route('admin.reports'),
                    default => route('account.index'),
                };
                $mobileProfileLabel = match ($roleName) {
                    'seller' => 'Lapak',
                    'admin' => 'Admin',
                    default => 'Akun',
                };
            @endphp
            <a href="{{ $mobileProfileRoute }}"
               aria-current="{{ $navActive === 'account' ? 'page' : 'false' }}"
               class="flex min-h-[48px] flex-col items-center justify-center gap-[4px]">
                <img src="{{ asset('images/icons/nav-account.svg') }}"
                     alt=""
                     class="h-[24px] w-[24px] {{ $navActive === 'account' ? 'opacity-100' : 'opacity-75' }}">
                <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] {{ $navActive === 'account' ? 'text-primary' : 'text-muted' }}">
                    {{ $mobileProfileLabel }}
                </span>
            </a>
        @else
            <a href="{{ route('login') }}"
               class="flex min-h-[48px] flex-col items-center justify-center gap-[4px]">
                <img src="{{ asset('images/icons/nav-account.svg') }}"
                     alt=""
                     class="h-[24px] w-[24px] opacity-75">
                <span class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted">
                    Masuk
                </span>
            </a>
        @endauth
    </div>
</nav>

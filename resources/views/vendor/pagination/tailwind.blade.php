@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}">
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-[40px] items-center rounded-[10px] border border-border-organic bg-canvas px-4 py-2 text-[13px] font-semibold text-muted/60 cursor-not-allowed">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}"
                   rel="prev"
                   class="inline-flex min-h-[40px] items-center rounded-[10px] border border-border-organic bg-surface px-4 py-2 text-[13px] font-semibold text-ink transition hover:border-primary/40 hover:bg-soft-sage hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}"
                   rel="next"
                   class="inline-flex min-h-[40px] items-center rounded-[10px] border border-border-organic bg-surface px-4 py-2 text-[13px] font-semibold text-ink transition hover:border-primary/40 hover:bg-soft-sage hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span class="inline-flex min-h-[40px] items-center rounded-[10px] border border-border-organic bg-canvas px-4 py-2 text-[13px] font-semibold text-muted/60 cursor-not-allowed">
                    {!! __('pagination.next') !!}
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between sm:gap-3">
            <div>
                <p class="text-[13px] leading-[18px] text-muted tabular-nums">
                    {!! __('Showing') !!}
                    @if ($paginator->firstItem())
                        <span class="font-semibold text-ink">{{ $paginator->firstItem() }}</span>
                        {!! __('to') !!}
                        <span class="font-semibold text-ink">{{ $paginator->lastItem() }}</span>
                    @else
                        {{ $paginator->count() }}
                    @endif
                    {!! __('of') !!}
                    <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
                    {!! __('results') !!}
                </p>
            </div>

            <div>
                <span class="inline-flex rtl:flex-row-reverse overflow-hidden rounded-[10px] border border-border-organic bg-surface shadow-[0_1px_2px_rgba(28,36,30,0.04)]">
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                            <span class="inline-flex min-h-[38px] items-center bg-canvas px-2.5 py-2 text-[13px] font-medium text-muted/50 cursor-not-allowed" aria-hidden="true">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}"
                           rel="prev"
                           class="inline-flex min-h-[38px] items-center bg-surface px-2.5 py-2 text-[13px] font-medium text-ink transition hover:bg-soft-sage hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                           aria-label="{{ __('pagination.previous') }}">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true">
                                <span class="inline-flex min-h-[38px] items-center border-l border-border-organic bg-surface px-3.5 py-2 text-[13px] font-medium text-muted cursor-default">{{ $element }}</span>
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page">
                                        <span class="inline-flex min-h-[38px] items-center border-l border-border-organic bg-primary px-3.5 py-2 text-[13px] font-semibold text-surface tabular-nums cursor-default">{{ $page }}</span>
                                    </span>
                                @else
                                    <a href="{{ $url }}"
                                       class="inline-flex min-h-[38px] items-center border-l border-border-organic bg-surface px-3.5 py-2 text-[13px] font-medium text-ink tabular-nums transition hover:bg-soft-sage hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                       aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}"
                           rel="next"
                           class="inline-flex min-h-[38px] items-center border-l border-border-organic bg-surface px-2.5 py-2 text-[13px] font-medium text-ink transition hover:bg-soft-sage hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                           aria-label="{{ __('pagination.next') }}">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                            <span class="inline-flex min-h-[38px] items-center border-l border-border-organic bg-canvas px-2.5 py-2 text-[13px] font-medium text-muted/50 cursor-not-allowed" aria-hidden="true">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif

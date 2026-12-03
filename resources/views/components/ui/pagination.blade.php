@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] px-4 py-2 text-xs font-semibold text-[var(--color-ink-muted)] cursor-not-allowed">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="ui-btn-secondary px-4 py-2 text-xs">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            <span class="text-xs font-medium text-[var(--color-ink-muted)] tabular-nums-data">
                Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="ui-btn-secondary px-4 py-2 text-xs">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] px-4 py-2 text-xs font-semibold text-[var(--color-ink-muted)] cursor-not-allowed">
                    {!! __('pagination.next') !!}
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:flex-wrap sm:items-center sm:justify-between sm:gap-4">
            <p class="text-xs text-[var(--color-ink-muted)] tabular-nums-data">
                Showing
                @if ($paginator->firstItem())
                    <span class="font-semibold text-[var(--color-ink-primary)]">{{ $paginator->firstItem() }}</span>
                    to
                    <span class="font-semibold text-[var(--color-ink-primary)]">{{ $paginator->lastItem() }}</span>
                @else
                    <span class="font-semibold text-[var(--color-ink-primary)]">{{ $paginator->count() }}</span>
                @endif
                of
                <span class="font-semibold text-[var(--color-ink-primary)]">{{ $paginator->total() }}</span>
                results
            </p>

            <div class="flex flex-wrap items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Previous page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] px-2.5 text-xs font-medium text-[var(--color-ink-muted)] cursor-not-allowed">
                        <svg class="size-4" width="16" height="16" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface)] px-2.5 text-xs font-medium text-[var(--color-ink-primary)] hover:bg-[var(--color-surface-header)] transition-colors">
                        <svg class="size-4" width="16" height="16" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true" class="inline-flex min-h-11 min-w-9 items-center justify-center px-2 text-xs font-medium text-[var(--color-ink-muted)]">
                            {{ $element }}
                        </span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-accent-border)] bg-[var(--color-accent-soft)] px-3 text-xs font-bold text-[var(--color-accent-ink)] tabular-nums-data">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface)] px-3 text-xs font-semibold text-[var(--color-ink-secondary)] hover:bg-[var(--color-surface-header)] hover:text-[var(--color-ink-primary)] transition-colors tabular-nums-data">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface)] px-2.5 text-xs font-medium text-[var(--color-ink-primary)] hover:bg-[var(--color-surface-header)] transition-colors">
                        <svg class="size-4" width="16" height="16" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Next page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] px-2.5 text-xs font-medium text-[var(--color-ink-muted)] cursor-not-allowed">
                        <svg class="size-4" width="16" height="16" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif

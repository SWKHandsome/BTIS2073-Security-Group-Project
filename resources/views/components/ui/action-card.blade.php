@props([
    'href',
    'title',
    'description',
    'category' => null,
    'tone' => 'accent',
])

@php
    $iconWellClasses = match ($tone) {
        'royal' => 'border-[var(--color-royal-border)] bg-[var(--color-royal-soft)] text-[var(--color-royal-ink)]',
        'critical' => 'border-[var(--color-critical-border)] bg-[var(--color-critical-bg)] text-[var(--color-critical-ink)]',
        'success' => 'border-[var(--color-success-border)] bg-[var(--color-success-bg)] text-[var(--color-success-ink)]',
        'warning' => 'border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] text-[var(--color-warning-ink)]',
        default => 'border-[var(--color-accent-border)] bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]',
    };
@endphp

<a href="{{ $href }}" data-ui-card="action" {{ $attributes->merge(['class' => 'ui-card-interactive group flex min-h-11 flex-col justify-between p-5']) }}>
    <div>
        <div class="flex items-start justify-between gap-3">
            @isset($icon)
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl border {{ $iconWellClasses }}">
                    {{ $icon }}
                </span>
            @endisset

            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] text-[var(--color-ink-muted)] transition-colors group-hover:border-[var(--color-accent-border)] group-hover:text-[var(--color-accent-ink)]">
                <svg class="size-4 transition-transform group-hover:translate-x-0.5 motion-reduce:transform-none" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="m12 5 7 7-7 7" />
                </svg>
            </span>
        </div>

        @if ($category)
            <p class="mt-3.5 text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-ink)]">{{ $category }}</p>
        @endif

        <p class="{{ $category ? 'mt-1' : 'mt-3.5' }} text-sm font-bold text-[var(--color-ink-primary)] group-hover:text-[var(--color-accent-ink)] transition-colors">
            {{ $title }}
        </p>
        <p class="mt-1.5 text-xs leading-relaxed text-[var(--color-ink-muted)]">
            {{ $description }}
        </p>
    </div>
</a>

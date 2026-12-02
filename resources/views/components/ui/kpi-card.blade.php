@props([
    'label',
    'value',
    'valueId' => null,
    'caption' => null,
    'tone' => 'accent',
    'href' => null,
    'linkLabel' => null,
])

@php
    $barStyle = match ($tone) {
        'critical' => 'background-color: var(--color-critical-bar);',
        'warning' => 'background-color: var(--color-warning-bar);',
        'success' => 'background-color: var(--color-success-bar);',
        'neutral' => 'background-color: var(--color-neutral-bar);',
        default => 'background-color: var(--color-accent);',
    };

    $labelColor = match ($tone) {
        'critical' => 'text-[var(--color-critical-ink)]',
        'warning' => 'text-[var(--color-warning-ink)]',
        'success' => 'text-[var(--color-success-ink)]',
        'neutral' => 'text-[var(--color-ink-muted)]',
        default => 'text-[var(--color-accent-ink)]',
    };

    $iconWellClasses = match ($tone) {
        'critical' => 'border-[var(--color-critical-border)] bg-[var(--color-critical-bg)] text-[var(--color-critical-ink)]',
        'warning' => 'border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] text-[var(--color-warning-ink)]',
        'success' => 'border-[var(--color-success-border)] bg-[var(--color-success-bg)] text-[var(--color-success-ink)]',
        'neutral' => 'border-[var(--color-neutral-border)] bg-[var(--color-neutral-bg)] text-[var(--color-neutral-ink)]',
        default => 'border-[var(--color-accent-border)] bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]',
    };
@endphp

<div data-ui-card="kpi" {{ $attributes->merge(['class' => 'ui-card relative flex flex-col justify-between overflow-hidden']) }}>
    <div class="h-[3px] w-full shrink-0" style="{{ $barStyle }}" aria-hidden="true"></div>

    <div class="p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider {{ $labelColor }}">{{ $label }}</p>
                <p
                    @if ($valueId) id="{{ $valueId }}" @endif
                    class="mt-2.5 text-3xl font-bold tracking-tight text-[var(--color-ink-primary)] tabular-nums-data"
                >{{ $value }}</p>
            </div>

            @isset($icon)
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl border {{ $iconWellClasses }}">
                    {{ $icon }}
                </span>
            @endisset
        </div>

        @if ($caption)
            <p class="mt-2 text-xs text-[var(--color-ink-muted)]">{{ $caption }}</p>
        @endif
    </div>

    @if ($href && $linkLabel)
        <div class="border-t border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] px-5 py-2.5">
            <a href="{{ $href }}" class="group inline-flex min-h-11 w-full items-center justify-between gap-2 text-xs font-semibold text-[var(--color-accent-ink)] hover:underline">
                <span>{{ $linkLabel }}</span>
                <svg class="size-4 shrink-0 transition-transform group-hover:translate-x-0.5 motion-reduce:transform-none" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="m12 5 7 7-7 7" />
                </svg>
            </a>
        </div>
    @endif
</div>

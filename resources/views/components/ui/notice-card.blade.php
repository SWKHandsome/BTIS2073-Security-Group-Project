@props([
    'title',
    'badge' => null,
    'badgeTone' => 'info',
    'author' => null,
    'timestamp' => null,
    'tone' => 'accent',
    'headingTag' => 'h2',
])

@php
    $stripeStyle = match ($tone) {
        'critical' => 'background-color: var(--color-critical-bar);',
        'warning' => 'background-color: var(--color-warning-bar);',
        'success' => 'background-color: var(--color-success-bar);',
        default => 'background-color: var(--color-accent);',
    };

    $tag = in_array($headingTag, ['h2', 'h3'], true) ? $headingTag : 'h2';

    $formattedTimestamp = $timestamp instanceof \Carbon\CarbonInterface
        ? \App\Support\DisplayTime::format($timestamp)
        : $timestamp;
@endphp

<article data-ui-card="notice" {{ $attributes->merge(['class' => 'ui-card relative overflow-hidden p-5 pl-6 sm:p-6 sm:pl-7']) }}>
    <div class="absolute inset-y-0 left-0 w-1" style="{{ $stripeStyle }}" aria-hidden="true"></div>

    <div class="flex flex-wrap items-start justify-between gap-2.5">
        <{{ $tag }} class="text-base sm:text-lg font-bold text-[var(--color-ink-primary)]">
            {{ $title }}
        </{{ $tag }}>

        @if ($badge)
            <x-ui.badge :tone="$badgeTone">{{ $badge }}</x-ui.badge>
        @endif
    </div>

    <div class="mt-3 text-sm leading-relaxed text-[var(--color-ink-secondary)] max-w-prose">
        {{ $slot }}
    </div>

    @if ($author || $timestamp)
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-[var(--color-border-subtle)] pt-3 text-xs text-[var(--color-ink-muted)]">
            @if ($author)
                <span>Posted by <span class="font-semibold text-[var(--color-ink-secondary)]">{{ $author }}</span></span>
            @endif
            @if ($formattedTimestamp)
                <span class="font-mono tabular-nums-data">{{ $formattedTimestamp }}</span>
            @endif
        </div>
    @endif

    @isset($footer)
        <div class="mt-4 border-t border-[var(--color-border-subtle)] pt-4">
            {{ $footer }}
        </div>
    @endisset
</article>

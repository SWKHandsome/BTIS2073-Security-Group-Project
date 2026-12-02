@props([
    'title' => null,
    'subtitle' => null,
    'tone' => 'default',
    'padding' => 'normal',
    'headingTag' => 'h2',
    'ariaLabel' => null,
])

@php
    $cardToneClasses = match ($tone) {
        'warning' => 'border-[var(--color-warning-border)]',
        'critical' => 'border-[var(--color-critical-border)]',
        'accent' => 'border-[var(--color-accent-border)]',
        default => '',
    };

    $headerToneClasses = match ($tone) {
        'warning' => 'bg-[var(--color-warning-bg)] border-b border-[var(--color-warning-border)]',
        'critical' => 'bg-[var(--color-critical-bg)] border-b border-[var(--color-critical-border)]',
        default => 'ui-card-header',
    };

    $iconToneClasses = match ($tone) {
        'warning' => 'border-[var(--color-warning-border)] bg-[var(--color-surface)] text-[var(--color-warning-ink)]',
        'critical' => 'border-[var(--color-critical-border)] bg-[var(--color-surface)] text-[var(--color-critical-ink)]',
        default => 'border-[var(--color-accent-border)] bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]',
    };

    $bodyPaddingClass = $padding === 'none' ? '' : 'p-5 sm:p-6';
    $tag = in_array($headingTag, ['h1', 'h2', 'h3'], true) ? $headingTag : 'h2';
    $titleSizeClass = $tag === 'h1' ? 'text-xl sm:text-2xl font-bold tracking-tight' : 'text-base sm:text-lg font-bold';
@endphp

<section
    data-ui-card="section"
    @if ($ariaLabel) aria-label="{{ $ariaLabel }}" @endif
    {{ $attributes->merge(['class' => "ui-card overflow-hidden {$cardToneClasses}"]) }}
>
    @if ($title || isset($badge) || isset($headerActions))
        <div class="{{ $headerToneClasses }} px-5 py-4 sm:px-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex min-w-0 items-start gap-3">
                    @isset($icon)
                        <span class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl border {{ $iconToneClasses }}">
                            {{ $icon }}
                        </span>
                    @endisset

                    <div class="min-w-0">
                        @if ($title)
                            <{{ $tag }} class="{{ $titleSizeClass }} text-[var(--color-ink-primary)]">
                                {{ $title }}
                            </{{ $tag }}>
                        @endif

                        @if ($subtitle)
                            <p class="mt-0.5 text-xs leading-relaxed text-[var(--color-ink-muted)]">{{ $subtitle }}</p>
                        @endif
                    </div>
                </div>

                @if (isset($badge) || isset($headerActions))
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @isset($badge)
                            {{ $badge }}
                        @endisset
                        @isset($headerActions)
                            {{ $headerActions }}
                        @endisset
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="{{ $bodyPaddingClass }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] px-5 py-4 sm:px-6">
            {{ $footer }}
        </div>
    @endisset
</section>

@props([
    'message' => 'No records available.',
    'title' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-[var(--radius-card)] border border-dashed border-[var(--color-border-strong)] bg-[var(--color-surface)] p-8 text-center']) }}>
    @isset($icon)
        <div class="mx-auto mb-3 flex size-10 items-center justify-center rounded-xl border border-[var(--color-border-subtle)] bg-[var(--color-surface-header)] text-[var(--color-ink-muted)]">
            {{ $icon }}
        </div>
    @endisset

    @if ($title)
        <p class="text-sm font-semibold text-[var(--color-ink-primary)]">{{ $title }}</p>
    @endif

    <p class="{{ $title ? 'mt-1' : '' }} text-sm text-[var(--color-ink-muted)]">{{ $message }}</p>

    @if (trim($slot) !== '')
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>

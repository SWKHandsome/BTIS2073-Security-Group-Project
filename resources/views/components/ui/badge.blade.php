@props([
    'tone' => 'neutral',
])

@php
    $toneClass = match ($tone) {
        'info' => 'ui-badge--info',
        'accent' => 'ui-badge--accent',
        'success' => 'ui-badge--success',
        'warning' => 'ui-badge--warning',
        'critical' => 'ui-badge--critical',
        default => 'ui-badge--neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => "ui-badge {$toneClass}"]) }}>
    {{ $slot }}
</span>

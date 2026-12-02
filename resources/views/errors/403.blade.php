@extends(auth()->check() && session('2fa_verified') === true ? 'layouts.app' : 'layouts.guest')

@section('title', '403 Forbidden')
@section('container-width', 'max-w-lg')

@section('content')
    <x-ui.section-card
        tone="critical"
        heading-tag="h1"
        aria-label="Access Denied"
        title="403 — Access Denied"
        subtitle="Authorization Policy Enforcement"
        class="mx-auto max-w-lg"
    >
        <x-slot:icon>
            <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                <path d="m14.5 9.5-5 5" />
                <path d="m9.5 9.5 5 5" />
            </svg>
        </x-slot:icon>

        <x-slot:badge>
            <x-ui.badge tone="critical">HTTP 403 &bull; Security Audit Logged</x-ui.badge>
        </x-slot:badge>

        <p class="text-sm leading-relaxed text-[var(--color-ink-secondary)]">
            You do not have permission to access this resource. This unauthorized access attempt has been recorded in the campus security audit log.
        </p>

        <x-slot:footer>
            @auth
                <a href="{{ route('dashboard') }}" class="ui-btn-navy">
                    Return to Dashboard
                </a>
            @else
                <a href="{{ route('login') }}" class="ui-btn-navy">
                    Return to Sign In
                </a>
            @endauth
        </x-slot:footer>
    </x-ui.section-card>
@endsection

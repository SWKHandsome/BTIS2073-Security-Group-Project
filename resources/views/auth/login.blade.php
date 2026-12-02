@extends('layouts.guest')

@section('title', 'Sign In')
@section('container-width', 'max-w-lg')

@section('content')
    <x-ui.section-card
        heading-tag="h1"
        aria-label="Campus Sign In"
        title="Secure Campus SSO &amp; Student Portal"
        subtitle="Sign in with your Institutional ID (e.g., S26001, LEC001, ADMIN001) or campus email."
    >
        <x-slot:icon>
            <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                <path d="m9 12 2 2 4-4" />
            </svg>
        </x-slot:icon>

        <x-slot:badge>
            <x-ui.badge tone="accent">Institutional SSO</x-ui.badge>
        </x-slot:badge>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="identifier" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                    User Code or Campus Email <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                </label>
                <input
                    id="identifier"
                    name="identifier"
                    type="text"
                    value="{{ old('identifier') }}"
                    required
                    autocomplete="username"
                    placeholder="e.g. S26001 or s26001@edu.my"
                    class="ui-input mt-1.5 text-base"
                >
                @error('identifier')
                    <p class="mt-1.5 text-xs font-medium text-[var(--color-critical-ink)]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-center justify-between gap-2">
                    <label for="password" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Password <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <button
                        type="button"
                        data-password-toggle="password"
                        aria-pressed="false"
                        aria-label="Show password"
                        class="inline-flex min-h-11 items-center gap-1 rounded-md px-2 text-xs font-semibold text-[var(--color-accent-ink)] hover:bg-[var(--color-accent-soft)] cursor-pointer transition-colors"
                    >
                        <span data-password-toggle-label>Show</span>
                    </button>
                </div>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="ui-input mt-1.5 text-base"
                >
                @error('password')
                    <p class="mt-1.5 text-xs font-medium text-[var(--color-critical-ink)]">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="ui-btn-primary w-full">
                <span>Continue to 2FA Verification</span>
                <svg class="size-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="m12 5 7 7-7 7" />
                </svg>
            </button>
        </form>

        <x-slot:footer>
            <p class="text-sm text-[var(--color-ink-secondary)]">
                New pre-provisioned user?
                <a href="{{ route('activate.show') }}" class="font-semibold text-[var(--color-accent-ink)] underline underline-offset-4 hover:opacity-80">
                    Activate your campus account
                </a>.
            </p>
        </x-slot:footer>
    </x-ui.section-card>
@endsection

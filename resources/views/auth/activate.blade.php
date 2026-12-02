@extends('layouts.guest')

@section('title', 'Activate Campus Account')
@section('container-width', 'max-w-2xl')

@section('content')
    <x-ui.section-card
        heading-tag="h1"
        aria-label="Campus Account Activation"
        title="Campus Account Activation"
        subtitle="Activate your pre-provisioned student or staff account and set your Argon2id password."
    >
        <x-slot:icon>
            <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4" />
                <path d="m21 2-9.6 9.6" />
                <circle cx="7.5" cy="15.5" r="5.5" />
            </svg>
        </x-slot:icon>

        <x-slot:badge>
            <x-ui.badge tone="warning">One-Time Activation</x-ui.badge>
        </x-slot:badge>

        <x-slot:headerActions>
            <a href="{{ route('login', $boundUser ? ['switch' => 1] : []) }}" class="ui-btn-secondary px-3.5 text-xs">
                {{ $boundUser ? 'Switch Account' : 'Back to Sign In' }}
            </a>
        </x-slot:headerActions>

        <form method="POST" action="{{ route('activate.store') }}" class="space-y-5">
            @csrf

            @if ($boundUser)
                <div class="rounded-xl border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] p-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-ink-muted)]">Bound Account Identity</p>
                        <x-ui.badge tone="neutral">
                            <svg class="size-3" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                            </svg>
                            Locked
                        </x-ui.badge>
                    </div>
                    <dl class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-[var(--color-ink-muted)]">User Code</dt>
                            <dd class="mt-1 rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface)] px-3.5 py-2.5 font-mono text-sm font-bold text-[var(--color-ink-primary)]">{{ $boundUser->user_code }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-[var(--color-ink-muted)]">Campus Email</dt>
                            <dd class="mt-1 rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface)] px-3.5 py-2.5 font-mono text-sm font-semibold text-[var(--color-ink-secondary)] break-all">{{ $boundUser->email }}</dd>
                        </div>
                    </dl>
                    <p class="mt-2.5 text-xs text-[var(--color-ink-muted)]">Automatically bound to your account and cannot be modified during activation.</p>
                </div>
            @else
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="user_code" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                            User Code <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="user_code"
                            name="user_code"
                            type="text"
                            value="{{ old('user_code') }}"
                            required
                            autocomplete="username"
                            placeholder="e.g. S26004"
                            class="ui-input mt-1.5 font-mono text-base placeholder:font-sans"
                        >
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                            Campus Email <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            placeholder="e.g. s26004@edu.my"
                            class="ui-input mt-1.5 text-base"
                        >
                    </div>
                </div>
            @endif

            <div>
                <label for="activation_code" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                    Activation Code <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                </label>
                <input
                    id="activation_code"
                    name="activation_code"
                    type="text"
                    required
                    placeholder="e.g. ACT-26004"
                    class="ui-input mt-1.5 font-mono text-base placeholder:font-sans"
                >
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Provided by Campus Administration during provisioning; invalidated immediately after activation.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="id_number" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        IC / Passport Number <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="id_number"
                        name="id_number"
                        type="text"
                        value="{{ old('id_number') }}"
                        required
                        placeholder="e.g. 040101-14-5678"
                        class="ui-input mt-1.5 font-mono text-base placeholder:font-sans"
                    >
                    <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Encrypted at rest with AES-256-GCM.</p>
                </div>

                <div>
                    <label for="phone" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Phone Number <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="phone"
                        name="phone"
                        type="text"
                        value="{{ old('phone') }}"
                        required
                        autocomplete="tel"
                        placeholder="e.g. 019-8765432"
                        class="ui-input mt-1.5 font-mono text-base placeholder:font-sans"
                    >
                </div>
            </div>

            <div class="rounded-xl border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] p-4 space-y-4">
                <p class="text-xs font-medium text-[var(--color-ink-secondary)]">
                    Password policy: minimum 10 characters with uppercase, lowercase, a digit, and a special character (must not include your user code or email name).
                </p>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                                Password <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                            </label>
                            <button type="button" data-password-toggle="password" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-[var(--color-accent-ink)] hover:bg-[var(--color-accent-soft)] cursor-pointer transition-colors">
                                <span data-password-toggle-label>Show</span>
                            </button>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="ui-input mt-1.5 text-base"
                        >
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password_confirmation" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                                Confirm Password <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                            </label>
                            <button type="button" data-password-toggle="password_confirmation" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-[var(--color-accent-ink)] hover:bg-[var(--color-accent-soft)] cursor-pointer transition-colors">
                                <span data-password-toggle-label>Show</span>
                            </button>
                        </div>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="ui-input mt-1.5 text-base"
                        >
                    </div>
                </div>
            </div>

            <button type="submit" class="ui-btn-primary w-full">
                Activate Account
            </button>
        </form>
    </x-ui.section-card>
@endsection

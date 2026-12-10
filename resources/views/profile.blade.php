@extends('layouts.app')

@section('title', 'My Profile & Security')
@section('heading', 'My Profile & Security Settings')
@section('subheading', 'View masked AES-256-GCM encrypted PII, update contact details, and manage your Argon2id password.')

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <x-ui.section-card
                aria-label="Personal Details"
                title="Identity & Encrypted PII"
                subtitle="Sensitive fields remain masked until explicitly revealed."
                class="flex h-full flex-col justify-between"
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                </x-slot:icon>

                <x-slot:badge>
                    <x-ui.badge tone="success">AES-256-GCM</x-ui.badge>
                </x-slot:badge>

                <dl class="divide-y divide-[var(--color-border-subtle)] text-sm">
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[var(--color-ink-muted)]">Full Name</dt>
                        <dd class="font-semibold text-[var(--color-ink-primary)] text-right">{{ $user->name }}</dd>
                    </div>

                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[var(--color-ink-muted)]">User Code</dt>
                        <dd class="font-mono font-semibold text-[var(--color-ink-primary)]">{{ $user->user_code }}</dd>
                    </div>

                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[var(--color-ink-muted)]">Campus Email</dt>
                        <dd class="font-mono text-[var(--color-ink-secondary)] break-all text-right">{{ $user->email }}</dd>
                    </div>

                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[var(--color-ink-muted)]">Role</dt>
                        <dd class="font-semibold text-[var(--color-ink-primary)]">{{ ucfirst($user->role) }}</dd>
                    </div>

                    @if ($user->programme)
                        <div class="py-3 flex justify-between gap-4">
                            <dt class="font-medium text-[var(--color-ink-muted)]">Programme</dt>
                            <dd class="font-semibold text-[var(--color-ink-primary)]">{{ $user->programme }}</dd>
                        </div>
                    @endif

                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[var(--color-ink-muted)]">IC / Passport Number</dt>
                        <dd class="font-mono font-semibold text-[var(--color-ink-primary)]">{{ $revealedIdNumber ?? $maskedIdNumber }}</dd>
                    </div>

                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[var(--color-ink-muted)]">Phone Number</dt>
                        <dd class="font-mono font-semibold text-[var(--color-ink-primary)]">{{ $revealedPhone ?? $maskedPhone }}</dd>
                    </div>
                </dl>

                <x-slot:footer>
                    @if ($revealedIdNumber === null && $revealedPhone === null)
                        <form method="POST" action="{{ route('profile.reveal') }}" class="space-y-3">
                            @csrf
                            <div>
                                <div class="flex items-center justify-between">
                                    <label for="reveal_current_password" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                                        Current Password <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                                    </label>
                                    <button type="button" data-password-toggle="reveal_current_password" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-[var(--color-accent-ink)] hover:bg-[var(--color-accent-soft)] cursor-pointer transition-colors">
                                        <span data-password-toggle-label>Show</span>
                                    </button>
                                </div>
                                <input
                                    id="reveal_current_password"
                                    name="current_password"
                                    type="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter password to reveal PII"
                                    class="ui-input mt-1.5 h-11 text-base"
                                >
                            </div>
                            <button type="submit" class="ui-btn-navy w-full">
                                <svg class="size-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <span>Reveal Full PII</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('profile.show') }}" class="ui-btn-secondary w-full">
                            Mask PII Again
                        </a>
                    @endif
                </x-slot:footer>
            </x-ui.section-card>
        </div>

        <div class="lg:col-span-7 space-y-6">
            <x-ui.section-card
                aria-label="Update Phone Number"
                title="Update Phone Number"
                subtitle="Re-encrypts your phone number with a fresh random IV after verifying your current password."
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                    </svg>
                </x-slot:icon>

                <x-slot:badge>
                    <x-ui.badge tone="info">Fresh Random IV</x-ui.badge>
                </x-slot:badge>

                <form method="POST" action="{{ route('profile.phone.update') }}" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:items-end">
                        <div>
                            <div class="flex min-h-11 items-center">
                                <label for="phone" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                                    New Phone Number <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                                </label>
                            </div>
                            <input
                                id="phone"
                                name="phone"
                                type="text"
                                value="{{ old('phone') }}"
                                required
                                autocomplete="tel"
                                placeholder="e.g. 019-1122334"
                                class="ui-input mt-1.5 h-11 font-mono text-base placeholder:font-sans"
                            >
                        </div>

                        <div>
                            <div class="flex min-h-11 items-center justify-between">
                                <label for="phone_current_password" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                                    Current Password <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                                </label>
                                <button type="button" data-password-toggle="phone_current_password" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-[var(--color-accent-ink)] hover:bg-[var(--color-accent-soft)] cursor-pointer transition-colors">
                                    <span data-password-toggle-label>Show</span>
                                </button>
                            </div>
                            <input
                                id="phone_current_password"
                                name="current_password"
                                type="password"
                                required
                                autocomplete="current-password"
                                class="ui-input mt-1.5 h-11 text-base"
                            >
                        </div>
                    </div>

                    <button type="submit" class="ui-btn-primary px-5">
                        Update Phone Number
                    </button>
                </form>
            </x-ui.section-card>

            <x-ui.section-card
                aria-label="Change Password"
                title="Change Password"
                subtitle="Passwords must be at least 10 characters and include uppercase, lowercase, a digit, and a special character. Updating invalidates all other active device sessions."
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4" />
                        <path d="m21 2-9.6 9.6" />
                        <circle cx="7.5" cy="15.5" r="5.5" />
                    </svg>
                </x-slot:icon>

                <x-slot:badge>
                    <x-ui.badge tone="accent">Argon2id</x-ui.badge>
                </x-slot:badge>

                <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
                    @csrf

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password_current_password" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                                Current Password <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                            </label>
                            <button type="button" data-password-toggle="password_current_password" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-[var(--color-accent-ink)] hover:bg-[var(--color-accent-soft)] cursor-pointer transition-colors">
                                <span data-password-toggle-label>Show</span>
                            </button>
                        </div>
                        <input
                            id="password_current_password"
                            name="current_password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="ui-input mt-1.5 text-base"
                        >
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <div class="flex items-center justify-between">
                                <label for="password" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                                    New Password <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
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
                                    Confirm New Password <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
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

                    <button type="submit" class="ui-btn-primary px-5">
                        Change Password
                    </button>
                </form>
            </x-ui.section-card>
        </div>
    </div>
@endsection

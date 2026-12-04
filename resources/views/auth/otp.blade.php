@extends('layouts.guest')

@section('title', 'Two-Factor Verification')
@section('container-width', 'max-w-lg')

@section('header-actions')
    <div class="relative" data-mock-inbox-container>
        <button
            type="button"
            data-mock-inbox-toggle
            aria-expanded="false"
            aria-controls="mock-inbox-popover"
            aria-label="Toggle Mock Campus Email Inbox"
            title="Open Mock Campus Email Inbox"
            class="relative inline-flex size-11 items-center justify-center rounded-lg border border-slate-700 bg-slate-800/90 text-slate-100 hover:bg-slate-700 transition-colors cursor-pointer"
        >
            <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect width="20" height="16" x="2" y="4" rx="2" />
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
            </svg>
            @if ($emails->isNotEmpty())
                <span
                    data-mock-inbox-dot
                    data-latest-email-id="{{ $emails->first()?->id }}"
                    aria-hidden="true"
                    class="absolute -right-0.5 -top-0.5 size-2.5 rounded-full bg-red-600 ring-2 ring-slate-900"
                ></span>
            @endif
        </button>

        <section
            id="mock-inbox-popover"
            aria-label="Mock Campus Email Inbox"
            class="ui-popover hidden absolute right-0 top-full z-50 mt-2 w-[min(24rem,calc(100vw-2rem))] p-4 text-[var(--color-ink-primary)]"
        >
            <div class="flex items-start justify-between gap-3 border-b border-[var(--color-border-subtle)] pb-3">
                <div>
                    <h2 class="text-sm font-bold text-[var(--color-ink-primary)]">Mock Campus Email Inbox</h2>
                    <p class="mt-0.5 text-xs text-[var(--color-ink-muted)]">Scoped to your pending verification session.</p>
                </div>
                <a
                    href="{{ route('mock-inbox.index') }}"
                    class="inline-flex min-h-11 shrink-0 items-center rounded-lg border border-[var(--color-accent-border)] bg-[var(--color-accent-soft)] px-2.5 py-1.5 text-xs font-semibold text-[var(--color-accent-ink)] hover:opacity-90 transition-opacity"
                >
                    Full Inbox
                </a>
            </div>

            <div class="mt-3 max-h-[60vh] space-y-3 overflow-y-auto pr-1">
                @forelse ($emails as $email)
                    <article class="rounded-xl border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] p-3.5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <h3 class="text-xs font-bold text-[var(--color-ink-primary)]">{{ $email->subject }}</h3>
                            <x-ui.badge tone="accent" class="font-mono text-[10px]">OTP Mail</x-ui.badge>
                        </div>
                        <p class="mt-1 text-[11px] text-[var(--color-ink-muted)]">
                            To: <span class="font-mono text-[var(--color-ink-secondary)]">{{ $email->recipient_email }}</span> &bull; {{ \App\Support\DisplayTime::format($email->created_at) }}
                        </p>
                        <pre class="mt-2.5 overflow-x-auto whitespace-pre-wrap rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface)] p-2.5 font-mono text-xs leading-relaxed text-[var(--color-ink-secondary)]">{{ $email->body }}</pre>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-[var(--color-border-strong)] bg-[var(--color-surface-subtle)] p-4 text-center text-xs text-[var(--color-ink-muted)]">
                        No verification emails found for this session.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection

@section('content')
    <x-ui.section-card
        heading-tag="h1"
        aria-label="2FA Verification Form"
        title="Two-Factor Authentication (2FA)"
        subtitle="Use the mail icon in the top-right header to inspect your Mock Campus Inbox."
    >
        <x-slot:icon>
            <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
            </svg>
        </x-slot:icon>

        <x-slot:badge>
            <x-ui.badge tone="success">Step 2 of 2: Email OTP</x-ui.badge>
        </x-slot:badge>

        <p class="mb-5 text-sm text-[var(--color-ink-secondary)]">
            Enter the 6-digit verification code sent to <strong class="font-semibold text-[var(--color-ink-primary)]">{{ $user->email }}</strong>.
        </p>

        <form method="POST" action="{{ route('otp.verify') }}" class="space-y-5">
            @csrf

            <div>
                <label for="otp" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                    6-Digit Verification Code <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                </label>
                <input
                    id="otp"
                    name="otp"
                    type="text"
                    inputmode="numeric"
                    maxlength="6"
                    required
                    autocomplete="one-time-code"
                    placeholder="000000"
                    class="ui-input mt-1.5 min-h-12 px-4 py-2.5 text-center font-mono text-2xl font-bold tracking-[0.35em] placeholder:tracking-normal placeholder:font-normal tabular-nums-data"
                >
                <p class="mt-1.5 text-xs text-[var(--color-ink-muted)]">Codes expire after 5 minutes and allow up to 5 attempts.</p>
            </div>

            <button type="submit" class="ui-btn-primary w-full">
                Verify &amp; Sign In
            </button>
        </form>

        <x-slot:footer>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form method="POST" action="{{ route('otp.resend') }}">
                    @csrf
                    <button type="submit" class="ui-btn-secondary">
                        Resend Verification Code
                    </button>
                </form>

                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center px-2 text-xs font-semibold text-[var(--color-ink-muted)] hover:text-[var(--color-ink-primary)] underline underline-offset-4">
                    Switch Account
                </a>
            </div>
        </x-slot:footer>
    </x-ui.section-card>
@endsection

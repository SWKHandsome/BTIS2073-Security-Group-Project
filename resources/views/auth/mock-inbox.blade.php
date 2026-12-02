@extends('layouts.guest')

@section('title', 'Mock Campus Inbox')
@section('container-width', 'max-w-3xl')

@section('content')
    <x-ui.section-card
        heading-tag="h1"
        aria-label="Mock Campus Email Inbox"
        title="Mock Campus Email Inbox"
        subtitle="Messages shown here are strictly scoped to your current verification or authenticated session."
    >
        <x-slot:icon>
            <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect width="20" height="16" x="2" y="4" rx="2" />
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
            </svg>
        </x-slot:icon>

        <x-slot:badge>
            <x-ui.badge tone="accent">Session-Isolated Demo Mailbox</x-ui.badge>
        </x-slot:badge>

        <x-slot:headerActions>
            @if (session('pending_2fa_user_id'))
                <a href="{{ route('otp.show') }}" class="ui-btn-primary">
                    Return to 2FA Verification
                </a>
            @elseif (auth()->check())
                <a href="{{ route('dashboard') }}" class="ui-btn-primary">
                    Return to Dashboard
                </a>
            @endif
        </x-slot:headerActions>

        <div class="space-y-4">
            @forelse ($emails as $email)
                <x-ui.notice-card
                    :title="$email->subject"
                    badge="OTP Mail"
                    badge-tone="accent"
                    :author="'To: ' . $email->recipient_email"
                    :timestamp="$email->created_at"
                >
                    <pre class="overflow-x-auto whitespace-pre-wrap rounded-lg border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] p-4 font-mono text-sm leading-relaxed text-[var(--color-ink-secondary)]">{{ $email->body }}</pre>
                </x-ui.notice-card>
            @empty
                <x-ui.empty-state message="No messages available in your inbox." />
            @endforelse
        </div>
    </x-ui.section-card>
@endsection

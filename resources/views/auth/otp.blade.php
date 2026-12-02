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
                <span class="absolute -right-1.5 -top-1.5 inline-flex min-w-5 h-5 items-center justify-center rounded-full bg-sky-600 px-1 text-[11px] font-bold text-white ring-2 ring-slate-900 tabular-nums-data">
                    {{ $emails->count() }}
                </span>
            @endif
        </button>

        <section
            id="mock-inbox-popover"
            aria-label="Mock Campus Email Inbox"
            class="hidden absolute right-0 top-full z-50 mt-2 w-[min(24rem,calc(100vw-2rem))] rounded-2xl border border-slate-200 bg-white p-4 text-slate-900 shadow-xl ring-1 ring-slate-900/5"
        >
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 pb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Mock Campus Email Inbox</h2>
                    <p class="mt-0.5 text-xs text-slate-600">Scoped to your pending verification session.</p>
                </div>
                <a
                    href="{{ route('mock-inbox.index') }}"
                    class="inline-flex min-h-11 shrink-0 items-center rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-900 hover:bg-sky-100 transition-colors"
                >
                    Full Inbox
                </a>
            </div>

            <div class="mt-3 max-h-[60vh] space-y-3 overflow-y-auto pr-1">
                @forelse ($emails as $email)
                    <article class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <h3 class="text-xs font-bold text-slate-900">{{ $email->subject }}</h3>
                            <span class="rounded-full border border-sky-200 bg-white px-2 py-0.5 font-mono text-[10px] font-medium text-sky-900">OTP Mail</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-600">
                            To: <span class="font-mono text-slate-800">{{ $email->recipient_email }}</span> &bull; {{ $email->created_at }}
                        </p>
                        <pre class="mt-2.5 overflow-x-auto whitespace-pre-wrap rounded-lg border border-slate-200 bg-white p-2.5 font-mono text-xs leading-relaxed text-slate-800">{{ $email->body }}</pre>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-xs text-slate-600">
                        No verification emails found for this session.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection

@section('content')
    <section aria-label="2FA Verification Form" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-900">
            <svg class="size-3.5 text-emerald-700" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
            </svg>
            Step 2 of 2: Email OTP Verification
        </span>

        <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">Two-Factor Authentication (2FA)</h1>
        <p class="mt-1.5 text-sm text-slate-600">
            Enter the 6-digit verification code sent to <strong class="font-semibold text-slate-900">{{ $user->email }}</strong>. Use the mail icon in the top-right header to view your Mock Campus Inbox.
        </p>

        <form method="POST" action="{{ route('otp.verify') }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="otp" class="block text-sm font-semibold text-slate-800">
                    6-Digit Verification Code <span class="text-red-700" aria-hidden="true">*</span>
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
                    class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-center font-mono text-2xl font-bold tracking-[0.35em] text-slate-900 placeholder:tracking-normal placeholder:font-normal placeholder:text-slate-300 shadow-2xs tabular-nums-data focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
                <p class="mt-1.5 text-xs text-slate-600">Codes expire after 5 minutes and allow up to 5 attempts.</p>
            </div>

            <button
                type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-sky-800 transition-colors cursor-pointer"
            >
                Verify &amp; Sign In
            </button>
        </form>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
            <form method="POST" action="{{ route('otp.resend') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer"
                >
                    Resend Verification Code
                </button>
            </form>

            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center px-2 text-xs font-semibold text-slate-600 hover:text-slate-900 underline underline-offset-4">
                Switch Account
            </a>
        </div>
    </section>
@endsection

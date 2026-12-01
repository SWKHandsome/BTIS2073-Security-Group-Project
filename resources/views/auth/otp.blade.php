@extends('layouts.guest')

@section('title', 'Two-Factor Verification')
@section('container-width', 'max-w-5xl')

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <section aria-label="2FA Verification Form" class="lg:col-span-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-900">
                <svg class="size-3.5 text-emerald-700" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                Step 2 of 2: Email OTP Verification
            </span>

            <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">Two-Factor Authentication (2FA)</h1>
            <p class="mt-1.5 text-sm text-slate-600">
                Enter the 6-digit verification code sent to <strong class="font-semibold text-slate-900">{{ $user->email }}</strong>.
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

        <section aria-label="Mock Campus Email Inbox" class="lg:col-span-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 flex flex-col">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Mock Campus Email Inbox</h2>
                    <p class="text-xs text-slate-600">Strictly scoped to your pending verification session.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        data-inbox-toggle
                        aria-expanded="true"
                        aria-controls="mock-inbox-panel"
                        class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer"
                    >
                        <span data-inbox-toggle-label>Hide Campus Inbox</span>
                    </button>
                    <a
                        href="{{ route('mock-inbox.index') }}"
                        class="inline-flex min-h-11 items-center rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-900 hover:bg-sky-100 transition-colors"
                    >
                        Open Full Mock Inbox
                    </a>
                </div>
            </div>

            <div id="mock-inbox-panel" class="mt-4 space-y-3 flex-1">
                @forelse ($emails as $email)
                    <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-900">{{ $email->subject }}</h3>
                            <span class="rounded-full border border-sky-200 bg-white px-2 py-0.5 font-mono text-[11px] font-medium text-sky-900">OTP Mail</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600">
                            To: <span class="font-mono text-slate-800">{{ $email->recipient_email }}</span> &bull; Sent: {{ $email->created_at }}
                        </p>
                        <pre class="mt-3 overflow-x-auto whitespace-pre-wrap rounded-lg border border-slate-200 bg-white p-3 font-mono text-xs leading-relaxed text-slate-800">{{ $email->body }}</pre>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-600">
                        No verification emails found for this session.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection

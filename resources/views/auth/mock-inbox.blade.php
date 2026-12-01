@extends('layouts.guest')

@section('title', 'Mock Campus Inbox')
@section('container-width', 'max-w-3xl')

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-900">
                    Session-Isolated Demo Mailbox
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">Mock Campus Email Inbox</h1>
                <p class="mt-1 text-sm text-slate-600">Messages shown here are strictly scoped to your current verification or authenticated session.</p>
            </div>

            @if (session('pending_2fa_user_id'))
                <a href="{{ route('otp.show') }}" class="inline-flex min-h-11 items-center rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 transition-colors">
                    Return to 2FA Verification
                </a>
            @elseif (auth()->check())
                <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 transition-colors">
                    Return to Dashboard
                </a>
            @endif
        </div>

        <div class="mt-6 space-y-4">
            @forelse ($emails as $email)
                <article class="rounded-xl border border-slate-200 bg-slate-50 p-5">
                    <h2 class="text-base font-bold text-slate-900">{{ $email->subject }}</h2>
                    <p class="mt-1 text-xs text-slate-600">
                        To: <span class="font-mono text-slate-800">{{ $email->recipient_email }}</span> | Sent: {{ $email->created_at }}
                    </p>
                    <pre class="mt-3 overflow-x-auto whitespace-pre-wrap rounded-lg border border-slate-200 bg-white p-4 font-mono text-sm leading-relaxed text-slate-800">{{ $email->body }}</pre>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-600">
                    No messages available in your inbox.
                </div>
            @endforelse
        </div>
    </div>
@endsection

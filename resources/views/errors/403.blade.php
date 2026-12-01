@extends(auth()->check() && session('2fa_verified') === true ? 'layouts.app' : 'layouts.guest')

@section('title', '403 Forbidden')
@section('container-width', 'max-w-lg')

@section('content')
    <div class="mx-auto max-w-lg rounded-2xl border border-red-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex items-center gap-3">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl border border-red-200 bg-red-50 text-red-700">
                <svg class="size-6" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                    <path d="m14.5 9.5-5 5" />
                    <path d="m9.5 9.5 5 5" />
                </svg>
            </div>
            <div>
                <span class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-800">
                    HTTP 403 &bull; Security Audit Logged
                </span>
                <h1 class="mt-1 text-xl font-bold text-slate-900">403 &mdash; Access Denied</h1>
            </div>
        </div>

        <p class="mt-4 text-sm leading-relaxed text-slate-700">
            You do not have permission to access this resource. This unauthorized access attempt has been recorded in the campus security audit log.
        </p>

        <div class="mt-6">
            @auth
                <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition-colors">
                    Return to Dashboard
                </a>
            @else
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition-colors">
                    Return to Sign In
                </a>
            @endauth
        </div>
    </div>
@endsection

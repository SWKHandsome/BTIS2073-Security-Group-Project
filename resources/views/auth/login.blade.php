@extends('layouts.guest')

@section('title', 'Sign In')
@section('container-width', 'max-w-lg')

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-900">
                <svg class="size-3.5 text-sky-700" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                </svg>
                Institutional Single Sign-On
            </span>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">Secure Campus SSO &amp; Student Portal</h1>
            <p class="mt-1.5 text-sm text-slate-600">
                Sign in with your Institutional ID (e.g., <span class="font-mono font-medium text-slate-800">S26001</span>, <span class="font-mono font-medium text-slate-800">LEC001</span>, <span class="font-mono font-medium text-slate-800">ADMIN001</span>) or campus email.
            </p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="identifier" class="block text-sm font-semibold text-slate-800">
                    User Code or Campus Email <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="identifier"
                    name="identifier"
                    type="text"
                    value="{{ old('identifier') }}"
                    required
                    autocomplete="username"
                    placeholder="e.g. S26001 or s26001@edu.my"
                    class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 shadow-2xs focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
                @error('identifier')
                    <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-center justify-between gap-2">
                    <label for="password" class="block text-sm font-semibold text-slate-800">
                        Password <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <button
                        type="button"
                        data-password-toggle="password"
                        aria-pressed="false"
                        aria-label="Show password"
                        class="inline-flex min-h-11 items-center gap-1 rounded-md px-2 text-xs font-semibold text-sky-800 hover:bg-sky-50 cursor-pointer"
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
                    class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 shadow-2xs focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
                @error('password')
                    <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-sky-800 transition-colors cursor-pointer"
            >
                <span>Continue to 2FA Verification</span>
                <svg class="size-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="m12 5 7 7-7 7" />
                </svg>
            </button>
        </form>

        <div class="mt-6 border-t border-slate-200 pt-5 text-sm text-slate-600">
            New pre-provisioned user?
            <a href="{{ route('activate.show') }}" class="font-semibold text-sky-800 underline decoration-sky-700/40 underline-offset-4 hover:text-sky-900">
                Activate your campus account
            </a>.
        </div>
    </div>
@endsection

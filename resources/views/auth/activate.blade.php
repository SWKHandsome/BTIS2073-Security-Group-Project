@extends('layouts.guest')

@section('title', 'Activate Campus Account')
@section('container-width', 'max-w-2xl')

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-900">
                    One-Time Account Activation
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">Campus Account Activation</h1>
                <p class="mt-1 text-sm text-slate-600">Activate your pre-provisioned student or staff account and set your Argon2id password.</p>
            </div>
            <a href="{{ route('login') }}" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                Back to Sign In
            </a>
        </div>

        <form method="POST" action="{{ route('activate.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="user_code" class="block text-sm font-semibold text-slate-800">
                        User Code <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="user_code"
                        name="user_code"
                        type="text"
                        value="{{ old('user_code') }}"
                        required
                        autocomplete="username"
                        placeholder="e.g. S26004"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-base text-slate-900 placeholder:font-sans placeholder:text-slate-400 shadow-2xs focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-800">
                        Campus Email <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        placeholder="e.g. s26004@edu.my"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 shadow-2xs focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>
            </div>

            <div>
                <label for="activation_code" class="block text-sm font-semibold text-slate-800">
                    Activation Code <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="activation_code"
                    name="activation_code"
                    type="text"
                    required
                    placeholder="e.g. ACT-26004"
                    class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-base text-slate-900 placeholder:font-sans placeholder:text-slate-400 shadow-2xs focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
                <p class="mt-1 text-xs text-slate-600">Provided by Campus Administration during provisioning; invalidated immediately after activation.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="id_number" class="block text-sm font-semibold text-slate-800">
                        IC / Passport Number <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="id_number"
                        name="id_number"
                        type="text"
                        value="{{ old('id_number') }}"
                        required
                        placeholder="e.g. 040101-14-5678"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-base text-slate-900 placeholder:font-sans placeholder:text-slate-400 shadow-2xs focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                    <p class="mt-1 text-xs text-slate-600">Encrypted at rest with AES-256-GCM.</p>
                </div>

                <div>
                    <label for="phone" class="block text-sm font-semibold text-slate-800">
                        Phone Number <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="phone"
                        name="phone"
                        type="text"
                        value="{{ old('phone') }}"
                        required
                        autocomplete="tel"
                        placeholder="e.g. 019-8765432"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-base text-slate-900 placeholder:font-sans placeholder:text-slate-400 shadow-2xs focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-4">
                <p class="text-xs font-medium text-slate-700">
                    Password policy: minimum 10 characters with uppercase, lowercase, a digit, and a special character (must not include your user code or email name).
                </p>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-sm font-semibold text-slate-800">
                                Password <span class="text-red-700" aria-hidden="true">*</span>
                            </label>
                            <button type="button" data-password-toggle="password" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-sky-800 hover:bg-sky-100 cursor-pointer">
                                <span data-password-toggle-label>Show</span>
                            </button>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 shadow-2xs focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                        >
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password_confirmation" class="block text-sm font-semibold text-slate-800">
                                Confirm Password <span class="text-red-700" aria-hidden="true">*</span>
                            </label>
                            <button type="button" data-password-toggle="password_confirmation" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-sky-800 hover:bg-sky-100 cursor-pointer">
                                <span data-password-toggle-label>Show</span>
                            </button>
                        </div>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 shadow-2xs focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                        >
                    </div>
                </div>
            </div>

            <button
                type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-sky-800 transition-colors cursor-pointer"
            >
                Activate Account
            </button>
        </form>
    </div>
@endsection

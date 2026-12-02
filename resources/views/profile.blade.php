@extends('layouts.app')

@section('title', 'My Profile & Security')
@section('heading', 'My Profile & Security Settings')
@section('subheading', 'View masked AES-256-GCM encrypted PII, update contact details, and manage your Argon2id password.')

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <section aria-label="Personal Details" class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Identity &amp; Encrypted PII</h2>
                        <p class="text-xs text-slate-600">Sensitive fields remain masked until explicitly revealed.</p>
                    </div>
                    <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                        AES-256-GCM
                    </span>
                </div>

                <dl class="mt-5 divide-y divide-slate-100 text-sm">
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-slate-500">Full Name</dt>
                        <dd class="font-semibold text-slate-900 text-right">{{ $user->name }}</dd>
                    </div>

                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-slate-500">User Code</dt>
                        <dd class="font-mono font-semibold text-slate-900">{{ $user->user_code }}</dd>
                    </div>

                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-slate-500">Campus Email</dt>
                        <dd class="font-mono text-slate-800 break-all text-right">{{ $user->email }}</dd>
                    </div>

                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-slate-500">Role</dt>
                        <dd class="font-semibold text-slate-900">{{ ucfirst($user->role) }}</dd>
                    </div>

                    @if ($user->programme)
                        <div class="py-3 flex justify-between gap-4">
                            <dt class="font-medium text-slate-500">Programme</dt>
                            <dd class="font-semibold text-slate-900">{{ $user->programme }}</dd>
                        </div>
                    @endif

                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-slate-500">IC / Passport Number</dt>
                        <dd class="font-mono font-semibold text-slate-900">{{ $revealedIdNumber ?? $maskedIdNumber }}</dd>
                    </div>

                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-slate-500">Phone Number</dt>
                        <dd class="font-mono font-semibold text-slate-900">{{ $revealedPhone ?? $maskedPhone }}</dd>
                    </div>
                </dl>
            </div>

            <div class="mt-6 border-t border-slate-200 pt-4">
                @if ($revealedIdNumber === null && $revealedPhone === null)
                    <form method="POST" action="{{ route('profile.reveal') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition-colors cursor-pointer">
                            <svg class="size-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                            <span>Reveal Full PII</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('profile.show') }}" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                        Mask PII Again
                    </a>
                @endif
            </div>
        </section>

        <div class="lg:col-span-7 space-y-6">
            <section aria-label="Update Phone Number" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-lg font-bold text-slate-900">Update Phone Number</h2>
                <p class="mt-1 text-xs text-slate-600">Re-encrypts your phone number with a fresh random IV after verifying your current password.</p>

                <form method="POST" action="{{ route('profile.phone.update') }}" class="mt-5 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:items-end">
                        <div>
                            <div class="flex min-h-11 items-center">
                                <label for="phone" class="block text-sm font-semibold text-slate-800">
                                    New Phone Number <span class="text-red-700" aria-hidden="true">*</span>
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
                                class="mt-1.5 block h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-base text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                            >
                        </div>

                        <div>
                            <div class="flex min-h-11 items-center justify-between">
                                <label for="phone_current_password" class="block text-sm font-semibold text-slate-800">
                                    Current Password <span class="text-red-700" aria-hidden="true">*</span>
                                </label>
                                <button type="button" data-password-toggle="phone_current_password" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-sky-800 hover:bg-sky-50 cursor-pointer">
                                    <span data-password-toggle-label>Show</span>
                                </button>
                            </div>
                            <input
                                id="phone_current_password"
                                name="current_password"
                                type="password"
                                required
                                autocomplete="current-password"
                                class="mt-1.5 block h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                            >
                        </div>
                    </div>

                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 transition-colors cursor-pointer">
                        Update Phone Number
                    </button>
                </form>
            </section>

            <section aria-label="Change Password" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-lg font-bold text-slate-900">Change Password</h2>
                <p class="mt-1 text-xs text-slate-600">
                    Passwords must be at least 10 characters and include uppercase, lowercase, a digit, and a special character. Updating invalidates all other active device sessions.
                </p>

                <form method="POST" action="{{ route('profile.password.update') }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password_current_password" class="block text-sm font-semibold text-slate-800">
                                Current Password <span class="text-red-700" aria-hidden="true">*</span>
                            </label>
                            <button type="button" data-password-toggle="password_current_password" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-sky-800 hover:bg-sky-50 cursor-pointer">
                                <span data-password-toggle-label>Show</span>
                            </button>
                        </div>
                        <input
                            id="password_current_password"
                            name="current_password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                        >
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <div class="flex items-center justify-between">
                                <label for="password" class="block text-sm font-semibold text-slate-800">
                                    New Password <span class="text-red-700" aria-hidden="true">*</span>
                                </label>
                                <button type="button" data-password-toggle="password" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-sky-800 hover:bg-sky-50 cursor-pointer">
                                    <span data-password-toggle-label>Show</span>
                                </button>
                            </div>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="new-password"
                                class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                            >
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label for="password_confirmation" class="block text-sm font-semibold text-slate-800">
                                    Confirm New Password <span class="text-red-700" aria-hidden="true">*</span>
                                </label>
                                <button type="button" data-password-toggle="password_confirmation" aria-pressed="false" aria-label="Show password" class="inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold text-sky-800 hover:bg-sky-50 cursor-pointer">
                                    <span data-password-toggle-label>Show</span>
                                </button>
                            </div>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                required
                                autocomplete="new-password"
                                class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                            >
                        </div>
                    </div>

                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 transition-colors cursor-pointer">
                        Change Password
                    </button>
                </form>
            </section>
        </div>
    </div>
@endsection

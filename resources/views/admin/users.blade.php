@extends('layouts.app')

@section('title', 'User Management & Provisioning')
@section('heading', 'User Management & Provisioning')
@section('subheading', 'Pre-provision campus accounts, manage bans, and clear account lockouts.')

@section('content')
    <div class="space-y-6">
        @if (session('provisioned_user'))
            @php($provisioned = session('provisioned_user'))
            <section aria-label="Provisioned Account Credentials" role="status" class="rounded-2xl border border-amber-300 bg-amber-50 p-6 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center rounded-full border border-amber-300 bg-white px-2.5 py-0.5 text-xs font-semibold text-amber-900">
                            One-Time Credential Disclosure
                        </span>
                        <h2 class="mt-2 text-lg font-bold text-slate-900">One-Time Activation Credentials</h2>
                        <p class="mt-1 text-sm text-slate-700">Share this one-time activation code securely with the user. It will not be shown again.</p>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-1 gap-3 rounded-xl border border-amber-200 bg-white p-4 text-sm sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">User Code</dt>
                        <dd class="mt-1 font-mono font-bold text-slate-900">{{ $provisioned['user_code'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Campus Email</dt>
                        <dd class="mt-1 font-mono font-semibold text-slate-900 break-all">{{ $provisioned['email'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Role</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ ucfirst($provisioned['role']) }}</dd>
                    </div>
                    @if (! empty($provisioned['programme']))
                        <div>
                            <dt class="text-xs font-medium text-slate-500">Programme</dt>
                            <dd class="mt-1 font-semibold text-slate-900">{{ $provisioned['programme'] }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-medium text-slate-500">One-Time Activation Code</dt>
                        <dd class="mt-1">
                            <code class="inline-block rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1 font-mono text-sm font-bold text-amber-950">{{ $provisioned['activation_code'] }}</code>
                        </dd>
                    </div>
                </dl>
            </section>
        @endif

        <section aria-label="Provision New Account" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-lg font-bold text-slate-900">Provision New Campus Account</h2>
            <p class="mt-1 text-xs text-slate-600">Generates a sequential institutional code, institutional email, and SHA-256 hashed activation token.</p>

            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-12 sm:items-end">
                @csrf

                <div class="sm:col-span-4">
                    <label for="name" class="block text-sm font-semibold text-slate-800">
                        Full Name <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        maxlength="255"
                        placeholder="e.g. Farah Aziz"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div class="sm:col-span-3">
                    <label for="role" class="block text-sm font-semibold text-slate-800">
                        Role <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="role"
                        name="role"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                        <option value="student" @selected(old('role', 'student') === 'student')>Student</option>
                        <option value="lecturer" @selected(old('role') === 'lecturer')>Lecturer</option>
                        <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label for="programme" class="block text-sm font-semibold text-slate-800">
                        Programme (Required for Students)
                    </label>
                    <select
                        id="programme"
                        name="programme"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                        <option value="">Not Applicable (Lecturer / Admin)</option>
                        <option value="BIT" @selected(old('programme') === 'BIT')>BIT</option>
                        <option value="BCS" @selected(old('programme') === 'BCS')>BCS</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 transition-colors cursor-pointer">
                        Provision Account
                    </button>
                </div>
            </form>
        </section>

        <section aria-label="Campus User Directory" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Campus User Accounts</h2>
                    <p class="text-xs text-slate-600">Signed in as Administrator: <strong class="font-semibold text-slate-800">{{ $admin->name }}</strong> (<span class="font-mono">{{ $admin->user_code }}</span>)</p>
                </div>
                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-700 tabular-nums-data">
                    {{ $users->count() }} Total Account(s)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">User Code</th>
                            <th scope="col" class="px-4 py-3.5">Full Name</th>
                            <th scope="col" class="px-4 py-3.5">Email</th>
                            <th scope="col" class="px-4 py-3.5">Role</th>
                            <th scope="col" class="px-4 py-3.5">Programme</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-4 py-3.5">Lockout State</th>
                            <th scope="col" class="px-4 py-3.5">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($users as $account)
                            @php($isLocked = $account->locked_until !== null && $account->locked_until->isFuture())
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-bold text-slate-900">
                                    {{ $account->user_code }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-medium text-slate-900">
                                    {{ $account->name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-slate-700">
                                    {{ $account->email }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                        {{ ucfirst($account->role) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-700">
                                    {{ $account->programme ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($account->is_banned)
                                        <span class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-800">
                                            {{ ucfirst($account->status) }} (Banned)
                                        </span>
                                    @elseif ($account->status === 'active')
                                        <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                            {{ ucfirst($account->status) }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                            {{ ucfirst($account->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                    @if ($isLocked)
                                        <span class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 font-semibold text-red-800">
                                            Locked until {{ $account->locked_until }}
                                        </span>
                                    @elseif ($account->failed_attempts > 0)
                                        <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 font-semibold text-amber-800">
                                            {{ $account->failed_attempts }} failed attempt(s)
                                        </span>
                                    @else
                                        <span class="text-slate-600">Normal</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ((int) $account->id !== (int) $admin->id)
                                            @if ($account->is_banned)
                                                <form method="POST" action="{{ route('admin.users.unban', $account) }}">
                                                    @csrf
                                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 transition-colors cursor-pointer">
                                                        Unban
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.users.ban', $account) }}" data-confirm="Ban {{ $account->user_code }} and terminate all active sessions?">
                                                    @csrf
                                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700 transition-colors cursor-pointer">
                                                        Ban
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="inline-flex min-h-11 items-center px-2 text-xs font-semibold text-slate-500">Current Admin</span>
                                        @endif

                                        @if ($isLocked || $account->failed_attempts > 0)
                                            <form method="POST" action="{{ route('admin.users.unlock', $account) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-sky-300 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-900 hover:bg-sky-100 transition-colors cursor-pointer">
                                                    Unlock Account
                                                </button>
                                            </form>
                                        @endif

                                        @if ($account->status === 'pending' && ! $account->is_banned)
                                            <form method="POST" action="{{ route('admin.users.reissue', $account) }}" data-confirm="Invalidate any previous activation code and issue a new one-time code for {{ $account->user_code }}?">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-950 hover:bg-amber-100 transition-colors cursor-pointer">
                                                    Reissue Code
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

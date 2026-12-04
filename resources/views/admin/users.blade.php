@extends('layouts.app')

@section('title', 'User Management & Provisioning')
@section('heading', 'User Management & Provisioning')
@section('subheading', 'Pre-provision campus accounts, manage bans, and clear account lockouts.')

@section('content')
    <div class="space-y-6">
        @if (session('provisioned_user'))
            @php($provisioned = session('provisioned_user'))
            <x-ui.section-card
                tone="warning"
                role="status"
                aria-label="Provisioned Account Credentials"
                title="One-Time Activation Credentials"
                subtitle="Share this one-time activation code securely with the user. It will not be shown again."
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                        <path d="M12 9v4" />
                        <path d="M12 17h.01" />
                    </svg>
                </x-slot:icon>

                <x-slot:badge>
                    <x-ui.badge tone="warning">One-Time Credential Disclosure</x-ui.badge>
                </x-slot:badge>

                <dl class="grid grid-cols-1 gap-3 rounded-xl border border-[var(--color-warning-border)] bg-[var(--color-surface)] p-4 text-sm sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <dt class="text-xs font-medium text-[var(--color-ink-muted)]">User Code</dt>
                        <dd class="mt-1 font-mono font-bold text-[var(--color-ink-primary)]">{{ $provisioned['user_code'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-[var(--color-ink-muted)]">Campus Email</dt>
                        <dd class="mt-1 font-mono font-semibold text-[var(--color-ink-primary)] break-all">{{ $provisioned['email'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-[var(--color-ink-muted)]">Role</dt>
                        <dd class="mt-1 font-semibold text-[var(--color-ink-primary)]">{{ ucfirst($provisioned['role']) }}</dd>
                    </div>
                    @if (! empty($provisioned['programme']))
                        <div>
                            <dt class="text-xs font-medium text-[var(--color-ink-muted)]">Programme</dt>
                            <dd class="mt-1 font-semibold text-[var(--color-ink-primary)]">{{ $provisioned['programme'] }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-medium text-[var(--color-ink-muted)]">One-Time Activation Code</dt>
                        <dd class="mt-1">
                            <code class="inline-block rounded-md border border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] px-2.5 py-1 font-mono text-sm font-bold text-[var(--color-warning-ink)]">{{ $provisioned['activation_code'] }}</code>
                        </dd>
                    </div>
                </dl>
            </x-ui.section-card>
        @endif

        <x-ui.section-card
            aria-label="Provision New Account"
            title="Provision New Campus Account"
            subtitle="Generates a sequential institutional code, institutional email, and SHA-256 hashed activation token."
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <line x1="19" x2="19" y1="8" y2="14" />
                    <line x1="22" x2="16" y1="11" y2="11" />
                </svg>
            </x-slot:icon>

            <x-slot:badge>
                <x-ui.badge tone="info">SHA-256 Token</x-ui.badge>
            </x-slot:badge>

            <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-12 sm:items-end">
                @csrf

                <div class="sm:col-span-4">
                    <label for="name" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Full Name <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        maxlength="255"
                        placeholder="e.g. Farah Aziz"
                        class="ui-input mt-1.5"
                    >
                </div>

                <div class="sm:col-span-3">
                    <label for="role" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Role <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <select id="role" name="role" required class="ui-input mt-1.5">
                        <option value="student" @selected(old('role', 'student') === 'student')>Student</option>
                        <option value="lecturer" @selected(old('role') === 'lecturer')>Lecturer</option>
                        <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label for="programme" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Programme (Required for Students)
                    </label>
                    <select id="programme" name="programme" class="ui-input mt-1.5">
                        <option value="">Not Applicable (Lecturer / Admin)</option>
                        <option value="BIT" @selected(old('programme') === 'BIT')>BIT</option>
                        <option value="BCS" @selected(old('programme') === 'BCS')>BCS</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="ui-btn-primary w-full">
                        Provision Account
                    </button>
                </div>
            </form>
        </x-ui.section-card>

        <x-ui.section-card
            aria-label="Campus User Directory"
            title="Campus User Accounts"
            :subtitle="'Signed in as Administrator: ' . $admin->name . ' (' . $admin->user_code . ')'"
            padding="none"
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
            </x-slot:icon>

            <x-slot:badge>
                <x-ui.badge tone="neutral" class="tabular-nums-data">
                    {{ $users->count() }} Total Account(s)
                </x-ui.badge>
            </x-slot:badge>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="ui-table-head text-xs font-semibold uppercase tracking-wider">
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
                    <tbody class="ui-table-body">
                        @foreach ($users as $account)
                            @php($isLocked = $account->locked_until !== null && $account->locked_until->isFuture())
                            <tr class="ui-table-row">
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-bold text-[var(--color-ink-primary)]">
                                    {{ $account->user_code }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-medium text-[var(--color-ink-primary)]">
                                    {{ $account->name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-[var(--color-ink-secondary)]">
                                    {{ $account->email }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <x-ui.badge tone="neutral">{{ ucfirst($account->role) }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-[var(--color-ink-secondary)]">
                                    {{ $account->programme ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($account->is_banned)
                                        <x-ui.badge tone="critical">{{ ucfirst($account->status) }} (Banned)</x-ui.badge>
                                    @elseif ($account->status === 'active')
                                        <x-ui.badge tone="success">{{ ucfirst($account->status) }}</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="warning">{{ ucfirst($account->status) }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                    @if ($isLocked)
                                        <x-ui.badge tone="critical">Locked until {{ \App\Support\DisplayTime::format($account->locked_until) }}</x-ui.badge>
                                    @elseif ($account->failed_attempts > 0)
                                        <x-ui.badge tone="warning">{{ $account->failed_attempts }} failed attempt(s)</x-ui.badge>
                                    @else
                                        <span class="text-[var(--color-ink-muted)]">Normal</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ((int) $account->id !== (int) $admin->id)
                                            @if ($account->is_banned)
                                                <form method="POST" action="{{ route('admin.users.unban', $account) }}">
                                                    @csrf
                                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-3 py-1.5 text-xs font-semibold text-[var(--color-success-ink)] hover:opacity-90 transition-opacity cursor-pointer">
                                                        Unban
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.users.ban', $account) }}" data-confirm="Ban {{ $account->user_code }} and terminate all active sessions?">
                                                    @csrf
                                                    <button type="submit" class="ui-btn-danger px-3 py-1.5 text-xs">
                                                        Ban
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="inline-flex min-h-11 items-center px-2 text-xs font-semibold text-[var(--color-ink-muted)]">Current Admin</span>
                                        @endif

                                        @if ($isLocked || $account->failed_attempts > 0)
                                            <form method="POST" action="{{ route('admin.users.unlock', $account) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-accent-border)] bg-[var(--color-accent-soft)] px-3 py-1.5 text-xs font-semibold text-[var(--color-accent-ink)] hover:opacity-90 transition-opacity cursor-pointer">
                                                    Unlock Account
                                                </button>
                                            </form>
                                        @endif

                                        @if ($account->status === 'pending' && ! $account->is_banned)
                                            <form method="POST" action="{{ route('admin.users.reissue', $account) }}" data-confirm="Invalidate any previous activation code and issue a new one-time code for {{ $account->user_code }}?">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] px-3 py-1.5 text-xs font-semibold text-[var(--color-warning-ink)] hover:opacity-90 transition-opacity cursor-pointer">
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
        </x-ui.section-card>
    </div>
@endsection

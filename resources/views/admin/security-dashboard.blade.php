@extends('layouts.app')

@section('title', 'Security & IDS Dashboard')
@section('heading', 'Security & IDS Monitoring Dashboard')
@section('subheading', 'Real-time intrusion detection telemetry, active lockouts, and filterable audit log export.')

@section('header-actions')
    <span id="security-logs-last-updated" class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900">
        Live Polling (10s)
    </span>
@endsection

@section('content')
    <div class="space-y-6">
        <section aria-label="Security Summary" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="rounded-2xl border border-red-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-red-800">Critical Events</p>
                <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums-data">{{ $severityCounts['critical'] }}</p>
                <p class="mt-1 text-xs text-slate-600">Lockouts &amp; unauthorized access</p>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-800">Warning Events</p>
                <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums-data">{{ $severityCounts['warning'] }}</p>
                <p class="mt-1 text-xs text-slate-600">Failed auth &amp; activation checks</p>
            </div>

            <div class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-800">Informational Events</p>
                <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums-data">{{ $severityCounts['info'] }}</p>
                <p class="mt-1 text-xs text-slate-600">Verified logins &amp; audit trail</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Active Account Lockouts</p>
                <p id="active-account-lockout-count" class="mt-2 text-3xl font-bold text-slate-900 tabular-nums-data">{{ $activeAccountLockouts->count() }}</p>
                <p class="mt-1 text-xs text-slate-600">Accounts currently throttled</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Active IP Lockouts</p>
                <p id="active-ip-lockout-count" class="mt-2 text-3xl font-bold text-slate-900 tabular-nums-data">{{ $activeIpLockouts->count() }}</p>
                <p class="mt-1 text-xs text-slate-600">Source IPs currently blocked</p>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section aria-label="Active Account Lockouts" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-bold text-slate-900">Active Account Lockouts</h2>
                </div>

                @if ($activeAccountLockouts->isEmpty())
                    <p class="p-6 text-sm text-slate-600">No user accounts are currently locked.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th scope="col" class="px-4 py-3">User Code</th>
                                    <th scope="col" class="px-4 py-3">Name</th>
                                    <th scope="col" class="px-4 py-3">Failed Attempts</th>
                                    <th scope="col" class="px-4 py-3">Locked Until</th>
                                    <th scope="col" class="px-4 py-3">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach ($activeAccountLockouts as $lockedUser)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-900">{{ $lockedUser->user_code }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-800">{{ $lockedUser->name }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-red-800 tabular-nums-data">{{ $lockedUser->failed_attempts }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600 tabular-nums-data">{{ $lockedUser->locked_until }}</td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <form method="POST" action="{{ route('admin.users.unlock', $lockedUser) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-sky-300 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-900 hover:bg-sky-100 transition-colors cursor-pointer">
                                                    Unlock Account
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section aria-label="Active IP Lockouts" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-bold text-slate-900">Active IP Lockouts</h2>
                </div>

                @if ($activeIpLockouts->isEmpty())
                    <p class="p-6 text-sm text-slate-600">No IP addresses are currently locked.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th scope="col" class="px-4 py-3">IP Address</th>
                                    <th scope="col" class="px-4 py-3">Failed Attempts</th>
                                    <th scope="col" class="px-4 py-3">Locked Until</th>
                                    <th scope="col" class="px-4 py-3">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach ($activeIpLockouts as $ipLockout)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-900 tabular-nums-data">{{ $ipLockout->ip_address }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-red-800 tabular-nums-data">{{ $ipLockout->failed_attempts }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600 tabular-nums-data">{{ $ipLockout->locked_until }}</td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <form method="POST" action="{{ route('admin.security.ip.unlock', $ipLockout) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-sky-300 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-900 hover:bg-sky-100 transition-colors cursor-pointer">
                                                    Unlock IP
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <section aria-label="Recent Security Alerts" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Recent High-Severity Alerts</h2>
                    <p class="text-xs text-slate-600">Latest warning and critical IDS detections. Signed in as Administrator: <strong class="font-semibold text-slate-800">{{ $admin->name }}</strong> ({{ $admin->user_code }})</p>
                </div>
            </div>

            @if ($criticalAlerts->isEmpty())
                <p class="mt-4 text-sm text-slate-600">No warning or critical security alerts recorded.</p>
            @else
                <ul class="mt-4 space-y-2.5">
                    @foreach ($criticalAlerts as $alert)
                        @php
                            $alertBadge = $alert->severity === 'critical'
                                ? 'border-red-200 bg-red-50 text-red-800'
                                : 'border-amber-200 bg-amber-50 text-amber-800';
                        @endphp
                        <li class="flex flex-wrap items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-800">
                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $alertBadge }}">
                                {{ strtoupper($alert->severity) }}
                            </span>
                            <span class="font-mono text-xs text-slate-500 tabular-nums-data pt-0.5">{{ $alert->created_at }}</span>
                            <span class="font-mono text-xs font-bold text-slate-900 pt-0.5">{{ $alert->event_type }}</span>
                            <span class="font-mono text-xs text-slate-600 pt-0.5">({{ $alert->user?->user_code ?? 'Unknown User' }} @ {{ $alert->ip_address ?? 'N/A' }})</span>
                            <span class="text-slate-700">{{ $alert->detail }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-label="Security Audit Log Explorer" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 p-6">
                <h2 class="text-lg font-bold text-slate-900">Security Audit Logs</h2>
                <p class="mt-1 text-xs text-slate-600">Filter by severity, event category, or client IP address, or export the filtered audit trail to CSV.</p>

                <form id="security-filter-form" method="GET" action="{{ route('admin.security.index') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
                    <div class="sm:col-span-3">
                        <label for="severity" class="block text-xs font-semibold text-slate-700">Severity</label>
                        <select id="severity" name="severity" class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20">
                            <option value="">All Severities</option>
                            <option value="critical" @selected($filters['severity'] === 'critical')>Critical</option>
                            <option value="warning" @selected($filters['severity'] === 'warning')>Warning</option>
                            <option value="info" @selected($filters['severity'] === 'info')>Info</option>
                        </select>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="event_type" class="block text-xs font-semibold text-slate-700">Event Type</label>
                        <select id="event_type" name="event_type" class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20">
                            <option value="">All Event Types</option>
                            @foreach ($eventTypes as $eventType)
                                <option value="{{ $eventType }}" @selected($filters['event_type'] === $eventType)>{{ $eventType }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="ip_address" class="block text-xs font-semibold text-slate-700">IP Address</label>
                        <input
                            id="ip_address"
                            name="ip_address"
                            type="text"
                            value="{{ $filters['ip_address'] }}"
                            placeholder="e.g. 192.168.1.45"
                            class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                        >
                    </div>

                    <div class="sm:col-span-3 flex flex-wrap items-center gap-2">
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition-colors cursor-pointer">
                            Apply Filters
                        </button>
                        <a href="{{ route('admin.security.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                            Reset
                        </a>
                        <a href="{{ route('admin.security.export', array_filter($filters)) }}" class="inline-flex min-h-11 items-center rounded-lg border border-sky-300 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-900 hover:bg-sky-100 transition-colors">
                            Export Filtered CSV
                        </a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table id="security-logs-table" data-logs-url="{{ route('admin.security.logs') }}" class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">Timestamp</th>
                            <th scope="col" class="px-4 py-3.5">Severity</th>
                            <th scope="col" class="px-4 py-3.5">Event Type</th>
                            <th scope="col" class="px-4 py-3.5">User Code</th>
                            <th scope="col" class="px-4 py-3.5">IP Address</th>
                            <th scope="col" class="px-4 py-3.5">Detail</th>
                        </tr>
                    </thead>
                    <tbody id="security-logs-body" class="divide-y divide-slate-200 bg-white">
                        @forelse ($logs as $log)
                            @php
                                $logBadge = match ($log->severity) {
                                    'critical' => 'border-red-200 bg-red-50 text-red-800',
                                    'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
                                    default => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600 tabular-nums-data">{{ $log->created_at }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $logBadge }}">
                                        {{ strtoupper($log->severity) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $log->event_type }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700">{{ $log->user?->user_code ?? 'System / Guest' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700 tabular-nums-data">{{ $log->ip_address ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-slate-700 break-words">{{ $log->detail }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-600">No security log entries match the selected filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

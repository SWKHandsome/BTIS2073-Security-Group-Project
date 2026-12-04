@extends('layouts.app')

@section('title', 'Security & IDS Dashboard')
@section('heading', 'Security & IDS Monitoring Dashboard')
@section('subheading', 'Real-time intrusion detection telemetry, active lockouts, and filterable audit log export.')

@section('header-actions')
    <x-ui.badge id="security-logs-last-updated" tone="success">
        Live Polling (10s)
    </x-ui.badge>
@endsection

@section('content')
    <div class="space-y-6">
        <section aria-label="Security Summary" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-ui.kpi-card
                label="Critical Events"
                :value="$severityCounts['critical']"
                caption="Lockouts & unauthorized access"
                tone="critical"
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                        <path d="M12 8v4" />
                        <path d="M12 16h.01" />
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card
                label="Warning Events"
                :value="$severityCounts['warning']"
                caption="Failed auth & activation checks"
                tone="warning"
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                        <path d="M12 9v4" />
                        <path d="M12 17h.01" />
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card
                label="Informational Events"
                :value="$severityCounts['info']"
                caption="Verified logins & audit trail"
                tone="success"
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card
                label="Active Account Lockouts"
                :value="$activeAccountLockouts->count()"
                value-id="active-account-lockout-count"
                caption="Accounts currently throttled"
                tone="neutral"
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card
                label="Active IP Lockouts"
                :value="$activeIpLockouts->count()"
                value-id="active-ip-lockout-count"
                caption="Source IPs currently blocked"
                tone="neutral"
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
                        <path d="M2 12h20" />
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-ui.section-card
                aria-label="Active Account Lockouts"
                title="Active Account Lockouts"
                subtitle="Per-account throttling isolations"
                :padding="$activeAccountLockouts->isEmpty() ? 'normal' : 'none'"
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                </x-slot:icon>

                @if ($activeAccountLockouts->isEmpty())
                    <x-ui.empty-state message="No user accounts are currently locked." />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="ui-table-head text-xs font-semibold uppercase tracking-wider">
                                <tr>
                                    <th scope="col" class="px-4 py-3">User Code</th>
                                    <th scope="col" class="px-4 py-3">Name</th>
                                    <th scope="col" class="px-4 py-3">Failed Attempts</th>
                                    <th scope="col" class="px-4 py-3">Locked Until</th>
                                    <th scope="col" class="px-4 py-3">Action</th>
                                </tr>
                            </thead>
                            <tbody class="ui-table-body">
                                @foreach ($activeAccountLockouts as $lockedUser)
                                    <tr class="ui-table-row">
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-[var(--color-ink-primary)]">{{ $lockedUser->user_code }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-[var(--color-ink-secondary)]">{{ $lockedUser->name }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-[var(--color-critical-ink)] tabular-nums-data">{{ $lockedUser->failed_attempts }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-[var(--color-ink-muted)] tabular-nums-data">{{ \App\Support\DisplayTime::format($lockedUser->locked_until) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <form method="POST" action="{{ route('admin.users.unlock', $lockedUser) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-accent-border)] bg-[var(--color-accent-soft)] px-3 py-1.5 text-xs font-semibold text-[var(--color-accent-ink)] hover:opacity-90 transition-opacity cursor-pointer">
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
            </x-ui.section-card>

            <x-ui.section-card
                aria-label="Active IP Lockouts"
                title="Active IP Lockouts"
                subtitle="Source-IP brute-force blocks"
                :padding="$activeIpLockouts->isEmpty() ? 'normal' : 'none'"
            >
                <x-slot:icon>
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
                        <path d="M2 12h20" />
                    </svg>
                </x-slot:icon>

                @if ($activeIpLockouts->isEmpty())
                    <x-ui.empty-state message="No IP addresses are currently locked." />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="ui-table-head text-xs font-semibold uppercase tracking-wider">
                                <tr>
                                    <th scope="col" class="px-4 py-3">IP Address</th>
                                    <th scope="col" class="px-4 py-3">Failed Attempts</th>
                                    <th scope="col" class="px-4 py-3">Locked Until</th>
                                    <th scope="col" class="px-4 py-3">Action</th>
                                </tr>
                            </thead>
                            <tbody class="ui-table-body">
                                @foreach ($activeIpLockouts as $ipLockout)
                                    <tr class="ui-table-row">
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-[var(--color-ink-primary)] tabular-nums-data">{{ $ipLockout->ip_address }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-[var(--color-critical-ink)] tabular-nums-data">{{ $ipLockout->failed_attempts }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-[var(--color-ink-muted)] tabular-nums-data">{{ \App\Support\DisplayTime::format($ipLockout->locked_until) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <form method="POST" action="{{ route('admin.security.ip.unlock', $ipLockout) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-accent-border)] bg-[var(--color-accent-soft)] px-3 py-1.5 text-xs font-semibold text-[var(--color-accent-ink)] hover:opacity-90 transition-opacity cursor-pointer">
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
            </x-ui.section-card>
        </div>

        <x-ui.section-card
            aria-label="Recent Security Alerts"
            title="Recent High-Severity Alerts"
            :subtitle="'Latest warning and critical IDS detections. Signed in as Administrator: ' . $admin->name . ' (' . $admin->user_code . ')'"
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                    <path d="M12 8v4" />
                    <path d="M12 16h.01" />
                </svg>
            </x-slot:icon>

            @if ($criticalAlerts->isEmpty())
                <x-ui.empty-state :message="$criticalAlerts->total() > 0 ? 'No alerts on this page. Use pagination below to return to an earlier page.' : 'No warning or critical security alerts recorded.'" />
            @else
                <ul class="space-y-2.5">
                    @foreach ($criticalAlerts as $alert)
                        <li class="flex flex-wrap items-start gap-2.5 rounded-xl border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] px-4 py-3 text-sm text-[var(--color-ink-secondary)]">
                            <x-ui.badge :tone="$alert->severity === 'critical' ? 'critical' : 'warning'" class="font-bold">
                                {{ strtoupper($alert->severity) }}
                            </x-ui.badge>
                            <span class="font-mono text-xs text-[var(--color-ink-muted)] tabular-nums-data pt-0.5">{{ \App\Support\DisplayTime::format($alert->created_at) }}</span>
                            <span class="font-mono text-xs font-bold text-[var(--color-ink-primary)] pt-0.5">{{ $alert->event_type }}</span>
                            <span class="font-mono text-xs text-[var(--color-ink-muted)] pt-0.5">({{ $alert->user?->user_code ?? 'Unknown User' }} @ {{ $alert->ip_address ?? 'N/A' }})</span>
                            <span class="text-[var(--color-ink-secondary)]">{{ $alert->detail }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($criticalAlerts->hasPages())
                <div class="mt-4 border-t border-[var(--color-border-subtle)] pt-4">
                    {{ $criticalAlerts->links('components.ui.pagination') }}
                </div>
            @endif
        </x-ui.section-card>

        <x-ui.section-card
            aria-label="Security Audit Log Explorer"
            title="Security Audit Logs"
            subtitle="Filter by severity, event category, or client IP address, or export the filtered audit trail to CSV."
            padding="none"
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                    <polyline points="14 2 14 8 20 8" />
                    <line x1="16" x2="8" y1="13" y2="13" />
                    <line x1="16" x2="8" y1="17" y2="17" />
                </svg>
            </x-slot:icon>

            <div class="border-b border-[var(--color-border-subtle)] p-5 sm:p-6">
                <form id="security-filter-form" method="GET" action="{{ route('admin.security.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
                    <div class="sm:col-span-4 lg:col-span-2">
                        <label for="severity" class="block text-xs font-semibold text-[var(--color-ink-secondary)]">Severity</label>
                        <select id="severity" name="severity" class="ui-input mt-1">
                            <option value="">All Severities</option>
                            <option value="critical" @selected($filters['severity'] === 'critical')>Critical</option>
                            <option value="warning" @selected($filters['severity'] === 'warning')>Warning</option>
                            <option value="info" @selected($filters['severity'] === 'info')>Info</option>
                        </select>
                    </div>

                    <div class="sm:col-span-4 lg:col-span-3">
                        <label for="event_type" class="block text-xs font-semibold text-[var(--color-ink-secondary)]">Event Type</label>
                        <select id="event_type" name="event_type" class="ui-input mt-1">
                            <option value="">All Event Types</option>
                            @foreach ($eventTypes as $eventType)
                                <option value="{{ $eventType }}" @selected($filters['event_type'] === $eventType)>{{ $eventType }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-4 lg:col-span-2">
                        <label for="ip_address" class="block text-xs font-semibold text-[var(--color-ink-secondary)]">IP Address</label>
                        <input
                            id="ip_address"
                            name="ip_address"
                            type="text"
                            value="{{ $filters['ip_address'] }}"
                            placeholder="e.g. 192.168.1.45"
                            class="ui-input mt-1 font-mono placeholder:font-sans"
                        >
                    </div>

                    <div class="sm:col-span-12 lg:col-span-5 flex flex-wrap items-center gap-2 lg:flex-nowrap lg:justify-end">
                        <button type="submit" class="ui-btn-navy whitespace-nowrap px-4 py-2 text-xs">
                            Apply Filters
                        </button>
                        <a href="{{ route('admin.security.index') }}" class="ui-btn-secondary whitespace-nowrap px-3.5 py-2 text-xs">
                            Reset
                        </a>
                        <a href="{{ route('admin.security.export', array_filter($filters)) }}" class="inline-flex min-h-11 items-center whitespace-nowrap rounded-lg border border-[var(--color-accent-border)] bg-[var(--color-accent-soft)] px-3.5 py-2 text-xs font-semibold text-[var(--color-accent-ink)] hover:opacity-90 transition-opacity">
                            Export Filtered CSV
                        </a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table id="security-logs-table" data-logs-url="{{ route('admin.security.logs') }}" class="min-w-full text-left text-sm">
                    <thead class="ui-table-head text-xs font-semibold uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">Timestamp</th>
                            <th scope="col" class="px-4 py-3.5">Severity</th>
                            <th scope="col" class="px-4 py-3.5">Event Type</th>
                            <th scope="col" class="px-4 py-3.5">User Code</th>
                            <th scope="col" class="px-4 py-3.5">IP Address</th>
                            <th scope="col" class="px-4 py-3.5">Detail</th>
                        </tr>
                    </thead>
                    <tbody id="security-logs-body" class="ui-table-body">
                        @forelse ($logs as $log)
                            @php
                                $logTone = match ($log->severity) {
                                    'critical' => 'critical',
                                    'warning' => 'warning',
                                    default => 'success',
                                };
                            @endphp
                            <tr class="ui-table-row">
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-[var(--color-ink-muted)] tabular-nums-data">{{ \App\Support\DisplayTime::format($log->created_at) }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-ui.badge :tone="$logTone">{{ strtoupper($log->severity) }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-[var(--color-ink-primary)]">{{ $log->event_type }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-[var(--color-ink-secondary)]">{{ $log->user?->user_code ?? 'System / Guest' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-[var(--color-ink-secondary)] tabular-nums-data">{{ $log->ip_address ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-[var(--color-ink-secondary)] break-words">{{ $log->detail }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-[var(--color-ink-muted)]">No security log entries match the selected filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-[var(--color-border-subtle)] px-5 py-4 sm:px-6">
                    {{ $logs->links('components.ui.pagination') }}
                </div>
            @endif
        </x-ui.section-card>
    </div>
@endsection

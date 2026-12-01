<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security &amp; IDS Dashboard - Campus Portal</title>
    <script src="/js/security-dashboard.js" defer></script>
</head>
<body>
    <header>
        <h1>Admin Portal &mdash; Security &amp; IDS Dashboard</h1>
        <nav aria-label="Admin Navigation">
            <a href="{{ route('dashboard') }}">Dashboard</a> |
            <a href="{{ route('admin.users.index') }}">User Management</a> |
            <a href="{{ route('admin.courses.index') }}">Course Management</a> |
            <a href="{{ route('admin.announcements.index') }}">Manage Announcements</a> |
            <a href="{{ route('admin.security.index') }}">Security &amp; IDS Dashboard</a>
        </nav>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Sign Out</button>
        </form>
    </header>

    <main>
        <p>Signed in as Administrator: <strong>{{ $admin->name }}</strong> ({{ $admin->user_code }})</p>

        @if (session('status'))
            <div role="status">{{ session('status') }}</div>
        @endif

        <section aria-label="Security Summary">
            <h2>IDS Overview</h2>
            <ul>
                <li>Critical Events: <strong>{{ $severityCounts['critical'] }}</strong></li>
                <li>Warning Events: <strong>{{ $severityCounts['warning'] }}</strong></li>
                <li>Informational Events: <strong>{{ $severityCounts['info'] }}</strong></li>
                <li>Active Account Lockouts: <strong id="active-account-lockout-count">{{ $activeAccountLockouts->count() }}</strong></li>
                <li>Active IP Lockouts: <strong id="active-ip-lockout-count">{{ $activeIpLockouts->count() }}</strong></li>
            </ul>
        </section>

        <section aria-label="Active Account Lockouts">
            <h2>Active Account Lockouts</h2>
            @if ($activeAccountLockouts->isEmpty())
                <p>No user accounts are currently locked.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>User Code</th>
                            <th>Name</th>
                            <th>Failed Attempts</th>
                            <th>Locked Until</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeAccountLockouts as $lockedUser)
                            <tr>
                                <td>{{ $lockedUser->user_code }}</td>
                                <td>{{ $lockedUser->name }}</td>
                                <td>{{ $lockedUser->failed_attempts }}</td>
                                <td>{{ $lockedUser->locked_until }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.users.unlock', $lockedUser) }}">
                                        @csrf
                                        <button type="submit">Unlock Account</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section aria-label="Active IP Lockouts">
            <h2>Active IP Lockouts</h2>
            @if ($activeIpLockouts->isEmpty())
                <p>No IP addresses are currently locked.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>IP Address</th>
                            <th>Failed Attempts</th>
                            <th>Locked Until</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeIpLockouts as $ipLockout)
                            <tr>
                                <td>{{ $ipLockout->ip_address }}</td>
                                <td>{{ $ipLockout->failed_attempts }}</td>
                                <td>{{ $ipLockout->locked_until }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.security.ip.unlock', $ipLockout) }}">
                                        @csrf
                                        <button type="submit">Unlock IP</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section aria-label="Recent Security Alerts">
            <h2>Recent High-Severity Alerts</h2>
            @if ($criticalAlerts->isEmpty())
                <p>No warning or critical security alerts recorded.</p>
            @else
                <ul>
                    @foreach ($criticalAlerts as $alert)
                        <li>
                            [<strong>{{ strtoupper($alert->severity) }}</strong>]
                            {{ $alert->created_at }} &mdash;
                            {{ $alert->event_type }}
                            ({{ $alert->user?->user_code ?? 'Unknown User' }} @ {{ $alert->ip_address ?? 'N/A' }}):
                            {{ $alert->detail }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-label="Security Audit Log Explorer">
            <h2>Security Audit Logs</h2>

            <form id="security-filter-form" method="GET" action="{{ route('admin.security.index') }}">
                <label for="severity">Severity</label>
                <select id="severity" name="severity">
                    <option value="">All Severities</option>
                    <option value="critical" @selected($filters['severity'] === 'critical')>Critical</option>
                    <option value="warning" @selected($filters['severity'] === 'warning')>Warning</option>
                    <option value="info" @selected($filters['severity'] === 'info')>Info</option>
                </select>

                <label for="event_type">Event Type</label>
                <select id="event_type" name="event_type">
                    <option value="">All Event Types</option>
                    @foreach ($eventTypes as $eventType)
                        <option value="{{ $eventType }}" @selected($filters['event_type'] === $eventType)>{{ $eventType }}</option>
                    @endforeach
                </select>

                <label for="ip_address">IP Address</label>
                <input id="ip_address" name="ip_address" type="text" value="{{ $filters['ip_address'] }}" placeholder="e.g. 192.168.1.45">

                <button type="submit">Apply Filters</button>
                <a href="{{ route('admin.security.index') }}">Reset</a>
                <a href="{{ route('admin.security.export', array_filter($filters)) }}">Export Filtered CSV</a>
            </form>

            <table id="security-logs-table" data-logs-url="{{ route('admin.security.logs') }}">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Severity</th>
                        <th>Event Type</th>
                        <th>User Code</th>
                        <th>IP Address</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody id="security-logs-body">
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->created_at }}</td>
                            <td>{{ strtoupper($log->severity) }}</td>
                            <td>{{ $log->event_type }}</td>
                            <td>{{ $log->user?->user_code ?? 'System / Guest' }}</td>
                            <td>{{ $log->ip_address ?? '-' }}</td>
                            <td>{{ $log->detail }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">No security log entries match the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>

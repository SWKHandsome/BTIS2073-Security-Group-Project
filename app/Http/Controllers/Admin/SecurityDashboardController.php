<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IpLockout;
use App\Models\SecurityLog;
use App\Models\User;
use App\Services\LockoutService;
use App\Support\DisplayTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecurityDashboardController extends Controller
{
    public function __construct(
        private readonly LockoutService $lockoutService,
    ) {}

    /**
     * Display the IDS alerts, active lockouts, and filterable security audit logs.
     */
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);

        $logs = $this->buildFilteredLogsQuery($filters)
            ->paginate(10, ['*'], 'logs_page')
            ->withQueryString();

        $activeAccountLockouts = User::whereNotNull('locked_until')
            ->where('locked_until', '>', now())
            ->orderByDesc('locked_until')
            ->get();

        $activeIpLockouts = IpLockout::whereNotNull('locked_until')
            ->where('locked_until', '>', now())
            ->orderByDesc('locked_until')
            ->get();

        $criticalAlerts = SecurityLog::with('user')
            ->whereIn('severity', ['critical', 'warning'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(10, ['*'], 'alerts_page')
            ->withQueryString();

        $severityCounts = [
            'critical' => SecurityLog::where('severity', 'critical')->count(),
            'warning' => SecurityLog::where('severity', 'warning')->count(),
            'info' => SecurityLog::where('severity', 'info')->count(),
        ];

        $eventTypes = SecurityLog::query()
            ->select('event_type')
            ->distinct()
            ->orderBy('event_type')
            ->pluck('event_type');

        return view('admin.security-dashboard', [
            'admin' => $request->user(),
            'logs' => $logs,
            'activeAccountLockouts' => $activeAccountLockouts,
            'activeIpLockouts' => $activeIpLockouts,
            'criticalAlerts' => $criticalAlerts,
            'severityCounts' => $severityCounts,
            'eventTypes' => $eventTypes,
            'filters' => $filters,
        ]);
    }

    /**
     * Return filterable security audit logs as JSON for IDS dashboard polling.
     */
    public function logsJson(Request $request): JsonResponse
    {
        $filters = $this->extractFilters($request);

        $paginatedLogs = $this->buildFilteredLogsQuery($filters)
            ->paginate(10, ['*'], 'logs_page');

        $logs = $paginatedLogs->getCollection()
            ->map(fn (SecurityLog $log): array => [
                'id' => $log->id,
                'created_at' => DisplayTime::toIso8601($log->created_at),
                'created_at_display' => DisplayTime::format($log->created_at),
                'event_type' => $log->event_type,
                'severity' => $log->severity,
                'user_code' => $log->user?->user_code,
                'ip_address' => $log->ip_address,
                'detail' => $log->detail,
            ])
            ->values();

        return response()->json([
            'logs' => $logs,
            'pagination' => [
                'current_page' => $paginatedLogs->currentPage(),
                'last_page' => $paginatedLogs->lastPage(),
                'per_page' => $paginatedLogs->perPage(),
                'total' => $paginatedLogs->total(),
            ],
            'active_account_lockouts' => User::whereNotNull('locked_until')
                ->where('locked_until', '>', now())
                ->count(),
            'active_ip_lockouts' => IpLockout::whereNotNull('locked_until')
                ->where('locked_until', '>', now())
                ->count(),
        ]);
    }

    /**
     * Manually unlock an active IP lockout entry.
     */
    public function unlockIp(Request $request, IpLockout $ipLockout): RedirectResponse
    {
        $this->lockoutService->unlockIp($request->user(), $ipLockout, (string) $request->ip());

        return redirect()
            ->route('admin.security.index')
            ->with('status', "IP address {$ipLockout->ip_address} has been unlocked.");
    }

    /**
     * Stream filtered security logs as a downloadable CSV attachment.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $query = $this->buildFilteredLogsQuery($filters);

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['ID', 'Timestamp', 'Event Type', 'Severity', 'User Code', 'IP Address', 'Detail']);

            $query->chunk(200, function ($logs) use ($handle): void {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        (string) $log->id,
                        $this->sanitizeCsvCell(DisplayTime::toIso8601($log->created_at) ?? ''),
                        $this->sanitizeCsvCell($log->event_type),
                        $this->sanitizeCsvCell($log->severity),
                        $this->sanitizeCsvCell($log->user?->user_code ?? 'System / Guest'),
                        $this->sanitizeCsvCell($log->ip_address ?? ''),
                        $this->sanitizeCsvCell($log->detail ?? ''),
                    ]);
                }
            });

            fclose($handle);
        }, 'security-logs.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Extract and normalize query filters shared across index, JSON, and CSV endpoints.
     *
     * @return array{severity: string, event_type: string, ip_address: string}
     */
    private function extractFilters(Request $request): array
    {
        $severity = $request->query('severity');
        $eventType = $request->query('event_type');
        $ipAddress = $request->query('ip_address');

        return [
            'severity' => is_string($severity) ? strtolower(trim($severity)) : '',
            'event_type' => is_string($eventType) ? strtoupper(trim($eventType)) : '',
            'ip_address' => is_string($ipAddress) ? trim($ipAddress) : '',
        ];
    }

    /**
     * Build the filtered SecurityLog query ordered newest-first.
     *
     * @param  array{severity: string, event_type: string, ip_address: string}  $filters
     */
    private function buildFilteredLogsQuery(array $filters): Builder
    {
        $query = SecurityLog::with('user')
            ->latest('created_at')
            ->latest('id');

        if (in_array($filters['severity'], ['info', 'warning', 'critical'], true)) {
            $query->where('severity', $filters['severity']);
        }

        if ($filters['event_type'] !== '') {
            $query->where('event_type', $filters['event_type']);
        }

        if ($filters['ip_address'] !== '') {
            $query->where('ip_address', $filters['ip_address']);
        }

        return $query;
    }

    /**
     * Neutralize spreadsheet formula prefixes in exported CSV cells.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && preg_match('/^\s*[=+\-@]|^[\t\r]/', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }
}

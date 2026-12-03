# Admin Logs Pagination, Filter Alignment & Mock Inbox Red Dot Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Paginate both Security & IDS dashboard log sections at 10 items per page with page-aware polling, align the audit log filter bar buttons on desktop, and replace the `/otp` mock inbox count badge with a dismissible red dot.

**Architecture:** Laravel `LengthAwarePaginator` handles independent `alerts_page` and `logs_page` pagination in `SecurityDashboardController` and renders through a shared theme-aware Blade pagination template, while `resources/js/app.js` keeps 10-second log polling synced to `logs_page` and persists mock inbox dot dismissal per latest email ID in `sessionStorage`.

**Tech Stack:** Laravel 12 (PHP 8.2+), Blade + Tailwind CSS v4 (`--color-*` semantic tokens), vanilla ES modules (Vite), PHPUnit 11.

**Spec:** [docs/superpowers/specs/2026-12-03-final-admin-and-inbox-polish-design.md](../specs/2026-12-03-final-admin-and-inbox-polish-design.md)

## Global Constraints

- Fixed 10 items per page for both **Recent High-Severity Alerts** and **Security Audit Logs** (no page-size selector, no DB migrations).
- Filtered CSV export (`/admin/security/export`) continues streaming all matching records, unaffected by pagination.
- Strict CSP (`default-src 'self'; script-src 'self'`), zero inline `<script>` tags or `on*=` attributes, zero `&amp;amp;` double-escaped entities.
- WCAG AA contrast in both light and dark `[data-theme="dark"]` modes using semantic `--color-*` tokens and `>= 44px` (`min-h-11`) touch targets.
- Full PHPUnit suite and `npm run build` must pass after final edits.

## Review Focus

- Array or out-of-range pagination query params (`?alerts_page[]=1`, `?logs_page=-5`, `?logs_page=999`) must not throw 500 errors in `index()` or `logsJson()`.
- Navigating `alerts_page=2` and `logs_page=2` independently must preserve active filters (`severity`, `event_type`, `ip_address`) and never cross-reset the other list.
- 10-second polling in `initSecurityDashboardPolling()` must send the active `logs_page` query parameter so viewing page 2+ is never overwritten by page 1.
- Mock inbox red dot must render when `$emails` is non-empty, stay absent when `$emails` is empty, and dismiss safely even when `window.sessionStorage` throws in restricted browser modes.
- Security Audit Logs filter bar buttons must remain on a single bottom-aligned horizontal row on `lg+` viewports without wrapping `Export Filtered CSV` onto a second line.

---

### Task 1: Admin Security Dashboard Pagination (10/page), Polling Sync & Filter Alignment

**Files:**
- Create: `resources/views/components/ui/pagination.blade.php`
- Modify: `app/Http/Controllers/Admin/SecurityDashboardController.php`
- Modify: `resources/views/admin/security-dashboard.blade.php`
- Modify: `resources/js/app.js`
- Test: `tests/Feature/AdminPortalTest.php`

**Interfaces:**
- Consumes: `SecurityDashboardController::buildFilteredLogsQuery()` and `extractFilters()`
- Produces: `GET /admin/security?alerts_page=N&logs_page=M` and `GET /admin/security/logs?logs_page=M` returning `{ logs, pagination: { current_page, last_page, per_page, total }, active_account_lockouts, active_ip_lockouts }`

- [ ] **Step 1: Write the failing tests in `tests/Feature/AdminPortalTest.php`**

Add `test_security_dashboard_paginates_alerts_and_audit_logs_at_ten_per_page_with_polling_and_full_csv_export()` covering:
- Seeding 15 `warning`/`critical` alerts (`ALERT_PAGINATION_01`..`15`) and 15 `info` logs (`INFO_PAGINATION_01`..`15`), visiting `/admin/security` (`alerts_page=1`, `logs_page=1`), asserting 10 items per section on page 1 and 5 older items on `alerts_page=2` / `logs_page=2` independently.
- Asserting `GET /admin/security/logs?logs_page=2` returns at most 10 items and `pagination.current_page === 2`, `pagination.per_page === 10`.
- Asserting `GET /admin/security?alerts_page[]=bad&logs_page=999` returns 200 OK gracefully.
- Asserting `GET /admin/security/export?event_type=...` or filtered export returns all matching rows (> 10), not truncated to page size.
- Asserting `resources/views/admin/security-dashboard.blade.php` uses `lg:col-span-5` with `whitespace-nowrap` on filter action buttons and `resources/js/app.js` forwards `logs_page` in `buildQueryUrl()`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=test_security_dashboard_paginates_alerts_and_audit_logs_at_ten_per_page_with_polling_and_full_csv_export`
Expected: FAIL (currently `limit(15)` / `limit(100)` without `alerts_page`/`logs_page` pagination or `pagination` JSON key).

- [ ] **Step 3: Create themed pagination view `resources/views/components/ui/pagination.blade.php`**

Implement a responsive Blade pagination template compatible with Laravel's `$paginator` and `$elements`, styled with `--color-surface`, `--color-border-subtle`, `--color-ink-primary`, `--color-ink-muted`, `--color-accent-soft`, `--color-accent-ink`, and `min-h-11` touch targets.

- [ ] **Step 4: Update `SecurityDashboardController::index()` and `logsJson()`**

In `app/Http/Controllers/Admin/SecurityDashboardController.php`:
- Replace `$logs = $this->buildFilteredLogsQuery($filters)->limit(100)->get();` in `index()` with `->paginate(10, ['*'], 'logs_page')->withQueryString();`.
- Replace `$criticalAlerts = ...->limit(15)->get();` in `index()` with `->paginate(10, ['*'], 'alerts_page')->withQueryString();`.
- In `logsJson()`, replace `->limit(100)->get()` with `$paginatedLogs = $this->buildFilteredLogsQuery($filters)->paginate(10, ['*'], 'logs_page');`, map `$paginatedLogs->getCollection()`, and include `'pagination' => ['current_page' => $paginatedLogs->currentPage(), 'last_page' => $paginatedLogs->lastPage(), 'per_page' => $paginatedLogs->perPage(), 'total' => $paginatedLogs->total()]`.

- [ ] **Step 5: Update `resources/views/admin/security-dashboard.blade.php` and `resources/js/app.js`**

- In `resources/views/admin/security-dashboard.blade.php`:
  - Render `{{ $criticalAlerts->links('components.ui.pagination') }}` inside the Recent High-Severity Alerts card when `$criticalAlerts->hasPages()`.
  - Render `{{ $logs->links('components.ui.pagination') }}` below `#security-logs-table` when `$logs->hasPages()`.
  - Update `#security-filter-form` column spans: `sm:col-span-4 lg:col-span-2` (Severity), `sm:col-span-4 lg:col-span-3` (Event Type), `sm:col-span-4 lg:col-span-2` (IP Address), and `sm:col-span-12 lg:col-span-5 flex flex-wrap items-center gap-2 lg:flex-nowrap lg:justify-end` with `whitespace-nowrap` on the 3 action buttons.
- In `resources/js/app.js`:
  - Update `initSecurityDashboardPolling()` `buildQueryUrl()` to read `logs_page` from `new URLSearchParams(window.location.search)` and pass it through to `/admin/security/logs` when present and positive.

- [ ] **Step 6: Run `AdminPortalTest` to verify it passes**

Run: `php artisan test --filter=AdminPortalTest`
Expected: PASS

---

### Task 2: Mock Campus Inbox Red Dot Indicator & Session Dismissal

**Files:**
- Modify: `resources/views/auth/otp.blade.php`
- Modify: `resources/js/app.js`
- Test: `tests/Feature/AuthAndLockoutTest.php`

**Interfaces:**
- Consumes: `$emails` collection passed by `TwoFactorController::show()` to `resources/views/auth/otp.blade.php`
- Produces: `[data-mock-inbox-dot][data-latest-email-id]` element inside `[data-mock-inbox-toggle]` controlled by `initMockInboxPopover()` in `resources/js/app.js`

- [ ] **Step 1: Write/update failing test in `tests/Feature/AuthAndLockoutTest.php`**

In `test_mock_inbox_is_isolated_to_pending_2fa_session_and_five_wrong_otps_invalidates_challenge()` (or a dedicated test method `test_otp_mock_inbox_renders_dismissible_red_dot_instead_of_numeric_badge()`):
- Assert `/otp` response contains `data-mock-inbox-dot` and `data-latest-email-id="` with the latest `MockEmail` ID and `bg-red-600`, and does NOT contain the old `bg-sky-700` count badge.
- Assert when `MockEmail` rows for the pending user are deleted, `/otp` does NOT render `data-mock-inbox-dot`.
- Assert `resources/js/app.js` references `data-mock-inbox-dot` and `mock_inbox_seen_email_id`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=test_otp_mock_inbox_renders_dismissible_red_dot_instead_of_numeric_badge`
Expected: FAIL (`data-mock-inbox-dot` not found; `bg-sky-700` badge still present).

- [ ] **Step 3: Update `resources/views/auth/otp.blade.php` and `resources/js/app.js`**

- In `resources/views/auth/otp.blade.php`:
  Replace lines 21-25 numeric badge with:
  ```blade
  @if ($emails->isNotEmpty())
      <span
          data-mock-inbox-dot
          data-latest-email-id="{{ $emails->first()?->id }}"
          aria-hidden="true"
          class="absolute -right-0.5 -top-0.5 size-2.5 rounded-full bg-red-600 ring-2 ring-slate-900"
      ></span>
  @endif
  ```
- In `resources/js/app.js`:
  Update `initMockInboxPopover()` to:
  - Query `[data-mock-inbox-dot]` and read `data-latest-email-id`.
  - Check `window.sessionStorage.getItem('mock_inbox_seen_email_id')` inside `try/catch`; if it matches `latestEmailId`, add `hidden` class to the dot.
  - On `toggle` click, hide the dot immediately and store `latestEmailId` in `window.sessionStorage.setItem('mock_inbox_seen_email_id', latestEmailId)` inside `try/catch`.

- [ ] **Step 4: Run `AuthAndLockoutTest`, full test suite, and Vite production build**

Run: `php artisan test` and `npm run build`
Expected: All tests PASS with 0 failures, and `npm run build` compiles cleanly with 0 errors.

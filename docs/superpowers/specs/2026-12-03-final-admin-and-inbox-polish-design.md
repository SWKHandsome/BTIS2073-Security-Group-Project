# Admin Logs Pagination, Filter Alignment & Mock Inbox Red Dot — Short Design

**Date:** 2026-12-03
**Size:** Small change (3 scoped UI & controller adjustments; zero database schema changes)

## Intent & Scope

Keep the Security & IDS Dashboard compact as log volume grows, fix the right-side button alignment in the Security Audit Logs filter bar, and replace the numeric email counter on the `/otp` Mock Campus Inbox button with a dismissible red unread indicator dot.

## Goals, Non-Goals & Constraints

- **Goals:**
  - Paginate both **Recent High-Severity Alerts** and **Security Audit Logs** at a fixed 10 items per page.
  - Keep 10-second live polling synchronized with the active audit log page without resetting pagination.
  - Align all three filter-bar buttons (`Apply Filters`, `Reset`, `Export Filtered CSV`) cleanly with the three filter inputs on desktop.
  - Replace the numeric badge on the `/otp` mock inbox button with a red dot that disappears when clicked and stays dismissed until a newer mock email arrives.
- **Non-Goals / Anti-Goals:**
  - No database migrations (no `read_at` column on `mock_emails`), no user-selectable page size dropdown, and no truncation of CSV exports (filtered CSV export continues streaming all matching records).
- **Constraints:**
  - Strict CSP (`script-src 'self'`, zero inline scripts/handlers), WCAG AA contrast across light/dark semantic CSS tokens (`--color-*`), `>= 44px` (`min-h-11`) interactive targets, and full PHPUnit + `npm run build` verification.

## Approaches & Decisions

1. **Admin Two Logs Pagination (Fixed 10/page, Independent Query Params):**
   - **Approaches considered:** (a) Single shared `?page=` query param (rejected: paging alerts would jump audit logs too); (b) Distinct query params `alerts_page` and `logs_page` with `paginate(10, ..., ...)->withQueryString()` (chosen).
   - **How it works:**
     - `SecurityDashboardController::index()` uses `paginate(10, ['*'], 'alerts_page')->withQueryString()` for `$criticalAlerts` and `paginate(10, ['*'], 'logs_page')->withQueryString()` for `$logs`.
     - `SecurityDashboardController::logsJson()` paginates with `paginate(10, ['*'], 'logs_page')` so polling honors the active page and preserves `logs` JSON shape (`logs`, `active_account_lockouts`, `active_ip_lockouts`, plus pagination metadata if needed).
     - `initSecurityDashboardPolling()` in `resources/js/app.js` reads `logs_page` from `window.location.search` and appends it to `/admin/security/logs` requests.
     - Add a theme-aware pagination template (`resources/views/components/ui/pagination.blade.php`) using semantic `--color-*` tokens so pagination controls match light/dark themes.

2. **Security Audit Logs Filter Bar Alignment (`resources/views/admin/security-dashboard.blade.php`):**
   - **Root cause:** In `#security-filter-form`, the 3 inputs used `sm:col-span-3` each (9/12 cols), leaving only `sm:col-span-3` for 3 buttons, forcing `Export Filtered CSV` onto a second wrapped line and breaking vertical alignment.
   - **How it works:** Adjust responsive spans to `sm:col-span-4 lg:col-span-2` (Severity), `sm:col-span-4 lg:col-span-3` (Event Type), `sm:col-span-4 lg:col-span-2` (IP Address), and `sm:col-span-12 lg:col-span-5 flex flex-wrap items-center gap-2 lg:flex-nowrap lg:justify-end` with `whitespace-nowrap` on buttons so all inputs and actions stay aligned on one row on desktop (`lg+`).

3. **Mock Inbox Red Dot Indicator (Approach A — `sessionStorage` keyed by latest email ID):**
   - **Approaches considered:** (A) Client-side `sessionStorage` keyed by `$emails->first()?->id` (chosen: zero DB changes, hides immediately on click, stays hidden across reloads/wrong OTPs, reappears on Resend); (B) DB `read_at` migration + endpoint (rejected as unnecessary for a session-scoped demo inbox).
   - **How it works:**
     - In `resources/views/auth/otp.blade.php`, replace the blue count pill with a red dot (`data-mock-inbox-dot`, `data-latest-email-id="{{ $emails->first()?->id }}"`, `bg-red-600`, `size-2.5 rounded-full`) when `$emails->isNotEmpty()`.
     - In `initMockInboxPopover()` (`resources/js/app.js`), check `sessionStorage` (`mock_inbox_seen_email_id`) on load to hide the dot if already seen, and on toggle click hide the dot and save `data-latest-email-id` in `sessionStorage`.

## What's Left to the Builder

- Implement controller/JS/Blade changes, create the themed pagination component, update/add feature tests covering `alerts_page` / `logs_page` pagination (both HTML and JSON polling), filter layout/CSV export integrity, and `/otp` red dot markup, then run the full test suite and `npm run build`.

# Structured Campus Institutional Cards & Light/Dark Retheme Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Retheme the Secure Campus SSO & Student Portal into a Structured Campus Institutional Card System (`kpi-card`, `action-card`, `section-card`, `notice-card`) powered by a unified Light + Dark semantic token system in `resources/css/app.css`.

**Architecture:** All visual tokens (surfaces, ink, borders, brand navy/blue, shadows, radii, status severities) live as CSS custom properties in `resources/css/app.css` with Light mode defaults, `:root[data-theme="dark"]` overrides, and `@media (prefers-color-scheme: dark)` fallback. CSP-safe Light/Dark toggling and semantic live-polled IDS badge classes live in `resources/js/app.js`, while reusable anonymous Blade components under `resources/views/components/ui/` enforce consistent card structure across all 19 active views.

**Tech Stack:** Laravel 12, Blade Templates, Tailwind CSS v4 (`@tailwindcss/vite`), Vite 6, Vanilla ES Module JS, PHPUnit 11.

**Spec:** `docs/superpowers/specs/2026-12-02-institutional-cards-retheme-design.md`

## Global Constraints

- Preserve all controllers, services, policies, routes, database schema, validation rules, CSRF tokens, form `name`/`id` attributes, and `data-*` JS hooks (`data-nav-toggle`, `data-nav-menu`, `data-password-toggle`, `data-confirm`, `data-otp-input`, `data-mock-inbox-toggle`, `data-mock-inbox-popover`, `data-mock-inbox-close`).
- Strict CSP compliance (`SecurityHeadersMiddleware`): `default-src 'self'; script-src 'self'`; zero inline `<script>` tags, zero `on*=` attributes, zero external CDNs/fonts.
- Keep `resources/views/welcome.blade.php` untouched (unused route `/`).
- Minimum `44x44px` (`min-h-11`) touch targets on interactive buttons/links/inputs, visible `:focus-visible` outlines (`>= 3:1` UI contrast), `>= 4.5:1` text contrast in both Light and Dark modes, and `prefers-reduced-motion` support.
- Status/severity indicators always pair color with explicit text labels (and optional icons), never color alone.

## Review Focus

- **Dark mode Flash / Initial Load under Strict CSP:** Verify `@media (prefers-color-scheme: dark)` applies to `:root:not([data-theme="light"])` so OS-dark users do not flash light before `app.js` executes, while `localStorage.getItem('campus_theme')` overrides OS preference cleanly once loaded.
- **Live-Polled IDS Rows in Dark Mode:** `resources/js/app.js` creates `<tr>` and severity `<span>` elements dynamically via `createElement`; if any hardcoded `bg-white`/`text-slate-*`/`bg-red-50` strings remain in JS, polled rows will render glaring light boxes in Dark Mode.
- **Popover & Table Contrast / Horizontal Overflow:** Anchored Mock Inbox popover (`auth/otp.blade.php`), `profile.blade.php` phone alignment (`min-h-11` labels + `h-11` inputs), and wide admin tables (`users.blade.php`, `security-dashboard.blade.php`) must preserve readability and horizontal scroll wrappers in both modes.
- **Worktree Asset & Test Isolation:** `.worktrees/ui-retheme` must compile its own `public/build/manifest.json` (`npm.cmd run build`) and run `php artisan test` cleanly against its own working tree without mutating `main`.
- **No Unintended Copy/Assertion Breakage:** Existing PHPUnit Feature tests assert specific text/status/redirects (e.g., `One-Time Activation Credentials`, `2FA`, `403`, error summaries); keep semantic copy intact.

---

### Task 1: Worktree Verification, Semantic Light/Dark Token System & JS Theme Controller

**Files:**
- Modify: `.worktrees/ui-retheme/resources/css/app.css:1-54`
- Modify: `.worktrees/ui-retheme/resources/js/app.js:1-316`
- Test: `.worktrees/ui-retheme/tests/Feature/ThemeAndCardRethemeTest.php` (create)

**Interfaces:**
- Produces CSS tokens & utility classes in `resources/css/app.css`:
  - Custom properties: `--color-canvas`, `--color-surface`, `--color-surface-elevated`, `--color-surface-header`, `--color-surface-subtle`, `--color-nav-shell`, `--color-nav-border`, `--color-ink-primary`, `--color-ink-secondary`, `--color-ink-muted`, `--color-border-subtle`, `--color-border-strong`, `--color-accent`, `--color-accent-hover`, `--color-accent-ink`, `--color-accent-soft`, `--color-focus-ring`, `--shadow-card`, `--shadow-card-hover`, `--shadow-popover`, `--radius-card`, `--radius-control`.
  - Semantic classes: `.ui-card`, `.ui-card-interactive`, `.ui-card-header`, `.ui-input`, `.ui-btn-primary`, `.ui-btn-secondary`, `.ui-btn-danger`, `.ui-badge`, `.ui-badge--info`, `.ui-badge--success`, `.ui-badge--warning`, `.ui-badge--critical`, `.ui-badge--neutral`, `.ui-alert--success`, `.ui-alert--critical`, `.ui-alert--warning`, `.idle-badge--warning`.
- Produces JS initializer in `resources/js/app.js`:
  - `initThemeToggle()` wiring `[data-theme-toggle]` buttons, `localStorage` (`campus_theme`), and `document.documentElement.dataset.theme` (`'light' | 'dark'`).
  - Updated `SEVERITY_BADGE_MAP`, `DEFAULT_BADGE_CLASS`, `appendSecurityLogRow()`, and `initIdleCountdown()` using semantic CSS classes.

- [ ] **Step 1: Prepare worktree dependencies & verify baseline test suite**

Run inside `c:\Github\BTIS2073-Security-Group-Project\.worktrees\ui-retheme` (linking or copying `.env`, `vendor`, `node_modules` if missing without committing untracked files):
```powershell
php artisan test
npm.cmd run build
```
Expected: All 54 existing tests pass and Vite emits `public/build/manifest.json`.

- [ ] **Step 2: Write failing feature test `tests/Feature/ThemeAndCardRethemeTest.php`**

Assert:
- `GET /login` and authenticated `GET /dashboard` include `[data-theme-toggle]` controls (`data-theme-toggle`), zero inline `<script>` tags, and zero `on*=` attributes.
- `GET /dashboard` (as student and as admin) and `GET /admin/security` render structured card semantic markers (`data-ui-card="section"`, `data-ui-card="kpi"`, `data-ui-card="action"`, `data-ui-card="notice"`).
- Built CSS in `public/build/manifest.json` contains `--color-canvas` and `[data-theme="dark"]` (verified via reading built CSS file in test or separate check).

- [ ] **Step 3: Run the new test to verify it fails**

Run: `php artisan test --filter=ThemeAndCardRethemeTest`
Expected: FAIL because `data-theme-toggle` and `data-ui-card` markers do not exist yet.

- [ ] **Step 4: Implement semantic Light + Dark token system in `resources/css/app.css`**

Define:
- `@custom-variant dark (&:where([data-theme="dark"], [data-theme="dark"] *));`
- `:root` Light tokens (`#F8FAFC` canvas, `#FFFFFF` surface, `#F1F5F9` header tint, `#0F172A` nav shell & primary ink, `#0369A1` accent, `#075985` accent-hover, `#E2E8F0` / `#CBD5E1` borders) and `:root[data-theme="dark"]` + `@media (prefers-color-scheme: dark) { :root:not([data-theme="light"]) }` Dark tokens (`#090F1D` canvas, `#0F172A` surface, `#162033` elevated, `#162238` header tint, `#060B16` nav shell, `#F1F5F9` / `#CBD5E1` / `#94A3B8` ink, `#0284C7` accent fill, `#38BDF8` accent ink & focus ring).
- Reusable semantic component classes (`.ui-card`, `.ui-card-interactive`, `.ui-card-header`, `.ui-input`, `.ui-btn-primary`, `.ui-btn-secondary`, `.ui-btn-danger`, `.ui-badge--*`, `.ui-alert--*`, `.idle-badge--warning`) with `min-height: 2.75rem` on interactive controls and `prefers-reduced-motion` safety.

- [ ] **Step 5: Implement `initThemeToggle()` and semantic IDS/countdown classes in `resources/js/app.js`**

- Read `localStorage.getItem('campus_theme')`, fall back to `window.matchMedia('(prefers-color-scheme: dark)').matches`, apply `document.documentElement.dataset.theme` and `colorScheme`, and update `[data-theme-toggle]` `aria-pressed`, `aria-label`, and sun/moon icon visibility (`[data-theme-icon-sun]`, `[data-theme-icon-moon]`, `[data-theme-label]`).
- Replace hardcoded light classes in `SEVERITY_BADGE_MAP`, `DEFAULT_BADGE_CLASS`, `appendSecurityLogRow()` (`td` / `tr` classes), and `initIdleCountdown()` warning toggle with semantic classes (`ui-badge--*`, `ui-table-row`, `idle-badge--warning`).

- [ ] **Step 6: Run `npm.cmd run build` and verify CSS/JS compile cleanly**

Run: `npm.cmd run build`
Expected: PASS, generating `public/build/manifest.json` with updated CSS/JS bundles.

- [ ] **Step 7: Commit Task 1**

```bash
git add resources/css/app.css resources/js/app.js tests/Feature/ThemeAndCardRethemeTest.php
git commit -m "feat(ui): add light/dark semantic tokens and CSP-safe theme toggle"
```

---

### Task 2: Reusable Institutional Blade Card & Badge Components (`resources/views/components/ui/`)

**Files:**
- Create: `.worktrees/ui-retheme/resources/views/components/ui/kpi-card.blade.php`
- Create: `.worktrees/ui-retheme/resources/views/components/ui/action-card.blade.php`
- Create: `.worktrees/ui-retheme/resources/views/components/ui/section-card.blade.php`
- Create: `.worktrees/ui-retheme/resources/views/components/ui/notice-card.blade.php`
- Create: `.worktrees/ui-retheme/resources/views/components/ui/badge.blade.php`
- Create: `.worktrees/ui-retheme/resources/views/components/ui/empty-state.blade.php`

**Interfaces:**
- Consumes: Task 1 semantic CSS tokens & `.ui-card*`, `.ui-badge*` classes.
- Produces Blade component contracts:
  - `<x-ui.badge tone="info|success|warning|critical|neutral">`
  - `<x-ui.kpi-card label="..." value="..." value-id="..." caption="..." tone="accent|critical|warning|success|neutral" href="..." link-label="...">` with `icon` slot
  - `<x-ui.action-card href="..." title="..." description="..." category="..." tone="accent|navy">` with `icon` slot
  - `<x-ui.section-card title="..." subtitle="..." tone="default|warning|critical" padding="normal|none">` with optional `icon`, `badge`, `headerActions`, `footer` slots
  - `<x-ui.notice-card title="..." badge="..." badge-tone="info|warning|critical|success" author="..." timestamp="..." tone="accent|warning|critical">` with optional `footer` slot
  - `<x-ui.empty-state message="..." />` with optional `icon` slot
- All card components emit `data-ui-card="kpi|action|section|notice"` on their root container.

- [ ] **Step 1: Create `badge.blade.php` and `empty-state.blade.php`**

Use semantic `.ui-badge` variants (`info`, `success`, `warning`, `critical`, `neutral`) and semantic border/surface tokens for dashed empty states.

- [ ] **Step 2: Create `kpi-card.blade.php`**

Render top `3px` semantic accent bar, `40x40px` soft icon well, uppercase label, `tabular-nums` value (preserving optional `id="{{ $valueId }}"` for `#active-account-lockout-count` and `#active-ip-lockout-count`), helper caption, and optional `min-h-11` footer action link.

- [ ] **Step 3: Create `action-card.blade.php`**

Render interactive `<a href="{{ $href }}">` with `.ui-card-interactive`, `40x40px` icon well, category tag, bold title, description, and subtle right-arrow hover slide (`group-hover:translate-x-0.5 motion-reduce:transform-none`).

- [ ] **Step 4: Create `section-card.blade.php` and `notice-card.blade.php`**

- `section-card`: Tinted `.ui-card-header` band (icon well + title + subtitle + `badge`/`headerActions` slots) + clean content body (`p-6` or `p-0` for tables via `padding="none"`) + optional separated `footer` slot.
- `notice-card`: Left `4px` semantic accent bar, header row with title & `<x-ui.badge>`, prose body, separated metadata footer (`author` + monospace `timestamp`), plus optional `footer` slot for admin edit/delete forms.

- [ ] **Step 5: Verify Blade syntax compiles cleanly**

Run: `php artisan view:clear; php artisan view:cache`
Expected: All component views compile without Blade syntax errors.

- [ ] **Step 6: Commit Task 2**

```bash
git add resources/views/components/ui/
git commit -m "feat(ui): create structured institutional card and badge Blade components"
```

---

### Task 3: Layouts & Authentication / Error Views

**Files:**
- Modify: `.worktrees/ui-retheme/resources/views/layouts/app.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/layouts/guest.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/auth/login.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/auth/activate.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/auth/otp.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/auth/mock-inbox.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/errors/403.blade.php`

**Interfaces:**
- Consumes: Task 1 tokens, `[data-theme-toggle]`, Task 2 `<x-ui.section-card>`, `<x-ui.badge>`, `<x-ui.notice-card>`, `<x-ui.empty-state>`.

- [ ] **Step 1: Update `layouts/app.blade.php` and `layouts/guest.blade.php`**

- Apply `--color-canvas`, `--color-nav-shell`, `--color-surface`, `--color-ink-*`, `--color-border-*` tokens across header, secondary nav bar, flash/error banners (`.ui-alert--success` / `.ui-alert--critical`), and footer.
- Add `min-h-11` `[data-theme-toggle]` button (`Sun` / `Moon` inline SVGs with `aria-hidden="true"`, `aria-pressed="false"`, `aria-label="Toggle color theme"`) to both headers.
- Preserve all existing nav routes, idle countdown `#session-idle-countdown`, mobile `[data-nav-toggle]` / `[data-nav-menu]`, and `@yield('header-actions')`.

- [ ] **Step 2: Migrate `auth/login.blade.php`, `auth/activate.blade.php`, `auth/otp.blade.php`, `auth/mock-inbox.blade.php`, and `errors/403.blade.php`**

- Wrap auth panels in `<x-ui.section-card>` with institutional shield/key/lock icon wells and security pills (`Institutional SSO`, `Account Activation`, `2FA Verification`, `Session-Isolated Demo Mailbox`, `HTTP 403`).
- Convert all form inputs, locked read-only fields (`activate.blade.php`), OTP code input, floating Mock Inbox popover (`otp.blade.php` preserving `[data-mock-inbox-toggle]`, `[data-mock-inbox-popover]`, `[data-mock-inbox-close]`), and buttons to `.ui-input` / `.ui-btn-primary` / `.ui-btn-secondary` semantic tokens.

- [ ] **Step 3: Build & run auth/security tests**

Run:
```powershell
npm.cmd run build
php artisan test tests/Feature/AuthAndLockoutTest.php tests/Feature/ActivationTest.php tests/Feature/SecurityHardeningTest.php
```
Expected: All pass.

- [ ] **Step 4: Commit Task 3**

```bash
git add resources/views/layouts/ resources/views/auth/ resources/views/errors/
git commit -m "feat(ui): retheme layouts, auth flow, and 403 page with light/dark tokens"
```

---

### Task 4: Core Portal Views (`dashboard`, `profile`, `announcements`)

**Files:**
- Modify: `.worktrees/ui-retheme/resources/views/dashboard.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/profile.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/announcements.blade.php`

**Interfaces:**
- Consumes: Task 2 `<x-ui.section-card>`, `<x-ui.kpi-card>`, `<x-ui.action-card>`, `<x-ui.notice-card>`, `<x-ui.badge>`, `<x-ui.empty-state>`.

- [ ] **Step 1: Migrate `dashboard.blade.php`**

- Account Summary -> `<x-ui.section-card>` with role/ID/programme `<x-ui.badge>` pills and quick actions.
- Student quick overview -> 2-column `<x-ui.kpi-card>` pair (`Enrolled Courses` & `Published Grades` with `View Timetable` / `View Grades` footer links).
- Admin quick links -> 4-column `<x-ui.action-card>` grid (`User Management`, `Course Management`, `Manage Announcements`, `Security & IDS Dashboard`) with distinct SVG icons and categories.
- Latest announcements -> `<x-ui.section-card>` wrapping `<x-ui.notice-card>` items (or `<x-ui.empty-state>`).

- [ ] **Step 2: Migrate `profile.blade.php`**

- Convert Identity & Encrypted PII (`AES-256-GCM` badge), Update Phone Number (preserving `flex min-h-11 items-center` label + `h-11` input alignment), and Update Password (`Argon2id` badge + `[data-password-toggle]`) into `<x-ui.section-card>` panels with semantic `<dl>` dividers and `.ui-input` / `.ui-btn-*` classes.

- [ ] **Step 3: Migrate `announcements.blade.php`**

Render `<x-ui.notice-card>` list (or `<x-ui.empty-state>`).

- [ ] **Step 4: Run StudentPortalAndIdorTest**

Run: `php artisan test tests/Feature/StudentPortalAndIdorTest.php`
Expected: All pass.

- [ ] **Step 5: Commit Task 4**

```bash
git add resources/views/dashboard.blade.php resources/views/profile.blade.php resources/views/announcements.blade.php
git commit -m "feat(ui): retheme dashboard, profile, and announcements with institutional cards"
```

---

### Task 5: Student & Lecturer Views

**Files:**
- Modify: `.worktrees/ui-retheme/resources/views/student/timetable.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/student/grades.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/student/grade-detail.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/lecturer/courses.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/lecturer/course-grades.blade.php`

**Interfaces:**
- Consumes: Task 2 `<x-ui.section-card>`, `<x-ui.badge>`, `<x-ui.empty-state>`.

- [ ] **Step 1: Migrate `student/timetable.blade.php`, `student/grades.blade.php`, and `student/grade-detail.blade.php`**

- Context summary strips + table containers wrapped in `<x-ui.section-card padding="none">` with `--color-surface-header` `<thead>`, semantic row hover, `<x-ui.badge>` for grade letters and counts, and `<x-ui.section-card>` for `grade-detail.blade.php`.

- [ ] **Step 2: Migrate `lecturer/courses.blade.php` and `lecturer/course-grades.blade.php`**

- Assigned course list and inline score grading table wrapped in `<x-ui.section-card padding="none">` with semantic `.ui-input` (`min-h-11 w-24`) and `.ui-btn-primary` buttons.

- [ ] **Step 3: Run Lecturer & Student feature tests**

Run: `php artisan test tests/Feature/LecturerGradingTest.php tests/Feature/StudentPortalAndIdorTest.php`
Expected: All pass.

- [ ] **Step 4: Commit Task 5**

```bash
git add resources/views/student/ resources/views/lecturer/
git commit -m "feat(ui): retheme student and lecturer views with semantic tables and cards"
```

---

### Task 6: Admin & Security IDS Views, `MASTER.md`, and Full Verification

**Files:**
- Modify: `.worktrees/ui-retheme/resources/views/admin/users.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/admin/courses.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/admin/announcements.blade.php`
- Modify: `.worktrees/ui-retheme/resources/views/admin/security-dashboard.blade.php`
- Modify: `.worktrees/ui-retheme/design-system/secure-campus-sso/MASTER.md`
- Modify: `.worktrees/ui-retheme/tests/Feature/ThemeAndCardRethemeTest.php`

**Interfaces:**
- Preserves all JS polling IDs/attributes (`#security-logs-last-updated`, `#active-account-lockout-count`, `#active-ip-lockout-count`, `#security-logs-tbody`, `#security-logs-empty`, `[data-security-poll-url]`, `data-confirm`).

- [ ] **Step 1: Migrate `admin/users.blade.php` and `admin/courses.blade.php`**

- Convert Provisioned Account Credentials alert (`role="status"`) to `<x-ui.section-card tone="warning">` with dark-mode-safe inner credential wells (`--color-surface` / `--color-border-strong`).
- Convert Provision New Campus Account, Create New Course, and User/Course directory tables into `<x-ui.section-card>` panels with `<x-ui.badge>` status/role pills and `.ui-btn-*` action buttons (`Reissue Code`, `Ban`, `Unban`, `Unlock`).

- [ ] **Step 2: Migrate `admin/announcements.blade.php` and `admin/security-dashboard.blade.php`**

- `admin/announcements.blade.php`: Publish form `<x-ui.section-card>` + editable `<x-ui.notice-card>` stream.
- `admin/security-dashboard.blade.php`: 5-column `<x-ui.kpi-card>` IDS metrics (`critical`, `warning`, `success`, `neutral`, `neutral`), Account/IP lockout `<x-ui.section-card padding="none">` tables, filter & CSV export `<x-ui.section-card>`, and real-time security log `<x-ui.section-card padding="none">` preserving `#security-logs-tbody`.

- [ ] **Step 3: Update `design-system/secure-campus-sso/MASTER.md`**

Document the Light + Dark semantic token table, CSP-safe switching architecture, and 4-card institutional taxonomy.

- [ ] **Step 4: Build assets and run full PHPUnit suite**

Run:
```powershell
npm.cmd run build
php artisan test
```
Expected: `npm.cmd run build` succeeds; all 55+ tests pass (`0` failures).

- [ ] **Step 5: Audit remaining hardcoded styles & verify responsive/accessibility rules**

Search `resources/views/` (excluding `welcome.blade.php`) and `resources/js/app.js` for any remaining raw `bg-white`, `bg-slate-`, `text-slate-`, `border-slate-`, `bg-sky-`, `text-sky-` classes and fix or document intentional exceptions (e.g., constant dark-navy header bar text).

- [ ] **Step 6: Commit Task 6**

```bash
git add resources/views/admin/ design-system/secure-campus-sso/MASTER.md tests/Feature/ThemeAndCardRethemeTest.php
git commit -m "feat(ui): complete admin/IDS retheme, design docs, and full test verification"
```

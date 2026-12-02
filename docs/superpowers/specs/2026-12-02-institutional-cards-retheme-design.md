# Structured Campus Institutional Cards & Light/Dark Retheme — Design Document

**Date:** 2026-12-02  
**Branch / Worktree:** `feat/ui-retheme` (`.worktrees/ui-retheme`)  
**Stack:** Laravel 12 + Blade Templates + Tailwind CSS v4 (`@tailwindcss/vite`) + Vite + Vanilla JS (`resources/js/app.js`)

---

## 1. Intent & Why

The Secure Campus SSO & Student Portal currently uses an authoritative light-only navy aesthetic (`#0F172A` / `#1E3A8A` / `#0369A1` on `#F8FAFC`), documented in `design-system/secure-campus-sso/MASTER.md`. However, in the existing Blade templates:

1. **Functional cards lack role differentiation:** KPI metrics, clickable navigation shortcuts, multi-field forms, and institutional notices all share nearly identical flat `rounded-2xl border border-slate-200 bg-white` boxes.
2. **Weak visual hierarchy & affordance:** Clickable admin shortcut cards on `/dashboard` lack icons, category labels, and interactive hover cues; student metric cards squeeze numbers and buttons into plain rows; IDS severity cards rely mainly on subtle 1px borders; announcement cards nest gray boxes inside white boxes.
3. **Hardcoded colors & light-only lock-in:** Most Blade views and `resources/js/app.js` hardcode light-only `slate-*` / `sky-*` / `red-*` / `amber-*` / `emerald-*` utilities rather than consuming semantic tokens, and there is no Dark Mode support.

This project keeps the **deep-navy campus institutional identity** while upgrading all functional cards into a **Structured Institutional Card System** backed by a single **Light + Dark semantic token system** in `resources/css/app.css`.

---

## 2. Goals, Non-Goals, and Anti-Goals

### Goals
- **Single Semantic Token Architecture (`resources/css/app.css`):** Define semantic CSS custom properties (surfaces, text ink, borders, brand/accent & hover states, focus ring, radii, elevation shadows, and status/severity pairs) supporting both Light and Dark modes without duplicating styles or creating a parallel theme system.
- **CSP-Safe Light/Dark Mode Switching:** Support explicit `Light` / `Dark` toggling from both `layouts/app.blade.php` and `layouts/guest.blade.php` headers (`localStorage` persistence + `prefers-color-scheme: dark` CSS fallback when no explicit preference is saved), implemented purely via `resources/js/app.js` and CSS (zero inline `<script>` or `on*=` attributes).
- **4-Template Institutional Card Taxonomy (`resources/views/components/ui/`):**
  1. **KPI / Metric Card (`<x-ui.kpi-card>`):** Top `3px` semantic accent bar, tinted `40x40px` icon well, `tabular-nums` primary figure, contextual helper caption, and optional footer link.
  2. **Interactive Action / Nav Card (`<x-ui.action-card>`):** Icon well, category pill, bold title, concise description, and animated right-arrow hover affordance with border + elevated shadow feedback (`motion-reduce` respected).
  3. **Sectioned Form / Panel Card (`<x-ui.section-card>`):** Distinct tinted header band (`--bg-surface-header`) containing icon, title, subtitle, and optional right-side security/status pill (e.g., `AES-256-GCM`, `Argon2id`, `SHA-256`), separated cleanly from the form/table body.
  4. **Notice / Record Card (`<x-ui.notice-card>`):** Left `4px` institutional/semantic accent stripe, structured title + category badge row, readable body (`max-w-prose`), and separated metadata footer bar (author + monospace timestamp).
- **Supporting Semantic Primitives:** `<x-ui.badge>` (status/role/severity pills with text + optional icon, never color alone) and `<x-ui.empty-state>`.
- **Component-by-Component Migration:** Update all active Blade views and `resources/js/app.js` (including dynamic IDS log polling rows, severity badges, and idle countdown warning states) to consume the semantic tokens and shared card primitives.
- **Update Design System Reference:** Sync `design-system/secure-campus-sso/MASTER.md` with the Light/Dark tokens and card taxonomy.

### Non-Goals
- No changes to controllers, services, policies, routes, database schema, validation rules, or business logic.
- No changes to form `name`, `id`, CSRF/method fields, `data-*` JS hooks, or security middleware (`SecurityHeadersMiddleware` CSP policy stays unchanged).
- `resources/views/welcome.blade.php` is unused (`/` redirects to `/login` or `/dashboard` in `routes/web.php`) and will not be modified.
- No external font CDNs, external icon/CSS frameworks, or React migration.

### Anti-Goals
- Do not introduce inline `<script>` blocks or `onclick=`/`onchange=` attributes (strictly forbidden by `SecurityHardeningTest`).
- Do not maintain a second CSS file or parallel utility theme alongside `resources/css/app.css`.
- Do not use color alone for IDS severities or account statuses.
- Do not allow Light or Dark contrast to fall below WCAG AA (`>= 4.5:1` for text, `>= 3:1` for UI borders/focus rings) or shrink interactive touch targets below `44x44px` (`min-h-11`).

---

## 3. Approaches Considered

1. **Approach 1 — Structured Campus Institutional Card System (Selected):** Keep `#F8FAFC` light canvas and `#0F172A` / `#0369A1` campus navy identity, extract shared semantic tokens + 4 purposeful card templates (`kpi-card`, `action-card`, `section-card`, `notice-card`) + Light/Dark mode tokens, and migrate every active view cleanly.
2. **Approach 2 — Executive Navy Hero + Bento Grid:** Make the Dashboard identity card dark-navy gradient even in Light mode with asymmetric Bento spans. Rejected in favor of Approach 1 so all portal pages benefit equally from structured cards without creating one-off hero token exceptions.
3. **Approach 3 — Minimal Surface Polish:** Keep flat uniform card markup and only swap CSS variables. Rejected because it does not solve card role ambiguity or hierarchy weaknesses.

---

## 4. Technical & Visual Design Details

### 4.1 Semantic Token Architecture (`resources/css/app.css`)

Tailwind CSS v4 `@theme` and `:root` custom properties will expose semantic tokens so Blade components and CSS utility classes automatically adapt between Light and Dark modes:

| Semantic Token | Light Mode Value | Dark Mode Value | Role |
|---|---|---|---|
| `--color-canvas` | `#F8FAFC` | `#090F1D` | Page background canvas |
| `--color-surface` | `#FFFFFF` | `#0F172A` | Primary card / table / auth panel background |
| `--color-surface-elevated` | `#FFFFFF` | `#162033` | Floating popovers (Mock Inbox), elevated hover cards |
| `--color-surface-header` | `#F1F5F9` | `#162238` | Section card header bands & table `<thead>` |
| `--color-surface-subtle` | `#F8FAFC` | `#111C2E` | Recessed wells, code/ID wells, row hover tint |
| `--color-nav-shell` | `#0F172A` | `#060B16` | Institutional top bar (always deep navy) |
| `--color-nav-border` | `#1E293B` | `#1E293B` | Top bar divider |
| `--color-ink-primary` | `#0F172A` | `#F1F5F9` | Headings, strong values (`>= 14:1` contrast) |
| `--color-ink-secondary` | `#334155` | `#CBD5E1` | Body copy, table cells (`>= 9:1` contrast) |
| `--color-ink-muted` | `#475569` | `#94A3B8` | Labels, metadata, helper text (`>= 5.5:1` contrast) |
| `--color-border-subtle` | `#E2E8F0` | `#1E293B` | Card borders, table dividers |
| `--color-border-strong` | `#64748B` | `#64748B` | Form inputs, secondary button borders (`>= 3:1` UI contrast) |
| `--color-accent` | `#0369A1` | `#0369A1` | Primary solid CTA fill (`#FFFFFF` text >= 5.9:1) |
| `--color-accent-hover` | `#075985` | `#075985` | Primary CTA hover fill |
| `--color-accent-ink` | `#0369A1` | `#38BDF8` | Text links, course codes, icon foregrounds |
| `--color-accent-soft` | `#E0F2FE` | `rgba(14, 165, 233, 0.14)` | Icon wells, active nav pill, info badges |
| `--color-focus-ring` | `#0369A1` | `#38BDF8` | `:focus-visible` 2px outline with 2px offset |

**Semantic Status Tokens (each paired with text + icon/shape):**
- **Info / Role:** Light `#1E40AF` on `#EFF6FF` (`#BFDBFE` border) | Dark `#93C5FD` on `rgba(30, 64, 175, 0.24)` (`rgba(59, 130, 246, 0.35)` border)
- **Success / Active / Grade:** Light `#065F46` on `#ECFDF5` (`#A7F3D0` border) | Dark `#6EE7B7` on `rgba(6, 95, 70, 0.28)` (`rgba(16, 185, 129, 0.35)` border)
- **Warning / Pending / Caution:** Light `#92400E` on `#FFFBEB` (`#FDE68A` border) | Dark `#FCD34D` on `rgba(146, 64, 14, 0.28)` (`rgba(245, 158, 11, 0.35)` border)
- **Critical / Locked / Banned:** Light `#991B1B` on `#FEF2F2` (`#FECACA` border) | Dark `#FCA5A5` on `rgba(153, 27, 27, 0.30)` (`rgba(239, 68, 68, 0.40)` border)
- **Destructive Solid CTA:** Light `#FFFFFF` on `#DC2626` (hover `#B91C1C`) | Dark `#FFFFFF` on `#DC2626` (hover `#EF4444` with dark/white verified contrast — keep `#B91C1C` base / `#991B1B` or `#DC2626` hover so `#FFFFFF` text stays >= 4.8:1 in both modes)

**Radii & Shadows:**
- `--radius-card: 1rem` (`16px`), `--radius-control: 0.5rem` (`8px`), `--radius-pill: 9999px`
- `--shadow-card` (subtle crisp hairline lift in Light; clean border + deep ambient shadow in Dark) and `--shadow-card-hover` (noticeable elevation on interactive `action-card` hover).

### 4.2 CSP-Safe Theme Switching & `resources/js/app.js`

- CSS activation supports both manual selection (`html[data-theme="dark"]` / `html[data-theme="light"]`) and OS default fallback (`@media (prefers-color-scheme: dark)` applied to `:root:not([data-theme="light"])`), avoiding flash on OS-dark browsers without needing an inline `<script>` in `<head>`.
- `resources/js/app.js` adds `initThemeToggle()`:
  - Reads `localStorage.getItem('campus_theme')` (`'light' | 'dark'`), falling back to `window.matchMedia('(prefers-color-scheme: dark)').matches`.
  - Sets `document.documentElement.dataset.theme` and `document.documentElement.style.colorScheme`.
  - Wires `[data-theme-toggle]` button(s) in `layouts/app.blade.php` and `layouts/guest.blade.php` (`min-h-11`, `aria-pressed`, sun/moon SVG swap, accessible label).
- `resources/js/app.js` replaces hardcoded light-only Tailwind class strings in `SEVERITY_BADGE_MAP`, `DEFAULT_BADGE_CLASS`, and `initIdleCountdown()` with semantic CSS classes (`.ui-badge--critical`, `.ui-badge--warning`, `.ui-badge--info`, `.ui-badge--neutral`, `.idle-badge--warning`) defined in `resources/css/app.css`, ensuring live-polled IDS rows adapt seamlessly to Light/Dark mode.

### 4.3 View Inventory & Card Mapping

| View Group | Files | Card / Layout Upgrades |
|---|---|---|
| **Layouts** | `layouts/app.blade.php`, `layouts/guest.blade.php` | Semantic tokens, deep-navy header + theme toggle button, light/dark secondary nav bar, alert/flash banners (`role="status"` / `role="alert"`), footer |
| **Shared Components** | `components/ui/{kpi-card,action-card,section-card,notice-card,badge,empty-state}.blade.php` | Reusable anonymous Blade components enforcing consistent spacing, borders, focus rings, icon wells, and Light/Dark tokens |
| **Auth Flow** | `auth/login.blade.php`, `auth/activate.blade.php`, `auth/otp.blade.php`, `auth/mock-inbox.blade.php`, `errors/403.blade.php` | Sectioned institutional auth cards (`section-card` style header + security badge), accessible inputs/toggles, dark-mode-safe floating Mock Inbox popover and OTP digit/code wells |
| **Core Portal** | `dashboard.blade.php`, `profile.blade.php`, `announcements.blade.php` | `dashboard`: identity `section-card` + student `kpi-card` pair + admin `action-card` 4-grid + `notice-card` feed; `profile`: `section-card` for PII (`AES-256-GCM` badge), Phone Update, and Password Update (`Argon2id` badge); `announcements`: `notice-card` stream |
| **Student & Lecturer** | `student/timetable.blade.php`, `student/grades.blade.php`, `student/grade-detail.blade.php`, `lecturer/courses.blade.php`, `lecturer/course-grades.blade.php` | Context summary `section-card` / strip, semantic data table containers with `--color-surface-header` headers, grade letter `badge`, `notice-card`/`section-card` grade breakdown |
| **Admin & IDS** | `admin/users.blade.php`, `admin/courses.blade.php`, `admin/announcements.blade.php`, `admin/security-dashboard.blade.php` | One-time credential disclosure warning `section-card`, `kpi-card` 5-column IDS summary with top severity bars, `section-card` tables/filters/forms, `notice-card` announcement editor cards |

---

## 5. Verification Strategy

1. Build assets in `.worktrees/ui-retheme`: `npm.cmd run build` (must succeed and emit `public/build/manifest.json`).
2. Run full automated suite in `.worktrees/ui-retheme`: `php artisan test` (all 54+ existing Unit & Feature tests including `SecurityHardeningTest` CSP & zero-inline-script checks must pass).
3. Audit all Blade views and `resources/js/app.js` for any remaining hardcoded light-only color classes (`bg-white`, `bg-slate-*`, `text-slate-*`, `border-slate-*`, etc.), contrast pairs in both Light and Dark modes, `:focus-visible` outlines, `min-h-11` touch targets, and responsive layouts (`375px` mobile & `1280px` desktop).
4. Summarize changed files and any remaining hardcoded styles (if any intentional exceptions remain, e.g., constant dark navy header text).

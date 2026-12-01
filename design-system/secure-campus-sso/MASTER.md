# Secure Campus SSO & Student Portal — Design System (`MASTER.md`)

Derived from `ui-ux-pro-max` intelligence (`data/styles.csv`, `data/colors.csv`, `data/typography.csv`, `data/stacks/laravel.csv`, `data/stacks/html-tailwind.csv`, `references/quick-reference.md`, and `references/pro-rules.md`) and tailored for strict local Content Security Policy (`default-src 'self'; script-src 'self'`).

---

## 1. Visual Direction & Style Profile

- **Primary Style:** *Minimalism & Swiss Style* (`styles.csv #1`) paired with *Accessible & Ethical* (`styles.csv #8`) and *Trust & Authority* (`styles.csv #26`).
- **Admin Dashboard Style:** *Data-Dense Dashboard* (`styles.csv #28`) for the Security & IDS Monitoring Dashboard.
- **Core Aesthetic Principles:**
  - Authoritative academic & security posture: crisp white cards (`#FFFFFF`) on cool slate canvas (`#F8FAFC`), anchored by deep navy (`#0F172A`) and institutional blue (`#0369A1`).
  - Zero decorative fluff, zero emojis as structural icons, zero unverified external assets.
  - Strict CSP compliance: zero external Google Fonts or CDN scripts; 100% self-hosted Vite bundle (`resources/css/app.css` + `resources/js/app.js`) using modular vanilla JS with `addEventListener`, `createElement`, and `textContent`.

---

## 2. Semantic Color Tokens & Contrast Compliance (`>= 4.5:1` WCAG AA)

Adapted from `colors.csv` (`#5 B2B Service`, `#13 Government/Public Service`, `#42 Banking/Traditional Finance`, `#7 Analytics Dashboard`):

| Token | Hex Value | Usage | Contrast Pair |
|-------|-----------|-------|---------------|
| `--color-primary` | `#0F172A` | Primary navigation shell, primary dark headers, high-authority CTAs | `#FFFFFF` on `#0F172A` (~17.8:1) |
| `--color-secondary` | `#1E3A8A` | Brand accent highlights, active role badges, academic course headers | `#FFFFFF` on `#1E3A8A` (~10.4:1) |
| `--color-accent` | `#0369A1` | Interactive links, primary form submit buttons, focus rings | `#FFFFFF` on `#0369A1` (~5.9:1) |
| `--color-accent-hover` | `#075985` | Hover/active state for primary accent buttons | `#FFFFFF` on `#075985` (~7.5:1) |
| `--color-background` | `#F8FAFC` | Application page canvas | `#0F172A` on `#F8FAFC` (~17.1:1) |
| `--color-surface` | `#FFFFFF` | Cards, data tables, auth panels, modals | `#0F172A` on `#FFFFFF` (~17.8:1) |
| `--color-surface-muted` | `#F1F5F9` | Table headers, secondary panels, code/ID wells | `#475569` on `#F1F5F9` (~6.3:1) |
| `--color-foreground` | `#0F172A` | Primary headings and body copy | — |
| `--color-muted-fg` | `#475569` | Captions, metadata, helper text, secondary labels | `#475569` on `#FFFFFF` (~6.9:1) |
| `--color-border` | `#CBD5E1` / `#E2E8F0` | Form control borders (`#CBD5E1`) and card/table dividers (`#E2E8F0`) | — |
| `--color-focus-ring` | `#0369A1` | 2px–3px `:focus-visible` ring with 2px offset | >= 3:1 UI component contrast |

### Semantic Status & IDS Severity Tokens

Every status badge pairs **color + explicit text label + icon/shape** (never color alone):

| Semantic Role | Text Hex | Surface Hex | Border Hex | Text/BG Contrast |
|---------------|----------|-------------|------------|------------------|
| **Success / Active / Info-OK** | `#065F46` | `#ECFDF5` | `#A7F3D0` | ~7.4:1 |
| **Warning / Pending / Caution** | `#92400E` | `#FFFBEB` | `#FDE68A` | ~6.7:1 |
| **Critical / Destructive / Locked / Banned** | `#991B1B` | `#FEF2F2` | `#FECACA` | ~7.8:1 |
| **Destructive Solid CTA** | `#FFFFFF` | `#DC2626` | `#B91C1C` | ~4.83:1 |
| **Info / Role / Course Code** | `#1E40AF` | `#EFF6FF` | `#BFDBFE` | ~8.0:1 |

---

## 3. Typography & Hierarchy

Adapted from `typography.csv` (`#5 Minimal Swiss`, `#31 Financial Trust`, `#48 Accessibility First`) using local system stacks so `default-src 'self'` CSP never blocks font requests:

- **Sans-Serif UI & Headings (`--font-sans`):** `ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif`
- **Monospace Data (`--font-mono`):** `"Cascadia Mono", "Consolas", "Liberation Mono", ui-monospace, SFMono-Regular, Menlo, Monaco, monospace` with `font-variant-numeric: tabular-nums` for user codes (`S26001`), OTP inputs, activation codes (`ACT-26004`), IP addresses, timestamps, and numeric scores.
- **Type Scale & Measure:**
  - Page `<h1>`: `1.5rem`–`1.875rem` (24px–30px), `font-weight: 700`, `line-height: 1.25`
  - Section `<h2>`: `1.125rem`–`1.25rem` (18px–20px), `font-weight: 600`
  - Body text: `1rem` (16px) minimum on form inputs & primary prose, `line-height: 1.5`–`1.625`, max measure `65ch`–`75ch`
  - Table / dense metadata: `0.875rem` (14px), labels/badges `0.75rem` (12px) medium/semibold.

---

## 4. Accessibility, Touch Targets & Form Rules (`quick-reference.md` §1, §2, §8)

1. **Visible Labels & Helper Text:** Every `<input>`, `<select>`, and `<textarea>` has a visible `<label for="...">`; never rely on placeholder-only labels.
2. **Touch Targets (`>= 44x44px`):** Primary buttons, nav links, form inputs, and action triggers enforce `min-h-11` (`44px`) on interactive controls with at least `8px` (`gap-2`) separation between adjacent actions.
3. **Focus Management:** Visible `:focus-visible` outline (`ring-2 ring-sky-700 ring-offset-2`), plus a keyboard-accessible "Skip to main content" link in `layouts/app.blade.php` and `layouts/guest.blade.php`.
4. **Accessible Authentication:** Never block paste on password, activation code, or 6-digit OTP inputs; preserve `autocomplete` attributes (`username`, `current-password`, `new-password`, `one-time-code`, `email`, `tel`).
5. **Inline SVG Icon Discipline:** Consistent `20px` (`size-5`) or `16px` (`size-4`) Heroicons-style outline SVGs (`stroke="currentColor"`, `stroke-width="1.75"`, explicit `width`/`height`, and `aria-hidden="true"` when paired with visible text). Zero emojis as UI icons.
6. **Reduced Motion:** Respect `@media (prefers-reduced-motion: reduce)` and use `motion-reduce:transition-none`.

---

## 5. Layout Architecture & Laravel Stack Rules (`laravel.csv` & `html-tailwind.csv`)

- **Guest Layout (`resources/views/layouts/guest.blade.php`):** Centered institutional security shell (`max-w-lg` or `max-w-3xl` on OTP + Mock Inbox split), campus shield emblem, clear security notice, session flash/error summary, and clean footer.
- **Authenticated Layout (`resources/views/layouts/app.blade.php`):**
  - Top institutional header with role badge (`Student`, `Lecturer`, `Administrator`), live session idle-timeout countdown indicator (updated safely via `resources/js/app.js` using `textContent`), mobile-friendly responsive navigation drawer/bar, and visually separated **Sign Out** POST form button.
  - Role-aware links:
    - All authenticated roles: `Dashboard` (`/dashboard`), `My Profile & Security` (`/profile`), `Announcements` (`/announcements`)
    - `student`: `My Timetable` (`/student/timetable`), `My Grades` (`/student/grades`)
    - `lecturer`: `My Teaching Courses` (`/lecturer/courses`)
    - `admin`: `User Management` (`/admin/users`), `Course Management` (`/admin/courses`), `Manage Announcements` (`/admin/announcements`), `Security & IDS Dashboard` (`/admin/security`)
- **Output & Form Safety:**
  - Use `{{ }}` for all dynamic/user-supplied output (never `{!! !!}`).
  - Every state-changing form includes `@csrf` (and `@method('PATCH')` / `@method('DELETE')` where applicable).
  - Zero inline `<script>` blocks and zero `onclick=` / `onchange=` attributes.

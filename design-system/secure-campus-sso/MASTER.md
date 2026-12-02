# Secure Campus SSO & Student Portal — Design System (`MASTER.md`)

Derived from `ui-ux-pro-max` intelligence (`styles.csv`, `colors.csv`, `typography.csv`, `stacks/laravel.csv`, `stacks/html-tailwind.csv`) and updated for a **Structured Campus Institutional Card System** with **Light + Dark** semantic token support under strict Content Security Policy (`default-src 'self'; script-src 'self'`).

---

## 1. Visual Direction & Style Profile

- **Primary Style:** *Minimalism & Swiss Style* (`styles.csv #1`) + *Accessible & Ethical* (`styles.csv #8`) + *Trust & Authority* (`styles.csv #26`), with *Data-Dense Dashboard* (`styles.csv #28`) for the Security & IDS Dashboard.
- **Core Aesthetic Principles:**
  - Deep-navy campus institutional authority (`#0F172A` / `#060B16` top shell) paired with crisp Light surfaces (`#F8FAFC` / `#FFFFFF`) and midnight navy-slate Dark surfaces (`#090F1D` / `#0F172A`).
  - Zero decorative fluff, zero emojis as structural icons, zero external CDN assets.
  - Strict CSP compliance: zero inline `<script>` blocks, zero `on*=` attributes; Light/Dark theme switching runs purely in `resources/js/app.js` with `localStorage` (`campus_theme`) and `@media (prefers-color-scheme: dark)` CSS fallback.

---

## 2. Structured Institutional Card Taxonomy (`resources/views/components/ui/`)

1. **`<x-ui.kpi-card>` (`data-ui-card="kpi"`):** Top `3px` semantic bar, `40x40px` soft icon well, `tabular-nums` metric, helper caption, and optional full-width footer link.
2. **`<x-ui.action-card>` (`data-ui-card="action"`):** Interactive shortcut card with icon well, category label, title, description, and animated right-arrow affordance (`motion-reduce:transform-none`).
3. **`<x-ui.section-card>` (`data-ui-card="section"`):** Tinted `.ui-card-header` band (`--color-surface-header`) with icon well, heading, subtitle, optional right-side `<x-ui.badge>` / `headerActions`, clean body (`padding="normal|none"`), and optional `footer` slot.
4. **`<x-ui.notice-card>` (`data-ui-card="notice"`):** Left `4px` semantic accent stripe, header badge, `max-w-prose` body, and separated author/timestamp footer.
5. **Supporting Primitives:** `<x-ui.badge>`, `<x-ui.empty-state>`, `<x-ui.theme-toggle>`.

---

## 3. Light & Dark Semantic Tokens (`resources/css/app.css`)

| Semantic Token | Light Mode | Dark Mode | Role |
|---|---|---|---|
| `--color-canvas` | `#F8FAFC` | `#090F1D` | Page canvas |
| `--color-surface` | `#FFFFFF` | `#0F172A` | Primary card & table surface |
| `--color-surface-elevated` | `#FFFFFF` | `#162033` | Floating popovers (Mock Inbox) |
| `--color-surface-header` | `#F1F5F9` | `#162238` | Card header bands & table headers |
| `--color-surface-subtle` | `#F8FAFC` | `#111C2E` | Recessed wells & row hover tint |
| `--color-nav-shell` | `#0F172A` | `#060B16` | Deep-navy institutional header |
| `--color-ink-primary` | `#0F172A` | `#F1F5F9` | Headings & primary values (`>= 14:1`) |
| `--color-ink-secondary` | `#334155` | `#CBD5E1` | Body prose & table cells (`>= 9:1`) |
| `--color-ink-muted` | `#475569` | `#94A3B8` | Labels & metadata (`>= 5.5:1`) |
| `--color-border-subtle` | `#E2E8F0` | `#1E293B` | Card borders & table dividers |
| `--color-border-strong` | `#64748B` | `#64748B` | Input & secondary button borders (`>= 3:1` UI contrast) |
| `--color-accent` / `--color-accent-hover` | `#0369A1` / `#075985` | `#0369A1` / `#075985` | Primary CTA fill (`#FFFFFF` text `>= 5.9:1`) |
| `--color-accent-ink` | `#0369A1` | `#38BDF8` | Links, course codes, focus rings |
| `--color-focus-ring` | `#0369A1` | `#38BDF8` | `:focus-visible` 2px outline + 2px offset |

### Semantic Status & IDS Severity Tokens

Every status badge pairs **color + explicit text label** (and optional icon), exposed via `.ui-badge--{info,accent,success,warning,critical,neutral}` so static Blade views and live-polled JS rows in `resources/js/app.js` share identical Light/Dark styling.

---

## 4. Accessibility & Laravel Stack Rules

1. **Visible Labels & Alignment:** Every `<input>`, `<select>`, and `<textarea>` has a visible `<label for="...">`.
2. **Touch Targets (`>= 44x44px`):** Buttons, nav links, theme toggle, and form controls enforce `min-h-11` (`2.75rem`).
3. **Focus & Reduced Motion:** `:focus-visible` uses `--color-focus-ring`; `@media (prefers-reduced-motion: reduce)` suppresses transitions.
4. **Output & Form Safety:** All dynamic values use `{{ }}` escaping; state-changing forms include `@csrf` (and `@method(...)` where needed); zero inline scripts or event handlers.

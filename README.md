# Secure Campus SSO & Student Portal

A security-hardened Laravel 12 web application built for **BTIS2073 Information Security and Assurance**, implementing Institutional Single Sign-On (SSO), 2-Factor Email OTP Authentication, Argon2id password hashing, AES-256-GCM field-level PII encryption, Role-Based Access Control (RBAC), Anti-IDOR Policies, Brute-Force Lockouts, and a Real-Time Intrusion Detection System (IDS) Audit Dashboard.

---

## Core Security Architecture

- **Authentication & Password Storage:** Argon2id salted password hashing (`HASH_DRIVER=argon2id`), strong password complexity rule (minimum 10 characters, upper/lower/digit/symbol, rejects user code or email local-part substrings, prevents password reuse).
- **Pre-Provisioned Account Activation:** Pending accounts have no password until activated with a one-time SHA-256 hashed activation code (`ACT-XXXXXX`) and paired user code + campus email.
- **2-Factor Authentication (2FA):** 6-digit numeric OTP hashed with SHA-256, 5-minute TTL, single-use enforcement, max 5 failed attempts before challenge invalidation, delivered to a strictly session-scoped **Mock Campus Email Inbox**.
- **Field-Level PII Encryption:** IC/Passport numbers (`id_number_encrypted`) and phone numbers (`phone_encrypted`) are encrypted at rest with **AES-256-GCM** (unique 12-byte random IV and 16-byte authentication tag per write) using `DATA_ENCRYPTION_KEY`, and masked by default in `/profile`.
- **Brute-Force Protection & IDS:** 5 failed password attempts lock the target account for 5 minutes (`ACCOUNT_LOCKED`); 10 failed attempts from the same IP across login/activation lock the IP (`IP_LOCKED`) without affecting legitimate users when only a single account is targeted.
- **RBAC & Anti-IDOR Policies:** Route-level role gates (`student`, `lecturer`, `admin`) plus Laravel Policies (`GradePolicy`, `CoursePolicy`, `ProfilePolicy`) ensuring students only view their own grades/PII and lecturers only grade students enrolled in their assigned courses. All `403` denials log `CRITICAL UNAUTHORIZED_ACCESS`.
- **Session & Web Hardening:** Database-backed sessions, `HttpOnly` + `SameSite=Lax` cookies, configurable idle inactivity timeout (`SESSION_IDLE_MINUTES=15`), CSRF protection on all state-changing forms, Blade auto-escaping (`{{ }}`), and strict HTTP security headers (`Content-Security-Policy: default-src 'self'; script-src 'self' ...`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`).

---

## Local Setup & Installation

### Prerequisites
- PHP 8.2+ (tested on PHP 8.5) with `pdo_sqlite` / `openssl` / `mbstring` extensions
- Composer 2.x
- Node.js 20+ & npm (for Tailwind CSS v4 + Vite bundle)

### 1. Install Dependencies & Configure Environment

**macOS / Linux:**
```bash
composer install
cp .env.example .env
php artisan key:generate
```

**Windows (PowerShell):**
```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```
> **Windows PowerShell note:** Use `npm.cmd` instead of `npm` if PowerShell execution policy blocks `npm.ps1`.

### 2. Generate `DATA_ENCRYPTION_KEY` (AES-256-GCM)

Generate a fresh 32-byte base64 key and set it as `DATA_ENCRYPTION_KEY=` in `.env` (a sample development key is included in `.env.example`, or regenerate your own):
```bash
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

### 3. Build Frontend Assets (Vite + Tailwind CSS)

```bash
npm install
npm run build
```
*(On Windows PowerShell: `npm.cmd install` then `npm.cmd run build`.)*

Verify that `public/build/manifest.json` is generated. All CSS and JS are served locally (`'self'`) with zero external CDNs.

### 4. Migrate & Seed Database

Ensure `database/database.sqlite` exists (or create an empty file first if needed):

**macOS / Linux:**
```bash
touch database/database.sqlite
php artisan migrate:fresh --seed
```

**Windows (PowerShell):**
```powershell
New-Item -ItemType File -Force database\database.sqlite | Out-Null
php artisan migrate:fresh --seed
```

### 5. Run the Portal & Test Suite

```bash
php artisan serve
```
Open `http://127.0.0.1:8000` in your browser.

To run the full automated PHPUnit test suite:
```bash
php artisan test
```

---

## Seeded Demo Accounts & Courses

All active seeded accounts share the demo password: **`Campus@2026!`**

| User Code | Email | Role | Programme | Status | Notes / Activation Code |
|-----------|-------|------|-----------|--------|-------------------------|
| `ADMIN001` | `admin001@edu.my` | Administrator | — | Active | Full User, Course, Announcement & IDS access |
| `LEC001` | `lec001@edu.my` | Lecturer | — | Active | Assigned: `BTIS2073`, `BCS2053`, `MPU3183` |
| `LEC002` | `lec002@edu.my` | Lecturer | — | Active | Assigned: `BTIS2043`, `BCS2013` |
| `S26001` | `s26001@edu.my` | Student (`Alice Wong`) | `BIT` | Active | Enrolled in `BTIS2073`, `BTIS2043`, `MPU3183` |
| `S26002` | `s26002@edu.my` | Student (`Ben Tan`) | `BIT` | Active | Enrolled in `BTIS2073`, `BTIS2043`, `MPU3183` |
| `S26003` | `s26003@edu.my` | Student (`Chloe Lim`) | `BCS` | Active | Enrolled in `BCS2013`, `BCS2053`, `MPU3183` |
| `S26004` | `s26004@edu.my` | Student (`Daniel Ng`) | `BIT` | Pending | Activation Code: **`ACT-26004`** |
| `S26005` | `s26005@edu.my` | Student (`Evelyn Koh`) | `BCS` | Pending | Activation Code: **`ACT-26005`** |

---

## BTIS2073 Live Demo Script (5 Checkpoints)

### Checkpoint 1 — Database Encryption Inspection
1. Inspect the SQLite `users` table (via DB Browser for SQLite or `php artisan tinker`):
   ```bash
   php artisan tinker --execute="dump(App\Models\User::where('user_code','S26001')->first(['user_code','password_hash','id_number_encrypted','phone_encrypted'])->makeVisible('password_hash')->toArray());"
   ```
2. Show that `password_hash` starts with `$argon2id$` (never plaintext) and `id_number_encrypted` / `phone_encrypted` store authenticated JSON payloads (`iv`, `tag`, `ciphertext`) encrypted with AES-256-GCM.

### Checkpoint 2 — Account Activation, 2FA OTP Flow & Masked PII
1. Navigate to `/activate` and activate pending student **`S26004`** (`s26004@edu.my`) using one-time code **`ACT-26004`**, IC number, phone number, and a compliant 10+ character password.
2. Sign in at `/login` as **`S26001`** (`Campus@2026!`) — confirm `/dashboard` remains blocked until 2FA completes.
3. On `/otp`, view the embedded **Mock Campus Email Inbox** (strictly scoped to the pending session), copy the 6-digit OTP, and submit to reach `/dashboard`.
4. Open `/profile` (`My Profile & Security`): confirm IC/Passport (`**********1234`) and Phone (`012-***-6789`) are masked by default, click **Reveal Full PII**, and verify updating the phone number requires `current_password`.

### Checkpoint 3 — Brute-Force Protection & Real-Time IDS Dashboard
1. Sign out and attempt **5 wrong passwords** for **`S26002`** at `/login`.
2. Show that **`S26002`** is locked for 5 minutes (`ACCOUNT_LOCKED`), while **`ADMIN001`** can still sign in cleanly from the same IP (`127.0.0.1`).
3. As **`ADMIN001`**, navigate to `/admin/security` (**Security & IDS Dashboard**):
   - Observe the `CRITICAL` (`ACCOUNT_LOCKED`) and `WARNING` (`LOGIN_FAIL`) badges, active lockout counters, and 10-second live-polling log table.
   - Unlock **`S26002`** from the **Active Account Lockouts** panel and demonstrate **Export Filtered CSV**.

### Checkpoint 4 — RBAC & Anti-IDOR Enforcement
1. Sign in as **`S26001`** (`Alice Wong`):
   - Visit `/student/grades` and `/student/grades/1` (her own `BTIS2073` grade) — succeeds (`200 OK`).
   - Manually change the URL to a peer's grade ID (e.g., `/student/grades/3`) or visit `/lecturer/courses` or `/admin/users`.
   - Confirm **`403 — Access Denied`** is returned and a `CRITICAL UNAUTHORIZED_ACCESS` entry appears in `/admin/security`.
2. Sign in as **`LEC001`** (`Ms. Tan Mei Ling`):
   - Open `/lecturer/courses` and update `S26001`'s score in `BTIS2073`.
   - Confirm `LEC001` receives `403` when attempting to access `BTIS2043` (assigned to `LEC002`).

### Checkpoint 5 — Session Security, Idle Timeout & CSP Headers
1. Open browser **DevTools -> Application -> Cookies** and inspect the session cookie: `HttpOnly` is enabled and `SameSite` is `Lax`.
2. Open **DevTools -> Network** and inspect response headers on any portal page:
   - `Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'`
   - `X-Frame-Options: DENY`
   - `X-Content-Type-Options: nosniff`
   - `Referrer-Policy: strict-origin-when-cross-origin`
3. Highlight the header **Idle limit** countdown indicator and note automatic server-side session expiry after `SESSION_IDLE_MINUTES` minutes of inactivity (`SESSION_TIMEOUT` audit log entry).

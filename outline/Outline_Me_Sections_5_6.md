# My Report Outline — Sections 5 & 6

> **Assigned To:** Me (System Owner / Developer)  
> **Assigned Sections:** **5. Security Features** & **6. Testing and Results** *(+ providing Section 3 UI screenshots to Member 1)*  
> **Master Outline:** `outline/BTIS2073_Report_Outline.md`  
> **Project Title:** Secure Campus SSO & Student Portal  
> **Rubric Alignment:** `BTIS2073 Project.pdf` (CLO3)

---

## Cross-Team Coordination Notes

- **Sync with Member 2 (Section 4):** Section 5 must use the exact same Security Requirement IDs (**`SR-01` to `SR-07`**) defined by Member 2 in Section 4.2 so the report reads as one cohesive document.
- **Sync with Member 1 (Section 3):** Because the live system runs on your machine, capture clean Light/Dark UI screenshots for Section 3 (login, activation, OTP popover, dashboard, profile, student grades/timetable, lecturer grading, admin users/courses/announcements/IDS) and share them with Member 1.
- **References (Section 9):** Record exact documentation/standard citations you use (e.g., OWASP, NIST SP 800-63B, NIST SP 800-38D, RFC 9106, Laravel 12 docs) so they can be merged into Section 9.

---

## 5. Security Features

> *Rubric Requirement: Implement suitable security features in the system.*  
> *(Explain how each requirement `SR-01`–`SR-07` from Section 4 is implemented in the codebase, accompanied by concise architecture/mechanism explanations and selective screenshots or SQLite/DevTools evidence.)*

### 5.1 Strong Password Policy & Argon2id Salted Hashing (`SR-01`)
- **Password Complexity Rule (`app/Rules/StrongPasswordRule.php`):**
  - Enforces minimum **10 characters**.
  - Requires uppercase letter, lowercase letter, digit, and special symbol.
  - Rejects passwords containing the user's `user_code` or email local-part as substrings.
  - Prevents password reuse during password change.
- **Salted Memory-Hard Hashing (`HASH_DRIVER=argon2id`):**
  - Stores `$argon2id$` salted digests in `users.password_hash`; plaintext passwords are never persisted or logged.

### 5.2 Account Activation, Reissue Flow & 2FA Email OTP (`SR-02`)
- **Pre-Provisioned Account Activation (`ActivationService`, `ActivationController`):**
  - Pending accounts have `password_hash = null` and cannot log in until activated.
  - One-time activation codes (`ACT-XXXXXX`) are stored strictly as one-way **SHA-256** hashes (`users.activation_code_hash`).
  - **Session-Bound Activation:** When a pending user attempts `/login`, `LoginController` stores `pending_activation_user_id` in session and redirects to `/activate`, locking `User Code` and `Campus Email` as read-only and enforcing the bound identity server-side to prevent onboarding target tampering.
- **Admin Activation Code Reissue & `no-store` Caching (`UserProvisioningService::reissueActivationCode`, `Admin\UserController`):**
  - Runs inside `DB::transaction` with `lockForUpdate()`, rejects non-pending accounts, overwrites `activation_code_hash`, and logs `ACTIVATION_CODE_REISSUED`.
  - When `/admin/users` renders flashed one-time `provisioned_user` credentials, it responds with `Cache-Control: no-store, no-cache, must-revalidate` so browser Back/Refresh cannot re-expose the one-time code.
- **2-Factor Email OTP (`OtpService`, `TwoFactorController`, `EnsureTwoFactorVerified`):**
  - Generates 6-digit numeric OTPs stored as **SHA-256** hashes (`otp_codes.code_hash`) with a **5-minute TTL**, single-use enforcement (`used_at`), and **max 5 failed attempts** before challenge invalidation.
  - Resend route (`/otp/resend`) is rate-limited via `throttle:6,1`.
  - Delivered to a strictly session-scoped Mock Campus Email Inbox (`mock_emails` / `/mock-inbox` + `/otp` popover).
  - `EnsureTwoFactorVerified` (`2fa.verified`) blocks access to `/dashboard` and all portal routes until OTP verification succeeds.

### 5.3 Brute-Force Lockout, Ban Session Purge, CSV Sanitization & IDS (`SR-03`, `SR-04`, `SR-06`, `SR-07`)
- **Two-Tier Brute-Force Protection (`LockoutService`):**
  - **Account Lockout:** 5 consecutive failed password attempts lock the target account for 5 minutes (`ACCOUNT_LOCKED`).
  - **IP Lockout:** 10 failed attempts from the same IP across login/activation lock the IP in `ip_lockouts` (`IP_LOCKED`).
  - Isolates single-account attacks so legitimate users (e.g., `ADMIN001`) on the same IP remain unaffected when only one account is locked.
- **Immediate Ban Session Revocation (`Admin\UserController::ban`, `EnsureNotBanned`):**
  - Blocks self-banning, sets `is_banned = true` atomically (`lockForUpdate()`), immediately deletes all active rows for that user in the `sessions` table, and logs `USER_BANNED`.
  - `EnsureNotBanned` (`not.banned`) enforces ban status on every authenticated request.
- **Real-Time IDS Dashboard & CSV Formula Sanitization (`SecurityLogger`, `Admin\SecurityDashboardController`):**
  - Logs structured events (`LOGIN_SUCCESS`, `LOGIN_FAIL`, `ACCOUNT_LOCKED`, `IP_LOCKED`, `UNAUTHORIZED_ACCESS`, `SESSION_TIMEOUT`, `ACTIVATION_CODE_REISSUED`, `USER_BANNED`, grade updates) with `info`, `warning`, and `critical` severities.
  - Supports independent 10-item pagination (`alerts_page` & `logs_page`), 10-second live polling (`/admin/security/logs`), and manual account/IP unlock.
  - `exportCsv()` passes every exported cell through `sanitizeCsvCell()`, prefixing leading `=`, `+`, `-`, `@`, `\t`, or `\r` characters with `'` to neutralize spreadsheet formula injection.

### 5.4 RBAC & Anti-IDOR Authorization Policies (`SR-04`)
- **Coarse-Grained Role Gate (`EnsureRole` / `role:*`):** Isolates `/student/*`, `/lecturer/*`, and `/admin/*` route groups.
- **Fine-Grained Object-Level Policies (`GradePolicy`, `CoursePolicy`, `ProfilePolicy`):**
  - Students can view only `Grade` records where `student_id` matches their own user ID.
  - Lecturers can view and update grades only for `Course` records assigned to their `lecturer_id` and students enrolled in that course.
  - Any `403` denial triggers a `CRITICAL UNAUTHORIZED_ACCESS` audit log entry.

### 5.5 Field-Level PII Encryption & Re-Authentication (`SR-05`)
- **AES-256-GCM Encryption (`FieldEncryptionService`):**
  - Encrypts `id_number_encrypted` (IC/Passport) and `phone_encrypted` at rest using `DATA_ENCRYPTION_KEY`.
  - Generates a fresh random **12-byte IV** and **16-byte authentication tag** per write, storing an authenticated JSON payload (`iv`, `tag`, `ciphertext`) that detects tampering.
- **Default Masking & Re-Authentication (`ProfileController`):**
  - Masks IC/Passport and phone by default in `/profile`.
  - Revealing full PII (`POST /profile/reveal`) or updating phone (`PATCH /profile/phone`) requires verifying `current_password`.

### 5.6 Session Security, Idle Timeout & CSP-Safe Web Hardening (`SR-06`)
- **Database Sessions & Cookie Flags:** Sessions stored in SQLite `sessions` table; cookies configured with `HttpOnly` and `SameSite=Lax`.
- **Idle Session Timeout (`IdleTimeoutMiddleware`):** Logs out inactive users after `SESSION_IDLE_MINUTES` (default 15 min) and logs `SESSION_TIMEOUT`; uses `idle.timeout:passive` on `/admin/security/logs` so background 10-second polling does not reset the admin's idle timer.
- **HTTP Security Headers (`SecurityHeadersMiddleware`):**
  - `Content-Security-Policy`: `default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'`
  - `X-Frame-Options: DENY`
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin`
- **CSP-Safe Frontend & Injection Defenses:**
  - All JS (theme switcher, mock inbox popover, IDS polling, idle countdown) is bundled in `resources/js/app.js` with zero inline `<script>` or `on*=` attributes.
  - All assets served locally (`'self'`, zero external CDNs); Blade `{{ }}` auto-escaping mitigates XSS; Laravel CSRF tokens protect state-changing forms; Eloquent parameterized queries prevent SQL injection.

---

## 6. Testing and Results

> *Rubric Requirement: Test the system and present the results.*  
> *(Run the full build & test suite on your machine before writing this section and include real terminal outputs + browser/DB screenshots.)*

### 6.1 Automated Test Suite Results
1. **Preparation & Execution Commands:**
   ```powershell
   composer install
   npm.cmd run build
   php artisan migrate:fresh --seed
   php artisan test
   ```
2. **Present Summary Table of Test Files & Coverage** *(fill in exact `Tests` / `Assertions` / `Duration` / `Status` from your terminal output)*:
   - **Unit Tests (`tests/Unit/`):**
     - `FieldEncryptionServiceTest.php` — AES-256-GCM encryption/decryption, unique IVs, tamper detection
     - `StrongPasswordRuleTest.php` — 10+ char length, character classes, forbidden `user_code`/email substrings
     - `SecurityLoggerTest.php` — Structured security event logging & severities
   - **Feature Tests (`tests/Feature/`):**
     - `DatabaseSeedTest.php` — Seeded demo accounts, courses, enrollments
     - `ActivationTest.php` — Pre-provisioned activation (`ACT-XXXXXX`), session-bound login-to-activate flow, validation rejections
     - `AuthAndLockoutTest.php` — Login, 2FA OTP lifecycle, `/otp` red unread indicator markup, 5-attempt account lockout, 10-attempt IP lockout
     - `StudentPortalAndIdorTest.php` — Student grade/timetable access and Anti-IDOR `403` enforcement
     - `LecturerGradingTest.php` — Assigned course grading and cross-lecturer `403` denial
     - `AdminPortalTest.php` — User/course/announcement management, activation code reissue + `Cache-Control: no-store`, ban + immediate session purge, paginated IDS (`alerts_page`, `logs_page`), CSV formula sanitization
     - `SecurityHardeningTest.php` — Idle timeout, passive polling route, CSP/security headers, zero inline scripts, cookie flags, password re-auth checks
     - `ThemeAndCardRethemeTest.php` — Layered `@layer components` CSS build order, Light/Dark semantic tokens, WCAG AA contrast guard, CSP-safe `campus_theme` JS toggle
3. **Screenshot:** Full `php artisan test` terminal output showing all passing tests.

### 6.2 Manual Security Verification & Live Demo Checkpoints
Present a **Manual Security Test Cases Table** (`Test ID`, `Scenario`, `Steps / Input`, `Expected Result`, `Actual Result`, `Status`, `Figure`):

- **TC-01 — Database Encryption Inspection**
  - *Action:* Run `php artisan tinker` or open SQLite DB for `S26001` (`Alice Wong`).
  - *Evidence Screenshot:* Show `password_hash` begins with `$argon2id$` and `id_number_encrypted` / `phone_encrypted` store authenticated JSON payloads (`iv`, `tag`, `ciphertext`).

- **TC-02 — Session-Bound Activation, Reissue (`no-store`), 2FA Popover & PII Masking**
  - *Action:*
    1. Try signing in as pending `S26004` at `/login` -> verify redirect to `/activate` with locked `User Code` & `Campus Email`.
    2. As `ADMIN001`, click `Reissue Code` for a pending user -> verify `Cache-Control: no-store` on response header in DevTools and one-time display.
    3. Activate `S26004` using `ACT-26004`, sign in as `S26001` (`Campus@2026!`), confirm `/dashboard` is blocked until `/otp` succeeds using the floating Mock Campus Email Inbox popover (and red dot dismissal).
    4. Visit `/profile` -> verify masked PII (`**********1234`, `012-***-6789`), click `Reveal Full PII` with password, and test phone update password gate.
  - *Evidence Screenshots:* Locked `/activate`, `/otp` popover, masked vs. revealed `/profile`.

- **TC-03 — Brute-Force Protection & Paginated Real-Time IDS Dashboard**
  - *Action:* Attempt 5 wrong passwords on `S26002` at `/login` -> confirm `ACCOUNT_LOCKED` for 5 minutes while `ADMIN001` still logs in cleanly from `127.0.0.1` -> open `/admin/security` to inspect `CRITICAL`/`WARNING` KPIs, paginated `Recent High-Severity Alerts` and `Security Audit Logs`, manually unlock `S26002`, and click `Export Filtered CSV`.
  - *Evidence Screenshots:* Lockout error message + `/admin/security` dashboard + exported CSV sample.

- **TC-04 — RBAC, Anti-IDOR & Immediate Ban Session Revocation**
  - *Action:*
    1. As `S26001`, access own grade (`/student/grades/1` -> `200 OK`), then manually request peer grade ID (`/student/grades/3`) and `/admin/users` -> confirm `403 — Access Denied` and `CRITICAL UNAUTHORIZED_ACCESS` log entry.
    2. As `LEC001`, update `S26001` grade in `BTIS2073` (`200 OK`), then request `BTIS2043` (assigned to `LEC002`) -> confirm `403`.
    3. Ban an active logged-in test user as `ADMIN001` -> confirm immediate session termination on next request.
  - *Evidence Screenshots:* `403` page + IDS `UNAUTHORIZED_ACCESS` / `USER_BANNED` log rows.

- **TC-05 — Session Hardening, Idle Timeout, CSP Headers & Light/Dark UI**
  - *Action:*
    1. Inspect DevTools -> Application -> Cookies (`HttpOnly`, `SameSite=Lax`).
    2. Inspect DevTools -> Network -> Response Headers (`Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`).
    3. Toggle Light/Dark mode and check DevTools Console for zero CSP errors; demonstrate idle countdown and automatic session expiry (`SESSION_TIMEOUT`).
  - *Evidence Screenshots:* DevTools Cookies + DevTools Response Headers + Dark Mode screenshot.

---

## Screenshot Handoff Checklist for Member 1 (Section 3)
Share clean screenshots of these screens with Member 1 so Section 3 is well-illustrated:
- [ ] `/login` & `/activate` (including session-bound read-only state)
- [ ] `/otp` with Mock Campus Email Inbox popover open
- [ ] `/dashboard` (Student / Lecturer / Admin view)
- [ ] `/profile` (masked PII state) & `/announcements`
- [ ] `/student/timetable` & `/student/grades`
- [ ] `/lecturer/courses` & `/lecturer/courses/{course}/grades`
- [ ] `/admin/users`, `/admin/courses`, `/admin/announcements`, `/admin/security`

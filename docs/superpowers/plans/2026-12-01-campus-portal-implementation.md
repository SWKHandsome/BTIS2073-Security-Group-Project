# Secure Campus SSO & Student Portal Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the English-language **Secure Campus SSO & Student Portal** in Laravel 12 with pre-provisioned `@edu.my` identity activation, `Argon2id` password hashing, `AES-256-GCM` PII encryption, session-scoped Mock Email OTP 2FA, 5-attempt/5-min account lockout + 10-attempt/5-min IP lockout, Policy-enforced RBAC/IDOR protection, database session hardening, Admin provisioning/course/announcement/IDS management, `ui-ux-pro-max` styling, and full PHPUnit verification.

**Architecture:** Single unified Laravel MVC web application (Scheme A) backed by SQLite (`database/database.sqlite`). Server-side database sessions store `2fa_verified` and `last_activity` with `HttpOnly` + `SameSite=Lax` cookies; dedicated services handle `AES-256-GCM` field encryption, brute-force lockouts, OTP issuance, account activation, user provisioning, course enrollment sync, and structured IDS audit logging; Laravel Policies + a central `403` exception handler enforce RBAC/IDOR and record `UNAUTHORIZED_ACCESS` alerts.

**Tech Stack:** PHP 8.5.11, Composer 2.10.3, Laravel 12, SQLite (PDO), Blade + Tailwind CSS + Alpine.js (via Vite, guided by `ui-ux-pro-max` design system), PHPUnit 11.

**Spec:** [docs/superpowers/specs/2026-12-01-campus-portal-design.md](../specs/2026-12-01-campus-portal-design.md)

## Global Constraints

- **Runtime:** PHP 8.2+ (verified `8.5.11` with `openssl`, `pdo_sqlite`, `PASSWORD_ARGON2ID`), Composer `2.10.3`, SQLite default (`php artisan serve` zero external daemon setup).
- **UI Language:** All UI copy, validation errors, mock OTP emails, announcements, and seeded academic data MUST be in English (`en`).
- **Identity Convention:** `S26xxx` ↔ `s26xxx@edu.my` (students), `LECxxx` ↔ `lecxxx@edu.my` (lecturers), `ADMINxxx` ↔ `adminxxx@edu.my` (admins).
- **Cryptography:** Passwords hashed with `argon2id` (`PASSWORD_ARGON2ID`); `id_number_encrypted` & `phone_encrypted` encrypted with `aes-256-gcm` (12-byte random IV + 16-byte tag via `DATA_ENCRYPTION_KEY`); OTPs & activation codes stored as hashes (`SHA-256` / `Argon2id`), never plaintext.
- **Security Controls:** Account lock = 5 failed password attempts / 5 min; IP lock = 10 failed attempts / 5 min; OTP = 6 digits, 5-min expiry, max 5 wrong tries; `/mock-inbox` scoped strictly to `pending_2fa_user_id` or `auth()->id()`; DB sessions with `HttpOnly=true`, `SameSite=lax`, configurable `SESSION_SECURE_COOKIE` & `SESSION_IDLE_MINUTES` (default `15`).
- **Git on Windows Sandbox Note:** Committing inside `.git` may require running git commands outside the sandbox (`BypassSandbox: true`) if `.git/index.lock` hits a sandbox permission error.

## Review Focus

1. **Case/whitespace normalization on `user_code` & `email`:** Entering `' s26001 '` or `'S26001@EDU.MY'` during login or `/activate` must normalize (`trim` + case-insensitive lookup) instead of failing or falsely incrementing `ip_lockouts` — *pinned in Task 3 & Task 4*.
2. **Automatic recovery after 5-minute lockout expiry:** Once `locked_until <= now()`, the next valid login must succeed and reset `failed_attempts = 0` rather than staying stuck at 5 attempts — *pinned in Task 4*.
3. **Re-activating an already `active` or `banned` account on `/activate`:** Submitting `/activate` for `S26001` or a banned user must reject, log `ACTIVATION_FAIL`, and never overwrite password or PII — *pinned in Task 3*.
4. **Non-existent or non-numeric route IDs on IDOR/Admin endpoints:** Requests like `/student/grades/999999` or `/admin/users/999/ban` by non-Admins must return `403`/`404` cleanly (never `500` SQL error) and log `UNAUTHORIZED_ACCESS` on unauthorized routes — *pinned in Task 5 & Task 7*.
5. **Strict CSP compatibility with interactive Blade/Alpine UI:** Bundling Tailwind + Alpine locally via Vite (instead of eval-heavy/unpinned CDNs) ensures `Content-Security-Policy` does not break Admin IDS live polling or PII Reveal toggles — *pinned in Task 8*.

---

## File Structure Map

- `app/Services/FieldEncryptionService.php` — `AES-256-GCM` encrypt/decrypt + UI masking for `id_number` & `phone`.
- `app/Services/SecurityLogger.php` — Central structured writer to `security_logs`.
- `app/Services/ActivationService.php` — `/activate` verification, strong password hashing, PII encryption, status flip.
- `app/Services/LockoutService.php` — 5-attempt account lockout & 10-attempt IP lockout + Admin unlock helpers.
- `app/Services/OtpService.php` — 6-digit `SHA-256` OTP generation, `MockEmail` creation, 5-attempt verification.
- `app/Services/UserProvisioningService.php` — Sequential `user_code` + `@edu.my`, one-time activation code, `programme` auto-enrollment.
- `app/Services/CourseService.php` — Admin course creation (auto-enrolling matching `pending` & `active` students) + schedule/lecturer updates.
- `app/Rules/StrongPasswordRule.php` — 10+ chars, upper/lower/digit/special, excludes `user_code` & email local-part.
- `app/Models/{User,IpLockout,OtpCode,MockEmail,Course,Enrollment,Grade,Announcement,SecurityLog}.php` — Eloquent models & relationships.
- `app/Policies/{GradePolicy,CoursePolicy,ProfilePolicy}.php` — Resource ownership & role enforcement.
- `app/Http/Middleware/{EnsureTwoFactorVerified,EnsureNotBanned,IdleTimeoutMiddleware,SecurityHeadersMiddleware,EnsureRole}.php` — Auth/session/header pipeline.
- `app/Http/Controllers/Auth/{ActivationController,LoginController,TwoFactorController,MockInboxController}.php` — Onboarding, login, 2FA, session-scoped inbox.
- `app/Http/Controllers/{DashboardController,ProfileController,AnnouncementController}.php` — Shared dashboard, PII reveal/phone update/password change, announcements view.
- `app/Http/Controllers/Student/{TimetableController,GradeController}.php` — Student timetable & read-only grades.
- `app/Http/Controllers/Lecturer/CourseController.php` — Lecturer courses & grade entry.
- `app/Http/Controllers/Admin/{UserController,CourseController,AnnouncementController,SecurityDashboardController}.php` — Admin provisioning, courses, announcements, IDS dashboard + CSV export.
- `database/migrations/*` & `database/seeders/DatabaseSeeder.php` — Schema & English demo dataset (`ADMIN001`, `LEC001–002`, `S26001–005`, 5 courses).
- `resources/views/**` & `design-system/secure-campus-sso/MASTER.md` — `ui-ux-pro-max` tokens & English Blade templates.
- `tests/{Unit,Feature}/*` — Full automated security & functional test suite.

---

### Task 1: Laravel 12 Scaffolding, Security Config, Migrations & Seeded Demo Data

**Files:**
- Create: Laravel project files at repo root (preserving `docs/`, `BTIS2073 Project.pdf`, `Secure_Campus_SSO_Portal.md`)
- Create: `config/security.php`
- Modify: `.env`, `.env.example`, `config/hashing.php`, `config/session.php`
- Create: `database/migrations/2026_12_01_000001_create_campus_portal_tables.php`
- Create: `app/Models/{User,IpLockout,OtpCode,MockEmail,Course,Enrollment,Grade,Announcement,SecurityLog}.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/DatabaseSeedTest.php`

**Interfaces:**
- Produces:
  - `config('security.idle_timeout_minutes')` (int, default `15`), `config('security.data_encryption_key')` (base64 32-byte key), `config('security.account_max_attempts')` (`5`), `config('security.ip_max_attempts')` (`10`), `config('security.lockout_minutes')` (`5`).
  - Eloquent models: `User`, `IpLockout`, `OtpCode`, `MockEmail`, `Course`, `Enrollment`, `Grade`, `Announcement`, `SecurityLog` with standard relationships (`User::enrollments()`, `User::coursesTaught()`, `Course::lecturer()`, `Course::enrollments()`, `Grade::student()`, `Grade::course()`).
  - Seeded demo accounts: `ADMIN001`, `LEC001`, `LEC002`, `S26001`, `S26002`, `S26003` (active, demo password `Campus@2026!`) and `S26004` (BIT, pending, activation code `ACT-26004`), `S26005` (BCS, pending, activation code `ACT-26005`).

- [ ] **Step 1: Scaffold Laravel 12 into repo root without overwriting existing docs**

Run in `_laravel_tmp` then move contents to `.` (excluding overwriting existing `docs/`, `BTIS2073 Project.pdf`, `Secure_Campus_SSO_Portal.md`, `.git`), ensure `database/database.sqlite` exists, and add `DATA_ENCRYPTION_KEY`, `HASH_DRIVER=argon2id`, `SESSION_DRIVER=database`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `SESSION_SECURE_COOKIE=false`, `SESSION_IDLE_MINUTES=15` to `.env` and `.env.example`.

- [ ] **Step 2: Write the failing test `tests/Feature/DatabaseSeedTest.php`**

```php
public function test_seeder_creates_expected_accounts_courses_hashes_and_encrypted_pii(): void
{
    $this->seed();
    $admin = User::where('user_code', 'ADMIN001')->firstOrFail();
    $s1 = User::where('user_code', 'S26001')->firstOrFail();
    $s4 = User::where('user_code', 'S26004')->firstOrFail();

    $this->assertSame('admin001@edu.my', $admin->email);
    $this->assertStringStartsWith('$argon2id$', $admin->password_hash);
    $this->assertNotEquals('020514-01-1234', $s1->id_number_encrypted);
    $this->assertSame('pending', $s4->status);
    $this->assertNull($s4->password_hash);
    $this->assertCount(3, $s4->enrollments); // BTIS2073, BTIS2043, MPU3183
    $this->assertDatabaseCount('courses', 5);
}
```

- [ ] **Step 3: Run test to verify it fails**

Run: `php artisan test tests/Feature/DatabaseSeedTest.php`
Expected: FAIL because migrations/models/seeder do not exist yet.

- [ ] **Step 4: Implement `config/security.php`, migrations, Eloquent models, and `DatabaseSeeder`**

Create all 10 tables from Spec Section 5.6 (`users` with `password_hash`, `activation_code_hash`, `status`, `role`, `programme`, `id_number_encrypted`, `phone_encrypted`, `is_banned`, `failed_attempts`, `locked_until`; `ip_lockouts`; `otp_codes`; `mock_emails`; `courses` with `programme`; `enrollments` unique on `(student_id, course_id)`; `grades` unique on `(student_id, course_id)`; `announcements`; `security_logs`; `sessions`). In `User` model, override `getAuthPasswordName()` to return `'password_hash'`. Seed the exact English accounts, 5 courses, enrollments, sample grades, announcements, and baseline logs from Spec Section 5.7 (using `aes-256-gcm` ciphertext format for active users' PII).

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test tests/Feature/DatabaseSeedTest.php`
Expected: PASS (all assertions green).

- [ ] **Step 6: Commit**

Commit Laravel skeleton, config, migrations, models, seeder, and `DatabaseSeedTest.php` (`feat: scaffold Laravel 12 portal schema and English demo seed`).

---

### Task 2: Cryptography (`AES-256-GCM`), Strong Password Policy & Security Logger

**Files:**
- Create: `app/Services/FieldEncryptionService.php`
- Create: `app/Rules/StrongPasswordRule.php`
- Create: `app/Services/SecurityLogger.php`
- Test: `tests/Unit/FieldEncryptionServiceTest.php`
- Test: `tests/Unit/StrongPasswordRuleTest.php`

**Interfaces:**
- Consumes: `config('security.data_encryption_key')`, `App\Models\SecurityLog`.
- Produces:
  - `FieldEncryptionService::encrypt(?string $plaintext): ?string` (returns base64 JSON `{iv, tag, ciphertext}`)
  - `FieldEncryptionService::decrypt(?string $payload): ?string` (throws `RuntimeException` on tampered payload/tag)
  - `FieldEncryptionService::maskIdNumber(?string $plaintext): string` (e.g. `********1234`)
  - `FieldEncryptionService::maskPhone(?string $plaintext): string` (e.g. `012-***-6789`)
  - `StrongPasswordRule::__construct(?string $userCode = null, ?string $email = null)`
  - `SecurityLogger::log(string $eventType, string $severity, ?int $userId, string $ipAddress, string $detail): SecurityLog`

- [ ] **Step 1: Write failing unit tests `FieldEncryptionServiceTest.php` and `StrongPasswordRuleTest.php`**

```php
// FieldEncryptionServiceTest
public function test_encrypts_with_unique_iv_and_rejects_tampered_ciphertext(): void
{
    $svc = app(FieldEncryptionService::class);
    $c1 = $svc->encrypt('020514-01-5678');
    $c2 = $svc->encrypt('020514-01-5678');
    $this->assertNotSame($c1, $c2);
    $this->assertSame('020514-01-5678', $svc->decrypt($c1));
    $this->expectException(\RuntimeException::class);
    $svc->decrypt(substr($c1, 0, -4) . 'AAAA');
}

// StrongPasswordRuleTest
public function test_rejects_weak_passwords_and_user_code_or_email_substrings(): void
{
    $rule = new StrongPasswordRule('S26001', 's26001@edu.my');
    $this->assertFalse(Validator::make(['p' => 'Short1!'], ['p' => [$rule]])->passes());
    $this->assertFalse(Validator::make(['p' => 'Campus@S26001!'], ['p' => [$rule]])->passes());
    $this->assertTrue(Validator::make(['p' => 'Campus#2026Safe'], ['p' => [$rule]])->passes());
}
```

- [ ] **Step 2: Run unit tests to verify they fail**

Run: `php artisan test tests/Unit/FieldEncryptionServiceTest.php tests/Unit/StrongPasswordRuleTest.php`
Expected: FAIL with class not found.

- [ ] **Step 3: Implement `FieldEncryptionService`, `StrongPasswordRule`, and `SecurityLogger`**

- `FieldEncryptionService`: decode 32-byte key from `config('security.data_encryption_key')` (supporting `base64:...` prefix), use `openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16)` with `random_bytes(12)`, throw `RuntimeException` on decrypt failure or invalid JSON.
- `StrongPasswordRule`: enforce `mb_strlen >= 10`, regex for upper/lower/digit/special char, `stripos` check against `$userCode` and email local-part before `@`.
- `SecurityLogger`: insert into `security_logs` with `user_id`, `ip_address`, `event_type`, `severity`, `detail`.
- Update `DatabaseSeeder` to call `FieldEncryptionService::encrypt()` directly so seeded active accounts use the exact same payload format.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Unit/FieldEncryptionServiceTest.php tests/Unit/StrongPasswordRuleTest.php tests/Feature/DatabaseSeedTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

Commit services, rule, and unit tests (`feat: add AES-256-GCM field encryption, strong password rule, and security logger`).

---

### Task 3: Campus Account Activation (`/activate`) & Anti-Takeover Guards

**Files:**
- Create: `app/Services/ActivationService.php`
- Create: `app/Services/LockoutService.php` (IP failure recording interface used by activation & login)
- Create: `app/Http/Controllers/Auth/ActivationController.php`
- Create: `resources/views/auth/activate.blade.php` (minimal functional placeholder; styled in Task 8)
- Modify: `routes/web.php`
- Test: `tests/Feature/ActivationTest.php`

**Interfaces:**
- Consumes: `FieldEncryptionService`, `StrongPasswordRule`, `SecurityLogger`, `LockoutService`.
- Produces:
  - `ActivationService::activate(array $data, string $ipAddress): User` (throws `ValidationException` on invalid credentials/code/state)
  - `LockoutService::isIpLocked(string $ipAddress): bool`, `LockoutService::recordIpFailure(string $ipAddress, string $context): void`
  - Routes: `GET /activate` (`activate.show`), `POST /activate` (`activate.store`).

- [ ] **Step 1: Write failing feature tests `tests/Feature/ActivationTest.php`**

Cover:
1. `test_pending_student_can_activate_with_trimmed_uppercase_code_and_paired_email()`: submits `user_code: ' s26004 '`, `email: 'S26004@EDU.MY'`, `activation_code: 'ACT-26004'`, `id_number`, `phone`, strong password -> redirects to `/login`, `status === 'active'`, `activation_code_hash === null`, `password_hash` starts with `$argon2id$`, PII encrypted via `AES-256-GCM`, `ACCOUNT_ACTIVATED` logged.
2. `test_wrong_activation_code_fails_and_logs_activation_fail()`: submits wrong code -> validation error, `ACTIVATION_FAIL` logged, `ip_lockouts.failed_attempts === 1`.
3. `test_already_active_or_banned_account_cannot_be_hijacked_via_activate()`: submits `/activate` for `S26001` (`active`) and a banned user -> rejected, password/PII unchanged, `ACTIVATION_FAIL` logged.
4. `test_weak_password_is_rejected_on_activation()`: fails validation with clear English message.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/ActivationTest.php`
Expected: FAIL (404 / missing routes & services).

- [ ] **Step 3: Implement `LockoutService` (IP portion), `ActivationService`, `ActivationController`, minimal `activate.blade.php`, and routes**

Normalize `user_code = strtoupper(trim($input))` and `email = strtolower(trim($input))`. Reject if IP is locked, user not found, `is_banned`, `status !== 'pending'`, or `!hash_equals($user->activation_code_hash, hash('sha256', trim($code)))`; record `ACTIVATION_FAIL` + `recordIpFailure()`. On success, wrap update in `DB::transaction`: hash password (`Argon2id`), encrypt `id_number` & `phone`, set `status = 'active'`, clear `activation_code_hash`, log `ACCOUNT_ACTIVATED`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/ActivationTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

Commit activation flow and tests (`feat: implement pre-provisioned campus account activation with anti-takeover checks`).

---

### Task 4: Unified Login, 5-Attempt Account / 10-Attempt IP Lockouts, 2FA Mock Inbox & Session Hardening

**Files:**
- Modify: `app/Services/LockoutService.php`
- Create: `app/Services/OtpService.php`
- Create: `app/Http/Controllers/Auth/{LoginController,TwoFactorController,MockInboxController}.php`
- Create: `app/Http/Middleware/{EnsureTwoFactorVerified,EnsureNotBanned,IdleTimeoutMiddleware,SecurityHeadersMiddleware,EnsureRole}.php`
- Modify: `bootstrap/app.php` (register middleware aliases & global `SecurityHeadersMiddleware`)
- Create: `resources/views/auth/{login,otp,mock-inbox}.blade.php` (minimal functional views; styled in Task 8)
- Modify: `routes/web.php`
- Test: `tests/Feature/AuthAndLockoutTest.php`

**Interfaces:**
- Consumes: `SecurityLogger`, `OtpCode`, `MockEmail`, `User`, `IpLockout`.
- Produces:
  - `LockoutService::isAccountLocked(User $user): bool`, `recordAccountFailure(User $user, string $ip): void`, `resetAccountFailures(User $user): void`, `resetIpFailures(string $ip): void`, `unlockUser(User $admin, User $target, string $ip): void`, `unlockIp(User $admin, IpLockout $lock, string $ip): void`
  - `OtpService::issueForUser(User $user): OtpCode`, `verify(User $user, string $plainCode): string` (returns `'valid' | 'invalid' | 'exhausted' | 'expired'`)
  - Middleware aliases: `'2fa.verified'`, `'not.banned'`, `'idle.timeout'`, `'role'`
  - Routes: `/login`, `/logout`, `/otp`, `/otp/resend`, `/mock-inbox`.

- [ ] **Step 1: Write failing feature tests `tests/Feature/AuthAndLockoutTest.php`**

Cover all auth & Review Focus cases:
1. `test_user_can_login_with_trimmed_user_code_or_email_and_otp()`: password redirects to `/otp` (`pending_2fa_user_id` set, `/dashboard` still blocked); valid 6-digit OTP promotes `2fa_verified = true`, regenerates session, logs `LOGIN_SUCCESS`.
2. `test_pending_and_banned_users_cannot_login()`: `S26004` (`pending`) directed to `/activate`; banned user rejected immediately without issuing OTP.
3. `test_five_failed_passwords_lock_account_for_five_minutes_without_locking_admin_ip()`: 5 wrong passwords on `S26001` sets `users.locked_until` (+5 min) & logs `ACCOUNT_LOCKED`; `ADMIN001` on same IP (`127.0.0.1`) can still log in!
4. `test_ten_failed_attempts_across_unknown_accounts_lock_ip_for_five_minutes()`: 10 bad attempts from `127.0.0.1` triggers `ip_lockouts.locked_until` (+5 min) & logs `IP_LOCKED`.
5. `test_expired_account_lockout_recovers_automatically_on_valid_login()`: travel +6 minutes -> `S26001` logs in cleanly and `failed_attempts === 0`.
6. `test_mock_inbox_is_isolated_to_pending_2fa_session_and_five_wrong_otps_invalidates_challenge()`: unauthenticated `/mock-inbox` without `pending_2fa_user_id` returns `403`; pending `S26001` sees only `s26001@edu.my` mock emails; 5 wrong OTPs clears `pending_2fa_user_id` and logs `LOGIN_FAIL`.
7. `test_idle_timeout_expires_session_and_security_headers_are_present()`: travel past `SESSION_IDLE_MINUTES` -> authenticated request invalidates session & redirects to `/login`; response includes `HttpOnly`, `SameSite=lax` session cookie and `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Content-Security-Policy`.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/AuthAndLockoutTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement `LockoutService`, `OtpService`, Auth controllers, middlewares, `bootstrap/app.php`, and routes**

Ensure:
- When `users.locked_until` is in the past (`<= now()`), reset `failed_attempts = 0` and `locked_until = null` before checking credentials. Same for expired `ip_lockouts`.
- `OtpService::issueForUser()` invalidates prior unused OTPs for that user, stores `hash('sha256', $code)`, `expires_at = now()->addMinutes(5)`, and inserts English email into `mock_emails` (`subject: 'Campus Portal Verification Code (2FA)'`).
- `MockInboxController::index()` reads `$targetUserId = session('pending_2fa_user_id') ?? Auth::id(); abort_unless($targetUserId, 403);` and queries `MockEmail::where('user_id', $targetUserId)->latest()->limit(5)->get()`.
- `IdleTimeoutMiddleware` checks `session('last_activity')` against `config('security.idle_timeout_minutes') * 60` and updates `last_activity = time()` on active requests.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/AuthAndLockoutTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

Commit auth, 2FA, lockouts, and session hardening (`feat: implement login, 5-min account/IP lockouts, session-scoped 2FA OTP, and idle timeout`).

---

### Task 5: Student Portal, PII Reveal/Phone Update, Self-Service Password Change & IDOR Enforcement

**Files:**
- Create: `app/Policies/{GradePolicy,CoursePolicy,ProfilePolicy}.php`
- Modify: `bootstrap/app.php` (central `AuthorizationException` listener/renderer logging `UNAUTHORIZED_ACCESS` on `403`)
- Create: `app/Http/Controllers/{DashboardController,ProfileController,AnnouncementController}.php`
- Create: `app/Http/Controllers/Student/{TimetableController,GradeController}.php`
- Create: `resources/views/{dashboard,profile,announcements}.blade.php`, `resources/views/student/{timetable,grades}.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/StudentPortalAndIdorTest.php`

**Interfaces:**
- Consumes: `FieldEncryptionService`, `StrongPasswordRule`, `SecurityLogger`, Auth middlewares (`auth`, `2fa.verified`, `not.banned`, `idle.timeout`, `role:student`).
- Produces:
  - Policies: `GradePolicy::view(User, Grade)`, `GradePolicy::updateForCourse(User, Course)`, `CoursePolicy::viewTeaching(User, Course)`, `ProfilePolicy::view(User, User)`
  - Routes: `/dashboard`, `/profile`, `/profile/reveal`, `/profile/phone`, `/profile/password`, `/announcements`, `/student/timetable`, `/student/grades`, `/student/grades/{grade}`.

- [ ] **Step 1: Write failing feature tests `tests/Feature/StudentPortalAndIdorTest.php`**

Cover:
1. `test_student_profile_masks_pii_by_default_and_allows_owner_reveal()`: `/profile` shows `********` / `***` masked values, never raw IC/phone; `/profile/reveal` returns decrypted owner values.
2. `test_phone_update_requires_current_password_reencrypts_with_new_iv_and_logs_event()`: wrong `current_password` rejected; valid `current_password` updates `phone_encrypted` (different ciphertext from before) and logs `PROFILE_UPDATED`.
3. `test_password_change_enforces_policy_rejects_reuse_invalidates_other_sessions_and_logs()`: inserts a second row in `sessions` for `S26001` -> changing password deletes that other session, keeps current session alive, hashes with `Argon2id`, logs `PASSWORD_CHANGED`.
4. `test_student_idor_on_peer_grade_or_missing_grade_returns_403_and_logs_unauthorized_access()`: `S26001` requesting `S26002`'s grade `/student/grades/{s2GradeId}` returns `403` and logs `UNAUTHORIZED_ACCESS`; requesting `/student/grades/999999` returns `404` cleanly (not `500`).
5. `test_student_timetable_shows_enrolled_courses_and_announcements_are_readable()`: asserts `S26001` sees `BTIS2073`, `BTIS2043`, `MPU3183`, not `BCS2013`.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/StudentPortalAndIdorTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement Policies, central `403` `UNAUTHORIZED_ACCESS` logging in `bootstrap/app.php`, controllers, views, and routes**

In `bootstrap/app.php` `withExceptions()`: catch `AccessDeniedHttpException` (which wraps Laravel's `AuthorizationException`) -> if authenticated (or pending), call `SecurityLogger::log('UNAUTHORIZED_ACCESS', 'critical', Auth::id(), request()->ip(), ...)` and render an English `403` view.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/StudentPortalAndIdorTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

Commit student portal, profile/password security, and IDOR policy logging (`feat: implement student portal, PII reveal/phone update, password change, and IDOR 403 logging`).

---

### Task 6: Lecturer Teaching Timetable & Course-Scoped Grade Management

**Files:**
- Create: `app/Http/Controllers/Lecturer/CourseController.php`
- Create: `resources/views/lecturer/{courses,course-grades}.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/LecturerGradingTest.php`

**Interfaces:**
- Consumes: `CoursePolicy::viewTeaching`, `GradePolicy::updateForCourse`, `SecurityLogger`.
- Produces:
  - Routes (protected by `role:lecturer`): `GET /lecturer/courses`, `GET /lecturer/courses/{course}/grades`, `POST /lecturer/courses/{course}/grades/{student}`.
  - Grade letter helper (`80–100: A`, `75–79: A-`, `70–74: B+`, `65–69: B`, `60–64: B-`, `50–59: C`, `0–49: F`).

- [ ] **Step 1: Write failing feature tests `tests/Feature/LecturerGradingTest.php`**

Cover:
1. `test_lecturer_can_view_own_courses_and_update_enrolled_student_grade()`: `LEC001` updates `S26001`'s `BTIS2073` score to `91` -> `grades.score === 91`, `grade_letter === 'A'`, `updated_by === $lec1->id`, logs `GRADE_UPDATED`.
2. `test_lecturer_cannot_view_or_grade_another_lecturers_course()`: `LEC002` requesting `GET /lecturer/courses/{btis2073}` or `POST .../grades/{s26001}` receives `403` and logs `UNAUTHORIZED_ACCESS`.
3. `test_lecturer_cannot_grade_student_not_enrolled_in_course()`: `LEC001` posting grade for `S26003` (`BCS` student) on `BTIS2073` (`BIT` course) is rejected (`422`/`403`).
4. `test_student_accessing_lecturer_routes_gets_403_and_logs_unauthorized_access()`.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/LecturerGradingTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement `Lecturer\CourseController`, minimal views, and routes**

Verify enrollment exists (`Enrollment::where('course_id', $course->id)->where('student_id', $student->id)->exists()`), validate `score` integer `0..100`, `Grade::updateOrCreate(...)`, log `GRADE_UPDATED`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/LecturerGradingTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

Commit lecturer grading and ownership checks (`feat: implement lecturer course-scoped grading and RBAC/IDOR enforcement`).

---

### Task 7: Admin Portal — Provisioning, Lightweight Course Management, Announcements & IDS Dashboard

**Files:**
- Create: `app/Services/{UserProvisioningService,CourseService}.php`
- Create: `app/Http/Controllers/Admin/{UserController,CourseController,AnnouncementController,SecurityDashboardController}.php`
- Create: `resources/views/admin/{users,courses,announcements,security-dashboard}.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminPortalTest.php`

**Interfaces:**
- Consumes: `SecurityLogger`, `LockoutService`, `Course`, `Enrollment`, `User`, `Announcement`.
- Produces:
  - `UserProvisioningService::provision(array $data, User $admin, string $ip): array` (returns `['user' => User, 'activation_code' => string]`)
  - `CourseService::create(array $data, User $admin, string $ip): array` (returns `['course' => Course, 'enrolled_count' => int]`)
  - `CourseService::updateScheduleAndLecturer(Course $course, array $data, User $admin, string $ip): Course`
  - Routes (protected by `role:admin`): `/admin/users` (`index`, `store`, `ban`, `unban`, `unlock`), `/admin/courses` (`index`, `store`, `update`), `/admin/announcements` (`index`, `store`, `update`, `destroy`), `/admin/security` (`index`, `logsJson`, `unlockIp`, `exportCsv`).

- [ ] **Step 1: Write failing feature tests `tests/Feature/AdminPortalTest.php`**

Cover:
1. `test_non_admin_cannot_access_any_admin_route_and_logs_unauthorized_access()`: `S26001` & `LEC001` hit `/admin/users`, `/admin/courses`, `/admin/security` -> `403` + `UNAUTHORIZED_ACCESS`.
2. `test_admin_provisioning_student_generates_sequential_code_email_and_auto_enrolls_by_programme()`: provisions `BIT` student -> gets `S26006` + `s26006@edu.my`, `status === 'pending'`, one-time activation code returned, enrolled in `BTIS2073`, `BTIS2043`, `MPU3183`, logs `USER_PROVISIONED`.
3. `test_admin_ban_immediately_deletes_user_db_sessions_and_unlock_clears_lockout()`: banning active `S26001` deletes their `sessions` rows so their next request redirects to `/login`; unlocking locked account resets `failed_attempts = 0` & `locked_until = null` + logs `USER_UNLOCKED`.
4. `test_admin_course_creation_auto_enrolls_active_and_pending_students_and_validates_lecturer()`: creating `BTIS2093` (`BIT`, `LEC002`) auto-enrolls `S26001`, `S26002` (`active`) AND `S26004` (`pending`), logs `COURSE_CREATED`; duplicate `course_code` rejected; passing a student ID as `lecturer_id` rejected (`422`).
5. `test_admin_updating_course_schedule_and_lecturer_shifts_grading_access_immediately()`: reassigning `BTIS2073` to `LEC002` logs `COURSE_UPDATED`, denies `LEC001` (`403`), and allows `LEC002`.
6. `test_admin_announcements_crud_and_ids_dashboard_json_and_csv_export()`: logs filterable JSON endpoint & CSV download return `200` with expected headers and CSV rows.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/AdminPortalTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement `UserProvisioningService`, `CourseService`, all 4 Admin controllers, minimal views, and routes**

Ensure `UserProvisioningService` locks/computes next code cleanly (`S26006`, `LEC003`, `ADMIN002`), generates `ACT-XXXXXX` random code (`strtoupper(Str::random(6))` or `random_int(100000, 999999)`), stores `hash('sha256', $code)`, and auto-enrolls matching `BIT`/`BCS` + `ALL` courses. Ensure `CourseService::create()` enforces `strtoupper(trim($courseCode))` uniqueness and `User::where('id', $lecturerId)->where('role', 'lecturer')->exists()`. Ensure `CourseService::updateScheduleAndLecturer()` only updates `schedule_info` and `lecturer_id` (leaving `course_code` and `programme` immutable).

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/AdminPortalTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

Commit admin portal services, controllers, and tests (`feat: implement admin provisioning, lightweight course management, announcements, and IDS dashboard`).

---

### Task 8: `ui-ux-pro-max` Design System, Polished English UI, CSP Verification & Demo README

**Files:**
- Create: `design-system/secure-campus-sso/MASTER.md` (derived directly from `ui-ux-pro-max` CSVs & `references/pro-rules.md`)
- Modify: `package.json`, `vite.config.js`, `resources/css/app.css`, `resources/js/app.js` (bundle Tailwind + Alpine.js locally so CSP stays strict with zero external script CDNs)
- Modify: `resources/views/layouts/{app,guest}.blade.php` and all auth/student/lecturer/admin Blade views + `resources/views/errors/403.blade.php`
- Modify: `app/Http/Middleware/SecurityHeadersMiddleware.php` (tight CSP matching Vite bundle)
- Create: `README.md`
- Test: `tests/Feature/SecurityHardeningTest.php`

**Interfaces:**
- Consumes: All routes, controllers, and Blade variables established in Tasks 3–7; `ui-ux-pro-max` skill data (`C:\Users\SWK\.gemini\config\plugins\ui-ux-pro-max\skills\ui-ux-pro-max\data\*` and `references/pro-rules.md`).
- Produces: Complete English UI, production Vite build (`public/build/*`), `README.md` with demo guide, and full green `php artisan test`.

- [ ] **Step 1: Inspect `ui-ux-pro-max` data/rules and write `design-system/secure-campus-sso/MASTER.md`**

Since Python is not installed locally, read `ui-ux-pro-max` `data/styles.csv`, `data/colors.csv`, `data/typography.csv`, and `references/pro-rules.md` directly (using `read_file` or PHP CSV lookup) for an academic/security SaaS portal & dashboard (`Trust & Authority`, deep navy/slate + emerald/amber/crimson semantic severity tokens, high-contrast `>= 4.5:1`, accessible focus rings, inline SVG icons only—no emojis as UI icons, visible form labels, `44x44px` touch targets), and document it in `design-system/secure-campus-sso/MASTER.md`.

- [ ] **Step 2: Write failing test `tests/Feature/SecurityHardeningTest.php`**

Cover:
1. `test_csrf_token_is_required_on_state_changing_post_routes()`: POST `/login` or `/admin/users` without CSRF token (using `withoutMiddleware` disabled) returns `419`.
2. `test_xss_payload_in_announcement_or_name_is_escaped_in_blade_html()`: creating announcement with `<script>alert(1)</script>` renders `&lt;script&gt;alert(1)&lt;/script&gt;` in `/announcements` HTML, never raw `<script>`.
3. `test_csp_and_security_headers_block_framing_and_inline_script_abuse()`: verifies `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`.

- [ ] **Step 3: Bundle Tailwind + Alpine.js via Vite and style all English Blade views per `MASTER.md`**

Install/build npm packages (`npm install` / `npm run build` — check `BypassSandbox` rule if npm needs network; fallback cleanly if offline to local Tailwind/Alpine vendor assets), polish:
- Guest auth pages (`/login`, `/activate`, `/otp`, embedded session-scoped Mock Campus Inbox modal/panel).
- Authenticated layout with role-aware navigation, session idle countdown badge, sign-out button, English flash alerts.
- Student views (Profile with masked IC/phone + Reveal + phone update + password change, Timetable, Grades, Announcements).
- Lecturer views (My Courses, Student Grade Entry table).
- Admin views (Users & Provisioning + one-time activation code banner, Courses list + create + inline schedule/lecturer edit, Announcements CRUD, Security Monitoring Dashboard with severity badges, active account/IP lockouts + unlock buttons, filterable live-polling audit logs, CSV export).

- [ ] **Step 4: Write `README.md` with setup, seeded credentials, and BTIS2073 Demo Script**

Include exact Windows/macOS commands (`composer install`, `cp .env.example .env`, `php artisan key:generate`, `DATA_ENCRYPTION_KEY`, `php artisan migrate --seed`, `php artisan serve`), all seeded accounts (`ADMIN001`, `LEC001`, `LEC002`, `S26001–S26003`, pending `S26004`/`S26005` + activation codes), and the 5-checkpoint demo walkthrough from `Secure_Campus_SSO_Portal.md`.

- [ ] **Step 5: Run full test suite and verify build**

Run: `php artisan test`
Expected: ALL Unit and Feature tests PASS (`0` failures, `0` skipped).
Run: `php artisan route:list` and verify `public/build/manifest.json` exists.

- [ ] **Step 6: Commit**

Commit UI system, styled views, Vite build, hardening tests, and README (`feat: apply ui-ux-pro-max English portal UI, security headers, and demo docs`).

---

## Self-Review Results

- **Spec coverage check:**
  - Scheme A unified portal + DB sessions (`HttpOnly`, `SameSite=Lax`, configurable `Secure`, configurable `SESSION_IDLE_MINUTES`) -> Task 1, Task 4.
  - Pre-provisioned `@edu.my` identities + `/activate` with one-time activation code -> Task 1, Task 3.
  - `Argon2id` + `AES-256-GCM` PII encryption + masked UI + owner Reveal + phone update + password change -> Task 1, Task 2, Task 5.
  - Mock Campus Email OTP (6-digit, 5-min, 5 wrong tries, session-scoped `/mock-inbox`) -> Task 4.
  - 5-attempt/5-min account lock + 10-attempt/5-min IP lock + Admin unlock/ban (immediate session delete) -> Task 4, Task 7.
  - RBAC & IDOR `403` + `UNAUTHORIZED_ACCESS` logging -> Task 5, Task 6, Task 7.
  - Admin provisioning, lightweight Course Management (view + create + update schedule/lecturer), Announcements CRUD, live IDS dashboard + CSV export -> Task 7.
  - `ui-ux-pro-max` English UI, CSRF/XSS/CSP verification, README -> Task 8.
- **Type & signature consistency check:** Verified `FieldEncryptionService`, `StrongPasswordRule`, `SecurityLogger`, `LockoutService`, `OtpService`, `ActivationService`, `UserProvisioningService`, `CourseService`, and middleware aliases match across all tasks' `Interfaces` blocks.
- **Review Focus coverage:** All 5 failure modes have explicit assertions pinned in Tasks 3, 4, 5, 7, and 8.

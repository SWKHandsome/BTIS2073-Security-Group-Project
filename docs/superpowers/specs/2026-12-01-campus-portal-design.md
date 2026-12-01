# Secure Campus SSO & Student Portal — System Design

**Project:** BTIS2073 Information Security and Assurance Group Project (20%, 2026C)  
**Team Size:** 2–3 members  
**Target Due Date:** 2026-12-23  
**Primary UI Language:** English (`en`)  
**Status:** Approved

---

## 1. Intent & Why

This project delivers **Secure Campus SSO & Student Portal**, a working English-language campus intranet web application built for Southern University College's BTIS2073 Information Security and Assurance course (`CLO3: Initiate a safety and complete information systems`).

Rather than building a sprawling academic ERP, the system focuses on **demonstrating end-to-end web and authentication security** against concrete threats—credential stuffing, brute-force attacks, weak password storage, plaintext PII leaks, unauthorized account claiming, broken object-level authorization (IDOR), privilege escalation (RBAC bypass), session hijacking (XSS/CSRF), and unmonitored intrusion attempts—while providing clear evidence for the project report (Sections 1–9) and live demonstration checkpoints.

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
- **English Campus Portal UI (Designed with `ui-ux-pro-max`):** All pages, navigation, alerts, mock OTP emails, validation errors, and seeded academic data are in English, styled with a cohesive Tailwind/Blade design system generated via `ui-ux-pro-max`.
- **Pre-Provisioned Campus Identity & Account Activation:** Every `Student`, `Lecturer`, and `Admin` identity pairs an institutional ID with a deterministic `@edu.my` campus email (`S26001` ↔ `s26001@edu.my`, `LEC001` ↔ `lec001@edu.my`, `ADMIN001` ↔ `admin001@edu.my`). Newly provisioned students start in `pending` state (already enrolled by `Programme`) and complete onboarding on `/activate` by verifying their ID, email, and one-time activation code, entering PII (`AES-256-GCM` encrypted), and setting a strong password (`Argon2id` hashed).
- **Unified Single-Portal Login + 2FA:** One shared login entry (accepting `user_code` or `email`) for `Student`, `Lecturer`, and `Admin` with strong password validation (on activation and password change), `Argon2id` password hashing, and 6-digit Mock Campus Email OTP verification.
- **Programme-Based Auto-Enrollment & Admin Course Management:** When Admin provisions a student with a `Programme` (`BIT` or `BCS`), the system auto-generates their paired `S26xxx` ID + `s26xxx@edu.my` email and automatically enrolls them in that programme's core courses plus shared general courses in a single transaction. Admin can also view existing courses, create new courses (`course_code`, `course_name`, `programme`, `schedule_info`, assigned `Lecturer`) that automatically enroll all matching students (`pending` and `active`), and update a course's `schedule_info` or reassign its `Lecturer`.
- **Explicit Field-Level Cryptography:** Encrypt sensitive personal data (`id_number_encrypted`, `phone_encrypted`) at rest using `AES-256-GCM` with per-record random IVs and authentication tags, and mask sensitive values in the UI by default.
- **Brute-Force Defense & Basic IDS:** Lock out an account after 5 consecutive failed password attempts for **5 minutes** (`ACCOUNT_LOCKED`), lock out an IP after 10 failed login attempts across accounts/unknown emails for **5 minutes** (`IP_LOCKED`) without blocking single-machine Admin demos during account-lockout tests, and allow `Admin` to manually unlock accounts/IPs or permanently ban users (immediately revoking active sessions).
- **Strict RBAC & IDOR Protection:** Enforce role and resource-ownership policies on every server route (`403 Forbidden` + `UNAUTHORIZED_ACCESS` audit log on tampering).
- **Hardened Session & Web Security:** Server-side database sessions with `HttpOnly`, `SameSite=Lax`, configurable `Secure` cookie flag, configurable idle session timeout, CSRF tokens, parameterized Eloquent/SQL queries, Blade output escaping, and HTTP security headers (CSP, `X-Frame-Options`, `X-Content-Type-Options`).
- **Live-Demonstrable Admin & Testing Experience:** Real-time polling Security Monitoring Dashboard (filterable logs, lock status countdowns, CSV export), session-scoped Mock Campus Email Inbox for single-machine 2FA demo, pre-seeded active + pending demo dataset, and an automated PHPUnit feature test suite proving every security control.

### Non-Goals
- **No Open Public Self-Registration:** Random internet visitors cannot arbitrarily mint institutional IDs (`S26xxx`) or `@edu.my` emails; identities are issued by the university (Admin/Seeder) and claimed via `/activate`.
- **No Multi-App Federated SSO (IdP + Separate SPs):** Explicitly scoped as a unified single-portal web application (Scheme A), not cross-domain OIDC/SAML across separate applications.
- **No Real External SMTP / Mobile Authenticator App:** 2FA uses an in-app Mock Campus Email Inbox rather than external email delivery or TOTP/Google Authenticator.
- **No Full ERP Workflows:** No student self-service course add/drop, course deletion, changing a course's `course_code`/`programme` after creation, manual per-student enrollment CRUD UI, fee billing, or lecture file upload/download system; Admin course management is intentionally scoped to viewing courses, creating new courses with automatic `programme`-based enrollment, and updating `schedule_info` / reassigning `Lecturer`.
- **No Production Multi-Node Infrastructure:** No Docker cluster, Redis cluster, or external SIEM required to run.

### Anti-Goals (Failure Modes to Avoid)
- **UI-Only Security:** Hiding buttons in Blade without enforcing server-side Laravel Policies/Middleware (an attacker tampering URL IDs must hit a real `403` and generate an audit log).
- **Plaintext Storage or Unlogged Violations:** Storing plaintext PII/OTPs/activation codes or failing to log failed logins, failed activations, lockouts, password/phone updates, and `403` attempts.
- **OTP Information Disclosure:** Exposing a global unauthenticated `/mock-inbox` where anyone can read another user's or Admin's 2FA OTP.
- **Predictable Activation Takeover:** Allowing `/activate` using only `S26004` + `s26004@edu.my` without a secret one-time activation code (since the email is derivable from the Student ID).
- **Demo Friction:** Requiring external DB daemons, external mail servers, locking out `127.0.0.1` on 5 student login failures so Admin cannot log in on the same laptop, or hardcoding a 30-minute idle timeout.

---

## 3. Constraints

- **Runtime & Environment:** Local PHP 8.2+ and Composer (already available in team environment). Must run out of the box with `SQLite` (`php artisan serve`) with zero external services, while keeping migrations compatible with MySQL if needed.
- **Localhost Cookie Constraint:** Running `php artisan serve` locally uses `http://127.0.0.1:8000` or `http://localhost:8000`. The `SESSION_SECURE_COOKIE` flag must be configurable via `.env` (defaulting safely for local HTTP development, while supporting `true` over local HTTPS or Chromium `localhost` testing so DevTools inspection of `HttpOnly`, `SameSite`, and `Secure` works cleanly).
- **Academic Deliverables:** Must support GitHub source submission, live demo checkpoints, and Report Sections 1–9 (specifically Section 4 Security Risks & Requirements, Section 5 Security Features, and Section 6 Testing & Results).

---

## 4. Approaches Considered & Selected

### Scope & Auth Decisions
1. **SSO Architecture:**
   - *Scheme A — Unified Single Portal (Chosen):* Single web app with unified login, 2FA, and database-backed `HttpOnly` session cookies across role modules. Cleanest alignment with XSS/CSRF session security demos and 3-week team timeline.
   - *Scheme B — Multi-App IdP + SPs (Rejected):* Separate auth server and child apps via signed JWT/tickets. Adds cross-origin complexity without improving core rubric coverage.
2. **Campus Onboarding Model:**
   - *Pre-Provisioned Account Activation (Chosen):* Matches real university identity issuance (`S26004` ↔ `s26004@edu.my` issued together by university/Admin, claimed on `/activate` with an activation code, strong password, and PII encryption). Preserves realistic identity proofing while giving a live frontend screen to demonstrate strong password policy and `AES-256-GCM` encryption.
   - *Open Self-Registration (Rejected):* Allowing unauthenticated visitors to mint internal `@edu.my` accounts breaks campus IAM realism.
   - *Admin-Only Account Creation Without Activation (Rejected):* Removes the intuitive student-facing onboarding demo for strong passwords and PII encryption.
3. **2FA Method:**
   - *Mock Campus Email OTP (Chosen):* 6-digit single-use OTP viewable in an in-app Mock Campus Inbox. Zero external device/clock dependency during live presentation.
   - *TOTP / Google Authenticator (Rejected):* Requires phone scanning and clock sync during live demo.

### Implementation Stack Alternatives
1. **PHP + Laravel + Blade (Tailwind / Alpine.js, UI guided by `ui-ux-pro-max`) + SQLite (Chosen):**
   - *Trade-offs:* Highest architectural and testing ceiling—clean MVC + Laravel Policies for RBAC/IDOR, Database Sessions for instant Admin kick-out, built-in CSRF/Eloquent, explicit `Argon2id` + `AES-256-GCM`, reactive IDS dashboard via Alpine.js polling, and built-in PHPUnit feature tests for Report Section 6. Requires Composer and basic Laravel MVC familiarity.
2. **Native Modern PHP 8.2+ (Custom MVC + PDO + OpenSSL):**
   - *Trade-offs:* Zero framework magic, every primitive handwritten; however, 2–3 developers would spend disproportionate time building routing, middleware, templating, and test harnesses instead of security depth.
3. **Python + Flask + SQLite:**
   - *Trade-offs:* Very lightweight and transparent, but lacks Laravel's built-in Policy/Database-Session/Test ecosystem and team already has PHP + Composer ready.
4. **Node.js (Express) / Next.js:**
   - *Trade-offs:* Express requires assembling disparate security middlewares manually; Next.js abstracts away raw HTTP/cookie/CSRF mechanics that are valuable to explain in an infosec report.

---

## 5. System Design (What Was Decided)

### 5.1 User Roles, Identity Pairing & Capabilities
- **Institutional ID & Email Convention:**
  - `Student`: `S26001`, `S26002`, ... ↔ `s26001@edu.my`, `s26002@edu.my`, ...
  - `Lecturer`: `LEC001`, `LEC002`, ... ↔ `lec001@edu.my`, `lec002@edu.my`, ...
  - `Admin`: `ADMIN001`, ... ↔ `admin001@edu.my`, ...
- **Student:**
  - **Account Activation (`/activate`):** Newly provisioned `pending` students enter their assigned `user_code` (e.g., `S26004`), paired `email` (`s26004@edu.my`), one-time `activation_code` *(our call — prevents anyone from guessing `S26004` + `s26004@edu.my` alone)*, `id_number` (IC/Passport), `phone`, and a strong `password`. System hashes password (`Argon2id`), encrypts PII (`AES-256-GCM`), clears `activation_code_hash`, sets `status = active`, and logs `ACCOUNT_ACTIVATED`.
  - **Login & Security:** Login via `user_code` or `email` + 2FA OTP verification; self-service password change (requires current password, enforces strong password policy, rejects reuse).
  - **Profile & Privacy:** View own profile (`user_code`, `name`, `email`, `programme`, plus masked `id_number` and `phone` with owner-only "Reveal" toggle). *(Our call)* `user_code`, `name`, `programme`, and `id_number` are immutable after creation/activation; owner may update `phone` after verifying `current_password` (re-encrypts with a fresh random IV via `AES-256-GCM` and logs `PROFILE_UPDATED`).
  - **Academic Views:** View own enrolled timetable, read-only personal grades, and campus announcements.
- **Lecturer:**
  - Pre-provisioned by Admin (or seeded as `LEC001`, `LEC002`); activates via `/activate` if provisioned in `pending` state.
  - Login (`user_code` or `email`) + 2FA OTP verification; self-service password change and phone update.
  - View own profile, view own teaching timetable, view campus announcements.
  - View enrolled students and enter/update grades **only** for courses assigned to `lecturer_id = auth()->id()`.
- **Admin:**
  - Login (`user_code` or `email`) + 2FA OTP verification; self-service password change.
  - **User Provisioning & Management:** Issue new accounts (`name`, `role`, and `programme` for students): system auto-generates the next sequential `user_code` (`S26xxx` / `LECxxx` / `ADMINxxx`) + paired `<lowercase_code>@edu.my`, generates a one-time activation code (displayed once to Admin for onboarding), sets `status = pending`, automatically enrolls new students in all existing courses matching their `programme` or `ALL` (including Admin-created courses), and logs `USER_PROVISIONED`. Also supports ban/unban users and manually unlocking brute-force-locked accounts or locked IPs.
  - **Course Management (Lightweight — View, Create & Update Schedule/Lecturer):** View the course list (course code, course name, programme, schedule, assigned lecturer, enrolled student count), create new courses (`course_code` uppercased & unique, `course_name`, `programme` in `BIT` | `BCS` | `ALL`, `schedule_info`, `lecturer_id`), and update an existing course's `schedule_info` or reassign its `lecturer_id` (`course_code` and `programme` remain immutable so existing enrollments and grades stay intact). Server validates that `lecturer_id` belongs to a user with `role = 'lecturer'` (preventing parameter tampering), inserts new courses and auto-enrolls all matching students (`pending` and `active`) into `enrollments` in a single transaction, and logs `COURSE_CREATED` or `COURSE_UPDATED` (with course code, old/new lecturer, schedule, or enrolled count). Deleting courses is intentionally omitted to avoid cascading grade/enrollment deletion.
  - **Announcement Management** *(our call)*: create, edit, and delete campus announcements.
  - **Security Monitoring Dashboard (Basic IDS):** view real-time polling security alerts, active account & IP lockouts (with remaining countdown), filterable audit logs (`LOGIN_SUCCESS`, `LOGIN_FAIL`, `ACCOUNT_LOCKED`, `IP_LOCKED`, `ACCOUNT_ACTIVATED`, `ACTIVATION_FAIL`, `USER_PROVISIONED`, `COURSE_CREATED`, `COURSE_UPDATED`, `UNAUTHORIZED_ACCESS`, `GRADE_UPDATED`, `PASSWORD_CHANGED`, `PROFILE_UPDATED`, `USER_BANNED`, `USER_UNLOCKED`, `IP_UNLOCKED`), and export logs as CSV.

### 5.2 Authentication, 2FA & Brute-Force Protection
1. **Strong Password Policy** *(our call on concrete rules)*:
   - Enforced on Account Activation (`/activate`) and self-service password change: minimum 10 characters, at least 1 uppercase letter, 1 lowercase letter, 1 digit, and 1 special character; cannot contain the user's `user_code` or email local-part; password change cannot reuse the current password.
2. **Password Hashing**:
   - Laravel `Hash` configured with `argon2id` (`PASSWORD_ARGON2ID`), storing only salted Argon2id hashes in `users.password_hash` (`null` while `status = pending`).
3. **Brute-Force Protection (Account Lockout + IP Stuffing Lockout)**:
   - **Account Lockout (5 attempts / 5 minutes):** Consecutive failed password attempts on an existing active account increment `users.failed_attempts`. On the 5th failure, set `users.locked_until = now()->addMinutes(5)` and write `ACCOUNT_LOCKED` to `security_logs`. Further login attempts on that account are rejected until 5 minutes pass or an Admin manually unlocks the account.
   - **IP Lockout (10 attempts / 5 minutes):** Consecutive failed login (or failed activation) attempts from the same IP across accounts or non-existent identifiers increment `ip_lockouts.failed_attempts`. On the 10th failure, set `ip_lockouts.locked_until = now()->addMinutes(5)` and write `IP_LOCKED` to `security_logs`. This prevents a single-account demo lockout (5 failures on `S26001`) from blocking the presenter's `ADMIN001` login on `127.0.0.1`, while still defending against credential-stuffing / unknown-user spraying.
   - **Reset & Precedence:** Successful full login (password + OTP) resets `users.failed_attempts` for that user (and clears `ip_lockouts` failures for that IP if not locked). Banned users (`is_banned = true`) are rejected immediately and never issued an OTP. `pending` accounts attempting password login are rejected cleanly with a notice to activate at `/activate` first. Admin unlocking a user resets `failed_attempts = 0` and `locked_until = null` (and Admin can separately clear an active entry in `ip_lockouts` from the IDS dashboard).
4. **2FA Flow (Mock Campus Email OTP)**:
   - On valid password (active, neither locked nor banned), do **not** mark the session fully authenticated yet. Store `pending_2fa_user_id` in session and regenerate session ID.
   - Generate a 6-digit OTP (`random_int(100000, 999999)`), store `SHA-256` hash of the code in `otp_codes` (`expires_at = +5 min`, `attempts = 0`, `used_at = null`), and insert a simulated English email record into `mock_emails` (`user_id`, `recipient_email`, `subject`, `body`).
   - **Session-Scoped Mock Campus Inbox** *(our call)*: `/mock-inbox` (and the embedded inbox drawer on the `/otp` verification screen) is **strictly scoped to `session('pending_2fa_user_id')`** (or `auth()->id()` once logged in). Unauthenticated visitors without a pending 2FA session receive `403`/redirect, and users can never view another user's OTP email.
   - *(Our call)* Limit wrong OTP entries to 5 attempts per challenge; on the 5th invalid OTP, invalidate the OTP, clear `pending_2fa_user_id`, log `LOGIN_FAIL`, and require restarting login.
   - On valid OTP: mark OTP `used_at`, promote session to authenticated (`2fa_verified = true`, `last_activity = now()`), regenerate session ID, reset `failed_attempts`, and log `LOGIN_SUCCESS`.
5. **Self-Service Password Change**:
   - Authenticated users submit `current_password`, `new_password`, and `new_password_confirmation`.
   - Verifies `current_password`, applies the strong password policy, updates `password_hash` (`Argon2id`), invalidates any *other* active rows in `sessions` for that `user_id`, regenerates the current session ID, and logs `PASSWORD_CHANGED`.

### 5.3 Cryptography & Sensitive Data Protection
- **Explicit `AES-256-GCM` Field Encryption:**
  - Dedicated `FieldEncryptionService` using PHP `openssl_encrypt` / `openssl_decrypt` with cipher `aes-256-gcm`, random 12-byte IV (`random_bytes(12)`), and 16-byte authentication tag, keyed by a 32-byte key (`DATA_ENCRYPTION_KEY` in `.env`).
  - Store ciphertext as a structured JSON/base64 string (`iv`, `tag`, `ciphertext`) in `users.id_number_encrypted` and `users.phone_encrypted` so database inspection clearly proves ciphertext storage.
  - UI displays masked values (e.g., `********1234`, `01*-***-5678`) unless the authenticated profile owner explicitly clicks "Reveal".

### 5.4 Access Control (RBAC & IDOR)
- **Middleware Chain on Portal Routes:**
  - `auth` -> `2fa.verified` -> `ensure.not.banned` -> `session.idle.timeout`.
- **Laravel Policies (`GradePolicy`, `CoursePolicy`, `ProfilePolicy`, `AdminPolicy`):**
  - Every resource endpoint uses route model binding or explicit ID lookups checked by a Policy before returning data or mutating state.
  - On `AuthorizationException` (403), a central exception handler/listener logs `UNAUTHORIZED_ACCESS` to `security_logs` (capturing `user_id`, `ip_address`, HTTP method + path, and target resource) before returning a clean `403 Forbidden` response.
  - Examples enforced:
    - `Student` accessing `/grades/{grade}` or `/courses/{course}/grades` belonging to another student -> `403` + `UNAUTHORIZED_ACCESS` log.
    - `Lecturer` accessing or updating grades for a `course` where `lecturer_id !== auth()->id()` -> `403` + `UNAUTHORIZED_ACCESS` log.
    - `Student` or `Lecturer` accessing `/admin/*` -> `403` + `UNAUTHORIZED_ACCESS` log.

### 5.5 Session & Web Security Hardening
- **Database Sessions (`sessions` table):**
  - Cookie attributes: `HttpOnly = true`, `SameSite = lax`, `Secure = env('SESSION_SECURE_COOKIE', false)`.
  - **Idle Session Timeout:** `IdleTimeoutMiddleware` compares `now() - session('last_activity')` against `config('security.idle_timeout_minutes')` (default `15`, configurable to `1` or `2` via `.env` `SESSION_IDLE_MINUTES` for live demo — *our call*). Expired sessions are invalidated, logged, and redirected to login with a timeout notice.
  - **Immediate Ban Enforcement:** When Admin bans a user (`is_banned = true`), the controller deletes all rows in `sessions` matching `user_id` so active sessions terminate on the next request.
- **SQLi / XSS / CSRF / Headers:**
  - Eloquent ORM / parameterized queries everywhere (zero raw string concatenation in SQL).
  - Blade `{{ ... }}` auto-escaping everywhere (zero `{!! ... !!}` on user input).
  - Laravel built-in `VerifyCsrfToken` middleware on all state-changing `POST`/`PUT`/`PATCH`/`DELETE` routes.
  - `SecurityHeadersMiddleware` adds `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy: strict-origin-when-cross-origin`.

### 5.6 Database Schema
- **`users`**: `id`, `user_code` (unique, e.g. `S26001`, `LEC001`, `ADMIN001`), `name`, `email` (unique, e.g. `s26001@edu.my`), `password_hash` (nullable while `pending`), `activation_code_hash` (nullable, cleared after activation), `status` (`pending` | `active`), `role` (`student` | `lecturer` | `admin`), `programme` (nullable, `BIT` | `BCS` for students), `id_number_encrypted` (nullable until activation), `phone_encrypted` (nullable until activation), `is_banned`, `failed_attempts`, `locked_until`, `created_at`, `updated_at`
- **`ip_lockouts`**: `id`, `ip_address` (unique), `failed_attempts`, `locked_until`, `updated_at`
- **`otp_codes`**: `id`, `user_id`, `code_hash`, `attempts`, `expires_at`, `used_at`, `created_at`
- **`mock_emails`**: `id`, `user_id` (FK -> `users.id`), `recipient_email`, `subject`, `body`, `created_at`
- **`courses`**: `id`, `course_code`, `course_name`, `programme` (`BIT` | `BCS` | `ALL`), `lecturer_id` (FK -> `users.id`), `schedule_info`, `created_at`, `updated_at`
- **`enrollments`**: `id`, `student_id` (FK -> `users.id`), `course_id` (FK -> `courses.id`)
- **`grades`**: `id`, `student_id` (FK -> `users.id`), `course_id` (FK -> `courses.id`), `score`, `grade_letter`, `updated_by` (FK -> `users.id`), `updated_at`
- **`announcements`**: `id`, `title`, `content`, `posted_by` (FK -> `users.id`), `created_at`, `updated_at`
- **`security_logs`**: `id`, `user_id` (nullable FK), `ip_address`, `event_type`, `severity` (`info` | `warning` | `critical`), `detail`, `created_at`
- **`sessions`**: Standard Laravel database session table (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`)

### 5.7 Seeded Demo Data Examples & Automated Verification

#### Seeded English Demo Dataset (`php artisan migrate --seed`)
- **Active Accounts:**
  - `ADMIN001` (`admin001@edu.my`) — *Dr. Lim Wei Jian* (`admin`, `active`)
  - `LEC001` (`lec001@edu.my`) — *Ms. Tan Mei Ling* (`lecturer`, `active`)
  - `LEC002` (`lec002@edu.my`) — *Mr. Raj Kumar* (`lecturer`, `active`)
  - `S26001` (`s26001@edu.my`) — *Alice Wong* (`student`, `BIT`, `active`)
  - `S26002` (`s26002@edu.my`) — *Ben Tan* (`student`, `BIT`, `active`)
  - `S26003` (`s26003@edu.my`) — *Chloe Lim* (`student`, `BCS`, `active`)
- **Pending Activation Demo Accounts (Ready for Live `/activate` Demo):**
  - `S26004` (`s26004@edu.my`) — *Daniel Ng* (`student`, `BIT`, `pending`, pre-enrolled in `BTIS2073`, `BTIS2043`, `MPU3183`, documented demo activation code)
  - `S26005` (`s26005@edu.my`) — *Evelyn Koh* (`student`, `BCS`, `pending`, pre-enrolled in `BCS2013`, `BCS2053`, `MPU3183`, documented demo activation code)
- **Courses & Programme Auto-Enrollment:**
  - `BTIS2073` — *Information Security and Assurance* (`programme: BIT`, Lecturer: `LEC001`, `Mon 09:00–12:00, Lab B302`)
  - `BTIS2043` — *Network and System Security* (`programme: BIT`, Lecturer: `LEC002`, `Wed 14:00–17:00, Room C204`)
  - `BCS2013` — *Secure Software Development* (`programme: BCS`, Lecturer: `LEC002`, `Tue 09:00–12:00, Lab B201`)
  - `BCS2053` — *Operating Systems and Kernel Security* (`programme: BCS`, Lecturer: `LEC001`, `Thu 14:00–17:00, Room C105`)
  - `MPU3183` — *Cyber Ethics and Digital Citizenship* (`programme: ALL`, Lecturer: `LEC001`, `Fri 10:00–12:00, Hall A101`)
- **Sample Grades:** Initial scores for `S26001` (`BTIS2073: 86 / A`, `BTIS2043: 78 / A-`), `S26002` (`BTIS2073: 74 / B+`), `S26003` (`BCS2013: 81 / A-`), enabling immediate Lecturer ownership checks and Student IDOR testing.
- **Sample Announcements:**
  - *"Mandatory 2FA Rollout for All Campus Portal Accounts"*
  - *"BTIS2073 Security Project Presentation & Submission Guidelines"*
- **Baseline Security Logs:** Sample `LOGIN_SUCCESS`, `GRADE_UPDATED`, and 1 historical `LOGIN_FAIL` entry so the Admin IDS dashboard renders realistic activity on first load.

#### Automated Security Test Suite (PHPUnit)
1. Account activation flow: invalid activation code rejected + logged (`ACTIVATION_FAIL`), strong password enforcement, `Argon2id` hash verification, `AES-256-GCM` non-plaintext DB check, and `pending` accounts blocked from direct login.
2. Admin provisioning + programme auto-enrollment + Admin Course Management verification (`S26006` + `s26006@edu.my` auto-enrolled into matching `programme` + `ALL` courses; Admin creating a new course auto-enrolls matching `pending` and `active` students, rejects duplicate `course_code`, rejects non-lecturer `lecturer_id`, logs `COURSE_CREATED`; Admin updating `schedule_info` / reassigning `lecturer_id` immediately shifts Lecturer grading access and logs `COURSE_UPDATED`; non-Admin requests return `403` + `UNAUTHORIZED_ACCESS`).
3. 2FA enforcement & Mock Inbox isolation (cannot bypass `/otp` to reach `/dashboard`; valid OTP grants access; expired/used/5x wrong OTP rejected; `/mock-inbox` denies access without matching `pending_2fa_user_id` session).
4. Brute-force 5-attempt account lockout (5 min) + 10-attempt IP lockout (5 min) + `ACCOUNT_LOCKED`/`IP_LOCKED` logs + Admin manual unlock without self-locking Admin during single-machine demo.
5. Admin ban immediately invalidates active sessions.
6. RBAC & IDOR (`403` + `UNAUTHORIZED_ACCESS` log when Student views peer grade or Lecturer edits unassigned course grade).
7. Password change & phone update security (requires current password, re-encrypts phone with new IV, invalidates other sessions, logs events), idle session timeout expiry, CSRF rejection without token, and security headers presence.

---

## 6. What's Left to the Builder

- Exact Laravel project scaffolding (`composer create-project laravel/laravel` or repo-root structure), Composer package versions, and `.env.example` defaults (including `DATA_ENCRYPTION_KEY` generation command/instruction).
- Running `ui-ux-pro-max` (`--design-system` + `html-tailwind`/Blade guidance) to generate `design-system/<project>/MASTER.md` and page layouts/components (keeping CSP compatibility in mind—e.g. avoiding inline event handlers if strict CSP is enabled, or scoping CSP cleanly for Tailwind/Alpine).
- Exact route URLs, controller/service class names, and test helper structure.
- README setup instructions (including demo account credentials and `S26004`/`S26005` activation codes) for all 2–3 group members on Windows/macOS.

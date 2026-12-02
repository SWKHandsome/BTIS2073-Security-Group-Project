# BTIS2073 Project Report Complete Outline

> **Course:** BTIS2073 Information Security and Assurance (2026C)  
> **Assessment:** Group Project (20%) — 2 to 3 Members  
> **Assessed Learning Outcome:** **CLO3** — *Initiate a safety and complete information systems.*  
> **Due Date:** 23rd December 2026  
> **Project Title:** Secure Campus SSO & Student Portal  
> **Report File Naming Format:** `GroupNumber_RepresentativeStudentID_BTIS2073_Project.pdf`  
> **Source Rubric:** `BTIS2073 Project.pdf`

---

## Rubric-to-Report Section Mapping

| Rubric Section | Core Requirement (`BTIS2073 Project.pdf`) | Report Focus in This Project |
|---|---|---|
| **1. Introduction and Project Objective** | Introduce the purpose and intended users of the project | Campus portal motivation, security focus (CLO3), project objectives, scope, and 3 user roles (`student`, `lecturer`, `admin`) |
| **2. System Requirements and Design** | Describe the system requirements and design | FR/NFR specifications, Laravel 12 architecture, 10-table SQLite ERD/schema, middleware pipeline, and auth/portal user flows |
| **3. System Functions** | Develop the main functions of the system | Account activation, unified login + 2FA, profile & PII masking, student grades/timetable, lecturer grading, admin user/course/announcement/IDS management |
| **4. Security Risks and Requirements** | Identify the relevant security risks and requirements | Threat model & risk matrix (credential cracking, brute-force, IDOR, PII exposure, XSS/CSRF/session hijacking, lack of audit trail) mapped to security requirements |
| **5. Security Features** | Implement suitable security features in the system | Argon2id, StrongPasswordRule, SHA-256 OTP & activation codes, AES-256-GCM field encryption, RBAC + Policies, LockoutService + IDS, session/CSP hardening |
| **6. Testing and Results** | Test the system and present the results | Automated PHPUnit suite (`Unit` & `Feature` tests) + 5-checkpoint manual security verification & DevTools/DB evidence |
| **7. Limitations and Improvements** | Discuss the limitations and possible improvements | Mock inbox vs. SMTP/TOTP, HTTP vs. HTTPS/HSTS, single-portal SSO vs. SAML/OIDC, static `.env` key vs. KMS/rotation, threshold IDS vs. behavioral detection |
| **8. Conclusion** | Summarise the project | Summary of deliverables, achievement of CLO3, and team reflections on secure SDLC |
| **9. References** | References | OWASP, NIST, RFC, and Laravel documentation citations |

---

## Front Matter (Before Section 1)

### Cover Page
- Institution: Southern University College
- Course Code & Name: `BTIS2073 Information Security and Assurance`
- Session: `2026C`
- Project Title: `Secure Campus SSO & Student Portal`
- Group Number & Member Details (Name, Student ID, Role/Contribution)
- Lecturer Name
- Submission Date: `23rd December 2026`

### Table of Contents
- Auto-generated heading list matching Sections `1` through `9`

### List of Figures & List of Tables *(Recommended)*
- **Figures:** System Architecture Diagram, Database ERD, Authentication & 2FA Flow Diagram, UI & Security Verification Screenshots
- **Tables:** Functional Requirements Table, Risk-to-Control Matrix, Database Schema Summary, Test Case Results Table

---

## 1. Introduction and Project Objective

### 1.1 Background and Problem Statement
- Explain why university/campus information portals are high-value targets (storing academic records, personal identifiable information such as IC/Passport numbers and phone numbers, and role-privileged operations like grade modification).
- Highlight common vulnerabilities in basic student portals: weak/plaintext passwords, missing 2FA, Insecure Direct Object Reference (IDOR) on grade or profile endpoints, brute-force susceptibility, and insufficient audit logging.

### 1.2 Project Purpose and Objectives
- State the core purpose: build a small, working, security-hardened campus portal (**Secure Campus SSO & Student Portal**) that demonstrates practical defense-in-depth aligned with **CLO3**.
- List clear, measurable objectives:
  1. Provide a unified campus authentication gateway enforcing strong passwords, pre-provisioned account activation, and 2-Factor Authentication (2FA).
  2. Enforce strict Role-Based Access Control (RBAC) and object-level authorization (Anti-IDOR) across student, lecturer, and admin workflows.
  3. Protect credentials and sensitive PII at rest using modern cryptographic primitives (`Argon2id`, `SHA-256`, `AES-256-GCM`).
  4. Detect and mitigate brute-force and unauthorized access attempts in real time via automated lockouts and an Admin Security & IDS Dashboard.

### 1.3 Project Scope
- **In Scope:** Web portal built with Laravel 12 and SQLite; three user roles; self-contained local asset bundling (Vite + Tailwind CSS v4); simulated campus email inbox (`/mock-inbox`) for 2FA OTP delivery; automated unit/feature tests.
- **Out of Scope:** Integration with live university LDAP/Active Directory, external SMTP mail servers, or production TLS/cloud infrastructure (addressed in Section 7).

### 1.4 Intended Users
Present a concise role summary table:
- **Student (`student`):** Activates pre-provisioned account, logs in via 2FA, manages own profile/password, views enrolled timetable, own grades, and campus announcements.
- **Lecturer (`lecturer`):** Logs in via 2FA, views assigned courses, views enrolled students, and records/updates grades strictly for assigned courses.
- **Administrator (`admin`):** Provisions/bans/unbans/unlocks users, creates/updates courses, manages campus announcements, and monitors/exports security events on the IDS dashboard.

---

## 2. System Requirements and Design

### 2.1 Functional Requirements (FR)
Organize as a numbered table (`FR-01` to `FR-XX`) grouped by module:
- **Authentication & Onboarding:** Account activation (`/activate`), unified login (`/login`), 2FA email OTP verification & resend (`/otp`, `/otp/resend`), session-scoped mock inbox (`/mock-inbox`), logout (`/logout`).
- **Profile & Personal Security:** Masked PII display (`/profile`), password-verified PII reveal (`/profile/reveal`), password-verified phone update (`/profile/phone`), strong password change (`/profile/password`).
- **Student Module:** Timetable view (`/student/timetable`), grade list (`/student/grades`), individual grade detail (`/student/grades/{grade}`).
- **Lecturer Module:** Assigned courses list (`/lecturer/courses`), course gradebook (`/lecturer/courses/{course}/grades`), grade update (`POST /lecturer/courses/{course}/grades/{student}`).
- **Admin & Security Module:** User provisioning/ban/unban/unlock (`/admin/users`), course management (`/admin/courses`), announcement CRUD (`/admin/announcements`), real-time IDS dashboard, JSON log polling, IP unlock, and CSV export (`/admin/security`, `/admin/security/logs`, `/admin/security/export`).

### 2.2 Non-Functional Requirements (NFR)
- **Security:** Salted memory-hard password hashing, authenticated field-level encryption, strict server-side authorization, CSRF/XSS/SQLi protection, idle session expiration, HTTP security headers.
- **Usability & Availability:** Responsive UI via locally compiled Tailwind CSS v4 (zero external CDN dependency), clear validation/lockout feedback, non-disruptive per-account lockout isolation.
- **Auditability:** Persistent security event logging (`security_logs`) with severity levels (`INFO`, `WARNING`, `CRITICAL`) and CSV export.

### 2.3 System Architecture and Technology Stack
- **Stack Summary:**
  - Backend: PHP 8.2+ / Laravel 12 (`routes/web.php`, MVC + Service & Policy layers)
  - Database: SQLite (`database/database.sqlite`, database-backed `sessions`)
  - Frontend: Blade templates + Tailwind CSS v4 + Vite (`public/build/manifest.json`)
- **Middleware Pipeline:** Describe request flow through `SecurityHeadersMiddleware`, `auth`, `EnsureTwoFactorVerified` (`2fa.verified`), `EnsureNotBanned` (`not.banned`), `IdleTimeoutMiddleware` (`idle.timeout`), and `EnsureRole` (`role:*`).
- *Suggested Diagram:* **System Architecture Diagram** (Client Browser → Security Headers & Session/Auth Middleware → Controllers & Policies → Services [`ActivationService`, `OtpService`, `LockoutService`, `FieldEncryptionService`, `SecurityLogger`, `CourseService`, `UserProvisioningService`] → SQLite).

### 2.4 Database Design
- *Suggested Diagram:* **Entity-Relationship Diagram (ERD)** covering the tables in `database/migrations/2026_12_01_000001_create_campus_portal_tables.php`:
  1. `users` (`user_code`, `name`, `email`, `password_hash`, `activation_code_hash`, `status`, `role`, `programme`, `id_number_encrypted`, `phone_encrypted`, `is_banned`, `failed_attempts`, `locked_until`)
  2. `ip_lockouts` (`ip_address`, `failed_attempts`, `locked_until`, `updated_at`)
  3. `otp_codes` (`user_id`, `code_hash`, `attempts`, `expires_at`, `used_at`, `created_at`)
  4. `mock_emails` (`user_id`, `recipient_email`, `subject`, `body`, `created_at`)
  5. `courses` (`course_code`, `course_name`, `programme`, `lecturer_id`, `schedule_info`)
  6. `enrollments` (`student_id`, `course_id`, unique composite key)
  7. `grades` (`student_id`, `course_id`, `score`, `grade_letter`, `updated_by`, `updated_at`, unique composite key)
  8. `announcements` (`title`, `content`, `posted_by`)
  9. `security_logs` (`user_id`, `ip_address`, `event_type`, `severity`, `detail`, `created_at`)
  10. `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`)

### 2.5 Workflow & UI Design
- *Suggested Diagram:* **Authentication, Activation & Session Lifecycle Flowchart** (Pending User → `/activate` with `ACT-XXXXXX` → Active User → `/login` → Lockout Check → `/otp` via `/mock-inbox` → `/dashboard` → Idle Timeout / Logout).
- Briefly explain UI design choices (role-aware navigation, masked PII defaults, idle timer display, severity badges on the IDS panel).

---

## 3. System Functions

*(Include clean screenshots of each implemented module with brief figure captions.)*

### 3.1 Pre-Provisioned Account Activation & Unified Portal Login
- Pending accounts (e.g., `S26004` with `ACT-26004`) have no password until activated via `ActivationController` and `ActivationService`.
- Unified login (`LoginController`) validates credentials, checks ban/lockout status, and redirects to 2FA verification before granting `/dashboard` access.

### 3.2 Two-Factor Authentication & Mock Campus Email Inbox
- `TwoFactorController` and `OtpService` issue a 6-digit OTP and deliver it to `mock_emails` viewed via `/mock-inbox` (`MockInboxController`), scoped strictly to the pending login session.

### 3.3 User Profile & Announcement Modules
- `ProfileController` provides masked IC/Passport and phone display, on-demand reveal, phone updates, and password rotation.
- `AnnouncementController` allows all authenticated roles to view campus announcements.

### 3.4 Student Functions
- `DashboardController` (student view), `Student\TimetableController` (`/student/timetable`), and `Student\GradeController` (`/student/grades`, `/student/grades/{grade}`).

### 3.5 Lecturer Functions
- `Lecturer\CourseController` (`/lecturer/courses`, `/lecturer/courses/{course}/grades`, and grade submission `updateGrade`).

### 3.6 Administrator & Security Operations Functions
- `Admin\UserController` (provision pending/active accounts, ban/unban, manual account unlock).
- `Admin\CourseController` (create and update courses and lecturer assignments).
- `Admin\AnnouncementController` (create, edit, delete announcements).
- `Admin\SecurityDashboardController` (live-polling security log viewer, active lockout management, IP unlock, filtered CSV export).

---

## 4. Security Risks and Requirements

### 4.1 Security Risk Assessment
Present a structured **Risk Analysis Table** (`Risk ID`, `Threat / Vulnerability`, `Affected Component`, `Potential Impact`, `Severity`):
1. **R1 — Offline Password Cracking & Weak Passwords:** Compromise of database or easily guessed passwords enables account takeover.
2. **R2 — Single-Factor Credential Compromise:** Phished or leaked passwords allow immediate portal access without a second factor.
3. **R3 — Brute-Force & Credential Stuffing Attacks:** Automated login or activation guesses against user accounts or IP endpoints.
4. **R4 — Broken Access Control & IDOR:** Manipulating grade IDs (`/student/grades/{grade}`), course IDs (`/lecturer/courses/{course}/grades`), or privilege escalation to `/admin/*`.
5. **R5 — Sensitive PII Exposure:** Database dump or shoulder-surfing exposes student/staff IC/Passport and phone numbers.
6. **R6 — Session Hijacking, Idle Walk-Up & Web Attacks (XSS / CSRF / Clickjacking):** Unprotected cookies, abandoned logged-in browsers, injected scripts, forged state-changing requests, or UI redressing.
7. **R7 — Insufficient Logging & Monitoring:** Inability for administrators to detect active attacks, lockouts, or unauthorized access attempts.

### 4.2 Security Requirements Specification
Map each risk (`R1`–`R7`) to concrete security requirements (`SR-01`–`SR-07`):
- **SR-01 (Credential Confidentiality & Strength):** Salted `Argon2id` hashing; minimum 10-character complexity excluding user code/email local-part and preventing password reuse.
- **SR-02 (Multi-Factor Verification):** Time-limited, single-use, hashed 6-digit OTP required prior to portal session access.
- **SR-03 (Brute-Force Mitigation):** Per-account lockout after 5 failures and per-IP lockout after 10 failures without denying legitimate users on shared IPs when only one account is targeted.
- **SR-04 (Least Privilege & Object-Level Authorization):** Role middleware combined with resource-ownership policies on all sensitive routes; audit logging on `403` denials.
- **SR-05 (PII Protection at Rest & in UI):** Authenticated encryption (`AES-256-GCM`) with unique IV per write, default UI masking, and re-authentication for reveal/update.
- **SR-06 (Session & Transport/Browser Hardening):** Database sessions, `HttpOnly` + `SameSite=Lax` cookies, server-enforced idle timeout, CSRF tokens, auto-escaped templates, and strict CSP/frame headers.
- **SR-07 (Security Telemetry & Incident Response):** Centralized `SecurityLogger` recording auth, lockout, grading, and access-denial events for real-time admin triage.

---

## 5. Security Features

*(Map directly to `SR-01`–`SR-07` and reference actual classes/middlewares in `app/`.)*

### 5.1 Strong Password Policy & Argon2id Hashing (`SR-01`)
- `StrongPasswordRule` (`app/Rules/StrongPasswordRule.php`): enforces >= 10 chars, uppercase, lowercase, digit, symbol, rejects `user_code` or email local-part substrings, and prevents password reuse.
- `HASH_DRIVER=argon2id` stores salted `$argon2id$` digests in `users.password_hash`; plaintext passwords are never persisted.

### 5.2 Account Activation & 2FA Email OTP (`SR-02`)
- `ActivationService`: stores one-time activation codes (`ACT-XXXXXX`) as `SHA-256` hashes (`activation_code_hash`) and verifies paired `user_code` + `email`.
- `OtpService`: generates 6-digit numeric OTPs stored as `SHA-256` hashes (`otp_codes.code_hash`), 5-minute TTL, single-use (`used_at`), max 5 failed attempts before invalidation, plus route throttling (`throttle:6,1`) on resend and `EnsureTwoFactorVerified` middleware gating protected routes.

### 5.3 Brute-Force Lockout & Real-Time IDS Dashboard (`SR-03`, `SR-07`)
- `LockoutService`: 5 consecutive failed password attempts trigger a 5-minute `ACCOUNT_LOCKED` state; 10 failed attempts from the same IP across login/activation trigger `IP_LOCKED` in `ip_lockouts`.
- `SecurityLogger` & `Admin\SecurityDashboardController`: logs structured events (`LOGIN_SUCCESS`, `LOGIN_FAIL`, `ACCOUNT_LOCKED`, `IP_LOCKED`, `UNAUTHORIZED_ACCESS`, `SESSION_TIMEOUT`, etc.) with `INFO`/`WARNING`/`CRITICAL` severity, 10-second polling (`/admin/security/logs`), manual account/IP unlock, and filtered CSV export.

### 5.4 RBAC & Anti-IDOR Policies (`SR-04`)
- `EnsureRole` middleware enforces coarse-grained role isolation (`student`, `lecturer`, `admin`).
- Laravel Policies (`GradePolicy`, `CoursePolicy`, `ProfilePolicy`) enforce fine-grained ownership:
  - Students can view only their own `Grade` records.
  - Lecturers can view/update grades only for `Course` records assigned to their `lecturer_id` and enrolled students.
  - Unauthorized access returns `403` and triggers a `CRITICAL UNAUTHORIZED_ACCESS` audit entry.

### 5.5 Field-Level PII Encryption & Re-Authentication (`SR-05`)
- `FieldEncryptionService`: encrypts `id_number_encrypted` and `phone_encrypted` using **AES-256-GCM** with `DATA_ENCRYPTION_KEY`, generating a fresh 12-byte random IV and 16-byte authentication tag per write (stored as authenticated JSON payload).
- `ProfileController`: masks IC/Passport and phone by default in `/profile`; revealing full PII (`/profile/reveal`) or updating phone (`/profile/phone`) requires verifying `current_password`.

### 5.6 Session Security, Idle Timeout & Web Hardening (`SR-06`)
- Database-backed sessions with `HttpOnly` and `SameSite=Lax` cookies.
- `IdleTimeoutMiddleware`: tracks activity and terminates idle sessions after `SESSION_IDLE_MINUTES` (default 15 min), logging `SESSION_TIMEOUT` (with passive polling exemption on `/admin/security/logs` so background log polling does not falsely reset or break admin idle tracking—explain the `idle.timeout:passive` route design).
- `EnsureNotBanned` middleware immediately blocks banned users.
- `SecurityHeadersMiddleware`: sets `Content-Security-Policy` (`default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'`), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy: strict-origin-when-cross-origin`.
- Laravel CSRF protection on state-changing forms, Blade `{{ }}` output escaping against XSS, and Eloquent parameterized queries against SQL injection.

---

## 6. Testing and Results

### 6.1 Automated Test Suite Execution (`php artisan test`)
*(Run `php artisan test` after final changes and insert actual command output/screenshot & pass counts here.)*
- **Unit Tests (`tests/Unit/`):**
  - `FieldEncryptionServiceTest.php` — AES-256-GCM encryption/decryption, unique IVs, tamper detection.
  - `StrongPasswordRuleTest.php` — Complexity, forbidden substrings, edge cases.
  - `SecurityLoggerTest.php` — Event persistence and severity recording.
- **Feature Tests (`tests/Feature/`):**
  - `DatabaseSeedTest.php` — Seeded accounts, roles, courses, enrollments.
  - `ActivationTest.php` — Pending account activation (`ACT-XXXXXX`), invalid code handling.
  - `AuthAndLockoutTest.php` — Login, 2FA OTP lifecycle, 5-attempt account lockout, 10-attempt IP lockout.
  - `StudentPortalAndIdorTest.php` — Student grade/timetable access and Anti-IDOR `403` enforcement.
  - `LecturerGradingTest.php` — Assigned course grading and cross-lecturer `403` denial.
  - `AdminPortalTest.php` — User/course/announcement management, ban/unlock, security dashboard & CSV export.
  - `SecurityHardeningTest.php` — Idle timeout, security headers, cookie flags, re-auth requirements.

### 6.2 Manual Security Verification & Demo Checkpoints
Present a **Verification Results Table** (`Test ID`, `Checkpoint / Scenario`, `Test Data`, `Expected Result`, `Observed Result`, `Evidence Figure`):
- **TC-01 — Database Encryption Inspection:** Inspect `users` row for `S26001` via `tinker` / DB Browser; verify `$argon2id$` prefix on `password_hash` and AES-256-GCM JSON (`iv`, `tag`, `ciphertext`) on PII columns.
- **TC-02 — Account Activation, 2FA OTP & Masked PII:** Activate `S26004` (`ACT-26004`), confirm `/dashboard` blocked prior to `/otp`, verify OTP via `/mock-inbox`, check masked PII and password-gated reveal/update on `/profile`.
- **TC-03 — Brute-Force Lockout & IDS Alerting:** Trigger 5 failed logins on `S26002` (`ACCOUNT_LOCKED`), confirm `ADMIN001` still logs in from `127.0.0.1`, observe `CRITICAL`/`WARNING` badges on `/admin/security`, unlock `S26002`, and export CSV.
- **TC-04 — RBAC & Anti-IDOR Enforcement:** As `S26001`, access own grade (`200 OK`) vs. peer's grade ID or `/admin/users` (`403` + `UNAUTHORIZED_ACCESS` log); as `LEC001`, update `BTIS2073` grade vs. accessing `LEC002`'s `BTIS2043` (`403`).
- **TC-05 — Session Security, Idle Timeout & HTTP Headers:** Inspect `HttpOnly` and `SameSite=Lax` in DevTools -> Application -> Cookies; inspect CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` in DevTools -> Network; verify idle countdown and server-side expiry (`SESSION_TIMEOUT`).

---

## 7. Limitations and Improvements

### 7.1 Current Limitations
1. **Simulated 2FA Delivery:** Uses an internal session-scoped `/mock-inbox` rather than external SMTP or authenticator-app TOTP/WebAuthn.
2. **Local HTTP Development Environment:** Running on `http://127.0.0.1` prevents enforcing HTTPS-only `Secure` cookies and HSTS (`Strict-Transport-Security`) locally.
3. **Single-Application SSO Scope:** Demonstrates unified portal authentication across internal modules rather than federated multi-application SSO protocols (SAML 2.0 / OpenID Connect).
4. **Static Key & Threshold-Based IDS:** `DATA_ENCRYPTION_KEY` is configured via `.env` without automated key rotation/KMS; IDS relies on static failure thresholds rather than anomaly/geo-IP heuristics.

### 7.2 Future Improvements
1. Integrate **OAuth 2.0 / OpenID Connect (OIDC)** or **SAML 2.0** Identity Provider (IdP) support for cross-system campus SSO.
2. Add **TOTP (RFC 6238)** / **FIDO2 WebAuthn** passkeys and production SMTP/TLS email delivery.
3. Deploy behind HTTPS reverse proxy with **HSTS**, `Secure` cookie flag, and centralized **KMS** with key rotation.
4. Enhance IDS with rate-adaptive behavioral rules, automated IP reputation checks, and SIEM log forwarding.

---

## 8. Conclusion
- Restate the project goal and summarize how the **Secure Campus SSO & Student Portal** fulfills **CLO3** by integrating practical academic portal workflows with layered security controls.
- Highlight the key technical achievements: `Argon2id` + strong password rules, `SHA-256` activation/2FA OTP, `AES-256-GCM` PII encryption, RBAC + Anti-IDOR policies, brute-force lockout + real-time IDS dashboard, and hardened session/CSP headers verified by automated and manual tests.
- Conclude with brief team lessons learned on secure-by-design software engineering.

---

## 9. References
*(Format consistently in APA 7th or IEEE style; include only sources actually consulted during report writing.)*
1. OWASP Foundation. *OWASP Top 10:2021* (especially A01 Broken Access Control, A02 Cryptographic Failures, A07 Identification and Authentication Failures).
2. OWASP Foundation. *Authentication Cheat Sheet*, *Authorization Cheat Sheet*, *Insecure Direct Object Reference Prevention Cheat Sheet*, and *Session Management Cheat Sheet*.
3. Grassi, P. A., et al. (NIST). *NIST Special Publication 800-63B: Digital Identity Guidelines — Authentication and Lifecycle Management*.
4. Dworkin, M. (NIST). *NIST Special Publication 800-38D: Recommendation for Block Cipher Modes of Operation: Galois/Counter Mode (GCM) and GMAC*.
5. Biryukov, A., Dinu, D., & Khovratovich, D. *RFC 9106: Argon2 Memory-Hard Function for Password Hashing and Proof-of-Work Applications*.
6. Laravel Documentation (v12.x). *Authentication, Authorization (Policies), Encryption, Hashing, Validation, and CSRF Protection*.

---

## Appendix / Pre-Submission Checklist (`BTIS2073 Project.pdf`)
- [ ] Lecturer's approval obtained for the selected project
- [ ] Working system (`Secure Campus SSO & Student Portal`) verified on clean setup (`php artisan migrate:fresh --seed` & `php artisan test`)
- [ ] GitHub repository link prepared with complete source code, `README.md`, and project files
- [ ] Project report exported as PDF and named: `GroupNumber_RepresentativeStudentID_BTIS2073_Project.pdf`
- [ ] Presentation slides prepared (matching demo checkpoints & report sections)
- [ ] Turnitin similarity report generated and verified within college threshold

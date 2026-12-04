# Member 1 Report Outline — Sections 1, 2 & 3

> **Assigned To:** Member 1  
> **Assigned Sections:** **1. Introduction and Project Objective**, **2. System Requirements and Design**, & **3. System Functions**  
> **Master Outline:** `outline/BTIS2073_Report_Outline.md`  
> **Project Title:** Secure Campus SSO & Student Portal  
> **Rubric Alignment:** `BTIS2073 Project.pdf` (CLO3)

---

## Cross-Team Coordination Notes

- **Getting Screenshots for Section 3:** The running application is hosted on the system owner's machine (writing Sections 5 & 6). Ask them for the UI screenshots listed in Section 3 below—do **not** invent mockups when real screenshots are available.
- **Scope Boundary with Section 5:**
  - In **Section 2 & 3**, focus on *who the users are*, *what requirements/architecture/database/UI the system has*, and *how each functional module works* from a user/system perspective.
  - Keep deep cryptographic and defensive code internals (`Argon2id` parameters, `AES-256-GCM` IV/tag structure, middleware internals, policy enforcement logic) concise here, as those are covered in detail in **Section 5**.
- **References (Section 9):** Keep a list of any sources you cite (e.g., Laravel 12 docs, WCAG 2.1, ERD/UML references) to merge into Section 9.

---

## 1. Introduction and Project Objective

> *Rubric Requirement: Introduce the purpose and intended users of the project.*

### 1.1 Background and Problem Statement
- Explain why university/campus portals are critical systems handling academic records (timetables, grades, announcements) and sensitive Personal Identifiable Information (PII) such as IC/Passport numbers and phone numbers.
- Describe common security pitfalls in naive campus portals: weak or plaintext passwords, lack of 2-Factor Authentication (2FA), Insecure Direct Object Reference (IDOR) allowing students to view peers' grades, brute-force login vulnerability, stale session/cache exposure, and lack of administrative audit trails.

### 1.2 Project Purpose and Objectives
- State the overarching goal: build a small, working, security-focused campus web portal (**Secure Campus SSO & Student Portal**) satisfying **CLO3** (*Initiate a safety and complete information systems*).
- List 4 concrete objectives:
  1. Provide a unified campus sign-in and account activation portal protected by strong passwords and 2FA Email OTP.
  2. Support day-to-day academic workflows across Students, Lecturers, and Administrators under strict role and ownership boundaries.
  3. Safeguard stored credentials and personal data (PII) against unauthorized disclosure.
  4. Equip administrators with real-time security monitoring, lockout controls, and audit log export.

### 1.3 Project Scope
- **In Scope:** Laravel 12 web application with SQLite database; 3 user roles; self-contained local CSS/JS bundle (no external CDNs); Light/Dark institutional UI; simulated session-scoped campus email inbox (`/mock-inbox` and `/otp` popover) for 2FA testing.
- **Out of Scope:** External university LDAP/Active Directory integration, live SMTP email servers, and production cloud TLS hosting (discussed in Section 7).

### 1.4 Intended Users
Include a clear **Intended Users & Responsibilities Table** covering the 3 roles:
1. **Student (`student`)** — Activates pre-provisioned account, signs in with 2FA, views/updates own profile (with password-gated PII reveal/phone change), views personal timetable, own grades, and campus announcements.
2. **Lecturer (`lecturer`)** — Signs in with 2FA, views assigned courses, views enrolled student rosters, enters/updates grades strictly for assigned courses, and views announcements.
3. **Administrator (`admin`)** — Provisions new user accounts, reissues activation codes for pending accounts, bans/unbans/unlocks accounts, manages courses and announcements, and monitors/filters/exports security logs on the IDS dashboard.

---

## 2. System Requirements and Design

> *Rubric Requirement: Describe the system requirements and design.*

### 2.1 Functional Requirements (FR)
Present a numbered **Functional Requirements Table** (`FR-01` to `FR-XX`, Priority, Role, Description):
- **Authentication & Onboarding:**
  - Pre-provisioned account activation (`/activate`), including automatic session binding of `User Code` and `Campus Email` when redirected from `/login`.
  - Unified portal login (`/login`), 2FA 6-digit OTP verification & resend (`/otp`, `/otp/resend`), session-scoped mock campus inbox (`/mock-inbox` + header popover), and logout (`/logout`).
- **Profile & Personalization:**
  - Masked PII display (`/profile`), password-verified full PII reveal (`/profile/reveal`), password-verified phone update (`/profile/phone`), strong password change (`/profile/password`), and Light/Dark theme toggle.
- **Student Portal:**
  - Enrolled class timetable (`/student/timetable`), grade overview (`/student/grades`), and individual grade breakdown (`/student/grades/{grade}`).
- **Lecturer Portal:**
  - Assigned course listing (`/lecturer/courses`), course gradebook (`/lecturer/courses/{course}/grades`), and score/grade update (`POST /lecturer/courses/{course}/grades/{student}`).
- **Administrator & Security Operations:**
  - User provisioning, activation code reissue (`POST /admin/users/{user}/reissue-activation`), account ban/unban/unlock (`/admin/users`).
  - Course creation/editing (`/admin/courses`) and announcement CRUD (`/admin/announcements`).
  - Security & IDS Dashboard (`/admin/security`): severity KPIs, active account/IP lockout unlock, paginated high-severity alerts (`alerts_page`) and audit logs (`logs_page`), live log polling (`/admin/security/logs`), multi-field filtering, and CSV export (`/admin/security/export`).

### 2.2 Non-Functional Requirements (NFR)
- **Security:** Salted password hashing, field-level PII encryption, RBAC & object-level authorization, session idle timeout, CSRF/XSS/SQLi protection, strict HTTP security headers/CSP.
- **Usability & Accessibility:** Responsive desktop/mobile layout, Light/Dark modes meeting WCAG AA contrast (`>= 4.5:1` text, `>= 3:1` UI borders/focus rings), `>= 44x44px` (`min-h-11`) touch targets, and clear error/lockout feedback.
- **Maintainability & Auditability:** Layered MVC + Service + Policy architecture, zero external CDN dependencies, 10-per-page log pagination, and downloadable CSV audit reports.

### 2.3 System Architecture and Technology Stack
- **Technology Stack:**
  - **Backend:** PHP 8.2+ / Laravel 12 (`routes/web.php`, Controllers, Middleware, Policies, Services)
  - **Database:** SQLite (`database/database.sqlite`, database-backed `sessions`)
  - **Frontend:** Laravel Blade + reusable UI components (`resources/views/components/ui/*`) + Tailwind CSS v4 (`@tailwindcss/vite`, `resources/css/app.css`) + Vanilla JS (`resources/js/app.js`)
- **Middleware Pipeline:** Explain how incoming requests pass through global `SecurityHeadersMiddleware`, then `auth`, `2fa.verified` (`EnsureTwoFactorVerified`), `not.banned` (`EnsureNotBanned`), `idle.timeout` (`IdleTimeoutMiddleware` / passive mode for polling), and `role:*` (`EnsureRole`).
- **Diagram to Draw:** **System Architecture Diagram** (Browser → Middleware Layer → Controllers & Policies → Domain Services → SQLite Database).

### 2.4 Database Design (ERD & Schema Summary)
- **Diagram to Draw:** **Entity-Relationship Diagram (ERD)** showing relationships among the **10 tables** from `database/migrations/2026_12_01_000001_create_campus_portal_tables.php`:
  1. `users` — Account identity (`user_code`, `email`, `role`, `programme`, `status`), security columns (`password_hash`, `activation_code_hash`, `is_banned`, `failed_attempts`, `locked_until`), and encrypted PII (`id_number_encrypted`, `phone_encrypted`).
  2. `ip_lockouts` — Per-IP failure tracking (`ip_address`, `failed_attempts`, `locked_until`).
  3. `otp_codes` — Hashed 2FA challenges (`user_id`, `code_hash`, `attempts`, `expires_at`, `used_at`).
  4. `mock_emails` — Simulated campus inbox messages (`user_id`, `recipient_email`, `subject`, `body`).
  5. `courses` — Course catalog assigned to lecturers (`course_code`, `course_name`, `programme`, `lecturer_id`, `schedule_info`).
  6. `enrollments` — Many-to-many student-course mapping (`student_id`, `course_id`, unique pair).
  7. `grades` — Student course scores & letter grades (`student_id`, `course_id`, `score`, `grade_letter`, `updated_by`, unique pair).
  8. `announcements` — Campus notices (`title`, `content`, `posted_by`).
  9. `security_logs` — Audit trail (`user_id`, `ip_address`, `event_type`, `severity`, `detail`, `created_at`).
  10. `sessions` — Active database-backed user sessions (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`).

### 2.5 Workflow & Institutional UI Design
- **Diagram to Draw:** **Authentication, Activation & 2FA Flowchart**
  - Show both paths: (a) Pending user attempts `/login` → session binds user → `/activate` (locked `User Code` & `Email` + `ACT-XXXXXX`) → `/login`; (b) Active user signs in at `/login` → lockout check → `/otp` (retrieve OTP from floating Mock Inbox popover or `/mock-inbox`) → `/dashboard` → Idle Timeout or Logout.
- **UI Design Highlights:**
  - Structured Institutional Card Taxonomy (`kpi-card`, `action-card`, `section-card`, `notice-card`, `badge`, `empty-state`, `pagination`, `theme-toggle`).
  - Light & Dark semantic token system with automatic OS preference fallback and explicit header toggle.

---

## 3. System Functions

> *Rubric Requirement: Develop the main functions of the system.*  
> *(Describe each module's user-facing functionality and insert real screenshots provided by the system owner.)*

### 3.1 Pre-Provisioned Account Activation & Unified Login
- Explain how pre-provisioned pending accounts (e.g., `S26004` with `ACT-26004`) activate using their activation code, IC/Passport, phone number, and a compliant password.
- Explain the session-bound UX: attempting to log in with a pending account redirects to `/activate` with `User Code` and `Campus Email` pre-filled and locked (with a switch/return option), whereas direct `/activate` visits allow manual input.
- *Screenshot placeholder:* `/login` page & `/activate` page.

### 3.2 Two-Factor Authentication & Mock Campus Email Inbox
- After valid credentials at `/login`, users are directed to `/otp` (centered single-card layout).
- Explain the top-right **Mock Campus Email Inbox** popover button (with dismissible red unread dot) and the full `/mock-inbox` page, plus the `Resend OTP` control.
- *Screenshot placeholder:* `/otp` page with Mock Inbox popover open.

### 3.3 Dashboard, Profile & Campus Announcements
- **Role-Aware Dashboard (`/dashboard`):** Displays account identity card, role-relevant KPI/action cards (e.g., student course/grade summary; admin quick action cards), and recent campus announcements.
- **Profile & Security (`/profile`):** Shows masked IC/Passport and phone number, `Reveal Full PII` form, `Update Phone Number` form, and `Change Password` form.
- **Announcements (`/announcements`):** Chronological stream of campus notices (`notice-card`) readable by all authenticated roles.
- *Screenshot placeholder:* `/dashboard`, `/profile`, and `/announcements`.

### 3.4 Student Portal Functions
- **Timetable (`/student/timetable`):** Displays enrolled courses, course codes, assigned lecturers, and schedule slots.
- **Grades (`/student/grades` & `/student/grades/{grade}`):** Lists enrolled course grades (score, letter grade, status badge) and allows drilling into individual grade details.
- *Screenshot placeholder:* `/student/timetable` and `/student/grades`.

### 3.5 Lecturer Portal Functions
- **Assigned Courses (`/lecturer/courses`):** Lists only courses assigned to the logged-in lecturer.
- **Course Gradebook (`/lecturer/courses/{course}/grades`):** Displays enrolled students for that course and lets the lecturer submit/update numeric scores (automatically computing letter grades).
- *Screenshot placeholder:* `/lecturer/courses` and `/lecturer/courses/{course}/grades`.

### 3.6 Administrator & Security Operations Functions
- **User Directory & Provisioning (`/admin/users`):** Create new student/lecturer/admin accounts (receives one-time `ACT-XXXXXX`), **Reissue Code** for pending accounts, **Ban/Unban** users, and **Unlock** locked accounts.
- **Course & Announcement Management (`/admin/courses`, `/admin/announcements`):** Create/edit courses and assign lecturers; publish, update, and delete campus notices.
- **Security & IDS Dashboard (`/admin/security`):** Severity summary KPIs, active account/IP lockout unlock panels, paginated **Recent High-Severity Alerts** and **Security Audit Logs** (10/page), aligned filter bar (`Severity`, `Event Type`, `IP Address`), 10-second live polling, and `Export Filtered CSV`.
- *Screenshot placeholder:* `/admin/users`, `/admin/courses`, and `/admin/security`.

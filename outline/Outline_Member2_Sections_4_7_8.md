# Member 2 Report Outline — Sections 4, 7 & 8

> **Assigned To:** Member 2  
> **Assigned Sections:** **4. Security Risks and Requirements**, **7. Limitations and Improvements**, & **8. Conclusion** *(+ coordinating **9. References** & Front Matter / Submission Checklist merge)*  
> **Master Outline:** `outline/BTIS2073_Report_Outline.md`  
> **Project Title:** Secure Campus SSO & Student Portal  
> **Rubric Alignment:** `BTIS2073 Project.pdf` (CLO3)

---

## Cross-Team Coordination Notes

- **Sync with Section 5 (Me / System Owner):** Keep the Risk IDs (**`R1`–`R7`**) and Security Requirement IDs (**`SR-01`–`SR-07`**) in Section 4 **identical** to the ones referenced in Section 5 so the reader sees a 1-to-1 trace from Risk -> Requirement -> Implemented Feature.
- **Sync with Section 6 (Me / System Owner):** Section 8 (Conclusion) should reflect the verified capabilities and test/demo outcomes reported in Section 6 without claiming unsupported metrics.
- **Compiling Section 9 & Final PDF:** Collect references from Member 1 and the system owner, format consistently (APA 7th or IEEE), and verify the final PDF naming format (`GroupNumber_RepresentativeStudentID_BTIS2073_Project.pdf`) and submission checklist.

---

## 4. Security Risks and Requirements

> *Rubric Requirement: Identify the relevant security risks and requirements.*

### 4.1 Security Risk Assessment
Build a structured **Risk Analysis Table** with columns: `Risk ID` | `Threat / Vulnerability` | `Target Asset / Component` | `Potential Impact` | `Likelihood / Severity`:

1. **`R1` — Offline Password Cracking & Weak Credentials**
   - *Threat:* Users choosing predictable passwords (e.g., based on student ID/email) or database compromise exposing weak/unsalted hashes.
   - *Impact:* Mass credential cracking and unauthorized account takeover.
2. **`R2` — Single-Factor Credential Compromise & Onboarding Credential Exposure**
   - *Threat:* Phished/leaked passwords granting immediate access; unverified activation target tampering or browser caching (`Back`/refresh) re-exposing one-time activation codes on admin pages.
   - *Impact:* Unauthorized portal login or hijacking of pending student/staff accounts before activation.
3. **`R3` — Brute-Force & Credential Stuffing Attacks**
   - *Threat:* Automated guessing against `/login` or `/activate` endpoints targeting specific user codes or spraying across accounts from one IP.
   - *Impact:* Account compromise or service degradation for legitimate campus users sharing a campus NAT/Wi-Fi IP.
4. **`R4` — Broken Access Control, IDOR & Stale Banned Sessions**
   - *Threat:* Authenticated users tampering with URL identifiers (e.g., `/student/grades/{grade}`, `/lecturer/courses/{course}/grades`), accessing `/admin/*` endpoints, or a newly banned user continuing to act via an existing active session.
   - *Impact:* Breach of confidentiality (viewing peers' grades) and integrity (unauthorized grade modification).
5. **`R5` — Sensitive PII Exposure (At Rest & Shoulder-Surfing)**
   - *Threat:* Unencrypted IC/Passport numbers or phone numbers in SQLite being leaked in a backup/DB dump, or full PII displayed by default in shared lab/classroom environments.
   - *Impact:* Severe student/staff privacy breach and regulatory/institutional non-compliance.
6. **`R6` — Session Hijacking, Idle Walk-Up, Web Attacks (XSS / CSRF / Clickjacking) & CSV Formula Injection**
   - *Threat:* JavaScript theft of session cookies, unattended logged-in terminals, inline script execution, forged cross-site state-changing requests, iframe clickjacking, or malicious `=cmd|...` strings inside exported audit CSV files.
   - *Impact:* Session takeover, unauthorized admin/lecturer actions, or workstation compromise when admins open exported CSV logs in Excel.
7. **`R7` — Insufficient Logging, Alerting & Incident Visibility**
   - *Threat:* Absence of structured audit logs, severity classification, or real-time lockout visibility.
   - *Impact:* Brute-force and IDOR probing go unnoticed; impossible to trace incidents after an attack.

### 4.2 Security Requirements Specification
Map each risk (`R1`–`R7`) to measurable **Security Requirements** (`SR-01`–`SR-07`):

- **`SR-01` — Credential Confidentiality & Password Strength *(mitigates R1)***
  - Enforce memory-hard salted hashing (`Argon2id`) with zero plaintext storage, minimum 10-character complexity (upper/lower/digit/symbol), rejection of `user_code`/email substrings, and password reuse prevention.
- **`SR-02` — Multi-Factor Authentication & Onboarding Integrity *(mitigates R2)***
  - Require a time-limited (5 min), single-use, hashed 6-digit OTP (`SHA-256`, max 5 attempts) before granting portal access; hash one-time activation codes (`SHA-256`), bind login-redirected activation identity in session, support atomic code reissue, and enforce `Cache-Control: no-store` on flashed credential pages.
- **`SR-03` — Isolated Brute-Force Mitigation *(mitigates R3)***
  - Lock targeted accounts after 5 failed attempts (5-minute cooldown) and offending IPs after 10 failures across auth flows, while ensuring a single-account lockout does not deny legitimate users on the same IP.
- **`SR-04` — Least Privilege, Anti-IDOR & Immediate Revocation *(mitigates R4)***
  - Enforce route-level RBAC plus object-ownership Policies (`GradePolicy`, `CoursePolicy`, `ProfilePolicy`) returning `403` and logging `CRITICAL UNAUTHORIZED_ACCESS` on violations; immediately terminate active database sessions upon banning a user.
- **`SR-05` — PII Encryption at Rest & Masked Disclosure *(mitigates R5)***
  - Encrypt IC/Passport and phone fields using authenticated encryption (`AES-256-GCM`) with unique random IV per write, mask PII by default in `/profile`, and require `current_password` re-authentication to reveal or update PII.
- **`SR-06` — Session, Browser & Export Hardening *(mitigates R6)***
  - Store sessions server-side with `HttpOnly` + `SameSite=Lax` cookies; enforce configurable idle session timeout; protect forms with CSRF tokens and output escaping; enforce strict CSP (`script-src 'self'`, zero inline JS including Light/Dark toggle), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, and CSV formula sanitization on exported logs.
- **`SR-07` — Real-Time Security Telemetry & Triage *(mitigates R7)***
  - Record all authentication, lockout, reissue, ban, grading, and access-denial events in a centralized audit log with severities (`info`, `warning`, `critical`), paginated IDS dashboard, live polling (passive to idle timeout), manual unlock controls, and filtered CSV export.

---

## 7. Limitations and Improvements

> *Rubric Requirement: Discuss the limitations and possible improvements.*

### 7.1 Current Limitations
Discuss honest, concrete engineering trade-offs of the current academic prototype:
1. **Simulated 2FA Channel (`/mock-inbox`):** OTPs are written to an internal database table (`mock_emails`) and viewed in a session-scoped mock inbox instead of being dispatched over an external SMTP server or hardware/app-based TOTP.
2. **Local HTTP Development Context:** Demonstrated locally over `http://127.0.0.1`, which prevents enabling HTTPS-only `Secure` cookie flags and `Strict-Transport-Security` (HSTS) headers without TLS termination.
3. **Single-Portal SSO Scope:** Implements unified institutional authentication across internal portal modules (Profile, Timetable, Grades, Announcements, Admin/IDS), rather than federated multi-application SSO protocols across separate SPs (Service Providers).
4. **Static Environment Key & Rule-Threshold IDS:** `DATA_ENCRYPTION_KEY` is managed statically in `.env` without automated key rotation or a Hardware Security Module (HSM)/KMS; the IDS triggers on fixed failure counts (`5` account / `10` IP) rather than behavioral or geolocation anomaly detection.
5. **SQLite Concurrency Ceiling:** SQLite is lightweight and ideal for a 2–3 member prototype, but high-concurrency university enrollment/grading workloads would require a client-server RDBMS.

### 7.2 Possible Future Improvements
Tie each improvement directly back to a limitation above:
1. **Federated Campus SSO (OIDC / SAML 2.0):** Evolve the authentication service into a standards-compliant Identity Provider (IdP) supporting OpenID Connect or SAML 2.0 across multiple campus web applications.
2. **Production MFA Options:** Integrate real SMTP/TLS email delivery alongside **TOTP (RFC 6238)** authenticator apps and **FIDO2/WebAuthn** passkeys.
3. **Transport & Key Management Hardening:** Deploy behind an HTTPS reverse proxy with **HSTS**, `Secure` cookie attributes, and centralized KMS with periodic key rotation for `DATA_ENCRYPTION_KEY`.
4. **Database & SIEM Scaling:** Migrate from SQLite to PostgreSQL/MySQL and stream `security_logs` to an external SIEM platform with adaptive rate-limiting and anomaly detection.

---

## 8. Conclusion

> *Rubric Requirement: Summarise the project.*

### 8.1 Project Summary & Achievement of Objectives
- Summarize how the **Secure Campus SSO & Student Portal** successfully delivers a complete, usable campus portal for Students, Lecturers, and Administrators while embedding layered security throughout authentication, authorization, data storage, frontend delivery, and monitoring.
- Explicitly connect back to **CLO3** (*Initiate a safety and complete information systems*) and confirm how the risks identified in Section 4 (`R1`–`R7`) were addressed by the implemented controls (`SR-01`–`SR-07`) and verified in Section 6.

### 8.2 Key Technical Takeaways & Team Reflections
- **Defense-in-Depth Mindset:** Security is not a single login page—combining `Argon2id`, `SHA-256` 2FA/activation codes, `AES-256-GCM` PII encryption, RBAC + Anti-IDOR policies, strict CSP (even for Light/Dark UI interactions), and real-time IDS telemetry prevents single points of failure.
- **Usability vs. Security Balance:** Features like session-bound activation, floating Mock Inbox popovers, passive IDS polling exemptions, and per-account lockout isolation show that strong security can remain practical for everyday campus users.

---

## 9. References & Submission Coordination *(Team Merge Section)*

> *Confirm with your group who formats and compiles the final document.*

### Suggested Core References (Verify & Format in APA 7th or IEEE)
1. OWASP Foundation — *OWASP Top 10:2021* (A01, A02, A03, A07)
2. OWASP Foundation — *Authentication*, *Authorization*, *IDOR Prevention*, *Session Management*, and *CSV Injection* Cheat Sheets
3. NIST — *SP 800-63B (Digital Identity Guidelines)* & *SP 800-38D (GCM / GMAC)*
4. IETF — *RFC 9106 (Argon2 Memory-Hard Function)*
5. W3C — *Web Content Accessibility Guidelines (WCAG) 2.1*
6. Laravel 12 Official Documentation — *Authentication, Authorization (Policies), Encryption, Hashing, Validation, Pagination, CSRF*

### Final Submission Checklist (`BTIS2073 Project.pdf`)
- [ ] Lecturer approval obtained for the project topic
- [ ] All 9 sections + Cover Page + Table of Contents merged and consistently formatted
- [ ] Report exported to PDF and named: `GroupNumber_RepresentativeStudentID_BTIS2073_Project.pdf`
- [ ] GitHub repository link (source code + project files) ready
- [ ] Working system demo ready
- [ ] Presentation slides completed
- [ ] Turnitin similarity report generated

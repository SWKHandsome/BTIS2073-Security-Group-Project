# Campus Portal UX & Activation Adjustments — Short Design

**Date:** 2026-12-02
**Size:** Small change (5 scoped UI, auth flow, and admin provisioning adjustments; zero database schema changes)

## Intent & Scope

Refine five concrete usability and security details in the Secure Campus SSO & Student Portal without altering database tables or existing security invariants.

## Approaches & Decisions

1. **Mock Campus Email Inbox (`/otp`, Option A):**
   - Return `resources/views/auth/otp.blade.php` to a centered single-card layout (`max-w-lg`) matching `/login`.
   - Add an optional `@yield('header-actions')` slot next to the `2FA Protected Session` badge in `resources/views/layouts/guest.blade.php`.
   - Render a `44x44px` email icon button (always visible across mobile and desktop, with unread/email count badge) that toggles an anchored top-right floating popover (`z-50`) showing session-scoped mock emails, latest message on top, `Open Full Mock Inbox` link (`/mock-inbox`), and click-outside / `Escape` dismissal via `resources/js/app.js` (strict CSP, zero inline scripts).

2. **Admin Navigation Bar Compatibility (`layouts/app.blade.php`, Option A):**
   - Shorten verbose nav labels (`Profile & Security`, `Users`, `Courses`, `Manage Notices`, `Security & IDS`) while keeping full headings inside pages and dashboard quick links.
   - Raise the horizontal nav breakpoint from `md` to `lg` (`lg:block` / `lg:hidden` toggle) and apply `whitespace-nowrap` with `lg:flex-nowrap lg:overflow-x-auto` fallback so the 7 admin items never wrap onto an orphan second row.

3. **Bound Student Code & Email on `/activate` (Option 1):**
   - In `LoginController::store`, store `pending_activation_user_id` in session when redirecting a non-banned pending account to `/activate`.
   - In `ActivationController` and `resources/views/auth/activate.blade.php`, when `pending_activation_user_id` resolves to a valid non-banned pending user, display `User Code` and `Campus Email` as locked read-only fields with a `Back to Sign In` / switch option (which clears the binding), and enforce the session-bound `user_code` and `email` server-side on `POST /activate`.
   - Preserve editable `user_code` / `email` inputs on direct `/activate` visits without a session binding so existing direct activation flows and tests remain compatible.

4. **Profile `Update Phone Number` Input Alignment (`resources/views/profile.blade.php`):**
   - Wrap the `New Phone Number` label in a matching `flex min-h-11 items-center` container and set explicit `h-11` on both inputs so `New Phone Number` and `Current Password` align horizontally and match in pixel height.

5. **Admin Activation Code `Reissue Code` + `Cache-Control: no-store`:**
   - Keep `activation_code_hash` strictly one-way SHA-256 (no plaintext or extra encrypted column).
   - Add a `Reissue Code` button (with `data-confirm`) next to `Ban` for `pending` accounts in `resources/views/admin/users.blade.php`, backed by `POST /admin/users/{user}/reissue-activation` (`UserController::reissueActivation` + `UserProvisioningService::reissueActivationCode`).
   - Reissuing runs inside a DB transaction with `lockForUpdate()`, rejects non-pending accounts, overwrites `activation_code_hash` with a fresh `ACT-XXXXXX`, logs `ACTIVATION_CODE_REISSUED`, and flashes `provisioned_user` once.
   - Whenever `GET /admin/users` renders flashed `provisioned_user` credentials, respond with `Cache-Control: no-store, no-cache, must-revalidate` so refreshing or navigating back cannot expose the one-time code again.

## Non-Goals & Constraints

- No database migrations or schema changes.
- Strict CSP (`default-src 'self'; script-src 'self'`), zero inline JS/event handlers, English UI copy, `>= 44px` touch targets (`min-h-11`), and full PHPUnit + `npm run build` verification.

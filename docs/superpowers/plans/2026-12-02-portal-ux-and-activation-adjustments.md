# Portal UX & Activation Adjustments Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver five targeted UI, navigation, activation identity-binding, form alignment, and one-time activation code reissue improvements in the Secure Campus SSO & Student Portal.

**Architecture:** All changes stay within existing Laravel Blade views, Vite vanilla JS (`resources/js/app.js`), Auth controllers, and `UserProvisioningService` with zero database migrations. Security invariants (strict CSP `script-src 'self'`, SHA-256 activation code hashing, `no-store` caching on one-time secret responses, and session-scoped inbox isolation) are preserved and verified by PHPUnit feature tests plus `npm run build`.

**Tech Stack:** Laravel 12, Blade, Tailwind CSS v4, Vite, PHPUnit.

**Spec:** [2026-12-02-portal-ux-and-activation-adjustments-design.md](file:///c:/Github/BTIS2073-Security-Group-Project/docs/superpowers/specs/2026-12-02-portal-ux-and-activation-adjustments-design.md)

## Global Constraints

- Zero database migrations or schema changes.
- Strict Content Security Policy: `script-src 'self'`, zero inline `<script>` tags, zero inline `on*=` attributes.
- All UI copy, error messages, and audit logs in English (`en`).
- Minimum `44x44px` (`min-h-11` / `size-11`) touch targets on interactive controls.
- Full `npm run build` and `php artisan test` must pass before completion.

## Review Focus

- Tampering `user_code` or `email` in `POST /activate` while `pending_activation_user_id` is bound in session must still activate/check ONLY the bound user, never another user.
- Reissuing an activation code on a non-pending or banned account must be rejected with validation error and must not alter `activation_code_hash`.
- Old activation code must immediately stop working once `reissueActivationCode` overwrites `activation_code_hash`.
- `/admin/users` rendering `provisioned_user` must include `Cache-Control: no-store` so browser back/cache cannot re-expose the one-time code.
- `/otp` popover markup must remain free of inline scripts/handlers and keep `/mock-inbox` session isolation intact.

---

### Task 1: Top-Right Mock Inbox Popover on `/otp`

**Files:**
- Modify: `resources/views/layouts/guest.blade.php:14-36`
- Modify: `resources/views/auth/otp.blade.php:4-113`
- Modify: `resources/js/app.js:121-138,291-298`
- Test: `tests/Feature/AuthAndLockoutTest.php`

**Interfaces:**
- Produces: `@yield('header-actions')` slot in `guest.blade.php`; `[data-mock-inbox-toggle]` and `#mock-inbox-popover` DOM hooks initialized by `initMockInboxPopover()` in `resources/js/app.js`.

- [ ] **Step 1: Add failing assertions in `tests/Feature/AuthAndLockoutTest.php` checking `/otp` renders the header email trigger and `#mock-inbox-popover` without inline scripts**

Add assertions in `test_mock_inbox_is_isolated_to_pending_2fa_session_and_five_wrong_otps_invalidates_challenge`:
```php
$otpPage = $this->get('/otp');
$otpPage->assertOk();
$otpPage->assertSee('data-mock-inbox-toggle', false);
$otpPage->assertSee('id="mock-inbox-popover"', false);
$otpPage->assertSee('max-w-lg', false);
```

- [ ] **Step 2: Run the test to confirm it fails**

Run: `php artisan test --filter=test_mock_inbox_is_isolated_to_pending_2fa_session_and_five_wrong_otps_invalidates_challenge`
Expected: FAIL because `data-mock-inbox-toggle` and `mock-inbox-popover` do not exist yet.

- [ ] **Step 3: Update `guest.blade.php`, `otp.blade.php`, and `resources/js/app.js`**

- In `resources/views/layouts/guest.blade.php`, wrap the right side of the header in `<div class="flex items-center gap-2 sm:gap-3">` containing the existing `2FA Protected Session` pill and `@yield('header-actions')`.
- In `resources/views/auth/otp.blade.php`, set `@section('container-width', 'max-w-lg')`, remove the two-column grid wrapper, keep only the centered 2FA form card in `@section('content')`, and move the Mock Campus Email Inbox into `@section('header-actions')` as a `relative` wrapper with:
  - A `size-11` button (`data-mock-inbox-toggle`, `aria-expanded="false"`, `aria-controls="mock-inbox-popover"`, `aria-label="Toggle Mock Campus Email Inbox"`) featuring an envelope SVG and unread count badge (`$emails->count()`).
  - An anchored floating popover `#mock-inbox-popover` (`hidden absolute right-0 top-full z-50 mt-2 w-[min(24rem,calc(100vw-2rem))] max-h-[75vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-4 text-slate-900 shadow-xl`) showing the latest email on top, scrollable list, and `Open Full Mock Inbox` link to `route('mock-inbox.index')`.
- In `resources/js/app.js`, replace `initMockInboxDrawer()` with `initMockInboxPopover()` that toggles `hidden` on `#mock-inbox-popover`, updates `aria-expanded`, closes on outside click, and closes on `Escape` (returning focus to the trigger when closed via `Escape`).

- [ ] **Step 4: Build assets and run the test**

Run: `npm run build; php artisan test --filter=test_mock_inbox_is_isolated_to_pending_2fa_session_and_five_wrong_otps_invalidates_challenge`
Expected: PASS

---

### Task 2: Single-Row Admin Navigation Bar & Profile Phone Input Alignment

**Files:**
- Modify: `resources/views/layouts/app.blade.php:84,96-194`
- Modify: `resources/views/profile.blade.php:89-124`
- Test: `tests/Feature/AdminPortalTest.php`, `tests/Feature/StudentPortalAndIdorTest.php`

**Interfaces:**
- Consumes: `resources/js/app.js` `initMobileNavigation()` (`[data-nav-toggle]`, `[data-nav-menu]`).

- [ ] **Step 1: Update `resources/views/layouts/app.blade.php` and `resources/views/profile.blade.php`**

- In `resources/views/layouts/app.blade.php`:
  - Change `[data-nav-toggle]` visibility from `md:hidden` to `lg:hidden`.
  - Change `#primary-navigation-menu` classes from `md:block` to `lg:block`, and its inner container to `mx-auto flex max-w-7xl flex-col gap-1 px-4 py-2 sm:px-6 lg:flex-row lg:flex-nowrap lg:items-center lg:gap-1 lg:overflow-x-auto lg:px-8`.
  - Add `whitespace-nowrap shrink-0` to `$navLinkBase`.
  - Shorten labels: `Profile & Security`, `Users`, `Courses`, `Manage Notices`, `Security & IDS`.
- In `resources/views/profile.blade.php`:
  - In `Update Phone Number` (`sm:grid-cols-2 sm:items-end`), wrap `<label for="phone">` in `<div class="flex min-h-11 items-center">...</div>` matching the `Current Password` label/toggle row height, and replace `min-h-11` with `h-11` on both `#phone` and `#phone_current_password`.

- [ ] **Step 2: Build assets and run existing admin & student portal tests**

Run: `npm run build; php artisan test tests/Feature/AdminPortalTest.php tests/Feature/StudentPortalAndIdorTest.php`
Expected: PASS

---

### Task 3: Bind & Lock `User Code` and `Campus Email` When Redirected from `/login` to `/activate`

**Files:**
- Modify: `app/Http/Controllers/Auth/LoginController.php:27-34,98-111`
- Modify: `app/Http/Controllers/Auth/ActivationController.php:17-50`
- Modify: `resources/views/auth/activate.blade.php:16-56`
- Test: `tests/Feature/ActivationTest.php`

**Interfaces:**
- Consumes: `session('pending_activation_user_id')` set by `LoginController::store`.
- Produces: Locked `user_code` and `email` presentation on `/activate` and server-side enforcement in `ActivationController::store`.

- [ ] **Step 1: Write failing tests in `tests/Feature/ActivationTest.php`**

Add `test_pending_login_redirect_binds_and_locks_user_code_and_email_on_activate`:
```php
public function test_pending_login_redirect_binds_and_locks_user_code_and_email_on_activate(): void
{
    $this->seed();
    $s4 = User::where('user_code', 'S26004')->firstOrFail();
    $s5 = User::where('user_code', 'S26005')->firstOrFail();

    $loginRedirect = $this->post('/login', [
        'identifier' => 'S26004',
        'password' => 'anything',
    ]);
    $loginRedirect->assertRedirect('/activate');
    $loginRedirect->assertSessionHas('pending_activation_user_id', $s4->id);

    $activatePage = $this->get('/activate');
    $activatePage->assertOk();
    $activatePage->assertSee('S26004');
    $activatePage->assertSee('s26004@edu.my');
    $activatePage->assertDontSee('name="user_code"', false);
    $activatePage->assertDontSee('name="email"', false);

    // Tampered user_code/email in POST payload must be ignored; S26004 is enforced and S26005 stays pending
    $this->from('/activate')->post('/activate', [
        'user_code' => 'S26005',
        'email' => 's26005@edu.my',
        'activation_code' => 'ACT-26005',
        'id_number' => '040101-14-5678',
        'phone' => '019-8765432',
        'password' => 'Campus#2026Safe',
        'password_confirmation' => 'Campus#2026Safe',
    ])->assertRedirect('/activate')->assertSessionHasErrors('activation_code');

    $this->assertSame('pending', $s4->fresh()->status);
    $this->assertSame('pending', $s5->fresh()->status);

    // Valid activation with S26004's activation code succeeds even without user_code/email in POST body
    $this->post('/activate', [
        'activation_code' => 'ACT-26004',
        'id_number' => '040101-14-5678',
        'phone' => '019-8765432',
        'password' => 'Campus#2026Safe',
        'password_confirmation' => 'Campus#2026Safe',
    ])->assertRedirect('/login')->assertSessionMissing('pending_activation_user_id');

    $this->assertSame('active', $s4->fresh()->status);
}
```

- [ ] **Step 2: Run the test to confirm it fails**

Run: `php artisan test --filter=test_pending_login_redirect_binds_and_locks_user_code_and_email_on_activate`
Expected: FAIL because `pending_activation_user_id` is not bound or enforced yet.

- [ ] **Step 3: Implement session binding in `LoginController`, `ActivationController`, and `activate.blade.php`**

- In `LoginController::show`: if `$request->boolean('switch')`, call `$request->session()->forget('pending_activation_user_id')`.
- In `LoginController::store`: before redirecting non-banned pending user to `activate.show`, set `$request->session()->put('pending_activation_user_id', $user->id)`.
- In `ActivationController`: add `resolveBoundPendingUser(Request $request): ?User` returning the `User` only if `! $user->is_banned && $user->status === 'pending' && $user->activation_code_hash !== null` (otherwise forgetting `pending_activation_user_id` and returning `null`).
  - `show(Request $request)`: pass `['boundUser' => $this->resolveBoundPendingUser($request)]`.
  - `store(Request $request)`: if `$boundUser !== null`, validate only `activation_code`, `id_number`, `phone`, `password` and pass `$boundUser->user_code` and `$boundUser->email` to `ActivationService::activate(...)`; after activation succeeds, `$request->session()->forget('pending_activation_user_id')`. Otherwise keep the existing `user_code` + `email` validation for direct `/activate` submissions.
- In `resources/views/auth/activate.blade.php`:
  - Update `Back to Sign In` link to `route('login', ['switch' => 1])` when `$boundUser !== null`.
  - When `$boundUser !== null`, render `User Code` and `Campus Email` as locked read-only display blocks (no `name="user_code"` / `name="email"` `<input>`) with a clear `Locked to your sign-in account` note.

- [ ] **Step 4: Run `ActivationTest` to verify it passes**

Run: `php artisan test tests/Feature/ActivationTest.php`
Expected: PASS

---

### Task 4: Admin `Reissue Code` Action + `Cache-Control: no-store` on `/admin/users`

**Files:**
- Modify: `app/Services/UserProvisioningService.php`
- Modify: `app/Http/Controllers/Admin/UserController.php:27-60`
- Modify: `routes/web.php:73-79`
- Modify: `resources/views/admin/users.blade.php:188-218`
- Test: `tests/Feature/AdminPortalTest.php`

**Interfaces:**
- Produces: `UserProvisioningService::reissueActivationCode(User $targetUser, User $admin, string $ip): string` and route `admin.users.reissue` (`POST /admin/users/{user}/reissue-activation`).

- [ ] **Step 1: Write failing test in `tests/Feature/AdminPortalTest.php`**

Add `test_admin_can_reissue_activation_code_for_pending_user_with_no_store_cache_and_old_code_invalidated`:
```php
public function test_admin_can_reissue_activation_code_for_pending_user_with_no_store_cache_and_old_code_invalidated(): void
{
    $this->seed();
    $admin = $this->signInWithOtp('ADMIN001');

    $s4 = User::where('user_code', 'S26004')->firstOrFail();
    $s1 = User::where('user_code', 'S26001')->firstOrFail();

    // Active user cannot have activation code reissued
    $this->from('/admin/users')
        ->post("/admin/users/{$s1->id}/reissue-activation")
        ->assertRedirect('/admin/users')
        ->assertSessionHasErrors('user');

    // Reissuing for pending S26004 generates a new code, logs event, and sets Cache-Control: no-store on render
    $reissueResponse = $this->post("/admin/users/{$s4->id}/reissue-activation");
    $reissueResponse->assertRedirect('/admin/users');
    $reissueResponse->assertSessionHas('provisioned_user');

    $newCode = session('provisioned_user')['activation_code'] ?? '';
    $this->assertMatchesRegularExpression('/^ACT-\d{6}$/', $newCode);
    $this->assertNotSame('ACT-26004', $newCode);

    $usersPage = $this->get('/admin/users');
    $usersPage->assertOk();
    $usersPage->assertSee($newCode);
    $this->assertStringContainsString('no-store', strtolower((string) $usersPage->headers->get('Cache-Control')));

    // Refreshing /admin/users no longer displays the one-time activation code
    $refreshedPage = $this->get('/admin/users');
    $refreshedPage->assertOk();
    $refreshedPage->assertDontSee($newCode);

    $this->assertDatabaseHas('security_logs', [
        'user_id' => $admin->id,
        'event_type' => 'ACTIVATION_CODE_REISSUED',
        'severity' => 'info',
    ]);

    // Old ACT-26004 is rejected; new reissued code activates S26004
    $this->post('/logout')->assertRedirect('/login');
    $this->from('/activate')->post('/activate', [
        'user_code' => 'S26004',
        'email' => 's26004@edu.my',
        'activation_code' => 'ACT-26004',
        'id_number' => '040101-14-5678',
        'phone' => '019-8765432',
        'password' => 'Campus#2026Safe',
        'password_confirmation' => 'Campus#2026Safe',
    ])->assertRedirect('/activate')->assertSessionHasErrors('activation_code');

    $this->post('/activate', [
        'user_code' => 'S26004',
        'email' => 's26004@edu.my',
        'activation_code' => $newCode,
        'id_number' => '040101-14-5678',
        'phone' => '019-8765432',
        'password' => 'Campus#2026Safe',
        'password_confirmation' => 'Campus#2026Safe',
    ])->assertRedirect('/login');

    $this->assertSame('active', $s4->fresh()->status);
}
```

- [ ] **Step 2: Run the test to confirm it fails**

Run: `php artisan test --filter=test_admin_can_reissue_activation_code_for_pending_user_with_no_store_cache_and_old_code_invalidated`
Expected: FAIL with 404 / missing route.

- [ ] **Step 3: Implement `reissueActivationCode`, route, controller method, `no-store` header, and `Reissue Code` button**

- In `app/Services/UserProvisioningService.php`, add `reissueActivationCode(User $targetUser, User $admin, string $ip): string` using `DB::transaction` + `lockForUpdate()`, throwing `ValidationException` on `'user'` if `$lockedUser->status !== 'pending'` or `$lockedUser->is_banned`, generating `'ACT-' . random_int(100000, 999999)`, updating `activation_code_hash`, logging `ACTIVATION_CODE_REISSUED`, and returning the new plaintext code.
- In `routes/web.php`, register `Route::post('/users/{user}/reissue-activation', [AdminUserController::class, 'reissueActivation'])->name('users.reissue');`.
- In `app/Http/Controllers/Admin/UserController.php`:
  - Update `index()` to return `response()->view('admin.users', ...)->header('Cache-Control', 'no-store, no-cache, must-revalidate')` whenever `$request->session()->has('provisioned_user')`.
  - Add `reissueActivation(Request $request, User $user): RedirectResponse` calling `reissueActivationCode(...)` and flashing `status` + `provisioned_user` identically to `store()`.
- In `resources/views/admin/users.blade.php`, next to `Ban`/`Unban` inside the Actions cell, render a `Reissue Code` POST form (`route('admin.users.reissue', $account)`) with `data-confirm` when `$account->status === 'pending' && ! $account->is_banned`.

- [ ] **Step 4: Run full test suite & frontend build**

Run: `npm run build; php artisan test`
Expected: All tests pass, zero CSP/inline-script regressions.

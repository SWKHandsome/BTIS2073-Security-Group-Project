<?php

namespace Tests\Feature;

use App\Models\IpLockout;
use App\Models\MockEmail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthAndLockoutTest extends TestCase
{
    use RefreshDatabase;

    private function extractLatestOtpForUser(User $user): string
    {
        $email = MockEmail::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->firstOrFail();

        preg_match('/\b(\d{6})\b/', $email->body, $matches);

        $this->assertNotEmpty($matches[1] ?? null, 'Expected a 6-digit OTP in mock email body.');

        return $matches[1];
    }

    public function test_user_can_login_with_trimmed_user_code_or_email_and_otp(): void
    {
        $this->seed();
        $student1 = User::where('user_code', 'S26001')->firstOrFail();

        $this->get('/login')->assertOk();

        $loginResponse = $this->post('/login', [
            'identifier' => ' s26001 ',
            'password' => 'Campus@2026!',
        ]);

        $loginResponse->assertRedirect('/otp');
        $loginResponse->assertSessionHas('pending_2fa_user_id', $student1->id);
        $this->assertGuest();

        // /dashboard must remain blocked prior to OTP verification
        $this->get('/dashboard')->assertRedirect('/login');

        $sessionIdBeforeOtp = session()->getId();
        $otp = $this->extractLatestOtpForUser($student1);

        $otpResponse = $this->post('/otp', [
            'otp' => $otp,
        ]);

        $otpResponse->assertRedirect('/dashboard');
        $otpResponse->assertSessionHas('2fa_verified', true);
        $otpResponse->assertSessionMissing('pending_2fa_user_id');
        $this->assertAuthenticatedAs($student1);
        $this->assertNotSame($sessionIdBeforeOtp, session()->getId());

        $this->get('/dashboard')->assertOk();

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $student1->id,
            'event_type' => 'LOGIN_SUCCESS',
            'severity' => 'info',
        ]);

        // Logout and verify trimmed uppercase email login also works
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $student2 = User::where('user_code', 'S26002')->firstOrFail();
        $emailLogin = $this->post('/login', [
            'identifier' => ' S26002@EDU.MY ',
            'password' => 'Campus@2026!',
        ]);

        $emailLogin->assertRedirect('/otp');
        $emailLogin->assertSessionHas('pending_2fa_user_id', $student2->id);

        $otp2 = $this->extractLatestOtpForUser($student2);
        $this->post('/otp', ['otp' => $otp2])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($student2);
    }

    public function test_pending_and_banned_users_cannot_login(): void
    {
        $this->seed();
        $pendingStudent = User::where('user_code', 'S26004')->firstOrFail();

        $pendingResponse = $this->post('/login', [
            'identifier' => 'S26004',
            'password' => 'Campus@2026!',
        ]);

        $pendingResponse->assertRedirect('/activate');
        $this->assertGuest();
        $this->assertSame(0, OtpCode::where('user_id', $pendingStudent->id)->count());
        $this->assertSame(0, MockEmail::where('user_id', $pendingStudent->id)->count());

        $bannedStudent = User::where('user_code', 'S26002')->firstOrFail();
        $bannedStudent->update(['is_banned' => true]);

        $bannedResponse = $this->from('/login')->post('/login', [
            'identifier' => 'S26002',
            'password' => 'Campus@2026!',
        ]);

        $bannedResponse->assertRedirect('/login');
        $bannedResponse->assertSessionHasErrors('identifier');
        $this->assertGuest();
        $this->assertSame(0, OtpCode::where('user_id', $bannedStudent->id)->count());
        $this->assertSame(0, MockEmail::where('user_id', $bannedStudent->id)->count());
        $this->assertDatabaseHas('security_logs', [
            'user_id' => $bannedStudent->id,
            'event_type' => 'LOGIN_FAIL',
        ]);
    }

    public function test_five_failed_passwords_lock_account_for_five_minutes_without_locking_admin_ip(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26001')->firstOrFail();
        $admin = User::where('user_code', 'ADMIN001')->firstOrFail();

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'identifier' => 'S26001',
                'password' => 'WrongPass#99',
            ])->assertSessionHasErrors();
        }

        $student->refresh();
        $this->assertSame(5, $student->failed_attempts);
        $this->assertNotNull($student->locked_until);
        $this->assertTrue($student->locked_until->isFuture());

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $student->id,
            'event_type' => 'ACCOUNT_LOCKED',
            'severity' => 'critical',
        ]);

        // Valid password for locked student is still rejected
        $this->from('/login')->post('/login', [
            'identifier' => 'S26001',
            'password' => 'Campus@2026!',
        ])->assertSessionHasErrors();
        $this->assertSame(0, OtpCode::where('user_id', $student->id)->count());

        // Admin on the same IP (127.0.0.1) is NOT IP-locked and can still log in
        $adminLogin = $this->post('/login', [
            'identifier' => 'ADMIN001',
            'password' => 'Campus@2026!',
        ]);
        $adminLogin->assertRedirect('/otp');

        $adminOtp = $this->extractLatestOtpForUser($admin);
        $this->post('/otp', ['otp' => $adminOtp])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_ten_failed_attempts_across_unknown_accounts_lock_ip_for_five_minutes(): void
    {
        $this->seed();

        for ($i = 1; $i <= 10; $i++) {
            $this->from('/login')->post('/login', [
                'identifier' => "unknown{$i}@edu.my",
                'password' => 'WrongPass#99',
            ])->assertSessionHasErrors();
        }

        $ipLockout = IpLockout::where('ip_address', '127.0.0.1')->firstOrFail();
        $this->assertSame(10, $ipLockout->failed_attempts);
        $this->assertNotNull($ipLockout->locked_until);
        $this->assertTrue($ipLockout->locked_until->isFuture());

        $this->assertDatabaseHas('security_logs', [
            'ip_address' => '127.0.0.1',
            'event_type' => 'IP_LOCKED',
            'severity' => 'critical',
        ]);

        // Valid account from locked IP is blocked without issuing OTP
        $admin = User::where('user_code', 'ADMIN001')->firstOrFail();
        $this->from('/login')->post('/login', [
            'identifier' => 'ADMIN001',
            'password' => 'Campus@2026!',
        ])->assertSessionHasErrors();
        $this->assertSame(0, OtpCode::where('user_id', $admin->id)->count());
    }

    public function test_expired_account_lockout_recovers_automatically_on_valid_login(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26001')->firstOrFail();

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'identifier' => 'S26001',
                'password' => 'WrongPass#99',
            ])->assertSessionHasErrors();
        }

        $student->refresh();
        $this->assertSame(5, $student->failed_attempts);
        $this->assertNotNull($student->locked_until);

        $this->travel(6)->minutes();

        $loginResponse = $this->post('/login', [
            'identifier' => 'S26001',
            'password' => 'Campus@2026!',
        ]);

        $loginResponse->assertRedirect('/otp');

        $student->refresh();
        $this->assertSame(0, $student->failed_attempts);
        $this->assertNull($student->locked_until);

        $otp = $this->extractLatestOtpForUser($student);
        $this->post('/otp', ['otp' => $otp])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($student);
    }

    public function test_mock_inbox_is_isolated_to_pending_2fa_session_and_five_wrong_otps_invalidates_challenge(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26001')->firstOrFail();
        $admin = User::where('user_code', 'ADMIN001')->firstOrFail();

        // Unauthenticated visitor without pending_2fa_user_id gets 403
        $this->get('/mock-inbox')->assertForbidden();

        // Seed another user's mock email to verify isolation
        MockEmail::create([
            'user_id' => $admin->id,
            'recipient_email' => $admin->email,
            'subject' => 'Campus Portal Verification Code (2FA)',
            'body' => 'Admin secret OTP code: 999888',
        ]);

        $this->post('/login', [
            'identifier' => 'S26001',
            'password' => 'Campus@2026!',
        ])->assertRedirect('/otp');

        $otpPage = $this->get('/otp');
        $otpPage->assertOk();
        $otpPage->assertSee('data-mock-inbox-toggle', false);
        $otpPage->assertSee('id="mock-inbox-popover"', false);
        $otpPage->assertSee('max-w-lg', false);
        $otpPage->assertSee('s26001@edu.my');

        $inboxResponse = $this->get('/mock-inbox');
        $inboxResponse->assertOk();
        $inboxResponse->assertSee('s26001@edu.my');
        $inboxResponse->assertDontSee('admin001@edu.my');
        $inboxResponse->assertDontSee('999888');

        $validOtp = $this->extractLatestOtpForUser($student);
        $wrongOtp = $validOtp === '000000' ? '111111' : '000000';

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $resp = $this->from('/otp')->post('/otp', ['otp' => $wrongOtp]);
            $resp->assertRedirect('/otp');
            $resp->assertSessionHasErrors('otp');
            $resp->assertSessionHas('pending_2fa_user_id', $student->id);
        }

        // 5th wrong OTP invalidates the challenge
        $fifthResp = $this->from('/otp')->post('/otp', ['otp' => $wrongOtp]);
        $fifthResp->assertRedirect('/login');
        $fifthResp->assertSessionHasErrors();
        $fifthResp->assertSessionMissing('pending_2fa_user_id');
        $this->assertGuest();

        $otpRow = OtpCode::where('user_id', $student->id)->latest('id')->firstOrFail();
        $this->assertSame(5, $otpRow->attempts);
        $this->assertNotNull($otpRow->used_at);

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $student->id,
            'event_type' => 'LOGIN_FAIL',
            'severity' => 'warning',
        ]);
    }

    public function test_idle_timeout_expires_session_and_security_headers_are_present(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26001')->firstOrFail();

        $this->post('/login', [
            'identifier' => 'S26001',
            'password' => 'Campus@2026!',
        ])->assertRedirect('/otp');

        $otp = $this->extractLatestOtpForUser($student);
        $this->post('/otp', ['otp' => $otp])->assertRedirect('/dashboard');

        $dashboardResponse = $this->get('/dashboard');
        $dashboardResponse->assertOk();
        $dashboardResponse->assertHeader('X-Frame-Options', 'DENY');
        $dashboardResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $dashboardResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $dashboardResponse->assertHeader(
            'Content-Security-Policy',
            "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'"
        );

        $sessionCookieName = config('session.cookie');
        $sessionCookie = collect($dashboardResponse->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === $sessionCookieName);

        $this->assertNotNull($sessionCookie, 'Expected Laravel session cookie on response.');
        $this->assertTrue($sessionCookie->isHttpOnly());
        $this->assertSame('lax', strtolower((string) $sessionCookie->getSameSite()));

        // Travel past SESSION_IDLE_MINUTES
        $idleMinutes = (int) config('security.idle_timeout_minutes', 15);
        $this->travel($idleMinutes + 1)->minutes();

        $expiredResponse = $this->get('/dashboard');
        $expiredResponse->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNull(session('2fa_verified'));
    }

    public function test_otp_resend_invalidates_previous_otp_and_banned_session_is_terminated(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26001')->firstOrFail();

        $this->post('/login', [
            'identifier' => 'S26001',
            'password' => 'Campus@2026!',
        ])->assertRedirect('/otp');

        $firstOtp = $this->extractLatestOtpForUser($student);

        $this->post('/otp/resend')->assertRedirect('/otp');
        $secondOtp = $this->extractLatestOtpForUser($student);

        // Previous OTP must no longer work
        if ($firstOtp !== $secondOtp) {
            $this->from('/otp')->post('/otp', ['otp' => $firstOtp])
                ->assertRedirect('/otp')
                ->assertSessionHasErrors('otp');
        }

        $this->post('/otp', ['otp' => $secondOtp])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($student);

        // Banning the user terminates active session on next request via EnsureNotBanned
        $student->update(['is_banned' => true]);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_exceeding_otp_resend_cap_invalidates_challenge_and_logs_login_fail(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26001')->firstOrFail();

        $this->post('/login', [
            'identifier' => 'S26001',
            'password' => 'Campus@2026!',
        ])->assertRedirect('/otp');

        // Up to 3 resends are allowed per pending_2fa_user_id challenge
        for ($i = 1; $i <= 3; $i++) {
            $this->post('/otp/resend')
                ->assertRedirect('/otp')
                ->assertSessionHas('pending_2fa_user_id', $student->id);
        }

        // 4th resend exceeds cap: invalidates active OTPs, clears challenge, logs LOGIN_FAIL, redirects to /login
        $capResponse = $this->post('/otp/resend');
        $capResponse->assertRedirect('/login');
        $capResponse->assertSessionHasErrors('identifier');
        $capResponse->assertSessionMissing('pending_2fa_user_id');

        $this->assertSame(
            0,
            OtpCode::where('user_id', $student->id)->whereNull('used_at')->count()
        );

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $student->id,
            'event_type' => 'LOGIN_FAIL',
            'severity' => 'warning',
        ]);

        // Fresh password login resets the resend counter
        $this->post('/login', [
            'identifier' => 'S26001',
            'password' => 'Campus@2026!',
        ])->assertRedirect('/otp')
            ->assertSessionHas('otp_resend_count', 0);
    }

    public function test_account_lockout_message_uses_configured_lockout_minutes(): void
    {
        $this->seed();
        config(['security.lockout_minutes' => 12]);

        for ($i = 0; $i < 4; $i++) {
            $this->from('/login')->post('/login', [
                'identifier' => 'S26001',
                'password' => 'WrongPass#99',
            ])->assertSessionHasErrors('identifier');
        }

        $this->from('/login')->post('/login', [
            'identifier' => 'S26001',
            'password' => 'WrongPass#99',
        ])->assertRedirect('/login')->assertSessionHasErrors('identifier');

        $this->assertStringContainsString('12 minutes', session('errors')->first('identifier'));
    }

    public function test_lockout_service_unlock_helpers_and_ensure_role_middleware(): void
    {
        $this->seed();
        $admin = User::where('user_code', 'ADMIN001')->firstOrFail();
        $student = User::where('user_code', 'S26001')->firstOrFail();

        $lockoutService = app(\App\Services\LockoutService::class);

        for ($i = 0; $i < 5; $i++) {
            $lockoutService->recordAccountFailure($student, '10.0.0.5');
        }
        $this->assertTrue($lockoutService->isAccountLocked($student));

        $lockoutService->unlockUser($admin, $student, '127.0.0.1');
        $this->assertFalse($lockoutService->isAccountLocked($student));
        $this->assertSame(0, $student->failed_attempts);
        $this->assertDatabaseHas('security_logs', [
            'user_id' => $student->id,
            'event_type' => 'USER_UNLOCKED',
        ]);

        for ($i = 0; $i < 10; $i++) {
            $lockoutService->recordIpFailure('10.0.0.9', 'login');
        }
        $this->assertTrue($lockoutService->isIpLocked('10.0.0.9'));
        $ipRow = IpLockout::where('ip_address', '10.0.0.9')->firstOrFail();

        $lockoutService->unlockIp($admin, $ipRow, '127.0.0.1');
        $this->assertFalse($lockoutService->isIpLocked('10.0.0.9'));
        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'IP_UNLOCKED',
        ]);

        // Exercise EnsureRole middleware directly
        $middleware = app(\App\Http\Middleware\EnsureRole::class);
        $request = \Illuminate\Http\Request::create('/admin/users', 'GET');
        $request->setUserResolver(fn () => $student);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        try {
            $middleware->handle($request, fn () => response('ok'), 'admin');
        } finally {
            $this->assertDatabaseHas('security_logs', [
                'user_id' => $student->id,
                'event_type' => 'UNAUTHORIZED_ACCESS',
                'severity' => 'critical',
            ]);
        }
    }

    public function test_otp_mock_inbox_renders_dismissible_red_dot_instead_of_numeric_badge(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26001')->firstOrFail();

        $this->post('/login', [
            'identifier' => 'S26001',
            'password' => 'Campus@2026!',
        ])->assertRedirect('/otp');

        $latestEmail = MockEmail::where('user_id', $student->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->firstOrFail();

        $otpResponse = $this->get('/otp')->assertOk();
        $otpResponse->assertSee('data-mock-inbox-dot', false);
        $otpResponse->assertSee('data-latest-email-id="' . $latestEmail->id . '"', false);
        $otpResponse->assertSee('bg-red-600', false);
        $otpResponse->assertDontSee('bg-sky-700 px-1', false);

        // When no mock emails exist for the pending user, no red dot renders
        MockEmail::where('user_id', $student->id)->delete();
        $emptyResponse = $this->get('/otp')->assertOk();
        $emptyResponse->assertDontSee('data-mock-inbox-dot', false);

        // JS dismisses the red dot on click and tracks latest seen email ID in sessionStorage
        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertIsString($js);
        $this->assertStringContainsString('data-mock-inbox-dot', $js);
        $this->assertStringContainsString('mock_inbox_seen_email_id', $js);
    }
}

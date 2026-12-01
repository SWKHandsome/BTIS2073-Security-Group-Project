<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\MockEmail;
use App\Models\User;
use App\Services\LockoutService;
use App\Services\OtpService;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    private const MAX_OTP_RESENDS = 3;

    public function __construct(
        private readonly OtpService $otpService,
        private readonly LockoutService $lockoutService,
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Display the 2FA OTP verification form with session-scoped mock inbox messages.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->resolvePendingUser($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        $emails = MockEmail::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('auth.otp', [
            'user' => $user,
            'emails' => $emails,
        ]);
    }

    /**
     * Verify the submitted 6-digit OTP code and promote the session on success.
     */
    public function verify(Request $request): RedirectResponse
    {
        $user = $this->resolvePendingUser($request);

        if ($user === null) {
            return redirect()->route('login')->withErrors([
                'identifier' => 'Your 2FA verification session is invalid or expired. Please sign in again.',
            ]);
        }

        $ip = (string) $request->ip();

        if ($this->lockoutService->isIpLocked($ip) || $this->lockoutService->isAccountLocked($user)) {
            $request->session()->forget(['pending_2fa_user_id', 'otp_resend_count']);
            $this->securityLogger->log(
                'LOGIN_FAIL',
                'warning',
                $user->id,
                $ip,
                "2FA verification blocked due to active lockout for {$user->user_code}."
            );

            return redirect()->route('login')->withErrors([
                'identifier' => 'Your account or IP address is temporarily locked. Please try again later.',
            ]);
        }

        $validated = $request->validate([
            'otp' => ['required', 'string', 'max:10'],
        ]);

        $status = $this->otpService->verify($user, $validated['otp']);

        if ($status === 'valid') {
            Auth::login($user);
            $request->session()->forget(['pending_2fa_user_id', 'otp_resend_count']);
            $request->session()->put('2fa_verified', true);
            $request->session()->put('last_activity', now()->timestamp);
            $request->session()->regenerate();

            $this->lockoutService->resetAccountFailures($user);
            $this->lockoutService->resetIpFailures($ip);

            $this->securityLogger->log(
                'LOGIN_SUCCESS',
                'info',
                $user->id,
                $ip,
                "User {$user->user_code} authenticated with 2FA OTP."
            );

            return redirect()->intended('/dashboard');
        }

        if ($status === 'exhausted') {
            $request->session()->forget(['pending_2fa_user_id', 'otp_resend_count']);
            $this->securityLogger->log(
                'LOGIN_FAIL',
                'warning',
                $user->id,
                $ip,
                "2FA challenge invalidated after 5 wrong OTP attempts for {$user->user_code}."
            );

            return redirect()->route('login')->withErrors([
                'identifier' => 'Too many incorrect verification codes. Please sign in again.',
            ]);
        }

        if ($status === 'expired') {
            return redirect()->route('otp.show')->withErrors([
                'otp' => 'Your verification code has expired. Please request a new code.',
            ]);
        }

        return redirect()->route('otp.show')->withErrors([
            'otp' => 'Invalid verification code. Please check your campus inbox and try again.',
        ]);
    }

    /**
     * Issue a fresh 6-digit OTP for the active pending 2FA session.
     */
    public function resend(Request $request): RedirectResponse
    {
        $user = $this->resolvePendingUser($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        $ip = (string) $request->ip();

        if ($this->lockoutService->isIpLocked($ip) || $this->lockoutService->isAccountLocked($user)) {
            $request->session()->forget(['pending_2fa_user_id', 'otp_resend_count']);

            return redirect()->route('login')->withErrors([
                'identifier' => 'Your account or IP address is temporarily locked. Please try again later.',
            ]);
        }

        $resendCount = (int) $request->session()->get('otp_resend_count', 0);

        if ($resendCount >= self::MAX_OTP_RESENDS) {
            $this->otpService->invalidateActiveOtps($user);
            $request->session()->forget(['pending_2fa_user_id', 'otp_resend_count']);

            $this->securityLogger->log(
                'LOGIN_FAIL',
                'warning',
                $user->id,
                $ip,
                "2FA challenge invalidated after exceeding maximum OTP resend attempts for {$user->user_code}."
            );

            return redirect()->route('login')->withErrors([
                'identifier' => 'Too many verification code resend requests. Please sign in again.',
            ]);
        }

        $request->session()->put('otp_resend_count', $resendCount + 1);
        $this->otpService->issueForUser($user);

        return redirect()->route('otp.show')->with(
            'status',
            'A new 6-digit verification code has been sent to your Mock Campus Inbox.'
        );
    }

    /**
     * Resolve and validate the user associated with the pending 2FA session.
     */
    private function resolvePendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('pending_2fa_user_id');

        if (! $userId) {
            return null;
        }

        $user = User::find($userId);

        if ($user === null || $user->is_banned || $user->status !== 'active') {
            $request->session()->forget(['pending_2fa_user_id', 'otp_resend_count']);

            return null;
        }

        return $user;
    }
}

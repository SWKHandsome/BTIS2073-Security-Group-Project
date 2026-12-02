<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LockoutService;
use App\Services\OtpService;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly LockoutService $lockoutService,
        private readonly OtpService $otpService,
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Display the unified campus portal login form.
     */
    public function show(Request $request): View|RedirectResponse
    {
        if (Auth::check() && $request->session()->get('2fa_verified') === true) {
            return redirect('/dashboard');
        }

        if ($request->boolean('switch')) {
            $request->session()->forget('pending_activation_user_id');
        }

        return view('auth.login');
    }

    /**
     * Authenticate user credentials, enforce lockouts, and initiate 2FA OTP.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $rawIdentifier = trim((string) $validated['identifier']);
        $upperCode = strtoupper($rawIdentifier);
        $lowerEmail = strtolower($rawIdentifier);
        $ip = (string) $request->ip();

        $user = User::where('user_code', $upperCode)
            ->orWhereRaw('LOWER(email) = ?', [$lowerEmail])
            ->first();

        if ($this->lockoutService->isIpLocked($ip)) {
            $this->securityLogger->log(
                'LOGIN_FAIL',
                'warning',
                $user?->id,
                $ip,
                "Login blocked due to active IP lockout (identifier: {$upperCode})."
            );

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Too many failed login attempts from this IP address. Please try again later.']);
        }

        if ($user === null) {
            $this->securityLogger->log(
                'LOGIN_FAIL',
                'warning',
                null,
                $ip,
                "Login failed for unknown identifier '{$rawIdentifier}'."
            );
            $this->lockoutService->recordIpFailure($ip, 'login');

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Invalid credentials.']);
        }

        if ($user->is_banned) {
            $this->securityLogger->log(
                'LOGIN_FAIL',
                'warning',
                $user->id,
                $ip,
                "Login blocked for banned account {$user->user_code}."
            );

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'This account has been suspended. Please contact an administrator.']);
        }

        if ($user->status !== 'active') {
            $this->securityLogger->log(
                'LOGIN_FAIL',
                'warning',
                $user->id,
                $ip,
                "Login redirected to activation for pending account {$user->user_code}."
            );

            $request->session()->put('pending_activation_user_id', $user->id);

            return redirect()->route('activate.show')->with(
                'status',
                'Your account is pending activation. Please activate your campus account before signing in.'
            );
        }

        if ($this->lockoutService->isAccountLocked($user)) {
            $this->securityLogger->log(
                'LOGIN_FAIL',
                'warning',
                $user->id,
                $ip,
                "Login blocked due to active account lockout for {$user->user_code}."
            );

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'This account is temporarily locked due to multiple failed login attempts. Please try again later.']);
        }

        if ($user->password_hash === null || ! Hash::check($validated['password'], $user->password_hash)) {
            $this->lockoutService->recordAccountFailure($user, $ip);
            $this->lockoutService->recordIpFailure($ip, 'login');
            $this->securityLogger->log(
                'LOGIN_FAIL',
                'warning',
                $user->id,
                $ip,
                "Invalid password attempt for {$user->user_code}."
            );

            $lockoutMinutes = max(1, (int) config('security.lockout_minutes', 5));
            $lockoutUnit = $lockoutMinutes === 1 ? 'minute' : 'minutes';
            $message = ($user->locked_until !== null && $user->locked_until->isFuture())
                ? "Too many failed login attempts. Your account has been locked for {$lockoutMinutes} {$lockoutUnit}."
                : 'Invalid credentials.';

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => $message]);
        }

        if (Auth::check()) {
            Auth::logout();
        }

        $request->session()->regenerate();
        $request->session()->forget('pending_activation_user_id');
        $request->session()->put('pending_2fa_user_id', $user->id);
        $request->session()->put('2fa_verified', false);
        $request->session()->put('otp_resend_count', 0);

        $this->otpService->issueForUser($user);

        return redirect()->route('otp.show');
    }

    /**
     * Sign out the authenticated user and invalidate the current session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }
}

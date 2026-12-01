<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    /**
     * Handle an incoming request by verifying 2FA completion on the session.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        if ($request->session()->get('2fa_verified') !== true) {
            if (! $request->session()->has('pending_2fa_user_id')) {
                $request->session()->put('pending_2fa_user_id', Auth::id());
            }

            return redirect()->route('otp.show');
        }

        return $next($request);
    }
}

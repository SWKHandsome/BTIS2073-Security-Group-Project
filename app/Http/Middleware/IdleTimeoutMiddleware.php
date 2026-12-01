<?php

namespace App\Http\Middleware;

use App\Services\SecurityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IdleTimeoutMiddleware
{
    public function __construct(
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Enforce configurable session inactivity timeout for authenticated users.
     */
    public function handle(Request $request, Closure $next, string $mode = 'active'): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $now = now()->timestamp;
        $lastActivity = $request->session()->get('last_activity');
        $timeoutSeconds = max(1, (int) config('security.idle_timeout_minutes', 15)) * 60;

        if ($lastActivity !== null && ($now - (int) $lastActivity) >= $timeoutSeconds) {
            $userId = Auth::id();

            $this->securityLogger->log(
                'SESSION_TIMEOUT',
                'info',
                $userId,
                (string) $request->ip(),
                'Authenticated session expired due to inactivity.'
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your session expired due to inactivity. Please sign in again.',
                ], 401);
            }

            return redirect()->route('login')->with(
                'status',
                'Your session expired due to inactivity. Please sign in again.'
            );
        }

        if ($mode !== 'passive') {
            $request->session()->put('last_activity', $now);
        }

        return $next($request);
    }
}

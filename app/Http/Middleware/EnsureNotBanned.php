<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotBanned
{
    /**
     * Reject and terminate sessions belonging to banned accounts.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $isBanned = User::whereKey($user->id)->value('is_banned');

            if ($isBanned === null || (bool) $isBanned) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'identifier' => 'Your account has been suspended. Please contact an administrator.',
                ]);
            }
        }

        return $next($request);
    }
}

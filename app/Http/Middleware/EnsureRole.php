<?php

namespace App\Http\Middleware;

use App\Services\SecurityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function __construct(
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Enforce role-based access control on protected routes.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! in_array($user->role, $roles, true)) {
            $requiredRoles = implode('|', $roles);

            $this->securityLogger->log(
                'UNAUTHORIZED_ACCESS',
                'critical',
                $user?->id,
                (string) $request->ip(),
                "Role access denied on {$request->method()} /{$request->path()} (required: {$requiredRoles})."
            );

            $request->attributes->set('unauthorized_access_logged', true);

            abort(403, 'You do not have permission to access this resource.');
        }

        return $next($request);
    }
}

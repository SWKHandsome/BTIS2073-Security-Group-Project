<?php

use App\Http\Middleware\EnsureNotBanned;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Http\Middleware\IdleTimeoutMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Services\SecurityLogger;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SecurityHeadersMiddleware::class);

        $middleware->alias([
            '2fa.verified' => EnsureTwoFactorVerified::class,
            'not.banned' => EnsureNotBanned::class,
            'idle.timeout' => IdleTimeoutMiddleware::class,
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 403) {
                return null;
            }

            if (! $request->attributes->get('unauthorized_access_logged', false)) {
                $request->attributes->set('unauthorized_access_logged', true);

                $pendingUserId = $request->hasSession()
                    ? $request->session()->get('pending_2fa_user_id')
                    : null;
                $userId = Auth::id() ?? (is_numeric($pendingUserId) ? (int) $pendingUserId : null);

                app(SecurityLogger::class)->log(
                    'UNAUTHORIZED_ACCESS',
                    'critical',
                    $userId,
                    (string) $request->ip(),
                    "Authorization denied on {$request->method()} /{$request->path()}: {$e->getMessage()}"
                );
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }

            return response()->view('errors.403', [], 403);
        });
    })->create();

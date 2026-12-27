<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: [
            'engineer/pay/*/callback',
            'customer/pay/*/callback',
        ]);

        $middleware->api(prepend: [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Session\Middleware\StartSession::class,
        ]);
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
        ]);
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            if ($request->is('portal') || $request->is('portal/*')) {
                return route('portal.login');
            }
            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // When session expires / unauthenticated on portal routes
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) {
            if ($request->is('portal/*') || $request->is('portal')) {
                if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'session_expired' => true,
                        'message' => 'Session expired. Please log in again.',
                        'redirect_url' => route('portal.login')
                    ], 401);
                }
                return redirect()->route('portal.login')->with('error', 'Session expired. Please log in again.');
            }
        });

        // When CSRF token mismatches (419) on portal routes, redirect back to portal login
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->is('portal/*') || $request->is('portal')) {
                if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'session_expired' => true,
                        'message' => 'Your session expired. Please log in again.',
                        'redirect_url' => route('portal.login')
                    ], 419);
                }
                return redirect()->route('portal.login')->with('error', 'Your session expired. Please log in again.');
            }
        });
    })->create();

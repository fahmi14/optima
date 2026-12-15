<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'api.token' => \App\Http\Middleware\ApiTokenAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 419 || $e->getPrevious() instanceof TokenMismatchException) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Sesi halaman telah kedaluwarsa. Silakan muat ulang halaman.'], 419);
                }

                return redirect()->guest(route('login'))
                    ->withInput($request->except('password', '_token'))
                    ->with('error', 'Sesi halaman telah kedaluwarsa. Silakan coba masuk kembali.');
            }
        });
    })->create();

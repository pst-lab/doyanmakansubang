<?php

use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, \Throwable $exception, Request $request) {
            if ($response->getStatusCode() === 419 && ! $request->expectsJson()) {
                if ($request->is('logout') || $request->is('login') || ! Auth::check()) {
                    return redirect()->route('login')->with(
                        'status',
                        'Sesi halaman diperbarui. Silakan masuk kembali.'
                    );
                }

                return back()->withErrors([
                    'session' => 'Token halaman kadaluarsa. Silakan ulangi aksi Anda.',
                ]);
            }

            return $response;
        });
    })->create();

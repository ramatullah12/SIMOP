<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, \Throwable $e, Request $request) {
            if ($response->getStatusCode() !== 419 || $request->expectsJson()) {
                return $response;
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            if ($request->is('logout')) {
                Auth::guard('web')->logout();

                return redirect()->route('login');
            }

            if ($request->is('login', 'register', 'forgot-password', 'reset-password*')) {
                $target = $request->is('register') ? route('register') : route('login');

                return redirect($target)
                    ->withInput($request->only('email', 'name'))
                    ->with('status', 'Sesi halaman telah diperbarui otomatis. Silakan kirim ulang.');
            }

            return back()
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('error', 'Sesi formulir telah diperbarui karena terlalu lama dibuka. Silakan kirim ulang.');
        });
    })->create();

// Pada lingkungan serverless Vercel, hanya /tmp yang dapat ditulis
if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL'])) {
    $app->useStoragePath('/tmp/storage');
}

return $app;

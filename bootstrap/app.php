<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\RequireNewPassword;
use App\Console\Commands\CreateAdmin;
use App\Console\Commands\SetAdminEmail;
use App\Console\Commands\TestAdminEmail;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // SIMPKL: percayai header HTTPS hanya dari proxy lokal Tailscale Serve.
        $middleware->trustProxies(
            at: ['127.0.0.1', '::1'],
            headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->web(append: [
            \App\Http\Middleware\SecureAccountSession::class,
            \App\Http\Middleware\BlockCompletedParticipant::class,
            \App\Http\Middleware\RecordSimpklActivity::class
        ]);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'password.ready' => RequireNewPassword::class,
        ]);
    })
    ->withCommands([
        CreateAdmin::class,
        SetAdminEmail::class,
        TestAdminEmail::class,
        \App\Console\Commands\RecoverAdmin::class,
        \App\Console\Commands\SimpklWhatsAppRun::class,
        \App\Console\Commands\SimpklWhatsAppReceipts::class
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'temporary_password', 'token', 'old_code', 'new_code']);
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception, \Illuminate\Http\Request $request) {
            if ($exception->getStatusCode() !== 419 || !$request->isMethod('POST') || !$request->routeIs('admin.whatsapp.*')) return null;
            $message = 'Sesi atau token keamanan berakhir. Muat ulang halaman dan ulangi tindakan secara manual.';
            if ($request->expectsJson()) return response()->json(['message' => $message], 419)->header('Cache-Control', 'no-store, private');
            $tab = $request->routeIs('admin.whatsapp.manual', 'admin.whatsapp.archive', 'admin.whatsapp.archive.clear') ? 'manual' : 'koneksi';
            return redirect()->route('admin.whatsapp', ['tab' => $tab], 303)->with('error', $message);
        });
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response) {
            if ($response->getStatusCode() >= 400) {
                $response->headers->set('Cache-Control', 'no-store, private');
                $response->headers->set('Referrer-Policy', 'no-referrer');
                $response->headers->set('X-Content-Type-Options', 'nosniff');
                if (!$response->headers->has('X-Frame-Options')) {
                    $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
                }
            }
            return $response;
        });
    })->create();

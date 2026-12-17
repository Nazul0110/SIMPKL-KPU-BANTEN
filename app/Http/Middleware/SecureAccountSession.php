<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class SecureAccountSession
{
    private const SESSION_KEY = 'simpkl.account_signature';

    public static function bind(Request $request): void
    {
        $user = $request->user();
        if ($user) {
            $request->session()->put(self::SESSION_KEY, self::signature($user));
        }
    }

    private static function signature($user): string
    {
        return hash_hmac('sha256', json_encode([(string) $user->getAuthIdentifier(), (string) $user->getAuthPassword(), (string) $user->getRememberToken()], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user) {
            $stored = $request->session()->get(self::SESSION_KEY);
            if (!$user->is_active || !in_array($user->role, ['admin', 'peserta'], true) || !is_string($stored) || !hash_equals(self::signature($user), $stored)) {
                Auth::guard()->logoutCurrentDevice();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $message = 'Sesi akun telah berakhir. Silakan masuk kembali.';
                $response = $request->expectsJson()
                    ? response()->json(['message' => $message], 401)
                    : redirect()->route($user->role === 'admin' ? 'admin.login' : 'login')->with('error', $message);
                return $this->headers($request, $response, true);
            }
            if ($user->role === 'peserta' && $user->must_change_password && !$request->routeIs('password.wajib', 'password.wajib.submit', 'logout')) {
                $response = $request->expectsJson()
                    ? response()->json(['message' => 'Ganti kata sandi sementara terlebih dahulu.'], 403)
                    : redirect()->route('password.wajib');
                return $this->headers($request, $response, true);
            }
        }

        return $this->headers($request, $next($request), $user !== null || $request->user() !== null);
    }

    private function headers(Request $request, Response $response, bool $authenticated): Response
    {
        $private = $authenticated || $request->routeIs('home', 'login', 'login.submit', 'admin.login*', 'admin.password.*', 'admin.account.*', 'aktivasi.*', 'revisi.langsung.*', 'pengajuan.sukses', 'sertifikat.verifikasi');
        if ($private) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }
        if (!$response->headers->has('X-Content-Type-Options')) {
            $response->headers->set('X-Content-Type-Options', 'nosniff');
        }
        if (!$response->headers->has('X-Frame-Options')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        }
        if (!$response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', $request->routeIs('admin.login*', 'admin.password.*', 'admin.account.*', 'aktivasi.*', 'revisi.langsung.*', 'sertifikat.verifikasi') ? 'no-referrer' : 'same-origin');
        }
        return $response;
    }
}

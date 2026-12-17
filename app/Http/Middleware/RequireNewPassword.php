<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireNewPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->role === 'peserta' && $user->must_change_password) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda harus mengganti password sementara dahulu.'], 403);
            }
            return redirect()->route('password.wajib');
        }
        return $next($request);
    }
}

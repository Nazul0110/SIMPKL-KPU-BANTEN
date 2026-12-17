<?php

namespace App\Http\Middleware;

use App\Services\GeolokasiService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInAttendanceRadius
{
    public function __construct(private readonly GeolokasiService $geolokasi) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('simpkl_geolokasi', $this->geolokasi->verify($request));
        return $next($request);
    }
}

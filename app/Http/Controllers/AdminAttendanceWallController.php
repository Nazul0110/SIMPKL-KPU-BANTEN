<?php

namespace App\Http\Controllers;

use App\Services\AdminDailyAttendanceService;
use App\Services\AttendanceWall;
use Illuminate\Http\Request;

final class AdminAttendanceWallController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        return response()->view('admin.monitoring-absensi')
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function data(Request $request, AdminDailyAttendanceService $attendance)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now = now($timezone);
        $today = $now->toDateString();
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$today]]);
        $date = $request->input('tanggal') ?: $today;
        $daily = $attendance->data($date, 'semua', '');
        $data = AttendanceWall::project($daily['rows'],
            fn ($id, $type) => route('admin.absensi.bukti', ['absensi' => $id, 'jenis' => $type], false), $timezone);
        return response()->json($data + [
            'date' => $date, 'today' => $today, 'holiday' => $daily['libur'],
            'date_label' => \Illuminate\Support\Carbon::parse($date, $timezone)->locale('id')->translatedFormat('l, d F Y'),
            'updated' => $now->format('H:i'), 'timezone' => $timezone,
            'expires_in' => max(1, $now->copy()->addDay()->startOfDay()->getTimestamp() - $now->getTimestamp()),
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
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

    public function data(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now = now($timezone);
        $date = $now->toDateString();
        $participants = User::query()->select(['id', 'name', 'pengajuan_id'])
            ->where('role', 'peserta')->where('is_active', true)
            ->whereHas('pengajuan', fn ($q) => $q->where('status', 'diterima')
                ->pencatatanPada($date))
            ->with(['pengajuan:id,jenis,instansi_pendidikan', 'absensi' => fn ($q) => $q->whereDate('tanggal', $date)
                ->select(['id', 'user_id', 'jam_masuk', 'jam_pulang', 'foto_masuk', 'foto_pulang'])])
            ->get();
        $data = AttendanceWall::project($participants,
            fn ($id, $type) => route('admin.absensi.bukti', ['absensi' => $id, 'jenis' => $type], false), $timezone);
        return response()->json($data + [
            'date' => $date,
            'date_label' => $now->locale('id')->translatedFormat('l, d F Y'),
            'updated' => $now->format('H:i'),
            'timezone' => $timezone,
            'expires_in' => max(0, $now->copy()->addDay()->startOfDay()->getTimestamp() - $now->getTimestamp()),
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }
}

<?php
namespace App\Services;

use App\Models\LaporanHarian;
use App\Models\PengaturanWaktuAbsensi;
use Illuminate\Support\Facades\DB;

final class DailyReportWorkflow
{
    public static function opening(): string
    {
        return (string) PengaturanWaktuAbsensi::where('jenis','PKL')->firstOrFail()->jam_laporan;
    }
    public static function isOpen(string $opening, string $time): bool
    {
        return $time >= $opening;
    }
    public static function status($report, $attendance, bool $exempt = false): string
    {
        if ($report) return $report->final_pada ? 'Final' : 'Draf';
        if ($attendance && (filled($attendance->laporan_kegiatan) || filled($attendance->foto_kegiatan))) return 'Laporan lama';
        return $exempt ? 'Tidak wajib' : 'Belum diisi';
    }
    public static function earliestCheckout(): string
    {
        $base = PengaturanWaktuAbsensi::where('jenis','PKL')->firstOrFail();
        $earliest = DB::table('jadwal_absensi_aturan')->where('aktif',true)
            ->where(fn ($q) => $q->whereNull('selesai')->orWhere('selesai','>=',today()->toDateString()))->min('jam_pulang');
        $special = DB::table(WorkCalendar::TABLE)->where('tanggal','>=',today('Asia/Jakarta')->toDateString())->min('jam_pulang');
        return min(substr($base->jam_pulang,0,5), $earliest ? substr($earliest,0,5) : '23:59', $special ? substr($special,0,5) : '23:59');
    }
    public static function report(int $userId, string $date): ?LaporanHarian
    {
        return LaporanHarian::where('user_id',$userId)->whereDate('tanggal',$date)->first();
    }
}

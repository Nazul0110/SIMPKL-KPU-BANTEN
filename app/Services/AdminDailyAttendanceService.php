<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\PengajuanIzin;
use App\Models\User;
use Illuminate\Support\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AdminDailyAttendanceService
{
    public function data(string $tanggal, string $jenis, string $cari, string $sumber = 'semua'): array
    {
        $hari = Carbon::parse($tanggal, config('app.timezone', 'Asia/Jakarta'));
        $now = CarbonImmutable::now(config('app.timezone', 'Asia/Jakarta'));
        $today = $now->toDateString();
        $libur = !WorkCalendar::isWorkday($hari);
        $users = User::with('pengajuan')->where('role', 'peserta')
            ->when($jenis !== 'semua', fn ($q) => $q->whereHas('pengajuan', fn ($p) => $p->where('jenis', $jenis)))
            ->when($cari !== '', function ($q) use ($cari) {
                $term = '%'.$cari.'%';
                $q->where(fn ($q) => $q->where('name', 'like', $term)->orWhereHas('pengajuan', fn ($p) => $p->where('nis_nim', 'like', $term)->orWhere('instansi_pendidikan', 'like', $term)));
            });
        $jadwal = $libur ? collect() : (clone $users)
            ->when($tanggal >= $today, fn ($q) => $q->where('is_active', true))
            ->whereHas('pengajuan', fn ($q) => $q->where('status', 'diterima')->pencatatanPada($tanggal))
            ->where(fn ($q) => $q->whereHas('pengajuan', fn ($p) => $p->whereNull('mulai_digital'))
                ->orWhere(fn ($u) => $u->whereNotNull('activated_at')->whereDate('activated_at', '<=', $tanggal))
                ->orWhere(fn ($u) => $u->where('is_active', true)->whereNull('activated_at')))
            ->get()->keyBy('id');
        $records = Absensi::with('user.pengajuan')->whereDate('tanggal', $tanggal)
            ->whereIn('user_id', (clone $users)->select('id'))->get()->keyBy('user_id');
        $reports = \App\Models\LaporanHarian::whereDate('tanggal',$tanggal)->whereIn('user_id',(clone $users)->select('id'))->get()->keyBy('user_id');
        $pending = PengajuanIzin::whereDate('tanggal', $tanggal)->where('status', 'menunggu')
            ->whereIn('user_id', $jadwal->keys())->pluck('user_id')->flip();
        $all = $jadwal->values()->concat($records->filter(fn ($a) => !$jadwal->has($a->user_id) && $a->user)->map(fn ($a) => $a->user)->values())
            ->concat((clone $users)->whereIn('id',$reports->keys())->get())->unique('id')->sortBy(fn ($u) => mb_strtolower($u->name))->values();
        $schedule = app(JadwalAbsensiService::class);
        $rows = $all->map(function ($u) use ($records, $jadwal, $pending, $tanggal, $today, $now, $schedule, $hari, $reports) {
            $a = $records->get($u->id);
            $scheduled = $jadwal->has($u->id);
            $waiting = $pending->has($u->id);
            $rule = $scheduled && $tanggal >= $today ? $schedule->aturan($u, $hari) : null;
            $closed = $rule && $tanggal === $today && !$waiting
                && !$a?->jam_masuk && !$a?->jam_pulang
                && !in_array($a?->status, ['izin', 'sakit'], true)
                && $now->greaterThan($schedule->batasMasuk($rule, $now));
            $row = self::row($u, $a, $scheduled, $waiting, $tanggal, $today, $closed);
            $row['schedule'] = AttendanceMonitoringProjection::project($a, $rule, $scheduled, $tanggal < $today, $closed || (bool) $a?->lupa_absen_masuk, $waiting);
            $row['report'] = $reports->get($u->id);
            $row['report_status'] = DailyReportWorkflow::status($row['report'],$a,!$scheduled || $waiting || in_array($a?->status,['izin','sakit'],true));
            return $row;
        });
        if ($sumber !== 'semua') $rows = $rows->filter(fn ($r) => $r['schedule']['source'] === $sumber)->values();
        $scheduled = $rows->filter(fn ($r) => $r['scheduled']);
        $counts = [];
        foreach (['tepat_waktu', 'terlambat', 'izin_sakit', 'belum_masuk', 'lupa', 'pulang_awal', 'belum_pulang', 'tidak_hadir', 'hadir', 'menunggu', 'lupa_pulang'] as $key) {
            $counts[$key] = $scheduled->filter(fn ($r) => in_array($key, $r['conditions'], true))->count();
        }
        return ['rows' => $rows, 'counts' => $counts, 'jumlah' => $scheduled->count(), 'di_luar' => $rows->count() - $scheduled->count(), 'libur' => $libur, 'future' => $tanggal > $today];
    }

    public static function row($u, $a, bool $scheduled, bool $pending, string $tanggal, string $today, bool $closed = false): array
    {
        $conditions = [];
        $izin = $a && in_array($a->status, ['izin', 'sakit'], true);
        if ($izin) {
            $conditions[] = 'izin_sakit';
            $status = ucfirst($a->status);
            $tone = 'info';
        } elseif ($a?->jam_masuk) {
            $late = $a->menit_terlambat > 0 || ($a->menit_terlambat === null && $a->status === 'terlambat');
            $conditions[] = $late ? 'terlambat' : 'tepat_waktu';
            $status = $late ? 'Terlambat' : 'Hadir';
            $tone = $late ? 'warning' : 'success';
        } else {
            if ($a?->jam_pulang) {
                $conditions[] = 'lupa';
                $status = 'Lupa Absen Masuk';
                $tone = 'warning';
            } elseif ($pending) {
                $conditions[] = 'menunggu';
                $status = 'Menunggu Izin';
                $tone = 'warning';
            } elseif ($scheduled && $tanggal < $today) {
                $conditions[] = 'tidak_hadir';
                $status = 'Alpa';
                $tone = 'danger';
            } elseif ($scheduled && $tanggal === $today && ($closed || $a?->lupa_absen_masuk)) {
                $conditions[] = 'tidak_hadir';
                $status = 'Alpa';
                $tone = 'danger';
            } else {
                $conditions[] = 'belum_masuk';
                $status = $tanggal > $today ? 'Belum Dijalani' : 'Belum Absen Masuk';
                $tone = 'neutral';
            }
        }
        if (!$izin && $a && ($a->jam_masuk || $a->jam_pulang)) $conditions[] = 'hadir';
        if (!$izin && $a?->jam_pulang && $a->menit_kurang > 0) $conditions[] = 'pulang_awal';
        if (!$izin && $a?->jam_masuk && !$a->jam_pulang) {
            if ($tanggal >= $today) $conditions[] = 'belum_pulang';
            if ($tanggal < $today) {
                $conditions[] = 'lupa_pulang';
                if ($status === 'Hadir') { $status = 'Lupa Absen Pulang'; $tone = 'warning'; }
            }
        }
        $extra = $status === 'Terlambat' && in_array('lupa_pulang', $conditions, true) ? 'Lupa Absen Pulang' : null;
        return compact('u', 'a', 'scheduled', 'conditions', 'status', 'tone', 'extra');
    }

    public static function csv($value): string
    {
        $s = (string) $value;
        return preg_match('/^[\s]*[=+@\-]|^[\t\r\n]/u', $s) ? "'".$s : $s;
    }
}

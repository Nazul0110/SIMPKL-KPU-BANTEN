<?php
namespace App\Services;

use App\Models\Absensi;
use App\Models\User;
use Carbon\CarbonImmutable;

final class ParticipantReportRecap
{
    public function __construct(private RekapKehadiranService $attendance) {}

    public static function reportStatus(array $row, string $today, bool $open): string
    {
        if (in_array($row['report_status'], ['Final','Draf','Laporan lama'], true)) return $row['report_status'];
        if (!$row['hari_kerja'] || in_array($row['key'], ['izin','sakit'], true)) return 'Tidak wajib';
        if ($row['key'] === 'menunggu') return 'Menunggu izin';
        if ($row['tanggal']->toDateString() === $today && !$open) return 'Belum dibuka';
        return 'Belum diisi';
    }

    public static function summarize(iterable $rows): array
    {
        $counts = ['workdays'=>0,'final'=>0,'draft'=>0,'missing'=>0,'exempt'=>0,'pending'=>0,'not_open'=>0,'legacy'=>0];
        $keys = ['Final'=>'final','Draf'=>'draft','Belum diisi'=>'missing','Tidak wajib'=>'exempt','Menunggu izin'=>'pending','Belum dibuka'=>'not_open','Laporan lama'=>'legacy'];
        foreach ($rows as $row) {
            if ($row['hari_kerja']) ++$counts['workdays'];
            if (isset($keys[$row['report_status']])) ++$counts[$keys[$row['report_status']]];
        }
        return $counts;
    }

    public function data(User $user, mixed $requested): array
    {
        $user->loadMissing('pengajuan');
        $p = $user->pengajuan;
        $now = CarbonImmutable::now('Asia/Jakarta');
        $today = $now->toDateString();
        $months = [];
        $period = 'all';
        $rows = collect();
        $valid = $p && $p->status === 'diterima' && $p->tanggal_mulai && $p->tanggal_selesai && $p->tanggal_mulai->lte($p->tanggal_selesai);
        if ($valid) {
            $start = CarbonImmutable::parse($p->mulaiPencatatan()->toDateString(),'Asia/Jakarta');
            $end = CarbonImmutable::parse($p->tanggal_selesai->toDateString(),'Asia/Jakarta');
            $through = $end->lessThan($now->startOfDay()) ? $end : $now->startOfDay();
            if ($start->lte($through)) {
                for ($month = $through->startOfMonth(); $month->gte($start->startOfMonth()); $month = $month->subMonth()) {
                    $months[$month->format('Y-m')] = $month->locale('id')->translatedFormat('F Y');
                }
                $period = is_string($requested) && isset($months[$requested]) ? $requested : 'all';
                $data = $this->attendance->hitung($user,$this->attendance->hariLibur(),$now);
                $opening = DailyReportWorkflow::isOpen(DailyReportWorkflow::opening(),$now->format('H:i'));
                $selected = collect($data['baris'] ?? [])->filter(function ($row) use ($today,$period) {
                    return $row['tanggal']->toDateString() <= $today
                        && ($period === 'all' || $row['tanggal']->format('Y-m') === $period)
                        && ($row['hari_kerja'] || in_array($row['report_status'],['Final','Draf','Laporan lama'],true));
                });
                $legacyDates = $selected->filter(fn ($row) => $row['report_status'] === 'Laporan lama' && $row['foto_kegiatan'])->map(fn ($row) => $row['tanggal']->toDateString())->values();
                $legacy = $legacyDates->isEmpty() ? collect() : Absensi::where('user_id',$user->id)->whereIn('tanggal',$legacyDates->all())->get(['id','tanggal'])->keyBy(fn ($a) => $a->tanggal->toDateString());
                $rows = $selected->map(function ($row) use ($today,$opening,$legacy) {
                    $row['report_status'] = self::reportStatus($row,$today,$opening);
                    $row['photo_url'] = null;
                    if ($row['foto_kegiatan']) {
                        if ($row['report_id']) $row['photo_url'] = route('peserta.laporan-harian.foto',$row['report_id']);
                        elseif ($a = $legacy->get($row['tanggal']->toDateString())) $row['photo_url'] = route('peserta.riwayat.foto-kegiatan',$a->id);
                    }
                    return $row;
                })->sortByDesc(fn ($row) => $row['tanggal']->toDateString())->values();
            }
        }
        $counts = self::summarize($rows);
        return ['participant'=>$p,'valid'=>$valid,'months'=>$months,'period'=>$period,'periodLabel'=>$months[$period] ?? 'Seluruh periode','rows'=>$rows,'counts'=>$counts];
    }
}

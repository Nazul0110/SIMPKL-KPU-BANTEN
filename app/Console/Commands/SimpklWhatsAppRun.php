<?php
namespace App\Console\Commands;

use App\Models\Absensi;
use App\Models\PengajuanIzin;
use App\Models\User;
use App\Models\WhatsAppNotificationRule;
use App\Models\WhatsAppSetting;
use App\Services\JadwalAbsensiService;
use App\Services\SimpklWhatsAppDispatcher;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class SimpklWhatsAppRun extends Command
{
    protected $signature = 'simpkl:wa-run';
    protected $description = 'Antrekan pengingat peserta dan kirim pesan WAHA yang menunggu (tanpa duplikasi).';

    public function handle(JadwalAbsensiService $jadwal, SimpklWhatsAppDispatcher $wa): int
    {
        try { return $this->processNotifications($jadwal,$wa); }
        finally {
            try { $this->call('simpkl:wa-receipts'); }
            catch (\Throwable $e) { $this->warn('Pemeriksaan status pesan belum tersedia. Status terakhir dipertahankan.'); }
        }
    }

    private function processNotifications(JadwalAbsensiService $jadwal, SimpklWhatsAppDispatcher $wa): int
    {
        if (!WhatsAppSetting::active()->enabled) {
            $wa->recoverInterrupted();
            \App\Models\WhatsAppDeliveryLog::where('status','menunggu')->update([
                'status'=>'dilewati','pesan_error'=>'Notifikasi otomatis dinonaktifkan sebelum pengiriman.',
            ]);
            $this->line('Notifikasi otomatis nonaktif.');
            return self::SUCCESS;
        }
        $scheduleFailed=false;
        try {
        $clock=CarbonImmutable::now(config('app.timezone','Asia/Jakarta'));
        $day=$clock->toDateString();
        if (\App\Services\WorkCalendar::isWorkday($clock)) {
            $rules=WhatsAppNotificationRule::query()->where('enabled',true)->get()->keyBy('type');
            $nowHHMM=$clock->format('H:i');
            $reportOpening=$rules->has('laporan_dibuka') ? \App\Services\DailyReportWorkflow::opening() : null;
            $reportOpened=$reportOpening !== null && $nowHHMM === $reportOpening;
            $mustCheck=(($rules->get('pengingat_masuk')?->send_time === $nowHHMM)
                || ($rules->get('laporan_wajib')?->send_time === $nowHHMM)
                || ($rules->get('periode_berakhir')?->send_time === $nowHHMM)
                || $rules->has('lupa_absen') || $rules->has('pengingat_pulang') || $rules->has('absensi_dibuka') || $reportOpened);
            if ($mustCheck) {
                User::query()->with('pengajuan')->where('role','peserta')->where('is_active',true)
                    ->whereHas('pengajuan', fn($q)=>$q->where('status','diterima')
                        ->pencatatanPada($day)
                        ->whereNotNull('consent_at'))
                    ->chunkById(100, function($users) use ($day,$clock,$jadwal,$wa,$rules,$nowHHMM,$reportOpened,$reportOpening) {
                        $ids=$users->pluck('id')->all();
                        $absensi=Absensi::whereIn('user_id',$ids)->whereDate('tanggal',$day)->get()->keyBy('user_id');
                        $izin=PengajuanIzin::whereIn('user_id',$ids)->whereDate('tanggal',$day)
                            ->whereIn('status',['menunggu','disetujui'])->get()->keyBy('user_id');
                        foreach ($users as $user) {
                            if (!$user->pengajuan || $izin->has($user->id)) continue;
                            $p=$user->pengajuan;
                            $att=$absensi->get($user->id);
                            if ($att && in_array($att->status,['izin','sakit'],true)) continue;
                            $s=$jadwal->aturan($user,$clock);
                            $limit=$jadwal->batasMasuk($s,$clock);
                            if ($rules->has('absensi_dibuka') && !$att
                                && ($s['buka'] ?? '00:00') !== '00:00'
                                && $jadwal->pembukaanMasuk($s,$clock)->format('H:i') === $nowHHMM
                                && !$clock->greaterThan($limit)) {
                                $wa->enqueue($p,'absensi_dibuka','buka-absensi-'.$day);
                            }
                            if ($rules->get('pengingat_masuk')?->send_time === $nowHHMM && !$att && !$clock->greaterThan($limit)) {
                                $wa->enqueue($p,'pengingat_masuk','masuk-'.$day,['jam_masuk'=>$s['masuk'],'jam_pulang'=>$s['pulang']]);
                            }
                            $daysLeft=$p->tanggal_selesai ? $clock->startOfDay()->diffInDays($p->tanggal_selesai->startOfDay(),false) : -1;
                            if ($rules->get('periode_berakhir')?->send_time === $nowHHMM
                                && $daysLeft>=1 && $daysLeft<=3) {
                                $wa->enqueue($p,'periode_berakhir','akhir-'.$p->tanggal_selesai->toDateString());
                            }
                            $missed=$clock->greaterThan($limit) && (!$att || (!$att->jam_masuk && !$att->jam_pulang));
                            if ($p->jenis==='Magang' && $rules->has('lupa_absen') && $missed) {
                                /* Exact minute after cutoff only; do not label absent participants as confirmed Lupa. */
                                if ($clock->format('H:i')===$limit->addMinute()->format('H:i')) {
                                    $target=$jadwal->snapshotLupa($user,$clock)['pulang_wajib_pada'];
                                    $wa->enqueue($p,'lupa_absen','lupa-'.$day,
                                        ['batas_masuk'=>$s['batas'],'jam_pulang'=>$target->format('H:i'),'jadwal_pulang'=>$s['pulang']]);
                                }
                            }
                            if ($reportOpened && !$att?->jam_pulang
                                && !\App\Services\DailyReportWorkflow::report($user->id,$day)?->final_pada) {
                                $wa->enqueue($p,'laporan_dibuka','buka-laporan-'.$day,['jam_laporan'=>$reportOpening]);
                            }
                            if (!$reportOpened && $rules->get('laporan_wajib')?->send_time === $nowHHMM && $missed
                                && !\App\Services\DailyReportWorkflow::report($user->id,$day)?->final_pada && (!$att || !$att->jam_pulang)) {
                                $wa->enqueue($p,'laporan_wajib','laporan-'.$day);
                            }
                            if ($p->jenis==='Magang' && $rules->has('pengingat_pulang')
                                && $att && !$att->jam_pulang && !in_array($att->status,['izin','sakit'],true)) {
                                $target=$jadwal->checkoutOpening($clock, $att?->jadwal_pulang ?? $s['pulang']);
                                if ($target && $clock->format('H:i')===$target->copy()->subMinutes(15)->format('H:i')) {
                                    $wa->enqueue($p,'pengingat_pulang','pulang-'.$day,
                                        ['jam_pulang'=>$target->format('H:i'),'menit_tersisa'=>15]);
                                }
                            }
                        }
                    });
            }
        }
        } catch (\Throwable $e) {
            $scheduleFailed=true;
            \Illuminate\Support\Facades\Log::warning('SIMPKL WA: pengingat terjadwal gagal disiapkan.');
            $this->warn('Pengingat belum dapat disiapkan; antrean pesan tetap diproses.');
        }
        $counts=$wa->processPending();
        $this->line('WAHA diproses: '.json_encode($counts,JSON_UNESCAPED_UNICODE));
        return $scheduleFailed ? self::FAILURE : self::SUCCESS;
    }
}

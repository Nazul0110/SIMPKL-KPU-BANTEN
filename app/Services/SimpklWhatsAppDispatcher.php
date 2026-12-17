<?php
namespace App\Services;

use App\Models\PengajuanMagang;
use App\Models\WhatsAppDeliveryLog;
use App\Models\WhatsAppNotificationRule;
use App\Models\WhatsAppSetting;
use App\Support\IndonesianPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Queue messages as records; HTTP calls are never made in the critical business transaction. */
final class SimpklWhatsAppDispatcher
{
    public function enqueue(PengajuanMagang $p, string $type, string $eventKey, array $values = [], ?int $attendanceId = null): void
    {
        try {
            if (!WhatsAppNotificationRule::isAllowed($type)) return;
            $settings=WhatsAppSetting::active();
            if (!$settings->enabled || !$p->consent_at || !$settings->sender_number) return;
            $number=IndonesianPhone::normalize((string)$p->whatsapp);
            if (!$number) return;
            $tpl=WhatsAppNotificationRule::messageFor($type, $settings->template($type));
            if (trim($tpl)==='') return;
            $common=[
                'nama'=>$p->nama,'jenis'=>$p->jenis,'tanggal'=>now()->format('d/m/Y'),
                'nama_bot'=>$settings->display_name ?: 'SIMPKL KPU Provinsi Banten',
                'tanggal_mulai'=>$p->tanggal_mulai?->format('d/m/Y'),
                'tanggal_selesai'=>$p->tanggal_selesai?->format('d/m/Y'),
            ];
            $map=[];
            foreach (array_merge($common, $values) as $name=>$value) {
                if (is_scalar($value) || $value===null) $map['{{'.$name.'}}']=(string)($value??'');
            }
            $rendered=strtr($tpl,$map);
            $invalid=preg_match('/\{\{[a-z_]+\}\}/i',$rendered)===1;
            $senderName=(string)($settings->display_name ?: 'SIMPKL KPU Provinsi Banten');
            $lines=explode("\n",trim($rendered));
            $last=trim(end($lines)," \t\r*_");
            $message=$type==='absensi_dibuka' && strcasecmp($last,$senderName)===0
                ? trim($rendered) : WahaProfileOptions::identity($rendered,(string)$settings->display_name);
            if ($message==='') return;
            $dedup='wa642-'.substr(hash('sha256',$type.'|'.$p->id.'|'.$eventKey),0,48);
            $log=WhatsAppDeliveryLog::firstOrCreate(['dedup_key'=>$dedup],[
                'pengajuan_id'=>$p->id,'absensi_id'=>$attendanceId,'jenis'=>$type,'nomor'=>$number,
                'session'=>$settings->session,'sender_number'=>$settings->sender_number,
                'status'=>$invalid?'gagal':'menunggu','message_body'=>$invalid?null:mb_substr($message,0,2000),
                'pesan_error'=>$invalid?'Template memuat data yang tidak tersedia untuk jenis notifikasi ini.':null,
            ]);
            if (!$invalid && $log->wasRecentlyCreated) $this->dispatchAfterResponse((int)$log->id);
        } catch (Throwable $e) {
            Log::warning('SIMPKL WA: notifikasi gagal masuk antrean',['type'=>$type, 'pengajuan_id'=>$p->id]);
        }
    }

    /** HTTP events: process new records once the transaction and response are complete.
     * Console events are drained by the scheduler. Never send inside a business transaction.
     * A bounded batch prevents long HTTP shutdowns on mass schedule updates. */
    private function dispatchAfterResponse(int $id): void
    {
        if (app()->runningInConsole() || !app()->bound('request')) return;
        $request=app('request');
        $register=static function () use ($request,$id): void {
            $key='_simpkl_wa658_ids';
            $ids=$request->attributes->get($key,[]);
            if (!$ids) {
                app()->terminating(static function () use ($request,$key): void {
                    try {
                        $ids=$request->attributes->get($key,[]);
                        $request->attributes->remove($key);
                        if ($ids) app(self::class)->processPending(3,$ids);
                    } catch (Throwable $e) {
                        Log::warning('SIMPKL WA: pemrosesan langsung belum selesai; periksa antrean.');
                    }
                });
            }
            $ids[]=$id;
            $request->attributes->set($key,array_values(array_unique($ids)));
        };
        if (DB::transactionLevel()>0) DB::afterCommit($register);
        else $register();
    }

    private const TIMED_REMINDERS = ['absensi_dibuka','pengingat_masuk','pengingat_pulang','lupa_absen','laporan_wajib','laporan_dibuka','periode_berakhir'];

    public function recoverInterrupted(): int
    {
        return WhatsAppDeliveryLog::query()->where('status','diproses')
            ->where('updated_at','<=',now()->subMinutes(15))
            ->update(['status'=>'gagal','pesan_error'=>'Proses pengiriman terhenti; hasil belum terkonfirmasi. Tidak dikirim ulang otomatis.']);
    }

    private function expirePending(): int
    {
        $clock=now();
        return WhatsAppDeliveryLog::query()->where('status','menunggu')
            ->whereIn('jenis',self::TIMED_REMINDERS)
            ->where(fn($q)=>$q->where('created_at','<',$clock->copy()->subMinutes(30))
                ->orWhere('created_at','<',$clock->copy()->startOfDay()))
            ->update(['status'=>'dilewati','pesan_error'=>'Pengingat sudah melewati waktu pengiriman.']);
    }

    private function finishReserved(int $id, array $values): bool
    {
        return WhatsAppDeliveryLog::whereKey($id)->where('status','diproses')->update($values)===1;
    }

    public function processPending(int $limit=50, ?array $onlyIds=null): array
    {
        $result=['terkirim_ke_api'=>0,'gagal'=>0,'dilewati'=>0,'menunggu_koneksi'=>0];
        if ($onlyIds===[]) return $result;
        if ($onlyIds===null) {
            $result['gagal']+=$this->recoverInterrupted();
            $result['dilewati']+=$this->expirePending();
        }
        $rows=WhatsAppDeliveryLog::query()->where('status','menunggu')
            ->when($onlyIds!==null,fn($q)=>$q->whereIn('id',$onlyIds))
            ->orderBy('id')->limit(max(1,min(100,$limit)))->get();
        $client=app(WahaClient::class);
        foreach ($rows as $log) {
            $id=(int)$log->id;
            if (WhatsAppDeliveryLog::whereKey($id)->where('status','menunggu')->update(['status'=>'diproses'])!==1) continue;
            try {
                $fresh=WhatsAppDeliveryLog::whereKey($id)->where('status','diproses')->first();
                if (!$fresh) continue;
                $settings=WhatsAppSetting::active();
                $reason=$this->skipReason($fresh,$settings);
                if ($reason!==null) {
                    if ($this->finishReserved($id,['status'=>'dilewati','pesan_error'=>$reason])) $result['dilewati']++;
                    continue;
                }
                $response=$this->sendReserved($client,$fresh,$settings);
                if ($response===null) {
                    if ($this->finishReserved($id,['status'=>'dilewati','pesan_error'=>'Data atau pengaturan berubah sebelum pengiriman.'])) $result['dilewati']++;
                    continue;
                }
                if ($response->successful()) {
                    if ($this->finishReserved($id,array_merge(['status'=>'terkirim_ke_api','pesan_error'=>null],WahaReceipt::capture($response)))) $result['terkirim_ke_api']++;
                } else {
                    if ($this->finishReserved($id,['status'=>'gagal','pesan_error'=>'WAHA HTTP '.$response->status()])) $result['gagal']++;
                }
            } catch (WahaNotReady $e) {
                if ($this->finishReserved($id,['status'=>'menunggu','pesan_error'=>null])) $result['menunggu_koneksi']++;
                break;
            } catch (Throwable $e) {
                if ($this->finishReserved($id,['status'=>'gagal','pesan_error'=>'Pengiriman belum terkonfirmasi. Tidak dikirim ulang otomatis.'])) $result['gagal']++;
            }
        }
        return $result;
    }

    private function skipReason(WhatsAppDeliveryLog $log, WhatsAppSetting $settings): ?string
    {
        $p=$log->pengajuan;
        if ($log->jenis === 'pulang_awal') {
            $attendance = $log->absensi_id ? \App\Models\Absensi::with('user.pengajuan')->find($log->absensi_id) : null;
            if (!$attendance?->jam_pulang || $attendance->menit_kurang <= 0 || (int) $attendance->user?->pengajuan?->id !== (int) $log->pengajuan_id) {
                return 'Tidak ada catatan pulang sebelum target yang terkait.';
            }
        }
        if (!$settings->enabled || !WhatsAppNotificationRule::isAllowed($log->jenis)
            || !$p || !$p->consent_at || !$settings->sender_number
            || IndonesianPhone::normalize((string)$p->whatsapp)!==$log->nomor) {
            return 'Notifikasi, persetujuan, atau nomor penerima sudah berubah.';
        }
        if ($log->sender_number!==$settings->sender_number || $log->session!==$settings->session) {
            return 'Nomor bot telah berubah; kirim ulang secara manual jika diperlukan.';
        }
        if (in_array($log->jenis,self::TIMED_REMINDERS,true) && (!$log->created_at
            || $log->created_at->lt(now()->subMinutes(30)) || $log->created_at->toDateString()!==now()->toDateString())) {
            return 'Pengingat sudah melewati waktu pengiriman.';
        }
        if ($log->jenis==='absensi_dibuka' && !$this->openingStillRelevant($log,$p)) {
            return 'Pembukaan absensi sudah tidak relevan untuk peserta.';
        }
        if (trim((string)$log->message_body)==='') return 'Isi pesan tidak tersedia untuk pengiriman otomatis.';
        return null;
    }

    private function sendReserved(WahaClient $client, WhatsAppDeliveryLog $log, WhatsAppSetting $settings): ?Response
    {
        $lock=Cache::store('file')->lock('simpkl-wa-sender-v654',90);
        try {
            $lock->block(5);
        } catch (LockTimeoutException $e) {
            throw new WahaNotReady('Layanan pengiriman sedang digunakan; pesan belum dikirim.',0,$e);
        }
        try {
            if (WhatsAppPairingState::read()) throw new WahaNotReady('Penautan sedang berlangsung.');
            $freshSettings=WhatsAppSetting::active();
            if ($freshSettings->session!==$settings->session || $freshSettings->sender_number!==$settings->sender_number || !$freshSettings->enabled) return null;
            try {
                $key=$client->effectiveApiKey($freshSettings);
                $sender=$client->senderForSession($key,$freshSettings->session);
            } catch (Throwable $e) {
                throw new WahaNotReady('Koneksi belum siap; pesan belum dikirim.',0,$e);
            }
            if (!$freshSettings->sender_number || $freshSettings->sender_number!==$sender['number']) {
                throw new WahaNotReady('Nomor pengirim belum sesuai dengan sesi tertaut.');
            }
            $current=WhatsAppDeliveryLog::whereKey($log->id)->where('status','diproses')->first();
            if (!$current || (int)$current->pengajuan_id!==(int)$log->pengajuan_id
                || $current->nomor!==$log->nomor || $current->message_body!==$log->message_body) return null;
            $freshSettings=WhatsAppSetting::active();
            if ($freshSettings->session!==$settings->session || $freshSettings->sender_number!==$settings->sender_number
                || $this->skipReason($current,$freshSettings)!==null) return null;
            if (!WhatsAppDeliveryLog::whereKey($current->id)->where('status','diproses')->where('pengajuan_id',$current->pengajuan_id)->exists()) return null;
            return $client->send($key,$freshSettings->session,$current->nomor,(string)$current->message_body);
        } finally {
            $lock->release();
        }
    }

    private function openingStillRelevant(WhatsAppDeliveryLog $log, PengajuanMagang $p): bool
    {
        $clock=\Carbon\CarbonImmutable::now(config('app.timezone','Asia/Jakarta'));
        $day=$clock->toDateString();
        if (!$log->created_at || $log->created_at->toDateString()!==$day
            || $p->status!=='diterima' || !in_array($p->jenis,['Magang','PKL'],true)
            || !$p->tanggal_mulai || !$p->tanggal_selesai
            || $p->mulaiPencatatan()->toDateString()>$day || $p->tanggal_selesai->toDateString()<$day
            || !WorkCalendar::isWorkday($clock)) return false;
        $user=$p->user()->with('pengajuan')->first();
        if (!$user || $user->role!=='peserta' || !$user->is_active) return false;
        if (\App\Models\Absensi::where('user_id',$user->id)->whereDate('tanggal',$day)->exists()
            || \App\Models\PengajuanIzin::where('user_id',$user->id)->whereDate('tanggal',$day)
                ->whereIn('status',['menunggu','disetujui'])->exists()) return false;
        $jadwal=app(JadwalAbsensiService::class);
        $s=$jadwal->aturan($user,$clock);
        return ($s['buka'] ?? '00:00')!=='00:00'
            && !$clock->lessThan($jadwal->pembukaanMasuk($s,$clock))
            && !$clock->greaterThan($jadwal->batasMasuk($s,$clock));
    }
}

<?php
namespace App\Services;

use App\Models\Absensi;
use App\Models\PengajuanMagang;
use App\Models\WhatsAppDeliveryLog;
use App\Models\WhatsAppLog;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppNotificationRule;
use App\Support\IndonesianPhone;
use Illuminate\Support\Str;

class WahaNotifications
{
    public function __construct(private WahaClient $client) {}

    public function render(string $template, array $values): string
    {
        $map = [];
        foreach ($values as $key => $value) $map['{{'.$key.'}}'] = (string)$value;
        return strtr($template, $map);
    }
    private function responseStatus(\Illuminate\Http\Client\Response $response): array
    {
        return $response->successful() ? ['terkirim_ke_api', null]
            : ['gagal', 'WAHA HTTP '.$response->status()];
    }
    public function application(PengajuanMagang $p, string $type, WhatsAppSetting $settings): WhatsAppLog
    {
        $number = IndonesianPhone::normalize($p->whatsapp);
        if (!WhatsAppNotificationRule::isAllowed($type)) {
            return WhatsAppLog::create(['pengajuan_id'=>$p->id,'jenis'=>$type,'nomor'=>$number ?: 'tidak_valid',
                'status'=>'gagal','pesan_error'=>'Jenis notifikasi dinonaktifkan oleh admin.']);
        }
        if (!$number || !$p->consent_at) {
            return WhatsAppLog::create(['pengajuan_id'=>$p->id,'jenis'=>$type,'nomor'=>$number ?: 'tidak_valid',
                'status'=>'gagal','pesan_error'=>'Nomor atau persetujuan notifikasi belum tersedia.']);
        }
        $activation = '';
        if ($type === 'diterima') {
            $user=$p->user;
            $base=SimpklPortalUrl::base($settings->public_url);
            if (!$base || !$user || $user->is_active || $user->activated_at || $user->manual_deactivated_at || !$user->activation_expires_at || $user->activation_expires_at->isPast()
                || !preg_match('/^[A-Za-z0-9]{64}$/D',(string)$user->activation_token)) {
                return WhatsAppLog::create(['pengajuan_id'=>$p->id,'jenis'=>$type,'nomor'=>$number,'status'=>'gagal',
                    'pesan_error'=>!$base?'Alamat portal HTTPS belum diatur.':'Akun sudah aktif atau tautan aktivasi tidak tersedia.']);
            }
            $activation=SimpklPortalUrl::activation($base,(string)$user->activation_token);
        }
        $revisionLink=''; $revisionInstructions='';
        if ($type==='revisi') {
            $revision=SimpklDirectRevision::current($p);
            $base=SimpklDirectRevision::base($settings->public_url);
            $revisionLink=$base && $revision ? $base.'/revisi/'.SimpklDirectRevision::token($revision) : '';
            if ($revisionLink) $revisionInstructions=SimpklDirectRevision::instructions($revision->fields,$revision->note);
            if (!$revisionLink) return WhatsAppLog::create(['pengajuan_id'=>$p->id,'jenis'=>$type,'nomor'=>$number,'status'=>'gagal','pesan_error'=>'Tautan revisi belum tersedia atau kedaluwarsa. Ajukan permintaan revisi baru.']);
        }
        $template = $type === 'diterima' && $p->mulai_digital
            ? WhatsAppNotificationCatalog::adminRegistrationActivation()
            : WhatsAppNotificationRule::messageFor($type, $settings->template($type));
        $message = $this->render($template, [
            'nama' => $p->nama, 'nama_bot' => $settings->display_name ?: 'SIMPKL KPU Provinsi Banten', 'jenis' => $p->jenis,
            'nim' => $p->nis_nim, 'status' => $p->status,
            'catatan' => $type==='revisi' ? $revisionInstructions : Str::limit((string)($p->catatan_admin ?: 'Silakan menghubungi admin untuk informasi lebih lanjut.'), 300),
            'tautan_aktivasi' => $activation,
            'tautan_revisi' => $revisionLink,
            'tanggal_mulai' => $p->tanggal_mulai?->format('d/m/Y'),
            'tanggal_selesai' => $p->tanggal_selesai?->format('d/m/Y'),
        ]);
        if (preg_match('/\{\{[a-z_]+\}\}/i',$message)) return WhatsAppLog::create(['pengajuan_id'=>$p->id,'jenis'=>$type,'nomor'=>$number,'status'=>'gagal','pesan_error'=>'Template memuat data yang tidak tersedia untuk jenis notifikasi ini.']);
        if ($type==='diterima' && !str_contains($message,$activation)) $message .= "\n\n*Aktivasi Akun*\n".$activation;
        if ($type==='revisi') {
            if (!str_contains($message,$revisionInstructions)) $message .= "\n\n".$revisionInstructions;
            if (!str_contains($message,$revisionLink)) $message .= "\n\n*Perbaiki Pengajuan*\n".$revisionLink;
            $message .= "\n\nTautan pribadi berlaku 7 hari sejak permintaan dibuat dan hanya dapat digunakan untuk satu pengiriman perbaikan. Verifikasi menggunakan NIM/NISN dan nomor WhatsApp awal. Jangan bagikan tautan.";
        }
        if ($type==='pengajuan' && $p->status==='menunggu' && $p->completedRevisions()->exists()) $message .= "\n\nPerbaikan pengajuan telah diterima. Admin akan melakukan verifikasi ulang.";
        $message=WahaProfileOptions::identity($message,(string)$settings->display_name);
        if (!trim($message)) return WhatsAppLog::create(['pengajuan_id'=>$p->id,'jenis'=>$type,'nomor'=>$number,'status'=>'gagal','pesan_error'=>'Template kosong.']);
        $status = 'gagal'; $error = null; $id = null; $receipt=[];
        try {
            $response = $this->client->sendConfigured($settings,$number,$message);
            [$status,$error] = $this->responseStatus($response);
            if ($status === 'terkirim_ke_api') {
                $receipt = WahaReceipt::capture($response);
                $id = $receipt['waha_message_id'] ?? null;
                if (!is_string($id)) $id = null;
            }
        } catch (\Throwable $e) { $error = 'WAHA tidak dapat dijangkau atau sesi terputus.'; }
        $log=WhatsAppLog::create(array_merge([
            'pengajuan_id'=>$p->id,'jenis'=>$type,'nomor'=>$number,'status'=>$status,
            'session'=>$settings->session,'sender_number'=>$settings->sender_number,
            'message_id' => $id ? Str::limit($id,250,'') : null,
            'pesan_error'=>$error,
        ],$receipt));
        if ($type==='pengajuan' && $status==='terkirim_ke_api') $this->contactOnce($p,$settings,$number);
        return $log;
    }
    private function contactOnce(PengajuanMagang $p,WhatsAppSetting $settings,string $number): void
    {
        $log=null;
        try {
            if (!$settings->enabled || !WahaProfileOptions::cardEnabled($settings)) return;
            $fresh=$p->fresh();
            if (!$fresh || !$fresh->consent_at || IndonesianPhone::normalize($fresh->whatsapp)!==$number) return;
            $log=WhatsAppDeliveryLog::firstOrCreate(['dedup_key'=>'kartu-kontak-v655-'.$p->id],[
                'pengajuan_id'=>$p->id,'jenis'=>'kartu_kontak','nomor'=>$number,
                'sender_number'=>$settings->sender_number,'session'=>$settings->session,'status'=>'diproses',
            ]);
            if (!$log->wasRecentlyCreated) return;
            $response=$this->client->sendContactConfigured($settings,$number);
            [$status,$error]=$this->responseStatus($response);
            $log->update(array_merge(['status'=>$status,'pesan_error'=>$error],WahaReceipt::capture($response)));
        } catch (\Throwable $e) {
            if ($log && $log->wasRecentlyCreated) {
                try { $log->update(['status'=>'gagal','pesan_error'=>'Kartu kontak belum berhasil dikirim.']); } catch (\Throwable $ignored) {}
            }
            /* Never interrupt a successful application or automatically retry an uncertain send. */
        }
    }
    public function attendanceLate(Absensi $absensi): void
    {
        $settings=WhatsAppSetting::active();
        if (!$settings->enabled || !WhatsAppNotificationRule::isAllowed('terlambat') || !$absensi->menit_terlambat || !$absensi->jam_masuk
            || $absensi->user?->pengajuan?->jenis !== 'Magang') return;
        $p = $absensi->user->pengajuan;
        if (!$p->consent_at || !($number=IndonesianPhone::normalize($p->whatsapp))) return;
        $unique='terlambat-'.$absensi->id;
        /* Reserve a unique row BEFORE sending so refreshes and retries cannot double-send. */
        $log=WhatsAppDeliveryLog::firstOrCreate(['dedup_key'=>$unique], [
            'pengajuan_id'=>$p->id,'absensi_id'=>$absensi->id,'jenis'=>'terlambat',
            'nomor'=>$number,'sender_number'=>$settings->sender_number,
            'session'=>$settings->session,'status'=>'diproses',
        ]);
        if (!$log->wasRecentlyCreated) return;
        $text=$this->render(WhatsAppNotificationRule::messageFor('terlambat',$settings->template('terlambat')), [
            'nama'=>$p->nama,'nama_bot'=>$settings->display_name ?: 'SIMPKL KPU Provinsi Banten','jenis'=>$p->jenis,'menit_terlambat'=>$absensi->menit_terlambat,
            'jam_pulang'=>$absensi->pulang_wajib_pada?->format('H:i') ?? '-',
            'jadwal_pulang'=>substr((string)$absensi->jadwal_pulang,0,5),
            'jam_masuk_aktual'=>$absensi->jam_masuk?->format('H:i') ?? '-',
        ]);
        if (preg_match('/\{\{[a-z_]+\}\}/i',$text)) {
            $log->update(['status'=>'gagal','pesan_error'=>'Template memuat data yang tidak tersedia untuk jenis notifikasi ini.']);
            return;
        }
        try {
            $response=$this->client->sendConfigured($settings,$number,WahaProfileOptions::identity($text,(string)$settings->display_name));
            [$status,$error]=$this->responseStatus($response);
            $log->update(array_merge(['status'=>$status,'pesan_error'=>$error],WahaReceipt::capture($response)));
        } catch (\Throwable $e) { $log->update(['status'=>'gagal','pesan_error'=>'Koneksi WAHA gagal.']); }
    }
    public function manual(PengajuanMagang $p, string $text): WhatsAppDeliveryLog
    {
        $settings=WhatsAppSetting::active();
        /* Pesan manual dapat dikirim walau notifikasi otomatis sedang nonaktif. */
        if (!$p->consent_at || !($number=IndonesianPhone::normalize($p->whatsapp))) {
            throw new \RuntimeException('Nomor atau persetujuan WhatsApp peserta belum tersedia.');
        }
        $log=WhatsAppDeliveryLog::create([
            'pengajuan_id'=>$p->id,'jenis'=>'manual','nomor'=>$number,
            'sender_number'=>$settings->sender_number,'session'=>$settings->session,'status'=>'diproses',
        ]);
        try {
            $response=$this->client->sendConfigured($settings,$number,$text);
            [$status,$error]=$this->responseStatus($response);
            $log->update(array_merge(['status'=>$status,'pesan_error'=>$error],WahaReceipt::capture($response)));
        } catch (\Throwable $e) { $log->update(['status'=>'gagal','pesan_error'=>'Koneksi WAHA gagal.']); }
        return $log;
    }
}

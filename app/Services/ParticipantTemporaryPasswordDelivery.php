<?php

namespace App\Services;

use App\Models\PengajuanMagang;
use App\Models\User;
use App\Models\WhatsAppDeliveryLog;
use App\Models\WhatsAppNotificationRule;
use App\Models\WhatsAppSetting;
use App\Support\ParticipantContacts;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ParticipantTemporaryPasswordDelivery
{
    public static function generatePassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        do {
            $password = '';
            for ($i = 0; $i < 12; $i++) {
                $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password));
        return $password;
    }

    public static function validPassword(string $value): bool
    {
        return preg_match('/\A(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9!@#._-]{8,64}\z/D', $value) === 1;
    }

    public static function message(string $name, string $password): string
    {
        return "*SIMPKL KPU Provinsi Banten*\n\nYth. ".$name.",\n\nAdministrator telah mereset kata sandi akun SIMPKL Anda.\n\nKata sandi sementara:\n```".$password."```\n\nSilakan masuk ke SIMPKL menggunakan NIM/NISN dan kata sandi sementara tersebut. Anda wajib mengganti kata sandi setelah masuk.\n\nJaga kerahasiaan pesan ini. Jika Anda tidak meminta reset kata sandi, segera hubungi administrator.";
    }

    public function send(int $userId, int $applicationId, int $logId, string $expectedHash, string $password): string
    {
        $outcome = 'unknown';
        $receipt = [];
        $reason = 'Hasil pengiriman kata sandi belum terkonfirmasi.';
        try {
            $outcome = DB::transaction(function () use ($userId, $applicationId, $logId, $expectedHash, $password, &$receipt, &$reason) {
                $p = PengajuanMagang::whereKey($applicationId)->lockForUpdate()->first();
                $u = User::whereKey($userId)->lockForUpdate()->first();
                $log = WhatsAppDeliveryLog::whereKey($logId)->lockForUpdate()->first();
                if (!$log || $log->status !== 'diproses' || $log->jenis !== 'reset_password' || (int)$log->pengajuan_id !== $applicationId) return 'unknown';
                if (!$p || !$u || !$p->consent_at || $u->role !== 'peserta' || !$u->is_active || !$u->must_change_password || (int)$u->pengajuan_id !== $applicationId || !hash_equals($expectedHash, (string)$u->password) || ParticipantContacts::normalize($p->whatsapp) !== $log->nomor) {
                    $reason = 'Identitas, kontak, atau kata sandi peserta telah berubah sebelum pengiriman.';
                    return 'skipped';
                }
                $settings = WhatsAppSetting::active();
                if (!$settings->enabled || !WhatsAppNotificationRule::isAllowed('reset_password') || !$settings->sender_number || $settings->sender_number !== $log->sender_number || $settings->session !== $log->session) {
                    $reason = 'Notifikasi atau nomor pengirim telah berubah sebelum pengiriman.';
                    return 'skipped';
                }
                $response = app(WahaClient::class)->sendConfigured($settings, $log->nomor, self::message((string)$p->nama, $password));
                if (!$response->successful()) {
                    $reason = 'Layanan WhatsApp tidak menerima permintaan pengiriman kata sandi.';
                    return 'failed';
                }
                $receipt = WahaReceipt::capture($response);
                return 'accepted';
            });
        } catch (WahaNotReady $e) {
            $outcome = 'failed';
            $reason = 'Koneksi WhatsApp belum siap; kata sandi belum dikirim.';
        } catch (Throwable $e) {
            $outcome = 'unknown';
        }
        try {
            WhatsAppDeliveryLog::whereKey($logId)->where('status','diproses')->update(array_merge([
                'status' => match ($outcome) {'accepted'=>'terkirim_ke_api','skipped'=>'dilewati',default=>'gagal'},
                'pesan_error' => $outcome === 'accepted' ? null : $reason,
                'message_body' => null,
            ], $outcome === 'accepted' ? $receipt : []));
        } catch (Throwable $e) {
            return 'unknown';
        }
        return $outcome;
    }
}

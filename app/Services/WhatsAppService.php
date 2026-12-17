<?php

namespace App\Services;

use App\Models\PengajuanMagang;
use App\Models\WhatsAppLog;
use App\Support\IndonesianPhone;

class WhatsAppService
{
    public static function normalizeNumber(string $value): string
    {
        return IndonesianPhone::normalize($value) ?? '';
    }

    /** Konfirmasi bahwa formulir berhasil direkam, BUKAN bahwa pengajuan diterima. */
    public function sendSubmission(PengajuanMagang $pengajuan): WhatsAppLog
    {
        return $this->sendTemplate($pengajuan, 'pengajuan');
    }

    /** Keputusan admin: diterima, ditolak, atau revisi. */
    public function sendDecision(PengajuanMagang $pengajuan): WhatsAppLog
    {
        if (!in_array($pengajuan->status, ['diterima', 'ditolak', 'revisi'], true)) {
            throw new \InvalidArgumentException('Pengajuan belum diputuskan admin.');
        }
        return $this->sendTemplate($pengajuan, $pengajuan->status);
    }

    private function sendTemplate(PengajuanMagang $pengajuan, string $jenis): WhatsAppLog
    {
        
        $wahaSettings = \App\Models\WhatsAppSetting::active();
        if ($wahaSettings->enabled) {
            return app(\App\Services\WahaNotifications::class)->application($pengajuan, $jenis, $wahaSettings);
        }
        return $this->failed($pengajuan, $jenis, self::normalizeNumber($pengajuan->whatsapp) ?: 'tidak_valid',
            'Notifikasi otomatis nonaktif.');
    }

    private function failed(PengajuanMagang $pengajuan, string $jenis, string $nomor, string $error): WhatsAppLog
    {
        return WhatsAppLog::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis' => $jenis,
            'nomor' => $nomor,
            'status' => 'gagal',
            'pesan_error' => $error,
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\Absensi;

class NotifikasiPulangService
{
    public function kirimJikaAktif(Absensi $absensi): void
    {
        $pengajuan = $absensi->user?->pengajuan;
        if (!$pengajuan || !$absensi->jam_pulang || !$absensi->pulang_wajib_pada || $absensi->menit_kurang <= 0) return;
        app(SimpklWhatsAppDispatcher::class)->enqueue($pengajuan, 'pulang_awal', 'checkout-'.$absensi->id, [
            'tanggal' => $absensi->tanggal->format('d/m/Y'),
            'jam_pulang' => $absensi->pulang_wajib_pada->format('H:i'),
            'jam_pulang_aktual' => $absensi->jam_pulang->format('H:i'),
            'menit_kurang' => $absensi->menit_kurang,
        ], (int) $absensi->id);
    }
}

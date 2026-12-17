<?php
namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;

final class ParticipantLifecycle
{
    /** Hari akhir periode masih termasuk masa kegiatan; hari setelahnya selesai. */
    public static function isFinished(?User $user): bool
    {
        if (!$user || $user->role !== 'peserta') return false;
        $end = $user->pengajuan?->tanggal_selesai;
        return $end !== null && Carbon::parse($end)->startOfDay()->lt(today()->startOfDay());
    }

    /** Keanggotaan Selesai tidak lagi mengubah status akun secara otomatis. */
    public static function syncFinished(): int
    {
        return 0;
    }
}
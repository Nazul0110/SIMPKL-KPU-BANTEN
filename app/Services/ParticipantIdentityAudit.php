<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class ParticipantIdentityAudit
{
    public static function counts(): array
    {
        $db = DB::connection();
        $active = $db->table('pengajuan_magang as p')->where(function ($q) {
            $q->whereIn('p.status', ['menunggu', 'revisi', 'diterima'])->orWhereExists(function ($u) {
                $u->selectRaw('1')->from('users')->whereColumn('users.pengajuan_id', 'p.id');
            });
        });
        $duplicates = (clone $active)->selectRaw('TRIM(p.nis_nim) AS nomor')->groupByRaw('TRIM(p.nis_nim)')->havingRaw('COUNT(*) > 1');
        $invalid = 0;
        foreach ((clone $active)->select('p.jenis', 'p.nis_nim')->cursor() as $row) {
            if (!ParticipantIdentity::valid($row->jenis, (string) $row->nis_nim)) $invalid++;
        }
        return ['Kelompok nomor induk ganda' => $db->query()->fromSub($duplicates, 'ganda')->count(), 'Data dengan format lama atau tidak sesuai' => $invalid];
    }
}

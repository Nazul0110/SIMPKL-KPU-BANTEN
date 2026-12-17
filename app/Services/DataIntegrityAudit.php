<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class DataIntegrityAudit
{
    public static function run(callable $report): int
    {
        $db = DB::connection();
        $schema = $db->getSchemaBuilder();
        $issues = 0;
        $check = function (string $name, int $count) use ($report, &$issues): void {
            $report($name, $count);
            if ($count > 0) $issues++;
        };
        $keys = [
            'users' => [['username'], ['email'], ['pengajuan_id'], ['activation_hash']],
            'pengajuan_magang' => [['kode']],
            'absensi' => [['user_id', 'tanggal']],
            'pengajuan_izin' => [['user_id', 'tanggal']],
            'sertifikat_pengajuan' => [['pengajuan_id'], ['nomor_surat']],
            'sertifikat_verifikasi' => [['sertifikat_id'], ['token']],
            'simpkl_revision_requests' => [['nonce']],
            'whatsapp_delivery_logs' => [['dedup_key']],
            'hari_libur_simpkl' => [['tanggal']],
            'hari_kerja_khusus_simpkl' => [['tanggal']],
        ];
        foreach ($keys as $table => $groups) {
            if (!$schema->hasTable($table)) {
                $check('Tabel belum tersedia: '.$table, 1);
                continue;
            }
            foreach ($groups as $columns) {
                if (!$schema->hasColumns($table, $columns)) {
                    $check('Kolom belum tersedia: '.$table.' ('.implode(', ', $columns).')', 1);
                    continue;
                }
                $label = $table.' ('.implode(', ', $columns).')';
                $check('Batas unik tidak tersedia: '.$label, $schema->hasIndex($table, $columns, 'unique') ? 0 : 1);
                $query = $db->table($table)->select($columns)->groupBy(...$columns)->havingRaw('COUNT(*) > 1');
                foreach ($columns as $column) $query->whereNotNull($column);
                $check('Kelompok data ganda: '.$label, $db->query()->fromSub($query, 'duplicates')->count());
            }
        }
        $relations = [
            ['users', 'pengajuan_id', 'pengajuan_magang'],
            ['absensi', 'user_id', 'users'],
            ['pengajuan_izin', 'user_id', 'users'],
            ['sertifikat_pengajuan', 'pengajuan_id', 'pengajuan_magang'],
            ['sertifikat_pengajuan', 'user_id', 'users'],
            ['sertifikat_verifikasi', 'sertifikat_id', 'sertifikat_pengajuan'],
            ['simpkl_revision_requests', 'pengajuan_id', 'pengajuan_magang'],
        ];
        foreach ($relations as [$child, $column, $parent]) {
            if (!$schema->hasColumn($child, $column) || !$schema->hasColumn($parent, 'id')) {
                $check('Relasi belum dapat diperiksa: '.$child.'.'.$column, 1);
                continue;
            }
            $check('Relasi tanpa induk: '.$child.'.'.$column, $db->table($child.' as c')
                ->leftJoin($parent.' as p', 'c.'.$column, '=', 'p.id')
                ->whereNotNull('c.'.$column)->whereNull('p.id')->count());
        }
        if ($schema->hasColumns('users', ['pengajuan_id', 'role']) && $schema->hasColumns('pengajuan_magang', ['id', 'nis_nim'])) {
            $query = $db->table('users as u')->join('pengajuan_magang as p', 'u.pengajuan_id', '=', 'p.id')
                ->where('u.role', 'peserta')->select('p.nis_nim')->groupBy('p.nis_nim')->havingRaw('COUNT(*) > 1');
            $check('Kelompok NIM/NISN pada lebih dari satu akun peserta', $db->query()->fromSub($query, 'duplicates')->count());
        } else {
            $check('NIM/NISN belum dapat diperiksa', 1);
        }
        $files = [
            ['pengajuan_magang', 'surat_pengantar', 'surat-pengantar'],
            ['absensi', 'foto_masuk', 'absensi-masuk'],
            ['absensi', 'foto_pulang', 'absensi-pulang'],
            ['absensi', 'foto_kegiatan', 'laporan-kegiatan'],
            ['laporan_harian', 'foto_kegiatan', 'laporan-kegiatan'],
            ['pengajuan_izin', 'bukti_path', 'pengajuan-izin'],
            ['users', 'profile_photo_path', 'profile-photos'],
        ];
        $disk = Storage::disk('local');
        foreach ($files as [$table, $column, $folder]) {
            if (!$schema->hasColumn($table, $column)) {
                $check('Referensi berkas belum dapat diperiksa: '.$table.'.'.$column, 1);
                continue;
            }
            $missing = 0;
            $invalid = 0;
            foreach ($db->table($table)->whereNotNull($column)->where($column, '<>', '')->select($column)->cursor() as $row) {
                $path = $row->{$column};
                if (PrivateDocument::expectedMime($path, $folder) === null) $invalid++;
                elseif (!$disk->exists($path)) $missing++;
            }
            $check('Lokasi atau ekstensi tidak sesuai: '.$table.'.'.$column, $invalid);
            $check('Berkas tidak ditemukan: '.$table.'.'.$column, $missing);
        }
        return $issues;
    }
}

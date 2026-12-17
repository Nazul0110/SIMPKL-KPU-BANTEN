<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    protected $table = 'absensi';

    protected $fillable = [
        'user_id', 'tanggal', 'jam_masuk', 'foto_masuk', 'foto_pulang', 'jam_pulang', 'status', 'keterangan',
        'jadwal_masuk', 'jadwal_pulang', 'pulang_wajib_pada',
        'menit_terlambat', 'menit_kurang', 'kompensasi_diterapkan', 'sumber_jadwal',
        'lupa_absen_masuk', 'laporan_kegiatan', 'foto_kegiatan',
        'geo_masuk_latitude', 'geo_masuk_longitude', 'geo_masuk_akurasi_meter', 'geo_masuk_jarak_meter', 'geo_masuk_radius_meter',
        'geo_pulang_latitude', 'geo_pulang_longitude', 'geo_pulang_akurasi_meter', 'geo_pulang_jarak_meter', 'geo_pulang_radius_meter',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jam_masuk' => 'datetime',
            'jam_pulang' => 'datetime',
            'pulang_wajib_pada' => 'datetime',
            'menit_terlambat' => 'integer',
            'menit_kurang' => 'integer',
            'kompensasi_diterapkan' => 'boolean',
            'lupa_absen_masuk' => 'boolean',
        ];
    }

    public function user() { return $this->belongsTo(User::class); }
}

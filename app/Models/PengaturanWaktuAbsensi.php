<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanWaktuAbsensi extends Model
{
    protected $table = 'pengaturan_waktu_absensi';

    protected $fillable = ['jenis', 'jam_masuk', 'jam_pulang', 'toleransi_menit', 'kompensasi_otomatis'];

    protected function casts(): array
    {
        return ['toleransi_menit' => 'integer', 'kompensasi_otomatis' => 'boolean'];
    }
}

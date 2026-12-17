<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalKhususPeserta extends Model
{
    protected $table = 'jadwal_khusus_peserta';

    protected $fillable = [
        'user_id', 'tanggal_mulai', 'tanggal_selesai', 'jam_masuk', 'jam_pulang',
        'kompensasi_otomatis', 'alasan', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'kompensasi_otomatis' => 'boolean',
        ];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
}

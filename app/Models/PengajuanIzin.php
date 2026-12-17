<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanIzin extends Model
{
    protected $table = 'pengajuan_izin';

    protected $fillable = [
        'user_id', 'tanggal', 'jenis', 'keterangan', 'bukti_path',
        'status', 'catatan_admin', 'diproses_oleh', 'diproses_pada',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'diproses_pada' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'diproses_oleh'); }
}

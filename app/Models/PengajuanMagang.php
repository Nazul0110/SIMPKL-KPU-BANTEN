<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanMagang extends Model
{
    protected $table = 'pengajuan_magang';

    protected $fillable = [
        'kode', 'nama', 'nis_nim', 'jenis', 'instansi_pendidikan', 'jurusan',
        'email', 'whatsapp', 'whatsapp_alternatif', 'tanggal_mulai', 'tanggal_selesai', 'alasan',
        'mulai_digital', 'surat_pengantar', 'status', 'catatan_admin', 'consent_at', 'reviewed_at', 'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date', 'tanggal_selesai' => 'date', 'mulai_digital' => 'date',
            'consent_at' => 'datetime', 'reviewed_at' => 'datetime',
        ];
    }

    public function mulaiPencatatan(): ?\Illuminate\Support\Carbon
    {
        if (!$this->tanggal_mulai) return null;
        return $this->mulai_digital && $this->mulai_digital->gt($this->tanggal_mulai)
            ? $this->mulai_digital : $this->tanggal_mulai;
    }

    public function scopePencatatanPada($query, string $tanggal)
    {
        return $query->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->where(fn ($q) => $q->whereNull('mulai_digital')->orWhereDate('mulai_digital', '<=', $tanggal));
    }

    public function completedRevisions() { return $this->hasMany(SimpklRevisionRequest::class, 'pengajuan_id')->whereNotNull('submitted_at'); }
    public function user() { return $this->hasOne(User::class, 'pengajuan_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function whatsappLogs() { return $this->hasMany(WhatsAppLog::class, 'pengajuan_id'); }
}

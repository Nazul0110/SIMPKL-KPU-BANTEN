<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class SertifikatPengajuan extends Model
{
    protected $table = 'sertifikat_pengajuan';
    protected $fillable = [
        'pengajuan_id','user_id','status','requested_at','nomor_surat',
        'tanggal_terbit','tempat_terbit','pejabat_nama','pejabat_jabatan',
        'pejabat_nip','pejabat_pangkat','issued_at','issued_by',
    ];
    protected function casts(): array
    {
        return ['requested_at'=>'datetime','tanggal_terbit'=>'date','issued_at'=>'datetime'];
    }
    public function pengajuan() {return $this->belongsTo(PengajuanMagang::class, 'pengajuan_id');}
    public function participant() {return $this->belongsTo(User::class, 'user_id');}
    public function issuer() {return $this->belongsTo(User::class, 'issued_by');}
}

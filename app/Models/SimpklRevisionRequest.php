<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class SimpklRevisionRequest extends Model
{
    protected $table='simpkl_revision_requests';
    protected $fillable=['pengajuan_id','nonce','fields','note','expires_at','revoked_at','submitted_at','changes'];
    protected $hidden=['nonce'];
    protected function casts(): array { return ['fields'=>'array','changes'=>'array','expires_at'=>'datetime','revoked_at'=>'datetime','submitted_at'=>'datetime']; }
    public function pengajuan() { return $this->belongsTo(PengajuanMagang::class,'pengajuan_id'); }
}

<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanHarian extends Model
{
    protected $table = 'laporan_harian';
    protected $fillable = ['user_id','tanggal','laporan_kegiatan','foto_kegiatan','final_pada'];
    protected function casts(): array { return ['tanggal'=>'date','final_pada'=>'datetime']; }
}

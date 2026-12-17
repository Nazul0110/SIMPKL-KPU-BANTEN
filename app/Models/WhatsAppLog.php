<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppLog extends Model
{
    protected $table = 'whatsapp_logs';
    protected $fillable = ['pengajuan_id','jenis','nomor','status','message_id','pesan_error','session','sender_number','waha_message_id','waha_ack','waha_checked_at'];
    public function pengajuan() { return $this->belongsTo(PengajuanMagang::class, 'pengajuan_id'); }
}

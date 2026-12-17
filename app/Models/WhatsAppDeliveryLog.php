<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WhatsAppDeliveryLog extends Model
{
    protected $table = 'whatsapp_delivery_logs';
    protected $fillable = ['pengajuan_id', 'absensi_id', 'jenis', 'nomor', 'sender_number', 'session', 'status', 'dedup_key', 'pesan_error', 'message_body', 'waha_message_id', 'waha_ack', 'waha_checked_at'];
    public function pengajuan() { return $this->belongsTo(PengajuanMagang::class, 'pengajuan_id'); }
}

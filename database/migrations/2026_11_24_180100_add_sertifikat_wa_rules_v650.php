<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_notification_rules')) return;
        foreach (['sertifikat_diajukan'=>'Yth. {{nama}}, pengajuan sertifikat {{jenis}} Anda telah diterima dan sedang diproses. Terima kasih.',
                 'sertifikat_terbit'=>'Yth. {{nama}}, sertifikat {{jenis}} Anda telah diterbitkan. Silakan masuk ke SIMPKL untuk mengunduh dokumen.'] as $type=>$message) {
            DB::table('whatsapp_notification_rules')->updateOrInsert(['type'=>$type], [
                'enabled'=>false,'message'=>$message,'send_time'=>null,
                'updated_at'=>now(),'created_at'=>now(),
            ]);
        }
    }
    public function down(): void
    {
        if (Schema::hasTable('whatsapp_notification_rules')) {
            DB::table('whatsapp_notification_rules')->whereIn('type', ['sertifikat_diajukan','sertifikat_terbit'])->delete();
        }
    }
};

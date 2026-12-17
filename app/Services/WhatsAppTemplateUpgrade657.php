<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

final class WhatsAppTemplateUpgrade657
{
    private const BACKUP='backup_templates_v657';
    public static function run(bool $restore, $console): int
    {
        try {
            $result=DB::transaction(function() use ($restore) {
                $rules=DB::table('whatsapp_notification_rules');
                $defaults=WhatsAppNotificationCatalog::defaults();
                $backup=(clone $rules)->where('type',self::BACKUP)->lockForUpdate()->first();
                if (!$restore && $backup) return 'Template sudah diperbarui; perubahan admin dipertahankan.';
                if ($restore && !$backup) return 'Tidak ada backup template v6.5.7.';
                $setting=DB::table('whatsapp_settings')->where('id',1)->lockForUpdate()->first();
                $current=(clone $rules)->whereIn('type',array_keys($defaults))->lockForUpdate()->get()->keyBy('type');
                if (count($current)!==count($defaults)) throw new \RuntimeException('21 template belum lengkap; periksa versi database.');
                if (!$setting) throw new \RuntimeException('Pengaturan WA belum tersedia; buka halaman WhatsApp terlebih dahulu.');
                $legacy=[];
                foreach (WhatsAppNotificationCatalog::legacyTypes() as $type) $legacy['template_'.$type]=$setting->{'template_'.$type};
                if ($restore) {
                    $data=json_decode($backup->message,true,512,JSON_THROW_ON_ERROR);
                    foreach ($defaults as $type=>$message) if ($current[$type]->message!==$message) throw new \RuntimeException('Template sudah diedit setelah update. Pemulihan dibatalkan agar edit tidak hilang.');
                    foreach ($legacy as $field=>$value) if ($value!==$defaults[substr($field,9)]) throw new \RuntimeException('Template lama sudah diedit. Pemulihan dibatalkan.');
                    foreach ($data['rules'] as $type=>$message) (clone $rules)->where('type',$type)->update(['message'=>$message]);
                    DB::table('whatsapp_settings')->where('id',1)->update($data['legacy']);
                    (clone $rules)->where('type',self::BACKUP)->delete();
                    return 'Template sebelum v6.5.7 dipulihkan.';
                }
                $old=[];
                foreach ($defaults as $type=>$message) $old[$type]=$current[$type]->message;
                (clone $rules)->insert(['type'=>self::BACKUP,'enabled'=>false,'message'=>json_encode(['rules'=>$old,'legacy'=>$legacy],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'send_time'=>null,'created_at'=>now(),'updated_at'=>now()]);
                foreach ($defaults as $type=>$message) (clone $rules)->where('type',$type)->update(['message'=>$message]);
                $new=[];
                foreach ($legacy as $field=>$value) $new[$field]=$defaults[substr($field,9)];
                DB::table('whatsapp_settings')->where('id',1)->update($new);
                return '21 template WhatsApp diperbarui. Status aktif dan jadwal tetap.';
            });
            $console->info($result);return 0;
        } catch (\Throwable $e) {
            $console->error('Pembaruan template gagal: '.$e->getMessage());return 1;
        }
    }
}

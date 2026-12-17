<?php
namespace App\Services;

use App\Models\WhatsAppNotificationRule;
use App\Models\WhatsAppSetting;

/** Store the opt-in per verified sender in the existing notification rules table. */
final class WahaProfileOptions
{
    private static function key(WhatsAppSetting $setting): ?string
    {
        $number=(string)$setting->sender_number;
        return preg_match('/^[0-9]{8,20}$/D',$number) ? 'kartu_kontak_'.$number : null;
    }
    public static function cardEnabled(WhatsAppSetting $setting): bool
    {
        $key=self::key($setting);
        return $key!==null && (bool)WhatsAppNotificationRule::query()->where('type',$key)->value('enabled');
    }
    public static function saveCard(WhatsAppSetting $setting,bool $enabled): void
    {
        $key=self::key($setting);
        if ($key!==null) WhatsAppNotificationRule::updateOrCreate(['type'=>$key],[
            'enabled'=>$enabled,'message'=>'Kartu kontak pengirim','send_time'=>null,
        ]);
    }
    public static function identity(string $message,string $name): string
    {
        $message=trim($message);
        if ($message==='') return '';
        $name=trim(preg_replace('/[\r\n]+/',' ', $name) ?? '');
        if ($name==='') $name='SIMPKL KPU Provinsi Banten';
        $first=trim(explode("\n",$message,2)[0]," \t\r*_");
        if (strcasecmp($first,$name)===0) return $message;
        return $name."\n\n".$message;
    }
}

<?php
namespace App\Models;

use App\Services\WhatsAppNotificationCatalog;
use Illuminate\Database\Eloquent\Model;

final class WhatsAppNotificationRule extends Model
{
    protected $table = 'whatsapp_notification_rules';
    protected $fillable = ['type','enabled','message','send_time'];
    protected function casts(): array {return ['enabled'=>'boolean'];}

    public static function getFor(string $type): ?self
    {
        if (!array_key_exists($type, WhatsAppNotificationCatalog::defaults())) return null;
        return self::query()->where('type', $type)->first();
    }
    public static function isAllowed(string $type): bool
    {
        $rule=self::getFor($type);
        return $rule ? (bool)$rule->enabled : WhatsAppNotificationCatalog::defaultEnabled($type);
    }
    public static function messageFor(string $type, ?string $legacy = null): string
    {
        $rule=self::getFor($type);
        return WhatsAppNotificationCatalog::currentMessage($type, $rule && trim((string)$rule->message)!=='' ? (string)$rule->message : $legacy);
    }
}

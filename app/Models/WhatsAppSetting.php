<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppSetting extends Model
{
    protected $table = 'whatsapp_settings';
    protected $fillable = [
        'history_visible_from', 'history_archive_cleared_until', 'display_name', 'enabled', 'session', 'sender_number', 'api_key_encrypted', 'public_url',
        'template_pengajuan', 'template_diterima', 'template_ditolak', 'template_revisi', 'template_terlambat',
    ];
    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'api_key_encrypted' => 'encrypted', 'history_visible_from' => 'datetime', 'history_archive_cleared_until' => 'datetime'];
    }
    public static function active(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'enabled' => false, 'session' => 'default', 'display_name' => 'SIMPKL KPU Provinsi Banten',
        ]);
    }
    public static function templates(): array
    {
        return array_intersect_key(\App\Services\WhatsAppNotificationCatalog::defaults(), array_flip(\App\Services\WhatsAppNotificationCatalog::legacyTypes()));
    }
    public function template(string $type): string
    {
        return (string) ($this->{'template_'.$type} ?: (self::templates()[$type] ?? ''));
    }
}

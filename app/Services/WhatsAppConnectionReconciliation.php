<?php
namespace App\Services;

use App\Models\WhatsAppSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class WhatsAppConnectionReconciliation
{
    public const DISCONNECT_KEY = 'simpkl-wa-disconnect-v711';
    public const DISCONNECT_LIFETIME = 90;
    public const COMPLETED_KEY = 'simpkl-wa-pair-completed-v838';

    public function __construct(private WahaClient $client) {}

    public static function disconnectPending($cache): ?array
    {
        $record=$cache->get(self::DISCONNECT_KEY);
        if (!is_array($record) || time() >= (int)($record['expires_at']??0)) return null;
        return $record;
    }

    public static function disconnected(?array $row, ?string $actual, bool $accepted): bool
    {
        if ($row===null) return true;
        $state=$row['status']??'';
        if ($accepted && in_array($state,['STOPPED','SCAN_QR','SCAN_QR_CODE'],true)) return true;
        if ($actual!==null || WhatsAppIdentity::present($row)) return false;
        return in_array($state,['SCAN_QR','SCAN_QR_CODE'],true);
    }

    public function reconcile(): string
    {
        $cache=Cache::store('file');
        if (!WhatsAppPairingState::read($cache) && !self::disconnectPending($cache)) return 'IDLE';
        $lock=$cache->lock('simpkl-wa-sender-v654',90);
        if (!$lock->get()) return 'BUSY';
        try { return $this->locked($cache,WhatsAppSetting::active()); }
        catch (\Throwable $e) {
            Log::warning('WhatsApp connection reconciliation uncertain',['exception'=>get_class($e)]);
            return 'UNCERTAIN';
        } finally { $lock->release(); }
    }

    public function locked($cache, WhatsAppSetting $setting): string
    {
        $disconnect=self::disconnectPending($cache);
        $pending=WhatsAppPairingState::read($cache);
        if (!$disconnect && !$pending) return 'IDLE';
        $session=$setting->session ?: 'default';
        $key=$this->client->effectiveApiKey($setting);
        if ($key==='') return 'UNCERTAIN';
        $row=$this->client->pairingState($key,$session);
        $state=$row['status']??'MISSING';
        $actual=$row ? $this->client->numberFromSession($row) : null;
        if ($disconnect) {
            if ($pending || $setting->enabled || $disconnect['session']!==$session || $disconnect['setting_id']!==$setting->id || $disconnect['saved']!==$setting->sender_number || ($actual!==null && $actual!==$disconnect['actual'])) {
                $cache->forget(self::DISCONNECT_KEY);
                return 'CHANGED';
            }
            if (!self::disconnected($row,$actual,(bool)$disconnect['accepted'])) return 'DISCONNECTING';
            $setting->sender_number=null;
            $setting->saveOrFail();
            $cache->forget(self::DISCONNECT_KEY);
            return 'DISCONNECTED';
        }
        if ($pending['session']!==$session || ($setting->sender_number!==$pending['previous'] && $setting->sender_number!==($pending['number']?:null)) || $setting->enabled) {
            $cache->forget(WhatsAppPairingState::KEY);
            return 'CHANGED';
        }
        if (($state==='FAILED' && (!isset($pending['action_at']) || time()-$pending['action_at']>=15)) || ($state==='WORKING' && $actual!==null && !WhatsAppIdentity::matches($pending,$actual))) {
            $cache->forget(WhatsAppPairingState::KEY);
            return 'PAIR_ENDED';
        }
        return 'PAIRING';
    }
}

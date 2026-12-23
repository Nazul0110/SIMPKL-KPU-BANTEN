<?php
namespace App\Services;
use App\Models\WhatsAppSetting;
use Illuminate\Support\Facades\Cache;
final class WahaRecovery
{
    public function __construct(private WahaClient $client) {}
    public static function gatewayFailure(\Throwable $error): string
    {
        return match ($error->getMessage()) {
            'WAHA_URL' => 'INVALID_URL',
            'WAHA_HTTPS' => 'HTTPS_REQUIRED',
            'WAHA_KEY_FORMAT' => 'INVALID_KEY',
            'WAHA_KEY_HASH' => 'HASHED_KEY',
            'WAHA_KEY_MISSING' => 'UNCONFIGURED',
            'WAHA_LOCAL_ENV' => 'LOCAL_FILE_ERROR',
            'WAHA_SESSION' => 'INVALID_SESSION',
            'WAHA_SESSION_CONFLICT' => 'SESSION_CONFLICT',
            'WAHA_AUTH' => 'AUTH_FAILED',
            'WAHA_REDIRECT' => 'REDIRECT',
            'WAHA_ENDPOINT' => 'BAD_ENDPOINT',
            'WAHA_LIMIT' => 'RATE_LIMIT',
            'WAHA_RESPONSE' => 'INVALID_RESPONSE',
            'WAHA_SERVER' => 'SERVER_ERROR',
            default => 'UNAVAILABLE',
        };
    }

    public function state(WhatsAppSetting $setting): array
    {
        try {
            $key = $this->client->effectiveApiKey($setting);
            if ($key === '') throw new \RuntimeException('WAHA_KEY_MISSING');
            $row = $this->client->pairingState($key, $this->client->configuredSession($setting));
            $raw = (string) ($row['status'] ?? 'MISSING');
            $known = ['WORKING','STARTING','STOPPED','FAILED','SCAN_QR','SCAN_QR_CODE','MISSING','PASSKEY_REQUIRED','PASSKEY_CONFIRMATION_REQUIRED'];
            $raw = in_array($raw, $known, true) ? $raw : 'UNKNOWN';
            $actual = $row ? $this->client->numberFromSession($row) : null;
            $state = $raw;
            if ($raw === 'WORKING') {
                if (!$actual || !$setting->sender_number) $state = 'UNVERIFIED';
                elseif ($actual !== $setting->sender_number) $state = 'MISMATCH';
            }
            return [
                'state' => $state,
                'session_status' => $raw,
                'connected' => $state === 'WORKING',
                'gateway' => 'READY',
                'actual_number' => $actual,
                'has_session' => $row !== null && (WhatsAppIdentity::present($row) || in_array($raw, ['WORKING','FAILED'], true)),
            ];
        } catch (\Throwable $error) {
            return ['state'=>'OFFLINE', 'session_status'=>null, 'connected'=>false, 'gateway'=>self::gatewayFailure($error)];
        }
    }

    public function tick(): string
    {
        $cache=Cache::store('file');
        $result=(new WhatsAppConnectionReconciliation($this->client))->reconcile();
        if ($result!=='IDLE') return $result;
        $lock=$cache->lock('simpkl-wa-sender-v654',90);
        if (!$lock->get()) return 'SIBUK';
        try {
            /* Never interfere with explicit pairing or switch to a different account. */
            if (WhatsAppPairingState::read($cache)) return 'PENAUTAN';
            $setting=WhatsAppSetting::active();
            if (!$setting->enabled || !$setting->sender_number || !$setting->session) return 'NONAKTIF';
            $state=$this->state($setting)['state'];
            $key='simpkl-wa-recovery-v659-'.hash('sha256',$setting->session.'|'.$setting->sender_number);
            if ($state==='WORKING') { $cache->forget($key); return $state; }
            $now=time(); $record=$cache->get($key,[]);
            $attempts=array_values(array_filter($record['attempts']??[],fn($t)=>is_int($t)&&$t>$now-1800));
            $since=($record['state']??null)===$state ? (int)($record['since']??$now) : $now;
            $action=WahaRecoveryPolicy::action($state,$now-$since,$attempts,$now);
            /* Persist the attempt BEFORE the network request, even if it times out. */
            if ($action) $attempts[]=$now;
            $cache->put($key,['state'=>$state,'since'=>$since,'attempts'=>$attempts],now()->addHour());
            if ($action) {
                try { $this->client->pairingAction($this->client->effectiveApiKey($setting),$setting->session,$action); }
                catch (\Throwable $e) { return 'PEMULIHAN BELUM BERHASIL'; }
                return 'PEMULIHAN: '.$action;
            }
            return $state;
        } finally { $lock->release(); }
    }
}

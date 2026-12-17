<?php
namespace App\Services;
use App\Models\WhatsAppSetting;
use Illuminate\Support\Facades\Cache;
final class WahaRecovery
{
    public function __construct(private WahaClient $client) {}
    public function state(WhatsAppSetting $setting): array
    {
        $gateway='UNAVAILABLE';
        try {
            $key=$this->client->effectiveApiKey($setting);
            if ($key==='') return ['state'=>'OFFLINE','connected'=>false,'gateway'=>'UNCONFIGURED'];
            $row=$this->client->pairingState($key,$setting->session ?: 'default');
            $gateway='READY';
            $actual=$row ? $this->client->numberFromSession($row) : null;
            if (!$setting->sender_number) return ['state'=>($row['status']??'')==='WORKING' ? 'UNVERIFIED' : (($row['status']??'')==='FAILED'?'FAILED':'UNCONFIGURED'),'connected'=>false,'gateway'=>$gateway,'actual_number'=>$actual,'has_session'=>$row!==null && (WhatsAppIdentity::present($row)||in_array($row['status']??'',['WORKING','FAILED'],true))];
            $state=(string)($row['status']??'MISSING');
            if ($state==='WORKING') {
                $actual=$this->client->numberFromSession($row);
                if (!$actual) $state='UNVERIFIED';
                elseif ($actual!==$setting->sender_number) $state='MISMATCH';
            }
            if (!in_array($state,['WORKING','STARTING','STOPPED','FAILED','SCAN_QR','SCAN_QR_CODE','MISSING','MISMATCH','UNVERIFIED','PASSKEY_REQUIRED','PASSKEY_CONFIRMATION_REQUIRED'],true)) $state='UNKNOWN';
            return ['state'=>$state,'connected'=>$state==='WORKING','gateway'=>$gateway,'actual_number'=>$actual,'has_session'=>$row!==null && (WhatsAppIdentity::present($row)||in_array($row['status']??'',['WORKING','FAILED'],true))];
        } catch (\Throwable $e) {
            return ['state'=>'OFFLINE','connected'=>false,'gateway'=>$e->getMessage()==='WAHA_AUTH'?'AUTH_FAILED':'UNAVAILABLE'];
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

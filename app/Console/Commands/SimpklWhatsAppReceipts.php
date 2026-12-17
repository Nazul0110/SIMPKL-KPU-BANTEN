<?php
namespace App\Console\Commands;
use App\Models\WhatsAppDeliveryLog;
use App\Models\WhatsAppLog;
use App\Models\WhatsAppSetting;
use App\Services\WahaClient;
use App\Services\WahaReceipt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SimpklWhatsAppReceipts extends Command
{
    protected $signature='simpkl:wa-receipts {--live : Periksa catatan yang tampil di admin} {--legacy=*} {--delivery=*}';
    protected $description='Perbarui status pesan WAHA dari ID tersimpan, tanpa mengirim ulang.';
    public function handle(WahaClient $client): int
    {
        /* Shared by scheduler and admin, including multiple browser tabs. */
        $lock=Cache::store('file')->lock('simpkl-wa-receipts-v652',90);
        if (!$lock->get()) { $this->line('Pemeriksaan status sedang berjalan.'); return self::SUCCESS; }
        $senderLock=Cache::store('file')->lock('simpkl-wa-sender-v654',90);
        $senderLocked=false;
        try {
            if (\App\Services\WhatsAppPairingState::read() || \App\Services\WhatsAppConnectionReconciliation::disconnectPending(Cache::store('file'))) return self::SUCCESS;
            $setting=WhatsAppSetting::active();
            $live=(bool)$this->option('live');
            $rows=[];
            foreach ([WhatsAppLog::class=>'legacy',WhatsAppDeliveryLog::class=>'delivery'] as $model=>$type) {
                $q=$model::query()->where('status','terkirim_ke_api')
                    ->where('session',$setting->session)->where('sender_number',$setting->sender_number)
                    ->whereNotNull('waha_message_id')->where('created_at','>=',now()->subDays(7))
                    ->where(fn($q)=>$q->whereNull('waha_ack')->orWhereIn('waha_ack',[-1,0,1,2]))
                    ->where(fn($q)=>$q->whereNull('waha_checked_at')->orWhere('waha_checked_at','<=',now()->subSeconds($live ? 10 : 60)));
                if ($live) {
                    $ids=array_values(array_filter((array)$this->option($type),fn($id)=>ctype_digit((string)$id)));
                    $q->whereIn('id',array_slice($ids,0,40));
                }
                $rows[$model]=$q->orderByRaw('CASE WHEN waha_checked_at IS NULL THEN 0 ELSE 1 END')
                    ->orderBy('waha_checked_at')->orderBy('id')->limit($live ? 1 : 2)->get();
            }
            if (!collect($rows)->contains(fn($batch)=>$batch->isNotEmpty())) {
                $this->line('Status WA diperbarui: 0'); return self::SUCCESS;
            }
            $senderLocked=$senderLock->get();
            if (!$senderLocked) return self::SUCCESS;
            if (\App\Services\WhatsAppPairingState::read() || \App\Services\WhatsAppConnectionReconciliation::disconnectPending(Cache::store('file'))) return self::SUCCESS;
            $current=WhatsAppSetting::active();
            if ($current->session!==$setting->session || $current->sender_number!==$setting->sender_number) return self::SUCCESS;
            try {
                $key=$client->effectiveApiKey($setting);
                if (!$key || !$setting->sender_number) return self::SUCCESS;
                $sender=$client->senderForSession($key,$setting->session);
                if ($sender['number']!==$setting->sender_number) return self::SUCCESS;
            } catch (\Throwable $e) { $this->line('WAHA belum siap; status terakhir dipertahankan.'); return self::SUCCESS; }
            $count=0;
            foreach ($rows as $model=>$batch) foreach ($batch as $row) {
                try { $ack=$client->receipt($key,$row->session,$row->waha_message_id); }
                catch (\Throwable $e) { $ack=null; }
                DB::transaction(function() use ($model,$row,$ack,&$count) {
                    $fresh=$model::whereKey($row->id)->lockForUpdate()->first();
                    if (!$fresh || $fresh->waha_message_id!==$row->waha_message_id || $fresh->session!==$row->session || $fresh->sender_number!==$row->sender_number) return;
                    $old=$fresh->waha_ack===null ? null : (int)$fresh->waha_ack;
                    $next=WahaReceipt::advance($old,$ack);
                    $fresh->update(['waha_ack'=>$next,'waha_checked_at'=>now()]);
                    if ($next!==$old) $count++;
                });
            }
            $this->line('Status WA diperbarui: '.$count);
            return self::SUCCESS;
        } finally { if ($senderLocked) $senderLock->release(); $lock->release(); }
    }
}

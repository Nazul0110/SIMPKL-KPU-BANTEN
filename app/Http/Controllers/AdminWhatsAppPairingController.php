<?php
namespace App\Http\Controllers;
use App\Models\WhatsAppSetting;
use App\Services\WahaClient;
use App\Services\WhatsAppIdentity;
use App\Services\WhatsAppPairingState;
use App\Services\WhatsAppConnectionReconciliation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
final class AdminWhatsAppPairingController extends Controller
{
    private const KEY=WhatsAppPairingState::KEY;
    private function reply(array $data,int $code=200) {return response()->json($data,$code)->header('Cache-Control','no-store, private');}
    private function guarded(callable $work) {
        $lock=Cache::store('file')->lock('simpkl-wa-sender-v654',90);
        if (!$lock->get()) return $this->reply(['message'=>'Koneksi sedang diproses. Coba kembali.'],409);
        try {return $work();} catch (\Throwable $e) {$this->technical('pairing',$e);return $this->reply(['message'=>'Layanan WhatsApp belum dapat merespons. Silakan coba kembali.'],503);} finally {$lock->release();}
    }
    private function technical(string $action,\Throwable $e):void {\Illuminate\Support\Facades\Log::warning('WhatsApp pairing request uncertain',['action'=>$action,'exception'=>get_class($e)]);}
    public function begin(Request $request,WahaClient $client) {
        $data=$request->validate(['number'=>['nullable','string','max:35'],'method'=>['required','in:qr,code'],'attempt_id'=>['required','regex:/^[a-f0-9]{32}$/D'],'adopt_number'=>['nullable','regex:/^[1-9][0-9]{7,14}$/D']]);
        $number='';
        if ($data['method']==='code') {
            $raw=trim($data['number']??'');
            if (!preg_match('/^\+?[0-9][0-9 ()-]*$/D',$raw)) return $this->reply(['message'=>'Masukkan nomor WhatsApp yang valid.'],422);
            $number=preg_replace('/[^0-9]/','',$raw);
            if (str_starts_with($number,'0')) $number='62'.substr($number,1);
            if (!preg_match('/^[1-9][0-9]{7,14}$/D',$number)) return $this->reply(['message'=>'Masukkan nomor WhatsApp dengan kode negara.'],422);
        }
        return $this->guarded(function() use($request,$client,$data,$number) {
            $cache=Cache::store('file'); $owner=$request->session()->getId(); $setting=WhatsAppSetting::active();
            if (WhatsAppPairingState::cancelled($cache,$owner,$data['attempt_id'])) return $this->reply(['state'=>'cancelled','message'=>'Percobaan dihentikan.']);
            if (WhatsAppConnectionReconciliation::disconnectPending($cache)) {
                (new WhatsAppConnectionReconciliation($client))->locked($cache,$setting);
                if (WhatsAppConnectionReconciliation::disconnectPending($cache)) return $this->reply(['state'=>'failed','message'=>'Pemutusan belum selesai. Tunggu hingga status koneksi diperbarui.']);
                $setting=WhatsAppSetting::active();
            }
            $pending=WhatsAppPairingState::read($cache);
            if ($pending && $pending['owner']!==$owner) return $this->reply(['message'=>'Admin lain sedang menautkan WhatsApp.'],409);
            if ($setting->enabled) return $this->reply(['state'=>'failed','message'=>'Nonaktifkan notifikasi otomatis dan putuskan koneksi sebelum mengganti nomor.']);
            $session=$setting->session?:'default';
            if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/D',$session)) return $this->reply(['message'=>'Konfigurasi koneksi tidak valid.'],422);
            $cache->forget(self::KEY);
            $key=$client->effectiveApiKey($setting); $row=$client->pairingState($key,$session); $actual=$row?$client->numberFromSession($row):null;
            $state=$row['status']??'MISSING';
            $cache->forget(self::KEY); $cache->forget(WhatsAppConnectionReconciliation::COMPLETED_KEY);
            if ($state==='WORKING') {
                if (!$actual) return $this->reply(['state'=>'failed','message'=>'Akun tertaut, tetapi nomor belum dapat diverifikasi. Putuskan koneksi atau coba lagi nanti.']);
                if ($number!=='' && $number!==$actual) return $this->reply(['state'=>'failed','message'=>'Akun lain masih tertaut. Putuskan koneksi akun tersebut sebelum mencoba kembali.']);
                if ($setting->sender_number && $setting->sender_number!==$actual) return $this->reply(['state'=>'failed','message'=>'Akun lama masih tercatat. Putuskan koneksi sebelum mengganti nomor.']);
                if (!$setting->sender_number && ($data['adopt_number']??null)!==$actual) return $this->reply(['state'=>'existing','number'=>$actual,'message'=>'Akun WhatsApp ini sudah tertaut. Gunakan nomor ini atau putuskan koneksi terlebih dahulu.']);
            }
            $pending=['owner'=>$owner,'session'=>$session,'number'=>$number,'previous'=>$setting->sender_number,'started_at'=>time(),'created_at'=>time(),'attempt_id'=>$data['attempt_id'],'method'=>$data['method']];
            WhatsAppPairingState::persist($cache,$pending);
            try {return $this->advance($client,$setting,$key,$row,$pending,$cache,true)->header('X-SIMPKL-Pair-Token',WhatsAppPairingState::token(WhatsAppPairingState::read($cache))??'');}
            catch (\Throwable $e) {$this->technical('begin',$e);return $this->terminal($cache,'Layanan belum dapat menyiapkan penautan. Coba lagi nanti.');}
        });
    }
    public function status(Request $request,WahaClient $client) {
        $data=$request->validate(['attempt_id'=>['required','regex:/^[a-f0-9]{32}$/D'],'pair_token'=>['nullable','regex:/^[a-f0-9]{64}$/D'],'cancel'=>['sometimes','boolean'],'request_code'=>['sometimes','boolean']]);
        $cache=Cache::store('file');$owner=$request->session()->getId();
        if (!empty($data['cancel'])) {
            WhatsAppPairingState::cancel($cache,$owner,$data['attempt_id']);
            $completed=$cache->get(WhatsAppConnectionReconciliation::COMPLETED_KEY);
            if (is_array($completed) && $completed['owner']===$owner && $completed['attempt_id']===$data['attempt_id']) return $this->reply(['state'=>'connected','number'=>$completed['number'],'message'=>'WhatsApp berhasil terhubung.']);
            return $this->reply(['state'=>'cancelled','message'=>'Percobaan penautan dihentikan.']);
        }
        return $this->guarded(function() use($request,$client,$data) {
            $cache=Cache::store('file');$pending=WhatsAppPairingState::read($cache);$owner=$request->session()->getId();
            $owned=$pending && $pending['owner']===$owner && $pending['attempt_id']===$data['attempt_id'];
            if (!$owned || WhatsAppPairingState::token($pending)!==($data['pair_token']??null)) {
                $completed=$cache->get(WhatsAppConnectionReconciliation::COMPLETED_KEY);
                if (!$pending && is_array($completed) && $completed['owner']===$owner && $completed['attempt_id']===$data['attempt_id'] && $completed['token']===($data['pair_token']??null)) {
                    $setting=WhatsAppSetting::active();
                    if ($setting->sender_number===$completed['number'] && ($setting->session?:'default')===$completed['session'] && !WhatsAppConnectionReconciliation::disconnectPending($cache)) {
                        $row=$client->pairingState($client->effectiveApiKey($setting),$completed['session']);
                        if (($row['status']??'')==='WORKING' && $client->numberFromSession($row)===$completed['number']) return $this->reply(['state'=>'connected','number'=>$completed['number'],'message'=>'WhatsApp berhasil terhubung.']);
                    }
                }
                return $this->reply(['state'=>'failed','message'=>'Penautan telah berakhir. Coba lagi bila WhatsApp siap.']);
            }
            $setting=WhatsAppSetting::active();
            if (($setting->session?:'default')!==$pending['session'] || $setting->sender_number!==$pending['previous'] || $setting->enabled) return $this->terminal($cache,'Pengaturan koneksi berubah. Coba kembali.');
            try {
                $key=$client->effectiveApiKey($setting);$row=$client->pairingState($key,$pending['session']);
                return $this->advance($client,$setting,$key,$row,$pending,$cache,false,(bool)($data['request_code']??false));
            } catch (\Throwable $e) {$this->technical('status',$e);return $this->reply(['state'=>'waiting','message'=>'Layanan belum merespons. Memeriksa kembali.']);}
        });
    }
    private function terminal($cache,string $message) {$cache->forget(self::KEY);return $this->reply(['state'=>'failed','message'=>$message]);}
    private function advance(WahaClient $client,WhatsAppSetting $setting,string $key,?array $row,array $pending,$cache,bool $explicit,bool $requestCode=false) {
        $state=$row['status']??'MISSING';$session=$pending['session'];$actual=$row?$client->numberFromSession($row):null;$age=time()-$pending['created_at'];
        if (WhatsAppPairingState::cancelled($cache,$pending['owner'],$pending['attempt_id'])) return $this->terminal($cache,'Percobaan dihentikan.');
        if ($age>=WhatsAppPairingState::LIFETIME) return $this->terminal($cache,'Waktu penautan habis. Coba lagi nanti.');
        if ($state==='WORKING') {
            if (!$actual) {if ($age>=60) return $this->terminal($cache,'Nomor akun belum dapat diverifikasi. Jangan ulangi pemindaian. Periksa koneksi atau coba lagi nanti.');return $this->reply(['state'=>'waiting','message'=>'Memverifikasi identitas akun WhatsApp.']);}
            if (!WhatsAppIdentity::matches($pending,$actual)) return $this->terminal($cache,'Akun yang ditautkan bukan nomor yang dimasukkan. Putuskan koneksi sebelum mencoba lagi.');
            if ($setting->sender_number!==$actual) {
                $query=WhatsAppSetting::whereKey($setting->id)->where('session',$session)->where('enabled',false);
                if ($setting->sender_number===null) $query->whereNull('sender_number');else $query->where('sender_number',$setting->sender_number);
                if ($query->update(['sender_number'=>$actual])!==1) return $this->terminal($cache,'Pengaturan koneksi berubah. Coba kembali.');
            }
            $cache->put(WhatsAppConnectionReconciliation::COMPLETED_KEY,['token'=>WhatsAppPairingState::token($pending),'owner'=>$pending['owner'],'attempt_id'=>$pending['attempt_id'],'session'=>$session,'number'=>$actual],120);
            $cache->forget(self::KEY);
            return $this->reply(['state'=>'connected','number'=>$actual,'message'=>'WhatsApp berhasil terhubung.']);
        }
        if (in_array($state,['SCAN_QR_CODE','SCAN_QR'],true)) {
            if ($pending['method']==='code') {
                $remaining=max(0,60-(time()-(int)($pending['code_requested_at']??0)));
                if (!$requestCode && isset($pending['code_requested_at'])) return $this->reply(['state'=>'code_ready','retry_after'=>$remaining,'message'=>'Masukkan kode penautan di WhatsApp.']);
                if ($remaining>0) return $this->reply(['state'=>'code_ready','retry_after'=>$remaining,'message'=>'Tunggu sebelum meminta kode baru.']);
                $cooldown=self::KEY.'-code-'.hash('sha256',$session);
                if (!$cache->add($cooldown,true,60)) return $this->terminal($cache,'Kode baru belum dapat diminta. Tunggu setidaknya satu menit sejak permintaan terakhir.');
                $pending['code_requested_at']=time();WhatsAppPairingState::persist($cache,$pending);
                try {$code=$client->pairingCode($key,$session,$pending['number']);}catch(\Throwable $e){$this->technical('code',$e);return $this->terminal($cache,'Kode tidak dapat dibuat. Jika WhatsApp menolak penautan, coba lagi nanti.');}
                return $this->reply(['state'=>'code','code'=>$code,'retry_after'=>60,'message'=>'Masukkan kode ini di WhatsApp. Jangan bagikan kode kepada orang lain.']);
            }
            $qr=$client->pairingQr($key,$session);
            return $this->reply(['state'=>'qr','qr'=>$qr,'message'=>'Pindai kode QR di menu Perangkat Tertaut. Jika ponsel menolak, pilih Hentikan.']);
        }
        if (in_array($state,['PASSKEY_REQUIRED','PASSKEY_CONFIRMATION_REQUIRED'],true)) return $this->reply(['state'=>'waiting','message'=>'Ikuti petunjuk verifikasi pada ponsel.']);
        $action=match($state){'MISSING'=>'create','STOPPED'=>'start','FAILED'=>$explicit?'restart':null,default=>null};
        if ($action && empty($pending['action'])) {
            if ($action==='restart' && !$cache->add(self::KEY.'-restart-'.hash('sha256',$session),true,60)) return $this->terminal($cache,'Koneksi baru saja dicoba dipulihkan. Coba lagi nanti.');
            $pending['action']=$action;$pending['action_at']=time();WhatsAppPairingState::persist($cache,$pending);
            try {$client->pairingAction($key,$session,$action);}catch(\Throwable $e){$this->technical($action,$e);return $this->terminal($cache,'Koneksi belum dapat disiapkan. Coba lagi nanti.');}
            return $this->reply(['state'=>'waiting','message'=>'Menyiapkan koneksi WhatsApp.']);
        }
        if ($state==='FAILED' && (!isset($pending['action_at']) || time()-$pending['action_at']>=15)) return $this->terminal($cache,'Penautan gagal. Jika WhatsApp menolak penautan di ponsel, jangan ulangi berkali-kali. Coba lagi nanti.');
        if ($age>=60 && !in_array($state,['PASSKEY_REQUIRED','PASSKEY_CONFIRMATION_REQUIRED'],true)) return $this->terminal($cache,'Koneksi tidak siap. Coba lagi nanti.');
        return $this->reply(['state'=>'waiting','message'=>'Menyiapkan koneksi WhatsApp.']);
    }
    public function disconnect(Request $request, WahaClient $client)
    {
        $data=$request->validate(['confirm'=>['accepted'],'operation'=>['sometimes','in:cancel,disconnect'],'expected_number'=>['nullable','string','max:35'],'expected_actual'=>['nullable','string','max:35'],'pair_token'=>['nullable','regex:/^[a-f0-9]{64}$/D']]);
        $cache=Cache::store('file');
        $lock=$cache->lock('simpkl-wa-sender-v654',90);
        if (!$lock->get()) return back()->with('error','Ada permintaan koneksi yang masih diproses. Coba kembali setelah beberapa detik.');
        try {
            $pending=WhatsAppPairingState::read($cache);
            if (($data['operation']??'disconnect')==='cancel') {
                if (!$pending) return redirect()->route('admin.whatsapp',['tab'=>'koneksi'])->with('success','Tidak ada penautan yang sedang berlangsung.');
                if (WhatsAppPairingState::token($pending)!==($data['pair_token']??null)) return back()->with('error','Penautan telah berubah. Muat ulang halaman sebelum membatalkan.');
                $cache->forget(self::KEY);
                return redirect()->route('admin.whatsapp',['tab'=>'koneksi'])->with('success','Proses penautan di SIMPKL dibatalkan. Nomor yang sudah tertaut tidak dilepas.');
            }
            $setting=WhatsAppSetting::active();
            if (($setting->sender_number ?: null)!==($data['expected_number']??null)) return back()->with('error','Nomor pengirim telah berubah. Muat ulang halaman.');
            if ($pending && WhatsAppPairingState::token($pending)!==($data['pair_token']??null)) return back()->with('error','Penautan telah berubah. Muat ulang halaman sebelum memutuskan koneksi.');
            $session=$setting->session ?: 'default';
            $key=$client->effectiveApiKey($setting);
            $row=$client->pairingState($key,$session);
            $actual=$row ? $client->numberFromSession($row) : null;
            $expectedActual=$data['expected_actual']??null;
            if ($actual!==null && $actual!==($expectedActual ?? $setting->sender_number)) return back()->with('error','Nomor yang tertaut telah berubah. Muat ulang halaman untuk memeriksa nomor sebenarnya.');
            if ($actual===null && $expectedActual!==null) return back()->with('error','Identitas koneksi berubah. Periksa status sebelum memutuskan koneksi.');
            \Illuminate\Support\Facades\DB::transaction(function () use ($setting) {
                $setting->enabled=false;
                $setting->saveOrFail();
                \App\Models\WhatsAppDeliveryLog::where('status','menunggu')->update(['status'=>'dilewati','pesan_error'=>'Notifikasi dinonaktifkan admin sebelum pengiriman.']);
            });
            $cache->forget(self::KEY);
            $cache->forget(WhatsAppConnectionReconciliation::COMPLETED_KEY);
            $record=['setting_id'=>$setting->id,'session'=>$session,'saved'=>$setting->sender_number,'actual'=>$actual,'accepted'=>false,'expires_at'=>time()+WhatsAppConnectionReconciliation::DISCONNECT_LIFETIME];
            $cache->put(WhatsAppConnectionReconciliation::DISCONNECT_KEY,$record,WhatsAppConnectionReconciliation::DISCONNECT_LIFETIME);
            if ($row!==null && (!in_array($row['status']??'', ['SCAN_QR_CODE','SCAN_QR'],true) || WhatsAppIdentity::present($row))) {
                try { $client->pairingAction($key,$session,'logout'); $record['accepted']=true; }
                catch (\Throwable $e) { $this->technical('disconnect',$e); }
                $cache->put(WhatsAppConnectionReconciliation::DISCONNECT_KEY,$record,max(1,$record['expires_at']-time()));
            }
            $result=(new WhatsAppConnectionReconciliation($client))->locked($cache,$setting);
            if ($result==='DISCONNECTED') return redirect()->route('admin.whatsapp',['tab'=>'koneksi'])->with('success','Nomor WhatsApp telah diputuskan. Notifikasi otomatis nonaktif.');
            if ($result==='CHANGED') return redirect()->route('admin.whatsapp',['tab'=>'koneksi'])->with('error','Kondisi nomor berubah. Periksa status koneksi sebelum melanjutkan.');
            return redirect()->route('admin.whatsapp',['tab'=>'koneksi'])->with('wa711_status','Permintaan pemutusan diproses. Sistem akan memverifikasi status koneksi secara otomatis. Notifikasi otomatis nonaktif.');
        } catch (\Throwable $e) {
            $this->technical('disconnect_verify',$e);
            return back()->with('error','Status pemutusan belum dapat diperiksa. Sistem akan memverifikasi kembali jika permintaan sudah tercatat.');
        } finally { $lock->release(); }
    }
}

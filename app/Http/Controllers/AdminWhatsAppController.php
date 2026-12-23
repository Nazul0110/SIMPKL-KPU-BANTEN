<?php
namespace App\Http\Controllers;

use App\Models\PengajuanMagang;
use App\Models\WhatsAppDeliveryLog;
use App\Models\WhatsAppLog;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppNotificationRule;
use App\Services\WhatsAppNotificationCatalog;
use Illuminate\Support\Facades\DB;
use App\Services\WahaClient;
use App\Services\WhatsAppPairingState;
use App\Services\WhatsAppConnectionReconciliation;
use Illuminate\Support\Facades\Cache;
use App\Services\WahaNotifications;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminWhatsAppController extends Controller
{
    public function index(WahaClient $client)
    {
        if (request()->query('riwayat') === 'arsip') {
            return redirect()->route('admin.aktivitas', ['tab'=>'whatsapp', 'arsip'=>'arsip']);
        }
        $setting = WhatsAppSetting::active();
        $pending=WhatsAppPairingState::read();
        $disconnectPending=WhatsAppConnectionReconciliation::disconnectPending(Cache::store('file'))!==null;
        $pendingNumber=$pending && ($pending['session']??null)===($setting->session ?: 'default') ? ($pending['number']??null) : null;
        $connected=false;
        $gateway='CHECKING';
        $notice='Memeriksa koneksi WhatsApp secara otomatis...';
        $reconciliationResult='IDLE';
        $senders=[];
        $selected=null;
        $profileName=null;
        $profilePicture=null;

        return view('admin.whatsapp', [
            'setting' => $setting,
            'senders' => $senders,
            'connected' => $connected,
            'pendingNumber' => $pendingNumber,
            'pairToken' => WhatsAppPairingState::token($pending),
            'actualNumber' => $selected['number'] ?? null,
            'profileName' => $profileName ?: ($connected ? ($setting->display_name ?: 'WhatsApp SIMPKL') : 'WhatsApp'),
            'disconnectPending' => $disconnectPending,
            'reconciliationResult' => $reconciliationResult,
            'profilePicture' => $profilePicture,
            'contactEnabled' => \App\Services\WahaProfileOptions::cardEnabled($setting),
            'notice' => $notice,
            'gateway' => $gateway,
            'scheduler' => $this->schedulerStatus(),
            'templates' => WhatsAppSetting::templates(),
            'catalogGroups' => WhatsAppNotificationCatalog::groups(),
            'rules' => WhatsAppNotificationRule::query()->get()->keyBy('type'),
            'legacyTypes' => WhatsAppNotificationCatalog::legacyTypes(),
            'timeTypes' => WhatsAppNotificationCatalog::timeTypes(),
        ]);
    }

    private function history(WhatsAppSetting $setting, bool $archive, ?array $keys = null): array
    {
        $historyCutoff = \App\Services\ActivityWeek::currentCutoff();
        $historyArchived = $archive;
        $historyQuery = function ($query) use ($historyCutoff, $historyArchived, $keys) {
            if ($keys === null) \App\Services\ActivityWeek::partition($query, $historyArchived, $historyCutoff);
            return $query;
        };
        $deliveryQuery = $historyQuery(WhatsAppDeliveryLog::with('pengajuan')->where('status','!=',\App\Services\ActivityArchiveCleanup::KEY_ONLY));
        $legacyQuery = $historyQuery(WhatsAppLog::with('pengajuan'));
        if ($keys !== null) {
            $deliveryQuery->whereIn('id', array_values(array_map(fn ($key) => substr($key, 9), array_filter($keys, fn ($key) => str_starts_with($key, 'delivery-')))));
            $legacyQuery->whereIn('id', array_values(array_map(fn ($key) => substr($key, 7), array_filter($keys, fn ($key) => str_starts_with($key, 'legacy-')))));
        }
        $recentDelivery = $deliveryQuery->latest()->limit(40)->get();
        $recentLegacy = $legacyQuery->latest()->limit(40)->get();
        $historyRecords = $recentDelivery->concat($recentLegacy)
            ->sortByDesc(fn ($entry) => $entry->created_at?->format('Y-m-d H:i:s.u') ?? '')
            ->take(40)->values();

        return [$historyRecords,$historyCutoff,$historyArchived];
    }

    public static function publicDeliveryReason(string $status, string $reason): string
    {
        if ($reason==='') return '';
        if ($status==='dilewati') return str_contains(mb_strtolower($reason),'dinonaktifkan')?'Notifikasi dinonaktifkan sebelum pengiriman.':'Pesan tidak dikirim karena ketentuan pengiriman tidak terpenuhi.';
        return $status==='gagal'?'Pengiriman belum berhasil. Hubungi pengelola sistem jika kendala berlanjut.':'';
    }

    public function receiptStatus(Request $request)
    {
        $request->validate(['keys' => 'sometimes|array|max:20', 'keys.*' => ['required','string','regex:/^(delivery|legacy)-[1-9][0-9]{0,18}$/D','distinct']]);
        $archive=$request->boolean('archive');
        $keys=$request->has('keys') ? $request->input('keys') : null;
        [$rows]=$this->history(WhatsAppSetting::active(),$archive,$keys);
        $legacy=[]; $delivery=[];
        foreach ($rows as $row) {
            if ($row instanceof WhatsAppDeliveryLog) $delivery[]=(string)$row->id;
            else $legacy[]=(string)$row->id;
        }
        if ($legacy || $delivery) {
            try {
                \Illuminate\Support\Facades\Artisan::call('simpkl:wa-receipts',['--live'=>true,'--legacy'=>$legacy,'--delivery'=>$delivery]);
            } catch (\Throwable $e) {
                /* Keep last confirmed status when WAHA or the cache is temporarily unavailable. */
            }
            [$rows]=$this->history(WhatsAppSetting::active(),$archive,$keys);
        }
        $statuses=[];
        foreach ($rows as $row) {
            $key=($row instanceof WhatsAppDeliveryLog ? 'delivery-' : 'legacy-').$row->id;
            [$label,$class,$icon]=\App\Services\WahaReceipt::display((string)$row->status,$row->waha_ack===null ? null : (int)$row->waha_ack);
            $statuses[$key]=['label'=>$label,'class'=>$class,'icon'=>$icon,'reason'=>in_array($row->status,['gagal','dilewati'],true)?self::publicDeliveryReason((string)$row->status, (string)$row->pesan_error):''];
        }
        return response()->json(['statuses'=>(object)$statuses])->header('Cache-Control','no-store, private');
    }

    public function archiveHistory()
    {
        return redirect()->route('admin.aktivitas', ['tab'=>'whatsapp', 'arsip'=>'arsip']);
    }

    public function clearArchive()
    {
        return redirect()->route('admin.aktivitas', ['tab'=>'whatsapp', 'arsip'=>'arsip'])
            ->with('error', 'Arsip aktivitas tetap disimpan sesuai kebijakan retensi instansi.');
    }

    public function connectionStatus(\App\Services\WahaRecovery $recovery, WhatsAppConnectionReconciliation $reconciliation)
    {
        if (request()->query('profile')==='1') return $this->connectionProfile(app(WahaClient::class),$recovery);
        $result=request()->query('probe')==='1' ? 'PROBE' : $reconciliation->reconcile();
        $setting=WhatsAppSetting::active();
        $state=$recovery->state($setting);
        $latest=WhatsAppSetting::active();
        if ($latest->id!==$setting->id || $latest->session!==$setting->session || $latest->sender_number!==$setting->sender_number) {
            $state=['state'=>'OFFLINE','connected'=>false,'gateway'=>'CHECKING'];
        }
        $setting=$latest;
        $pending=WhatsAppPairingState::read();
        $disconnect=WhatsAppConnectionReconciliation::disconnectPending(Cache::store('file'));
        if ($pending) { $state['state']='PAIRING'; $state['connected']=false; }
        if ($disconnect) { $state['state']='DISCONNECTING'; $state['connected']=false; }
        $state['reconciliation']=$result;
        $state['disconnect_pending']=$disconnect!==null;
        $state['pending_number']=$pending['number']??null;
        $state['display_name']=$setting->display_name ?: 'WhatsApp SIMPKL';
        $state['profile_name']=null;$state['profile_picture']=null;
        return response()->json($state + ['scheduler'=>$this->schedulerStatus(),'pair_token'=>WhatsAppPairingState::token($pending),'saved_number'=>$setting->sender_number,'enabled'=>$setting->enabled])->header('Cache-Control','no-store, private');
    }

    public function connectionProfile(WahaClient $client, \App\Services\WahaRecovery $recovery)
    {
        $setting=WhatsAppSetting::active();
        $state=$recovery->state($setting);
        $name=null;$picture=null;
        if ($state['connected'] && !WhatsAppPairingState::read() && !WhatsAppConnectionReconciliation::disconnectPending(Cache::store('file'))) {
            try {
                $profile=$client->profile($client->effectiveApiKey($setting),$setting->session ?: 'default');
                $name=is_string($profile['name']??null)?trim($profile['name']):null;
                if ($name!==null && !preg_match('/[\p{L}\p{N}\p{S}]/u',$name)) $name=null;
                $url=$profile['picture']??null;
                if (is_string($url) && strlen($url)<2048 && filter_var($url,FILTER_VALIDATE_URL) && parse_url($url,PHP_URL_SCHEME)==='https') {
                    $host=strtolower((string)parse_url($url,PHP_URL_HOST));
                    if ($host==='whatsapp.net'||str_ends_with($host,'.whatsapp.net')) $picture=$url;
                }
            } catch (\Throwable $e) {}
        }
        $latest=WhatsAppSetting::active();
        if ($latest->sender_number!==$setting->sender_number || $latest->session!==$setting->session || WhatsAppPairingState::read() || WhatsAppConnectionReconciliation::disconnectPending(Cache::store('file'))) {$name=null;$picture=null;}
        return response()->json(['number'=>$setting->sender_number,'profile_name'=>$name,'profile_picture'=>$picture])->header('Cache-Control','no-store, private');
    }

    private function schedulerStatus(): string
    {
        $last=\Illuminate\Support\Facades\Cache::store('file')->get('simpkl-wa-scheduler-heartbeat-v6523');
        if (!is_int($last)) return 'UNKNOWN';
        $age=time()-$last;
        return $age>=0 && $age<=180 ? 'ACTIVE' : 'STALE';
    }

    public function check(WahaClient $client)
    {
        $setting = WhatsAppSetting::active();
        try {
            $sender = $client->senderForSession($client->effectiveApiKey($setting), $setting->session);
            if ($sender['number'] !== $setting->sender_number) {
                return back()->with('error', 'Koneksi memerlukan verifikasi. Periksa akun yang tertaut.');
            }
            return back()->with('success', 'WhatsApp terhubung dan siap digunakan.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Nomor WhatsApp belum terhubung.');
        }
    }

    public function save(Request $request, WahaClient $client)
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'min:3', 'max:90'],
            'sender_session' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_\-]{1,80}$/D'],
            'enabled' => ['nullable', 'in:1'],
            'send_contact_card' => ['nullable','in:1'],
            'template_pengajuan' => ['required', 'string', 'max:2000'],
            'template_diterima' => ['required', 'string', 'max:2000'],
            'template_ditolak' => ['required', 'string', 'max:2000'],
            'template_revisi' => ['required', 'string', 'max:2000'],
            'template_terlambat' => ['required', 'string', 'max:2000'],
            ...$this->notificationValidationRules(),
        ]);
        $cache=\Illuminate\Support\Facades\Cache::store('file');
        $lock=$cache->lock('simpkl-wa-sender-v654',90);
        if (!$lock->get()) return back()->with('error','Koneksi sedang diproses. Coba kembali.');
        try {
        if ((WhatsAppPairingState::read($cache) || WhatsAppConnectionReconciliation::disconnectPending($cache)) && $request->boolean('enabled')) return back()->with('error','Selesaikan penautan nomor sebelum mengaktifkan notifikasi otomatis.');
        $setting = WhatsAppSetting::active();
        $newSession = $setting->session;
        $enabled = $request->boolean('enabled');
        $sender = null;
        if ($enabled && !$setting->enabled) {
            try {
                $sender = $client->senderForSession($client->effectiveApiKey($setting), $newSession)['number'];
                if (!$setting->sender_number || $sender!==$setting->sender_number) throw new \RuntimeException('Nomor belum diverifikasi.');
            } catch (\Throwable $e) {
                throw ValidationException::withMessages(['sender_session'=>'Hubungkan nomor WhatsApp sebelum mengaktifkan notifikasi.']);
            }
        }
        foreach (WhatsAppNotificationCatalog::defaults() as $type=>$unused) {
            $field=in_array($type,WhatsAppNotificationCatalog::legacyTypes(),true)?'template_'.$type:'message_'.$type;
            if (preg_match('/\{\{\s*kode\s*\}\}/i',$data[$field])) throw ValidationException::withMessages([$field=>'Kode pengajuan tidak digunakan dalam notifikasi.']);
        }
        /* Portal address is managed separately by the server operator. */
        $setting->display_name = trim($data['display_name']);
        $setting->enabled = $enabled;
        $setting->session = $newSession;
        /* Existing sender is preserved when saving templates while Docker is offline. */
        /* Switching sender or enabling automation always verifies the real WAHA account. */
        if ($sender !== null) $setting->sender_number = $sender;
        foreach (array_keys(WhatsAppSetting::templates()) as $type) {
            $setting->{'template_'.$type} = trim($data['template_'.$type]);
        }
        DB::transaction(function() use ($setting,$data,$request) {
            $setting->save();
            \App\Services\WahaProfileOptions::saveCard($setting,$request->boolean('send_contact_card'));
            if (!$setting->enabled) {
                WhatsAppDeliveryLog::where('status','menunggu')->update([
                    'status'=>'dilewati','pesan_error'=>'Notifikasi dinonaktifkan admin sebelum pengiriman.',
                ]);
            }
            foreach (WhatsAppNotificationCatalog::defaults() as $type=>$default) {
                $oldType=in_array($type, WhatsAppNotificationCatalog::legacyTypes(),true);
                $message=trim((string)($oldType ? $data['template_'.$type] : $data['message_'.$type]));
                WhatsAppNotificationRule::updateOrCreate(['type'=>$type],[
                    'enabled'=>$request->boolean('rule_enabled_'.$type),
                    'message'=>$message,
                    'send_time'=>isset(WhatsAppNotificationCatalog::timeTypes()[$type])
                        ? $data['send_time_'.$type] : null,
                ]);
            }
        });
        return back()->with('success', 'Pengaturan dan pesan otomatis berhasil disimpan.');
        } finally { $lock->release(); }
    }

    private function notificationValidationRules(): array
    {
        $rules=[];
        foreach (WhatsAppNotificationCatalog::defaults() as $type=>$unused) {
            $rules['rule_enabled_'.$type]=['nullable','in:1'];
            if (!in_array($type, WhatsAppNotificationCatalog::legacyTypes(), true)) {
                $rules['message_'.$type]=['required','string','max:2000'];
            }
            if (isset(WhatsAppNotificationCatalog::timeTypes()[$type])) {
                $rules['send_time_'.$type]=['required','date_format:H:i'];
            }
        }
        return $rules;
    }

    private function recipientProof(PengajuanMagang $participant, string $number): string
    {
        return hash_hmac('sha256', 'manual|'.$participant->getKey().'|'.$number.'|'.$participant->nis_nim, config('app.key'));
    }

    public function recipients(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable','string','max:100'],
            'jenis' => ['nullable','in:Magang,PKL'],
            'status' => ['nullable','in:berlangsung,selesai,belum_mulai,menunggu,revisi,ditolak'],
            'page' => ['sometimes','integer','min:1','max:1000000'],
        ]);
        $today = now('Asia/Jakarta')->toDateString();
        $query = PengajuanMagang::query()->whereNotNull('consent_at')
            ->whereNotNull('whatsapp')->where('whatsapp', '<>', '');
        if (!empty($data['jenis'])) $query->where('jenis', $data['jenis']);
        $status = $data['status'] ?? '';
        if (in_array($status, ['berlangsung', 'selesai', 'belum_mulai'], true)) {
            $query->where('status', 'diterima');
            if ($status === 'berlangsung') $query->where('tanggal_mulai','<=',$today)->where('tanggal_selesai','>=',$today);
            if ($status === 'selesai') $query->where('tanggal_selesai','<',$today);
            if ($status === 'belum_mulai') $query->where('tanggal_mulai','>',$today);
        } elseif ($status !== '') {
            $query->where('status', $status);
        }
        $keyword = trim((string) ($data['q'] ?? ''));
        if ($keyword !== '') {
            $pattern = '%'.strtr(mb_strtolower($keyword), ['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw("LOWER(nama) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(nis_nim) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(instansi_pendidikan) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }
        $pages = $query->orderBy('nama')->orderBy('id')->paginate(6,
            ['id','nama','jenis','nis_nim','instansi_pendidikan','whatsapp','status','tanggal_mulai','tanggal_selesai'],
            'page', (int) ($data['page'] ?? 1));
        $rows = $pages->getCollection()->map(function ($participant) use ($today) {
            $number = \App\Support\IndonesianPhone::normalize($participant->whatsapp);
            $status = match ($participant->status) {
                'diterima' => $participant->tanggal_mulai?->toDateString() > $today ? 'Belum mulai'
                    : ($participant->tanggal_selesai?->toDateString() < $today ? 'Selesai' : 'Berlangsung'),
                'menunggu' => 'Menunggu verifikasi',
                'revisi' => 'Perlu revisi',
                'ditolak' => 'Ditolak',
                default => 'Belum diketahui',
            };
            return [
                'id' => (string) $participant->id,
                'nama' => (string) $participant->nama,
                'nomorInduk' => (string) $participant->nis_nim,
                'instansi' => (string) $participant->instansi_pendidikan,
                'jenis' => (string) $participant->jenis,
                'status' => $status,
                'tujuan' => $number ? '+62 •••• •••• '.substr($number, -4) : 'Nomor tidak valid',
                'proof' => $number ? $this->recipientProof($participant, $number) : null,
            ];
        });
        return response()->json(['items'=>$rows,'total'=>$pages->total(),'page'=>$pages->currentPage(),
            'pages'=>$pages->lastPage(),'from'=>$pages->firstItem(),'to'=>$pages->lastItem()])
            ->header('Cache-Control','private, no-store');
    }

    public function sendManual(Request $request, WahaNotifications $wa)
    {
        $data = $request->validate([
            'pengajuan_id' => ['required', 'integer', 'exists:pengajuan_magang,id'],
            'recipient_proof' => ['required','string','size:64'],
            'pesan' => ['required', 'string', 'min:3', 'max:1000'],
            'konfirmasi' => ['accepted'],
        ]);
        $pengajuan = PengajuanMagang::findOrFail($data['pengajuan_id']);
        if (!$pengajuan->consent_at) return redirect()->route('admin.whatsapp', ['tab'=>'manual'])->with('error', 'Penerima belum menyetujui notifikasi WhatsApp.');
        $number = \App\Support\IndonesianPhone::normalize($pengajuan->whatsapp);
        if (!$number || !hash_equals($this->recipientProof($pengajuan, $number), $data['recipient_proof'])) {
            return redirect()->route('admin.whatsapp', ['tab'=>'manual'])->withInput($request->only('pesan'))
                ->with('error', 'Data penerima berubah. Periksa dan pilih kembali penerima sebelum mengirim.');
        }
        try { $log = $wa->manual($pengajuan, trim($data['pesan'])); }
        catch (\Throwable $e) { return redirect()->route('admin.whatsapp', ['tab'=>'manual'])->with('error', 'Pesan gagal dikirim. Silakan periksa status layanan WhatsApp.'); }
        return redirect()->route('admin.whatsapp', ['tab'=>'manual'])->with($log->status === 'terkirim_ke_api' ? 'success' : 'error',
            $log->status === 'terkirim_ke_api'
                ? 'Pesan diterima layanan pengiriman. Status penerimaan akan diperbarui secara otomatis.'
                : 'Pengiriman gagal. Periksa koneksi dan riwayat pesan.');
    }
}

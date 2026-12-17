<?php
namespace App\Services;

use App\Models\WhatsAppSetting;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class WahaClient
{
    public function base(): string
    {
        $url = rtrim((string) config('simpkl.wa_pulang.url', 'http://127.0.0.1:3000'), '/');
        if (!in_array($url, ['http://127.0.0.1:3000', 'http://localhost:3000'], true)) {
            throw new RuntimeException('Alamat layanan WhatsApp harus menggunakan loopback server.');
        }
        return $url;
    }

    /**
     * Key is read only on the server. The file is outside the public Laravel folder,
     * and never returned to a view, browser or log. Legacy encrypted DB key remains fallback.
     */
    public function effectiveApiKey(WhatsAppSetting $settings): string
    {
        $configured = trim((string) config('simpkl.wa_pulang.api_key', ''));
        if (app()->environment('production')) {
            return strlen($configured) >= 16 && strlen($configured) <= 512 && !str_starts_with($configured, 'sha512:') ? $configured : '';
        }
        $configPath = (string) config('simpkl.waha_env_path', 'C:\\SIMPKL-WAHA\\.env');
        if (is_file($configPath) && is_readable($configPath)) {
            $lines = @file($configPath, FILE_IGNORE_NEW_LINES);
            if (is_array($lines)) {
                foreach (['WAHA_API_KEY_PLAIN', 'WAHA_API_KEY'] as $wanted) {
                    foreach ($lines as $line) {
                        if (!preg_match('/^\s*'.preg_quote($wanted, '/').'\s*=\s*(.*?)\s*$/', $line, $m)) continue;
                        $raw = trim($m[1]);
                        if (strlen($raw) >= 2 && (($raw[0] === '"' && substr($raw, -1) === '"') || ($raw[0] === "'" && substr($raw, -1) === "'"))) {
                            $raw = substr($raw, 1, -1);
                        }
                        if (strlen($raw) >= 16 && strlen($raw) <= 512 && !str_starts_with($raw, 'sha512:')) return $raw;
                    }
                }
            }
        }
        if (strlen($configured) >= 16 && strlen($configured) <= 512 && !str_starts_with($configured, 'sha512:')) return $configured;
        return (string) ($settings->api_key_encrypted ?? '');
    }

    private function request(string $apiKey): \Illuminate\Http\Client\PendingRequest
    {
        if ($apiKey === '') throw new RuntimeException('Bot WhatsApp belum dikonfigurasi di server.');
        return Http::withHeaders(['X-Api-Key' => $apiKey])->withOptions(['allow_redirects'=>false])->acceptJson()->timeout(7)->connectTimeout(3);
    }
    public function sessions(string $key): array
    {
        $response = $this->request($key)->get($this->base().'/api/sessions', ['all' => 'true']);
        if (in_array($response->status(), [401,403], true)) throw new RuntimeException('WAHA_AUTH');
        if (!$response->successful()) throw new RuntimeException('Server WAHA tidak tersedia.');
        $data = $response->json();
        if (!is_array($data) || !array_is_list($data)) throw new RuntimeException('Respons WAHA tidak valid.');
        foreach ($data as &$row) {
            if (!is_array($row) || ($row['status']??'')!=='WORKING' || $this->numberFromSession($row)!==null || !is_string($row['name']??null)) continue;
            try {
                $me=$this->request($key)->get($this->base().'/api/sessions/'.rawurlencode($row['name']).'/me');
                if ($me->successful() && is_array($me->json())) {
                    $fresh=$me->json();
                    $old=is_array($row['me']??null)?$row['me']:[];
                    $ids=static fn(array $me)=>array_values(array_filter([$me['id']??null,$me['lid']??null,$me['jid']??null],fn($v)=>is_string($v)&&$v!==''));
                    $same=(bool)array_intersect($ids($old),$ids($fresh));
                    if ($same || !WhatsAppIdentity::present($row)) $row['me']=array_replace($old,$fresh);
                }
            } catch (\Throwable $e) {}
        }
        unset($row);
        return $data;
    }
    public function numberFromSession(array $row): ?string
    {
        return WhatsAppIdentity::number(is_array($row['me']??null)?$row['me']:[]);
    }
    public function senderForSession(string $key, string $session): array
    {
        $matches = array_values(array_filter($this->sessions($key), fn ($r) =>
            is_array($r) && ($r['name'] ?? '') === $session));
        $row = $matches[0] ?? null;
        if (!$row || ($row['status'] ?? '') !== 'WORKING') throw new RuntimeException('Sesi WhatsApp belum terhubung.');
        $number = $this->numberFromSession($row);
        if ($number === null) throw new RuntimeException('Nomor WhatsApp belum tersedia.');
        return ['number' => $number, 'session' => $session];
    }
    public function pairingState(string $key, string $session): ?array
    {
        foreach ($this->sessions($key) as $row) {
            if (is_array($row) && ($row['name'] ?? null) === $session) return $row;
        }
        return null;
    }
    public function pairingAction(string $key, string $session, string $action): void
    {
        if (!in_array($action, ['create','start','logout','restart'], true)) throw new RuntimeException('Aksi tidak valid.');
        $request = $this->request($key)->timeout(20);
        $response = $action === 'create'
            ? $request->post($this->base().'/api/sessions', ['name'=>$session, 'start'=>true])
            : $request->withBody('{}', 'application/json')->post($this->base().'/api/sessions/'.rawurlencode($session).'/'.$action);
        if (!$response->successful()) throw new RuntimeException('Koneksi WhatsApp belum dapat diubah.');
    }
    public function pairingQr(string $key, string $session): ?string
    {
        $response = $this->request($key)->get($this->base().'/api/'.rawurlencode($session).'/auth/qr', ['format'=>'image']);
        if (!$response->successful()) return null;
        $data = $response->json();
        $encoded = is_array($data) ? ($data['data'] ?? null) : null;
        if (is_string($encoded) && strlen($encoded) <= 1000000) {
            $bytes = base64_decode($encoded, true);
        } else {
            $bytes = $response->body();
        }
        if (!is_string($bytes) || strlen($bytes)>750000 || !str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) return null;
        return 'data:image/png;base64,'.base64_encode($bytes);
    }
    public function pairingCode(string $key,string $session,string $number): string
    {
        if (!preg_match('/^[1-9][0-9]{7,14}$/D',$number)) throw new RuntimeException('Nomor WhatsApp tidak valid.');
        $response=$this->request($key)->timeout(20)->post($this->base().'/api/'.rawurlencode($session).'/auth/request-code',['phoneNumber'=>$number]);
        if (!$response->successful()) throw new RuntimeException('PAIR_CODE_HTTP_'.$response->status());
        $code=$response->json('code');
        if (!is_string($code) || !preg_match('/^[A-Z0-9]{4}-?[A-Z0-9]{4}$/Di',$code)) throw new RuntimeException('PAIR_CODE_FORMAT');
        return strtoupper(substr(str_replace('-','',$code),0,4).'-'.substr(str_replace('-','',$code),4,4));
    }
    public function profile(string $key,string $session): array
    {
        $response=$this->request($key)->get($this->base().'/api/'.rawurlencode($session).'/profile');
        if (!$response->successful() || !is_array($response->json())) throw new RuntimeException('Profil belum tersedia.');
        return $response->json();
    }
    public function updateProfileName(string $key,string $session,string $name): void
    {
        $response=$this->request($key)->timeout(15)->put($this->base().'/api/'.rawurlencode($session).'/profile/name',['name'=>$name]);
        if (!$response->successful() || $response->json('success')!==true) throw new RuntimeException('Nama profil belum berhasil diperbarui.');
    }
    public function updateProfilePicture(string $key,string $session,string $mime,string $bytes): void
    {
        if (!in_array($mime,['image/jpeg','image/png'],true) || strlen($bytes)>2097152) throw new RuntimeException('Foto tidak valid.');
        $response=$this->request($key)->timeout(20)->put($this->base().'/api/'.rawurlencode($session).'/profile/picture',[
            'file'=>['mimetype'=>$mime,'data'=>base64_encode($bytes)],
        ]);
        if (!$response->successful() || $response->json('success')!==true) throw new RuntimeException('Foto profil belum berhasil diperbarui.');
    }
    public function sendContactConfigured(WhatsAppSetting $settings,string $number): Response
    {
        return \Illuminate\Support\Facades\Cache::store('file')->lock('simpkl-wa-sender-v654',90)->block(5,function() use($settings,$number) {
            if (WhatsAppPairingState::read()) throw new WahaNotReady('Penautan sedang berlangsung.');
            $fresh=WhatsAppSetting::active();
            if (!$fresh->enabled || !WahaProfileOptions::cardEnabled($fresh) || $fresh->session!==$settings->session || $fresh->sender_number!==$settings->sender_number) throw new RuntimeException('Pengaturan kartu kontak berubah.');
            $key=$this->effectiveApiKey($fresh);
            $sender=$this->senderForSession($key,$fresh->session);
            if ($sender['number']!==$fresh->sender_number) throw new RuntimeException('Nomor pengirim berubah.');
            return $this->request($key)->post($this->base().'/api/sendContactVcard',[
                'session'=>$fresh->session,'chatId'=>$number.'@c.us','contacts'=>[[
                    'fullName'=>trim((string)$fresh->display_name) ?: 'SIMPKL KPU Provinsi Banten',
                    'phoneNumber'=>'+'.$sender['number'],'whatsappId'=>$sender['number'],
                ]],
            ]);
        });
    }
    public function send(string $key, string $session, string $number, string $message): Response
    {
        return $this->request($key)->post($this->base().'/api/sendText', [
            'session' => $session, 'chatId' => $number.'@c.us', 'text' => $message,
        ]);
    }
    public function receipt(string $key, string $session, string $messageId): ?int
    {
        $messageId=WahaReceipt::id($messageId);
        if (!$messageId) return null;
        preg_match('/^true_([^_]+)_/', $messageId, $m);
        $response=$this->request($key)->timeout(4)->connectTimeout(2)->get(
            $this->base().'/api/'.rawurlencode($session).'/chats/'.rawurlencode($m[1]).'/messages/'.rawurlencode($messageId),
            ['downloadMedia'=>'false']);
        if (!$response->successful()) return null;
        $data=$response->json();
        if (!is_array($data) || WahaReceipt::messageId($data)!==$messageId || ($data['fromMe'] ?? true)===false) return null;
        return WahaReceipt::ack($data);
    }
    public function sendConfigured(WhatsAppSetting $settings, string $number, string $message): Response
    {
        return \Illuminate\Support\Facades\Cache::store('file')->lock('simpkl-wa-sender-v654', 90)->block(5, function () use ($settings, $number, $message) {
            if (WhatsAppPairingState::read()) throw new WahaNotReady('Penautan sedang berlangsung.');
            $fresh = WhatsAppSetting::active();
            if ($fresh->session !== $settings->session || $fresh->sender_number !== $settings->sender_number) {
                throw new RuntimeException('Nomor pengirim berubah.');
            }
            $key = $this->effectiveApiKey($fresh);
            try { $sender = $this->senderForSession($key, $fresh->session); }
            catch (\Throwable $e) { throw new WahaNotReady('Koneksi belum siap; pesan belum dikirim.',0,$e); }
            if (!$fresh->sender_number || $fresh->sender_number !== $sender['number']) {
                throw new RuntimeException('Nomor pengirim berbeda dari WhatsApp tertaut. Periksa pengaturan admin.');
            }
            return $this->send($key, $fresh->session, $number, $message);
        });
    }
}

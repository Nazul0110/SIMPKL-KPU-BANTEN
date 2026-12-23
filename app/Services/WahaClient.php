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
        $raw = config('simpkl.wa_pulang.url');
        if (!is_string($raw)) throw new RuntimeException('WAHA_URL');
        $url = trim($raw);
        if (!preg_match('~\A(https?)://([a-z0-9.-]+)(?::([1-9][0-9]{0,4}))?/?\z~iD', $url, $parts)) {
            throw new RuntimeException('WAHA_URL');
        }
        $scheme = strtolower($parts[1]);
        $host = strtolower($parts[2]);
        $port = $parts[3] ?? '';
        if ($port !== '' && (int) $port > 65535) throw new RuntimeException('WAHA_URL');
        $local = in_array($host, ['127.0.0.1', 'localhost'], true);
        if (!$local && $scheme !== 'https') throw new RuntimeException('WAHA_HTTPS');
        if (!$local && (!str_contains($host, '.') || str_ends_with($host, '.') ||
            !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) ||
            (preg_match('/^[0-9.]+$/D', $host) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)))) {
            throw new RuntimeException('WAHA_URL');
        }
        return $scheme.'://'.$host.($port !== '' ? ':'.$port : '');
    }

    public function configuredSession(WhatsAppSetting $settings): string
    {
        $stored = (string) ($settings->session ?: 'default');
        $session = config('simpkl.wa_pulang.session', $stored);
        if (!is_string($session) || !preg_match('/^[A-Za-z0-9_-]{1,80}$/D', $session)) {
            throw new RuntimeException('WAHA_SESSION');
        }
        if ($session !== $stored) throw new RuntimeException('WAHA_SESSION_CONFLICT');
        return $session;
    }

    private function usableKey(#[\SensitiveParameter] mixed $value): string
    {
        if ($value === null || $value === '') return '';
        if (!is_string($value) || !preg_match('/^[\x21-\x7E]{1,512}$/D', $value)) {
            throw new RuntimeException('WAHA_KEY_FORMAT');
        }
        if (str_starts_with(strtolower($value), 'sha512:')) throw new RuntimeException('WAHA_KEY_HASH');
        return $value;
    }

    public function credentials(WhatsAppSetting $settings): array
    {
        $url = $this->base();
        $this->configuredSession($settings);
        $key = $this->usableKey(config('simpkl.wa_pulang.api_key', ''));
        if ($key !== '') return [$key, 'LARAVEL'];
        if (config('app.env') !== 'local' || !in_array($url, ['http://127.0.0.1:3000', 'http://localhost:3000'], true)) {
            return ['', 'NONE'];
        }
        $path = (string) config('simpkl.waha_env_path', 'C:\\SIMPKL-WAHA\\.env');
        if ($path !== '' && !str_contains($path, '://') && !str_starts_with($path, '\\\\') && !str_starts_with($path, '//') && is_file($path) && is_readable($path)) {
            try {
                $values = \Dotenv\Dotenv::parse((string) @file_get_contents($path, false, null, 0, 131072));
            } catch (\Throwable) {
                throw new RuntimeException('WAHA_LOCAL_ENV');
            }
            $key = $this->usableKey(($values['WAHA_API_KEY_PLAIN'] ?? '') ?: ($values['WAHA_API_KEY'] ?? ''));
            if ($key !== '') return [$key, 'LOCAL'];
        }
        try {
            $stored = $settings->api_key_encrypted ?? '';
        } catch (\Throwable) {
            throw new RuntimeException('WAHA_KEY_FORMAT');
        }
        $key = $this->usableKey($stored);
        return [$key, $key === '' ? 'NONE' : 'DATABASE'];
    }

    public function effectiveApiKey(WhatsAppSetting $settings): string
    {
        return $this->credentials($settings)[0];
    }

    private function request(#[\SensitiveParameter] string $apiKey): \Illuminate\Http\Client\PendingRequest
    {
        if ($this->usableKey($apiKey) === '') throw new RuntimeException('WAHA_KEY_MISSING');
        return Http::withHeaders(['X-Api-Key' => $apiKey])
            ->withOptions(['allow_redirects'=>false, 'verify'=>true])
            ->acceptJson()->timeout(7)->connectTimeout(3);
    }

    public function sessions(#[\SensitiveParameter] string $key): array
    {
        $response = $this->request($key)->get($this->base().'/api/sessions', ['all' => 'true']);
        $code = $response->status();
        if (in_array($code, [401,403], true)) throw new RuntimeException('WAHA_AUTH');
        if ($code >= 300 && $code < 400) throw new RuntimeException('WAHA_REDIRECT');
        if ($code === 404) throw new RuntimeException('WAHA_ENDPOINT');
        if ($code === 429) throw new RuntimeException('WAHA_LIMIT');
        if ($code >= 500) throw new RuntimeException('WAHA_SERVER');
        if (!$response->successful()) throw new RuntimeException('WAHA_RESPONSE');
        $data = $response->json();
        if (!is_array($data) || !array_is_list($data) || !str_starts_with(ltrim($response->body()), '[')) {
            throw new RuntimeException('WAHA_RESPONSE');
        }
        $seen = [];
        foreach ($data as $item) {
            if (!is_array($item) || !is_string($item['name'] ?? null) || $item['name'] === '' ||
                !is_string($item['status'] ?? null) || $item['status'] === '' || isset($seen[$item['name']])) {
                throw new RuntimeException('WAHA_RESPONSE');
            }
            $seen[$item['name']] = true;
        }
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

<?php
namespace App\Services;

/** Only actual WAHA acknowledgements; never infer delivery from HTTP success. */
final class WahaReceipt
{
    public static function id(mixed $id): ?string
    {
        if (is_array($id)) {
            if (isset($id['_serialized'])) return self::id($id['_serialized']);
            if (($id['fromMe'] ?? null) !== true) return null;
            $jid=$id['remoteJid'] ?? null;
            $raw=$id['id'] ?? null;
            if (!is_string($jid) || !is_string($raw)) return null;
            return self::id('true_'.$jid.'_'.$raw);
        }
        if (!is_string($id) || strlen($id)>250) return null;
        if (!preg_match('/^true_([0-9]+)@(?:c\.us|s\.whatsapp\.net|lid)_[A-Za-z0-9-]+$/D',$id)) return null;
        return str_replace('@s.whatsapp.net_', '@c.us_', $id);
    }
    public static function messageId(array $data): ?string
    {
        $nested=is_array($data['message'] ?? null) ? $data['message'] : [];
        foreach ([$data,$nested] as $row) {
            if (($row['fromMe'] ?? null)===false || ($row['key']['fromMe'] ?? null)===false || ($row['_data']['key']['fromMe'] ?? null)===false) return null;
        }
        $ids=[];
        foreach ([$data,$nested] as $row) {
            foreach ([$row['id'] ?? null,$row['key'] ?? null,$row['_data']['key'] ?? null] as $candidate) {
                if ($id=self::id($candidate)) $ids[]=$id;
            }
            if (count($ids)) break;
        }
        return $ids[0] ?? null;
    }
    public static function ack(array $data): ?int
    {
        $a=$data['ack'] ?? null;
        if (is_int($a) && in_array($a,[-1,0,1,2,3,4],true)) return $a;
        if (is_string($a) && in_array($a,['-1','0','1','2','3','4'],true)) return (int)$a;
        $name=$data['ackName'] ?? null;
        return is_string($name) ? (['ERROR'=>-1,'PENDING'=>0,'SERVER'=>1,'DEVICE'=>2,'READ'=>3,'PLAYED'=>4][$name] ?? null) : null;
    }
    public static function capture(\Illuminate\Http\Client\Response $response): array
    {
        if (!$response->successful()) return [];
        $data=$response->json();
        if (!is_array($data)) return [];
        $id=self::messageId($data);
        if (!$id) return [];
        $ack=self::ack($data);
        if ($ack===null && is_array($data['message'] ?? null) && self::messageId($data['message'])===$id) $ack=self::ack($data['message']);
        return ['waha_message_id'=>$id,'waha_ack'=>$ack,'waha_checked_at'=>null];
    }
    public static function advance(?int $old, ?int $next): ?int
    {
        if ($next===null) return $old;
        if ($old===null) return $next;
        if ($next===-1) return $old>=2 ? $old : -1;
        if ($old===-1) return $next>=1 ? $next : $old;
        return max($old,$next);
    }
    public static function display(string $status, ?int $ack): array
    {
        if ($status==='terkirim_ke_api') return match($ack) {
            -1=>['Gagal','failed','!'], 1=>['Terkirim','sent','✓'],
            2=>['Diterima','delivered','✓✓'], 3,4=>['Dibaca','read','✓✓'],
            0=>['Menunggu','pending','◷'], default=>['Belum terkonfirmasi','pending','◷'],
        };
        return match($status) {
            'menunggu','diproses'=>['Menunggu','pending','◷'], 'gagal'=>['Gagal','failed','!'],
            'dilewati'=>['Dilewati','pending','—'], 'simulasi'=>['Arsip uji','pending','—'],
            default=>['Tidak diketahui','pending','—'],
        };
    }
}

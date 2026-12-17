<?php
namespace App\Services;
use App\Models\PengajuanMagang;
use App\Models\SimpklRevisionRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class SimpklDirectRevision
{
    public const LABELS=['nama'=>'Nama lengkap','nis_nim'=>'NIM / NISN','jenis'=>'Jenis kegiatan','instansi_pendidikan'=>'Instansi pendidikan','jurusan'=>'Jurusan / program studi','email'=>'Email','periode'=>'Periode kegiatan','alasan'=>'Tujuan kegiatan','surat_pengantar'=>'Surat pengantar (PDF)'];
    public static function instructions(array $fields, ?string $note): string {
        $lines=[];
        foreach (array_unique($fields) as $field) {
            if (isset(self::LABELS[$field])) $lines[]=(count($lines)+1).'. '.self::LABELS[$field];
        }
        if (!$lines) throw new \LogicException('Bagian revisi tidak tersedia.');
        $text="Bagian yang perlu diperbaiki:\n".implode("\n",$lines);
        $note=trim((string)$note);
        if ($note!=='') $text.="\n\nCatatan tambahan admin:\n".$note;
        return $text;
    }
    public static function revoke(PengajuanMagang $p): void {
        SimpklRevisionRequest::where('pengajuan_id',$p->id)->whereNull('submitted_at')->whereNull('revoked_at')->update(['revoked_at'=>now()]);
    }
    public static function issue(PengajuanMagang $p,array $fields,string $note): SimpklRevisionRequest {
        if (DB::transactionLevel()<1 || $p->status!=='revisi' || !$fields || array_diff($fields,array_keys(self::LABELS))) throw new \LogicException('Permintaan revisi tidak valid.');
        self::revoke($p);
        return SimpklRevisionRequest::create(['pengajuan_id'=>$p->id,'nonce'=>Str::random(64),'fields'=>array_values(array_unique($fields)),'note'=>$note,'expires_at'=>now()->addDays(7)]);
    }
    public static function current(PengajuanMagang $p): ?SimpklRevisionRequest {
        if ($p->status!=='revisi') return null;
        return SimpklRevisionRequest::where('pengajuan_id',$p->id)->whereNull('revoked_at')->whereNull('submitted_at')->where('expires_at','>',now())->latest('id')->first();
    }
    public static function base(?string $configured): ?string {
        $base=SimpklPortalUrl::base($configured);
        if ($base) return $base;
        if (trim((string)$configured)!=='') return null;
        if (app()->environment('local')) {
            $url=app()->runningInConsole() ? rtrim((string)config('app.url'),'/') : request()->getSchemeAndHttpHost();
            if (preg_match('~^http://(?:127\.0\.0\.1|localhost)(?::[0-9]{1,5})?$~D',$url)) return $url;
        }
        return null;
    }
    public static function token(SimpklRevisionRequest $r): string {
        $key=(string)config('app.key');
        if ($key==='') throw new \RuntimeException('APP_KEY belum tersedia.');
        return $r->nonce.'.'.hash_hmac('sha256','simpkl-revisi-v6525|'.$r->nonce,$key);
    }
    public static function nonce(string $token): ?string {
        if (!preg_match('/^([A-Za-z0-9]{64})\.([a-f0-9]{64})$/D',$token,$m)) return null;
        $key=(string)config('app.key');
        if ($key==='' || !hash_equals(hash_hmac('sha256','simpkl-revisi-v6525|'.$m[1],$key),$m[2])) return null;
        return $m[1];
    }
    public static function link(PengajuanMagang $p,?string $configured): ?string {
        $base=self::base($configured);$r=self::current($p);
        return $base && $r ? $base.'/revisi/'.self::token($r) : null;
    }
    public static function eligible(SimpklRevisionRequest $r,PengajuanMagang $p): bool {
        return (int)$r->pengajuan_id===(int)$p->id && $p->status==='revisi' && !$r->revoked_at && !$r->submitted_at && $r->expires_at->isFuture();
    }
}

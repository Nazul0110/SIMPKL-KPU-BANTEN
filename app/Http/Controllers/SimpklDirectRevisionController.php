<?php
namespace App\Http\Controllers;
use App\Models\PengajuanMagang;
use App\Models\SimpklRevisionRequest;
use App\Services\SimpklDirectRevision as Revision;
use App\Services\WhatsAppService;
use App\Support\IndonesianPhone;
use App\Services\ParticipantIdentity;
use App\Services\ApprovalLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
final class SimpklDirectRevisionController extends Controller
{
    private function record(string $token): SimpklRevisionRequest {
        $nonce=Revision::nonce($token);
        abort_unless($nonce,404);
        $r=SimpklRevisionRequest::where('nonce',$nonce)->firstOrFail();
        abort_unless($r->pengajuan && Revision::eligible($r,$r->pengajuan),404);
        return $r;
    }
    private function verified(Request $request,SimpklRevisionRequest $r): bool {
        $grant=$request->session()->get('simpkl_revision_grant',[]);
        return ($grant['id']??null)===$r->id && ($grant['until']??0)>time() && hash_equals((string)($grant['identity']??''),$this->identity($r->pengajuan));
    }
    private function identity(PengajuanMagang $p): string {
        return hash_hmac('sha256',$p->nis_nim.'|'.IndonesianPhone::normalize($p->whatsapp),(string)config('app.key'));
    }
    public function show(Request $request,string $token) {
        $r=$this->record($token);
        if (!$this->verified($request,$r)) return view('pengajuan.revisi-verifikasi',compact('token'));
        $p=$r->pengajuan;$fields=$r->fields;$labels=Revision::LABELS;
        return view('pengajuan.revisi-langsung',compact('r','p','fields','labels','token'));
    }
    public function verify(Request $request,string $token) {
        $r=$this->record($token);$p=$r->pengajuan;
        $d=$request->validate(['whatsapp'=>['required','string','max:25'],'nis_nim'=>['required','string','max:50']]);
        $number=IndonesianPhone::normalize($d['whatsapp']);
        if (!$number || !hash_equals(IndonesianPhone::normalize($p->whatsapp)??'',$number) || !hash_equals(trim((string)$p->nis_nim),trim($d['nis_nim']))) {
            return redirect()->route('revisi.langsung.show',$token)->withErrors(['identitas'=>'Identitas tidak sesuai dengan data pengajuan awal.']);
        }
        $request->session()->regenerate();
        $request->session()->put('simpkl_revision_grant',['id'=>$r->id,'until'=>time()+1800,'identity'=>$this->identity($p)]);
        return redirect()->route('revisi.langsung.show',$token);
    }
    public function store(Request $request,string $token) {
        $r=$this->record($token);
        abort_unless($this->verified($request,$r),403);
        $fields=$r->fields;
        $rules=['nama'=>['required','string','max:180'],'nis_nim'=>['required','string','max:50'],'jenis'=>['required',Rule::in(['PKL','Magang'])],'instansi_pendidikan'=>['required','string','max:180'],'jurusan'=>['required','string','max:180'],'email'=>['nullable','email','max:180'],'alasan'=>['nullable','string','max:1500'],'surat_pengantar'=>['required','file','mimes:pdf','max:4096']];
        $active=array_intersect_key($rules,array_flip($fields));
        if (in_array('periode',$fields,true)) { $active['tanggal_mulai']=['required','date_format:Y-m-d','after_or_equal:today'];$active['tanggal_selesai']=['required','date_format:Y-m-d','after:tanggal_mulai']; }
        foreach (array_merge(array_keys($rules),['tanggal_mulai','tanggal_selesai','whatsapp','status','catatan_admin','pengajuan_id']) as $key) if (!isset($active[$key])) $active[$key]=['prohibited'];
        $active['persetujuan']=['accepted'];
        $data=$request->validate($active);
        $data=array_intersect_key($data,array_diff_key($active,array_flip(['persetujuan'])));
        $data=array_filter($data,fn($v,$k)=>!in_array('prohibited',$active[$k],true),ARRAY_FILTER_USE_BOTH);
        $new=null;$old=null;
        if (isset($data['surat_pengantar'])) { $new=$request->file('surat_pengantar')->store('surat-pengantar','local'); if (!$new) throw new \RuntimeException('Berkas tidak tersimpan.'); $data['surat_pengantar']=$new; }
        try {
            $p=ApprovalLock::run(DB::connection(), function () use ($request,$r,$data,$new,&$old) {
                $p=PengajuanMagang::whereKey($r->pengajuan_id)->lockForUpdate()->firstOrFail();
                $locked=SimpklRevisionRequest::whereKey($r->id)->lockForUpdate()->firstOrFail();
                $locked->setRelation('pengajuan',$p);
                abort_unless(Revision::eligible($locked,$p) && $this->verified($request,$locked),403);
                if (array_key_exists('nis_nim', $data)) $data['nis_nim'] = ParticipantIdentity::normalize($data['nis_nim']);
                if (array_key_exists('nis_nim', $data) || array_key_exists('jenis', $data)) {
                    $number = $data['nis_nim'] ?? (string) $p->nis_nim;
                    ParticipantIdentity::assertFormat($data['jenis'] ?? $p->jenis, $number);
                    ParticipantIdentity::assertAvailable($number, (int) $p->id);
                }
                $changes=[];
                foreach ($data as $key=>$value) {
                    $before=in_array($key,['tanggal_mulai','tanggal_selesai'],true)?$p->{$key}?->format('Y-m-d'):$p->{$key};
                    if ((string)$before===(string)$value) continue;
                    $changes[$key]=$key==='surat_pengantar'?['before'=>'Dokumen sebelumnya','after'=>'Dokumen pengganti']:['before'=>$before,'after'=>$value];
                }
                if (!$changes) throw ValidationException::withMessages(['persetujuan'=>'Belum ada perubahan. Perbaiki data sesuai catatan admin.']);
                if ($new) $old=$p->surat_pengantar;
                $p->fill($data)->fill(['status'=>'menunggu','catatan_admin'=>null,'reviewed_at'=>null,'reviewed_by'=>null])->save();
                $locked->update(['changes'=>$changes,'submitted_at'=>now()]);
                Revision::revoke($p);
                return $p;
            });
            ParticipantIdentity::assertLockResult($p);
        } catch (\Throwable $e) { if ($new) Storage::disk('local')->delete($new);throw $e; }
        if ($old && $old!==$new) { try { Storage::disk('local')->delete($old); } catch (\Throwable $e) { Log::warning('Dokumen lama revisi belum dibersihkan',['pengajuan_id'=>$p->id]); } }
        $request->session()->forget('simpkl_revision_grant');
        try { app(WhatsAppService::class)->sendSubmission($p->fresh()); } catch (\Throwable $e) { Log::warning('Konfirmasi revisi belum diproses',['pengajuan_id'=>$p->id]); }
        \App\Services\SimpklActivity::record('administrasi', 'Perbaikan pengajuan dikirim ulang', null, 'Pengajuan #'.$p->id, 'Berhasil', null, 'Pendaftar');
        return redirect()->route('revisi.langsung.sukses')->with('simpkl_revision_success',true);
    }
    public function success(Request $request) {
        abort_unless($request->session()->get('simpkl_revision_success'),404);
        return view('pengajuan.revisi-sukses');
    }
}

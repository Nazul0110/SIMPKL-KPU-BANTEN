<?php
namespace App\Http\Controllers;

use App\Models\SertifikatPengajuan;
use App\Services\SertifikatPdf;
use App\Services\CertificateVerification;
use App\Services\SimpklWhatsAppDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class AdminSertifikatController extends Controller
{
    public function index(Request $request)
    {
        $status=$request->query('status','semua');
        if (!in_array($status,['semua','diajukan','diterbitkan'],true)) $status='semua';
        $records=SertifikatPengajuan::with(['pengajuan','issuer'])
            ->when($status!=='semua',fn($q)=>$q->where('status',$status))
            ->latest('requested_at')->paginate(\App\Services\ResponsiveList::size($request, 12))->withQueryString()->appends(\App\Services\ResponsiveList::query($request));
        $counts=[
            'diajukan'=>SertifikatPengajuan::where('status','diajukan')->count(),
            'diterbitkan'=>SertifikatPengajuan::where('status','diterbitkan')->count(),
        ];
        $settings=CertificateVerification::settings();
        return view('admin.sertifikat-index', compact('records','counts','status','settings'));
    }

    public function show(SertifikatPengajuan $sertifikat)
    {
        $sertifikat->loadMissing('pengajuan');
        $history=DB::table('sertifikat_revisi')->where('sertifikat_id',$sertifikat->id)->orderByDesc('id')->limit(20)->get();
        $revision=(int)DB::table('sertifikat_revisi')->where('sertifikat_id',$sertifikat->id)->max('id');
        $settings=CertificateVerification::settings();
        $verification=CertificateVerification::record($sertifikat);
        return view('admin.sertifikat-show',compact('sertifikat','history','revision','settings','verification'));
    }

    public function settings(Request $request)
    {
        $data=$request->validate(['nama'=>['required','string','max:150'],'pangkat'=>['nullable','string','max:100'],'nip'=>['nullable','string','max:50']]);
        DB::table('sertifikat_pengaturan')->upsert([['id'=>1,'nama'=>$data['nama'],'pangkat'=>$data['pangkat']??null,'nip'=>$data['nip']??null,'created_at'=>now(),'updated_at'=>now()]],['id'],['nama','pangkat','nip','updated_at']);
        return back()->with('success','Pengaturan Sekretaris disimpan untuk sertifikat berikutnya.');
    }

    private function fields(Request $request, SertifikatPengajuan $sertifikat): array
    {
        $data=$request->validate([
            'nomor_surat'=>['required','string','max:150', Rule::unique('sertifikat_pengajuan','nomor_surat')->ignore($sertifikat->id)],
            'tanggal_terbit'=>['required','date','before_or_equal:today'],
            'tempat_terbit'=>['required','string','max:100'],
            'pejabat_nama'=>['required','string','max:150'],
            'pejabat_pangkat'=>['nullable','string','max:100'],
            'pejabat_nip'=>['nullable','string','max:50'],
        ]);
        $data['tanggal_terbit']=\Illuminate\Support\Carbon::parse($data['tanggal_terbit'])->toDateString();
        $data['pejabat_nip']=$data['pejabat_nip'] ?? null;
        $data['pejabat_jabatan']=CertificateVerification::ROLE;
        $data['pejabat_pangkat']=$data['pejabat_pangkat'] ?? null;
        return $data;
    }

    public function save(Request $request, SertifikatPengajuan $sertifikat, SimpklWhatsAppDispatcher $wa)
    {
        $data=$this->fields($request,$sertifikat);
        if ($request->input('intent')==='preview') {
            $sertifikat->loadMissing('pengajuan');
            $sertifikat->fill($data);
            return response(SertifikatPdf::render($sertifikat,true,(string)$request->input('pejabat_pangkat','')),200,[
                'Content-Type'=>'application/pdf',
                'Content-Disposition'=>'inline; filename="'.SertifikatPdf::filename((string)$sertifikat->pengajuan->nama,true).'"',
                'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff',
            ]);
        }
        if ($request->input('mode')==='revision') $request->validate(['otorisasi'=>['accepted']]);
        $event=null;
        DB::transaction(function() use ($sertifikat,$data,$request,&$event) {
            $row=SertifikatPengajuan::whereKey($sertifikat->id)->lockForUpdate()->firstOrFail();
            if ($row->status==='diajukan') {
                abort_if($request->input('mode')==='revision',409);
                $row->update($data);
                return;
            }
            abort_unless($row->status==='diterbitkan' && $request->input('mode')==='revision',403);
            $request->validate(['revision'=>['required','integer','min:0'],'alasan_revisi'=>['required','string','max:500']]);
            $last=(int)DB::table('sertifikat_revisi')->where('sertifikat_id',$row->id)->max('id');
            if ($last!==(int)$request->input('revision')) {
                throw \Illuminate\Validation\ValidationException::withMessages(['revision'=>'Sertifikat telah diperbarui. Muat ulang halaman sebelum mengedit.']);
            }
            $before=[];
            foreach (array_keys($data) as $key) $before[$key]=$key==='tanggal_terbit' ? $row->tanggal_terbit?->format('Y-m-d') : $row->{$key};
            $row->fill($data);
            if (!$row->isDirty() && CertificateVerification::record($row)) return;
            $row->save();
            CertificateVerification::publish($row,(string)$row->pejabat_pangkat);
            $event=DB::table('sertifikat_revisi')->insertGetId([
                'sertifikat_id'=>$row->id,'admin_id'=>$request->user()->id,
                'alasan'=>$request->input('alasan_revisi'),
                'sebelum'=>json_encode($before,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
                'sesudah'=>json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
                'created_at'=>now(),
            ]);
        });
        if ($event!==null) {
            $sertifikat->refresh()->loadMissing('pengajuan');
            $wa->enqueue($sertifikat->pengajuan,'sertifikat_diperbarui','sertifikat-revision-'.$event);
        }
        return redirect()->route('admin.sertifikat.show',$sertifikat)->with('success',
            $event!==null ? 'Sertifikat berhasil diperbarui.' : ($sertifikat->status==='diterbitkan' ? 'Tidak ada perubahan data sertifikat.' : 'Data penerbitan berhasil disimpan.'));
    }

    public function preview(SertifikatPengajuan $sertifikat)
    {
        $sertifikat->loadMissing('pengajuan');
        return response(SertifikatPdf::render($sertifikat,$sertifikat->status!=='diterbitkan'),200,[
            'Content-Type'=>'application/pdf',
            'Content-Disposition'=>'inline; filename="'.SertifikatPdf::filename((string)$sertifikat->pengajuan->nama,$sertifikat->status!=='diterbitkan').'"',
            'Cache-Control'=>'private, no-store',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }

    public function issue(Request $request, SertifikatPengajuan $sertifikat, SimpklWhatsAppDispatcher $wa)
    {
        $data=$this->fields($request,$sertifikat);
        $request->validate(['otorisasi'=>['accepted']]);
        $wasIssued=false;
        DB::transaction(function() use ($sertifikat,$data,$request,&$wasIssued) {
            $row=SertifikatPengajuan::whereKey($sertifikat->id)->lockForUpdate()->firstOrFail();
            if ($row->status==='diterbitkan') return;
            abort_unless($row->status==='diajukan',403);
            $row->fill($data);
            /* Issue only after the participant has completed the requested period. */
            abort_unless($row->pengajuan && $row->pengajuan->tanggal_selesai?->lt(today()),422);
            $row->status='diterbitkan';
            $row->issued_at=now();
            $row->issued_by=$request->user()->id;
            $row->save();
            CertificateVerification::publish($row,(string)$row->pejabat_pangkat);
            $wasIssued=true;
        });
        if ($wasIssued) {
            $sertifikat->refresh()->loadMissing('pengajuan');
            $wa->enqueue($sertifikat->pengajuan,'sertifikat_terbit','sertifikat-issued-'.$sertifikat->id);
        }
        return redirect()->route('admin.sertifikat.show',$sertifikat)->with('success',
            $wasIssued ? 'Sertifikat berhasil diterbitkan.' : 'Sertifikat sebelumnya sudah diterbitkan.');
    }
}

<?php
namespace App\Http\Controllers;

use App\Models\SertifikatPengajuan;
use App\Services\ParticipantLifecycle;
use App\Services\SimpklWhatsAppDispatcher;
use App\Services\SertifikatPdf;
use Illuminate\Http\Request;

final class PesertaSertifikatController extends Controller
{
    public function index(Request $request)
    {
        $user=$request->user()->loadMissing('pengajuan');
        $pengajuan=$user->pengajuan;
        $eligible=($pengajuan && $pengajuan->status==='diterima' && ParticipantLifecycle::isFinished($user));
        $sertifikat=$pengajuan ? SertifikatPengajuan::where('pengajuan_id',$pengajuan->id)->first() : null;
        $lastRevision=$sertifikat ? \Illuminate\Support\Facades\DB::table('sertifikat_revisi')->where('sertifikat_id',$sertifikat->id)->max('created_at') : null;
        return view('peserta.sertifikat',compact('pengajuan','sertifikat','eligible','lastRevision'));
    }

    public function submit(Request $request, SimpklWhatsAppDispatcher $wa)
    {
        $user=$request->user()->loadMissing('pengajuan');
        $p=$user->pengajuan;
        abort_unless($p && $p->status==='diterima',403);
        if (!ParticipantLifecycle::isFinished($user)) return back()->with('error','Pengajuan tersedia setelah periode Magang/PKL selesai.');
        /* UNIQUE pengajuan_id prevents duplicate requests, even under simultaneous clicks. */
        $row=SertifikatPengajuan::firstOrCreate(['pengajuan_id'=>$p->id], [
            'user_id'=>$user->id,'status'=>'diajukan','requested_at'=>now(),
        ]);
        if ($row->wasRecentlyCreated) {
            $wa->enqueue($p,'sertifikat_diajukan','sertifikat-request-'.$row->id);
        }
        return back()->with('success',$row->wasRecentlyCreated ? 'Pengajuan sertifikat berhasil dikirim.' : 'Pengajuan sertifikat Anda sudah tercatat.');
    }

    public function download(Request $request, SertifikatPengajuan $sertifikat)
    {
        $p=$request->user()->pengajuan;
        abort_unless($p && $p->id===$sertifikat->pengajuan_id && $sertifikat->status==='diterbitkan',403);
        $sertifikat->loadMissing('pengajuan');
        $pdf=SertifikatPdf::render($sertifikat);
        $name=SertifikatPdf::filename((string)$p->nama);
        return response($pdf,200,[
            'Content-Type'=>'application/pdf',
            'Content-Disposition'=>'attachment; filename="'.$name.'"',
            'Cache-Control'=>'private, no-store',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }
}

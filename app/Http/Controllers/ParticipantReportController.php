<?php
namespace App\Http\Controllers;

use App\Services\ParticipantReportRecap;
use App\Services\ParticipantReportPdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

final class ParticipantReportController extends Controller
{
    public function index(Request $request, ParticipantReportRecap $recap)
    {
        $data = $recap->data($request->user(),$request->query('periode'));
        $perPage = 5;
        $page = min(max(1,LengthAwarePaginator::resolveCurrentPage()),max(1,(int)ceil($data['rows']->count()/$perPage)));
        $data['entries'] = new LengthAwarePaginator($data['rows']->forPage($page,$perPage)->values(),$data['rows']->count(),$perPage,$page,['path'=>$request->url(),'query'=>['periode'=>$data['period']]]);
        $data['entries']->fragment('pr-list');
        unset($data['rows']);
        return response()->view('peserta.rekap-laporan',$data)->header('Cache-Control','private, no-store');
    }

    public function pdf(Request $request, ParticipantReportRecap $recap)
    {
        $data = $recap->data($request->user(),$request->query('periode'));
        $data['rows'] = $data['rows']->where('report_status','Final')->reverse()->values();
        if ($data['rows']->isEmpty()) return redirect()->route('peserta.rekap-laporan',['periode'=>$data['period']])->with('error','Belum ada laporan permanen pada periode ini.');
        if (!$request->boolean('cetak')) {
            $pdf = ParticipantReportPdf::render($data);
            if ($pdf !== null) return response($pdf,200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="Rekap-Laporan-'.$data['period'].'.pdf"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
        }
        return response()->view('peserta.rekap-laporan-cetak',$data)->header('Cache-Control','private, no-store');
    }
}

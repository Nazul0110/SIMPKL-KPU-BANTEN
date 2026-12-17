<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

final class PublicCertificateController extends Controller
{
    public function show(string $token)
    {
        $row=DB::table('sertifikat_verifikasi as v')->join('sertifikat_pengajuan as s','s.id','=','v.sertifikat_id')
            ->where('v.token',$token)->where('s.status','diterbitkan')->first(['v.payload']);
        $data=$row ? json_decode($row->payload,true,512,JSON_THROW_ON_ERROR) : null;
        return response()->view('sertifikat.verifikasi',['data'=>$data],$data?200:404)
            ->withHeaders(['Cache-Control'=>'private, no-store','X-Robots-Tag'=>'noindex, nofollow, noarchive','Referrer-Policy'=>'no-referrer','X-Content-Type-Options'=>'nosniff','X-Frame-Options'=>'DENY']);
    }
}

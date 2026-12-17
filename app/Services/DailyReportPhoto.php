<?php
namespace App\Services;
use App\Models\LaporanHarian;
use Illuminate\Support\Facades\Storage;
final class DailyReportPhoto
{
    public static function response(LaporanHarian $report)
    {
        $path = $report->foto_kegiatan;
        $mime = PrivateDocument::requireFile($path,'laporan-kegiatan');
        return Storage::disk('local')->response($path,'foto-kegiatan.'.pathinfo($path,PATHINFO_EXTENSION),[
            'Content-Type'=>$mime,'Cache-Control'=>'private, no-store, max-age=0','X-Content-Type-Options'=>'nosniff','Referrer-Policy'=>'no-referrer',
        ],'inline');
    }
}

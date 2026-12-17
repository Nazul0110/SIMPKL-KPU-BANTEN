<?php
namespace App\Services;

use App\Models\SertifikatPengajuan;
use Illuminate\Support\Facades\DB;

final class CertificateVerification
{
    public const ROLE = 'Sekretaris Komisi Pemilihan Umum Provinsi Banten';

    public static function record(SertifikatPengajuan $row): ?object
    {
        return DB::table('sertifikat_verifikasi')->where('sertifikat_id',$row->id)->first();
    }
    public static function settings(): ?object
    {
        return DB::table('sertifikat_pengaturan')->where('id',1)->first();
    }
    public static function date(?\DateTimeInterface $d): string
    {
        if (!$d) return '-';
        $months=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        return $d->format('j').' '.$months[(int)$d->format('n')-1].' '.$d->format('Y');
    }
    public static function snapshot(SertifikatPengajuan $row, string $pangkat): array
    {
        $p=$row->pengajuan;
        if (!$p || !$p->tanggal_mulai || !$p->tanggal_selesai) throw new \RuntimeException('Data periode peserta tidak lengkap.');
        return [
            'nama'=>(string)$p->nama,'jenis'=>strcasecmp((string)$p->jenis,'PKL')===0?'Praktik Kerja Lapangan (PKL)':'Magang',
            'instansi'=>(string)$p->instansi_pendidikan,'mulai'=>self::date($p->tanggal_mulai),'selesai'=>self::date($p->tanggal_selesai),
            'nomor'=>(string)$row->nomor_surat,'tanggal'=>self::date($row->tanggal_terbit),'tempat'=>(string)($row->tempat_terbit?:'Serang'),
            'pejabat'=>(string)$row->pejabat_nama,'jabatan'=>self::ROLE,'nip'=>(string)$row->pejabat_nip,'pangkat'=>$pangkat,
        ];
    }
    public static function url(string $token): string
    {
        $base=rtrim((string)config('app.url'),'/');
        $parts=parse_url($base);
        if (!$parts || !in_array($parts['scheme']??'', ['http','https'],true) || empty($parts['host']) || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user']) || isset($parts['pass'])) throw new \RuntimeException('APP_URL tidak valid untuk QR sertifikat.');
        if (app()->environment('production') && ($parts['scheme']??'')!=='https') throw new \RuntimeException('APP_URL produksi harus HTTPS.');
        $url=$base.'/verifikasi-sertifikat/'.$token;
        CertificateQr::matrix($url);
        return $url;
    }
    public static function publish(SertifikatPengajuan $row, string $pangkat): void
    {
        $token=bin2hex(random_bytes(16));
        self::url($token);
        $payload=self::snapshot($row,$pangkat);
        $old=self::record($row);
        $values=['token'=>$token,'payload'=>json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'updated_at'=>now()];
        if ($old) DB::table('sertifikat_verifikasi')->where('sertifikat_id',$row->id)->update($values);
        else DB::table('sertifikat_verifikasi')->insert($values+['sertifikat_id'=>$row->id,'created_at'=>now()]);
    }
}

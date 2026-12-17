<?php
namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ParticipantReportPdf
{
    private const MONTHS = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    private const WIDTHS = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    private array $objects = [];
    private array $pages = [];
    private array $ops = [];
    private array $images = [];
    private float $y = 0;
    private int $photoBytes = 0;

    public static function render(array $data): ?string
    {
        try { return (new self())->build($data); }
        catch (\UnexpectedValueException $e) { return null; }
    }

    private static function encode(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u',' ',$value) ?? '';
        $encoded = @iconv('UTF-8','Windows-1252',$value);
        if ($encoded === false) throw new \UnexpectedValueException('Gunakan cetak browser untuk karakter Unicode.');
        return $encoded;
    }

    private static function width(string $text, float $size): float
    {
        $units = 0;
        foreach (str_split($text) as $char) {
            $n = ord($char);
            $units += self::WIDTHS[$n-32] ?? 1100;
        }
        return $units*$size/1000;
    }

    private static function wrap(string $value, float $size, float $limit): array
    {
        $value = self::encode($value);
        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/',$value) as $paragraph) {
            $line = '';
            foreach (preg_split('/[ \t]+/',trim($paragraph),-1,PREG_SPLIT_NO_EMPTY) as $word) {
                $next = $line === '' ? $word : $line.' '.$word;
                if (self::width($next,$size) <= $limit) { $line = $next; continue; }
                if ($line !== '') { $lines[] = $line; $line = ''; }
                foreach (str_split($word) as $char) {
                    if ($line !== '' && self::width($line.$char,$size)>$limit) { $lines[]=$line; $line=''; }
                    $line .= $char;
                }
            }
            $lines[] = $line;
        }
        return $lines;
    }

    private function add(string $object): int
    {
        $this->objects[] = $object;
        return count($this->objects);
    }

    private function text(string $encoded, float $x, float $y, float $size=10.5, bool $bold=false): void
    {
        $escaped = str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$encoded);
        $this->ops[] = sprintf('BT /F%d %.2F Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET',$bold?2:1,$size,$x,$y,$escaped);
    }

    private function line(float $y): void
    {
        $this->ops[] = sprintf('0.84 0.87 0.89 RG 0.55 w 42 %.2F m 553 %.2F l S',$y,$y);
    }

    private static function date(\DateTimeInterface $date): string
    {
        return $date->format('j').' '.self::MONTHS[(int)$date->format('n')].' '.$date->format('Y');
    }

    private function start(array $data): void
    {
        $this->ops=[]; $this->images=[];
        $this->ops[]='0.13 0.18 0.24 rg';
        $this->text('KPU PROVINSI BANTEN',42,794,12,true);
        $this->text('REKAP LAPORAN KEGIATAN',42,772,17,true);
        $this->line(759);
        $p=$data['participant'];
        $this->y=742;
        foreach ([
            'Nama: '.$p->nama,
            'NIS / NIM: '.$p->nis_nim.'   |   Jenis: '.$p->jenis,
            'Instansi: '.$p->instansi_pendidikan,
            'Periode kegiatan: '.self::date($p->tanggal_mulai).' - '.self::date($p->tanggal_selesai),
            'Periode rekap: '.$data['periodLabel'].'   |   Laporan permanen: '.$data['rows']->count(),
        ] as $value) {
            foreach (self::wrap($value,10,505) as $line) { $this->text($line,42,$this->y,10); $this->y-=14; }
        }
        $this->y-=5; $this->line($this->y); $this->y-=22;
        if ($this->y<420) throw new \UnexpectedValueException('Identitas panjang memerlukan cetak browser.');
    }

    private function finish(): void
    {
        $this->line(46);
        $this->ops[]='0.38 0.43 0.49 rg';
        $this->text('SIMPKL | Rekap kegiatan peserta',42,30,9);
        $this->text('Halaman '.(count($this->pages)+1),484,30,9);
        $body=implode("\n",$this->ops);
        $content=$this->add('<< /Length '.strlen($body)." >>\nstream\n".$body."\nendstream");
        $resources=' /Font << /F1 3 0 R /F2 4 0 R >>';
        if ($this->images) $resources.=' /XObject << '.implode(' ',$this->images).' >>';
        $this->pages[]=$this->add('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources <<'.$resources.' >> /Contents '.$content.' 0 R >>');
    }

    private function ensure(float $height, array $data): bool
    {
        if ($this->y-$height>=63) return false;
        $this->finish(); $this->start($data); return true;
    }

    private function heading(array $row, bool $continued=false): void
    {
        $this->ops[]='0.43 0.12 0.13 rg';
        $this->text(self::encode(self::date($row['tanggal']).($continued?' (lanjutan)':'')),42,$this->y,11.5,true);
        $this->ops[]='0.13 0.18 0.24 rg';
        $this->y-=17;
        if (!$continued) {
            $status=$row['status'].(($row['status_extra'] ?? null)==='Lupa Absen Pulang'?' - Lupa Absen Pulang':'');
            $this->text(self::encode('Kehadiran: '.$status.' | Masuk: '.($row['masuk']??'-').' | Pulang: '.($row['pulang']??'-')),42,$this->y,9.5);
            $this->y-=17;
        }
    }

    private function photo(array $row, array $data): void
    {
        $path=$row['foto_kegiatan']??null;
        if (!$path) return;
        try { PrivateDocument::requireFile($path,'laporan-kegiatan'); }
        catch (NotFoundHttpException $e) {
            if ($this->ensure(20,$data)) $this->heading($row,true);
            $this->text('Dokumentasi tidak tersedia.',42,$this->y,9); $this->y-=16; return;
        }
        $disk=Storage::disk('local');
        if ($disk->size($path)>6*1024*1024) throw new \UnexpectedValueException('Ukuran foto memerlukan cetak browser.');
        $bytes=$disk->get($path);
        $info=is_string($bytes)?@getimagesizefromstring($bytes):false;
        if (!$info || $info[0]<1 || $info[1]<1) throw new \UnexpectedValueException('Foto memerlukan cetak browser.');
        $w=$info[0]; $h=$info[1]; $channels=$info['channels']??3;
        if ($info[2]!==IMAGETYPE_JPEG || !in_array($channels,[1,3],true) || ($w*$h>900000 && function_exists('imagecreatefromstring'))) {
            if (!function_exists('imagecreatefromstring') || $w*$h>20000000) throw new \UnexpectedValueException('Format foto memerlukan cetak browser.');
            $image=@imagecreatefromstring($bytes);
            if (!$image) throw new \UnexpectedValueException('Foto tidak dapat dikonversi.');
            $ratio=min(1,900/max($w,$h)); $nw=max(1,(int)round($w*$ratio)); $nh=max(1,(int)round($h*$ratio));
            $scaled=imagecreatetruecolor($nw,$nh); imagefill($scaled,0,0,imagecolorallocate($scaled,255,255,255));
            imagecopyresampled($scaled,$image,0,0,0,0,$nw,$nh,$w,$h);
            ob_start(); $ok=imagejpeg($scaled,null,78); $bytes=ob_get_clean(); imagedestroy($image); imagedestroy($scaled);
            if (!$ok || !$bytes) throw new \UnexpectedValueException('Foto tidak dapat dikonversi.');
            $w=$nw; $h=$nh; $channels=3;
        }
        $this->photoBytes+=strlen($bytes);
        if ($this->photoBytes>24*1024*1024) throw new \UnexpectedValueException('Rekap foto besar memerlukan cetak browser.');
        $ratio=min(248/$w,140/$h); $dw=$w*$ratio; $dh=$h*$ratio;
        if ($this->ensure($dh+42,$data)) $this->heading($row,true);
        $this->text('Dokumentasi kegiatan',42,$this->y,9); $this->y-=10;
        $color=$channels===1?'DeviceGray':'DeviceRGB';
        $id=$this->add('<< /Type /XObject /Subtype /Image /Width '.$w.' /Height '.$h.' /ColorSpace /'.$color.' /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($bytes)." >>\nstream\n".$bytes."\nendstream");
        $name='Im'.$id; $this->images[]='/'.$name.' '.$id.' 0 R';
        $this->ops[]=sprintf('q %.2F 0 0 %.2F 42 %.2F cm /%s Do Q',$dw,$dh,$this->y-$dh,$name);
        $this->y-=$dh+15;
    }

    private function build(array $data): string
    {
        $data['rows'] = new \ArrayObject(array_values(array_filter(iterator_to_array($data['rows']),fn ($row) => $row['report_status']==='Final')));
        $this->objects=['<< /Type /Catalog /Pages 2 0 R >>','', '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>','<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
        $this->start($data);
        foreach ($data['rows'] as $row) {
            if ($row['report_status']!=='Final') continue;
            $this->ensure(80,$data); $this->heading($row);
            foreach (self::wrap((string)$row['laporan_kegiatan'],10.5,505) as $line) {
                if ($this->ensure(15,$data)) $this->heading($row,true);
                $this->text($line,42,$this->y); $this->y-=14;
            }
            $this->y-=6; $this->photo($row,$data);
            if ($this->y>70) $this->line($this->y);
            $this->y-=20;
        }
        $this->finish();
        $this->objects[1]='<< /Type /Pages /Count '.count($this->pages).' /Kids ['.implode(' ',array_map(fn($id)=>$id.' 0 R',$this->pages)).'] >>';
        $pdf="%PDF-1.4\n%\xe2\xe3\xcf\xd3\n"; $offsets=[0];
        foreach ($this->objects as $i=>$object) { $offsets[]=strlen($pdf); $pdf.=($i+1)." 0 obj\n".$object."\nendobj\n"; }
        $xref=strlen($pdf); $pdf.="xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets,1) as $offset) $pdf.=sprintf('%010d 00000 n ',$offset)."\n";
        return $pdf.'trailer << /Size '.count($offsets)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }
}

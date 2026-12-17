<?php
namespace App\Services;

use App\Models\SertifikatPengajuan;

/** Dependency-free, A4 landscape PDF. Signature/stamp must be added by authorized personnel. */
final class SertifikatPdf
{
    public static function render(SertifikatPengajuan $row, bool $preview=false, ?string $pangkat=null): string
    {
        $p=$row->pengajuan;
        if (!$p) throw new \RuntimeException('Data peserta tidak tersedia.');
        if ($preview || $row->status!=='diterbitkan') {
            $d=CertificateVerification::snapshot($row,$pangkat ?? (string)$row->pejabat_pangkat);
            $d['official']=true;
            return self::make($d,true);
        }
        $record=CertificateVerification::record($row);
        if ($record) {
            $d=json_decode($record->payload,true,512,JSON_THROW_ON_ERROR);
            $d['official']=true;
            $d['qr']=CertificateVerification::url($record->token);
            return self::make($d,false);
        }
        return self::make([
            'nama'=>$p->nama,'jenis'=>$p->jenis,'nim'=>$p->nis_nim,
            'instansi'=>$p->instansi_pendidikan,
            'periode'=>self::dateLabel($p->tanggal_mulai).' s.d. '.self::dateLabel($p->tanggal_selesai),
            'nomor'=>$row->nomor_surat ?: 'BELUM DIISI',
            'tanggal'=>self::dateLabel($row->tanggal_terbit),
            'tempat'=>$row->tempat_terbit ?: 'Serang',
            'jabatan'=>$row->pejabat_jabatan ?: 'PEJABAT PENANDATANGAN',
            'pejabat'=>$row->pejabat_nama ?: 'NAMA PEJABAT',
            'nip'=>$row->pejabat_nip ?: '',
        ],$preview || $row->status!=='diterbitkan');
    }

    public static function scriptFont(): ?string
    {
        return CertificateNameFont::locate();
    }

    private static function dateLabel(?\DateTimeInterface $date): string
    {
        if (!$date) return '-';
        $months=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        return $date->format('j').' '.$months[(int)$date->format('n')-1].' '.$date->format('Y');
    }

    /** Safe ASCII download name, without internal application codes. */
    public static function filename(string $name, bool $preview=false): string
    {
        $name=(string)@iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$name);
        $name=trim((string)preg_replace('/[^A-Za-z0-9]+/','-',$name),'-');
        $name=rtrim(substr($name,0,120),'-');
        return ($preview?'Pratinjau-Sertifikat-':'Sertifikat-').($name!==''?$name:'Peserta').'.pdf';
    }

    /** Public to allow independent validation of the certificate PDF without Laravel boot. */
    public static function make(array $d, bool $draft=true): string
    {
        $ops=[];
        $rgb=function(int $r,int $g,int $b):string {return sprintf('%.3f %.3f %.3f', $r/255,$g/255,$b/255);};
        $write=function(string $x) use (&$ops):void {$ops[]=$x;};
        $fill=function(int $r,int $g,int $b)use($rgb,$write):void{$write($rgb($r,$g,$b).' rg');};
        $stroke=function(int $r,int $g,int $b)use($rgb,$write):void{$write($rgb($r,$g,$b).' RG');};
        $encode=function(string $value):string {
            $value=preg_replace('/[\x00-\x1F\x7F]/u',' ',trim($value))??'';
            return (string)@iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$value);
        };
        /* Standard PDF font metrics, in thousandths of an em, for exact alignment. */
        $widths=[1=>[761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,761,556,0,222,556,333,1000,556,556,333,1000,667,333,1000,0,611,0,0,222,222,333,333,350,556,1000,333,1000,500,333,944,0,500,667,278,333,556,556,556,556,260,556,333,737,370,556,584,333,737,333,400,584,333,333,333,556,537,278,333,333,365,556,834,834,834,611,667,667,667,667,667,667,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,500,556,556,556,556,278,278,278,278,556,556,556,556,556,556,556,584,611,556,556,556,556,500,556,500],2=>[761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,250,333,555,500,500,1000,833,278,333,333,500,570,250,333,250,278,500,500,500,500,500,500,500,500,500,500,333,333,570,570,570,500,930,722,667,722,722,667,611,778,778,389,500,778,667,944,722,778,611,778,722,556,667,722,722,1000,722,722,667,333,278,333,581,500,333,500,556,444,556,444,333,500,556,278,333,556,278,833,556,500,556,556,444,389,333,556,500,722,500,500,444,394,220,394,520,761,500,0,333,500,500,1000,500,500,333,1000,556,333,1000,0,667,0,0,333,333,500,500,350,500,1000,333,1000,389,333,722,0,444,722,250,333,500,500,500,500,220,500,333,747,300,500,570,333,747,333,400,570,300,300,333,556,540,250,333,300,330,500,750,750,750,500,722,722,722,722,722,722,1000,722,667,667,667,667,389,389,389,389,722,722,778,778,778,778,778,570,778,722,722,722,722,722,611,556,500,500,500,500,500,500,722,444,444,444,444,444,278,278,278,278,500,556,500,500,500,500,500,570,500,556,556,556,556,500,556,500]];
        $widths[3]=[500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,250,333,420,500,500,833,778,214,333,333,500,675,250,333,250,278,500,500,500,500,500,500,500,500,500,500,333,333,675,675,675,500,920,611,611,667,722,611,611,722,722,333,444,667,556,833,667,722,611,722,611,500,556,722,611,833,611,556,556,389,278,389,422,500,333,500,500,444,500,444,278,500,500,278,278,444,278,722,500,500,500,500,389,389,278,500,444,667,444,444,389,400,275,400,541,350,500,350,333,500,556,889,500,500,333,1000,500,333,944,350,556,350,350,333,333,556,556,350,500,889,333,980,389,333,667,350,389,556,250,389,500,500,500,500,275,500,333,760,276,500,675,333,760,333,400,675,300,300,333,500,523,250,333,300,310,500,750,750,750,500,611,611,611,611,611,611,889,667,611,611,611,611,333,333,333,333,722,667,722,722,722,722,722,675,722,722,722,722,722,556,611,500,500,500,500,500,500,500,667,444,444,444,444,444,278,278,278,278,500,500,500,500,500,500,500,675,500,500,500,500,500,444,500,444];
        $widths[4]=[500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,500,250,333,408,500,500,833,778,180,333,333,500,564,250,333,250,278,500,500,500,500,500,500,500,500,500,500,278,278,564,564,564,444,921,722,667,667,722,611,556,722,722,333,389,722,611,889,722,722,556,722,667,556,611,722,722,944,722,722,611,333,278,333,469,500,333,444,500,444,500,444,333,500,500,278,278,500,278,778,500,500,500,500,333,389,278,500,500,722,500,500,444,480,200,480,541,350,500,350,333,500,444,1000,500,500,333,1000,556,333,889,350,611,350,350,333,333,444,444,350,500,1000,333,980,389,333,722,350,444,722,250,333,500,500,500,500,200,500,333,760,276,500,564,333,760,333,400,564,300,300,333,500,453,250,333,300,310,500,750,750,750,444,722,722,722,722,722,722,889,667,611,611,611,611,333,333,333,333,722,722,722,722,722,722,722,564,722,722,722,722,722,722,556,500,444,444,444,444,444,444,667,444,444,444,444,444,278,278,278,278,500,500,500,500,500,500,500,564,500,500,500,500,500,500,500,500];
        $text=function(string $value,float $x,float $y,float $size=12,bool $bold=false,bool $center=false,float $limit=660,?int $fontOverride=null)use($write,$encode,$widths):void {
            $v=$encode($value); $font=$fontOverride??($bold?2:1);
            $units=0;foreach(str_split($v) as $ch){$units+=$widths[$font][ord($ch)];}
            $w=$units*$size/1000;
            if($w>$limit){$size*=$limit/$w;$w=$limit;}
            if($center)$x-=$w/2;
            $v=str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$v);
            $write(sprintf('BT /F%d %.3F Tf %.2F %.2F Td (%s) Tj ET',$font,$size,$x,$y,$v));
        };
        $measure=function(string $value,int $font)use($encode,$widths):float {
            $units=0;foreach(str_split($encode($value)) as $ch){$units+=$widths[$font][ord($ch)];}
            return $units/1000;
        };
        $fitTwo=function(string $value,int $font,float $max,float $preferred,float $twoMax,float $threshold)use($measure):array {
            $value=trim(preg_replace('/\s+/u',' ',$value)??$value);
            $width=$measure($value,$font);
            $size=min($preferred,$max/max(0.01,$width));$lines=[$value];
            if($size<$threshold){
                $words=explode(' ',$value);
                for($i=1;$i<count($words);$i++){
                    $a=implode(' ',array_slice($words,0,$i));$b=implode(' ',array_slice($words,$i));
                    $candidate=min($twoMax,$max/max(0.01,$measure($a,$font),$measure($b,$font)));
                    if($candidate>$size+0.01){$size=$candidate;$lines=[$a,$b];}
                }
            }
            return [$lines,$size];
        };
        $nameFont=null;
        if (!empty($d['official'])) {
            $write('q 842 0 0 595 0 0 cm /Im1 Do Q');
            $fill(25,25,25);
            $text('NOMOR: '.($d['nomor']?:'BELUM DIISI'),421,338.1,10.5,true,true,660);
            $font=self::scriptFont();
            if($font!==null){
                try{$nameFont=(new CertificateNameFont($font))->layout((string)$d['nama']);}
                catch(\Throwable $e){if(function_exists('logger'))logger()->warning('Font kaligrafi sertifikat tidak mendukung nama peserta.');}
            }
            if($nameFont){$write($nameFont['op']);}
            else{if($font===null&&function_exists('logger'))logger()->warning('Font kaligrafi sertifikat tidak tersedia.');[$lines,$size]=$fitTwo((string)$d['nama'],3,465,43,25,29);
                foreach($lines as $i=>$line){$y=count($lines)===1?246:246+(1-$i)*($size+3)-3;$text($line,421,$y,$size,false,true,465,3);}}
            $stroke(45,45,45);$write('0.45 w 186 230.5 m 673 230.5 l S');
            $body1='Telah melaksanakan kegiatan '.str_replace(' (PKL)','',(string)$d['jenis']).' di lingkungan Komisi Pemilihan Umum Provinsi';
            $body2='Banten terhitung sejak tanggal '.$d['mulai'].' s.d. '.$d['selesai'].'.';
            if($measure($body1,4)*15>710||$measure($body2,4)*15>690){
                [$lines,$bodySize]=$fitTwo($body1.' '.$body2,4,690,15,15,15.1);
                foreach($lines as $i=>$line)$text($line,421,203.5-$i*17.6,$bodySize,false,true,690,4);
            }else{
                $text($body1,421,203.5,15,false,true,710,4);
                $text($body2,421,185.9,15,false,true,690,4);
            }
            $text($d['tempat'].', '.$d['tanggal'],421,150.1,11,false,true,500,4);
            if (!$draft && !empty($d['qr'])) {
                $matrix=CertificateQr::matrix($d['qr']);$n=count($matrix);$edge=68.0;$unit=$edge/($n+8);$x=421-$edge/2;$y=48;
                $fill(255,255,255);$write(sprintf('%.3f %.3f %.3f %.3f re f',$x,$y,$edge,$edge));
                $fill(0,0,0);
                foreach($matrix as $r=>$line)foreach($line as $c=>$dark)if($dark)$write(sprintf('%.3f %.3f %.3f %.3f re',$x+($c+4)*$unit,$y+($n+3-$r)*$unit,$unit,$unit));
                $write('f');
                $logoModules=11;
                $centerX=$x+$edge/2;$centerY=$y+$edge/2;
                $blank=$logoModules*$unit;
                $fill(255,255,255);
                $write(sprintf('%.3F %.3F %.3F %.3F re f',$centerX-$blank/2,$centerY-$blank/2,$blank,$blank));
                $logoHeight=9*$unit;$logoWidth=$logoHeight*147/165;
                $write(sprintf('q %.3F 0 0 %.3F %.3F %.3F cm /QrLogo Do Q',$logoWidth,$logoHeight,$centerX-$logoWidth/2,$centerY-$logoHeight/2));
            } else {
                $fill(139,18,39);$text('DRAF - BELUM DITERBITKAN',421,82,10,true,true,240);
            }
            $fill(25,25,25);
            $signer=$d['pejabat']?:'Nama Sekretaris';$rank=(string)($d['pangkat']??'');
            [$signLines,$signSize]=$fitTwo($signer,4,350,11,9,9);
            [$rankLines,$rankSize]=$fitTwo($rank,4,350,9,8,7.5);
            if(count($signLines)===1&&count($rankLines)===1){
                $text($signer,421,43.1,11,false,true,350,4);
                if($rank!=='')$text($rank,421,32.5,9,false,true,350,4);
                if(!empty($d['nip']))$text('NIP. '.$d['nip'],421,22.4,9,false,true,350,4);
            }else{
                $count=count($signLines)+($rank!==''?count($rankLines):0)+(!empty($d['nip'])?1:0);
                $step=min(10.0,29.0/max(1,$count-1));$y=43.1;
                foreach($signLines as $line){$text($line,421,$y,min(8.5,$signSize,$step-0.8),false,true,350,4);$y-=$step;}
                if($rank!=='')foreach($rankLines as $line){$text($line,421,$y,min(8,$rankSize,$step-0.8),false,true,350,4);$y-=$step;}
                if(!empty($d['nip']))$text('NIP. '.$d['nip'],421,$y,min(7.5,$step-0.8),false,true,350,4);
            }
        } else {
        $fill(255,255,255);$write('0 0 842 595 re f');
        
        $stroke(153,24,45);$write('1.4 w 22 22 798 551 re S');
        $stroke(182,151,89);$write('0.65 w 28 28 786 539 re S');
        $fill(139,18,39);
        $write('22 573 m 172 573 l 139 556 l 39 556 l 39 460 l 22 426 l h f');
        $write('820 22 m 670 22 l 703 39 l 803 39 l 803 135 l 820 169 l h f');
        $fill(182,151,89);
        $write('172 573 m 198 573 l 161 553 l 143 553 l h f');
        $write('670 22 m 644 22 l 681 42 l 699 42 l h f');
        $write('q 50 0 0 57.81 396 484 cm /Im1 Do Q');
        $fill(40,42,46);
        $text('KOMISI PEMILIHAN UMUM',421,465,14,true,true);
        $text('PROVINSI BANTEN',421,448,12,true,true);
        $stroke(182,151,89);$write('0.8 w 328 434 m 514 434 l S');
        $fill(139,18,39);$text('SERTIFIKAT',421,394,38,true,true);
        $fill(76,77,79);$text('Nomor: '.(string)($d['nomor']??'-'),421,373,11,false,true,650);
        $text('Diberikan kepada',421,342,12,false,true);
        $fill(32,35,39);
        $name=(string)($d['nama']??'');
        $text(function_exists('mb_strtoupper')?mb_strtoupper($name,'UTF-8'):strtoupper($name),421,307,33,true,true,690);
        $stroke(182,151,89);$write('0.75 w 205 291 m 637 291 l S');
        $fill(76,77,79);
        $text('NIS / NIM: '.(string)($d['nim']??'-'),421,273,11,false,true,650);
        $text((string)($d['instansi']??'-'),421,256,12,false,true,690);
        $fill(40,42,46);
        $jenis=(string)($d['jenis']??'Magang / PKL');
        if(strcasecmp($jenis,'PKL')===0)$jenis='Praktik Kerja Lapangan (PKL)';
        $text('Atas partisipasi dan penyelesaian kegiatan '.$jenis,421,223,13,false,true);
        $text('di Komisi Pemilihan Umum Provinsi Banten',421,205,13,false,true);
        $text('pada periode '.(string)($d['periode']??'-'),421,187,13,false,true);
        /* Space for authorized signature and stamp; no fabricated endorsement. */
        $text((string)($d['tempat']??'Serang').', '.(string)($d['tanggal']??'-'),601,151,11,false,true,345);
        $text((string)($d['jabatan']??'Pejabat Penandatangan'),601,133,12,true,true,345);
        $stroke(140,140,140);$write('0.55 w 499 76 m 703 76 l S');
        $fill(32,35,39);$text((string)($d['pejabat']??'Nama Pejabat'),601,60,12,true,true,345);
        if(trim((string)($d['nip']??''))!=='')$text('NIP. '.(string)$d['nip'],601,44,10,false,true,345);
        if($draft){$fill(139,18,39);$text('DRAF - BELUM DITERBITKAN',240,68,11,true,true,320);}
        }
        $write('');
        $stream=implode("\n",$ops)."\n";
        $logo=public_path(!empty($d['official'])?'images/sertifikat-sdm-v683.jpg':'images/logo-kpu-sertifikat-v650.jpg');
        if(!is_file($logo)) throw new \RuntimeException('Logo KPU belum tersedia.');
        $meta=getimagesize($logo);
        if(!$meta || ($meta[2]??0)!==IMAGETYPE_JPEG) throw new \RuntimeException('Format logo PDF tidak sesuai.');
        $img=file_get_contents($logo);
        if($img===false) throw new \RuntimeException('Logo tidak dapat dibaca.');
        $objects=[];
        $objects[1]='<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2]='<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $extra='';
        if(!empty($d['official']))$extra.=' /QrLogo 10 0 R';
        $fontExtra=$nameFont?' /F5 11 0 R':'';
        $objects[3]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 8 0 R /F4 9 0 R'.$fontExtra.' >> /XObject << /Im1 6 0 R'.$extra.' >> >> /Contents 7 0 R >>';
        $objects[4]='<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[5]='<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>';
        $objects[6]='<< /Type /XObject /Subtype /Image /Width '.$meta[0].' /Height '.$meta[1].' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($img)." >>\nstream\n".$img."\nendstream";
        $objects[7]='<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
        $objects[8]='<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic /Encoding /WinAnsiEncoding >>';
        $objects[9]='<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>';
        if(!empty($d['official'])){
            $logoPath=public_path('images/logo-qr-kpu-v6831.jpg');
            $meta=getimagesize($logoPath);$bytes=file_get_contents($logoPath);
            if(!$meta||$meta[2]!==IMAGETYPE_JPEG||$bytes===false)throw new \RuntimeException('Logo QR KPU tidak tersedia.');
            $objects[10]='<< /Type /XObject /Subtype /Image /Width '.$meta[0].' /Height '.$meta[1].' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($bytes)." >>\nstream\n".$bytes."\nendstream";
        }
        if($nameFont)foreach($nameFont['objects'] as $id=>$obj)$objects[$id]=$obj;
        $pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offsets=[0];$size=count($objects)+1;
        for($i=1;$i<$size;$i++){$offsets[$i]=strlen($pdf);$pdf.="$i 0 obj\n".$objects[$i]."\nendobj\n";}
        $xref=strlen($pdf);$pdf.="xref\n0 $size\n0000000000 65535 f \n";
        for($i=1;$i<$size;$i++)$pdf.=sprintf('%010d 00000 n ', $offsets[$i])."\n";
        $pdf.="trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
        return $pdf;
    }
}

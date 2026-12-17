<?php
namespace App\Services;

final class CertificateNameFont
{
    private string $bytes;
    private array $tables=[];
    private int $units;
    private int $glyphs;
    private int $metrics;
    private int $cmap;
    private string $family;

    private function u16(int $p): int { return unpack('n',substr($this->bytes,$p,2))[1]; }
    private function s16(int $p): int { $v=$this->u16($p); return $v>=32768?$v-65536:$v; }
    private function u32(int $p): int { return unpack('N',substr($this->bytes,$p,4))[1]; }
    private function t(string $name): int { return $this->tables[$name][0]; }

    public function __construct(string $path)
    {
        $bytes=file_get_contents($path);
        if(!is_string($bytes)||strlen($bytes)<1000||strlen($bytes)>8000000||substr($bytes,0,4)!=="\0\1\0\0")throw new \RuntimeException('Font TrueType tidak valid.');
        $this->bytes=$bytes;
        $count=$this->u16(4);
        if($count<1||$count>100||12+16*$count>strlen($bytes))throw new \RuntimeException('Direktori font tidak valid.');
        for($i=0;$i<$count;$i++){
            $p=12+16*$i;$o=$this->u32($p+8);$l=$this->u32($p+12);
            if($o+$l>strlen($bytes))throw new \RuntimeException('Tabel font tidak valid.');
            $this->tables[substr($bytes,$p,4)]=[$o,$l];
        }
        foreach(['head'=>54,'hhea'=>36,'maxp'=>6,'hmtx'=>4,'cmap'=>4,'loca'=>4,'glyf'=>1,'OS/2'=>10,'name'=>6] as $tag=>$len)if(($this->tables[$tag][1]??0)<$len)throw new \RuntimeException('Tabel font tidak lengkap: '.$tag);
        $flags=$this->u16($this->t('OS/2')+8);
        if($flags&0x0202)throw new \RuntimeException('Lisensi font tidak mengizinkan embedding outline PDF.');
        $this->units=$this->u16($this->t('head')+18);
        $this->glyphs=$this->u16($this->t('maxp')+4);
        $this->metrics=$this->u16($this->t('hhea')+34);
        if($this->units<16||$this->glyphs<2||$this->metrics<1||$this->metrics>$this->glyphs||$this->tables['hmtx'][1]<$this->metrics*4)throw new \RuntimeException('Metrik font tidak valid.');
        $base=$this->t('cmap');$limit=$base+$this->tables['cmap'][1];$best=-1;
        for($i=0,$n=$this->u16($base+2);$i<$n&&$base+4+8*($i+1)<=$limit;$i++){
            $r=$base+4+8*$i;$platform=$this->u16($r);$encoding=$this->u16($r+2);$o=$base+$this->u32($r+4);
            if($o+8>$limit||!in_array($platform,[0,3],true)||($platform===3&&!in_array($encoding,[1,10],true)))continue;
            $format=$this->u16($o);$rank=$format===12?2:($format===4?1:0);
            if($rank>$best&&$rank>0){$len=$format===12?$this->u32($o+4):$this->u16($o+2);if($o+$len<=$limit){$this->cmap=$o;$best=$rank;}}
        }
        if($best<1)throw new \RuntimeException('Pemetaan Unicode font tidak tersedia.');
        $base=$this->t('name');$end=$base+$this->tables['name'][1];$this->family='CertificateScript';
        for($i=0,$n=$this->u16($base+2);$i<$n&&$base+6+12*($i+1)<=$end;$i++){
            $p=$base+6+12*$i;
            if($this->u16($p+6)!==6)continue;
            $l=$this->u16($p+8);$o=$base+$this->u16($base+4)+$this->u16($p+10);
            if($o+$l>$end)continue;
            $v=substr($bytes,$o,$l);if(in_array($this->u16($p),[0,3],true))$v=(string)iconv('UTF-16BE','UTF-8',$v);
            $v=preg_replace('/[^A-Za-z0-9_-]/','',$v);
            if($v!==''){$this->family=$v;break;}
        }
    }

    public function family(): string { return $this->family; }
    public static function candidates(): array
    {
        $win=rtrim((string)(getenv('WINDIR')?:'C:/Windows'),'/\\');
        $local=(string)getenv('LOCALAPPDATA');
        return array_filter([
            $win.'/Fonts/ITCEDSCR.TTF',
            $local!==''?$local.'/Microsoft/Windows/Fonts/ITCEDSCR.TTF':null,
            storage_path('app/private/certificate-fonts/EdwardianScriptITC.ttf'),
            storage_path('app/private/certificate-fonts/GreatVibes-Regular.ttf'),
        ]);
    }
    public static function locate(): ?string
    {
        foreach(self::candidates() as $path){
            if(!is_file($path)||!is_readable($path))continue;
            try{$font=new self($path);if(!preg_match('/EdwardianScript|GreatVibes/i',$font->family()))continue;$font->layout('ABCDEFGHIJKLMNOPQRSTUVWXYZ abcdefghijklmnopqrstuvwxyz');return $path;}catch(\Throwable $e){}
        }
        return null;
    }

    private function gid(int $cp): int
    {
        $p=$this->cmap;
        if($this->u16($p)===12){
            $lo=0;$hi=$this->u32($p+12)-1;
            while($lo<=$hi){$i=intdiv($lo+$hi,2);$o=$p+16+$i*12;$a=$this->u32($o);$b=$this->u32($o+4);if($cp<$a)$hi=$i-1;elseif($cp>$b)$lo=$i+1;else return $this->u32($o+8)+$cp-$a;}return 0;
        }
        if($cp>65535)return 0;
        $n=intdiv($this->u16($p+6),2);$end=$p+14;$start=$end+2*$n+2;$delta=$start+2*$n;$range=$delta+2*$n;
        for($i=0;$i<$n;$i++){
            if($cp>$this->u16($end+2*$i))continue;
            $a=$this->u16($start+2*$i);if($cp<$a)return 0;
            $d=$this->s16($delta+2*$i);$r=$range+2*$i;$off=$this->u16($r);
            if($off===0)return ($cp+$d)&65535;
            $g=$this->u16($r+$off+2*($cp-$a));return $g===0?0:($g+$d)&65535;
        }
        return 0;
    }
    private function scaled(int $v): int { return (int)round($v*1000/$this->units); }
    private function box(int $gid): ?array
    {
        $long=$this->s16($this->t('head')+50)===1;$stride=$long?4:2;$p=$this->t('loca')+$gid*$stride;
        $a=$long?$this->u32($p):2*$this->u16($p);$b=$long?$this->u32($p+$stride):2*$this->u16($p+$stride);
        if($b-$a<10)return null;$o=$this->t('glyf')+$a;
        return array_map(fn($k)=>$this->scaled($this->s16($o+$k)),[2,4,6,8]);
    }
    public function layout(string $name): array
    {
        $name=trim(preg_replace('/[\x00-\x1F\x7F\s]+/u',' ',$name)??'');
        $utf=iconv('UTF-8','UTF-16BE',$name);
        if($utf===false||$utf===''||strlen($utf)>1000)throw new \RuntimeException('Nama peserta tidak valid.');
        $code=unpack('n*',$utf);$map=[0=>0];$widths=[];$unicode=[];$cidByCp=[];$hex='';$glyphRun=[];
        for($i=1;$i<=count($code);$i++){
            $cp=$code[$i];$uni=sprintf('%04X',$cp);
            if($cp>=0xD800&&$cp<=0xDBFF&&isset($code[$i+1])){$low=$code[++$i];$uni.=sprintf('%04X',$low);$cp=0x10000+(($cp-0xD800)<<10)+$low-0xDC00;}
            $gid=$this->gid($cp);if($gid<1||$gid>=$this->glyphs)throw new \RuntimeException('Font kaligrafi tidak mendukung salah satu huruf nama.');
            $w=$this->scaled($this->u16($this->t('hmtx')+4*min($gid,$this->metrics-1)));
            if(!isset($cidByCp[$cp])){$cid=count($map);$cidByCp[$cp]=$cid;$map[$cid]=$gid;$widths[]=$w;$unicode[$cid]=$uni;}
            $glyphRun[]=['hex'=>sprintf('%04X',$cidByCp[$cp]),'box'=>$this->box($gid),'width'=>$w,'space'=>$cp===32];
        }
        $measure=static function(array $run): array {
            $x=0;$xmin=INF;$ymin=INF;$xmax=-INF;$ymax=-INF;$hex='';
            foreach($run as $g){
                $hex.=$g['hex'];$b=$g['box'];
                if($b){$xmin=min($xmin,$x+$b[0]);$xmax=max($xmax,$x+$b[2]);$ymin=min($ymin,$b[1]);$ymax=max($ymax,$b[3]);}
                $x+=$g['width'];
            }
            if(!is_finite($xmin)||$xmax<=$xmin||$ymax<=$ymin)throw new \RuntimeException('Outline nama tidak tersedia.');
            return ['hex'=>$hex,'xmin'=>$xmin,'xmax'=>$xmax,'ymin'=>$ymin,'ymax'=>$ymax,'w'=>$xmax-$xmin,'h'=>$ymax-$ymin];
        };
        $one=$measure($glyphRun);$lines=[$one];
        $size=min(54.0,480000/$one['w'],51000/$one['h']);
        if($size<30.0){
            $best=$size;
            foreach($glyphRun as $i=>$g){
                if(!$g['space']||$i===0||$i===count($glyphRun)-1)continue;
                $a=$measure(array_slice($glyphRun,0,$i));$b=$measure(array_slice($glyphRun,$i+1));
                $candidate=min(54.0,480000/max($a['w'],$b['w']),46000/($a['h']+$b['h']));
                if($candidate>$best+0.01){$best=$candidate;$lines=[$a,$b];}
            }
            $size=$best;
        }
        $size=floor($size*1000)/1000;
        $total=array_sum(array_column($lines,'h'))*$size/1000+(count($lines)-1)*5;
        $top=235+$total;$op=[];
        foreach($lines as $line){
            $px=421-($line['xmin']+$line['xmax'])*$size/2000;
            $py=$top-$line['ymax']*$size/1000;
            $op[]=sprintf('q 0 0 0 rg 0 0 0 RG 0.30 w 1 j BT 2 Tr /F5 %.3F Tf %.3F %.3F Td <%s> Tj ET Q',$size,$px,$py,$line['hex']);
            $top-=$line['h']*$size/1000+5;
        }
        $head=$this->t('head');$bbox=implode(' ',array_map(fn($k)=>$this->scaled($this->s16($head+$k)),[36,38,40,42]));
        $ascent=$this->scaled($this->s16($this->t('hhea')+4));$descent=$this->scaled($this->s16($this->t('hhea')+6));
        $base=$this->family;$data=gzcompress($this->bytes);$mapping=pack('n*',...array_values($map));
        $cmap="/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n/CMapName /CertificateNameUnicode def\n/CMapType 2 def\n1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n";
        foreach(array_chunk($unicode,100,true) as $chunk){$cmap.=count($chunk)." beginbfchar\n";foreach($chunk as $cid=>$u)$cmap.=sprintf('<%04X> <%s>',$cid,$u)."\n";$cmap.="endbfchar\n";}$cmap.="endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend\n";
        $stream=static fn(string $s,string $props='')=>'<< /Length '.strlen($s).' '.$props." >>\nstream\n".$s."\nendstream";
        return ['op'=>implode("\n",$op),'objects'=>[
            11=>'<< /Type /Font /Subtype /Type0 /BaseFont /'.$base.' /Encoding /Identity-H /DescendantFonts [12 0 R] /ToUnicode 16 0 R >>',
            12=>'<< /Type /Font /Subtype /CIDFontType2 /BaseFont /'.$base.' /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor 13 0 R /CIDToGIDMap 15 0 R /DW 1000 /W [1 ['.implode(' ',$widths).']] >>',
            13=>'<< /Type /FontDescriptor /FontName /'.$base.' /Flags 4 /FontBBox ['.$bbox.'] /ItalicAngle -15 /Ascent '.$ascent.' /Descent '.$descent.' /CapHeight '.$ascent.' /StemV 80 /FontFile2 14 0 R >>',
            14=>$stream($data,'/Filter /FlateDecode /Length1 '.strlen($this->bytes)),15=>$stream($mapping),16=>$stream($cmap),
        ]];
    }
}

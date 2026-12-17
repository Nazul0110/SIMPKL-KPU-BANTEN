<?php

namespace App\Services;

final class LaporanXlsx
{
    private static function xml($value): string
    {
        $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string)$value) ?? '';
        if (function_exists('mb_substr')) $text = mb_substr($text, 0, 32767);
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function col(int $n): string
    {
        $s='';
        while ($n>0) { $n--; $s=chr(65+$n%26).$s; $n=intdiv($n,26); }
        return $s;
    }

    private static function sheet(array $rows, array $widths, array $options): string
    {
        $last = self::col(count($widths));
        $header = $options['header'] ?? 0;
        $end = count($rows);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $s = $xml.'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><dimension ref="A1:'.$last.$end.'"/><sheetViews><sheetView showGridLines="0" zoomScale="100" workbookViewId="0">';
        if ($header) {
            $freeze = $options['freeze'] ?? 0;
            $cell = self::col($freeze+1).($header+1);
            $pane = $freeze ? 'bottomRight' : 'bottomLeft';
            $s .= '<pane '.($freeze?'xSplit="'.$freeze.'" ':'').'ySplit="'.$header.'" topLeftCell="'.$cell.'" activePane="'.$pane.'" state="frozen"/><selection pane="'.$pane.'" activeCell="'.$cell.'" sqref="'.$cell.'"/>';
        }
        $s .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="19"/><cols>';
        foreach ($widths as $i=>$w) $s .= '<col min="'.($i+1).'" max="'.($i+1).'" width="'.$w.'" customWidth="1"/>';
        $s .= '</cols><sheetData>';
        $merges = $options['merges'] ?? [];
        $full = $options['full'] ?? [1,2,3,4];
        foreach ($full as $n) $merges[] = 'A'.$n.':'.$last.$n;
        foreach ($rows as $i=>$row) {
            $n = $i+1;
            $total = $n === ($options['total'] ?? -1);
            $height = match(true) {$n===1=>26,$n===2=>25,$n===$header=>34,$total=>25,in_array($n,$full,true)=>22,default=>22};
            foreach ($row as $j=>$v) {
                if (!is_string($v)) continue;
                $w = in_array($n,$full,true) ? array_sum($widths) : ($options['mergedWidths'][$n][$j] ?? $widths[$j] ?? 18);
                $len = function_exists('mb_strlen') ? mb_strlen($v) : strlen($v);
                $lines = 0;
                foreach (explode("\n",$v) as $line) $lines += max(1,(int)ceil((function_exists('mb_strlen')?mb_strlen($line):strlen($line))/max(1,$w-3)));
                $height = max($height,min(400,15*$lines+8));
            }
            $s .= '<row r="'.$n.'" ht="'.$height.'" customHeight="1">';
            foreach ($row as $j=>$v) {
                $id = ($n>$header && $header && in_array($j,$options['id']??[],true)) || in_array($n,$options['identityRows']??[],true);
                $numeric = is_int($v)||(is_float($v)&&is_finite($v));
                $pct = ($header && $n>$header && in_array($j,$options['percent']??[],true)) || in_array($n,$options['percentRows']??[],true) && $j===1;
                $style = match(true) {$n===1=>8,$n===2=>9,$n===$header=>1,$total=>$pct?13:12,in_array($n,$full,true)=>10,isset($options['styles'][$n][$j])=>$options['styles'][$n][$j],$id=>3,$numeric=>$pct?6:4,default=>2};
                if ($header && $n>$header && !$total && in_array($j,$options['date']??[],true) && is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)) {
                    $dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$v,new \DateTimeZone('UTC'));
                    if ($dt && $dt->format('Y-m-d')===$v && $v>='1900-03-01') {$v=(int)(($dt->getTimestamp()-strtotime('1899-12-30 UTC'))/86400);$numeric=true;$style=7;}
                }
                $ref=self::col($j+1).$n;
                $s .= $numeric&&!$id&&$n!==$header?'<c r="'.$ref.'" s="'.$style.'"><v>'.$v.'</v></c>':'<c r="'.$ref.'" t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'.self::xml($v).'</t></is></c>';
            }
            $s .= '</row>';
        }
        $s .= '</sheetData>';
        if ($header && ($options['filter']??false)) $s .= '<autoFilter ref="A'.$header.':'.$last.($end-(isset($options['total'])?1:0)).'"/>';
        if ($merges) {$s.='<mergeCells count="'.count($merges).'">';foreach($merges as $m)$s.='<mergeCell ref="'.$m.'"/>';$s.='</mergeCells>';}
        $s .= '<pageMargins left="0.35" right="0.35" top="0.45" bottom="0.5" header="0.2" footer="0.2"/><pageSetup orientation="'.($options['orientation']??'landscape').'" paperSize="8" fitToWidth="'.($options['printWidth']??1).'" fitToHeight="0"/><headerFooter><oddFooter>&amp;L KPU Provinsi Banten&amp;R Halaman &amp;P / &amp;N</oddFooter></headerFooter></worksheet>';
        return $s;
    }

    private static function title(string $title, string $scope, string $date): array
    {
        return [['KOMISI PEMILIHAN UMUM PROVINSI BANTEN'],[$title],[$scope],['Dicetak: '.$date.' WIB']];
    }

    private static function chunks(string $text): array
    {
        if ($text === '') return [''];
        $lines = explode("\n",$text); $out=[]; $part=''; $used=0;
        foreach ($lines as $i=>$line) {
            $chars=preg_split('//u',$line,-1,PREG_SPLIT_NO_EMPTY);
            if ($chars===false) $chars=str_split($line);
            $segments=array_chunk($chars,850);
            if (!$segments) $segments=[[]];
            foreach ($segments as $k=>$seg) {
                $piece=implode('',$seg).(($k===count($segments)-1 && $i<count($lines)-1)?"\n":'');
                $cost=max(1,(int)ceil(count($seg)/48));
                if ($used+$cost>20 && $part!=='') {$out[]=$part;$part='';$used=0;}
                $part.=$piece;$used+=$cost;
            }
        }
        if ($part!=='' || !$out) $out[]=$part;
        return $out;
    }

    public static function build(array $rows, array $context = []): string
    {
        $xml='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $date=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Jakarta')))->format('d/m/Y H:i');
        $individual=($rows[0][0]??'')==='Peserta' && ($rows[1][0]??'')==='NIM/NISN';
        $sheets=[];
        if ($individual) {
            $header=null;
            foreach ($rows as $i=>$row) if (($row[0]??'')==='Tanggal' && ($row[1]??'')==='Hari') {$header=$i;break;}
            if ($header===null) throw new \InvalidArgumentException('Rincian laporan tidak tersedia.');
            $scope=(string)($rows[0][1]??'').' | '.(string)($rows[4][1]??'');
            $summary=self::title('REKAP KEHADIRAN INDIVIDU',$scope,$date);
            $opts=['orientation'=>'portrait','merges'=>[],'styles'=>[],'mergedWidths'=>[],'identityRows'=>[],'percentRows'=>[],'full'=>[1,2,3,4,5]];
            $summary[]=['IDENTITAS PESERTA'];
            foreach (array_slice($rows,0,$header) as $r) {
                if (count($r)<2) continue;
                if ($r[0]==='Hari Kerja') { $summary[]=['RINGKASAN KEHADIRAN']; $opts['full'][]=count($summary); }
                $summary[]=[$r[0],$r[1]]; $n=count($summary);
                $opts['merges'][]='B'.$n.':D'.$n;
                $opts['mergedWidths'][$n]=[1=>54];
                $opts['styles'][$n]=[0=>5,1=>($r[0]==='NIM/NISN'?3:2)];
                if ($r[0]==='NIM/NISN') $opts['identityRows'][]=$n;
                if ($r[0]==='Persentase Hadir (%)') {$opts['styles'][$n][1]=6;$opts['percentRows'][]=$n;}
            }
            $sheets[]=['Ringkasan',$summary,[30,18,18,18],$opts];
            $attendance=self::title('RINCIAN KEHADIRAN',$scope,$date);
            $attendance[]=['Tanggal','Hari','Jam Masuk','Jam Pulang','Jadwal Pulang','Target Kompensasi','Terlambat (menit)','Kurang Waktu (menit)','Status','Keterangan','Jenis Jadwal','Status Laporan'];
            $activity=self::title('LAPORAN KEGIATAN',$scope,$date);
            $activity[]=['Tanggal','Hari','Status Kehadiran','Status Laporan','Uraian Kegiatan'];
            foreach (array_slice($rows,$header+1) as $r) {
                $r=array_pad($r,13,'');
                $attendance[]=[$r[0],$r[1],$r[2],$r[3],$r[12],$r[4],$r[5],$r[6],$r[7],$r[8],$r[10],$r[11]];
                if ((string)$r[9]!=='' || in_array($r[11],['Final','Selesai','Draf','Laporan lama'],true)) {
                    foreach(self::chunks((string)$r[9]) as $piece) $activity[]=[$r[0],$r[1],$r[7],$r[11],$piece];
                }
            }
            $sheets[]=['Kehadiran',$attendance,[12,12,10,10,11,12,11,11,14,25,17,15],['header'=>5,'date'=>[0],'filter'=>true,'freeze'=>1,'orientation'=>'landscape','printWidth'=>1]];
            if(count($activity)===5)$activity[]=['Belum ada laporan kegiatan.'];
            $sheets[]=['Laporan Kegiatan',$activity,[13,13,19,18,64],['header'=>5,'date'=>[0],'filter'=>true,'freeze'=>1,'orientation'=>'landscape','full'=>count($activity)===6&&count($activity[5])===1?[1,2,3,4,6]:[1,2,3,4]]];
        } else {
            $dates=[];$totals=array_fill(0,11,0);
            foreach(array_slice($rows,1) as $r){foreach($totals as $k=>$v)if(is_numeric($r[$k+6]??null))$totals[$k]+=$r[$k+6];foreach([4,5] as $j)if(is_string($r[$j]??null)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$r[$j]))$dates[]=$r[$j];}
            sort($dates);
            $label=static fn($d)=>implode('/',array_reverse(explode('-',$d)));
            $period=$dates?$label($dates[0]).' – '.$label(end($dates)):'—';
            $jenis=['semua'=>'Semua kegiatan','Magang'=>'Magang','PKL'=>'PKL'][$context['jenis']??'semua']??'Semua kegiatan';
            $status=['semua'=>'Semua periode','aktif'=>'Berlangsung','selesai'=>'Selesai','belum_mulai'=>'Belum mulai'][$context['periode']??'semua']??'Semua periode';
            $search=trim((string)($context['cari']??''));
            $collective=self::title('REKAP KEHADIRAN PESERTA MAGANG DAN PKL',$period.' | '.$jenis.' | '.$status.($search!==''?' | '.$search:''),$date);
            $collective[]=['Jumlah peserta: '.max(0,count($rows)-1).' | Hari dinilai: '.$totals[1].' | Hadir: '.$totals[2]];
            foreach($rows as $i=>$row)$collective[]=array_merge([$i===0?'No.':$i],$row);
            $collective[]=array_merge(['TOTAL','','','','','',''],$totals,[$totals[1]?round($totals[2]/$totals[1]*100,1):'']);
            $end=count($collective);
            $sheets[]=['Rekap Peserta',$collective,[5,24,20,10,23,12,12,9,9,8,8,8,8,10,11,12,12,13,12,15],['header'=>6,'full'=>[1,2,3,4,5],'id'=>[2],'date'=>[5,6,19],'percent'=>[18],'filter'=>true,'freeze'=>2,'orientation'=>'landscape','printWidth'=>2,'total'=>$end,'merges'=>['A'.$end.':G'.$end]]];
        }
        $types='';$sheetNodes='';$rels='';$names='';$files=[];
        foreach($sheets as $i=>[$name,$data,$widths,$options]) {
            $n=$i+1;$last=self::col(count($widths));$end=count($data);$q='&apos;'.self::xml($name).'&apos;!';
            $types.='<Override PartName="/xl/worksheets/sheet'.$n.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $sheetNodes.='<sheet name="'.self::xml($name).'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
            $rels.='<Relationship Id="rId'.$n.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$n.'.xml"/>';
            $names.='<definedName name="_xlnm.Print_Area" localSheetId="'.$i.'">'.$q.'$A$1:$'.$last.'$'.$end.'</definedName>';
            if(isset($options['header'])){$h=$options['header'];$names.='<definedName name="_xlnm.Print_Titles" localSheetId="'.$i.'">'.$q.'$'.$h.':$'.$h.((($options['printWidth']??1)>1)?','.$q.'$A:$B':'').'</definedName>';}
            $files['xl/worksheets/sheet'.$n.'.xml']=self::sheet($data,$widths,$options);
        }
        $files += [
            '[Content_Types].xml'=>$xml.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.$types.'</Types>',
            '_rels/.rels'=>$xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml'=>$xml.'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView/></bookViews><sheets>'.$sheetNodes.'</sheets><definedNames>'.$names.'</definedNames></workbook>',
            'xl/_rels/workbook.xml.rels'=>$xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'<Relationship Id="rId'.(count($sheets)+1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml'=>$xml.'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="2"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/><numFmt numFmtId="165" formatCode="0.0&quot;%&quot;"/></numFmts><fonts count="5"><font><sz val="11"/><name val="Calibri"/><color rgb="FF25374A"/></font><font><b/><sz val="11"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font><font><b/><sz val="11"/><name val="Calibri"/><color rgb="FF25374A"/></font><font><b/><sz val="12"/><name val="Calibri"/><color rgb="FF25374A"/></font><font><b/><sz val="16"/><name val="Calibri"/><color rgb="FF812329"/></font></fonts><fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF812329"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF0F3F7"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFECEFF3"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border/><border><left/><right/><top/><bottom style="thin"><color rgb="FFE0E5EB"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="14"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf><xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf><xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="165" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
        ];
        $body=''; $central='';
        foreach ($files as $name=>$data) {
            $offset=strlen($body); $crc=crc32($data); $len=strlen($data); $size=strlen($name);
            $body.=pack('VvvvvvVVVvv',0x04034b50,20,0,0,0,33,$crc,$len,$len,$size,0).$name.$data;
            $central.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,0,0,33,$crc,$len,$len,$size,0,0,0,0,0,$offset).$name;
        }
        return $body.$central.pack('VvvvvVVv',0x06054b50,0,0,count($files),count($files),strlen($central),strlen($body),0);
    }
}

<?php

namespace App\Services;

final class OperasionalXlsx
{
    private const XML = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

    private static function xml($value): string
    {
        $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value) ?? '';
        if (function_exists('mb_substr')) $text = mb_substr($text, 0, 32767, 'UTF-8');
        else $text = preg_replace('/^(.{0,32767}).*$/us', '$1', $text) ?? '';
        $text = preg_replace('/_x([0-9a-fA-F]{4})_/', '_x005F_x$1_', $text);
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function col(int $n): string
    {
        $s = '';
        while ($n > 0) { $n--; $s = chr(65 + $n % 26).$s; $n = intdiv($n, 26); }
        return $s;
    }

    private static function text(string $ref, int $style, $value): string
    {
        return '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.self::xml($value).'</t></is></c>';
    }

    private static function number(string $ref, int $style, $value): string
    {
        return '<c r="'.$ref.'" s="'.$style.'"><v>'.$value.'</v></c>';
    }

    private static function date($value): ?int
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) || $value < '1900-03-01') return null;
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));
        if (!$date || $date->format('Y-m-d') !== $value) return null;
        return (int) (($date->getTimestamp() - strtotime('1899-12-30 UTC')) / 86400);
    }

    private static function status($value): int
    {
        return match (strtolower(trim((string) $value))) {
            'aktif', 'hadir', 'tepat waktu', 'diterima', 'berhasil' => 8,
            'terlambat', 'lupa absen pulang', 'lupa absen masuk', 'menunggu izin', 'belum aktivasi', 'pulang sebelum waktu', 'belum pulang' => 9,
            'tidak hadir', 'alpa', 'ditolak', 'gagal' => 10,
            'izin', 'sakit', 'izin / sakit' => 11,
            default => 12,
        };
    }

    public static function download(string $filename, string $sheetName, string $title, array $headers, iterable $rows, array $widths, string $scope, array $dates = [], array $numbers = [], array $statuses = [], array $ids = [])
    {
        return response(self::build($sheetName, $title, $headers, $rows, $widths, $scope, $dates, $numbers, $statuses, $ids), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.xlsx"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public static function build(string $sheetName, string $title, array $headers, iterable $rows, array $widths, string $scope, array $dates = [], array $numbers = [], array $statuses = [], array $ids = []): string
    {
        if (count($headers) !== count($widths) || count($headers) < 2) throw new \InvalidArgumentException('Kolom laporan tidak sesuai.');
        $last = self::col(count($headers));
        $body = '';
        $count = 0;
        foreach ($rows as $row) {
            $row = array_values($row);
            if (count($row) !== count($headers) - 1) throw new \InvalidArgumentException('Data laporan tidak sesuai.');
            $count++;
            $n = $count + 9;
            $row = array_merge([$count], $row);
            $height = 19;
            $cells = '';
            foreach ($row as $j => $v) {
                $ref = self::col($j + 1).$n;
                $style = 3;
                if (in_array($j, $ids, true)) $style = 4;
                elseif (in_array($j, $statuses, true)) $style = self::status($v);
                elseif (in_array($j, $dates, true) && ($serial = self::date($v)) !== null) {
                    $cells .= self::number($ref, 6, $serial);
                    continue;
                } elseif (($j === 0 || in_array($j, $numbers, true)) && is_numeric($v) && is_finite((float) $v)) {
                    $cells .= self::number($ref, 5, 0 + $v);
                    continue;
                }
                $s = (string) ($v ?? '');
                $len = function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
                $lines = max(substr_count($s, "\n") + 1, (int) ceil($len / max(1, $widths[$j] - 3)));
                $height = max($height, min(300, 13 * $lines + 5));
                $cells .= self::text($ref, $style, $s);
            }
            $body .= '<row r="'.$n.'" ht="'.$height.'" customHeight="1">'.$cells.'</row>';
        }
        $header = 9;
        $lastRow = max(10, $count + $header);
        $topEnd = self::col(min(9, count($headers)));
        $sheet = self::XML.'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><dimension ref="A1:'.$last.$lastRow.'"/><sheetViews><sheetView showGridLines="0" zoomScale="85" workbookViewId="0">';
        if ($count) $sheet .= '<pane ySplit="9" topLeftCell="A10" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A10" sqref="A10"/>';
        else $sheet .= '<selection activeCell="A1" sqref="A1"/>';
        $sheet .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="18"/><cols>';
        foreach ($widths as $j => $w) $sheet .= '<col min="'.($j+1).'" max="'.($j+1).'" width="'.$w.'" customWidth="1"/>';
        $sheet .= '</cols><sheetData>';
        $scopeParts = explode(' | ', $scope, 2);
        $filter = $scopeParts[1] ?? '';
        $filterLength = function_exists('mb_strlen') ? mb_strlen($filter, 'UTF-8') : strlen($filter);
        $top = [
            ['KOMISI PEMILIHAN UMUM PROVINSI BANTEN', 1, 24],
            [$title, 2, 28],
            [$scopeParts[0], 0, 19],
            [$filter, 0, max(30, min(120, 14 * (int) ceil($filterLength / 110) + 8))],
            ['Dicetak: '.(new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('d/m/Y H:i').' WIB', 0, 19],
            ['', 0, 9],
            ['Jumlah data: '.$count, 14, 24],
            ['', 0, 9],
        ];
        foreach ($top as $j => [$label, $style, $height]) {
            $n = $j + 1;
            $sheet .= '<row r="'.$n.'" ht="'.$height.'" customHeight="1">'.($label === '' ? '' : self::text('A'.$n, $style, $label)).'</row>';
        }
        $sheet .= '<row r="9" ht="35" customHeight="1">';
        foreach ($headers as $j => $h) $sheet .= self::text(self::col($j+1).'9', 7, $h);
        $sheet .= '</row>'.$body;
        if (!$count) $sheet .= '<row r="10" ht="28" customHeight="1">'.self::text('A10', 0, 'Tidak ada data sesuai filter.').'</row>';
        $sheet .= '</sheetData>';
        if ($count) $sheet .= '<autoFilter ref="A9:'.$last.$lastRow.'"/>';
        $sheet .= '<mergeCells count="'.($count ? 6 : 7).'">';
        foreach ([1,2,3,4,5,7] as $n) $sheet .= '<mergeCell ref="A'.$n.':'.$topEnd.$n.'"/>';
        if (!$count) $sheet .= '<mergeCell ref="A10:'.$topEnd.'10"/>';
        $sheet .= '</mergeCells><pageMargins left="0.3" right="0.3" top="0.4" bottom="0.4" header="0.15" footer="0.15"/><pageSetup orientation="landscape" paperSize="'.(count($headers)>10?'8':'9').'" fitToWidth="1" fitToHeight="0"/></worksheet>';
        $name = self::xml($sheetName);
        $files = [
            '[Content_Types].xml'=>self::XML.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels'=>self::XML.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml'=>self::XML.'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView/></bookViews><sheets><sheet name="'.$name.'" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm.Print_Titles" localSheetId="0">&apos;'.$name.'&apos;!$9:$9</definedName><definedName name="_xlnm.Print_Area" localSheetId="0">&apos;'.$name.'&apos;!$A$1:$'.$last.'$'.$lastRow.'</definedName></definedNames></workbook>',
            'xl/_rels/workbook.xml.rels'=>self::XML.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml'=>self::styles(),
            'xl/worksheets/sheet1.xml'=>$sheet,
        ];
        $zip=''; $central='';
        foreach ($files as $path=>$data) {
            $offset=strlen($zip); $crc=crc32($data); $len=strlen($data); $size=strlen($path);
            $zip.=pack('VvvvvvVVVvv',0x04034b50,20,0,0,0,33,$crc,$len,$len,$size,0).$path.$data;
            $central.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,0,0,33,$crc,$len,$len,$size,0,0,0,0,0,$offset).$path;
        }
        return $zip.$central.pack('VvvvvVVv',0x06054b50,0,0,count($files),count($files),strlen($central),strlen($zip),0);
    }

    private static function styles(): string
    {
        $fonts = '';
        foreach ([['24364B',11,false],['24364B',12,true],['981B2B',16,true],['24364B',11,true],['187550',11,true],['94601B',11,true],['9B252E',11,true],['285B94',11,true],['5C6878',11,true]] as [$color,$size,$bold]) {
            $fonts .= '<font>'.($bold?'<b/>':'').'<sz val="'.$size.'"/><color rgb="FF'.$color.'"/><name val="Calibri"/></font>';
        }
        $fills = '<fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>';
        foreach (['F0F3F7','F6E8EB','E7F4EB','FFF3DC','FCEBEC','E8F1FC','EDF0F3','F5F7FA'] as $color) $fills .= '<fill><patternFill patternType="solid"><fgColor rgb="FF'.$color.'"/><bgColor indexed="64"/></patternFill></fill>';
        $xfs = '';
        foreach ([[0,0,0,0,'left'],[1,0,0,0,'left'],[2,0,0,0,'left'],[0,0,1,0,'left'],[0,0,1,49,'left'],[0,0,1,0,'center'],[0,0,1,164,'center'],[3,3,1,0,'center'],[4,4,1,0,'center'],[5,5,1,0,'center'],[6,6,1,0,'center'],[7,7,1,0,'center'],[8,8,1,0,'center'],[0,9,1,0,'left'],[3,2,0,0,'left']] as [$f,$fill,$border,$num,$align]) {
            $xfs .= '<xf numFmtId="'.$num.'" fontId="'.$f.'" fillId="'.$fill.'" borderId="'.$border.'" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="'.$align.'" vertical="center" wrapText="1"/></xf>';
        }
        return self::XML.'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/></numFmts><fonts count="9">'.$fonts.'</fonts><fills count="10">'.$fills.'</fills><borders count="2"><border/><border><left/><right/><top/><bottom style="thin"><color rgb="FFE0E5EB"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="15">'.$xfs.'</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }
}

<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Rekap Kehadiran Peserta</title><link rel="icon" href="{{ asset('favicon.ico') }}"><link rel="stylesheet" href="{{ asset('css/admin-report-print-v78.css') }}?v=7.8.1"></head><body>
<div class="print-tools"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
<main>
<header class="kop"><img src="{{ asset('images/logo-kpu.png') }}" alt="Logo KPU"><div><h1>KOMISI PEMILIHAN UMUM<br>PROVINSI BANTEN</h1></div></header>
<h2 class="doc-title">REKAPITULASI KEHADIRAN PESERTA MAGANG DAN PKL</h2>
<div class="meta"><span>{{ $filters['jenis']==='semua'?'Semua kegiatan':$filters['jenis'] }} · {{ ['semua'=>'Semua periode','aktif'=>'Berlangsung','selesai'=>'Selesai','belum_mulai'=>'Belum mulai'][$filters['periode']] }}@if($filters['cari']!=='') · {{ $filters['cari'] }}@endif</span><span>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}</span></div>
@php
$valid = $rows->filter(fn($entry) => $entry['rekap']['tersedia']);
$totals = [];
foreach (['hari_kerja','hari_dinilai','hadir','izin','sakit','alpa','terlambat'] as $key) $totals[$key] = $valid->sum(fn($entry) => $entry['rekap']['jumlah'][$key]);
@endphp
<table class="collective"><colgroup>@for($i=0;$i<12;$i++)<col>@endfor</colgroup><thead><tr><th>No.</th><th>Peserta</th><th>Instansi</th><th>Periode</th><th class="num">Hari Kerja</th><th class="num">Dinilai</th><th class="num">Hadir</th><th class="num">Izin</th><th class="num">Sakit</th><th class="num">Alpa</th><th class="num">Telat</th><th class="num">Hadir (%)</th></tr></thead><tbody>
@forelse($rows as $entry)
@php($u=$entry['user'])
@php($r=$entry['rekap'])
<tr><td class="num">{{ $loop->iteration }}</td><td><strong>{{ $u->name }}</strong><small>{{ $u->pengajuan?->jenis }} · {{ $u->pengajuan?->nis_nim }}</small></td><td>{{ $u->pengajuan?->instansi_pendidikan }}</td>
@if($r['tersedia'])<td>{{ $r['mulai']->format('d/m/Y') }}<small>s.d. {{ $r['selesai']->format('d/m/Y') }}</small>@if($r['mulai_digital']->gt($r['mulai']))<small>Digital: {{ $r['mulai_digital']->format('d/m/Y') }}</small>@endif</td>@foreach(['hari_kerja','hari_dinilai','hadir','izin','sakit','alpa','terlambat'] as $key)<td class="num">{{ $r['jumlah'][$key] }}</td>@endforeach<td class="num">{{ \App\Services\AdminReportPresentation::percent($r['jumlah']['hadir'],$r['jumlah']['hari_dinilai']) }}</td>
@else<td colspan="9">Periode tidak tersedia</td>@endif</tr>
@empty<tr><td colspan="12" class="empty">Tidak ada peserta.</td></tr>@endforelse
</tbody>@if($valid->isNotEmpty())<tfoot><tr><td colspan="4">Total · {{ $rows->count() }} peserta</td>@foreach($totals as $value)<td class="num">{{ $value }}</td>@endforeach<td class="num">{{ \App\Services\AdminReportPresentation::percent($totals['hadir'],$totals['hari_dinilai']) }}</td></tr></tfoot>@endif</table>

@if($valid->isNotEmpty())<div class="signature">Serang, {{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}<br>Mengetahui,<br>Pembimbing / Kasubbag<div class="signature-space"></div>(........................................)</div>@endif
</main></body></html>

<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $mode==='rekap'?'Rekap Kehadiran Individu':'Rincian Kehadiran Harian' }}</title><link rel="icon" href="{{ asset('favicon.ico') }}"><link rel="stylesheet" href="{{ asset('css/admin-report-print-v78.css') }}?v=7.8.1">@if($mode==='rekap')<style>@page{size:A4 portrait;margin:16mm 13mm 17mm;@bottom-center{content:"Halaman " counter(page) " / " counter(pages);font-size:9pt;color:#526174}}.metrics{grid-template-columns:repeat(3,minmax(0,1fr))}.discipline{grid-template-columns:repeat(3,minmax(0,1fr))}.metrics div{border-bottom:1px solid #dce2e8}</style>@endif</head><body class="{{ $mode==='rekap'?'report-portrait':'report-landscape' }}">
@php($j=$rekap['jumlah'])
<div class="print-tools"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
<main>
<header class="kop"><img src="{{ asset('images/logo-kpu.png') }}" alt="Logo KPU"><div><h1>KOMISI PEMILIHAN UMUM<br>PROVINSI BANTEN</h1></div></header>
<h2 class="doc-title">{{ $mode==='rekap'?'REKAP KEHADIRAN INDIVIDU':'RINCIAN KEHADIRAN HARIAN' }}</h2>
<div class="identity"><div><span>Nama peserta</span><strong>{{ $rekap['nama'] }}</strong></div><div><span>NIM/NISN · Jenis kegiatan</span><strong>{{ $rekap['nis_nim'] }} · {{ $rekap['jenis'] }}</strong></div><div><span>Instansi</span><strong>{{ $rekap['instansi'] }}</strong></div><div><span>Periode</span><strong>{{ $rekap['mulai']->format('d/m/Y') }} – {{ $rekap['selesai']->format('d/m/Y') }}</strong></div></div>
@if($rekap['mulai_digital']->gt($rekap['mulai']))<p style="font-size:12px;color:#526477">Rekap digital sejak {{ $rekap['mulai_digital']->format('d/m/Y') }}. Periode sebelumnya tidak dinilai.</p>@endif
<div class="meta"><strong>Kehadiran: {{ \App\Services\AdminReportPresentation::percent($j['hadir'],$j['hari_dinilai']) }}</strong><span>Dicetak: {{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}</span></div>
<div class="metrics">@foreach([['Hari Kerja','hari_kerja'],['Hari Dinilai','hari_dinilai'],['Hadir','hadir'],['Izin','izin'],['Sakit','sakit'],['Alpa','alpa']] as $m)<div><span>{{ $m[0] }}</span><strong>{{ $j[$m[1]] }}</strong></div>@endforeach</div>
<div class="metrics discipline">@foreach([['Terlambat','terlambat'],['Lupa Absen Masuk','lupa_absen_masuk'],['Pulang Sebelum Target','pulang_awal'],['Belum Absen Pulang','belum_lengkap'],['Menunggu Izin','menunggu']] as $m)<div><span>{{ $m[0] }}</span><strong>{{ $j[$m[1]] }}</strong></div>@endforeach</div>
@if($mode==='rekap')
<h3 class="section-title">Rekap Bulanan</h3>
<table class="monthly"><colgroup>@for($i=0;$i<8;$i++)<col>@endfor</colgroup><thead><tr><th>Bulan</th><th class="num">Hari Kerja</th><th class="num">Dinilai</th><th class="num">Hadir</th><th class="num">Izin</th><th class="num">Sakit</th><th class="num">Alpa</th><th class="num">Hadir (%)</th></tr></thead><tbody>
@forelse(\App\Services\AdminReportPresentation::monthly($rekap['baris']) as $bulan)<tr><td>{{ $bulan['label'] }}</td>@foreach(['hari_kerja','hari_dinilai','hadir','izin','sakit','alpa'] as $key)<td class="num">{{ $bulan[$key] }}</td>@endforeach<td class="num">{{ \App\Services\AdminReportPresentation::percent($bulan['hadir'],$bulan['hari_dinilai']) }}</td></tr>@empty<tr><td colspan="8" class="empty">Tidak ada hari kerja.</td></tr>@endforelse</tbody><tfoot><tr><td>Total</td>@foreach(['hari_kerja','hari_dinilai','hadir','izin','sakit','alpa'] as $key)<td class="num">{{ $j[$key] }}</td>@endforeach<td class="num">{{ \App\Services\AdminReportPresentation::percent($j['hadir'],$j['hari_dinilai']) }}</td></tr></tfoot></table>
@else
<h3 class="section-title">Kehadiran Harian</h3>
<table class="daily"><colgroup>@for($i=0;$i<8;$i++)<col>@endfor</colgroup><thead><tr><th>Tanggal</th><th class="num">Masuk</th><th class="num">Pulang</th><th class="num">Jadwal Pulang</th><th class="num">Target Kompensasi</th><th class="num">Telat (mnt)</th><th class="num">Kurang (mnt)</th><th>Status dan Keterangan</th></tr></thead><tbody>
@forelse($rekap['baris'] as $row)<tr><td>{{ $row['tanggal']->format('d/m/Y') }}<small>{{ $row['tanggal']->locale('id')->translatedFormat('l') }}</small>@if($row['sumber_jadwal'])<small>{{ $row['sumber_jadwal'] }}</small>@endif</td><td class="num">{{ $row['masuk'] ?? '—' }}</td><td class="num">{{ $row['pulang'] ?? '—' }}</td><td class="num">{{ $row['jadwal_pulang'] ?? '—' }}</td><td class="num">{{ $row['pulang_wajib'] ?? '—' }}</td><td class="num">{{ $row['terlambat'] ?: '—' }}</td><td class="num">{{ $row['kurang_waktu'] ?: '—' }}</td><td><strong>{{ $row['status'] }}</strong>@if($row['keterangan'])<small>{{ $row['keterangan'] }}</small>@endif<small>Laporan: {{ $row['report_status'] }}</small></td></tr>@empty<tr><td colspan="8" class="empty">Tidak ada catatan kehadiran.</td></tr>@endforelse
</tbody></table>
<h3 class="section-title">Laporan Kegiatan Harian</h3>
@php($activityRows = array_filter($rekap['baris'], fn($row) => !empty($row['laporan_kegiatan'])))
@forelse($activityRows as $row)<article class="activity"><h4>{{ $row['tanggal']->locale('id')->translatedFormat('l, d F Y') }} · {{ $row['report_status'] }}</h4><p>{{ $row['laporan_kegiatan'] }}</p></article>@empty<p class="notes">Belum ada laporan kegiatan.</p>@endforelse
@endif

<div class="signature">Serang, {{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}<br>Mengetahui,<br>Pembimbing / Kasubbag<div class="signature-space"></div>(........................................)</div>
</main></body></html>

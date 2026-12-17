@extends('layouts.dashboard')
@section('title', 'Detail Laporan Kehadiran')
@section('content')
<link rel="stylesheet" href="{{ asset('css/laporan-v29.css') }}?v=2.9.0">
<link rel="stylesheet" href="{{ asset('css/laporan-harian-v636.css') }}?v=6.3.6">
<link rel="stylesheet" href="{{ asset('css/simpkl-laporan-v6522.css') }}?v=6.5.22">
<link rel="stylesheet" href="{{ asset('css/laporan-v6904.css') }}?v=6.9.0.5.4">
<link rel="stylesheet" href="{{ asset('css/admin-report-v78.css') }}?v=7.8.1">
@php
    $j = $rekap['jumlah'];
    $hariIni = now()->timezone('Asia/Jakarta')->toDateString();
    
    $bulanan = \App\Services\AdminReportPresentation::monthly($rekap['baris']);
    $kalender = collect($rekap['baris'])->groupBy(fn($row) => $row['tanggal']->format('Y-m'));
@endphp

<div class="ar78 ar78-detail rp22-detail rp6904-detail">
  <div class="page-heading"><div><a class="ar78-back" href="{{ route('admin.laporan',request()->only(['jenis','periode','cari','page','per_halaman'])) }}">← Kembali</a><h1>Detail Laporan</h1></div></div>
  <section class="rp22-panel ar78-identity">
    <div class="ar78-head"><div><h2>{{ $rekap['nama'] }}</h2><p>{{ $rekap['jenis'] }} · {{ $rekap['nis_nim'] }}</p></div><div class="ar78-rate"><span>Kehadiran</span><strong>{{ $j['hari_dinilai'] > 0 ? number_format($j['persen_hadir'],1,',','.').'%' : '—' }}</strong></div></div>
    <div class="ar78-identity-meta"><div><span>Instansi</span><strong>{{ $rekap['instansi'] }}</strong></div><div><span>Periode</span><strong>{{ $rekap['mulai']->format('d/m/Y') }} – {{ $rekap['selesai']->format('d/m/Y') }}</strong></div></div>
@if($rekap['mulai_digital']->gt($rekap['mulai']))<p style="font-size:12px;color:#526477">Rekap digital sejak {{ $rekap['mulai_digital']->format('d/m/Y') }}. Periode sebelumnya tidak dinilai.</p>@endif
    <div class="ar78-export"><a class="rp22-btn" href="{{ route('admin.laporan.peserta.export',['peserta'=>$peserta,'format'=>'xlsx']) }}">Excel</a><a class="rp22-btn" href="{{ route('admin.laporan.peserta.export',['peserta'=>$peserta,'format'=>'print','mode'=>'rekap']) }}" target="_blank" rel="noopener">PDF Rekap</a><a class="rp22-btn rp22-primary" href="{{ route('admin.laporan.peserta.export',['peserta'=>$peserta,'format'=>'print','mode'=>'detail']) }}" target="_blank" rel="noopener">PDF Rincian</a></div>
  </section>
  <section class="rp22-panel ar78-content" id="ar78-content">
    <nav class="ar78-tabs" aria-label="Bagian laporan" hidden><button type="button" data-ar78-tab="ringkasan" aria-pressed="true">Ringkasan</button><button type="button" data-ar78-tab="kehadiran" aria-pressed="false">Kehadiran</button><button type="button" data-ar78-tab="kegiatan" aria-pressed="false">Laporan Kegiatan</button></nav>
    <div data-ar78-panel="ringkasan">
      <section class="ar78-section"><h3>Ringkasan Kehadiran</h3><div class="ar78-metrics">
        @foreach([['Hari Kerja','hari_kerja'],['Hari Dinilai','hari_dinilai'],['Hadir','hadir'],['Izin','izin'],['Sakit','sakit'],['Alpa','alpa']] as $m)<div><span>{{ $m[0] }}</span><strong>{{ $j[$m[1]] }}</strong></div>@endforeach
      </div></section>
      <section class="ar78-section"><h3>Kedisiplinan</h3><div class="ar78-discipline">
        @foreach([['Terlambat','terlambat'],['Lupa Absen Masuk','lupa_absen_masuk'],['Pulang Sebelum Target','pulang_awal'],['Belum Absen Pulang','belum_lengkap'],['Menunggu Izin','menunggu']] as $m)<div><span>{{ $m[0] }}</span><strong>{{ $j[$m[1]] }}</strong></div>@endforeach
      </div></section>
      <section class="ar78-section"><h3>Rekap Bulanan</h3>
        <div class="sr-table-wrap sr31-monthly-wrap">
            <table class="sr-table sr31-monthly-table">
                <thead><tr>
                    <th>Bulan</th><th>Hari Kerja</th><th>Dinilai</th><th>Hadir</th>
                    <th>Izin</th><th>Sakit</th><th>Alpa</th><th>Kehadiran</th>
                </tr></thead>
                <tbody>
                @forelse($bulanan as $bulan)
                    <tr>
                        <td><strong>{{ $bulan['label'] }}</strong></td>
                        <td>{{ $bulan['hari_kerja'] }}</td>
                        <td>{{ $bulan['hari_dinilai'] }}</td>
                        <td>{{ $bulan['hadir'] }}</td>
                        <td>{{ $bulan['izin'] }}</td>
                        <td>{{ $bulan['sakit'] }}</td>
                        <td>{{ $bulan['alpa'] }}</td>
                        <td><strong>{{ \App\Services\AdminReportPresentation::percent($bulan['hadir'], $bulan['hari_dinilai']) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="8">Tidak ada hari kerja dalam periode ini.</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr>
                    <td><strong>Total</strong></td>
                    <td><strong>{{ $j['hari_kerja'] }}</strong></td>
                    <td><strong>{{ $j['hari_dinilai'] }}</strong></td>
                    <td><strong>{{ $j['hadir'] }}</strong></td>
                    <td><strong>{{ $j['izin'] }}</strong></td>
                    <td><strong>{{ $j['sakit'] }}</strong></td>
                    <td><strong>{{ $j['alpa'] }}</strong></td>
                    <td><strong>{{ $j['hari_dinilai'] > 0 ? number_format($j['persen_hadir'], 1, ',', '.').'%' : '—' }}</strong></td>
                </tr></tfoot>
            </table>
        </div>

      </section>
    </div>
    <div data-ar78-panel="kehadiran">
    <section class="ar78-section" id="rp22-calendar">
        <header class="rp22-section-head"><div><h3>Kalender Kehadiran</h3></div><select id="rp22-month" aria-label="Bulan kalender">@foreach($kalender as $key=>$days)<option value="{{ $key }}" @selected($key===substr($hariIni,0,7))>{{ $days->first()['tanggal']->locale('id')->translatedFormat('F Y') }}</option>@endforeach</select></header>
        <div class="rp22-calendar-layout">
            <div>
                @foreach($kalender as $key=>$days)
                    @php($first=$days->first()['tanggal']->startOfMonth())
                    @php($byDay=$days->keyBy(fn($r)=>$r['tanggal']->day))
                    <div class="rp22-month-grid" data-month="{{ $key }}" hidden>
                        @foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $day)<span class="rp22-weekday">{{ $day }}</span>@endforeach
                        @for($i=1;$i<$first->dayOfWeekIso;$i++)<span></span>@endfor
                        @for($i=1;$i<=$first->daysInMonth;$i++)
                            @php($row=$byDay->get($i))
                            @if($row)
                                @php($tone=$row['key']==='hadir' && $row['terlambat']>0?'terlambat':$row['key'])
                                <button type="button" class="rp22-day rp22-day-{{ $tone }}" data-day="{{ $row['tanggal']->toDateString() }}" aria-pressed="false" aria-label="{{ $row['tanggal']->format('d/m/Y') }}: {{ $row['status'] }}{{ $row['terlambat']>0?' (terlambat)':'' }}">{{ $i }}</button>
                            @else<span class="rp22-day rp22-outside" title="Di luar periode">{{ $i }}</span>@endif
                        @endfor
                    </div>
                @endforeach
                <div class="rp22-legend ar781-legend" aria-label="Keterangan warna kalender">@foreach(['hadir'=>'Hadir','terlambat'=>'Terlambat','izin'=>'Izin','sakit'=>'Sakit','alpa'=>'Alpa','libur'=>'Libur','menunggu'=>'Menunggu Izin','belum'=>'Belum Dinilai','outside'=>'Di luar periode'] as $tone=>$label)<span><i class="rp22-day-{{ $tone }}"></i>{{ $label }}</span>@endforeach</div>
            </div>
            <div class="rp22-calendar-detail">
                @foreach($rekap['baris'] as $row)
                    @php($a=$foto->get($row['tanggal']->toDateString()))
                    <article data-day-detail="{{ $row['tanggal']->toDateString() }}" hidden>
                        <h4>{{ $row['tanggal']->locale('id')->translatedFormat('l, d F Y') }}</h4>
                        <p class="rp22-day-status">{{ $row['status'] }}{{ $row['sumber_jadwal'] ? ' · '.$row['sumber_jadwal'] : '' }}@if($row['terlambat']>0) · Terlambat {{ $row['terlambat'] }} menit @endif</p>
                        <dl><div><dt>Jam Masuk</dt><dd>{{ $row['masuk'] ?? '—' }}</dd></div><div><dt>Jadwal Pulang</dt><dd>{{ $row['jadwal_pulang'] ?? '—' }}</dd></div><div><dt>Target Kompensasi</dt><dd>{{ $row['pulang_wajib'] ?? '—' }}</dd></div><div><dt>Jam Pulang</dt><dd>{{ $row['pulang'] ?? '—' }}</dd></div></dl>
                        @if($row['keterangan'])<p>{{ $row['keterangan'] }}</p>@endif
                        @if($row['kurang_waktu']>0)<p>Kekurangan waktu: {{ $row['kurang_waktu'] }} menit</p>@endif
                        @if($row['laporan_kegiatan'])<h4>Laporan Kegiatan · {{ $row['report_status'] }}</h4><p class="rp22-activity">{{ $row['laporan_kegiatan'] }}</p>@endif
                        <div class="rp22-actions">@if($a?->foto_masuk)<a class="rp22-btn" href="{{ route('admin.absensi.foto',$a) }}" target="_blank" rel="noopener">Foto Masuk</a>@endif @if($a?->foto_pulang)<a class="rp22-btn" href="{{ route('admin.absensi.bukti',[$a,'pulang']) }}" target="_blank" rel="noopener noreferrer">Foto Pulang</a>@endif @if($row['report_id'] && $row['foto_kegiatan'])<a class="rp22-btn" href="{{ route('admin.laporan-harian.foto',$row['report_id']) }}" target="_blank" rel="noopener">Foto Kegiatan</a>@elseif($a?->foto_kegiatan)<a class="rp22-btn" href="{{ route('admin.absensi.foto-kegiatan',$a) }}" target="_blank" rel="noopener">Foto Kegiatan</a>@endif</div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

      <section class="ar78-section"><h3>Rincian Harian</h3>
            <div class="sr-table-wrap" data-rl-local="7" data-rl-items="tbody > tr"><table class="sr-table sr31-daily-table" data-rl-table><thead><tr>
                <th>Tanggal</th><th>Hari</th><th>Masuk</th><th>Pulang</th>
                <th>Jadwal Pulang</th><th>Target Kompensasi</th><th>Telat (mnt)</th><th>Status / Kegiatan</th>
            </tr></thead><tbody>
            @foreach($rekap['baris'] as $row)
                <tr class="{{ !$row['hari_kerja'] ? 'sr-holiday' : '' }}">
                    <td>{{ $row['tanggal']->format('d/m/Y') }}@if($row['sumber_jadwal'])<span class="sr-sub">{{ $row['sumber_jadwal'] }}</span>@endif</td>
                    <td>{{ $row['tanggal']->locale('id')->translatedFormat('l') }}</td>
                    <td>{{ $row['masuk'] ?? '—' }}</td>
                    <td>{{ $row['pulang'] ?? '—' }}</td>
                    <td>{{ $row['jadwal_pulang'] ?? '—' }}</td><td>{{ $row['pulang_wajib'] ?? '—' }}</td>
                    <td>{{ $row['terlambat'] ?: '—' }}</td>
                    <td><span class="sr-status sr-{{ $row['key'] }}">{{ $row['status'] }}</span>@if($row['keterangan'])<span class="sr-sub">{{ $row['keterangan'] }}</span>@endif
                    @if($row['kurang_waktu'] > 0)<span class="sr-sub">Kekurangan waktu {{ $row['kurang_waktu'] }} menit</span>@endif
                    @if($row['laporan_kegiatan'])<span class="sr-sub">Laporan: {{ $row['report_status'] }}</span>@endif
                    </td>
                </tr>
            @endforeach
            </tbody></table></div>

      </section>
    </div>
    <div data-ar78-panel="kegiatan"><section class="ar78-section"><h3>Laporan Kegiatan Harian</h3>
      <div class="sim636-admin-reports-inner" data-rl-local="5" data-rl-items=".sim636-report-entry">
        @php($jumlahKegiatan = 0)
        @foreach($rekap['baris'] as $row)
          @if(!empty($row['laporan_kegiatan']))
            @php($jumlahKegiatan++)
            <article class="sim636-report-entry">
              <div class="sim636-report-entry-head">
                <strong>{{ $row['tanggal']->locale('id')->translatedFormat('d F Y') }}</strong>
                <a href="{{ route('admin.absensi', ['tanggal' => $row['tanggal']->format('Y-m-d')]) }}">Lihat Absensi</a>
              </div>
              <small>{{ $row['report_status'] }}</small><p class="ar78-report-text">{{ $row['laporan_kegiatan'] }}</p>@if($row['report_id'] && $row['foto_kegiatan'])<a href="{{ route('admin.laporan-harian.foto',$row['report_id']) }}" target="_blank" rel="noopener">Lihat dokumentasi</a>@endif
            </article>
          @endif
        @endforeach
        @if($jumlahKegiatan === 0)<p class="sim636-muted">Belum ada laporan kegiatan.</p>@endif
      </div>

    </section></div>
  </section>
</div>
<script>
(function () {
    const root=document.getElementById('rp22-calendar');
    if(!root) return;
    const month=root.querySelector('#rp22-month');
    const grids=Array.from(root.querySelectorAll('[data-month]'));
    const details=Array.from(root.querySelectorAll('[data-day-detail]'));
    function selectDay(button) {
        root.querySelectorAll('[data-day]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));
        details.forEach(d=>d.hidden=d.dataset.dayDetail!==button.dataset.day);
    }
    function showMonth() {
        grids.forEach(g=>g.hidden=g.dataset.month!==month.value);
        const active=grids.find(g=>!g.hidden);
        if(active) {const button=active.querySelector('[data-day]'); if(button) selectDay(active.querySelector('[data-day="{{ $hariIni }}"]') || button);}
    }
    root.addEventListener('click',e=>{const button=e.target.closest('[data-day]');if(button)selectDay(button);});
    month.addEventListener('change',showMonth);
    showMonth();
})();

(function(){
 const root=document.getElementById('ar78-content'); if(!root)return;
 const nav=root.querySelector('.ar78-tabs'), buttons=[...nav.querySelectorAll('[data-ar78-tab]')], panels=[...root.querySelectorAll('[data-ar78-panel]')];
 const show=(key)=>{buttons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.ar78Tab===key)));panels.forEach(p=>p.hidden=p.dataset.ar78Panel!==key);};
 buttons.forEach(b=>b.addEventListener('click',()=>show(b.dataset.ar78Tab))); nav.hidden=false;show('ringkasan');
})();
</script>
@endsection

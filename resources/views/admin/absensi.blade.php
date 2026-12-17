@extends('layouts.dashboard')
@section('title', 'Absensi Harian')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-absensi-v6521.css') }}?v=8.2.9">
@endpush
@section('content')
<div class="da21">
  <div class="page-heading da21-heading">
    <h1>Absensi Harian</h1>
    <nav class="da21-actions" aria-label="Tindakan terkait absensi">
      <a class="da21-button" href="{{ route('admin.izin.index') }}">Pengajuan Izin</a>
      <a class="da21-button" href="{{ route('admin.jam-kerja') }}">Pengaturan Jadwal</a>
    </nav>
  </div>
  <form class="da21-panel da21-filter da811-filter" method="get" action="{{ route('admin.absensi') }}">
    <div><label for="tanggal">Tanggal</label><input id="tanggal" type="date" name="tanggal" value="{{ $tanggal }}" required></div>
    <div><label for="jenis">Jenis Kegiatan</label><select id="jenis" name="jenis">
      @foreach(['semua'=>'Semua Kegiatan','Magang'=>'Magang','PKL'=>'PKL'] as $v=>$label)
        <option value="{{ $v }}" @selected($jenis === $v)>{{ $label }}</option>
      @endforeach
    </select></div>
    <div><label for="kondisi">Kondisi</label><select id="kondisi" name="kondisi">
      @foreach($conditions as $v=>$label)
        <option value="{{ $v }}" @selected($kondisi === $v)>{{ $label }}</option>
      @endforeach
    </select></div>
    <div><label for="sumber">Jenis Jadwal</label><select id="sumber" name="sumber">
      @foreach($sources as $v=>$label)<option value="{{ $v }}" @selected($sumber === $v)>{{ $label }}</option>@endforeach
    </select></div>
    <div class="da811-search-field"><label for="da811-cari">Cari peserta</label><input id="da811-cari" type="search" name="cari" value="{{ $cari }}" placeholder="Nama, NIM/NISN, atau instansi" maxlength="100"></div>
    <div class="da21-filter-buttons"><button class="da21-button da21-primary" type="submit">Tampilkan</button>
    @if($kondisi !== 'semua' || $jenis !== 'semua' || $sumber !== 'semua' || $cari !== '')<a class="da21-button" href="{{ route('admin.absensi', ['tanggal'=>$tanggal]) }}">Reset</a>@endif</div>
  </form>
  <section class="da21-panel" aria-labelledby="da21-summary" data-attendance-live>
    <header class="da21-section-head"><h2 id="da21-summary">Ringkasan Kehadiran</h2><span class="da21-muted">{{ $monitor['libur'] ? 'Hari libur' : $monitor['jumlah'].' peserta terjadwal' }}</span></header>
    @php
      $metrics = [['tepat_waktu','Hadir','success'],['terlambat','Terlambat','warning'],['izin_sakit','Izin / Sakit','info'],['tidak_hadir','Alpa','danger']];
      $counts = $monitor['counts'];
    @endphp
    <div class="da21-metrics">
      @foreach($metrics as [$key,$label,$tone])
        <a class="da21-metric {{ $kondisi === $key ? 'is-selected' : '' }}" href="{{ route('admin.absensi', array_merge($filters,['kondisi'=>$kondisi === $key ? 'semua' : $key])) }}" title="{{ $label }}">
          <span>{{ $label }}</span><strong class="da21-{{ $tone }}">{{ $counts[$key] }}</strong>
        </a>
      @endforeach
    </div>
    <div class="da21-secondary">
      @foreach(['hadir'=>'Seluruh kehadiran','belum_masuk'=>($monitor['future'] ? 'Belum Dijalani' : 'Belum Absen Masuk'),'lupa'=>'Lupa Absen Masuk','belum_pulang'=>'Belum Absen Pulang','lupa_pulang'=>'Lupa Absen Pulang','pulang_awal'=>'Pulang Sebelum Target','menunggu'=>'Menunggu Izin'] as $key=>$label)
        <a class="{{ $kondisi === $key ? 'is-selected' : '' }}" href="{{ route('admin.absensi', array_merge($filters,['kondisi'=>$kondisi === $key ? 'semua' : $key])) }}">{{ $label }} <strong>{{ $counts[$key] }}</strong></a>
      @endforeach
    </div>
  </section>
  <section class="da21-panel" aria-labelledby="da21-list" data-attendance-live>
    <header class="da21-section-head"><div class="da811-list-heading"><h2 id="da21-list">Daftar Kehadiran</h2><span class="da21-muted">{{ $list->total() }} peserta</span></div><a class="da21-button" href="{{ route('admin.absensi', array_merge($filters,['ekspor'=>'xlsx'])) }}">Unduh Excel</a></header>
    <div class="da21-table-scroll">
      <table class="da21-table" data-rl-table>
        <thead><tr><th scope="col">Peserta</th><th scope="col">Jam Masuk</th><th scope="col">Jam Pulang</th><th scope="col">Status</th><th scope="col">Laporan</th><th scope="col">Foto</th><th scope="col">Tindakan</th></tr></thead>
        <tbody>
        @forelse($list as $r)
          @php($u = $r['u'])
          @php($a = $r['a'])
          @php($report = $r['report'])
          <tr>
            <td><strong>{{ $u->name }}</strong><span class="da21-sub">{{ $u->pengajuan?->jenis ?? '—' }} · {{ $r['schedule']['label'] }}</span>@if(!$r['scheduled'])<span class="da21-sub">Di luar jadwal</span>@endif</td>
            <td><strong>{{ $a?->jam_masuk?->format('H:i') ?? '—' }}</strong>
              @if($a?->menit_terlambat > 0)<span class="da21-sub da21-warning">+{{ $a->menit_terlambat }} menit</span>@endif
            </td>
            <td><strong>{{ $a?->jam_pulang?->format('H:i') ?? '—' }}</strong>@if($a?->jam_pulang && $a->menit_kurang > 0)<span class="da21-sub da21-warning">Sisa target {{ $a->menit_kurang }} menit</span>@endif</td>
            <td><span class="da21-status da21-status-{{ $r['tone'] }}">{{ $r['status'] }}</span>
              @if(in_array('pulang_awal',$r['conditions'],true))<span class="da21-sub da21-warning">Pulang Sebelum Target</span>@elseif($r['extra'])<span class="da21-sub da21-warning">{{ $r['extra'] }}</span>@elseif(in_array('belum_pulang',$r['conditions'],true) && !in_array('lupa_pulang',$r['conditions'],true))<span class="da21-sub">Belum Pulang</span>@endif
            </td>
            <td><span class="da811-report {{ $r['report_status']==='Final' ? 'da21-success' : '' }}">{{ $r['report_status']==='Final' ? 'Selesai' : ($r['report_status']==='Laporan lama' ? 'Arsip laporan' : $r['report_status']) }}</span></td>
            <td><div class="da811-photo-links">
              @foreach(['masuk'=>'Masuk','pulang'=>'Pulang'] as $kind=>$label)
                @if($kind==='masuk' ? $a?->foto_masuk : $a?->foto_pulang)
                  <a href="{{ route('admin.absensi.bukti',[$a,$kind]) }}" target="_blank" rel="noopener noreferrer" aria-label="Foto {{ $label }} {{ $u->name }}">{{ $label }}</a>
                @endif
              @endforeach
              @if(!$a?->foto_masuk && !$a?->foto_pulang)<span class="da21-muted">—</span>@endif
            </div></td>
            <td class="da21-detail-cell">
              <button type="button" class="da21-button da21-detail-button" data-da21-open aria-haspopup="dialog" aria-label="Detail kehadiran {{ $u->name }}">Detail</button>
              <template data-da21-template>
                <div class="da21-detail-identity">
                  <div><h3>{{ $u->name }}</h3><p>{{ $u->pengajuan?->jenis ?? '—' }} · {{ $r['schedule']['label'] }}@if(!$r['scheduled']) · Di luar jadwal @endif</p></div>
                  <span class="da21-status da21-status-{{ $r['tone'] }}">{{ $r['status'] }}</span>
                </div>
                <div class="da811-detail-grid">
                <section class="da21-detail-section da811-schedule" aria-label="Kehadiran dan jadwal">
                  <h4>Kehadiran dan Jadwal</h4>
                  <dl class="da21-detail-times">
                    <div><dt>Absen masuk</dt><dd>{{ $a?->jam_masuk?->format('H:i') ?? '—' }}</dd></div>
                    <div><dt>Absen pulang</dt><dd>{{ $a?->jam_pulang?->format('H:i') ?? '—' }}</dd></div>
                  </dl>
                  <dl class="da21-detail-facts">
                    <div><dt>Jadwal masuk</dt><dd>{{ $r['schedule']['start'] ?? '—' }}</dd></div>
                    <div><dt>Jadwal pulang</dt><dd>{{ $r['schedule']['normal'] ?? '—' }}</dd></div>
                    <div><dt>Target kompensasi</dt><dd>{{ $r['schedule']['target'] ?? '—' }} @if($r['schedule']['estimated'])<span class="da21-sub">Perkiraan</span>@endif</dd></div>
                    @if($a?->menit_terlambat > 0)<div><dt>Keterlambatan</dt><dd>{{ $a->menit_terlambat }} menit</dd></div>@endif
                    <div><dt>Kompensasi</dt><dd>{{ $r['schedule']['compensation'] }} menit</dd></div>
                    @if($a?->jam_pulang && $a->menit_kurang > 0)<div><dt>Sisa waktu terhadap target</dt><dd>{{ $a->menit_kurang }} menit</dd></div>@endif
                  </dl>
                  @if(in_array('pulang_awal',$r['conditions'],true))<p class="da21-detail-note">Pulang sebelum target.</p>@elseif($r['extra'])<p class="da21-detail-note">{{ $r['extra'] }}.</p>@elseif(in_array('belum_pulang',$r['conditions'],true))<p class="da21-detail-note">Belum absen pulang.</p>@endif
                </section>
                <section class="da21-detail-section da811-documentation" aria-label="Dokumentasi kehadiran">
                  <h4>Dokumentasi Kehadiran</h4>
                  <div class="da80-photos">
                    @foreach(['masuk'=>'Foto Masuk','pulang'=>'Foto Pulang'] as $kind=>$label)
                      @php($photoPath = $kind === 'masuk' ? $a?->foto_masuk : $a?->foto_pulang)
                      @php($photoTime = $kind === 'masuk' ? $a?->jam_masuk : $a?->jam_pulang)
                      <div class="da80-photo">
                        <div class="da80-photo-head"><strong>{{ $label }}</strong><span>{{ $photoTime?->format('H:i') ?? '—' }}</span></div>
                        @if($photoPath)
                          <a class="da21-evidence" href="{{ route('admin.absensi.bukti',[$a,$kind]) }}" target="_blank" rel="noopener noreferrer"><img data-da21-image="{{ route('admin.absensi.bukti',[$a,$kind]) }}" alt="{{ $label }}" decoding="async"><span>Lihat foto</span></a>
                        @else
                          <p class="da21-detail-empty">{{ $photoTime ? 'Foto tidak tersedia' : 'Belum tercatat' }}</p>
                        @endif
                      </div>
                    @endforeach
                  </div>
                </section>
                </div>
                <section class="da21-detail-section da811-report-section" aria-label="Laporan kegiatan">
                  <h4>Laporan Kegiatan</h4>
                  <p class="da21-detail-note">{{ $r['report_status']==='Final' ? 'Selesai' : ($r['report_status']==='Laporan lama' ? 'Arsip laporan' : $r['report_status']) }} @if($report?->final_pada) · {{ $report->final_pada->format('H:i') }} WIB @endif</p>
                  @if($report)
                    @if($report->laporan_kegiatan)<p class="da21-report-text">{{ $report->laporan_kegiatan }}</p>@else<p class="da21-detail-empty">Uraian kegiatan belum tersedia.</p>@endif
                    @if($report->foto_kegiatan)<a class="da21-evidence" href="{{ route('admin.laporan-harian.foto',$report) }}" target="_blank" rel="noopener noreferrer"><img data-da21-image="{{ route('admin.laporan-harian.foto',$report) }}" alt="Dokumentasi kegiatan" decoding="async"><span>Lihat dokumentasi ukuran penuh ↗</span></a>@endif
                  @elseif($a?->laporan_kegiatan || $a?->foto_kegiatan)
                    @if($a->laporan_kegiatan)<p class="da21-report-text">{{ $a->laporan_kegiatan }}</p>@else<p class="da21-detail-empty">Uraian kegiatan belum tersedia.</p>@endif
                    @if($a->foto_kegiatan)<a class="da21-evidence" href="{{ route('admin.absensi.foto-kegiatan', $a) }}" target="_blank" rel="noopener noreferrer"><img data-da21-image="{{ route('admin.absensi.foto-kegiatan', $a) }}" alt="Dokumentasi kegiatan" decoding="async"><span>Lihat dokumentasi ukuran penuh ↗</span></a>@endif
                  @elseif($a?->lupa_absen_masuk)<p class="da21-detail-empty">Laporan kegiatan belum dilengkapi.</p>
                  @else<p class="da21-detail-empty">Belum ada laporan kegiatan.</p>@endif
                </section>
                @if($u->pengajuan)<div class="da21-detail-profile"><a class="da21-link" href="{{ route('admin.peserta.detail',['peserta'=>$u,'tab'=>'absensi']) }}">Buka riwayat peserta ↗</a></div>@endif
              </template>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="da21-empty">{{ $kondisi !== 'semua' || $cari !== '' || $jenis !== 'semua' || $sumber !== 'semua' ? 'Tidak ada peserta sesuai filter.' : ($monitor['libur'] ? 'Tidak ada kehadiran pada hari libur ini.' : 'Tidak ada peserta terjadwal pada tanggal ini.') }}</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    @if($list->hasPages())<div class="da21-pagination">{{ $list->links('partials.admin-pagination') }}</div>@endif
  </section>
  <dialog class="da21-detail-dialog" id="da21-detail-dialog" aria-labelledby="da21-detail-title">
    <header class="da21-detail-header"><div><h2 id="da21-detail-title">Detail Kehadiran</h2><p>{{ \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('d F Y') }}</p></div><button type="button" class="da21-detail-close" data-da21-close aria-label="Tutup detail" autofocus>×</button></header>
    <div class="da21-detail-content" data-da21-content></div>
    <footer class="da21-detail-footer"><button type="button" class="da21-button" data-da21-close>Tutup</button></footer>
  </dialog>
</div>
<script src="{{ asset('js/simpkl-attendance-detail-v734.js') }}?v=734" defer></script>
@if($tanggal === today()->toDateString())
<script src="{{ asset('js/simpkl-attendance-live.js') }}?v=1" defer></script>
@endif
@endsection

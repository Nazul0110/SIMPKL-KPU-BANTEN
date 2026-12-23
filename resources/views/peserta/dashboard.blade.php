@extends('layouts.dashboard')
@section('title','Dashboard Peserta')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-kehadiran-v860.css') }}?v=8.6.0">
<script id="fc86-detector" src="{{ url('js/simpkl-deteksi-v860.js') }}?v=8.6.0" data-model="{{ url('js/simpkl-wajah-v860.bin') }}?v=8.6.0" defer></script>
<link rel="stylesheet" href="{{ asset('css/izin-v24.css') }}?v=2.4.0">
<link rel="stylesheet" href="{{ asset('css/monitoring-v63.css') }}?v=6.3.0">
<link rel="stylesheet" href="{{ asset('css/laporan-harian-v636.css') }}?v=6.3.6">
<link rel="stylesheet" href="{{ asset('css/simpkl-daily-report.css') }}?v=821">
<link rel="stylesheet" href="{{ asset('css/simpkl-report-recap.css') }}?v=771">
<script src="{{ asset('js/simpkl-daily-report.js') }}?v=741" defer></script>
<style>
/* SIMPKL v6.3.8 - status absensi singkat dan konsisten. */
.sim638-state{display:flex;align-items:center;flex-wrap:wrap;gap:6px;margin:13px 0 14px;font-size:12px;line-height:1.5;color:#556580}
.sim638-state-dot{flex:0 0 auto;width:7px;height:7px;border-radius:50%;background:#b12734}
.sim638-state-dot.is-done{background:#21845c}
.sim638-state-sep{color:#a6b0bd}
@media (max-width:600px){.sim638-state{margin:12px 0;font-size:12px}}
</style>
@endpush
@section('content')
<div class="sp66-home">
<section class="sp66-hero" aria-label="Ringkasan peserta">
  <div class="sp66-kicker">PORTAL MAGANG &amp; PKL</div>
  <div class="sp66-person"><span class="sp66-portrait">@if($user->profile_photo_path)<img src="{{ route('profil.foto', $user) }}" alt="">@else<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>@endif</span><div><small>Selamat datang,</small><h1>{{ $user->name }}</h1><p>{{ $user->pengajuan?->instansi_pendidikan }}</p></div></div>
  <div class="sp66-time"><div><strong data-sp66-clock>{{ now('Asia/Jakarta')->format('H:i:s') }}</strong><small>WIB</small></div><p>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}</p></div>
  <p class="sp66-hero-state">@if($today?->jam_pulang) Absensi hari ini selesai. @elseif($today?->jam_masuk) Absensi masuk telah tercatat. @else Periksa jadwal dan status absensi hari ini. @endif</p>
  <a class="sp66-primary" href="#sp66-absensi"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8V4h4m8 0h4v4m0 8v4h-4m-8 0H4v-4M9 10h.01M15 10h.01M9 15q3 3 6 0"/></svg><span>Buka Absensi Hari Ini</span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
</section>
<nav class="sp66-services" aria-label="Layanan peserta">
  <a href="#sp66-absensi"><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8V4h4m8 0h4v4m0 8v4h-4m-8 0H4v-4M9 10h.01M15 10h.01M9 15q3 3 6 0"/></svg></span><small>Absensi</small></a>
  <a href="{{ route('peserta.riwayat') }}"><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/></svg></span><small>Riwayat</small></a>
  <a href="{{ route('peserta.izin.index') }}"><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h8l4 4v14H6zM14 3v5h4M9 12h6m-6 4h6"/></svg></span><small>Izin / Sakit</small></a>
  <a href="{{ route('peserta.hari-libur') }}"><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 5h3m3 0h3"/></svg></span><small>Kalender Kerja</small></a>
  <a href="{{ route('peserta.sertifikat.index') }}"><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="m8 12-2 9 6-3 6 3-2-9"/></svg></span><small>Sertifikat</small></a>
  <a href="#sp66-laporan"><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3h14v18H5zM8 8h8m-8 4h8m-8 4h4"/></svg></span><small>Laporan</small></a>
</nav>
<div class="peserta-grid sp66-dashboard-grid">
<section class="panel sp66-attendance" id="sp66-absensi"><div class="panel-head"><div><h2>Absensi Hari Ini</h2></div><span class="jadwal-tag">{{ $user->pengajuan?->jenis }}</span></div>
@php
  $belumBukaMasuk = $pembukaanMasuk && $clock->lessThan($pembukaanMasuk);
  $batasTerlampaui = $batasMasuk && $clock->greaterThan($batasMasuk);
  $izinMenunggu = $permohonanHariIni && $permohonanHariIni->status === 'menunggu';
  $lupaSebelumPulang = !$today && !$izinMenunggu && $batasTerlampaui;
  $sudahWaktuPulang = \App\Services\CheckoutPolicy::isOpen($clock, $checkoutOpening);
  $layakPulang = $user->is_active && $user->pengajuan?->status === 'diterima' && $hariKerja
      && today()->betweenIncluded($user->pengajuan->mulaiPencatatan(),$user->pengajuan->tanggal_selesai)
      && !$today?->jam_pulang && !in_array($today?->status, ['izin', 'sakit'], true)
      && !$izinMenunggu && ($today?->jam_masuk || !$today)
      && $checkoutOpening && $targetPulang && $report?->final_pada;
  $bolehPulang = $layakPulang && $sudahWaktuPulang && ($today?->jam_masuk || $lupaSebelumPulang);
  $jamPulangDitampilkan = $checkoutOpening?->format('H:i') ?? ($aturan['pulang'] ?? '--:--');
  $targetKompensasi = $targetPulang && $checkoutOpening && $targetPulang->greaterThan($checkoutOpening)
      && ($today?->jam_masuk || !$today) ? $targetPulang->format('H:i') : null;
@endphp
@if($user->is_active && $user->pengajuan?->status === 'diterima' && $hariKerja
    && today()->betweenIncluded($user->pengajuan->mulaiPencatatan(),$user->pengajuan->tanggal_selesai)
    && !$izinMenunggu && !in_array($today?->status,['izin','sakit'],true) && !$today?->jam_pulang
    && !$report?->final_pada && \App\Services\DailyReportWorkflow::isOpen($reportOpening,$clock->format('H:i')))
  <a class="dr-open-notice" href="#sp66-laporan"><span><strong>Laporan kegiatan sudah dibuka</strong><small>Lengkapi dan simpan permanen sebelum absen pulang.</small></span><span aria-hidden="true">›</span></a>
@endif
<div class="attendance-times"><div><small>Jam Masuk Aktual</small><strong>{{ $today?->jam_masuk?->format('H:i') ?? '--:--' }}</strong></div><div><small>Jam Pulang Aktual</small><strong>{{ $today?->jam_pulang?->format('H:i') ?? '--:--' }}</strong></div></div>
<div class="jadwal-metric"><div><small>Jadwal Masuk</small><strong>{{ $today?->jadwal_masuk ?? $aturan['masuk'] ?? '--:--' }}</strong></div><div><small>Jadwal Pulang</small><strong>{{ $jamPulangDitampilkan }}</strong></div></div>
@if($aturan)<p style="margin:7px 0 0;font-size:.8rem;color:#64748b">{{ \App\Services\AttendanceScheduleRules::label($today?->sumber_jadwal ?? $aturan['sumber']) }}</p>@endif
@if($permohonanHariIni && $permohonanHariIni->status === 'menunggu')
<div class="izin-v24-dashboard-note">Pengajuan {{ ucfirst($permohonanHariIni->jenis) }} menunggu keputusan admin.</div>
@endif
                                                                         
@if(!empty($liburHariIni))
  <div class="notice notice-info"><strong>Libur {{ $liburHariIni->sumber === 'nasional' ? 'Nasional' : 'KPU' }}</strong> — {{ $liburHariIni->nama }}</div>
@elseif(!$hariKerja)
  <div class="notice notice-info">Hari libur — absensi tidak tersedia.</div>
@elseif(!$user->pengajuan || !today()->betweenIncluded($user->pengajuan->mulaiPencatatan(),$user->pengajuan->tanggal_selesai))
  <div class="notice notice-info">@if($user->pengajuan?->mulai_digital && today()->lt($user->pengajuan->mulaiPencatatan())) Absensi digital dimulai {{ $user->pengajuan->mulaiPencatatan()->format('d/m/Y') }}. @else Absensi tersedia selama periode Magang/PKL. @endif</div>
@else
  <p id="simpkl-geo-error" class="simpkl-selfie-error" role="alert" hidden></p>
  <div class="sim638-state" role="status">
    <span class="sim638-state-dot {{ $today?->jam_pulang ? 'is-done' : '' }}" aria-hidden="true"></span>
    @if($today?->jam_pulang)
      @if(!$today->jam_masuk) Lupa Absen Masuk @elseif($today->menit_terlambat > 0) Terlambat {{ $today->menit_terlambat }} menit @else Hadir @endif <span class="sim638-state-sep">·</span> Absensi selesai
      @if($today->menit_kurang > 0)<span class="sim638-state-sep">·</span> Sisa target {{ $today->menit_kurang }} menit @endif
    @elseif(in_array($today?->status, ['izin','sakit'], true))
      {{ ucfirst($today->status) }}
    @elseif($izinMenunggu)
      Menunggu Izin
    @elseif($lupaSebelumPulang || $today?->lupa_absen_masuk)
      Alpa <span class="sim638-state-sep">·</span> Absen masuk ditutup
    @elseif($today?->jam_masuk)
      @if(($today->menit_terlambat ?? 0) > 0) Terlambat {{ $today->menit_terlambat }} menit @else Hadir @endif
    @elseif($belumBukaMasuk)
      Absen masuk dibuka {{ $aturan['buka'] }} WIB
    @else
      Buka {{ $aturan['buka'] ?? '--:--' }} WIB <span class="sim638-state-sep">·</span> Batas masuk {{ $aturan['batas'] ?? '--:--' }} WIB
    @endif
  </div>
  <div class="attendance-actions">
    <form id="simpkl-selfie-form" action="{{ route('peserta.masuk') }}" method="post" enctype="multipart/form-data">
      @csrf
      <input type="file" name="foto_masuk" id="simpkl-foto-masuk" accept="image/jpeg,image/png,image/webp" hidden>
      <button id="simpkl-buka-kamera" class="btn btn-red btn-full" type="button"
        @disabled($today || ($permohonanHariIni && $permohonanHariIni->status === 'menunggu')  || $batasTerlampaui || $belumBukaMasuk)>{{ $today?->jam_masuk ? 'Sudah Absen Masuk' : 'Absen Masuk' }}</button>
    </form>
    <form id="simpkl-pulang-form" action="{{ route('peserta.pulang') }}" method="post" enctype="multipart/form-data">@csrf
      <input type="file" name="foto_pulang" id="simpkl-foto-pulang" accept="image/jpeg" hidden>
      <button id="simpkl-btn-pulang" class="btn btn-red btn-full" type="button" @disabled(!$bolehPulang)
        @if($layakPulang && ($today?->jam_masuk || ($batasMasuk && $checkoutOpening->greaterThan($batasMasuk))))
          data-simpkl-unlock-ms="{{ $checkoutOpening->getTimestamp()*1000 }}" data-simpkl-server-ms="{{ $clock->getTimestamp()*1000 }}" data-simpkl-expire-ms="{{ $clock->copy()->addDay()->startOfDay()->getTimestamp()*1000 }}"
        @endif>{{ $today?->jam_pulang ? 'Sudah Absen Pulang' : 'Absen Pulang' }}</button>
      @if(!$today?->jam_pulang && !$izinMenunggu && !in_array($today?->status,['izin','sakit'],true))
        @if(!$report?->final_pada)
          <a class="dr-checkout-note" href="#sp66-laporan">Selesaikan laporan kegiatan terlebih dahulu.</a>
        @elseif(!$sudahWaktuPulang)
          <span id="simpkl-waktu-pulang" class="dr-checkout-note dr-waiting">Absen pulang mulai {{ $jamPulangDitampilkan }} WIB.</span>
        @endif
      @endif
    </form>
  </div>
  @if(!$today?->jam_pulang && !in_array($today?->status, ['izin','sakit'], true))
    <dialog id="simpkl-selfie-dialog" class="simpkl-selfie-dialog" aria-labelledby="simpkl-selfie-title">
      <div class="simpkl-selfie-box">
        <div class="simpkl-selfie-head">
          <h2 id="simpkl-selfie-title">Foto Absen Masuk</h2>
          <button type="button" id="simpkl-selfie-tutup" class="simpkl-selfie-close" aria-label="Tutup kamera">&times;</button>
        </div>
        <div class="simpkl-selfie-frame">
          <video id="simpkl-selfie-video" autoplay muted playsinline></video>
          <div id="fc86-guide" aria-hidden="true"><span></span></div>
          <img id="simpkl-selfie-pratinjau" alt="Pratinjau foto absensi" hidden>
        </div>
        <div id="fc86-hint" role="status" aria-live="polite" aria-atomic="true">
          <i aria-hidden="true"></i>
          <div><strong id="fc86-title">Menyiapkan kamera</strong><span id="fc86-detail">Pastikan hanya wajah Anda yang terlihat.</span></div>
        </div>
        <p id="simpkl-selfie-error" class="simpkl-selfie-error" role="alert" hidden></p>
        <div class="simpkl-selfie-actions">
          <button type="button" id="fc86-retry" class="btn btn-outline btn-full" hidden>Coba Lagi</button>
          <button type="button" id="simpkl-selfie-ambil" aria-describedby="fc86-hint" class="btn btn-red btn-full" disabled>Ambil Foto</button>
          <button type="button" id="simpkl-selfie-ulang" class="btn btn-outline btn-full" hidden>Foto Ulang</button>
          <button type="button" id="simpkl-selfie-kirim" class="btn btn-red btn-full" hidden>Kirim Absen Masuk</button>
        </div>
      </div>
    </dialog>
  @endif
  @if(!$today)<a href="{{ route('peserta.izin.index') }}" class="izin-v24-dashboard-link">Ajukan Izin / Sakit</a>@endif
@endif

</section>
<section class="panel sp66-info"><div class="panel-head"><div><h2>Informasi {{ $user->pengajuan?->jenis ?? 'Magang/PKL' }}</h2></div><span class="status status-diterima">Peserta Diterima</span></div>
<div class="detail-grid"><div><small>Nama Peserta</small><strong>{{ $user->name }}</strong></div><div><small>NIM / NISN</small><strong>{{ $user->pengajuan?->nis_nim }}</strong></div><div class="span-full"><small>Instansi Pendidikan</small><strong>{{ $user->pengajuan?->instansi_pendidikan }}</strong></div><div><small>Jenis Kegiatan</small><strong>{{ $user->pengajuan?->jenis }}</strong></div><div><small>Mulai</small><strong>{{ $user->pengajuan?->tanggal_mulai?->format('d F Y') }}</strong></div><div><small>Selesai</small><strong>{{ $user->pengajuan?->tanggal_selesai?->format('d F Y') }}</strong></div></div>
</section>
</div>
<div id="sp66-laporan" class="sp66-report-anchor">
@php
  $reportEligible = $user->is_active && $user->pengajuan?->status === 'diterima' && $hariKerja && today()->betweenIncluded($user->pengajuan->mulaiPencatatan(),$user->pengajuan->tanggal_selesai) && !$izinMenunggu && !in_array($today?->status,['izin','sakit'],true);
  $reportLocked = $report?->final_pada || $today?->jam_pulang;
  $reportOpen = \App\Services\DailyReportWorkflow::isOpen($reportOpening,now('Asia/Jakarta')->format('H:i'));
@endphp
<section class="panel sim63-daily sim636-daily dr-panel" aria-label="Laporan kegiatan harian">
  <nav class="pr-tabs pr-daily-tabs" aria-label="Laporan kegiatan"><a href="#sp66-laporan" aria-current="page">Laporan Harian</a><a href="{{ route('peserta.rekap-laporan') }}">Rekap Laporan</a></nav>
  <header class="dr-heading"><div><h2>Laporan Kegiatan Harian</h2><p>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}</p></div><span class="dr-state {{ $report?->final_pada ? 'dr-final' : '' }}">{{ $reportLocked ? ($report?->final_pada ? 'Final' : 'Terkunci') : (!$reportEligible ? 'Tidak tersedia' : (!$reportOpen ? 'Belum dibuka' : ($report ? 'Draf' : 'Belum diisi'))) }}</span></header>
  @if($reportLocked)
    <div class="dr-message dr-message-done"><strong>{{ $report?->final_pada ? 'Laporan telah disimpan permanen' : 'Absensi pulang telah tercatat' }}</strong><p>{{ $report?->final_pada ? 'Disimpan pada '.$report->final_pada->format('H:i').' WIB. Laporan tidak dapat diubah.' : 'Laporan lama tetap dapat dibaca.' }}</p>@if($report?->final_pada && !$today?->jam_pulang && $reportEligible && !$sudahWaktuPulang)<p>Absen pulang mulai {{ $jamPulangDitampilkan }} WIB.</p>@endif</div>
    <div class="dr-saved"><h3>Uraian kegiatan</h3><p class="dr-text">{{ $report?->laporan_kegiatan ?? $today?->laporan_kegiatan ?? 'Belum ada uraian kegiatan.' }}</p>
    @if($report?->foto_kegiatan)<a class="dr-link" href="{{ route('peserta.laporan-harian.foto',$report) }}" target="_blank" rel="noopener noreferrer">Lihat dokumentasi</a>@elseif($today?->foto_kegiatan)<a class="dr-link" href="{{ route('peserta.riwayat.foto-kegiatan',$today) }}" target="_blank" rel="noopener noreferrer">Lihat dokumentasi</a>@endif</div>
    @if($report?->final_pada && !$today?->jam_pulang && $reportEligible)<div class="dr-locked-actions"><a class="btn btn-outline" href="{{ route('peserta.dashboard') }}#sp66-absensi">Periksa Absensi</a></div>@endif
  @elseif(!$reportEligible)
    <div class="dr-message"><strong>Laporan tidak tersedia hari ini</strong><p>Periksa status izin, hari libur, atau periode kegiatan Anda.</p></div>
  @elseif(!$reportOpen)
    <div class="dr-message"><strong>Laporan dibuka pukul {{ $reportOpening }} WIB</strong><p>Anda dapat mengisi laporan setelah jam pembukaan. Muat ulang halaman saat waktunya tiba.</p><a class="dr-link" href="{{ route('peserta.dashboard') }}#sp66-laporan">Perbarui status</a></div>
  @else
    <div class="dr-instruction"><p>Catat kegiatan hari ini dan simpan permanen sebelum absen pulang.</p>@if($report)<small>Draf terakhir disimpan pukul {{ $report->updated_at?->format('H:i') }} WIB.</small>@endif</div>
    <form action="{{ route('peserta.laporan-harian') }}" method="post" enctype="multipart/form-data" class="dr-form" data-dr-form>
      @csrf
      <div class="dr-field"><label for="laporan_kegiatan">Uraian kegiatan</label><textarea id="laporan_kegiatan" name="laporan_kegiatan" maxlength="3000" rows="5" placeholder="Tuliskan kegiatan yang dilakukan hari ini" aria-describedby="dr-text-help">{{ old('laporan_kegiatan',$report?->laporan_kegiatan ?? $today?->laporan_kegiatan) }}</textarea><div class="dr-field-meta"><small id="dr-text-help">Minimal 5 karakter untuk simpan permanen.</small><small data-dr-count>0 / 3000</small></div>@error('laporan_kegiatan')<p class="sim636-field-error" role="alert">{{ $message }}</p>@enderror</div>
      <div class="dr-field"><label for="foto_kegiatan">Dokumentasi kegiatan <small>(opsional)</small></label><input id="foto_kegiatan" type="file" name="foto_kegiatan" accept="image/jpeg,image/png,image/webp" aria-describedby="dr-photo-help"><small id="dr-photo-help">JPG, PNG, atau WebP. Maksimal 2 MB.</small>@error('foto_kegiatan')<p class="sim636-field-error" role="alert">{{ $message }}</p>@enderror
        @if($report?->foto_kegiatan)<a class="dr-link" href="{{ route('peserta.laporan-harian.foto',$report) }}" target="_blank" rel="noopener noreferrer">Lihat foto tersimpan</a>@elseif($today?->foto_kegiatan)<a class="dr-link" href="{{ route('peserta.riwayat.foto-kegiatan',$today) }}" target="_blank" rel="noopener noreferrer">Lihat foto tersimpan</a>@endif</div>
      <div class="dr-actions"><small>Draf masih dapat diedit. Laporan permanen tidak dapat diubah.</small><div><button type="submit" name="aksi_laporan" value="draf" class="btn btn-outline">Simpan Sementara</button><button type="submit" name="aksi_laporan" value="final" class="btn btn-red" data-dr-final>Simpan Permanen</button></div></div>
    </form>
    <dialog class="dr-dialog" data-dr-dialog aria-labelledby="dr-confirm-title"><h3 id="dr-confirm-title">Simpan laporan permanen?</h3><p>Pastikan uraian dan dokumentasi sudah benar. Setelah disimpan, laporan tidak dapat diubah kembali.</p><div class="dr-dialog-actions"><button type="button" class="btn btn-outline" data-dr-cancel>Kembali</button><button type="button" class="btn btn-red" data-dr-confirm>Simpan Permanen</button></div></dialog>
  @endif
</section>
</div>
<div class="quick-action"><a href="{{ route('peserta.riwayat') }}" class="btn btn-outline">Riwayat Absensi →</a></div>
</div>
@endsection

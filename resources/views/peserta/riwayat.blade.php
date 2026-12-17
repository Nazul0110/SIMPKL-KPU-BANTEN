@extends('layouts.dashboard')
@section('title', 'Riwayat Absensi')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/laporan-harian-v636.css') }}?v=6.3.6">
<link rel="stylesheet" href="{{ asset('css/penyempurnaan-v639.css') }}?v=6.3.9">
<link rel="stylesheet" href="{{ asset('css/simpkl-daily-report.css') }}?v=740">
<link rel="stylesheet" href="{{ asset('css/simpkl-report-recap.css') }}?v=771">
@endpush
@section('content')
<div class="page-heading v639-page-heading"><h1>Riwayat Absensi</h1></div>
<div class="pr-history-link"><a href="{{ route('peserta.rekap-laporan') }}">Rekap Laporan →</a></div>
<section class="panel v639-history-panel" aria-labelledby="v639-history-title">
  <header class="v639-section-head">
    <div><h2 id="v639-history-title">Riwayat Kehadiran</h2><p>Catatan kehadiran peserta</p></div>
    <span class="v639-count">{{ $list->total() }} catatan</span>
  </header>
  <div class="v639-table-scroll">
    <table class="v639-history-table">
      <thead><tr>
        <th scope="col">Tanggal</th><th scope="col">Jam Masuk</th><th scope="col">Jam Pulang</th>
        <th scope="col">Kehadiran</th><th scope="col">Laporan Kegiatan</th>
      </tr></thead>
      <tbody>
      @forelse($list as $a)
        <tr>
          <td data-label="Tanggal"><strong class="v639-date">{{ $a->tanggal->locale('id')->translatedFormat('d F Y') }}</strong></td>
          <td data-label="Jam Masuk">
            <strong class="v639-time">{{ $a->jam_masuk?->format('H:i') ?? '—' }}</strong>
            @if($a->foto_masuk)<a class="v639-sub dr-link" href="{{ route('peserta.riwayat.bukti',[$a,'masuk']) }}" target="_blank" rel="noopener noreferrer">Lihat foto</a>@endif
            @if($a->menit_terlambat > 0 && !$a->lupa_absen_masuk)
              <span class="v639-sub v639-alert">Terlambat {{ $a->menit_terlambat }} menit</span>
            @elseif($a->lupa_absen_masuk)
              <span class="v639-sub">Tidak tercatat</span>
            @endif
          </td>
          <td data-label="Jam Pulang">
            <strong class="v639-time">{{ $a->jam_pulang?->format('H:i') ?? '—' }}</strong>
            @if($a->foto_pulang)<a class="v639-sub dr-link" href="{{ route('peserta.riwayat.bukti',[$a,'pulang']) }}" target="_blank" rel="noopener noreferrer">Lihat foto</a>@endif
            @if($a->pulang_wajib_pada)
              <span class="v639-sub">Target {{ $a->pulang_wajib_pada->format('H:i') }}</span>
            @endif
          </td>
          <td data-label="Kehadiran">
            @php($attendanceStatus = \App\Services\AdminDailyAttendanceService::row(auth()->user(), $a, true, false, $a->tanggal->toDateString(), today('Asia/Jakarta')->toDateString()))
            <span class="status status-{{ $a->status }}">{{ $attendanceStatus['status'] }}</span>
            @if($attendanceStatus['extra'])<span class="v639-sub v639-alert">{{ $attendanceStatus['extra'] }}</span>@endif
            @if($a->menit_kurang > 0)
              <span class="v639-sub v639-alert">Sisa target {{ $a->menit_kurang }} menit</span>
            @endif
          </td>
          <td data-label="Laporan Kegiatan" class="v639-report-cell">
            @php($reportRow = $reportDates->get($a->tanggal->toDateString()))
            @php($participant = auth()->user()->pengajuan)
            @if($participant?->status==='diterima' && $participant->tanggal_mulai && $participant->tanggal_selesai && $a->tanggal->betweenIncluded($participant->tanggal_mulai,$participant->tanggal_selesai))
              <a class="dr-link" href="{{ route('peserta.rekap-laporan',['periode'=>$a->tanggal->format('Y-m')]) }}">Lihat rekap</a>
            @else
            @if($reportRow || $a->laporan_kegiatan || $a->foto_kegiatan)
              <span class="v639-sub">{{ \App\Services\DailyReportWorkflow::status($reportRow,$a) }}</span>
              <details class="v639-report-details">
                <summary>Lihat laporan <span aria-hidden="true" class="v639-chevron">⌄</span></summary>
                <div class="v639-report-body">
                  <p>{{ $reportRow?->laporan_kegiatan ?? $a->laporan_kegiatan }}</p>
                  @if($reportRow?->foto_kegiatan)
                    <a href="{{ route('peserta.laporan-harian.foto',$reportRow) }}" target="_blank" rel="noopener noreferrer">Lihat foto kegiatan</a>
                  @elseif($a->foto_kegiatan)
                    <a href="{{ route('peserta.riwayat.foto-kegiatan', $a) }}" target="_blank" rel="noopener noreferrer">Lihat foto kegiatan</a>
                  @endif
                </div>
              </details>
            @elseif($a->lupa_absen_masuk)
              <span class="v639-report-missing">Belum dilengkapi</span>
            @elseif($a->jam_masuk || $a->jam_pulang)
              <span class="v639-sub">Belum diisi</span>
            @else
              <span class="v639-sub">—</span>
            @endif
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5" class="v639-table-empty">Belum ada riwayat kehadiran.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="panel-pagination v639-pagination">{{ $list->links('partials.pagination') }}</div>
</section>
@if($reports->total())
<section class="panel dr-panel dr-history"><div class="dr-heading"><div><h2>Arsip Laporan</h2></div></div>
@foreach($reports as $report)<article><strong>{{ $report->tanggal->locale('id')->translatedFormat('d F Y') }}</strong> · <small>{{ $report->final_pada ? 'Final' : 'Draf' }}</small><p>{{ $report->laporan_kegiatan ?? 'Belum ada uraian.' }}</p>@if($report->foto_kegiatan)<a class="dr-link" href="{{ route('peserta.laporan-harian.foto',$report) }}" target="_blank" rel="noopener noreferrer">Lihat dokumentasi</a>@endif</article>@endforeach
<div class="panel-pagination">{{ $reports->withQueryString()->links('partials.pagination') }}</div></section>
@endif
@endsection
